<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Server-side validation rules for categories.
 */
final class CategorieValidator
{
    public const NOM_MIN = 2;
    public const NOM_MAX = 100;
    public const DESCRIPTION_MAX = 255;

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    public function validerCategorie(array $donnees): array
    {
        $nom = $this->texte($donnees, 'nom');
        $description = $this->texte($donnees, 'description');

        $erreurs = [];

        $erreurNom = $this->validerNomCategorie($nom);
        if ($erreurNom !== null) {
            $erreurs['nom'] = $erreurNom;
        }

        $erreurDesc = $this->validerDescriptionCategorie($description);
        if ($erreurDesc !== null) {
            $erreurs['description'] = $erreurDesc;
        }

        return $erreurs;
    }

    public function validerNomCategorie(string $nom): ?string
    {
        $nom = trim($nom);

        if ($nom === '') {
            return Messages::CATEGORIE_NOM_REQUIS;
        }

        $len = $this->longueur($nom);
        if ($len < self::NOM_MIN) {
            return Messages::CATEGORIE_NOM_TROP_COURT;
        }

        if ($len > self::NOM_MAX) {
            return Messages::CATEGORIE_NOM_TROP_LONG;
        }

        return null;
    }

    public function validerDescriptionCategorie(string $description): ?string
    {
        $description = trim($description);

        if ($description !== '' && $this->longueur($description) > self::DESCRIPTION_MAX) {
            return Messages::CATEGORIE_DESCRIPTION_TROP_LONGUE;
        }

        return null;
    }

    /**
     * @param array<string, mixed> $donnees
     */
    private function texte(array $donnees, string $champ): string
    {
        $valeur = $donnees[$champ] ?? '';

        return is_string($valeur) ? $valeur : '';
    }

    private function longueur(string $valeur): int
    {
        return function_exists('mb_strlen')
            ? mb_strlen($valeur, 'UTF-8')
            : strlen($valeur);
    }
}
