<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProduitController;
use App\Repository\CategorieRepository;
use App\Repository\ProduitRepository;
use App\Service\ProduitService;
use App\Utils\CsrfToken;
use App\Utils\Messages;
use App\Utils\ProduitValidator;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

final class ProduitTest extends TestCase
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
        $db->exec(
            'CREATE TABLE lignes_commande (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                commande_id INTEGER NOT NULL,
                produit_id INTEGER NOT NULL,
                quantite INTEGER NOT NULL,
                prix_unitaire REAL NOT NULL,
                FOREIGN KEY (produit_id) REFERENCES produits(id)
            )'
        );

        $db->runQuery("INSERT INTO categories (nom, description) VALUES ('Écriture', 'Stylos')");

        return $db;
    }

    private function creerService(SimplePdo $db): ProduitService
    {
        return new ProduitService(
            new ProduitRepository($db),
            new CategorieRepository($db),
            new ProduitValidator()
        );
    }

    public function testCreationValideEtNormalisationPrix(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);

        $res = $service->creerProduit([
            'id' => '999',
            'supprime_le' => '2026-01-01 00:00:00',
            'categorie_id' => '1',
            'reference' => '  ecr-001 ',
            'nom' => ' Stylo bille bleu ',
            'description' => 'Boîte de 10',
            'prix_unitaire' => '1 500,50',
            'stock' => '20',
            'seuil_alerte' => '5',
        ]);

        $this->assertTrue($res['ok']);
        $this->assertNotNull($res['produitId']);
        $this->assertNotSame(999, $res['produitId']);
        $this->assertNull($res['avertissement']);

        $depot = new ProduitRepository($db);
        $produit = $depot->trouverProduit($res['produitId']);
        $this->assertNotNull($produit);
        $this->assertSame('ECR-001', $produit['reference']);
        $this->assertSame('Stylo bille bleu', $produit['nom']);
        $this->assertSame(1500.5, $produit['prix_unitaire']);
        $this->assertSame(20, $produit['stock']);
        $this->assertSame(5, $produit['seuil_alerte']);
    }

    public function testReferenceEnDoubleRefuseeCreationEtModification(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);

        $p1 = $service->creerProduit([
            'categorie_id' => '1',
            'reference' => 'ECR-001',
            'nom' => 'Stylo bleu',
            'prix_unitaire' => '500',
            'stock' => '10',
            'seuil_alerte' => '2',
        ]);
        $p2 = $service->creerProduit([
            'categorie_id' => '1',
            'reference' => 'ECR-002',
            'nom' => 'Stylo noir',
            'prix_unitaire' => '500',
            'stock' => '10',
            'seuil_alerte' => '2',
        ]);

        // Duplicate on creation
        $dup = $service->creerProduit([
            'categorie_id' => '1',
            'reference' => 'ecr-001',
            'nom' => 'Doublon',
            'prix_unitaire' => '500',
            'stock' => '10',
            'seuil_alerte' => '2',
        ]);
        $this->assertFalse($dup['ok']);
        $this->assertSame(Messages::PRODUIT_REFERENCE_EXISTE, $dup['erreurs']['reference'] ?? null);

        // Self-reference allowed on modification
        $okSelf = $service->modifierProduit((int) $p1['produitId'], [
            'categorie_id' => '1',
            'reference' => 'ECR-001',
            'nom' => 'Stylo bleu maj',
            'prix_unitaire' => '600',
            'stock' => '10',
            'seuil_alerte' => '2',
        ]);
        $this->assertTrue($okSelf['ok']);

        // Other product's reference refused on modification
        $dupModif = $service->modifierProduit((int) $p2['produitId'], [
            'categorie_id' => '1',
            'reference' => 'ECR-001',
            'nom' => 'Stylo noir',
            'prix_unitaire' => '500',
            'stock' => '10',
            'seuil_alerte' => '2',
        ]);
        $this->assertFalse($dupModif['ok']);
        $this->assertSame(Messages::PRODUIT_REFERENCE_EXISTE, $dupModif['erreurs']['reference'] ?? null);
    }

    public function testCategorieInexistanteRefusee(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);

        $res = $service->creerProduit([
            'categorie_id' => '999',
            'reference' => 'ECR-010',
            'nom' => 'Feutre',
            'prix_unitaire' => '1000',
            'stock' => '5',
            'seuil_alerte' => '2',
        ]);

        $this->assertFalse($res['ok']);
        $this->assertSame(Messages::PRODUIT_CATEGORIE_INVALIDE, $res['erreurs']['categorie_id'] ?? null);
    }

    public function testPrixEtStockInvalidesRefuses(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);

        foreach (['0', '-100', 'abc', '12.345'] as $prixInvalide) {
            $res = $service->creerProduit([
                'categorie_id' => '1',
                'reference' => 'ECR-020',
                'nom' => 'Test',
                'prix_unitaire' => $prixInvalide,
                'stock' => '5',
                'seuil_alerte' => '1',
            ]);
            $this->assertFalse($res['ok']);
            $this->assertSame(Messages::PRODUIT_PRIX_INVALIDE, $res['erreurs']['prix_unitaire'] ?? null);
        }

        foreach (['-1', '1.5', 'abc'] as $stockInvalide) {
            $res = $service->creerProduit([
                'categorie_id' => '1',
                'reference' => 'ECR-021',
                'nom' => 'Test',
                'prix_unitaire' => '500',
                'stock' => $stockInvalide,
                'seuil_alerte' => '1',
            ]);
            $this->assertFalse($res['ok']);
            $this->assertSame(Messages::PRODUIT_STOCK_INVALIDE, $res['erreurs']['stock'] ?? null);
        }
    }

    public function testSuppressionLogiqueConserveLaLigneEtLesCommandes(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);
        $depot = new ProduitRepository($db);

        $res = $service->creerProduit([
            'categorie_id' => '1',
            'reference' => 'ECR-030',
            'nom' => 'Crayon HB',
            'prix_unitaire' => '300',
            'stock' => '50',
            'seuil_alerte' => '10',
        ]);
        $produitId = (int) $res['produitId'];

        $db->runQuery(
            'INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire) VALUES (1, ?, 2, 300)',
            [$produitId]
        );

        $supp = $service->supprimerProduit($produitId);
        $this->assertTrue($supp['ok']);
        $this->assertSame([], $depot->listerProduits());

        // Row and order line still exist in DB
        $row = $db->fetchRow('SELECT supprime_le FROM produits WHERE id = ?', [$produitId]);
        $this->assertNotNull($row);
        $this->assertNotNull($row['supprime_le']);

        $ligne = $db->fetchRow('SELECT id FROM lignes_commande WHERE produit_id = ?', [$produitId]);
        $this->assertNotNull($ligne);
    }

    public function testFiltreEnAlerte(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);
        $depot = new ProduitRepository($db);

        $service->creerProduit([
            'categorie_id' => '1',
            'reference' => 'ECR-040',
            'nom' => 'Stock OK',
            'prix_unitaire' => '500',
            'stock' => '20',
            'seuil_alerte' => '5',
        ]);
        $service->creerProduit([
            'categorie_id' => '1',
            'reference' => 'ECR-041',
            'nom' => 'Stock Bas',
            'prix_unitaire' => '500',
            'stock' => '4',
            'seuil_alerte' => '5',
        ]);

        $enAlerte = $depot->listerProduits(['alerteSeulement' => true]);
        $this->assertCount(1, $enAlerte);
        $this->assertSame('ECR-041', $enAlerte[0]['reference']);
    }

    public function testReferenceGenereeAutomatiquementSelonLaCategorie(): void
    {
        $db = $this->creerDb();
        $db->runQuery("INSERT INTO categories (nom, description) VALUES ('Papier', NULL)");
        $service = $this->creerService($db);
        $depot = new ProduitRepository($db);

        $donnees = [
            'categorie_id' => '1',
            'nom' => 'Stylo',
            'prix_unitaire' => '500',
            'stock' => '10',
            'seuil_alerte' => '2',
        ];

        $p1 = $service->creerProduit($donnees);
        $p2 = $service->creerProduit($donnees);
        $p3 = $service->creerProduit(array_merge($donnees, ['categorie_id' => '2']));
        $this->assertTrue($p1['ok']);
        $this->assertTrue($p2['ok']);
        $this->assertTrue($p3['ok']);

        $produit1 = $depot->trouverProduit((int) $p1['produitId']);
        $produit2 = $depot->trouverProduit((int) $p2['produitId']);
        $produit3 = $depot->trouverProduit((int) $p3['produitId']);
        $this->assertNotNull($produit1);
        $this->assertNotNull($produit2);
        $this->assertNotNull($produit3);
        $this->assertSame('ECR-001', $produit1['reference']);
        $this->assertSame('ECR-002', $produit2['reference']);
        $this->assertSame('PAP-001', $produit3['reference']);
    }

    public function testReferenceAutomatiqueIgnoreLesNumerosDesProduitsSupprimes(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);
        $depot = new ProduitRepository($db);

        $donnees = [
            'categorie_id' => '1',
            'nom' => 'Stylo',
            'prix_unitaire' => '500',
            'stock' => '10',
            'seuil_alerte' => '2',
        ];

        $p1 = $service->creerProduit($donnees);
        $service->supprimerProduit((int) $p1['produitId']);
        $p2 = $service->creerProduit($donnees);

        // ECR-001 is soft-deleted but still reserves its reference (UNIQUE).
        $produit2 = $depot->trouverProduit((int) $p2['produitId']);
        $this->assertNotNull($produit2);
        $this->assertSame('ECR-002', $produit2['reference']);
    }

    public function testReferenceFournieConserveeALaCreation(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);

        $res = $service->creerProduit([
            'categorie_id' => '1',
            'reference' => 'SPECIAL-77',
            'nom' => 'Produit spécial',
            'prix_unitaire' => '500',
            'stock' => '10',
            'seuil_alerte' => '2',
        ]);

        $this->assertTrue($res['ok']);
        $produit = (new ProduitRepository($db))->trouverProduit((int) $res['produitId']);
        $this->assertNotNull($produit);
        $this->assertSame('SPECIAL-77', $produit['reference']);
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

        $controller = new ProduitController(
            $app,
            new ProduitRepository($db),
            new CategorieRepository($db),
            $this->creerService($db),
            $session,
            new CsrfToken()
        );
        $controller->afficherFormulaireCreation();
    }
}
