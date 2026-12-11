<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Repository\ReinitialisationRepository;
use App\Repository\UtilisateurRepository;
use App\Repository\VerificationEmailRepository;
use App\Service\AdminEmailService;
use App\Service\Mailer;
use App\Service\VerificationEmailService;
use App\Utils\Config;
use App\Utils\InscriptionValidator;
use App\Utils\Messages;
use App\Utils\PasswordHasher;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class MailerEspionAdminEmail implements Mailer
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

final class AdminEmailTest extends TestCase
{
    /** @var string */
    private $repertoire;

    protected function setUp(): void
    {
        $this->repertoire = sys_get_temp_dir() . '/flight_skeleton_mails_' . uniqid('', true);
        mkdir($this->repertoire, 0775, true);
    }

    protected function tearDown(): void
    {
        $fichiers = glob(str_replace('\\', '/', $this->repertoire) . '/*');
        if ($fichiers !== false) {
            foreach ($fichiers as $fichier) {
                unlink($fichier);
            }
        }

        if (is_dir($this->repertoire)) {
            rmdir($this->repertoire);
        }
    }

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

    private function creerService(SimplePdo $db): AdminEmailService
    {
        $utilisateurs = new UtilisateurRepository($db);
        $jetons = new VerificationEmailRepository($db);
        $verifications = new VerificationEmailService(
            $utilisateurs,
            $jetons,
            new ReinitialisationRepository($db),
            new InscriptionValidator(),
            new MailerEspionAdminEmail(),
            new Config(['app' => ['base_url' => '/']]),
            $db
        );

        return AdminEmailService::avecRepertoire($this->repertoire, $verifications, $jetons);
    }

    private function creerUtilisateur(SimplePdo $db, string $email = 'lala@papeterie.test'): int
    {
        $db->runQuery(
            'INSERT INTO utilisateurs
                (nom, email, mot_de_passe_hash, role_id, langue_id, notifications,
                 est_actif, email_verifie_le, tentatives_echec, bloque_jusqua, cree_le)
             VALUES (?, ?, ?, 1, 1, 1, 1, NULL, 0, NULL, ?)',
            [
                'Lala Caisse',
                $email,
                (new PasswordHasher())->hacherMotDePasse('Passw0rd!'),
                '2026-01-01 00:00:00',
            ]
        );

        return (int) $db->lastInsertId();
    }

    private function ecrireJournal(string $contenu, string $nom = '2026-12-11.log'): void
    {
        file_put_contents($this->repertoire . DIRECTORY_SEPARATOR . $nom, $contenu);
    }

    private function bloc(string $date, string $destinataire, string $sujet, string $corps): string
    {
        return sprintf(
            "[%s] À : %s\nSujet : %s\n\n%s\n%s\n",
            $date,
            $destinataire,
            $sujet,
            $corps,
            str_repeat('-', 70)
        );
    }

    public function testListerLitLesMailsDuPlusRecentAuPlusAncien(): void
    {
        $db = $this->creerDb();
        $id = $this->creerUtilisateur($db);
        $jeton = str_repeat('a', 64);
        (new VerificationEmailRepository($db))->creerJeton(
            $id,
            'lala@papeterie.test',
            hash('sha256', $jeton),
            gmdate('Y-m-d H:i:s', time() + 3600)
        );

        $this->ecrireJournal(
            $this->bloc(
                '2026-12-11 10:00:00',
                'lala@papeterie.test',
                'Vérifiez votre adresse e-mail',
                "Pour vérifier votre adresse e-mail, ouvrez ce lien :\n/verification-email/{$jeton}"
            )
            . $this->bloc(
                '2026-12-11 10:05:00',
                'lala@papeterie.test',
                'Réinitialisation de votre mot de passe',
                "Pour choisir un nouveau mot de passe, ouvrez ce lien :\n/reinitialisation/" . str_repeat('b', 64)
            )
        );

        $mails = $this->creerService($db)->lister();

        $this->assertCount(2, $mails);

        // Newest first.
        $this->assertSame('reinitialisation_mdp', $mails[0]['type']);
        $this->assertNull($mails[0]['jeton']);

        $this->assertSame('verification_email', $mails[1]['type']);
        $this->assertSame($jeton, $mails[1]['jeton']);
        $this->assertSame('lala@papeterie.test', $mails[1]['email_cible']);
        $this->assertNotNull($mails[1]['expire_le']);
    }

    public function testValiderVerificationVerifieLAdresse(): void
    {
        $db = $this->creerDb();
        $id = $this->creerUtilisateur($db);
        $jeton = str_repeat('c', 64);
        (new VerificationEmailRepository($db))->creerJeton(
            $id,
            'lala@papeterie.test',
            hash('sha256', $jeton),
            gmdate('Y-m-d H:i:s', time() + 3600)
        );
        $this->ecrireJournal(
            $this->bloc(
                '2026-12-11 10:00:00',
                'lala@papeterie.test',
                'Vérifiez votre adresse e-mail',
                "Pour vérifier votre adresse e-mail, ouvrez ce lien :\n/verification-email/{$jeton}"
            )
        );

        $service = $this->creerService($db);

        $resultat = $service->validerVerification($jeton);
        $this->assertTrue($resultat['ok']);

        $ligne = $db->fetchRow('SELECT email_verifie_le FROM utilisateurs WHERE id = ?', [$id]);
        $this->assertNotNull($ligne['email_verifie_le'] ?? null);

        // A token is single-use, even when validated from the admin mailbox.
        $second = $service->validerVerification($jeton);
        $this->assertFalse($second['ok']);
        $this->assertSame(Messages::VERIFICATION_EMAIL_JETON_INVALIDE, $second['erreur']);
    }

    public function testJetonMalFormeRefuse(): void
    {
        $db = $this->creerDb();
        $service = $this->creerService($db);

        $resultat = $service->validerVerification('pas-un-jeton');

        $this->assertFalse($resultat['ok']);
        $this->assertSame(Messages::VERIFICATION_EMAIL_JETON_INVALIDE, $resultat['erreur']);
    }

    public function testFichiersQuiNeSontPasDesJournauxSontIgnores(): void
    {
        $db = $this->creerDb();
        $contenu = $this->bloc('2026-12-11 10:00:00', 'x@y.test', 'Sujet', 'Corps quelconque');

        $this->ecrireJournal($contenu, 'notes.txt');
        $this->ecrireJournal($contenu, 'pas-une-date.log');

        $this->assertSame([], $this->creerService($db)->lister());
    }
}
