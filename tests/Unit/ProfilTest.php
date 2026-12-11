<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProfilController;
use App\Repository\ReinitialisationRepository;
use App\Repository\UtilisateurRepository;
use App\Repository\VerificationEmailRepository;
use App\Service\Mailer;
use App\Service\ProfilService;
use App\Service\VerificationEmailService;
use App\Utils\Config;
use App\Utils\CsrfToken;
use App\Utils\InscriptionValidator;
use App\Utils\Messages;
use App\Utils\PasswordHasher;
use App\Utils\ProfilValidator;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

final class MailerEspionProfil implements Mailer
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

final class ProfilTest extends TestCase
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
        $db->runQuery("INSERT INTO roles (libelle) VALUES ('utilisateur'), ('administrateur')");
        $db->runQuery("INSERT INTO langues (code, libelle) VALUES ('fr', 'Français')");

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

        return $db;
    }

    private function creerService(SimplePdo $db, ?MailerEspionProfil $mailer = null): ProfilService
    {
        $mailer = $mailer ?? new MailerEspionProfil();
        $utilisateurs = new UtilisateurRepository($db);
        $verifications = new VerificationEmailService(
            $utilisateurs,
            new VerificationEmailRepository($db),
            new ReinitialisationRepository($db),
            new InscriptionValidator(),
            $mailer,
            new Config(['app' => ['base_url' => '/']]),
            $db
        );

        return new ProfilService(
            $utilisateurs,
            new ProfilValidator(new InscriptionValidator()),
            new PasswordHasher(),
            $verifications
        );
    }

    private function creerUtilisateur(SimplePdo $db, string $email = 'lala@papeterie.test', string $motDePasse = 'Passw0rd!'): int
    {
        $db->runQuery(
            'INSERT INTO utilisateurs
                (nom, email, mot_de_passe_hash, role_id, langue_id, notifications,
                 est_actif, email_verifie_le, tentatives_echec, bloque_jusqua, cree_le)
             VALUES (?, ?, ?, 1, 1, 1, 1, NULL, 0, NULL, ?)',
            [
                'Lala Caisse',
                $email,
                (new PasswordHasher())->hacherMotDePasse($motDePasse),
                '2026-01-01 00:00:00',
            ]
        );

        return (int) $db->lastInsertId();
    }

    public function testModificationDuNomEtDemandeDeChangementDElemail(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspionProfil();
        $service = $this->creerService($db, $mailer);
        $id = $this->creerUtilisateur($db);

        $resultat = $service->modifierProfil($id, [
            'nom' => '  Lala Modifiée  ',
            'email' => '  LALA2@PAPETERIE.TEST ',
        ], '10.0.0.1');

        $this->assertTrue($resultat['ok']);
        $this->assertSame([], $resultat['erreurs']);
        $this->assertTrue($resultat['email_en_attente']);

        $ligne = $db->fetchRow('SELECT nom, email FROM utilisateurs WHERE id = ?', [$id]);
        $this->assertSame('Lala Modifiée', $ligne['nom'] ?? null);
        // The new address is only applied after confirmation.
        $this->assertSame('lala@papeterie.test', $ligne['email'] ?? null);

        $jeton = $db->fetchRow(
            'SELECT email, jeton_hash FROM verifications_email WHERE utilisateur_id = ?',
            [$id]
        );
        $this->assertSame('lala2@papeterie.test', $jeton['email'] ?? null);
        $this->assertNotSame('', $jeton['jeton_hash'] ?? '');
        $this->assertCount(1, $mailer->messages);
        $this->assertSame('lala2@papeterie.test', $mailer->messages[0]['destinataire']);
    }

    /**
     * A forged role / role_id in the request must have no effect.
     */
    public function testLeRoleNePeutPasEtreModifieDepuisLeProfil(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);
        $id = $this->creerUtilisateur($db);

        $avant = $db->fetchRow('SELECT role_id FROM utilisateurs WHERE id = ?', [$id]);
        $roleAvant = (int) ($avant['role_id'] ?? 0);

        $resultat = $service->modifierProfil($id, [
            'nom' => 'Lala Caisse',
            'email' => 'lala@papeterie.test',
            'role' => 'administrateur',
            'role_id' => 2,
            'id' => 999,
        ]);

        $this->assertTrue($resultat['ok']);

        $apres = $db->fetchRow('SELECT role_id FROM utilisateurs WHERE id = ?', [$id]);
        $this->assertSame($roleAvant, (int) ($apres['role_id'] ?? 0));

        $profil = $resultat['profil'] ?? [];
        $this->assertSame('utilisateur', $profil['role'] ?? null);
        $this->assertSame($id, $profil['id'] ?? null);
    }

    public function testEmailDejaUtiliseParUnAutreCompteRefuse(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);
        $id = $this->creerUtilisateur($db, 'lala@papeterie.test');
        $this->creerUtilisateur($db, 'autre@papeterie.test');

        $resultat = $service->modifierProfil($id, [
            'nom' => 'Lala',
            'email' => 'autre@papeterie.test',
        ]);

        $this->assertFalse($resultat['ok']);
        $this->assertSame(Messages::EMAIL_DEJA_UTILISE, $resultat['erreurs']['email'] ?? null);

        $ligne = $db->fetchRow('SELECT email FROM utilisateurs WHERE id = ?', [$id]);
        $this->assertSame('lala@papeterie.test', $ligne['email'] ?? null);
    }

    public function testChangementDeMotDePasseAvecAncienValide(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);
        $id = $this->creerUtilisateur($db, 'lala@papeterie.test', 'Passw0rd!');

        $resultat = $service->changerMotDePasse($id, [
            'ancien_mot_de_passe' => 'Passw0rd!',
            'nouveau_mot_de_passe' => 'NouveauPass1!',
            'confirmation' => 'NouveauPass1!',
        ]);

        $this->assertTrue($resultat['ok']);

        $ligne = $db->fetchRow('SELECT mot_de_passe_hash FROM utilisateurs WHERE id = ?', [$id]);
        $hash = (string) ($ligne['mot_de_passe_hash'] ?? '');
        $hasher = new PasswordHasher();

        $this->assertTrue($hasher->verifierMotDePasse('NouveauPass1!', $hash));
        $this->assertFalse($hasher->verifierMotDePasse('Passw0rd!', $hash));
    }

    public function testChangementDeMotDePasseRefuseSiAncienIncorrect(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);
        $id = $this->creerUtilisateur($db, 'lala@papeterie.test', 'Passw0rd!');

        $avant = $db->fetchRow('SELECT mot_de_passe_hash FROM utilisateurs WHERE id = ?', [$id]);
        $hashAvant = (string) ($avant['mot_de_passe_hash'] ?? '');

        $resultat = $service->changerMotDePasse($id, [
            'ancien_mot_de_passe' => 'MauvaisMotDePasse!',
            'nouveau_mot_de_passe' => 'NouveauPass1!',
            'confirmation' => 'NouveauPass1!',
        ]);

        $this->assertFalse($resultat['ok']);
        $this->assertSame(
            Messages::ANCIEN_MOT_DE_PASSE_INCORRECT,
            $resultat['erreurs']['ancien_mot_de_passe'] ?? null
        );

        $apres = $db->fetchRow('SELECT mot_de_passe_hash FROM utilisateurs WHERE id = ?', [$id]);
        $this->assertSame($hashAvant, $apres['mot_de_passe_hash'] ?? null);
    }

    /**
     * The controller copies only nom and email into the session: a forged
     * role / role_id in the request never reaches the session either.
     */
    public function testLeControleurNeRemplacePasLeRoleDansLaSession(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);
        $id = $this->creerUtilisateur($db);

        $session = new Session(['test_mode' => true, 'save_path' => sys_get_temp_dir()]);
        $session->set('utilisateur', [
            'id' => $id,
            'nom' => 'Lala Caisse',
            'email' => 'lala@papeterie.test',
            'role_id' => 1,
            'role' => 'utilisateur',
        ]);

        $csrf = new CsrfToken();
        $request = new Request([
            'url' => '/profil',
            'base' => '/',
            'method' => 'POST',
            'type' => 'text/html',
            'query' => new Collection(),
            'data' => new Collection([
                'csrf_token' => $csrf->token($session),
                'nom' => 'Lala Modifiée',
                'email' => 'lala2@papeterie.test',
                'role' => 'administrateur',
                'role_id' => 2,
            ]),
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/profil');

        $controller = new ProfilController($app, $service, $session, $csrf);
        $controller->modifier();

        $utilisateur = $session->get('utilisateur');
        $utilisateur = is_array($utilisateur) ? $utilisateur : [];

        $this->assertSame('utilisateur', $utilisateur['role'] ?? null);
        $this->assertSame(1, $utilisateur['role_id'] ?? null);
        $this->assertSame('Lala Modifiée', $utilisateur['nom'] ?? null);
        // The new address is pending: the session keeps the confirmed one.
        $this->assertSame('lala@papeterie.test', $utilisateur['email'] ?? null);
    }
}
