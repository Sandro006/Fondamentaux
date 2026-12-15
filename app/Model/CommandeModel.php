<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

class CommandeModel
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lister(): array
    {
        $stmt = $this->db->runQuery(
            'SELECT c.*, s.libelle AS statut
             FROM commandes c JOIN statuts_commande s ON s.id = c.statut_id ORDER BY c.id'
        );

        /** @var list<array<string, mixed>> $rows */
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $rows;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function trouver(int $id): ?array
    {
        $stmt = $this->db->runQuery(
            'SELECT c.*, s.libelle AS statut FROM commandes c JOIN statuts_commande s ON s.id = c.statut_id WHERE c.id = ?',
            [$id]
        );

        /** @var array<string, mixed>|false $row */
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * @param array{
     *     client_id: int|string,
     *     date_commande: string,
     *     statut_id: int|string,
     *     utilisateur_id?: int|string|null,
     *     note?: string|null
     * } $data
     */
    public function creer(array $data): int
    {
        $this->db->runQuery(
            'INSERT INTO commandes (client_id, utilisateur_id, statut_id, date_commande, note)
             VALUES (?, ?, ?, ?, ?)',
            [
                $data['client_id'],
                $data['utilisateur_id'] ?? null,
                $data['statut_id'],
                $data['date_commande'],
                $data['note'] ?? null,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array{
     *     client_id: int|string,
     *     date_commande: string,
     *     statut_id: int|string,
     *     utilisateur_id?: int|string|null,
     *     note?: string|null
     * } $data
     */
    public function modifier(int $id, array $data): bool
    {
        $stmt = $this->db->runQuery(
            'UPDATE commandes
             SET client_id = ?, utilisateur_id = ?, statut_id = ?, date_commande = ?, note = ?
             WHERE id = ?',
            [
                $data['client_id'],
                $data['utilisateur_id'] ?? null,
                $data['statut_id'],
                $data['date_commande'],
                $data['note'] ?? null,
                $id,
            ]
        );

        return $stmt->rowCount() > 0;
    }

    public function supprimer(int $id): bool
    {
        $stmt = $this->db->runQuery('DELETE FROM commandes WHERE id = ?', [$id]);

        return $stmt->rowCount() > 0;
    }
}
