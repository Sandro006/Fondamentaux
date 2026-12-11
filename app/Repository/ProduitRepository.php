<?php

declare(strict_types=1);

namespace App\Repository;

use flight\database\SimplePdo;

/**
 * Data access for products.
 */
final class ProduitRepository
{
    /** @var array<string, string> */
    private const TRIS_AUTORISES = [
        'nom_asc' => 'LOWER(p.nom) ASC',
        'nom_desc' => 'LOWER(p.nom) DESC',
        'reference_asc' => 'p.reference ASC',
        'prix_asc' => 'p.prix_unitaire ASC',
        'prix_desc' => 'p.prix_unitaire DESC',
        'stock_asc' => 'p.stock ASC',
        'stock_desc' => 'p.stock DESC',
    ];

    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * @param array{
     *     recherche?: string|null,
     *     categorieId?: int|null,
     *     alerteSeulement?: bool,
     *     tri?: string|null,
     *     limite?: int|null,
     *     decalage?: int|null
     * } $filtres
     * @return list<array{
     *     id: int,
     *     categorie_id: int,
     *     categorie_nom: string,
     *     reference: string,
     *     nom: string,
     *     description: string|null,
     *     prix_unitaire: float,
     *     stock: int,
     *     seuil_alerte: int,
     *     supprime_le: string|null
     * }>
     */
    public function listerProduits(array $filtres = []): array
    {
        [$where, $params] = $this->construireWhere($filtres);

        $triCle = isset($filtres['tri']) && is_string($filtres['tri']) ? $filtres['tri'] : 'nom_asc';
        $orderBy = self::TRIS_AUTORISES[$triCle] ?? self::TRIS_AUTORISES['nom_asc'];

        $sql = "SELECT p.id, p.categorie_id, c.nom AS categorie_nom, p.reference,
                       p.nom, p.description, p.prix_unitaire, p.stock, p.seuil_alerte, p.supprime_le
                FROM produits p
                INNER JOIN categories c ON c.id = p.categorie_id
                WHERE {$where}
                ORDER BY {$orderBy}";

        if (isset($filtres['limite']) && is_int($filtres['limite']) && $filtres['limite'] > 0) {
            $decalage = isset($filtres['decalage']) && is_int($filtres['decalage']) && $filtres['decalage'] >= 0
                ? $filtres['decalage']
                : 0;
            $sql .= ' LIMIT ? OFFSET ?';
            $params[] = $filtres['limite'];
            $params[] = $decalage;
        }

        $rows = $this->db->fetchAll($sql, $params);
        $produits = [];
        foreach ($rows as $row) {
            $produits[] = [
                'id' => (int) $row['id'],
                'categorie_id' => (int) $row['categorie_id'],
                'categorie_nom' => (string) $row['categorie_nom'],
                'reference' => (string) $row['reference'],
                'nom' => (string) $row['nom'],
                'description' => $row['description'] !== null ? (string) $row['description'] : null,
                'prix_unitaire' => (float) $row['prix_unitaire'],
                'stock' => (int) $row['stock'],
                'seuil_alerte' => (int) $row['seuil_alerte'],
                'supprime_le' => $row['supprime_le'] !== null ? (string) $row['supprime_le'] : null,
            ];
        }

        return $produits;
    }

    /**
     * @param array{
     *     recherche?: string|null,
     *     categorieId?: int|null,
     *     alerteSeulement?: bool
     * } $filtres
     */
    public function compterProduits(array $filtres = []): int
    {
        [$where, $params] = $this->construireWhere($filtres);

        $valeurs = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM produits p WHERE {$where}",
            $params
        );

