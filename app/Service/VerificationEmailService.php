<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\ReinitialisationRepository;
use App\Repository\UtilisateurRepository;
use App\Repository\VerificationEmailRepository;
use App\Utils\Config;
use App\Utils\InscriptionValidator;
use App\Utils\Messages;
use DomainException;
use flight\database\SimplePdo;
use PDOException;

/**
 * E-mail verification business logic: send a link, confirm it, change the
 * address of an account only once the new one is proven.
 *
 * Decisions:
 * - token lifetime: 24 h (longer than a password reset: a sign-up e-mail may
 *   sit in an inbox overnight);
 * - tokens are stored hashed and are single-use;
 * - resending uses the same throttle as the forgot-password flow (the shared
 *   demandes_reinitialisation table, which only stores hashes);
 * - changing the e-mail never touches utilisateurs.email before the link is
 *   confirmed: the old address stays active in the meantime.
 */
final class VerificationEmailService
{
    /** Token lifetime: a sign-up e-mail may be read the next day. */
    private const DUREE_JETON_HEURES = 24;

    /** Throttling: at most 3 sends per 15 minutes and 60 s apart. */
    private const MAX_DEMANDES = 3;
    private const FENETRE_MINUTES = 15;
    private const DELAI_MINIMUM_SECONDES = 60;

    /** @var UtilisateurRepository */
    private $utilisateurs;

    /** @var VerificationEmailRepository */
    private $jetons;

    /** @var ReinitialisationRepository */
    private $limiteur;

    /** @var InscriptionValidator */
    private $validateur;

    /** @var Mailer */
    private $mailer;

    /** @var Config */
    private $config;

    /** @var SimplePdo */
    private $db;

    public function __construct(
        UtilisateurRepository $utilisateurs,
        VerificationEmailRepository $jetons,
        ReinitialisationRepository $limiteur,
        InscriptionValidator $validateur,
        Mailer $mailer,
        Config $config,
        SimplePdo $db
    ) {
        $this->utilisateurs = $utilisateurs;
        $this->jetons = $jetons;
        $this->limiteur = $limiteur;
        $this->validateur = $validateur;
        $this->mailer = $mailer;
        $this->config = $config;
        $this->db = $db;
    }

    /**
     * Send (or resend) the verification link for the current address.
     *
     * @return array{ok: bool, erreur: string|null, lien: string|null}
     */
    public function envoyer(int $utilisateurId, string $ip): array
    {
        $utilisateur = $this->utilisateurs->trouverParId($utilisateurId);

        if ($utilisateur === null) {
            return ['ok' => false, 'erreur' => Messages::UTILISATEUR_INTROUVABLE, 'lien' => null];
        }

        if ($utilisateur['email_verifie_le'] !== null) {
            return ['ok' => true, 'erreur' => null, 'lien' => null];
        }

        return $this->creerEtEnvoyer(
            $utilisateur['id'],
            $utilisateur['nom'],
            $utilisateur['email'],
            $ip,
            false
        );
    }

    /**
     * Confirm a token: mark it used, verify the address and, when the token
     * was issued for another address, replace the account e-mail.
     *
     * @return array{
     *     ok: bool,
     *     erreur: string|null,
     *     email: string|null,
     *     change: bool,
     *     utilisateur_id: int|null
     * }
     */
    public function confirmer(string $jeton): array
    {
        $echec = [
            'ok' => false,
            'erreur' => Messages::VERIFICATION_EMAIL_JETON_INVALIDE,
            'email' => null,
            'change' => false,
            'utilisateur_id' => null,
        ];

        $ligne = $this->jetons->trouverValide(hash('sha256', $jeton));
        if ($ligne === null) {
            return $echec;
        }

        $utilisateur = $this->utilisateurs->trouverParId($ligne['utilisateur_id']);
        if ($utilisateur === null) {
            return $echec;
        }

        $change = strtolower($utilisateur['email']) !== strtolower($ligne['email']);
        $maintenant = gmdate('Y-m-d H:i:s');

        try {
            $this->db->transaction(function () use ($ligne, $change, $maintenant): void {
                if ($change && $this->utilisateurs->emailExistePourAutre($ligne['email'], $ligne['utilisateur_id'])) {
                    throw new DomainException('email_deja_utilise');
                }

                if (!$this->jetons->marquerUtilise($ligne['id'], $maintenant)) {
                    // Another click consumed the same link first.
                    throw new DomainException('jeton_deja_utilise');
                }

                if ($change) {
                    $this->utilisateurs->marquerEmailVerifie(
                        $ligne['utilisateur_id'],
                        $ligne['email'],
                        $maintenant
                    );
                } else {
                    $this->utilisateurs->marquerEmailVerifieSansChangement(
                        $ligne['utilisateur_id'],
                        $maintenant
                    );
                }

                $this->jetons->invaliderPourUtilisateur($ligne['utilisateur_id']);
            });
        } catch (DomainException $e) {
            return [
                'ok' => false,
                'erreur' => $e->getMessage() === 'email_deja_utilise'
                    ? Messages::EMAIL_DEJA_UTILISE
                    : Messages::VERIFICATION_EMAIL_JETON_INVALIDE,
                'email' => null,
                'change' => $change,
                'utilisateur_id' => $ligne['utilisateur_id'],
            ];
        } catch (PDOException $e) {
            // UNIQUE constraint: another account took the address meanwhile.
            if ((string) $e->getCode() === '23000') {
                return [
                    'ok' => false,
                    'erreur' => Messages::EMAIL_DEJA_UTILISE,
                    'email' => null,
                    'change' => $change,
                    'utilisateur_id' => $ligne['utilisateur_id'],
                ];
            }

            throw $e;
        }

        return [
            'ok' => true,
            'erreur' => null,
            'email' => $ligne['email'],
            'change' => $change,
            'utilisateur_id' => $ligne['utilisateur_id'],
        ];
    }

