<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\CommandeModel;
use App\Utils\Messages;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class CommandeModelTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    /** @var CommandeModel */
    private $model;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec('CREATE TABLE statuts_commande (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle TEXT NOT NULL UNIQUE)');
        $this->db->exec("INSERT INTO statuts_commande (libelle) VALUES ('en_attente'), ('payee')");
        $this->db->exec('CREATE TABLE clients (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL)');
        $this->db->exec("INSERT INTO clients (nom) VALUES ('Rakoto')");
        $this->db->exec('CREATE TABLE utilisateurs (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL)');
        $this->db->exec("INSERT INTO utilisateurs (nom) VALUES ('Gestionnaire')");
        $this->db->exec(
            'CREATE TABLE commandes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client_id INTEGER NOT NULL,
                utilisateur_id INTEGER,
                statut_id INTEGER NOT NULL,
                date_commande TEXT NOT NULL,
                note TEXT
            )'
        );
        $this->db->exec(
            'CREATE TABLE lignes_commande (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                commande_id INTEGER NOT NULL,
                produit_id INTEGER NOT NULL,
                quantite INTEGER NOT NULL,
                prix_unitaire REAL NOT NULL
            )'
        );

        $this->model = new CommandeModel($this->db);
    }

    public function testListerRetourneLesCommandesAvecLeLibelleDuStatut(): void
    {
        $this->db->exec("INSERT INTO commandes (client_id, statut_id, date_commande) VALUES (1, 1, '2026-12-15')");

        $commandes = $this->model->lister();

        $this->assertCount(1, $commandes);
        $this->assertSame('en_attente', $commandes[0]['statut']);
        $this->assertSame(1, (int) $commandes[0]['client_id']);
    }

    public function testListerRetourneUnTableauVideSansCommande(): void
    {
        $commandes = $this->model->lister();

        $this->assertSame([], $commandes);
        // L'API renvoie ce tableau vide tel quel : "[]" est un JSON valide.
        $this->assertSame('[]', json_encode($commandes));
    }

    public function testListerFiltreEtPagine(): void
    {
        $this->db->exec(
            "INSERT INTO commandes (client_id, statut_id, date_commande) VALUES
             (1, 1, '2026-12-15'), (1, 2, '2026-12-16'), (1, 2, '2026-12-17')"
        );

        $this->assertCount(3, $this->model->lister());
        $this->assertCount(2, $this->model->lister('payee'));
        $this->assertSame(3, $this->model->compter());
        $this->assertSame(2, $this->model->compter('payee'));

        $page2 = $this->model->lister(null, 1, 1);
        $this->assertCount(1, $page2);
        $this->assertSame(2, (int) $page2[0]['id']);
    }

    public function testTrouverCalculeLeTotalDesLignes(): void
    {
        $id = $this->model->creer([
            'client_id' => 1,
            'date_commande' => '2026-12-15',
            'statut_id' => 1,
        ]);
        $this->db->exec(
            "INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire)
             VALUES ($id, 1, 2, 5000), ($id, 2, 1, 2500)"
        );

        $commande = $this->model->trouver($id);

        if ($commande === null) {
            $this->fail('La commande devrait être trouvée.');
        }
        $this->assertSame(12500.0, (float) $commande['total']);
    }

    public function testValiderAccepteUneCommandeComplete(): void
    {
        $erreurs = CommandeModel::valider([
            'client_id' => 1,
            'date_commande' => '2026-12-15 10:00:00',
            'statut_id' => 1,
            'note' => 'Urgent',
        ]);

        $this->assertSame([], $erreurs);
    }

    public function testValiderRefuseLesChampsInvalides(): void
    {
        $erreurs = CommandeModel::valider([
            'client_id' => 0,
            'date_commande' => '15/12/2026',
            'statut_id' => 0,
            'note' => str_repeat('a', 256),
        ]);

        $this->assertArrayHasKey('client_id', $erreurs);
        $this->assertArrayHasKey('date_commande', $erreurs);
        $this->assertArrayHasKey('statut_id', $erreurs);
        $this->assertArrayHasKey('note', $erreurs);
    }

    public function testValiderExigeLeClientEtIgnoreLesChampsAbsents(): void
    {
        $erreurs = CommandeModel::valider([]);

        $this->assertSame(['client_id' => Messages::COMMANDE_CLIENT_REQUIS], $erreurs);
    }

    public function testTrouverRetourneLaCommandeOuNull(): void
    {
        $id = $this->model->creer([
            'client_id' => 1,
            'date_commande' => '2026-12-15',
            'statut_id' => 2,
            'note' => 'Urgent',
        ]);

        $commande = $this->model->trouver($id);

        if ($commande === null) {
            $this->fail('La commande créée devrait être trouvée.');
        }
        $this->assertSame('payee', $commande['statut']);
        $this->assertSame('Urgent', $commande['note']);
        $this->assertNull($this->model->trouver(999));
    }

    public function testCreerRetourneLIdentifiantCree(): void
    {
        $id = $this->model->creer([
            'client_id' => 1,
            'date_commande' => '2026-12-15',
            'statut_id' => 1,
        ]);

        $this->assertGreaterThan(0, $id);
        $this->assertSame(1, (int) $this->db->runQuery('SELECT COUNT(*) FROM commandes')->fetchColumn());
    }

    public function testModifierMetAJourLaCommande(): void
    {
        $id = $this->model->creer([
            'client_id' => 1,
            'date_commande' => '2026-12-15',
            'statut_id' => 1,
        ]);

        $modifie = $this->model->modifier($id, [
            'client_id' => 1,
            'date_commande' => '2026-12-16',
            'statut_id' => 2,
            'note' => 'Payée',
        ]);

        $this->assertTrue($modifie);
        $commande = $this->model->trouver($id);
        if ($commande === null) {
            $this->fail('La commande modifiée devrait être trouvée.');
        }
        $this->assertSame('2026-12-16', $commande['date_commande']);
        $this->assertSame('payee', $commande['statut']);
    }

    public function testModifierRetourneFalseSiLaCommandeNExistePas(): void
    {
        $modifie = $this->model->modifier(999, [
            'client_id' => 1,
            'date_commande' => '2026-12-15',
            'statut_id' => 1,
        ]);

        $this->assertFalse($modifie);
    }

    public function testSupprimerRetourneTruePuisFalse(): void
    {
        $id = $this->model->creer([
            'client_id' => 1,
            'date_commande' => '2026-12-15',
            'statut_id' => 1,
        ]);

        $this->assertTrue($this->model->supprimer($id));
        $this->assertNull($this->model->trouver($id));
        $this->assertFalse($this->model->supprimer($id));
    }
}
