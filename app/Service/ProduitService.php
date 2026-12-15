<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\CategorieRepository;
use App\Repository\ProduitRepository;
use App\Utils\Messages;
use App\Utils\ProduitValidator;
use App\Utils\ReferenceProduit;
use PDOException;

/**
 * Product business logic: clean, validate, check category & reference uniqueness, persist.
 */
final class ProduitService
{
    /** @var ProduitRepository */
    private $produits;

    /** @var CategorieRepository */
    private $categories;

    /** @var ProduitValidator */
    private $validateur;

    public function __construct(
        ProduitRepository $produits,
        CategorieRepository $categories,
        ProduitValidator $validateur
    ) {
        $this->produits = $produits;
        $this->categories = $categories;
        $this->validateur = $validateur;
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array{ok: bool, erreurs: array<string, string>, avertissement: string|null, produitId: int|null}
     */
    public function creerProduit(array $donnees): array
    {
        return $this->enregistrer(null, $donnees);
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array{ok: bool, erreurs: array<string, string>, avertissement: string|null, produitId: int|null}
     */
    public function modifierProduit(int $id, array $donnees): array
    {
        if ($this->produits->trouverProduit($id) === null) {
            return [
                'ok' => false,
                'erreurs' => ['general' => Messages::PRODUIT_INTROUVABLE],
                'avertissement' => null,
                'produitId' => null,
            ];
        }

        return $this->enregistrer($id, $donnees);
    }

    /**
     * @return array{ok: bool, erreurs: array<string, string>, produitId: int|null}
     */
    public function supprimerProduit(int $id): array
    {
        if ($this->produits->trouverProduit($id) === null) {
            return [
                'ok' => false,
                'erreurs' => ['general' => Messages::PRODUIT_INTROUVABLE],
                'produitId' => null,
            ];
        }

        $this->produits->supprimerProduit($id);

        return ['ok' => true, 'erreurs' => [], 'produitId' => $id];
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array{ok: bool, erreurs: array<string, string>, avertissement: string|null, produitId: int|null}
     */
    private function enregistrer(?int $id, array $donnees): array
    {
        $reference = strtoupper(trim($this->texte($donnees, 'reference')));
        $nom = trim($this->texte($donnees, 'nom'));
        $descriptionBrute = trim($this->texte($donnees, 'description'));
        $description = $descriptionBrute === '' ? null : $descriptionBrute;
        $categorieIdBrut = trim($this->texte($donnees, 'categorie_id'));
        $prixBrut = trim($this->texte($donnees, 'prix_unitaire'));
        $stockBrut = trim($this->texte($donnees, 'stock'));
        $seuilBrut = trim($this->texte($donnees, 'seuil_alerte'));

        $categorieId = (int) $categorieIdBrut;
        $categorie = $categorieId > 0 ? $this->categories->trouverCategorie($categorieId) : null;

        // On creation the reference is automatic: category prefix + next free number.
        if ($id === null && $reference === '' && $categorie !== null) {
            $prefixe = ReferenceProduit::prefixe($categorie['nom']);
            $reference = ReferenceProduit::prochaineReference(
                $prefixe,
                $this->produits->listerReferencesAvecPrefixe($prefixe)
            );
        }

        $erreurs = $this->validateur->validerProduit([
            'reference' => $reference,
            'nom' => $nom,
            'description' => $descriptionBrute,
            'categorie_id' => $categorieIdBrut,
            'prix_unitaire' => $prixBrut,
            'stock' => $stockBrut,
            'seuil_alerte' => $seuilBrut,
        ]);

        // An empty reference is not user-actionable on creation (it is generated),
        // the category error already points at what must be fixed.
        if ($id === null && $reference === '') {
            unset($erreurs['reference']);
        }

        if (!isset($erreurs['categorie_id']) && $categorie === null) {
            $erreurs['categorie_id'] = Messages::PRODUIT_CATEGORIE_INVALIDE;
        }

        if (!isset($erreurs['reference']) && $reference !== '' && $this->produits->referenceExiste($reference, $id)) {
            $erreurs['reference'] = Messages::PRODUIT_REFERENCE_EXISTE;
        }

        $prix = ProduitValidator::normaliserPrix($prixBrut);
        $stock = ProduitValidator::normaliserEntierPositifOuNul($stockBrut);
        $seuil = ProduitValidator::normaliserEntierPositifOuNul($seuilBrut);

        if ($erreurs !== [] || $prix === null || $stock === null || $seuil === null) {
            return [
                'ok' => false,
                'erreurs' => $erreurs,
                'avertissement' => null,
                'produitId' => null,
            ];
        }

        try {
            if ($id === null) {
                $produitId = $this->produits->creerProduit(
                    $categorieId,
                    $reference,
                    $nom,
                    $description,
                    $prix,
                    $stock,
                    $seuil
                );
            } else {
                $this->produits->modifierProduit(
                    $id,
                    $categorieId,
                    $reference,
                    $nom,
                    $description,
                    $prix,
                    $stock,
                    $seuil
                );
                $produitId = $id;
            }
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                return [
                    'ok' => false,
                    'erreurs' => ['reference' => Messages::PRODUIT_REFERENCE_EXISTE],
                    'avertissement' => null,
                    'produitId' => null,
                ];
            }

            throw $e;
        }

        $avertissement = $seuil > $stock ? Messages::PRODUIT_AVERTISSEMENT_SEUIL : null;

        return [
            'ok' => true,
            'erreurs' => [],
            'avertissement' => $avertissement,
            'produitId' => $produitId,
        ];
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
}
