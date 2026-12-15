<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\UtilisateurRepository;
use App\Utils\Messages;
use App\Utils\PasswordHasher;
use App\Utils\ProfilValidator;
use PDOException;

/**
 * Profile business logic: edit identity, change password.
 *
 * The role is never part of a profile request. It is neither read here nor
 * written by the repository: even a forged "role" field has no effect.
 */
final class ProfilService
{
    /** @var UtilisateurRepository */
    private $depot;

    /** @var ProfilValidator */
    private $validateur;

    /** @var PasswordHasher */
    private $securite;

    /** @var VerificationEmailService */
    private $verifications;

    public function __construct(
        UtilisateurRepository $depot,
        ProfilValidator $validateur,
        PasswordHasher $securite,
        VerificationEmailService $verifications
    ) {
        $this->depot = $depot;
        $this->validateur = $validateur;
        $this->securite = $securite;
        $this->verifications = $verifications;
    }

    /**
     * Full account row for the profile page (contains the password hash).
     *
     * @return array{
     *     id: int, nom: string, email: string, mot_de_passe_hash: string,
     *     role_id: int, role: string, email_verifie_le: string|null
     * }|null
     */
    public function obtenirProfil(int $utilisateurId): ?array
    {
        return $this->depot->trouverParId($utilisateurId);
    }

    /**
     * Verification state shown on the profile page.
     *
     * @return array{
     *     verifie: bool,
     *     en_attente: array{email: string, expire_le: string}|null
     * }
     */
    public function etatVerificationEmail(int $utilisateurId): array
    {
        return $this->verifications->etat($utilisateurId);
    }

    /**
     * Update the name and e-mail of one account.
     *
     * Only nom and email are read from $donnees. A "role" or "role_id" key
     * sent by the client is silently ignored.
     *
     * A new e-mail is never written directly: a verification link is sent to
     * the new address and utilisateurs.email keeps its current value until
     * the link is confirmed. The name is updated immediately.
     *
     * @param array<string, mixed> $donnees Raw request data (never trusted)
     * @return array{
     *     ok: bool,
     *     erreurs: array<string, string>,
     *     profil: array{
     *         id: int, nom: string, email: string, mot_de_passe_hash: string,
     *         role_id: int, role: string, email_verifie_le: string|null
     *     }|null,
     *     email_en_attente: bool
     * }
     */
    public function modifierProfil(int $utilisateurId, array $donnees, string $ip = ''): array
    {
        $nom = trim($this->texte($donnees, 'nom'));
        $email = strtolower(trim($this->texte($donnees, 'email')));

        $erreurs = $this->validateur->validerProfil(['nom' => $nom, 'email' => $email]);

        $utilisateur = $this->depot->trouverParId($utilisateurId);
        if ($utilisateur === null) {
            return [
                'ok' => false,
                'erreurs' => ['general' => Messages::UTILISATEUR_INTROUVABLE],
                'profil' => null,
                'email_en_attente' => false,
            ];
        }

        $changementEmail = $email !== strtolower($utilisateur['email']);

        if ($erreurs === [] && $changementEmail && $this->depot->emailExistePourAutre($email, $utilisateurId)) {
            $erreurs['email'] = Messages::EMAIL_DEJA_UTILISE;
        }

        if ($erreurs !== []) {
            return ['ok' => false, 'erreurs' => $erreurs, 'profil' => null, 'email_en_attente' => false];
        }

        if (!$changementEmail) {
            try {
                $this->depot->modifierProfil($utilisateurId, $nom, $email);
            } catch (PDOException $e) {
                // The UNIQUE constraint is the last line of defence against
                // two concurrent requests using the same e-mail.
                if ((string) $e->getCode() === '23000') {
                    return [
                        'ok' => false,
                        'erreurs' => ['email' => Messages::EMAIL_DEJA_UTILISE],
                        'profil' => null,
                        'email_en_attente' => false,
                    ];
                }

                throw $e;
            }

            return [
                'ok' => true,
                'erreurs' => [],
                'profil' => $this->depot->trouverParId($utilisateurId),
                'email_en_attente' => false,
            ];
        }

        // New address: ask for confirmation first. On failure (throttled,
        // address taken meanwhile) nothing is changed, not even the name.
        $demande = $this->verifications->demanderChangementEmail($utilisateurId, ['email' => $email], $ip);

        if (!$demande['ok']) {
            return [
                'ok' => false,
                'erreurs' => $demande['erreurs'],
                'profil' => $this->depot->trouverParId($utilisateurId),
                'email_en_attente' => false,
            ];
        }

        $this->depot->modifierNom($utilisateurId, $nom);

        return [
            'ok' => true,
            'erreurs' => [],
            'profil' => $this->depot->trouverParId($utilisateurId),
            'email_en_attente' => true,
        ];
    }

    /**
     * Change the password after checking the old one.
     *
     * @param array<string, mixed> $donnees Raw request data (never trusted)
     * @return array{ok: bool, erreurs: array<string, string>}
     */
    public function changerMotDePasse(int $utilisateurId, array $donnees): array
    {
        $utilisateur = $this->depot->trouverParId($utilisateurId);

        if ($utilisateur === null) {
            return ['ok' => false, 'erreurs' => ['general' => Messages::UTILISATEUR_INTROUVABLE]];
        }

        $erreurs = $this->validateur->validerChangementMotDePasse($donnees);

        if ($erreurs !== []) {
            return ['ok' => false, 'erreurs' => $erreurs];
        }

        $ancien = $this->texte($donnees, 'ancien_mot_de_passe');

        // The old password is verified against the stored hash before any
        // write: knowing the session is not enough to change the password.
        if (!$this->securite->verifierMotDePasse($ancien, $utilisateur['mot_de_passe_hash'])) {
            return [
                'ok' => false,
                'erreurs' => ['ancien_mot_de_passe' => Messages::ANCIEN_MOT_DE_PASSE_INCORRECT],
            ];
        }

        $nouveau = $this->texte($donnees, 'nouveau_mot_de_passe');
        $this->depot->modifierMotDePasse($utilisateurId, $this->securite->hacherMotDePasse($nouveau));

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
