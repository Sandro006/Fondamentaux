<?php
declare(strict_types=1);

namespace App\Utils;

final class ClientValidator
{
    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    public static function validerClient(array $donnees): array
    {
        $erreurs = [];
        $nom = (string) ($donnees['nom'] ?? '');
        $prenom = (string) ($donnees['prenom'] ?? '');
        $email = (string) ($donnees['email'] ?? '');
        $telephone = (string) ($donnees['telephone'] ?? '');
        $adresse = (string) ($donnees['adresse'] ?? '');

        $e = self::validerNomClient($nom);
        if ($e !== null) {
            $erreurs['nom'] = $e;
        }
        $e = self::validerPrenomClient($prenom);
        if ($e !== null) {
            $erreurs['prenom'] = $e;
        }
        $e = self::validerEmailClient($email);
        if ($e !== null) {
            $erreurs['email'] = $e;
        }
        $e = self::validerTelephone($telephone);
        if ($e !== null) {
            $erreurs['telephone'] = $e;
        }
        $e = self::validerAdresse($adresse);
        if ($e !== null) {
            $erreurs['adresse'] = $e;
        }

        // at least one of email/telephone recommended
        if (trim($email) === '' && trim($telephone) === '') {
            $erreurs['email'] = $erreurs['email'] ?? Messages::EMAIL_REQUIS;
        }

        return $erreurs;
    }

    public static function validerNomClient(string $nom): ?string
    {
        $nom = trim($nom);
        if ($nom === '') {
            return Messages::NOM_REQUIS;
        }
        if (mb_strlen($nom) < 2) {
            return 'Le nom doit contenir au moins 2 caractères.';
        }
        if (mb_strlen($nom) > 100) {
            return 'Le nom ne peut pas dépasser 100 caractères.';
        }
        return null;
    }

    public static function validerPrenomClient(string $prenom): ?string
    {
        $prenom = trim($prenom);
        if ($prenom === '') {
            return null;
        }
        if (mb_strlen($prenom) > 100) {
            return 'Le prénom ne peut pas dépasser 100 caractères.';
        }
        return null;
    }

    public static function validerEmailClient(string $email): ?string
    {
        $email = trim($email);
        if ($email === '') {
            return null;
        }
        if (mb_strlen($email) > 254) {
            return "L'e-mail ne peut pas dépasser 254 caractères.";
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return Messages::EMAIL_INVALIDE;
        }
        return null;
    }

    public static function validerTelephone(string $telephone): ?string
    {
        $telephone = trim($telephone);
        if ($telephone === '') {
            return null;
        }
        if (mb_strlen($telephone) > 30) {
            return 'Le téléphone ne peut pas dépasser 30 caractères.';
        }
        if (!preg_match('/^[0-9 +\-().]+$/', $telephone)) {
            return 'Le numéro de téléphone contient des caractères invalides.';
        }
        return null;
    }

    public static function validerAdresse(string $adresse): ?string
    {
        $adresse = trim($adresse);
        if ($adresse === '') {
            return null;
        }
        if (mb_strlen($adresse) > 255) {
            return "L'adresse ne peut pas dépasser 255 caractères.";
        }
        return null;
    }
}
