<?php

declare(strict_types=1);

namespace App\Repository;

use flight\database\SimplePdo;

/**
 * Queries soft-deleted records across clients, products, and orders for the trash page.
 */
final class CorbeilleRepository
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * @return list<array{id:int,nom:string,prenom:?string,email:?string,telephone:?string,supprime_le:string}>
     */
    public function listerClientsSupprimes(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT id, nom, prenom, email, telephone, supprime_le
             FROM clients
             WHERE supprime_le IS NOT NULL
             ORDER BY supprime_le DESC, id DESC'
        );

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id' => (int) $row['id'],
                'nom' => (string) $row['nom'],
                'prenom' => $row['prenom'] !== null ? (string) $row['prenom'] : null,
                'email' => $row['email'] !== null ? (string) $row['email'] : null,
                'telephone' => $row['telephone'] !== null ? (string) $row['telephone'] : null,
                'supprime_le' => (string) $row['supprime_le'],
            ];
        }

        return $out;
    }

    /**
     * @return list<array{id:int,reference:string,nom:string,categorie_nom:string,prix_unitaire:float,stock:int,supprime_le:string}>
     */
    public function listerProduitsSupprimes(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT p.id, p.reference, p.nom, c.nom AS categorie_nom, p.prix_unitaire, p.stock, p.supprime_le
             FROM produits p
             INNER JOIN categories c ON c.id = p.categorie_id
             WHERE p.supprime_le IS NOT NULL
             ORDER BY p.supprime_le DESC, p.id DESC'
        );

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id' => (int) $row['id'],
                'reference' => (string) $row['reference'],
                'nom' => (string) $row['nom'],
                'categorie_nom' => (string) $row['categorie_nom'],
                'prix_unitaire' => (float) $row['prix_unitaire'],
                'stock' => (int) $row['stock'],
                'supprime_le' => (string) $row['supprime_le'],
            ];
        }

        return $out;
    }

    /**
     * @return list<array{id:int,client_nom:string,client_prenom:?string,statut:string,date_commande:string,total:float,supprime_le:string}>
     */
    public function listerCommandesSupprimees(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT c.id, cl.nom AS client_nom, cl.prenom AS client_prenom,
                    s.libelle AS statut, c.date_commande, c.supprime_le,
                    COALESCE(v.total, 0) AS total
             FROM commandes c
             JOIN clients cl ON cl.id = c.client_id
             JOIN statuts_commande s ON s.id = c.statut_id
             LEFT JOIN vue_totaux_commandes v ON v.commande_id = c.id
             WHERE c.supprime_le IS NOT NULL
             ORDER BY c.supprime_le DESC, c.id DESC'
        );

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id' => (int) $row['id'],
                'client_nom' => (string) $row['client_nom'],
                'client_prenom' => $row['client_prenom'] !== null ? (string) $row['client_prenom'] : null,
                'statut' => (string) $row['statut'],
                'date_commande' => (string) $row['date_commande'],
                'total' => (float) $row['total'],
                'supprime_le' => (string) $row['supprime_le'],
            ];
        }

        return $out;
    }

    /**
     * @return 'ok'|'introuvable'|'reference'
     */
    public function supprimerClientDefinitivement(int $id): string
    {
        $row = $this->db->fetchRow('SELECT id FROM clients WHERE id = ? AND supprime_le IS NOT NULL', [$id]);
        if ($row === null) {
            return 'introuvable';
        }

        $refs = $this->db->fetchColumn('SELECT COUNT(*) FROM commandes WHERE client_id = ?', [$id]);
        if ((int) ($refs[0] ?? 0) > 0) {
            return 'reference';
        }

        $stmt = $this->db->runQuery('DELETE FROM clients WHERE id = ? AND supprime_le IS NOT NULL', [$id]);
        return $stmt->rowCount() > 0 ? 'ok' : 'introuvable';
    }

    /**
     * @return 'ok'|'introuvable'|'reference'
     */
    public function supprimerProduitDefinitivement(int $id): string
    {
        $row = $this->db->fetchRow('SELECT id FROM produits WHERE id = ? AND supprime_le IS NOT NULL', [$id]);
        if ($row === null) {
            return 'introuvable';
        }

        $refsCmd = $this->db->fetchColumn('SELECT COUNT(*) FROM lignes_commande WHERE produit_id = ?', [$id]);
        if ((int) ($refsCmd[0] ?? 0) > 0) {
            return 'reference';
        }

        $refsStock = $this->db->fetchColumn('SELECT COUNT(*) FROM mouvements_stock WHERE produit_id = ?', [$id]);
        if ((int) ($refsStock[0] ?? 0) > 0) {
            return 'reference';
        }

        $stmt = $this->db->runQuery('DELETE FROM produits WHERE id = ? AND supprime_le IS NOT NULL', [$id]);
        return $stmt->rowCount() > 0 ? 'ok' : 'introuvable';
    }

    /**
     * @return 'ok'|'introuvable'
     */
    public function supprimerCommandeDefinitivement(int $id): string
    {
        $stmt = $this->db->runQuery('DELETE FROM commandes WHERE id = ? AND supprime_le IS NOT NULL', [$id]);
        return $stmt->rowCount() > 0 ? 'ok' : 'introuvable';
    }
}
