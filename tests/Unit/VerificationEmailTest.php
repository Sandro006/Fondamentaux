<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\EmailVerifieMiddleware;
use App\Repository\ReinitialisationRepository;
use App\Repository\UtilisateurRepository;
use App\Repository\VerificationEmailRepository;
use App\Service\Mailer;
use App\Service\VerificationEmailService;
use App\Utils\Config;
use App\Utils\InscriptionValidator;
use App\Utils\Messages;
use App\Utils\PasswordHasher;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

final class MailerEspionVerification implements Mailer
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

final class VerificationEmailTest extends TestCase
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

        $db->runQuery("INSERT INTO roles (libelle) VALUES ('utilisateur')");
        $db->runQuery("INSERT INTO langues (code, libelle) VALUES ('fr', 'Français')");

        return $db;
    }

    private function creerService(SimplePdo $db, MailerEspionVerification $mailer): VerificationEmailService
    {
        return new VerificationEmailService(
            new UtilisateurRepository($db),
            new VerificationEmailRepository($db),
            new ReinitialisationRepository($db),
            new InscriptionValidator(),
            $mailer,
            new Config(['app' => ['base_url' => '/']]),
            $db
        );
    }

    private function creerUtilisateur(
        SimplePdo $db,
        string $email = 'lala@papeterie.test',
        ?string $verifieLe = null
    ): int {
        $db->runQuery(
            'INSERT INTO utilisateurs
                (nom, email, mot_de_passe_hash, role_id, langue_id, notifications,
                 est_actif, email_verifie_le, tentatives_echec, bloque_jusqua, cree_le)
             VALUES (?, ?, ?, 1, 1, 1, 1, ?, 0, NULL, ?)',
            [
                'Lala Caisse',
                $email,
                (new PasswordHasher())->hacherMotDePasse('Passw0rd!'),
                $verifieLe,
                '2026-01-01 00:00:00',
            ]
        );

        return (int) $db->lastInsertId();
    }

    /**
     * @param list<array{destinataire: string, sujet: string, corps: string}> $messages
     */
    private function extraireJeton(array $messages): string
    {
        $corps = $messages[0]['corps'] ?? '';
        $this->assertSame(1, preg_match('#verification-email/([a-f0-9]{64})#', $corps, $correspondances));

        return $correspondances[1] ?? '';
    }

    public function testInscriptionEnvoieUnLienEtNeVerifiePasLeCompte(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspionVerification();
        $service = $this->creerService($db, $mailer);
        $id = $this->creerUtilisateur($db);

        $resultat = $service->envoyer($id, '10.0.0.1');

        $this->assertTrue($resultat['ok']);
        $this->assertCount(1, $mailer->messages);
        $this->assertSame('lala@papeterie.test', $mailer->messages[0]['destinataire']);

        $ligne = $db->fetchRow('SELECT email_verifie_le FROM utilisateurs WHERE id = ?', [$id]);
        $this->assertNull($ligne['email_verifie_le'] ?? null);

        $jeton = $db->fetchRow('SELECT email, jeton_hash FROM verifications_email WHERE utilisateur_id = ?', [$id]);
        $this->assertSame('lala@papeterie.test', $jeton['email'] ?? null);

        // The clear token only exists in the e-mail.
        $clair = $this->extraireJeton($mailer->messages);
        $this->assertNotSame($clair, $jeton['jeton_hash'] ?? null);
        $this->assertSame(hash('sha256', $clair), $jeton['jeton_hash'] ?? null);
    }

    public function testJetonValideVerifieLAdresse(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspionVerification();
        $service = $this->creerService($db, $mailer);
        $id = $this->creerUtilisateur($db);

        $service->envoyer($id, '10.0.0.1');
        $jeton = $this->extraireJeton($mailer->messages);

        $resultat = $service->confirmer($jeton);

        $this->assertTrue($resultat['ok']);
        $this->assertSame($id, $resultat['utilisateur_id']);
        $this->assertFalse($resultat['change']);

        $ligne = $db->fetchRow('SELECT email_verifie_le FROM utilisateurs WHERE id = ?', [$id]);
        $this->assertNotNull($ligne['email_verifie_le'] ?? null);

        $used = $db->fetchRow('SELECT utilise_le FROM verifications_email WHERE utilisateur_id = ?', [$id]);
        $this->assertNotNull($used['utilise_le'] ?? null);
    }

    public function testJetonExpireRefuse(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspionVerification();
        $service = $this->creerService($db, $mailer);
        $id = $this->creerUtilisateur($db);

        (new VerificationEmailRepository($db))->creerJeton(
            $id,
            'lala@papeterie.test',
            hash('sha256', 'jeton-expire'),
            '2020-01-01 00:00:00'
        );

        $resultat = $service->confirmer('jeton-expire');

        $this->assertFalse($resultat['ok']);
        $this->assertSame(Messages::VERIFICATION_EMAIL_JETON_INVALIDE, $resultat['erreur']);

        $ligne = $db->fetchRow('SELECT email_verifie_le FROM utilisateurs WHERE id = ?', [$id]);
        $this->assertNull($ligne['email_verifie_le'] ?? null);
    }

    public function testJetonDejaUtiliseRefuse(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspionVerification();
        $service = $this->creerService($db, $mailer);
        $id = $this->creerUtilisateur($db);

        $service->envoyer($id, '10.0.0.1');
        $jeton = $this->extraireJeton($mailer->messages);

        $this->assertTrue($service->confirmer($jeton)['ok']);

        $second = $service->confirmer($jeton);
        $this->assertFalse($second['ok']);
        $this->assertSame(Messages::VERIFICATION_EMAIL_JETON_INVALIDE, $second['erreur']);
    }

    public function testChangementEmailNeRemplaceLAdresseQuApresConfirmation(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspionVerification();
        $service = $this->creerService($db, $mailer);
        $id = $this->creerUtilisateur($db, 'ancienne@papeterie.test');

        $demande = $service->demanderChangementEmail($id, ['email' => '  Nouvelle@Papeterie.Test '], '10.0.0.1');

        $this->assertTrue($demande['ok']);

        // Old address still active while the new one is not confirmed.
        $ligne = $db->fetchRow('SELECT email, email_verifie_le FROM utilisateurs WHERE id = ?', [$id]);
        $this->assertSame('ancienne@papeterie.test', $ligne['email'] ?? null);

        $jeton = $this->extraireJeton($mailer->messages);
        $resultat = $service->confirmer($jeton);

        $this->assertTrue($resultat['ok']);
        $this->assertTrue($resultat['change']);

        $ligne = $db->fetchRow('SELECT email, email_verifie_le FROM utilisateurs WHERE id = ?', [$id]);
        $this->assertSame('nouvelle@papeterie.test', $ligne['email'] ?? null);
        $this->assertNotNull($ligne['email_verifie_le'] ?? null);
    }

    public function testNouvelleAdresseDejaUtiliseeRefusee(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspionVerification();
        $service = $this->creerService($db, $mailer);
        $id = $this->creerUtilisateur($db, 'lala@papeterie.test');
        $this->creerUtilisateur($db, 'autre@papeterie.test');

        $demande = $service->demanderChangementEmail($id, ['email' => 'autre@papeterie.test'], '10.0.0.1');

        $this->assertFalse($demande['ok']);
        $this->assertSame(Messages::EMAIL_DEJA_UTILISE, $demande['erreurs']['email'] ?? null);
        $this->assertCount(0, $mailer->messages);
    }

    public function testRenvoyerEstLimite(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspionVerification();
        $service = $this->creerService($db, $mailer);
        $id = $this->creerUtilisateur($db);

        $premier = $service->envoyer($id, '10.0.0.1');
        $deuxieme = $service->envoyer($id, '10.0.0.1');

        $this->assertTrue($premier['ok']);
        $this->assertFalse($deuxieme['ok']);
        $this->assertSame(Messages::VERIFICATION_EMAIL_TROP_DE_DEMANDES, $deuxieme['erreur']);
        $this->assertCount(1, $mailer->messages);
    }

    public function testMiddlewareBloqueUneEcritureNonVerifiee(): void
    {
        $session = $this->creerSession(['id' => 1, 'email_verifie' => false]);
        $app = $this->creerApp('POST');

        $app->expects($this->once())
            ->method('halt')
            ->with(403, Messages::EMAIL_NON_VERIFIE);

        $middleware = new EmailVerifieMiddleware($app, $session);
        $middleware->before([]);
    }

    public function testMiddlewareLaissePasserUneEcritureVerifiee(): void
    {
        $session = $this->creerSession(['id' => 1, 'email_verifie' => true]);
        $app = $this->creerApp('POST');

        $app->expects($this->never())->method('halt');

        $middleware = new EmailVerifieMiddleware($app, $session);
        $middleware->before([]);
    }

    public function testMiddlewareLaissePasserLaLectureNonVerifiee(): void
    {
        $session = $this->creerSession(['id' => 1, 'email_verifie' => false]);
        $app = $this->creerApp('GET');

        $app->expects($this->never())->method('halt');

        $middleware = new EmailVerifieMiddleware($app, $session);
        $middleware->before([]);
    }

    /**
     * @param array<string, mixed> $utilisateur
     */
    private function creerSession(array $utilisateur): Session
    {
        $session = new Session(['test_mode' => true, 'save_path' => sys_get_temp_dir()]);
        $session->set('utilisateur', $utilisateur);

        return $session;
    }

    /**
     * @return \flight\Engine&\PHPUnit\Framework\MockObject\MockObject
     */
    private function creerApp(string $methode)
    {
        $request = new Request([
            'url' => '/clients/creer',
            'base' => '/',
            'method' => $methode,
            'type' => 'text/html',
            'query' => new Collection(),
            'data' => new Collection(),
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);

        return $app;
    }
}
