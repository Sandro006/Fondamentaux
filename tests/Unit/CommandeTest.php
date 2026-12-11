<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Repository\CommandeRepository;
use App\Service\CommandeService;
use App\Utils\CommandeValidator;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class CommandeTest extends TestCase
{
    private function creerDb(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('PRAGMA foreign_keys = ON');

        $db->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle TEXT NOT NULL UNIQUE)');
        $db->exec('CREATE TABLE statuts_commande (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle TEXT NOT NULL UNIQUE)');
        $db->exec("INSERT INTO statuts_commande (libelle) VALUES ('en_attente'), ('payee'), ('livree'), ('annulee')");

        $db->exec(
            'CREATE TABLE utilisateurs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL
            )'
        );
        $db->exec("INSERT INTO utilisateurs (nom) VALUES ('Gestionnaire'), ('Employe')");

        $db->exec(
            'CREATE TABLE clients (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                prenom TEXT,
                email TEXT,
                telephone TEXT,
                supprime_le TEXT
            )'
        );
        $db->exec("INSERT INTO clients (nom, prenom, email, supprime_le) VALUES ('Rakoto', 'Jean', 'jean@test.mg', NULL)");
        $db->exec("INSERT INTO clients (nom, prenom, email, supprime_le) VALUES ('Rabe', 'Paul', 'paul@test.mg', '2026-01-01 00:00:00')");

        $db->exec(
            'CREATE TABLE produits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                reference TEXT NOT NULL UNIQUE,
                nom TEXT NOT NULL,
                prix_unitaire REAL NOT NULL,
                stock INTEGER NOT NULL,
                supprime_le TEXT
            )'
        );
        $db->exec("INSERT INTO produits (reference, nom, prix_unitaire, stock, supprime_le) VALUES ('STY-001', 'Stylo bleu', 1500, 10, NULL)");
        $db->exec("INSERT INTO produits (reference, nom, prix_unitaire, stock, supprime_le) VALUES ('CAH-001', 'Cahier 96p', 3000, 5, NULL)");
        $db->exec("INSERT INTO produits (reference, nom, prix_unitaire, stock, supprime_le) VALUES ('DEL-001', 'Produit supprimé', 2000, 10, '2026-01-01 00:00:00')");

        $db->exec(
            'CREATE TABLE commandes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client_id INTEGER NOT NULL,
                utilisateur_id INTEGER,
                statut_id INTEGER NOT NULL,
                date_commande TEXT NOT NULL,
                note TEXT,
                supprime_le TEXT,
                FOREIGN KEY (client_id) REFERENCES clients(id),
                FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),
                FOREIGN KEY (statut_id) REFERENCES statuts_commande(id)
            )'
        );

        $db->exec(
            'CREATE TABLE lignes_commande (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                commande_id INTEGER NOT NULL,
                produit_id INTEGER NOT NULL,
                quantite INTEGER NOT NULL,
                prix_unitaire REAL NOT NULL,
                UNIQUE (commande_id, produit_id),
                FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
                FOREIGN KEY (produit_id) REFERENCES produits(id)
            )'
        );

        $db->exec(
            'CREATE VIEW vue_totaux_commandes AS
             SELECT c.id AS commande_id,
                    c.client_id,
                    s.libelle AS statut,
                    c.date_commande,
                    c.supprime_le,
                    COALESCE(SUM(l.quantite * l.prix_unitaire), 0) AS total
             FROM commandes c
             JOIN statuts_commande s ON s.id = c.statut_id
             LEFT JOIN lignes_commande l ON l.commande_id = c.id
             GROUP BY c.id, c.client_id, s.libelle, c.date_commande, c.supprime_le'
        );

        return $db;
    }

    public function testCreationCommandeValideDiminueStockEtFigePrixBase(): void
    {
        $db = $this->creerDb();
        $depot = new CommandeRepository($db);
        $service = new CommandeService($depot, new CommandeValidator());

        $res = $service->creerCommande([
            'client_id' => '1',
            'note' => '  Livraison urgente  ',
            'total' => '1',
            'utilisateur_id' => '999',
            'lignes' => [
                ['produit_id' => '1', 'quantite' => '2', 'prix_unitaire' => '1'],
                ['produit_id' => '2', 'quantite' => '3', 'prix_unitaire' => '1'],
            ],
        ], 1);

        $this->assertTrue($res['ok']);
        $this->assertNotNull($res['commandeId']);

        $commande = $depot->trouverCommande($res['commandeId']);
        $this->assertNotNull($commande);
        $this->assertSame('en_attente', $commande['statut']);
        $this->assertSame(1, $commande['utilisateur_id']);
        $this->assertSame('Livraison urgente', $commande['note']);
        // 2 * 1500 + 3 * 3000 = 12000 (ignores client prix_unitaire/total)
        $this->assertEqualsWithDelta(12000.0, $commande['total'], 0.01);
        $this->assertEqualsWithDelta(12000.0, $depot->totalCommande($res['commandeId']), 0.01);

        $lignes = $depot->listerLignes($res['commandeId']);
        $this->assertCount(2, $lignes);
        $this->assertEqualsWithDelta(1500.0, $lignes[0]['prix_unitaire'], 0.01);

        $stock1 = $db->fetchRow('SELECT stock FROM produits WHERE id = 1');
        $stock2 = $db->fetchRow('SELECT stock FROM produits WHERE id = 2');
        $this->assertSame(8, (int) ($stock1['stock'] ?? -1));
        $this->assertSame(2, (int) ($stock2['stock'] ?? -1));
    }

    public function testFusionLignesEnDoubleEtControleStockCumule(): void
    {
        $db = $this->creerDb();
        $depot = new CommandeRepository($db);
        $service = new CommandeService($depot, new CommandeValidator());

        $res = $service->creerCommande([
            'client_id' => '1',
            'lignes' => [
                ['produit_id' => '1', 'quantite' => '4'],
                ['produit_id' => '1', 'quantite' => '3'],
            ],
        ], 1);

        $this->assertTrue($res['ok']);
        $lignes = $depot->listerLignes((int) $res['commandeId']);
        $this->assertCount(1, $lignes);
        $this->assertSame(7, $lignes[0]['quantite']);

        // Remaining stock is 3; requesting 2 + 2 = 4 must fail and rollback
        $echec = $service->creerCommande([
            'client_id' => '1',
            'lignes' => [
                ['produit_id' => '1', 'quantite' => '2'],
                ['produit_id' => '1', 'quantite' => '2'],
            ],
        ], 1);
        $this->assertFalse($echec['ok']);
    }

    public function testValidationRejetteEntreesInvalidesEtClientOuProduitSupprime(): void
    {
        $db = $this->creerDb();
        $depot = new CommandeRepository($db);
        $service = new CommandeService($depot, new CommandeValidator());

        // No lines
        $r1 = $service->creerCommande(['client_id' => '1', 'lignes' => []], 1);
        $this->assertFalse($r1['ok']);
        $this->assertArrayHasKey('lignes', $r1['erreurs']);

        // Deleted client
        $r2 = $service->creerCommande(['client_id' => '2', 'lignes' => [['produit_id' => '1', 'quantite' => '1']]], 1);
        $this->assertFalse($r2['ok']);
        $this->assertArrayHasKey('client_id', $r2['erreurs']);

        // Deleted product
        $r3 = $service->creerCommande(['client_id' => '1', 'lignes' => [['produit_id' => '3', 'quantite' => '1']]], 1);
        $this->assertFalse($r3['ok']);

        // Invalid quantities (0, negative, decimal, text)
        foreach (['0', '-2', '1.5', 'abc'] as $qte) {
            $rq = $service->creerCommande(['client_id' => '1', 'lignes' => [['produit_id' => '1', 'quantite' => $qte]]], 1);
            $this->assertFalse($rq['ok']);
        }
    }

    public function testRollbackCompletSiStockInsuffisantSurDeuxiemeLigne(): void
    {
        $db = $this->creerDb();
        $depot = new CommandeRepository($db);
        $service = new CommandeService($depot, new CommandeValidator());

        $res = $service->creerCommande([
            'client_id' => '1',
            'lignes' => [
                ['produit_id' => '1', 'quantite' => '4'],  // OK (stock 10)
                ['produit_id' => '2', 'quantite' => '99'], // Fails (stock 5)
            ],
        ], 1);

        $this->assertFalse($res['ok']);
        $this->assertSame(0, $depot->compterCommandes());

        // First product stock must be completely untouched
        $stock1 = $db->fetchRow('SELECT stock FROM produits WHERE id = 1');
        $this->assertSame(10, (int) ($stock1['stock'] ?? -1));
    }

    public function testTransitionsStatutAnnulationSuppressionEtRestauration(): void
    {
        $db = $this->creerDb();
        $depot = new CommandeRepository($db);
        $service = new CommandeService($depot, new CommandeValidator());

        $c1 = $service->creerCommande([
            'client_id' => '1',
            'lignes' => [['produit_id' => '1', 'quantite' => '3']],
        ], 1);
        $id1 = (int) $c1['commandeId'];

        // Active order cannot be deleted
        $this->assertFalse($service->supprimerCommande($id1)['ok']);

        // en_attente -> payee -> livree
        $this->assertTrue($service->changerStatut($id1, 'payee')['ok']);
        $this->assertTrue($service->changerStatut($id1, 'livree')['ok']);
        // Invalid transition livree -> en_attente
        $this->assertFalse($service->changerStatut($id1, 'en_attente')['ok']);

        // Delivered order can be soft-deleted and restored
        $this->assertTrue($service->supprimerCommande($id1)['ok']);
        $this->assertSame(0, $depot->compterCommandes());
        $this->assertSame(1, $depot->compterCommandes(['inclureSupprimes' => true]));
        $this->assertCount(1, $depot->listerLignes($id1));

        $this->assertTrue($service->restaurerCommande($id1)['ok']);
        $this->assertSame(1, $depot->compterCommandes());

        // Second order: cancellation restores stock
        $c2 = $service->creerCommande([
            'client_id' => '1',
            'lignes' => [['produit_id' => '1', 'quantite' => '2']],
        ], 1);
        $id2 = (int) $c2['commandeId'];

        $stockAvant = $db->fetchRow('SELECT stock FROM produits WHERE id = 1');
        $this->assertSame(5, (int) ($stockAvant['stock'] ?? -1));

        $this->assertTrue($service->changerStatut($id2, 'annulee')['ok']);
        $stockApres = $db->fetchRow('SELECT stock FROM produits WHERE id = 1');
        $this->assertSame(7, (int) ($stockApres['stock'] ?? -1));

        // Cancelled order can be soft-deleted
        $this->assertTrue($service->supprimerCommande($id2)['ok']);
    }

    public function testFiltresListeCommandes(): void
    {
        $db = $this->creerDb();
        $depot = new CommandeRepository($db);
        $service = new CommandeService($depot, new CommandeValidator());

        $c1 = $service->creerCommande(['client_id' => '1', 'lignes' => [['produit_id' => '1', 'quantite' => '1']]], 1);
        $c2 = $service->creerCommande(['client_id' => '1', 'lignes' => [['produit_id' => '2', 'quantite' => '1']]], 1);
        $service->changerStatut((int) $c2['commandeId'], 'payee');

        $statutPayeeId = $depot->trouverStatutId('payee');
        $this->assertSame(1, $depot->compterCommandes(['statutId' => $statutPayeeId]));
        $this->assertSame(2, $depot->compterCommandes(['rechercheClient' => 'rakoto']));
        $this->assertSame(1, $depot->compterCommandes(['rechercheClient' => (string) $c1['commandeId']]));
    }
}
