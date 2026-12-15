<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\CategorieRepository;
use App\Utils\CategorieValidator;
use App\Utils\Messages;
use PDOException;

/**
 * Category business logic: clean, validate, check uniqueness, persist.
 */
final class CategorieService
{
    /** @var CategorieRepository */
    private $depot;

    /** @var CategorieValidator */
    private $validateur;

    public function __construct(CategorieRepository $depot, CategorieValidator $validateur)
    {
        $this->depot = $depot;
        $this->validateur = $validateur;
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array{ok: bool, erreurs: array<string, string>, categorieId: int|null}
     */
    public function creerCategorie(array $donnees): array
    {
        return $this->enregistrer(null, $donnees);
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array{ok: bool, erreurs: array<string, string>, categorieId: int|null}
     */
    public function modifierCategorie(int $id, array $donnees): array
    {
        if ($this->depot->trouverCategorie($id) === null) {
            return [
                'ok' => false,
                'erreurs' => ['general' => Messages::CATEGORIE_INTROUVABLE],
                'categorieId' => null,
            ];
        }

        return $this->enregistrer($id, $donnees);
    }

    /**
     * @return array{ok: bool, erreurs: array<string, string>, categorieId: int|null}
     */
    public function supprimerCategorie(int $id): array
    {
        if ($this->depot->trouverCategorie($id) === null) {
            return [
                'ok' => false,
                'erreurs' => ['general' => Messages::CATEGORIE_INTROUVABLE],
                'categorieId' => null,
            ];
        }

        if ($this->depot->compterProduits($id) > 0) {
            return [
                'ok' => false,
                'erreurs' => ['general' => Messages::CATEGORIE_CONTIENT_PRODUITS],
                'categorieId' => null,
            ];
        }

        $this->depot->supprimerCategorie($id);

        return ['ok' => true, 'erreurs' => [], 'categorieId' => $id];
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array{ok: bool, erreurs: array<string, string>, categorieId: int|null}
     */
    private function enregistrer(?int $id, array $donnees): array
    {
        $nom = trim($this->texte($donnees, 'nom'));
        $descriptionBrute = trim($this->texte($donnees, 'description'));
        $description = $descriptionBrute === '' ? null : $descriptionBrute;

        $erreurs = $this->validateur->validerCategorie([
            'nom' => $nom,
            'description' => $descriptionBrute,
        ]);

        if ($erreurs === [] && $this->depot->nomCategorieExiste($nom, $id)) {
            $erreurs['nom'] = Messages::CATEGORIE_NOM_EXISTE;
        }

        if ($erreurs !== []) {
            return ['ok' => false, 'erreurs' => $erreurs, 'categorieId' => null];
        }

        try {
            if ($id === null) {
                $categorieId = $this->depot->creerCategorie($nom, $description);
            } else {
                $this->depot->modifierCategorie($id, $nom, $description);
                $categorieId = $id;
            }
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                return [
                    'ok' => false,
                    'erreurs' => ['nom' => Messages::CATEGORIE_NOM_EXISTE],
                    'categorieId' => null,
                ];
            }

            throw $e;
        }

        return ['ok' => true, 'erreurs' => [], 'categorieId' => $categorieId];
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
