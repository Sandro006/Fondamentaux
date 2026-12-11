<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CategorieController;
use App\Repository\CategorieRepository;
use App\Service\CategorieService;
use App\Utils\CategorieValidator;
use App\Utils\CsrfToken;
use App\Utils\Messages;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

final class CategorieTest extends TestCase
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

        return $db;
    }

    private function creerService(SimplePdo $db): CategorieService
    {
        return new CategorieService(
            new CategorieRepository($db),
            new CategorieValidator()
        );
    }

    public function testCreationValide(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);

        $res = $service->creerCategorie([
            'nom' => '  Écriture  ',
            'description' => 'Stylos et crayons',
        ]);

        $this->assertTrue($res['ok']);
        $this->assertNotNull($res['categorieId']);

        $depot = new CategorieRepository($db);
        $cat = $depot->trouverCategorie($res['categorieId']);
        $this->assertNotNull($cat);
        $this->assertSame('Écriture', $cat['nom']);
        $this->assertSame('Stylos et crayons', $cat['description']);
    }

    public function testNomEnDoubleRefuseMemeAvecCasseDifferente(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);

        $service->creerCategorie(['nom' => 'Papier']);
        $res = $service->creerCategorie(['nom' => 'papier']);

        $this->assertFalse($res['ok']);
        $this->assertSame(Messages::CATEGORIE_NOM_EXISTE, $res['erreurs']['nom'] ?? null);
    }

    public function testNomVideRefuse(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);

        $res = $service->creerCategorie(['nom' => '   ']);

        $this->assertFalse($res['ok']);
        $this->assertSame(Messages::CATEGORIE_NOM_REQUIS, $res['erreurs']['nom'] ?? null);
    }

    public function testSuppressionRefuseeSiProduitsExistent(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);

        $cat = $service->creerCategorie(['nom' => 'Fournitures']);
        $catId = (int) $cat['categorieId'];

        // Even a soft-deleted product still blocks category deletion (FK constraint).
        $db->runQuery(
            'INSERT INTO produits
                (categorie_id, reference, nom, description, prix_unitaire, stock, seuil_alerte, supprime_le)
             VALUES (?, ?, ?, NULL, ?, ?, ?, ?)',
            [$catId, 'FOU-001', 'Agrafeuse', 5000.0, 4, 2, '2026-01-01 00:00:00']
        );

        $res = $service->supprimerCategorie($catId);

        $this->assertFalse($res['ok']);
        $this->assertSame(Messages::CATEGORIE_CONTIENT_PRODUITS, $res['erreurs']['general'] ?? null);
    }

    public function testSuppressionAccepteeSiAucunProduit(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);

        $cat = $service->creerCategorie(['nom' => 'Scolaire']);
        $catId = (int) $cat['categorieId'];

        $res = $service->supprimerCategorie($catId);

        $this->assertTrue($res['ok']);
        $this->assertNull((new CategorieRepository($db))->trouverCategorie($catId));
    }

    public function testUtilisateurNonAutoriseRecoit403(): void
    {
        $db = $this->creerDb();
        $session = new Session(['test_mode' => true, 'save_path' => sys_get_temp_dir()]);
        $session->set('utilisateur', [
            'id' => 2,
            'nom' => 'Lala',
            'email' => 'lala@papeterie.test',
            'role_id' => 1,
            'role' => 'utilisateur',
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt'])
            ->getMock();
        $app->expects($this->once())
            ->method('halt')
            ->with(403, Messages::ACCES_REFUSE);

        $controller = new CategorieController(
            $app,
            new CategorieRepository($db),
            $this->creerService($db),
            $session,
            new CsrfToken()
        );
        $controller->afficherFormulaireCreation();
    }
}
