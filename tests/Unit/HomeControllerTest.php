<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\HomeController;
use App\Repository\ProduitRepository;
use App\Repository\TableauDeBordRepository;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

final class HomeControllerTest extends TestCase
{
    /**
     * @param array<string, mixed> $donnees
     */
    private function creerSession(array $donnees = []): Session
    {
        $session = new Session(['test_mode' => true, 'save_path' => sys_get_temp_dir()]);

        foreach ($donnees as $cle => $valeur) {
            $session->set($cle, $valeur);
        }

        return $session;
    }

    private function creerDepot(): TableauDeBordRepository
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE clients (id INTEGER PRIMARY KEY, nom TEXT NOT NULL, prenom TEXT, supprime_le TEXT)');
        $db->exec('CREATE TABLE statuts_commande (id INTEGER PRIMARY KEY, libelle TEXT NOT NULL UNIQUE)');
        $db->exec("INSERT INTO statuts_commande (libelle) VALUES ('en_attente'), ('payee'), ('livree'), ('annulee')");
        $db->exec(
            'CREATE TABLE produits (
                id INTEGER PRIMARY KEY, reference TEXT, nom TEXT,
                stock INTEGER NOT NULL,
                seuil_alerte INTEGER NOT NULL, supprime_le TEXT
            )'
        );
        $db->exec(
            'CREATE TABLE commandes (
                id INTEGER PRIMARY KEY, client_id INTEGER, statut_id INTEGER,
                date_commande TEXT, supprime_le TEXT
            )'
        );
        $db->exec(
            'CREATE TABLE lignes_commande (
                id INTEGER PRIMARY KEY, commande_id INTEGER NOT NULL,
                produit_id INTEGER NOT NULL, quantite INTEGER NOT NULL,
                prix_unitaire REAL NOT NULL
            )'
        );
        $db->exec(
            'CREATE TABLE vue_totaux_commandes (
                commande_id INTEGER, client_id INTEGER, statut TEXT,
                date_commande TEXT, supprime_le TEXT, total REAL
            )'
        );

        return new TableauDeBordRepository($db);
    }

    private function creerDepotProduits(): ProduitRepository
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE categories (id INTEGER PRIMARY KEY, nom TEXT NOT NULL)');
        $db->exec(
            'CREATE TABLE produits (
                id INTEGER PRIMARY KEY, categorie_id INTEGER NOT NULL,
                reference TEXT, nom TEXT, description TEXT, prix_unitaire REAL,
                stock INTEGER, seuil_alerte INTEGER, supprime_le TEXT
            )'
        );

        return new ProduitRepository($db);
    }

    private function creerRequete(): Request
    {
        return new Request([
            'url' => '/',
            'base' => '/',
            'method' => 'GET',
            'type' => 'text/html',
            'query' => new Collection(),
            'data' => new Collection(),
        ]);
    }

    public function testVisiteurVoitLaPageDAccueilPublique(): void
    {
        // render() is a mapped Engine method (via __call), not a real method
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'landing/index',
                $this->callback(static function (array $data): bool {
                    return isset($data['title'], $data['produits'])
                        && is_array($data['produits']);
                })
            );

        $controller = new HomeController(
            $app,
            $this->creerSession(),
            $this->creerDepot(),
            $this->creerDepotProduits()
        );
        $controller->index();
    }

    public function testUtilisateurEstRedirigeVersLaNouvelleCommande(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('redirect')
            ->with('/commandes/nouvelle');

        $session = $this->creerSession([
            'utilisateur' => [
                'id' => 1,
                'nom' => 'Lala',
                'email' => 'lala@papeterie.test',
                'role_id' => 1,
                'role' => 'utilisateur',
            ],
        ]);

        $controller = new HomeController($app, $session, $this->creerDepot(), $this->creerDepotProduits());
        $controller->index();
    }

    public function testGestionnaireVoitLeTableauDeBord(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();

        $app->method('request')->willReturn($this->creerRequete());

        $app->expects($this->once())
            ->method('render')
            ->with(
                'accueil/index',
                $this->callback(static function (array $data): bool {
                    $indicateurs = $data['indicateurs'] ?? null;

                    return isset($data['page'], $data['utilisateur'], $data['peut_voir_ca'])
                        && $data['page'] === 'accueil'
                        && $data['peut_voir_ca'] === true
                        && is_array($indicateurs)
                        && ($indicateurs['clients'] ?? null) === 0
                        && ($indicateurs['commandes'] ?? null) === 0;
                })
            );

        $session = $this->creerSession([
            'utilisateur' => [
                'id' => 2,
                'nom' => 'Hery',
                'email' => 'gestion@papeterie.test',
                'role_id' => 2,
                'role' => 'gestionnaire',
            ],
        ]);

        $controller = new HomeController($app, $session, $this->creerDepot(), $this->creerDepotProduits());
        $controller->index();
    }
}
