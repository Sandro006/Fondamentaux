<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AdminMiddleware;
use App\Repository\ReinitialisationRepository;
use App\Repository\UtilisateurRepository;
use App\Repository\VerificationEmailRepository;
use App\Service\AdminUtilisateurService;
use App\Service\Mailer;
use App\Service\VerificationEmailService;
use App\Utils\Config;
use App\Utils\InscriptionValidator;
use App\Utils\Messages;
use App\Utils\PasswordHasher;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

final class MailerEspionAdmin implements Mailer
{
    /** @var list<array{destinataire: string, sujet: string, corps: string}> */
    public $messages = [];

    public function envoyer(string $destinataire, string $sujet, string $corps): void
    {
        $this->messages[] = [
            'destinataire' => $destinataire,
            'sujet' => $sujet,
            'corps' => $corps,
        ];
    }
}

final class AdminUtilisateurTest extends TestCase
{
    private function creerDb(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle TEXT NOT NULL UNIQUE)');
        $db->exec(
            'CREATE TABLE langues (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                code TEXT NOT NULL UNIQUE,
                libelle TEXT NOT NULL
            )'
        );
        $db->exec(
            'CREATE TABLE utilisateurs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                mot_de_passe_hash TEXT NOT NULL,
                role_id INTEGER NOT NULL,
                langue_id INTEGER NOT NULL,
                notifications INTEGER NOT NULL,
                est_actif INTEGER NOT NULL,
                email_verifie_le TEXT,
                tentatives_echec INTEGER NOT NULL,
                bloque_jusqua TEXT,
                cree_le TEXT NOT NULL,
                FOREIGN KEY (role_id) REFERENCES roles(id),
                FOREIGN KEY (langue_id) REFERENCES langues(id)
            )'
        );
        $db->exec(
            'CREATE TABLE verifications_email (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                utilisateur_id INTEGER NOT NULL,
                email TEXT NOT NULL,
                jeton_hash TEXT NOT NULL UNIQUE,
                expire_le TEXT NOT NULL,
                utilise_le TEXT,
                cree_le TEXT NOT NULL,
                FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
            )'
        );
        $db->exec(
            'CREATE TABLE demandes_reinitialisation (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email_hash TEXT NOT NULL,
                ip_hash TEXT NOT NULL,
                cree_le TEXT NOT NULL
            )'
        );

        // ids: 1 utilisateur, 2 gestionnaire, 3 administrateur
        $db->runQuery("INSERT INTO roles (libelle) VALUES ('utilisateur'), ('gestionnaire'), ('administrateur')");
        $db->runQuery("INSERT INTO langues (code, libelle) VALUES ('fr', 'Français')");

        return $db;
    }

    private function creerService(SimplePdo $db, MailerEspionAdmin $mailer): AdminUtilisateurService
    {
        $utilisateurs = new UtilisateurRepository($db);
        $verificationEmails = new VerificationEmailService(
            $utilisateurs,
            new VerificationEmailRepository($db),
            new ReinitialisationRepository($db),
            new InscriptionValidator(),
            $mailer,
            new Config(['app' => ['base_url' => '/']]),
            $db
        );

        return new AdminUtilisateurService(
            $utilisateurs,
            new VerificationEmailRepository($db),
            $verificationEmails
        );
    }

    private function creerUtilisateur(
        SimplePdo $db,
        string $email,
        int $roleId = 1,
        ?string $verifieLe = null
    ): int {
        $db->runQuery(
            'INSERT INTO utilisateurs
                (nom, email, mot_de_passe_hash, role_id, langue_id, notifications,
                 est_actif, email_verifie_le, tentatives_echec, bloque_jusqua, cree_le)
             VALUES (?, ?, ?, ?, 1, 1, 1, ?, 0, NULL, ?)',
            [
                'Utilisateur ' . $email,
                $email,
                (new PasswordHasher())->hacherMotDePasse('Passw0rd!'),
                $roleId,
                $verifieLe,
                '2026-01-01 00:00:00',
            ]
        );

        return (int) $db->lastInsertId();
    }

    public function testChangerRoleMetAJourLeCompte(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db, new MailerEspionAdmin());
        $id = $this->creerUtilisateur($db, 'lala@papeterie.test', 1);

        $resultat = $service->changerRole($id, 'gestionnaire');

        $this->assertTrue($resultat['ok']);
        $this->assertSame('gestionnaire', $resultat['utilisateur']['role'] ?? null);
        $this->assertSame(2, $resultat['utilisateur']['role_id'] ?? null);

        $ligne = $db->fetchRow('SELECT role_id FROM utilisateurs WHERE id = ?', [$id]);
        $this->assertSame(2, (int) ($ligne['role_id'] ?? 0));
    }

    public function testDernierAdministrateurNePeutPasEtreRetrograde(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db, new MailerEspionAdmin());
        $id = $this->creerUtilisateur($db, 'admin@papeterie.test', 3);

        $resultat = $service->changerRole($id, 'utilisateur');

        $this->assertFalse($resultat['ok']);
        $this->assertSame(Messages::ADMIN_DERNIER_ADMIN, $resultat['erreur']);

        $ligne = $db->fetchRow('SELECT role_id FROM utilisateurs WHERE id = ?', [$id]);
        $this->assertSame(3, (int) ($ligne['role_id'] ?? 0));
    }

    public function testAdministrateurPeutEtreRetrogradeSiUnAutreAdminExiste(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db, new MailerEspionAdmin());
        $this->creerUtilisateur($db, 'admin1@papeterie.test', 3);
        $id = $this->creerUtilisateur($db, 'admin2@papeterie.test', 3);

        $resultat = $service->changerRole($id, 'gestionnaire');

        $this->assertTrue($resultat['ok']);
    }

    public function testRoleInvalideRefuse(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db, new MailerEspionAdmin());
        $id = $this->creerUtilisateur($db, 'lala@papeterie.test', 1);

        $resultat = $service->changerRole($id, 'super-admin');

        $this->assertFalse($resultat['ok']);
        $this->assertSame(Messages::ADMIN_ROLE_INVALIDE, $resultat['erreur']);
    }

    public function testUtilisateurInconnuRefuse(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db, new MailerEspionAdmin());

        $resultat = $service->changerRole(999, 'gestionnaire');

        $this->assertFalse($resultat['ok']);
        $this->assertSame(Messages::UTILISATEUR_INTROUVABLE, $resultat['erreur']);
    }

    public function testRenvoyerVerificationEnvoieUnMail(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspionAdmin();
        $service = $this->creerService($db, $mailer);
        $id = $this->creerUtilisateur($db, 'lala@papeterie.test', 1);

        $resultat = $service->renvoyerVerification($id, '10.0.0.1');

        $this->assertTrue($resultat['ok']);
        $this->assertCount(1, $mailer->messages);
        $this->assertSame('lala@papeterie.test', $mailer->messages[0]['destinataire']);

        $jetons = $db->fetchColumn(
            'SELECT COUNT(*) FROM verifications_email WHERE utilisateur_id = ?',
            [$id]
        );
        $this->assertSame(1, (int) ($jetons[0] ?? 0));
    }

    public function testRenvoyerVerificationRefuseSiDejaVerifie(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspionAdmin();
        $service = $this->creerService($db, $mailer);
        $id = $this->creerUtilisateur($db, 'lala@papeterie.test', 1, '2026-01-01 00:00:00');

        $resultat = $service->renvoyerVerification($id, '10.0.0.1');

        $this->assertFalse($resultat['ok']);
        $this->assertSame(Messages::ADMIN_EMAIL_DEJA_VERIFIE, $resultat['erreur']);
        $this->assertCount(0, $mailer->messages);
    }

    public function testAnnulerVerificationInvalideLesJetons(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspionAdmin();
        $service = $this->creerService($db, $mailer);
        $id = $this->creerUtilisateur($db, 'lala@papeterie.test', 1);

        $service->renvoyerVerification($id, '10.0.0.1');
        $this->assertTrue($service->annulerVerification($id));

        $ligne = $db->fetchRow('SELECT utilise_le FROM verifications_email WHERE utilisateur_id = ?', [$id]);
        $this->assertNotNull($ligne['utilise_le'] ?? null);

        $etat = $service->lister();
        $this->assertNull($etat[0]['en_attente'] ?? null);
    }

    public function testAnnulerVerificationUtilisateurInconnu(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db, new MailerEspionAdmin());

        $this->assertFalse($service->annulerVerification(999));
    }

    public function testListerMontreRoleEtVerificationEnAttente(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspionAdmin();
        $service = $this->creerService($db, $mailer);
        $id = $this->creerUtilisateur($db, 'lala@papeterie.test', 2);

        $service->renvoyerVerification($id, '10.0.0.1');

        $liste = $service->lister();

        $this->assertCount(1, $liste);
        $this->assertSame('gestionnaire', $liste[0]['role']);
        $this->assertNull($liste[0]['email_verifie_le']);
        $this->assertSame('lala@papeterie.test', $liste[0]['en_attente']['email'] ?? null);
        $this->assertSame(
            ['administrateur', 'gestionnaire', 'utilisateur'],
            $service->listerRoles()
        );
    }

    public function testAdminMiddlewareRefuseUnNonAdmin(): void
    {
        $session = $this->creerSession([
            'id' => 1,
            'role' => 'gestionnaire',
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt'])
            ->getMock();
        $app->expects($this->once())
            ->method('halt')
            ->with(403, Messages::ACCES_REFUSE);

        $middleware = new AdminMiddleware($app, $session);
        $middleware->before([]);
    }

    public function testAdminMiddlewareRefuseUnVisiteur(): void
    {
        $session = $this->creerSession([]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt'])
            ->getMock();
        $app->expects($this->once())
            ->method('halt')
            ->with(403, Messages::ACCES_REFUSE);

        $middleware = new AdminMiddleware($app, $session);
        $middleware->before([]);
    }

    public function testAdminMiddlewareLaissePasserUnAdmin(): void
    {
        $session = $this->creerSession([
            'id' => 1,
            'role' => 'administrateur',
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt'])
            ->getMock();
        $app->expects($this->never())->method('halt');

        $middleware = new AdminMiddleware($app, $session);
        $middleware->before([]);
    }

    /**
     * @param array<string, mixed> $utilisateur
     */
    private function creerSession(array $utilisateur): Session
    {
        $session = new Session(['test_mode' => true, 'save_path' => sys_get_temp_dir()]);

        if ($utilisateur !== []) {
            $session->set('utilisateur', $utilisateur);
        }

        return $session;
    }
}