    /**
     * Ask to replace the account e-mail. The address is only stored after
     * the confirmation link is clicked; the old one stays active until then.
     *
     * @param array<string, mixed> $donnees Raw request data (only email is read)
     * @return array{ok: bool, erreurs: array<string, string>, lien: string|null}
     */
    public function demanderChangementEmail(int $utilisateurId, array $donnees, string $ip): array
    {
        $email = strtolower(trim($this->texte($donnees, 'email')));

        $erreur = $this->validateur->validerEmail($email);
        if ($erreur !== null) {
            return ['ok' => false, 'erreurs' => ['email' => $erreur], 'lien' => null];
        }

        $utilisateur = $this->utilisateurs->trouverParId($utilisateurId);
        if ($utilisateur === null) {
            return ['ok' => false, 'erreurs' => ['general' => Messages::UTILISATEUR_INTROUVABLE], 'lien' => null];
        }

        if ($email === strtolower($utilisateur['email'])) {
            return [
                'ok' => false,
                'erreurs' => ['email' => Messages::VERIFICATION_EMAIL_MEME_ADRESSE],
                'lien' => null,
            ];
        }

        // A new address may never belong to another account.
        if ($this->utilisateurs->emailExistePourAutre($email, $utilisateurId)) {
            return ['ok' => false, 'erreurs' => ['email' => Messages::EMAIL_DEJA_UTILISE], 'lien' => null];
        }

        $resultat = $this->creerEtEnvoyer(
            $utilisateur['id'],
            $utilisateur['nom'],
            $email,
            $ip,
            true
        );

        if (!$resultat['ok']) {
            return [
                'ok' => false,
                'erreurs' => ['general' => (string) $resultat['erreur']],
                'lien' => null,
            ];
        }

        return ['ok' => true, 'erreurs' => [], 'lien' => $resultat['lien']];
    }

    /**
     * Verification state of one account, for the profile and resend pages.
     *
     * @return array{
     *     verifie: bool,
     *     en_attente: array{email: string, expire_le: string}|null
     * }
     */
    public function etat(int $utilisateurId): array
    {
        $utilisateur = $this->utilisateurs->trouverParId($utilisateurId);

        return [
            'verifie' => $utilisateur !== null && $utilisateur['email_verifie_le'] !== null,
            'en_attente' => $this->jetons->trouverDernierEnAttente($utilisateurId),
        ];
    }

    /**
     * @return array{ok: bool, erreur: string|null, lien: string|null}
     */
    private function creerEtEnvoyer(
        int $utilisateurId,
        string $nom,
        string $emailCible,
        string $ip,
        bool $changement
    ): array {
        $maintenant = gmdate('Y-m-d H:i:s');

        if ($this->limiteAtteinte($emailCible, $ip)) {
            return ['ok' => false, 'erreur' => Messages::VERIFICATION_EMAIL_TROP_DE_DEMANDES, 'lien' => null];
        }

        $this->limiteur->enregistrerDemande(
            hash('sha256', $emailCible),
            hash('sha256', $ip),
            $maintenant
        );

        $jeton = bin2hex(random_bytes(32));
        $expireLe = gmdate('Y-m-d H:i:s', time() + self::DUREE_JETON_HEURES * 3600);

        $this->jetons->creerJeton($utilisateurId, $emailCible, hash('sha256', $jeton), $expireLe);

        $lien = $this->config->baseUrl() . 'verification-email/' . $jeton;
        $sujet = $changement ? 'Confirmez votre nouvelle adresse e-mail' : 'Vérifiez votre adresse e-mail';
        $intro = $changement
            ? "Pour remplacer l'adresse de votre compte par {$emailCible}, ouvrez ce lien :"
            : 'Pour vérifier votre adresse e-mail, ouvrez ce lien :';

        $this->mailer->envoyer(
            $emailCible,
            $sujet,
            "Bonjour {$nom},\n\n"
            . "{$intro}\n{$lien}\n\n"
            . 'Ce lien expire dans ' . self::DUREE_JETON_HEURES . " heures et ne sert qu'une fois.\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail."
        );

        return ['ok' => true, 'erreur' => null, 'lien' => $lien];
    }

    private function limiteAtteinte(string $email, string $ip): bool
    {
        $emailHash = hash('sha256', $email);
        $ipHash = hash('sha256', $ip);

        // Keep the shared throttle table small.
        $this->limiteur->supprimerDemandesAvant(gmdate('Y-m-d H:i:s', time() - 86400));

        $tropRaproche = $this->limiteur->compterDemandesDepuis(
            $emailHash,
            $ipHash,
            gmdate('Y-m-d H:i:s', time() - self::DELAI_MINIMUM_SECONDES)
        ) > 0;

        if ($tropRaproche) {
            return true;
        }

        return $this->limiteur->compterDemandesDepuis(
            $emailHash,
            $ipHash,
            gmdate('Y-m-d H:i:s', time() - self::FENETRE_MINUTES * 60)
        ) >= self::MAX_DEMANDES;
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
