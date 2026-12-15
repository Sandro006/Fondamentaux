<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Server-side validation and normalization rules for products.
 */
final class ProduitValidator
{
    public const REFERENCE_MIN = 2;
    public const REFERENCE_MAX = 50;
    public const NOM_MIN = 2;
    public const NOM_MAX = 150;
    public const DESCRIPTION_MAX = 500;
    public const PRIX_MAX = 100000000.0;

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    public function validerProduit(array $donnees): array
    {
        $erreurs = [];

        $erreurRef = $this->validerReference($this->texte($donnees, 'reference'));
        if ($erreurRef !== null) {
            $erreurs['reference'] = $erreurRef;
        }

        $erreurNom = $this->validerNomProduit($this->texte($donnees, 'nom'));
        if ($erreurNom !== null) {
            $erreurs['nom'] = $erreurNom;
        }

        $erreurDesc = $this->validerDescriptionProduit($this->texte($donnees, 'description'));
        if ($erreurDesc !== null) {
            $erreurs['description'] = $erreurDesc;
        }

        $erreurCat = $this->validerCategorieId($this->texte($donnees, 'categorie_id'));
        if ($erreurCat !== null) {
            $erreurs['categorie_id'] = $erreurCat;
        }

        $erreurPrix = $this->validerPrix($this->texte($donnees, 'prix_unitaire'));
        if ($erreurPrix !== null) {
            $erreurs['prix_unitaire'] = $erreurPrix;
        }

        $erreurStock = $this->validerStock($this->texte($donnees, 'stock'));
        if ($erreurStock !== null) {
            $erreurs['stock'] = $erreurStock;
        }

        $erreurSeuil = $this->validerSeuilAlerte($this->texte($donnees, 'seuil_alerte'));
        if ($erreurSeuil !== null) {
            $erreurs['seuil_alerte'] = $erreurSeuil;
        }

        return $erreurs;
    }

    public function validerReference(string $reference): ?string
    {
        $reference = strtoupper(trim($reference));

        if ($reference === '') {
            return Messages::PRODUIT_REFERENCE_REQUISE;
        }

        $len = $this->longueur($reference);
        if ($len < self::REFERENCE_MIN) {
            return Messages::PRODUIT_REFERENCE_TROP_COURTE;
        }

        if ($len > self::REFERENCE_MAX) {
            return Messages::PRODUIT_REFERENCE_TROP_LONGUE;
        }

        if (preg_match('/^[A-Z0-9-]+$/', $reference) !== 1) {
            return Messages::PRODUIT_REFERENCE_FORMAT;
        }

        return null;
    }

    public function validerNomProduit(string $nom): ?string
    {
        $nom = trim($nom);

        if ($nom === '') {
            return Messages::PRODUIT_NOM_REQUIS;
        }

        $len = $this->longueur($nom);
        if ($len < self::NOM_MIN) {
            return Messages::PRODUIT_NOM_TROP_COURT;
        }

        if ($len > self::NOM_MAX) {
            return Messages::PRODUIT_NOM_TROP_LONG;
        }

        return null;
    }

    public function validerDescriptionProduit(string $description): ?string
    {
        $description = trim($description);

        if ($description !== '' && $this->longueur($description) > self::DESCRIPTION_MAX) {
            return Messages::PRODUIT_DESCRIPTION_TROP_LONGUE;
        }

        return null;
    }

    public function validerCategorieId(string $categorieId): ?string
    {
        $categorieId = trim($categorieId);

        if ($categorieId === '') {
            return Messages::PRODUIT_CATEGORIE_REQUISE;
        }

        if (preg_match('/^[1-9][0-9]*$/', $categorieId) !== 1) {
            return Messages::PRODUIT_CATEGORIE_INVALIDE;
        }

        return null;
    }

    public function validerPrix(string $prix): ?string
    {
        $brut = trim($prix);

        if ($brut === '') {
            return Messages::PRODUIT_PRIX_REQUIS;
        }

        $valeur = self::normaliserPrix($brut);
        if ($valeur === null || $valeur <= 0.0) {
            return Messages::PRODUIT_PRIX_INVALIDE;
        }

        if ($valeur > self::PRIX_MAX) {
            return Messages::PRODUIT_PRIX_TROP_ELEVE;
        }

        return null;
    }

    public function validerStock(string $stock): ?string
    {
        $stock = trim($stock);

        if ($stock === '') {
            return Messages::PRODUIT_STOCK_REQUIS;
        }

        if (self::normaliserEntierPositifOuNul($stock) === null) {
            return Messages::PRODUIT_STOCK_INVALIDE;
        }

        return null;
    }

    public function validerSeuilAlerte(string $seuil): ?string
    {
        $seuil = trim($seuil);

        if ($seuil === '') {
            return Messages::PRODUIT_SEUIL_REQUIS;
        }

        if (self::normaliserEntierPositifOuNul($seuil) === null) {
            return Messages::PRODUIT_SEUIL_INVALIDE;
        }

        return null;
    }

    /**
     * Converts "1 500,50" or "1500.50" into 1500.50; returns null if invalid,
     * NaN, infinite, or more than 2 decimals.
     */
    public static function normaliserPrix(string $prix): ?float
    {
        $clean = str_replace(["\u{00A0}", ' '], '', trim($prix));
        $clean = str_replace(',', '.', $clean);

        if ($clean === '' || preg_match('/^\d+(?:\.\d{1,2})?$/', $clean) !== 1) {
            return null;
        }

        $valeur = (float) $clean;
        if (!is_finite($valeur)) {
            return null;
        }

        return round($valeur, 2);
    }

    public static function normaliserEntierPositifOuNul(string $valeur): ?int
    {
        $clean = trim($valeur);

        if (preg_match('/^(?:0|[1-9][0-9]*)$/', $clean) !== 1) {
            return null;
        }

        $entier = filter_var($clean, FILTER_VALIDATE_INT);

        return is_int($entier) && $entier >= 0 ? $entier : null;
    }

    /**
     * @param array<string, mixed> $donnees
     */
    private function texte(array $donnees, string $champ): string
    {
        $valeur = $donnees[$champ] ?? '';

        return is_string($valeur) || is_int($valeur) || is_float($valeur)
            ? (string) $valeur
            : '';
    }

    private function longueur(string $valeur): int
    {
        return function_exists('mb_strlen')
            ? mb_strlen($valeur, 'UTF-8')
            : strlen($valeur);
    }
}
