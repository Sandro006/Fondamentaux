<?php
declare(strict_types=1);

namespace App\Repository;

use flight\database\SimplePdo;

final class ClientRepository
{
    /** @var array<string, string> */
    private const TRIS_AUTORISES = [
        'nom_asc' => "LOWER(c.nom) ASC, LOWER(COALESCE(c.prenom, '')) ASC",
        'nom_desc' => "LOWER(c.nom) DESC, LOWER(COALESCE(c.prenom, '')) DESC",
        'date_desc' => 'c.cree_le DESC',
        'date_asc' => 'c.cree_le ASC',
        'commandes_desc' => 'nb_commandes DESC, LOWER(c.nom) ASC',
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
     *     commandes?: string|null,
     *     tri?: string|null,
     *     inclureSupprimes?: bool,
     *     limite?: int|null,
     *     decalage?: int|null
     * } $filtres
     * @return list<array{id:int,nom:string,prenom:?string,email:?string,telephone:?string,adresse:?string,cree_le:string,supprime_le:?string,nb_commandes:int}>
     */
    public function listerClients(array $filtres = []): array
    {
        [$where, $params] = $this->construireWhere($filtres);

        $triCle = isset($filtres['tri']) && is_string($filtres['tri']) ? $filtres['tri'] : 'nom_asc';
        $ordre = self::TRIS_AUTORISES[$triCle] ?? self::TRIS_AUTORISES['nom_asc'];

        $sql = "SELECT c.id, c.nom, c.prenom, c.email, c.telephone, c.adresse, c.cree_le, c.supprime_le,
                       (SELECT COUNT(*) FROM commandes co WHERE co.client_id = c.id) AS nb_commandes
                FROM clients c
                WHERE {$where}
                ORDER BY {$ordre}";

        if (isset($filtres['limite']) && is_int($filtres['limite']) && $filtres['limite'] > 0) {
            $decalage = isset($filtres['decalage']) && is_int($filtres['decalage']) && $filtres['decalage'] >= 0
                ? $filtres['decalage']
                : 0;
            $sql .= ' LIMIT ? OFFSET ?';
            $params[] = $filtres['limite'];
            $params[] = $decalage;
        }

        $rows = $this->db->fetchAll($sql, $params);

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id' => (int) $row['id'],
                'nom' => (string) $row['nom'],
                'prenom' => $row['prenom'] !== null ? (string) $row['prenom'] : null,
                'email' => $row['email'] !== null ? (string) $row['email'] : null,
                'telephone' => $row['telephone'] !== null ? (string) $row['telephone'] : null,
                'adresse' => $row['adresse'] !== null ? (string) $row['adresse'] : null,
                'cree_le' => (string) $row['cree_le'],
                'supprime_le' => $row['supprime_le'] !== null ? (string) $row['supprime_le'] : null,
                'nb_commandes' => (int) $row['nb_commandes'],
            ];
        }
        return $out;
    }

    /**
     * @param array{
     *     recherche?: string|null,
     *     commandes?: string|null,
     *     inclureSupprimes?: bool
     * } $filtres
     */
    public function compterClients(array $filtres = []): int
    {
        [$where, $params] = $this->construireWhere($filtres);

        $valeurs = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM clients c WHERE {$where}",
            $params
        );

        return (int) ($valeurs[0] ?? 0);
    }

    /**
     * @param array{
     *     recherche?: string|null,
     *     commandes?: string|null,
     *     inclureSupprimes?: bool
     * } $filtres
     * @return array{0: string, 1: list<mixed>}
     */
    private function construireWhere(array $filtres): array
    {
        $conditions = [];
        $params = [];
        if (empty($filtres['inclureSupprimes'])) {
            $conditions[] = 'c.supprime_le IS NULL';
        }
        if (isset($filtres['recherche']) && is_string($filtres['recherche'])) {
            $r = trim($filtres['recherche']);
            if ($r !== '') {
                $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $r) . '%';
                $conditions[] = "(c.nom LIKE ? ESCAPE '\\' OR c.prenom LIKE ? ESCAPE '\\' OR c.email LIKE ? ESCAPE '\\' OR c.telephone LIKE ? ESCAPE '\\')";
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }
        }
        if (isset($filtres['commandes']) && is_string($filtres['commandes'])) {
            if ($filtres['commandes'] === 'avec') {
                $conditions[] = 'EXISTS (SELECT 1 FROM commandes co WHERE co.client_id = c.id)';
            } elseif ($filtres['commandes'] === 'sans') {
                $conditions[] = 'NOT EXISTS (SELECT 1 FROM commandes co WHERE co.client_id = c.id)';
            }
        }

        $where = $conditions !== [] ? implode(' AND ', $conditions) : '1=1';
        return [$where, $params];
    }

    /**
     * @return array{id:int,nom:string,prenom:?string,email:?string,telephone:?string,adresse:?string,cree_par:int|null,cree_le:string,supprime_le:?string}|null
     */
    public function trouverClient(int $id): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT id, nom, prenom, email, telephone, adresse, cree_par, cree_le, supprime_le FROM clients WHERE id = ?',
            [$id]
        );
        if ($row === null) {
            return null;
        }
        return [
            'id' => (int) $row['id'],
            'nom' => (string) $row['nom'],
            'prenom' => $row['prenom'] !== null ? (string) $row['prenom'] : null,
            'email' => $row['email'] !== null ? (string) $row['email'] : null,
            'telephone' => $row['telephone'] !== null ? (string) $row['telephone'] : null,
            'adresse' => $row['adresse'] !== null ? (string) $row['adresse'] : null,
            'cree_par' => $row['cree_par'] !== null ? (int) $row['cree_par'] : null,
            'cree_le' => (string) $row['cree_le'],
            'supprime_le' => $row['supprime_le'] !== null ? (string) $row['supprime_le'] : null,
        ];
    }

    /**
     * @return array{id:int,nom:string,prenom:?string,email:?string,telephone:?string,adresse:?string,cree_par:int|null,cree_le:string,supprime_le:?string,createur_nom:?string,createur_role:?string}|null
     */
    public function trouverDetailClient(int $id): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT c.id, c.nom, c.prenom, c.email, c.telephone, c.adresse, c.cree_par, c.cree_le, c.supprime_le,
                    u.nom AS createur_nom, r.libelle AS createur_role
             FROM clients c
             LEFT JOIN utilisateurs u ON u.id = c.cree_par
             LEFT JOIN roles r ON r.id = u.role_id
             WHERE c.id = ?',
            [$id]
        );
        if ($row === null) {
            return null;
        }
        return [
            'id' => (int) $row['id'],
            'nom' => (string) $row['nom'],
            'prenom' => $row['prenom'] !== null ? (string) $row['prenom'] : null,
            'email' => $row['email'] !== null ? (string) $row['email'] : null,
            'telephone' => $row['telephone'] !== null ? (string) $row['telephone'] : null,
            'adresse' => $row['adresse'] !== null ? (string) $row['adresse'] : null,
            'cree_par' => $row['cree_par'] !== null ? (int) $row['cree_par'] : null,
            'cree_le' => (string) $row['cree_le'],
            'supprime_le' => $row['supprime_le'] !== null ? (string) $row['supprime_le'] : null,
            'createur_nom' => $row['createur_nom'] !== null ? (string) $row['createur_nom'] : null,
            'createur_role' => $row['createur_role'] !== null ? (string) $row['createur_role'] : null,
        ];
    }

    /**
     * @return list<array{id:int,statut:string,date_commande:string,total:float}>
     */
    public function listerCommandesClient(int $clientId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT commande_id, statut, date_commande, total
             FROM vue_totaux_commandes
             WHERE client_id = ? AND supprime_le IS NULL
             ORDER BY date_commande DESC, commande_id DESC',
            [$clientId]
        );

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id' => (int) $row['commande_id'],
                'statut' => (string) $row['statut'],
                'date_commande' => (string) $row['date_commande'],
                'total' => (float) $row['total'],
            ];
        }
        return $out;
    }

    public function emailClientExiste(string $email, ?int $idIgnore = null): bool
    {
        $sql = 'SELECT id FROM clients WHERE LOWER(email) = LOWER(?)';
        $params = [$email];
        if ($idIgnore !== null) {
            $sql .= ' AND id != ?';
            $params[] = $idIgnore;
        }
        $row = $this->db->fetchRow($sql, $params);
        return $row !== null;
    }

    public function compterCommandes(int $clientId): int
    {
        $v = $this->db->fetchColumn('SELECT COUNT(*) FROM commandes WHERE client_id = ?', [$clientId]);
        return (int) ($v[0] ?? 0);
    }

    public function creerClient(string $nom, ?string $prenom, ?string $email, ?string $telephone, ?string $adresse, ?int $creePar): int
    {
        $this->db->runQuery(
            'INSERT INTO clients (nom, prenom, email, telephone, adresse, cree_par, cree_le, supprime_le) VALUES (?, ?, ?, ?, ?, ?, ?, NULL)',
            [$nom, $prenom, $email, $telephone, $adresse, $creePar, gmdate('Y-m-d H:i:s')]
        );
        return (int) $this->db->lastInsertId();
    }

    public function modifierClient(int $id, string $nom, ?string $prenom, ?string $email, ?string $telephone, ?string $adresse): bool
    {
        $stmt = $this->db->runQuery(
            'UPDATE clients SET nom = ?, prenom = ?, email = ?, telephone = ?, adresse = ? WHERE id = ? AND supprime_le IS NULL',
            [$nom, $prenom, $email, $telephone, $adresse, $id]
        );
        return $stmt->rowCount() > 0;
    }

    public function supprimerClient(int $id): bool
    {
        $stmt = $this->db->runQuery(
            'UPDATE clients SET supprime_le = ? WHERE id = ? AND supprime_le IS NULL',
            [gmdate('Y-m-d H:i:s'), $id]
        );
        return $stmt->rowCount() > 0;
    }

    public function restaurerClient(int $id): bool
    {
        $stmt = $this->db->runQuery('UPDATE clients SET supprime_le = NULL WHERE id = ?', [$id]);
        return $stmt->rowCount() > 0;
    }
}