        return (int) ($valeurs[0] ?? 0);
    }

    /**
     * @return array{
     *     id: int,
     *     categorie_id: int,
     *     categorie_nom: string,
     *     reference: string,
     *     nom: string,
     *     description: string|null,
     *     prix_unitaire: float,
     *     stock: int,
     *     seuil_alerte: int
     * }|null
     */
    public function trouverProduit(int $id): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT p.id, p.categorie_id, c.nom AS categorie_nom, p.reference,
                    p.nom, p.description, p.prix_unitaire, p.stock, p.seuil_alerte
             FROM produits p
             INNER JOIN categories c ON c.id = p.categorie_id
             WHERE p.id = ? AND p.supprime_le IS NULL',
            [$id]
        );

        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'categorie_id' => (int) $row['categorie_id'],
            'categorie_nom' => (string) $row['categorie_nom'],
            'reference' => (string) $row['reference'],
            'nom' => (string) $row['nom'],
            'description' => $row['description'] !== null ? (string) $row['description'] : null,
            'prix_unitaire' => (float) $row['prix_unitaire'],
            'stock' => (int) $row['stock'],
            'seuil_alerte' => (int) $row['seuil_alerte'],
        ];
    }

    public function referenceExiste(string $reference, ?int $idIgnore = null): bool
    {
        if ($idIgnore !== null) {
            $row = $this->db->fetchRow(
                'SELECT id FROM produits WHERE UPPER(reference) = UPPER(?) AND id != ?',
                [$reference, $idIgnore]
            );
        } else {
            $row = $this->db->fetchRow(
                'SELECT id FROM produits WHERE UPPER(reference) = UPPER(?)',
                [$reference]
            );
        }

        return $row !== null;
    }

    /**
     * References sharing a prefix (e.g. "ECR"), soft-deleted rows included:
     * the UNIQUE constraint covers them too, so they still reserve a number.
     *
     * @return list<string>
     */
    public function listerReferencesAvecPrefixe(string $prefixe): array
    {
        $prefixe = (string) preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($prefixe)));
        if ($prefixe === '') {
            return [];
        }

        $rows = $this->db->fetchAll(
            'SELECT reference FROM produits WHERE reference LIKE ? ORDER BY reference',
            [$prefixe . '-%']
        );

        $references = [];
        foreach ($rows as $row) {
            $references[] = (string) $row['reference'];
        }

        return $references;
    }

    public function creerProduit(
        int $categorieId,
        string $reference,
        string $nom,
        ?string $description,
        float $prixUnitaire,
        int $stock,
        int $seuilAlerte
    ): int {
        $this->db->runQuery(
            'INSERT INTO produits
                (categorie_id, reference, nom, description, prix_unitaire, stock, seuil_alerte, supprime_le)
             VALUES (?, ?, ?, ?, ?, ?, ?, NULL)',
            [$categorieId, $reference, $nom, $description, $prixUnitaire, $stock, $seuilAlerte]
        );

        return (int) $this->db->lastInsertId();
    }

    public function modifierProduit(
        int $id,
        int $categorieId,
        string $reference,
        string $nom,
        ?string $description,
        float $prixUnitaire,
        int $stock,
        int $seuilAlerte
    ): bool {
        $stmt = $this->db->runQuery(
            'UPDATE produits
             SET categorie_id = ?, reference = ?, nom = ?, description = ?,
                 prix_unitaire = ?, stock = ?, seuil_alerte = ?
             WHERE id = ? AND supprime_le IS NULL',
            [$categorieId, $reference, $nom, $description, $prixUnitaire, $stock, $seuilAlerte, $id]
        );

        return $stmt->rowCount() > 0;
    }

    public function supprimerProduit(int $id): bool
    {
        $stmt = $this->db->runQuery(
            'UPDATE produits SET supprime_le = ? WHERE id = ? AND supprime_le IS NULL',
            [gmdate('Y-m-d H:i:s'), $id]
        );

        return $stmt->rowCount() > 0;
    }

    public function restaurerProduit(int $id): bool
    {
        $stmt = $this->db->runQuery(
            'UPDATE produits SET supprime_le = NULL WHERE id = ?',
            [$id]
        );

        return $stmt->rowCount() > 0;
    }

    /**
     * @param array<string, mixed> $filtres
     * @return array{0: string, 1: list<int|string>}
     */
    private function construireWhere(array $filtres): array
    {
        $conditions = [];
        if (empty($filtres['inclureSupprimes'])) {
            $conditions[] = 'p.supprime_le IS NULL';
        }
        $params = [];

        if (isset($filtres['recherche']) && is_string($filtres['recherche'])) {
            $recherche = trim($filtres['recherche']);
            if ($recherche !== '') {
                $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $recherche) . '%';
                $conditions[] = "(p.nom LIKE ? ESCAPE '\\' OR p.reference LIKE ? ESCAPE '\\')";
                $params[] = $like;
                $params[] = $like;
            }
        }

        if (isset($filtres['categorieId']) && is_int($filtres['categorieId']) && $filtres['categorieId'] > 0) {
            $conditions[] = 'p.categorie_id = ?';
            $params[] = $filtres['categorieId'];
        }

        if (!empty($filtres['alerteSeulement'])) {
            $conditions[] = 'p.stock <= p.seuil_alerte';
        }

        $where = $conditions !== [] ? implode(' AND ', $conditions) : '1=1';

        return [$where, $params];
    }
}
