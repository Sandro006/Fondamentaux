<?php

declare(strict_types=1);

namespace App\Repository;

use flight\database\SimplePdo;
use Throwable;

/**
 * Data access and transactional operations for client orders (commandes & lignes_commande).
 */
final class CommandeRepository
{
    /** @var array<string, string> */
    private const TRIS_AUTORISES = [
        'date_desc' => 'c.date_commande DESC, c.id DESC',
        'date_asc' => 'c.date_commande ASC, c.id ASC',
        'total_desc' => 'total DESC, c.id DESC',
        'total_asc' => 'total ASC, c.id ASC',
    ];

    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * @param array{
     *     rechercheClient?: string|null,
     *     statutId?: int|null,
     *     dateDebut?: string|null,
     *     dateFin?: string|null,
     *     inclureSupprimes?: bool,
     *     tri?: string|null,
     *     limite?: int|null,
     *     decalage?: int|null
     * } $filtres
     * @return list<array{
     *     id:int,
     *     client_id:int,
     *     client_nom:string,
     *     client_prenom:?string,
     *     utilisateur_id:?int,
     *     utilisateur_nom:?string,
     *     statut_id:int,
     *     statut:string,
     *     date_commande:string,
     *     note:?string,
     *     supprime_le:?string,
     *     nb_articles:int,
     *     total:float
     * }>
     */
    public function listerCommandes(array $filtres = []): array
    {
        [$where, $params] = $this->construireWhere($filtres);

        $triCle = isset($filtres['tri']) && is_string($filtres['tri']) ? $filtres['tri'] : 'date_desc';
        $ordre = self::TRIS_AUTORISES[$triCle] ?? self::TRIS_AUTORISES['date_desc'];

        $sql = "SELECT c.id, c.client_id, cl.nom AS client_nom, cl.prenom AS client_prenom,
                       c.utilisateur_id, u.nom AS utilisateur_nom,
                       c.statut_id, s.libelle AS statut,
                       c.date_commande, c.note, c.supprime_le,
                       COALESCE((SELECT SUM(l.quantite) FROM lignes_commande l WHERE l.commande_id = c.id), 0) AS nb_articles,
                       COALESCE(v.total, 0) AS total
                FROM commandes c
                JOIN clients cl ON cl.id = c.client_id
                JOIN statuts_commande s ON s.id = c.statut_id
                LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id
                LEFT JOIN vue_totaux_commandes v ON v.commande_id = c.id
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
                'client_id' => (int) $row['client_id'],
                'client_nom' => (string) $row['client_nom'],
                'client_prenom' => $row['client_prenom'] !== null ? (string) $row['client_prenom'] : null,
                'utilisateur_id' => $row['utilisateur_id'] !== null ? (int) $row['utilisateur_id'] : null,
                'utilisateur_nom' => $row['utilisateur_nom'] !== null ? (string) $row['utilisateur_nom'] : null,
                'statut_id' => (int) $row['statut_id'],
                'statut' => (string) $row['statut'],
                'date_commande' => (string) $row['date_commande'],
                'note' => $row['note'] !== null ? (string) $row['note'] : null,
                'supprime_le' => $row['supprime_le'] !== null ? (string) $row['supprime_le'] : null,
                'nb_articles' => (int) $row['nb_articles'],
                'total' => (float) $row['total'],
            ];
        }

        return $out;
    }

    /**
     * @param array{
     *     rechercheClient?: string|null,
     *     statutId?: int|null,
     *     dateDebut?: string|null,
     *     dateFin?: string|null,
     *     inclureSupprimes?: bool
     * } $filtres
     */
    public function compterCommandes(array $filtres = []): int
    {
        [$where, $params] = $this->construireWhere($filtres);

        $valeurs = $this->db->fetchColumn(
            "SELECT COUNT(*)
             FROM commandes c
             JOIN clients cl ON cl.id = c.client_id
             JOIN statuts_commande s ON s.id = c.statut_id
             WHERE {$where}",
            $params
        );

        return (int) ($valeurs[0] ?? 0);
    }

    /**
     * @return array{
     *     id:int,
     *     client_id:int,
     *     client_nom:string,
     *     client_prenom:?string,
     *     client_email:?string,
     *     client_telephone:?string,
     *     utilisateur_id:?int,
     *     utilisateur_nom:?string,
     *     statut_id:int,
     *     statut:string,
     *     date_commande:string,
     *     note:?string,
     *     supprime_le:?string,
     *     total:float
     * }|null
     */
    public function trouverCommande(int $id): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT c.id, c.client_id, cl.nom AS client_nom, cl.prenom AS client_prenom,
                    cl.email AS client_email, cl.telephone AS client_telephone,
                    c.utilisateur_id, u.nom AS utilisateur_nom,
                    c.statut_id, s.libelle AS statut,
                    c.date_commande, c.note, c.supprime_le,
                    COALESCE(v.total, 0) AS total
             FROM commandes c
             JOIN clients cl ON cl.id = c.client_id
             JOIN statuts_commande s ON s.id = c.statut_id
             LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id
             LEFT JOIN vue_totaux_commandes v ON v.commande_id = c.id
             WHERE c.id = ?',
            [$id]
        );

        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'client_id' => (int) $row['client_id'],
            'client_nom' => (string) $row['client_nom'],
            'client_prenom' => $row['client_prenom'] !== null ? (string) $row['client_prenom'] : null,
            'client_email' => $row['client_email'] !== null ? (string) $row['client_email'] : null,
            'client_telephone' => $row['client_telephone'] !== null ? (string) $row['client_telephone'] : null,
            'utilisateur_id' => $row['utilisateur_id'] !== null ? (int) $row['utilisateur_id'] : null,
            'utilisateur_nom' => $row['utilisateur_nom'] !== null ? (string) $row['utilisateur_nom'] : null,
            'statut_id' => (int) $row['statut_id'],
            'statut' => (string) $row['statut'],
            'date_commande' => (string) $row['date_commande'],
            'note' => $row['note'] !== null ? (string) $row['note'] : null,
            'supprime_le' => $row['supprime_le'] !== null ? (string) $row['supprime_le'] : null,
            'total' => (float) $row['total'],
        ];
    }

    /**
     * @return list<array{
     *     id:int,
     *     commande_id:int,
     *     produit_id:int,
     *     reference:string,
     *     produit_nom:string,
     *     quantite:int,
     *     prix_unitaire:float,
     *     sous_total:float
     * }>
     */
    public function listerLignes(int $commandeId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT l.id, l.commande_id, l.produit_id, p.reference, p.nom AS produit_nom,
                    l.quantite, l.prix_unitaire, (l.quantite * l.prix_unitaire) AS sous_total
             FROM lignes_commande l
             JOIN produits p ON p.id = l.produit_id
             WHERE l.commande_id = ?
             ORDER BY l.id ASC',
            [$commandeId]
        );

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id' => (int) $row['id'],
                'commande_id' => (int) $row['commande_id'],
                'produit_id' => (int) $row['produit_id'],
                'reference' => (string) $row['reference'],
                'produit_nom' => (string) $row['produit_nom'],
                'quantite' => (int) $row['quantite'],
                'prix_unitaire' => (float) $row['prix_unitaire'],
                'sous_total' => (float) $row['sous_total'],
            ];
        }

        return $out;
    }

    /**
     * @return list<array{id:int,libelle:string}>
     */
    public function listerStatuts(): array
    {
        $rows = $this->db->fetchAll('SELECT id, libelle FROM statuts_commande ORDER BY id ASC');
        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id' => (int) $row['id'],
                'libelle' => (string) $row['libelle'],
            ];
        }

        return $out;
    }

    public function trouverStatutId(string $libelle): ?int
    {
        $row = $this->db->fetchRow('SELECT id FROM statuts_commande WHERE libelle = ?', [$libelle]);

        return $row !== null ? (int) $row['id'] : null;
    }

    public function totalCommande(int $commandeId): float
    {
        $row = $this->db->fetchRow('SELECT total FROM vue_totaux_commandes WHERE commande_id = ?', [$commandeId]);

        return $row !== null ? (float) $row['total'] : 0.0;
    }

    /**
     * @return list<array{id:int,nom:string,prenom:?string,email:?string}>
     */
    public function listerClientsActifs(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT id, nom, prenom, email
             FROM clients
             WHERE supprime_le IS NULL
             ORDER BY LOWER(nom) ASC, LOWER(COALESCE(prenom, "")) ASC'
        );

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id' => (int) $row['id'],
                'nom' => (string) $row['nom'],
                'prenom' => $row['prenom'] !== null ? (string) $row['prenom'] : null,
                'email' => $row['email'] !== null ? (string) $row['email'] : null,
            ];
        }

        return $out;
    }

    /**
     * @return list<array{id:int,reference:string,nom:string,prix_unitaire:float,stock:int}>
     */
    public function listerProduitsActifs(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT id, reference, nom, prix_unitaire, stock
             FROM produits
             WHERE supprime_le IS NULL
             ORDER BY LOWER(nom) ASC'
        );

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id' => (int) $row['id'],
                'reference' => (string) $row['reference'],
                'nom' => (string) $row['nom'],
                'prix_unitaire' => (float) $row['prix_unitaire'],
                'stock' => (int) $row['stock'],
            ];
        }

        return $out;
    }

    /**
     * Creates an order, inserts its lines using the DB product prices, and decrements stock atomically.
     *
     * @param array<int, int> $lignesFusionnees Map of produit_id => quantite (> 0)
     * @return array{
     *     ok: bool,
     *     erreur: string|null,
     *     champ: string|null,
     *     commandeId: int|null
     * }
     */
    public function creerCommandeEnTransaction(
        int $clientId,
        ?int $utilisateurId,
        ?string $note,
        array $lignesFusionnees,
        ?string $dateCommande = null
    ): array {
        $this->db->beginTransaction();

        try {
            $client = $this->db->fetchRow(
                'SELECT id FROM clients WHERE id = ? AND supprime_le IS NULL',
                [$clientId]
            );
            if ($client === null) {
                $this->db->rollBack();

                return ['ok' => false, 'erreur' => 'client_invalide', 'champ' => 'client_id', 'commandeId' => null];
            }

            $statutId = $this->trouverStatutId('en_attente');
            if ($statutId === null) {
                $this->db->rollBack();

                return ['ok' => false, 'erreur' => 'statut_introuvable', 'champ' => 'general', 'commandeId' => null];
            }

            $lignesPreparees = [];
            foreach ($lignesFusionnees as $produitId => $quantite) {
                $produit = $this->db->fetchRow(
                    'SELECT id, nom, prix_unitaire, stock FROM produits WHERE id = ? AND supprime_le IS NULL',
                    [$produitId]
                );
                if ($produit === null) {
                    $this->db->rollBack();

                    return ['ok' => false, 'erreur' => 'produit_invalide', 'champ' => 'lignes', 'commandeId' => null];
                }

                $stmt = $this->db->runQuery(
                    'UPDATE produits SET stock = stock - ? WHERE id = ? AND supprime_le IS NULL AND stock >= ?',
                    [$quantite, $produitId, $quantite]
                );
                if ($stmt->rowCount() < 1) {
                    $this->db->rollBack();

                    return ['ok' => false, 'erreur' => 'stock_insuffisant', 'champ' => 'lignes', 'commandeId' => null];
                }

                $lignesPreparees[] = [
                    'produit_id' => $produitId,
                    'quantite' => $quantite,
                    'prix_unitaire' => (float) $produit['prix_unitaire'],
                ];
            }

            $dateFinale = $dateCommande ?? gmdate('Y-m-d H:i:s');
            $this->db->runQuery(
                'INSERT INTO commandes (client_id, utilisateur_id, statut_id, date_commande, note, supprime_le)
                 VALUES (?, ?, ?, ?, ?, NULL)',
                [$clientId, $utilisateurId, $statutId, $dateFinale, $note]
            );
            $commandeId = (int) $this->db->lastInsertId();

            foreach ($lignesPreparees as $ligne) {
                $this->db->runQuery(
                    'INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire)
                     VALUES (?, ?, ?, ?)',
                    [$commandeId, $ligne['produit_id'], $ligne['quantite'], $ligne['prix_unitaire']]
                );
            }

            $this->db->commit();

            return ['ok' => true, 'erreur' => null, 'champ' => null, 'commandeId' => $commandeId];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Changes an order status inside a transaction, restoring product stock if cancelled.
     *
     * @return array{ok: bool, erreur: string|null, statut_precedent: string|null}
     */
    public function changerStatutEnTransaction(int $commandeId, string $nouveauStatut, callable $validerTransition): array
    {
        $this->db->beginTransaction();

        try {
            $row = $this->db->fetchRow(
                'SELECT c.id, c.supprime_le, s.libelle AS statut
                 FROM commandes c
                 JOIN statuts_commande s ON s.id = c.statut_id
                 WHERE c.id = ?',
                [$commandeId]
            );

            if ($row === null || $row['supprime_le'] !== null) {
                $this->db->rollBack();

                return ['ok' => false, 'erreur' => 'introuvable', 'statut_precedent' => null];
            }

            $statutActuel = (string) $row['statut'];
            $errTransition = $validerTransition($nouveauStatut, $statutActuel);
            if ($errTransition !== null) {
                $this->db->rollBack();

                return ['ok' => false, 'erreur' => $errTransition, 'statut_precedent' => $statutActuel];
            }

            $nouveauStatutId = $this->trouverStatutId($nouveauStatut);
            if ($nouveauStatutId === null) {
                $this->db->rollBack();

                return ['ok' => false, 'erreur' => 'statut_invalide', 'statut_precedent' => $statutActuel];
            }

            $this->db->runQuery(
                'UPDATE commandes SET statut_id = ? WHERE id = ? AND supprime_le IS NULL',
                [$nouveauStatutId, $commandeId]
            );

            if ($nouveauStatut === 'annulee') {
                $lignes = $this->db->fetchAll(
                    'SELECT produit_id, quantite FROM lignes_commande WHERE commande_id = ?',
                    [$commandeId]
                );
                foreach ($lignes as $ligne) {
                    $this->db->runQuery(
                        'UPDATE produits SET stock = stock + ? WHERE id = ?',
                        [(int) $ligne['quantite'], (int) $ligne['produit_id']]
                    );
                }
            }

            $this->db->commit();

            return ['ok' => true, 'erreur' => null, 'statut_precedent' => $statutActuel];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    public function supprimerCommande(int $id): bool
    {
        $stmt = $this->db->runQuery(
            'UPDATE commandes SET supprime_le = ? WHERE id = ? AND supprime_le IS NULL',
            [gmdate('Y-m-d H:i:s'), $id]
        );

        return $stmt->rowCount() > 0;
    }

    public function restaurerCommande(int $id): bool
    {
        $stmt = $this->db->runQuery(
            'UPDATE commandes SET supprime_le = NULL WHERE id = ? AND supprime_le IS NOT NULL',
            [$id]
        );

        return $stmt->rowCount() > 0;
    }

    /**
     * @param array{
     *     rechercheClient?: string|null,
     *     statutId?: int|null,
     *     dateDebut?: string|null,
     *     dateFin?: string|null,
     *     inclureSupprimes?: bool
     * } $filtres
     * @return array{0: string, 1: list<int|string>}
     */
    private function construireWhere(array $filtres): array
    {
        $conditions = [];
        $params = [];

        if (empty($filtres['inclureSupprimes'])) {
            $conditions[] = 'c.supprime_le IS NULL';
        }

        if (isset($filtres['rechercheClient']) && is_string($filtres['rechercheClient']) && $filtres['rechercheClient'] !== '') {
            $motif = '%' . mb_strtolower($filtres['rechercheClient'], 'UTF-8') . '%';
            $conditions[] = "(LOWER(cl.nom) LIKE ? OR LOWER(COALESCE(cl.prenom, '')) LIKE ? OR CAST(c.id AS TEXT) LIKE ?)";
            $params[] = $motif;
            $params[] = $motif;
            $params[] = $motif;
        }

        if (isset($filtres['statutId']) && is_int($filtres['statutId']) && $filtres['statutId'] > 0) {
            $conditions[] = 'c.statut_id = ?';
            $params[] = $filtres['statutId'];
        }

        if (isset($filtres['dateDebut']) && is_string($filtres['dateDebut']) && $filtres['dateDebut'] !== '') {
            $conditions[] = 'substr(c.date_commande, 1, 10) >= ?';
            $params[] = $filtres['dateDebut'];
        }

        if (isset($filtres['dateFin']) && is_string($filtres['dateFin']) && $filtres['dateFin'] !== '') {
            $conditions[] = 'substr(c.date_commande, 1, 10) <= ?';
            $params[] = $filtres['dateFin'];
        }

        if (!empty($filtres['enRetardSeulement'])) {
            $conditions[] = "s.libelle IN ('en_attente', 'payee') AND c.date_commande < datetime('now', '-3 days')";
        }

        $where = $conditions !== [] ? implode(' AND ', $conditions) : '1=1';

        return [$where, $params];
    }
}
