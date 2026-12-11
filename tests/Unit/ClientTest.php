<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Repository\ClientRepository;
use App\Service\ClientService;
use App\Utils\ClientValidator;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    private function creerDb(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec(
            'CREATE TABLE clients (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                prenom TEXT,
                email TEXT,
                telephone TEXT,
                adresse TEXT,
                cree_par INTEGER,
                cree_le TEXT NOT NULL,
                supprime_le TEXT
            )'
        );
        $db->exec(
            'CREATE TABLE commandes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client_id INTEGER NOT NULL,
                FOREIGN KEY (client_id) REFERENCES clients(id)
            )'
        );

        return $db;
    }

    public function testFiltresTriEtPaginationClients(): void
    {
        $db = $this->creerDb();
        $depot = new ClientRepository($db);

        $idAlpha = $depot->creerClient('Alpha', 'Alice', 'alice@exemple.mg', '0340000001', 'Antananarivo', 1);
        $idBeta = $depot->creerClient('Beta', 'Bob', 'bob@exemple.mg', '0340000002', null, 1);
        $idGamma = $depot->creerClient('Gamma', 'Claire', 'claire@exemple.mg', '0340000003', null, 1);

        $db->runQuery('INSERT INTO commandes (client_id) VALUES (?)', [$idBeta]);
        $db->runQuery('INSERT INTO commandes (client_id) VALUES (?)', [$idBeta]);
        $db->runQuery('INSERT INTO commandes (client_id) VALUES (?)', [$idGamma]);

        $this->assertSame(3, $depot->compterClients());
        $this->assertSame(2, $depot->compterClients(['commandes' => 'avec']));
        $this->assertSame(1, $depot->compterClients(['commandes' => 'sans']));
        $this->assertSame(1, $depot->compterClients(['recherche' => 'bob']));

        $page1 = $depot->listerClients(['tri' => 'nom_asc', 'limite' => 2, 'decalage' => 0]);
        $page2 = $depot->listerClients(['tri' => 'nom_asc', 'limite' => 2, 'decalage' => 2]);
        $this->assertCount(2, $page1);
        $this->assertSame($idAlpha, $page1[0]['id']);
        $this->assertSame($idBeta, $page1[1]['id']);
        $this->assertCount(1, $page2);
        $this->assertSame($idGamma, $page2[0]['id']);

        $parCommandes = $depot->listerClients(['tri' => 'commandes_desc']);
        $this->assertSame($idBeta, $parCommandes[0]['id']);
        $this->assertSame(2, $parCommandes[0]['nb_commandes']);
    }

    public function testSuppressionLogiqueExclutDesListesEtComptages(): void
    {
        $db = $this->creerDb();
        $depot = new ClientRepository($db);
        $service = new ClientService($depot, new ClientValidator());

        $creation = $service->creerClient([
            'nom' => 'Rakoto',
            'prenom' => 'Jean',
            'email' => 'jean@exemple.mg',
            'telephone' => '0341234567',
            'adresse' => 'Lot II',
        ], 1);

        $this->assertTrue($creation['ok']);
        $clientId = $creation['clientId'];
        $this->assertNotNull($clientId);
        $this->assertSame(1, $depot->compterClients());

        $suppression = $service->supprimerClient($clientId);
        $this->assertTrue($suppression['ok']);
        $this->assertSame(0, $depot->compterClients());
        $this->assertSame([], $depot->listerClients());
    }

    public function testDetailClientEtCommandesAssociees(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle TEXT NOT NULL UNIQUE)');
        $db->exec('CREATE TABLE utilisateurs (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL, role_id INTEGER NOT NULL)');
        $db->exec('CREATE TABLE clients (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL, prenom TEXT, email TEXT, telephone TEXT, adresse TEXT, cree_par INTEGER, cree_le TEXT NOT NULL, supprime_le TEXT)');
        $db->exec('CREATE TABLE statuts_commande (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle TEXT NOT NULL UNIQUE)');
        $db->exec('CREATE TABLE commandes (id INTEGER PRIMARY KEY AUTOINCREMENT, client_id INTEGER NOT NULL, statut_id INTEGER NOT NULL, date_commande TEXT NOT NULL, supprime_le TEXT)');
        $db->exec('CREATE TABLE lignes_commande (id INTEGER PRIMARY KEY AUTOINCREMENT, commande_id INTEGER NOT NULL, produit_id INTEGER NOT NULL, quantite INTEGER NOT NULL, prix_unitaire REAL NOT NULL)');
        $db->exec(
            'CREATE VIEW vue_totaux_commandes AS
             SELECT c.id AS commande_id, c.client_id, s.libelle AS statut, c.date_commande, c.supprime_le,
                    COALESCE(SUM(l.quantite * l.prix_unitaire), 0) AS total
             FROM commandes c
             JOIN statuts_commande s ON s.id = c.statut_id
             LEFT JOIN lignes_commande l ON l.commande_id = c.id
             GROUP BY c.id, c.client_id, s.libelle, c.date_commande, c.supprime_le'
        );

        $db->runQuery("INSERT INTO roles (libelle) VALUES ('utilisateur')");
        $db->runQuery("INSERT INTO utilisateurs (nom, role_id) VALUES ('Lala Caisse', 1)");
        $db->runQuery("INSERT INTO statuts_commande (libelle) VALUES ('payee'), ('livree')");

        $depot = new ClientRepository($db);
        $clientId = $depot->creerClient('Rakoto', 'Andry', 'andry@exemple.mg', '0340000001', 'Antananarivo', 1);

        $db->runQuery("INSERT INTO commandes (client_id, statut_id, date_commande) VALUES (?, 1, '2026-11-20 08:50:00')", [$clientId]);
        $cmd1 = (int) $db->lastInsertId();
        $db->runQuery('INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire) VALUES (?, 1, 3, 1100)', [$cmd1]);

        $detail = $depot->trouverDetailClient($clientId);
        $this->assertNotNull($detail);
        $this->assertSame('Lala Caisse', $detail['createur_nom']);
        $this->assertSame('utilisateur', $detail['createur_role']);

        $commandes = $depot->listerCommandesClient($clientId);
        $this->assertCount(1, $commandes);
        $this->assertSame('payee', $commandes[0]['statut']);
        $this->assertSame(3300.0, $commandes[0]['total']);
    }
}
