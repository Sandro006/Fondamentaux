<?php

declare(strict_types=1);

namespace App\Repository;

use flight\database\SimplePdo;

/**
 * Data access for e-mail verification tokens.
 *
 * This is the only class that writes SQL for verifications_email. Tokens are
 * stored hashed (SHA-256): the clear value only exists in the e-mail sent to
 * the user, so a database leak cannot be replayed.
 */
final class VerificationEmailRepository
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function creerJeton(int $utilisateurId, string $email, string $jetonHash, string $expireLe): int
    {
        $this->db->runQuery(
            'INSERT INTO verifications_email (utilisateur_id, email, jeton_hash, expire_le, utilise_le, cree_le)
             VALUES (?, ?, ?, ?, NULL, ?)',
            [$utilisateurId, $email, $jetonHash, $expireLe, gmdate('Y-m-d H:i:s')]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * A token is usable only while it is unused and not expired.
     *
     * @return array{
     *     id: int,
     *     utilisateur_id: int,
     *     email: string,
     *     expire_le: string
     * }|null
     */
    public function trouverValide(string $jetonHash): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT id, utilisateur_id, email, expire_le
             FROM verifications_email
             WHERE jeton_hash = ? AND utilise_le IS NULL AND expire_le > ?',
            [$jetonHash, gmdate('Y-m-d H:i:s')]
        );

        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'utilisateur_id' => (int) $row['utilisateur_id'],
            'email' => (string) $row['email'],
            'expire_le' => (string) $row['expire_le'],
        ];
    }

    /**
     * Mark one token as used. Returns false when it was already consumed
     * (e.g. two concurrent clicks on the same link).
     */
    public function marquerUtilise(int $id, string $utiliseLe): bool
    {
        $stmt = $this->db->runQuery(
            'UPDATE verifications_email SET utilise_le = ? WHERE id = ? AND utilise_le IS NULL',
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
            'UPDATE verifications_email
             SET utilise_le = ?
             WHERE utilisateur_id = ? AND utilise_le IS NULL',
            [gmdate('Y-m-d H:i:s'), $utilisateurId]
        );
    }

    /**
     * Latest pending verification for one account (used to show the address
     * waiting for confirmation on the profile page).
     *
     * @return array{email: string, expire_le: string}|null
     */
    public function trouverDernierEnAttente(int $utilisateurId): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT email, expire_le
             FROM verifications_email
             WHERE utilisateur_id = ? AND utilise_le IS NULL AND expire_le > ?
             ORDER BY id DESC LIMIT 1',
            [$utilisateurId, gmdate('Y-m-d H:i:s')]
        );

        if ($row === null) {
            return null;
        }

        return [
            'email' => (string) $row['email'],
            'expire_le' => (string) $row['expire_le'],
        ];
    }

    /**
     * One token whatever its state (used by the admin mailbox to label a
     * link as valid, expired or already consumed).
     *
     * @return array{
     *     id: int,
     *     utilisateur_id: int,
     *     email: string,
     *     expire_le: string,
     *     utilise_le: string|null
     * }|null
     */
    public function trouverParHash(string $jetonHash): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT id, utilisateur_id, email, expire_le, utilise_le
             FROM verifications_email
             WHERE jeton_hash = ?',
            [$jetonHash]
        );

        if ($row === null) {
            return null;
        }

        $utiliseLe = $row['utilise_le'];

        return [
            'id' => (int) $row['id'],
            'utilisateur_id' => (int) $row['utilisateur_id'],
            'email' => (string) $row['email'],
            'expire_le' => (string) $row['expire_le'],
            'utilise_le' => is_string($utiliseLe) && $utiliseLe !== '' ? $utiliseLe : null,
        ];
    }
}
