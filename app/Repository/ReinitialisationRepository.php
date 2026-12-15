<?php

declare(strict_types=1);

namespace App\Repository;

use flight\database\SimplePdo;

/**
 * Data access for password reset tokens and reset-request throttling.
 *
 * This is the only class that writes SQL for reinitialisations_mdp and
 * demandes_reinitialisation. Tokens are stored hashed: the clear value only
 * exists in the e-mail sent to the user.
 */
final class ReinitialisationRepository
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function creerJeton(int $utilisateurId, string $jetonHash, string $expireLe): int
    {
        $this->db->runQuery(
            'INSERT INTO reinitialisations_mdp (utilisateur_id, jeton_hash, expire_le, utilise_le, cree_le)
             VALUES (?, ?, ?, NULL, ?)',
            [$utilisateurId, $jetonHash, $expireLe, gmdate('Y-m-d H:i:s')]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @return array{
     *     id: int,
     *     utilisateur_id: int,
     *     expire_le: string,
     *     utilise_le: string|null,
     *     cree_le: string
     * }|null
     */
    public function trouverValide(string $jetonHash): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT id, utilisateur_id, expire_le, utilise_le, cree_le
             FROM reinitialisations_mdp
             WHERE jeton_hash = ? AND utilise_le IS NULL AND expire_le > ?',
            [$jetonHash, gmdate('Y-m-d H:i:s')]
        );

        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'utilisateur_id' => (int) $row['utilisateur_id'],
            'expire_le' => (string) $row['expire_le'],
            'utilise_le' => $row['utilise_le'] !== null ? (string) $row['utilise_le'] : null,
            'cree_le' => (string) $row['cree_le'],
        ];
    }

    /**
     * Mark one token as used. Returns false when it was already consumed
     * (e.g. two concurrent submissions with the same link).
     */
    public function marquerUtilise(int $id, string $utiliseLe): bool
    {
        $stmt = $this->db->runQuery(
            'UPDATE reinitialisations_mdp SET utilise_le = ? WHERE id = ? AND utilise_le IS NULL',
            [$utiliseLe, $id]
        );

        return $stmt->rowCount() > 0;
    }

    /**
     * Invalidate every remaining token of one account.
     */
    public function invaliderPourUtilisateur(int $utilisateurId): void
    {
        $this->db->runQuery(
            'UPDATE reinitialisations_mdp
             SET utilise_le = ?
             WHERE utilisateur_id = ? AND utilise_le IS NULL',
            [gmdate('Y-m-d H:i:s'), $utilisateurId]
        );
    }

    /**
     * Record one request. Only hashes are stored: the table must never
     * reveal an e-mail address or an IP.
     */
    public function enregistrerDemande(string $emailHash, string $ipHash, string $creeLe): void
    {
        $this->db->runQuery(
            'INSERT INTO demandes_reinitialisation (email_hash, ip_hash, cree_le) VALUES (?, ?, ?)',
            [$emailHash, $ipHash, $creeLe]
        );
    }

    /**
     * Number of recent requests matching the e-mail hash OR the IP hash.
     */
    public function compterDemandesDepuis(string $emailHash, string $ipHash, string $depuis): int
    {
        $valeurs = $this->db->fetchColumn(
            'SELECT COUNT(*)
             FROM demandes_reinitialisation
             WHERE cree_le >= ? AND (email_hash = ? OR ip_hash = ?)',
            [$depuis, $emailHash, $ipHash]
        );

        return (int) ($valeurs[0] ?? 0);
    }

    /**
     * Drop old throttling rows so the table does not grow forever.
     */
    public function supprimerDemandesAvant(string $avant): void
    {
        $this->db->runQuery('DELETE FROM demandes_reinitialisation WHERE cree_le < ?', [$avant]);
    }
}
