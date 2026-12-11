<?php

declare(strict_types=1);

namespace App\Repository;

use flight\database\SimplePdo;
use RuntimeException;

/**
 * Data access for utilisateurs, roles and langues.
 *
 * This is the only class that writes SQL for those tables. Every query uses
 * bound parameters: no user input is ever concatenated into SQL.
 */
final class UtilisateurRepository
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * Whether an e-mail is already registered.
     */
    public function emailExiste(string $email): bool
    {
        $row = $this->db->fetchRow('SELECT id FROM utilisateurs WHERE email = ?', [$email]);

        return $row !== null;
    }

    /**
     * Id of a role from its label (e.g. 'utilisateur').
     *
     * @throws RuntimeException When the reference row is missing
     */
    public function trouverIdRole(string $libelle): int
    {
        $row = $this->db->fetchRow('SELECT id FROM roles WHERE libelle = ?', [$libelle]);

        if ($row === null) {
            throw new RuntimeException(sprintf('Rôle introuvable : %s', $libelle));
        }

        return (int) $row['id'];
    }

    /**
     * Id of a language from its code (e.g. 'fr').
     *
     * @throws RuntimeException When the reference row is missing
     */
    public function trouverIdLangue(string $code): int
    {
        $row = $this->db->fetchRow('SELECT id FROM langues WHERE code = ?', [$code]);

        if ($row === null) {
            throw new RuntimeException(sprintf('Langue introuvable : %s', $code));
        }

        return (int) $row['id'];
    }

    /**
     * Insert a new account and return its id.
     *
     * The caller supplies the role and language ids: they must never come
     * from the request. Columns without a database default are all provided.
     */
    public function creerUtilisateur(
        string $nom,
        string $email,
        string $motDePasseHash,
        int $roleId,
        int $langueId
    ): int {
        $this->db->runQuery(
            'INSERT INTO utilisateurs
                (nom, email, mot_de_passe_hash, role_id, langue_id,
                 notifications, est_actif, email_verifie_le,
                 tentatives_echec, bloque_jusqua, cree_le)
             VALUES (?, ?, ?, ?, ?, 1, 1, NULL, 0, NULL, ?)',
            [$nom, $email, $motDePasseHash, $roleId, $langueId, gmdate('Y-m-d H:i:s')]
        );

        $id = $this->db->lastInsertId();

        if ($id === false) {
            throw new RuntimeException('La création du compte a échoué.');
        }

        return (int) $id;
    }

    /**
     * Account data needed for a login attempt.
     *
     * @return array{
     *     id: int,
     *     nom: string,
     *     email: string,
     *     mot_de_passe_hash: string,
     *     role_id: int,
     *     role: string,
     *     est_actif: int,
     *     tentatives_echec: int,
     *     bloque_jusqua: string|null,
     *     email_verifie_le: string|null
     * }|null
     */
    public function trouverParEmail(string $email): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT u.id, u.nom, u.email, u.mot_de_passe_hash, u.role_id,
                    r.libelle AS role, u.est_actif, u.tentatives_echec, u.bloque_jusqua,
                    u.email_verifie_le
             FROM utilisateurs u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.email = ?',
            [$email]
        );

        if ($row === null) {
            return null;
        }

        $bloqueJusqua = $row['bloque_jusqua'];
        $emailVerifieLe = $row['email_verifie_le'];

        return [
            'id' => (int) $row['id'],
            'nom' => (string) $row['nom'],
            'email' => (string) $row['email'],
            'mot_de_passe_hash' => (string) $row['mot_de_passe_hash'],
            'role_id' => (int) $row['role_id'],
            'role' => (string) $row['role'],
            'est_actif' => (int) $row['est_actif'],
            'tentatives_echec' => (int) $row['tentatives_echec'],
            'bloque_jusqua' => is_string($bloqueJusqua) && $bloqueJusqua !== '' ? $bloqueJusqua : null,
            'email_verifie_le' => is_string($emailVerifieLe) && $emailVerifieLe !== '' ? $emailVerifieLe : null,
        ];
    }

    /**
     * Account data needed by the profile page and password change.
     *
     * The password hash is included because the service must verify the old
     * password. The controller only forwards safe fields to the view.
     *
     * @return array{
     *     id: int,
     *     nom: string,
     *     email: string,
     *     mot_de_passe_hash: string,
     *     role_id: int,
     *     role: string,
     *     email_verifie_le: string|null
     * }|null
     */
    public function trouverParId(int $utilisateurId): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT u.id, u.nom, u.email, u.mot_de_passe_hash, u.role_id,
                    r.libelle AS role, u.email_verifie_le
             FROM utilisateurs u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = ?',
            [$utilisateurId]
        );

        if ($row === null) {
            return null;
        }

        $emailVerifieLe = $row['email_verifie_le'];

        return [
            'id' => (int) $row['id'],
            'nom' => (string) $row['nom'],
            'email' => (string) $row['email'],
            'mot_de_passe_hash' => (string) $row['mot_de_passe_hash'],
            'role_id' => (int) $row['role_id'],
            'role' => (string) $row['role'],
            'email_verifie_le' => is_string($emailVerifieLe) && $emailVerifieLe !== '' ? $emailVerifieLe : null,
        ];
    }

    /**
     * Whether an e-mail belongs to another account than $idIgnore.
     */
    public function emailExistePourAutre(string $email, int $idIgnore): bool
    {
        $row = $this->db->fetchRow(
            'SELECT id FROM utilisateurs WHERE email = ? AND id <> ?',
            [$email, $idIgnore]
        );

        return $row !== null;
    }

    /**
     * Update the two fields a user may edit on their own profile.
     *
     * role_id, langue_id and every other column are deliberately absent from
     * this statement: a profile request can never change them.
     */
    public function modifierProfil(int $utilisateurId, string $nom, string $email): void
    {
        $this->db->runQuery(
            'UPDATE utilisateurs SET nom = ?, email = ? WHERE id = ?',
            [$nom, $email, $utilisateurId]
        );
    }

    /**
     * Update only the display name.
     *
     * Used when a new e-mail is waiting for confirmation: the address must
     * not change before the link is clicked.
     */
    public function modifierNom(int $utilisateurId, string $nom): void
    {
        $this->db->runQuery(
            'UPDATE utilisateurs SET nom = ? WHERE id = ?',
            [$nom, $utilisateurId]
        );
    }

    /**
     * Mark the current address as verified without changing it.
     */
    public function marquerEmailVerifieSansChangement(int $utilisateurId, string $verifieLe): void
    {
        $this->db->runQuery(
            'UPDATE utilisateurs SET email_verifie_le = ? WHERE id = ?',
            [$verifieLe, $utilisateurId]
        );
    }

    /**
     * Replace the address and mark it verified in one statement.
     */
    public function marquerEmailVerifie(int $utilisateurId, string $email, string $verifieLe): void
    {
        $this->db->runQuery(
            'UPDATE utilisateurs SET email = ?, email_verifie_le = ? WHERE id = ?',
            [$email, $verifieLe, $utilisateurId]
        );
    }

    /**
     * Replace the password hash of one account.
     */
    public function modifierMotDePasse(int $utilisateurId, string $motDePasseHash): void
    {
        $this->db->runQuery(
            'UPDATE utilisateurs SET mot_de_passe_hash = ? WHERE id = ?',
            [$motDePasseHash, $utilisateurId]
        );
    }

    /**
     * Store a failed attempt and, when needed, the temporary lock date.
     */
    public function enregistrerEchecConnexion(int $utilisateurId, int $tentatives, ?string $bloqueJusqua): void
    {
        $this->db->runQuery(
            'UPDATE utilisateurs SET tentatives_echec = ?, bloque_jusqua = ? WHERE id = ?',
            [$tentatives, $bloqueJusqua, $utilisateurId]
        );
    }

    /**
     * Clear failed attempts after a successful login.
     */
    public function reinitialiserTentatives(int $utilisateurId): void
    {
        $this->db->runQuery(
            'UPDATE utilisateurs SET tentatives_echec = 0, bloque_jusqua = NULL WHERE id = ?',
            [$utilisateurId]
        );
    }

    /**
     * Every account with its role and verification date (admin screen).
     *
     * @return list<array{
     *     id: int,
     *     nom: string,
     *     email: string,
     *     role_id: int,
     *     role: string,
     *     email_verifie_le: string|null
     * }>
     */
    public function listerTous(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT u.id, u.nom, u.email, u.role_id, r.libelle AS role, u.email_verifie_le
             FROM utilisateurs u
             INNER JOIN roles r ON r.id = u.role_id
             ORDER BY u.nom, u.id'
        );

        $out = [];
        foreach ($rows as $row) {
            $emailVerifieLe = $row['email_verifie_le'];

            $out[] = [
                'id' => (int) $row['id'],
                'nom' => (string) $row['nom'],
                'email' => (string) $row['email'],
                'role_id' => (int) $row['role_id'],
                'role' => (string) $row['role'],
                'email_verifie_le' => is_string($emailVerifieLe) && $emailVerifieLe !== ''
                    ? $emailVerifieLe
                    : null,
            ];
        }

        return $out;
    }

    /**
     * @return list<string> Role labels, sorted for a stable select
     */
    public function listerRoles(): array
    {
        $rows = $this->db->fetchAll('SELECT libelle FROM roles ORDER BY libelle');

        $out = [];
        foreach ($rows as $row) {
            $out[] = (string) $row['libelle'];
        }

        return $out;
    }

    /**
     * Change the role of one account. Only an id and a role id are written:
     * every other field is untouched.
     */
    public function modifierRole(int $utilisateurId, int $roleId): void
    {
        $this->db->runQuery(
            'UPDATE utilisateurs SET role_id = ? WHERE id = ?',
            [$roleId, $utilisateurId]
        );
    }

    /**
     * Number of administrators other than $utilisateurId.
     *
     * Used before demoting an admin so the application always keeps one.
     */
    public function compterAdministrateursSauf(int $utilisateurId): int
    {
        $valeurs = $this->db->fetchColumn(
            'SELECT COUNT(*)
             FROM utilisateurs u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE r.libelle = ? AND u.id <> ?',
            ['administrateur', $utilisateurId]
        );

        return (int) ($valeurs[0] ?? 0);
    }
}
