<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\StockController;
use App\Repository\CategorieRepository;
use App\Repository\ProduitRepository;
use App\Repository\StockRepository;
use App\Service\StockService;
use App\Utils\CsrfToken;
use App\Utils\Messages;
use App\Utils\StockValidator;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

final class StockTest extends TestCase
{
    private function creerDb(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec(
            'CREATE TABLE categories (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL UNIQUE,
                description TEXT
            )'
        );
        $db->exec(
            'CREATE TABLE produits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                categorie_id INTEGER NOT NULL,
                reference TEXT NOT NULL UNIQUE,
                nom TEXT NOT NULL,
                description TEXT,
                prix_unitaire REAL NOT NULL,
                stock INTEGER NOT NULL,
                seuil_alerte INTEGER NOT NULL,
                supprime_le TEXT,
                FOREIGN KEY (categorie_id) REFERENCES categories(id)
            )'
        );

        $db->runQuery("INSERT INTO categories (nom, description) VALUES ('Écriture', 'Stylos')");
        $db->runQuery(
            "INSERT INTO produits (categorie_id, reference, nom, description, prix_unitaire, stock, seuil_alerte, supprime_le)
             VALUES (1, 'ECR-001', 'Stylo bleu', NULL, 500, 10, 5, NULL),
                    (1, 'ECR-002', 'Crayon HB', NULL, 300, 3, 5, NULL),
                    (1, 'ECR-003', 'Gomme', NULL, 200, 0, 2, NULL),
                    (1, 'ECR-999', 'Supprimé', NULL, 100, 99, 1, '2026-01-01 00:00:00')"
        );

        return $db;
    }

    private function creerService(SimplePdo $db): StockService
    {
        return new StockService(new StockRepository($db), new StockValidator());
    }

    public function testEntreeEtSortieStockEnTransaction(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);

        $entree = $service->ajusterStock(1, [
            'operation' => 'entree',
            'quantite' => '15',
            'seuil_alerte' => '6',
        ]);
        $this->assertTrue($entree['ok']);
        $this->assertSame(25, $entree['stock']);
        $this->assertNull($entree['avertissement']);

        $sortie = $service->ajusterStock(1, [
            'operation' => 'sortie',
            'quantite' => '5',
        ]);
        $this->assertTrue($sortie['ok']);
        $this->assertSame(20, $sortie['stock']);
    }

    public function testSortieRefuseeSiStockInsuffisant(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);

        $res = $service->ajusterStock(1, [
            'operation' => 'sortie',
            'quantite' => '50',
        ]);

        $this->assertFalse($res['ok']);
        $this->assertSame(Messages::STOCK_INSUFFISANT, $res['erreurs']['general'] ?? null);
        $this->assertSame(10, $res['stock']);
    }

    public function testInventaireAvertitSiSeuilSuperieurAuStock(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);

        $res = $service->ajusterStock(1, [
            'operation' => 'definir',
            'quantite' => '2',
            'seuil_alerte' => '5',
        ]);

        $this->assertTrue($res['ok']);
        $this->assertSame(2, $res['stock']);
        $this->assertSame(Messages::PRODUIT_AVERTISSEMENT_SEUIL, $res['avertissement']);
    }

    public function testResumeStockExclutProduitsSupprimes(): void
    {
        $db = $this->creerDb();
        $resume = (new StockRepository($db))->resumeStock();

        $this->assertSame(3, $resume['total_produits']);
        $this->assertSame(13, $resume['total_unites']);
        $this->assertSame(2, $resume['en_alerte']);
        $this->assertSame(1, $resume['en_rupture']);
    }

    public function testSeulLeRoleGestionnaireEstAutorise(): void
    {
        $db = $this->creerDb();

        foreach (['utilisateur', 'administrateur'] as $roleRefuse) {
            $session = new Session(['test_mode' => true, 'save_path' => sys_get_temp_dir()]);
            $session->set('utilisateur', [
                'id' => 1,
                'nom' => 'Test',
                'email' => 'test@papeterie.test',
                'role_id' => 1,
                'role' => $roleRefuse,
            ]);

            $app = $this->getMockBuilder(Engine::class)
                ->disableOriginalConstructor()
                ->addMethods(['halt'])
                ->getMock();
            $app->expects($this->once())
                ->method('halt')
                ->with(403, Messages::ACCES_REFUSE);

            $controller = new StockController(
                $app,
                new StockRepository($db),
                new ProduitRepository($db),
                new CategorieRepository($db),
                $this->creerService($db),
                $session,
                new CsrfToken()
            );
            $controller->index();
        }
    }
}
