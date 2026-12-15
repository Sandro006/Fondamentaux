<?php

declare(strict_types=1);

namespace App\Model;

use App\Utils\CommandeValidator;
use App\Utils\Messages;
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
     * Les paramètres sont facultatifs : sans argument, le comportement reste
     * celui de la v1 (toutes les commandes, dans l'ordre des id).
     *
     * @param string|null $statut Libellé du statut (ex. "payee")
     * @param int|null $limite Nombre de lignes (null = tout)
     * @param int $decalage Offset de pagination
     * @return list<array<string, mixed>>
     */
    public function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        $params = [];
        $sql = 'SELECT c.*, s.libelle AS statut,
                       COALESCE((SELECT SUM(l.quantite * l.prix_unitaire)
                                 FROM lignes_commande l WHERE l.commande_id = c.id), 0) AS total
                FROM commandes c
                JOIN statuts_commande s ON s.id = c.statut_id';

        if ($statut !== null && $statut !== '') {
            $sql .= ' WHERE s.libelle = ?';
            $params[] = $statut;
        }

        $sql .= ' ORDER BY c.id';

        if ($limite !== null && $limite > 0) {
            // Entiers déjà typés et bornés : aucune entrée brute concaténée.
            $sql .= ' LIMIT ' . $limite . ' OFFSET ' . max(0, $decalage);
        }

        $stmt = $this->db->runQuery($sql, $params);

        /** @var list<array<string, mixed>> $rows */
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $rows;
    }

    /**
     * Nombre de commandes, éventuellement filtrées par libellé de statut.
     */
    public function compter(?string $statut = null): int
    {
        $params = [];
        $sql = 'SELECT COUNT(*)
                FROM commandes c
                JOIN statuts_commande s ON s.id = c.statut_id';

        if ($statut !== null && $statut !== '') {
            $sql .= ' WHERE s.libelle = ?';
            $params[] = $statut;
        }

        return (int) $this->db->runQuery($sql, $params)->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function trouver(int $id): ?array
    {
        $stmt = $this->db->runQuery(
            'SELECT c.*, s.libelle AS statut,
                    COALESCE((SELECT SUM(l.quantite * l.prix_unitaire)
                              FROM lignes_commande l WHERE l.commande_id = c.id), 0) AS total
             FROM commandes c
             JOIN statuts_commande s ON s.id = c.statut_id
             WHERE c.id = ?',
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

    /**
     * Règles partagées entre le formulaire web et l'API v1.
     *
     * client_id est toujours obligatoire. date_commande et statut_id ne sont
     * contrôlés que si la clé est fournie : l'API les envoie toujours, tandis
     * que le formulaire web laisse le dépôt choisir la date et le statut.
     *
     * @param array<string, mixed> $data
     * @return array<string, string> champ => message
     */
    public static function valider(array $data): array
    {
        $erreurs = [];

        if (CommandeValidator::normaliserEntierStrictPositif($data['client_id'] ?? null) === null) {
            $brut = isset($data['client_id']) && is_scalar($data['client_id']) ? trim((string) $data['client_id']) : '';
            $erreurs['client_id'] = $brut === '' ? Messages::COMMANDE_CLIENT_REQUIS : Messages::COMMANDE_CLIENT_INVALIDE;
        }

        if (array_key_exists('date_commande', $data)) {
            $date = is_string($data['date_commande']) ? trim($data['date_commande']) : '';
            if (preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}:\d{2})?$/', $date) !== 1) {
                $erreurs['date_commande'] = 'date au format AAAA-MM-JJ attendue';
            }
        }

        if (array_key_exists('statut_id', $data)) {
            if (CommandeValidator::normaliserEntierStrictPositif($data['statut_id'] ?? null) === null) {
                $erreurs['statut_id'] = Messages::COMMANDE_STATUT_INVALIDE;
            }
        }

        if (array_key_exists('note', $data) && $data['note'] !== null) {
            if (!is_string($data['note']) || mb_strlen(trim($data['note']), 'UTF-8') > CommandeValidator::NOTE_MAX) {
                $erreurs['note'] = Messages::COMMANDE_NOTE_TROP_LONGUE;
            }
        }

        return $erreurs;
    }
}
