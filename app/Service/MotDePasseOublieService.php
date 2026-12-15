<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\ReinitialisationRepository;
use App\Repository\UtilisateurRepository;
use App\Utils\Config;
use App\Utils\Messages;
use App\Utils\PasswordHasher;
use App\Utils\ReinitialisationValidator;
use DomainException;
use flight\database\SimplePdo;

/**
 * Forgot-password business logic: request a link, validate a token,
 * change the password atomically.
 *
 * Anti-enumeration: requesting a link always returns the same success
 * message, whether the e-mail belongs to an account or not.
 */
final class MotDePasseOublieService
{
    /** Token lifetime: long enough to click, short enough to limit risk. */
    private const DUREE_JETON_MINUTES = 60;

    /** Throttling: at most 3 requests per 15 minutes and 60 s apart. */
    private const MAX_DEMANDES = 3;
    private const FENETRE_MINUTES = 15;
    private const DELAI_MINIMUM_SECONDES = 60;

    /** @var UtilisateurRepository */
    private $utilisateurs;

    /** @var ReinitialisationRepository */
    private $jetons;

    /** @var ReinitialisationValidator */
    private $validateur;

    /** @var PasswordHasher */
    private $securite;

    /** @var Mailer */
    private $mailer;

    /** @var Config */
    private $config;

    /** @var SimplePdo */
    private $db;

    public function __construct(
        UtilisateurRepository $utilisateurs,
        ReinitialisationRepository $jetons,
        ReinitialisationValidator $validateur,
        PasswordHasher $securite,
        Mailer $mailer,
        Config $config,
        SimplePdo $db
    ) {
        $this->utilisateurs = $utilisateurs;
        $this->jetons = $jetons;
        $this->validateur = $validateur;
        $this->securite = $securite;
        $this->mailer = $mailer;
        $this->config = $config;
        $this->db = $db;
    }

    /**
     * Request a reset link. The response is identical for a known and an
     * unknown account; only throttling can refuse the request.
     *
     * @return array{ok: bool, erreur: string|null, lien: string|null}
     */
    public function demander(string $email, string $ip): array
    {
        $email = strtolower(trim($email));

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['ok' => false, 'erreur' => Messages::EMAIL_INVALIDE, 'lien' => null];
        }

        $maintenant = gmdate('Y-m-d H:i:s');
        $emailHash = hash('sha256', $email);
        $ipHash = hash('sha256', $ip);

        $this->jetons->supprimerDemandesAvant(gmdate('Y-m-d H:i:s', time() - 86400));

        if (
            $this->jetons->compterDemandesDepuis(
                $emailHash,
                $ipHash,
                gmdate('Y-m-d H:i:s', time() - self::DELAI_MINIMUM_SECONDES)
            ) > 0
            || $this->jetons->compterDemandesDepuis(
                $emailHash,
                $ipHash,
                gmdate('Y-m-d H:i:s', time() - self::FENETRE_MINUTES * 60)
            ) >= self::MAX_DEMANDES
        ) {
            return ['ok' => false, 'erreur' => Messages::MOT_DE_PASSE_OUBLIE_TROP_DE_DEMANDES, 'lien' => null];
        }

        // Record the request even for an unknown address: the limit must
        // not reveal whether the account exists.
        $this->jetons->enregistrerDemande($emailHash, $ipHash, $maintenant);

        $utilisateur = $this->utilisateurs->trouverParEmail($email);
        if ($utilisateur === null) {
            return ['ok' => true, 'erreur' => null, 'lien' => null];
        }

        $jeton = bin2hex(random_bytes(32));
        $expireLe = gmdate('Y-m-d H:i:s', time() + self::DUREE_JETON_MINUTES * 60);

        $this->jetons->creerJeton($utilisateur['id'], hash('sha256', $jeton), $expireLe);

        $lien = $this->config->baseUrl() . 'reinitialisation/' . $jeton;
        $this->mailer->envoyer(
            $email,
            'Réinitialisation de votre mot de passe',
            "Bonjour {$utilisateur['nom']},\n\n"
            . "Pour choisir un nouveau mot de passe, ouvrez ce lien :\n{$lien}\n\n"
            . "Ce lien expire dans " . self::DUREE_JETON_MINUTES . " minutes et ne sert qu'une fois.\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail."
        );

        return ['ok' => true, 'erreur' => null, 'lien' => $lien];
    }

    /**
     * Whether a token can still be used (valid, not expired, not consumed).
     */
    public function jetonValide(string $jeton): bool
    {
        return $this->jetons->trouverValide(hash('sha256', $jeton)) !== null;
    }

    /**
     * Consume a token and replace the password in one transaction.
     *
     * @param array<string, mixed> $donnees
     * @return array{ok: bool, erreurs: array<string, string>}
     */
    public function reinitialiser(string $jeton, array $donnees): array
    {
        $erreurs = $this->validateur->validerNouveauMotDePasse($donnees);
        if ($erreurs !== []) {
            return ['ok' => false, 'erreurs' => $erreurs];
        }

        $ligne = $this->jetons->trouverValide(hash('sha256', $jeton));
        if ($ligne === null) {
            return ['ok' => false, 'erreurs' => ['general' => Messages::REINITIALISATION_JETON_INVALIDE]];
        }

        $utilisateur = $this->utilisateurs->trouverParId($ligne['utilisateur_id']);
        if ($utilisateur === null) {
            return ['ok' => false, 'erreurs' => ['general' => Messages::REINITIALISATION_JETON_INVALIDE]];
        }

        $motDePasse = $this->texte($donnees, 'mot_de_passe');
        $hash = $this->securite->hacherMotDePasse($motDePasse);
        $maintenant = gmdate('Y-m-d H:i:s');

        try {
            $this->db->transaction(function () use ($ligne, $hash, $maintenant): void {
                $this->utilisateurs->modifierMotDePasse($ligne['utilisateur_id'], $hash);

                if (!$this->jetons->marquerUtilise($ligne['id'], $maintenant)) {
                    // Another request consumed the same link first.
                    throw new DomainException('jeton_deja_utilise');
                }

                $this->jetons->invaliderPourUtilisateur($ligne['utilisateur_id']);
            });
        } catch (DomainException $e) {
            return ['ok' => false, 'erreurs' => ['general' => Messages::REINITIALISATION_JETON_INVALIDE]];
        }

        return ['ok' => true, 'erreurs' => []];
    }

    /**
     * @param array<string, mixed> $donnees
     */
    private function texte(array $donnees, string $champ): string
    {
        $valeur = $donnees[$champ] ?? '';

        return is_string($valeur) ? $valeur : '';
    }
}
