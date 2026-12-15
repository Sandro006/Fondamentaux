<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Server-side validation rules for the registration form.
 *
 * Pure class: no database, no HTTP. Uniqueness of the e-mail is checked by
 * InscriptionService because it needs the repository.
 */
final class InscriptionValidator
{
    public const NOM_MAX = 100;
    public const EMAIL_MAX = 254;
    /**
     * NIST SP 800-63B requires at least 8 characters. 72 is bcrypt's limit:
     * beyond that, the extra characters would be silently ignored.
     */
    public const MOT_DE_PASSE_MIN = 8;
    public const MOT_DE_PASSE_MAX = 72;

    /**
     * Validate every registration field.
     *
     * Any "role" key sent by the client is deliberately ignored: the role is
     * chosen by the server (see InscriptionService).
     *
     * @param array<string, mixed> $donnees
     * @return array<string, string> field => message; empty when everything is valid
     */
    public function validerInscription(array $donnees): array
    {
        $nom = $this->texte($donnees, 'nom');
        $email = $this->texte($donnees, 'email');
        $motDePasse = $this->texte($donnees, 'mot_de_passe');
        $confirmation = $this->texte($donnees, 'confirmation');

        $erreurs = [];

        $erreurNom = $this->validerNom($nom);
        if ($erreurNom !== null) {
            $erreurs['nom'] = $erreurNom;
        }

        $erreurEmail = $this->validerEmail($email);
        if ($erreurEmail !== null) {
            $erreurs['email'] = $erreurEmail;
        }

        $erreurMotDePasse = $this->validerMotDePasse($motDePasse);
        if ($erreurMotDePasse !== null) {
            $erreurs['mot_de_passe'] = $erreurMotDePasse;
        }

        $erreurConfirmation = $this->validerConfirmation($motDePasse, $confirmation);
        if ($erreurConfirmation !== null) {
            $erreurs['confirmation'] = $erreurConfirmation;
        }

        return $erreurs;
    }

    /**
     * @return string|null Error message, or null when valid
     */
    public function validerNom(string $nom): ?string
    {
        $nom = trim($nom);

        if ($nom === '') {
            return Messages::NOM_REQUIS;
        }

        if ($this->longueur($nom) > self::NOM_MAX) {
            return Messages::NOM_TROP_LONG;
        }

        return null;
    }

    /**
     * @return string|null Error message, or null when valid
     */
    public function validerEmail(string $email): ?string
    {
        $email = trim($email);

        if ($email === '') {
            return Messages::EMAIL_REQUIS;
        }

        if (strlen($email) > self::EMAIL_MAX || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return Messages::EMAIL_INVALIDE;
        }

        return null;
    }

    /**
     * @return string|null Error message, or null when valid
     */
    public function validerMotDePasse(string $motDePasse): ?string
    {
        if ($motDePasse === '') {
            return Messages::MOT_DE_PASSE_REQUIS;
        }

        // Byte length on purpose: bcrypt truncates at 72 bytes.
        if (strlen($motDePasse) < self::MOT_DE_PASSE_MIN) {
            return Messages::MOT_DE_PASSE_TROP_COURT;
        }

        if (strlen($motDePasse) > self::MOT_DE_PASSE_MAX) {
            return Messages::MOT_DE_PASSE_TROP_LONG;
        }

        return null;
    }

    /**
     * @return string|null Error message, or null when valid
     */
    public function validerConfirmation(string $motDePasse, string $confirmation): ?string
    {
        if ($confirmation === '') {
            return Messages::CONFIRMATION_REQUISE;
        }

        if ($confirmation !== $motDePasse) {
            return Messages::CONFIRMATION_DIFFERENTE;
        }

        return null;
    }

    /**
     * Read a string field from an untrusted array.
     *
     * @param array<string, mixed> $donnees
     */
    private function texte(array $donnees, string $champ): string
    {
        $valeur = $donnees[$champ] ?? '';

        return is_string($valeur) ? $valeur : '';
    }

    /**
     * Character count when mbstring is available, byte count otherwise.
     */
    private function longueur(string $valeur): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($valeur, 'UTF-8');
        }

        return strlen($valeur);
    }
}
