<?php

declare(strict_types=1);

namespace App\Repository;

use flight\database\SimplePdo;

/**
 * Data access for product categories.
 */
final class CategorieRepository
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * @return list<array{id: int, nom: string, description: string|null, nb_produits: int}>
     */
    public function listerCategories(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT c.id, c.nom, c.description,
                    COUNT(CASE WHEN p.supprime_le IS NULL THEN p.id END) AS nb_produits
             FROM categories c
             LEFT JOIN produits p ON p.categorie_id = c.id
             GROUP BY c.id, c.nom, c.description
             ORDER BY LOWER(c.nom) ASC'
        );

        $categories = [];
        foreach ($rows as $row) {
            $categories[] = [
                'id' => (int) $row['id'],
                'nom' => (string) $row['nom'],
                'description' => $row['description'] !== null ? (string) $row['description'] : null,
                'nb_produits' => (int) $row['nb_produits'],
            ];
        }

        return $categories;
    }

    /**
     * @return array{id: int, nom: string, description: string|null}|null
     */
    public function trouverCategorie(int $id): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT id, nom, description FROM categories WHERE id = ?',
            [$id]
        );

        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'nom' => (string) $row['nom'],
            'description' => $row['description'] !== null ? (string) $row['description'] : null,
        ];
    }

    public function nomCategorieExiste(string $nom, ?int $idIgnore = null): bool
    {
        if ($idIgnore !== null) {
            $row = $this->db->fetchRow(
                'SELECT id FROM categories WHERE LOWER(nom) = LOWER(?) AND id != ?',
                [$nom, $idIgnore]
            );
        } else {
            $row = $this->db->fetchRow(
                'SELECT id FROM categories WHERE LOWER(nom) = LOWER(?)',
                [$nom]
            );
        }

        return $row !== null;
    }

    /**
     * Counts all product rows referencing this category (including soft-deleted ones),
     * because the FOREIGN KEY prevents deleting a category still referenced.
     */
    public function compterProduits(int $categorieId): int
    {
        $valeurs = $this->db->fetchColumn(
            'SELECT COUNT(*) FROM produits WHERE categorie_id = ?',
            [$categorieId]
        );

        return (int) ($valeurs[0] ?? 0);
    }

    public function creerCategorie(string $nom, ?string $description): int
    {
        $this->db->runQuery(
            'INSERT INTO categories (nom, description) VALUES (?, ?)',
            [$nom, $description]
        );

        return (int) $this->db->lastInsertId();
    }

    public function modifierCategorie(int $id, string $nom, ?string $description): bool
    {
        $stmt = $this->db->runQuery(
            'UPDATE categories SET nom = ?, description = ? WHERE id = ?',
            [$nom, $description, $id]
        );

        return $stmt->rowCount() > 0;
    }

    public function supprimerCategorie(int $id): bool
    {
        $stmt = $this->db->runQuery(
            'DELETE FROM categories WHERE id = ?',
            [$id]
        );

        return $stmt->rowCount() > 0;
    }
}
