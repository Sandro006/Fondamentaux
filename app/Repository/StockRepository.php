<?php

declare(strict_types=1);

namespace App\Repository;

use flight\database\SimplePdo;
use Throwable;

/**
 * Transactional data access for stock levels and alerts.
 */
final class StockRepository
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * @return array{total_produits: int, en_alerte: int, en_rupture: int, total_unites: int}
     */
    public function resumeStock(): array
    {
        $row = $this->db->fetchRow(
            'SELECT
                COUNT(*) AS total_produits,
                COALESCE(SUM(CASE WHEN stock <= seuil_alerte THEN 1 ELSE 0 END), 0) AS en_alerte,
                COALESCE(SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END), 0) AS en_rupture,
                COALESCE(SUM(stock), 0) AS total_unites
             FROM produits
             WHERE supprime_le IS NULL'
        );

        return [
            'total_produits' => (int) ($row['total_produits'] ?? 0),
            'en_alerte' => (int) ($row['en_alerte'] ?? 0),
            'en_rupture' => (int) ($row['en_rupture'] ?? 0),
            'total_unites' => (int) ($row['total_unites'] ?? 0),
        ];
    }

    /**
     * Adjusts stock inside a transaction so concurrent updates do not overwrite each other.
     *
     * @return array{
     *     trouve: bool,
     *     insuffisant: bool,
     *     stock: int,
     *     seuil_alerte: int
     * }
     */
    public function ajusterStockEnTransaction(
        int $produitId,
        string $operation,
        int $quantite,
        ?int $nouveauSeuil = null
    ): array {
        $this->db->beginTransaction();

        try {
            $row = $this->db->fetchRow(
                'SELECT id, stock, seuil_alerte FROM produits WHERE id = ? AND supprime_le IS NULL',
                [$produitId]
            );

            if ($row === null) {
                $this->db->rollBack();

                return ['trouve' => false, 'insuffisant' => false, 'stock' => 0, 'seuil_alerte' => 0];
            }

            $stockActuel = (int) $row['stock'];
            $seuilActuel = (int) $row['seuil_alerte'];

            if ($operation === 'entree') {
                $nouveauStock = $stockActuel + $quantite;
            } elseif ($operation === 'sortie') {
                $nouveauStock = $stockActuel - $quantite;
            } else {
                $nouveauStock = $quantite;
            }

            if ($nouveauStock < 0) {
                $this->db->rollBack();

                return [
                    'trouve' => true,
                    'insuffisant' => true,
                    'stock' => $stockActuel,
                    'seuil_alerte' => $seuilActuel,
                ];
            }

            $seuilFinal = $nouveauSeuil ?? $seuilActuel;

            $this->db->runQuery(
                'UPDATE produits SET stock = ?, seuil_alerte = ? WHERE id = ? AND supprime_le IS NULL',
                [$nouveauStock, $seuilFinal, $produitId]
            );

            $this->db->commit();

            return [
                'trouve' => true,
                'insuffisant' => false,
                'stock' => $nouveauStock,
                'seuil_alerte' => $seuilFinal,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}
