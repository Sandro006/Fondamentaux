<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Repository\ReinitialisationRepository;
use App\Repository\UtilisateurRepository;
use App\Service\Mailer;
use App\Service\MotDePasseOublieService;
use App\Utils\Config;
use App\Utils\InscriptionValidator;
use App\Utils\Messages;
use App\Utils\PasswordHasher;
use App\Utils\ReinitialisationValidator;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class MailerEspion implements Mailer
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

final class MotDePasseOublieTest extends TestCase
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
            'CREATE TABLE reinitialisations_mdp (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                utilisateur_id INTEGER NOT NULL,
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

    private function creerService(SimplePdo $db, MailerEspion $mailer, ?Config $config = null): MotDePasseOublieService
    {
        return new MotDePasseOublieService(
            new UtilisateurRepository($db),
            new ReinitialisationRepository($db),
            new ReinitialisationValidator(new InscriptionValidator()),
            new PasswordHasher(),
            $mailer,
            $config ?? new Config(['app' => ['base_url' => '/']]),
            $db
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

    private function compte(SimplePdo $db, string $table): int
    {
        $valeurs = $db->fetchColumn("SELECT COUNT(*) FROM {$table}");

        return (int) ($valeurs[0] ?? 0);
    }

    public function testAdresseInconnueMemeMessageEtAucunJeton(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspion();
        $service = $this->creerService($db, $mailer);

        $inconnu = $service->demander('inconnu@papeterie.test', '10.0.0.1');

        $this->creerUtilisateur($db, 'lala@papeterie.test');
        $connu = $service->demander('lala@papeterie.test', '10.0.0.2');

        // Same public answer, whether the account exists or not.
        $this->assertSame($inconnu['ok'], $connu['ok']);
        $this->assertSame($inconnu['erreur'], $connu['erreur']);
        $this->assertTrue($connu['ok']);
        $this->assertNull($connu['erreur']);
        $this->assertNull($inconnu['lien']);

        $this->assertSame(1, $this->compte($db, 'reinitialisations_mdp'));
        $this->assertCount(1, $mailer->messages);
        $this->assertSame(2, $this->compte($db, 'demandes_reinitialisation'));

        // Throttling rows never expose the e-mail in clear.
        $ligne = $db->fetchRow('SELECT email_hash FROM demandes_reinitialisation ORDER BY id ASC LIMIT 1');
        $this->assertNotSame('inconnu@papeterie.test', $ligne['email_hash'] ?? null);
        $this->assertSame(hash('sha256', 'inconnu@papeterie.test'), $ligne['email_hash'] ?? null);
    }

    public function testJetonExpireRefuse(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspion();
        $service = $this->creerService($db, $mailer);
        $utilisateurId = $this->creerUtilisateur($db);

        (new ReinitialisationRepository($db))->creerJeton(
            $utilisateurId,
            hash('sha256', 'jeton-expire'),
            '2020-01-01 00:00:00'
        );

        $resultat = $service->reinitialiser('jeton-expire', [
            'mot_de_passe' => 'NouveauPass1!',
            'confirmation' => 'NouveauPass1!',
        ]);

        $this->assertFalse($resultat['ok']);
        $this->assertSame(
            Messages::REINITIALISATION_JETON_INVALIDE,
            $resultat['erreurs']['general'] ?? null
        );
    }

    public function testJetonDejaUtiliseRefuse(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspion();
        $service = $this->creerService($db, $mailer);
        $utilisateurId = $this->creerUtilisateur($db);
        $depot = new ReinitialisationRepository($db);

        $id = $depot->creerJeton(
            $utilisateurId,
            hash('sha256', 'jeton-utilise'),
            gmdate('Y-m-d H:i:s', time() + 3600)
        );
        $this->assertTrue($depot->marquerUtilise($id, gmdate('Y-m-d H:i:s')));

        $resultat = $service->reinitialiser('jeton-utilise', [
            'mot_de_passe' => 'NouveauPass1!',
            'confirmation' => 'NouveauPass1!',
        ]);

        $this->assertFalse($resultat['ok']);
        $this->assertSame(
            Messages::REINITIALISATION_JETON_INVALIDE,
            $resultat['erreurs']['general'] ?? null
        );
    }

    public function testJetonValideChangeLeMotDePasseEtInvalideLesAutres(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspion();
        $service = $this->creerService($db, $mailer);
        $utilisateurId = $this->creerUtilisateur($db, 'lala@papeterie.test', 'Passw0rd!');
        $depot = new ReinitialisationRepository($db);

        $depot->creerJeton($utilisateurId, hash('sha256', 'jeton-1'), gmdate('Y-m-d H:i:s', time() + 3600));
        $depot->creerJeton($utilisateurId, hash('sha256', 'jeton-2'), gmdate('Y-m-d H:i:s', time() + 3600));

        $resultat = $service->reinitialiser('jeton-1', [
            'mot_de_passe' => 'NouveauPass1!',
            'confirmation' => 'NouveauPass1!',
        ]);

        $this->assertTrue($resultat['ok']);

        $ligne = $db->fetchRow('SELECT mot_de_passe_hash FROM utilisateurs WHERE id = ?', [$utilisateurId]);
        $hash = (string) ($ligne['mot_de_passe_hash'] ?? '');
        $hasher = new PasswordHasher();
        $this->assertTrue($hasher->verifierMotDePasse('NouveauPass1!', $hash));
        $this->assertFalse($hasher->verifierMotDePasse('Passw0rd!', $hash));

        $nonUtilises = $db->fetchColumn(
            'SELECT COUNT(*) FROM reinitialisations_mdp WHERE utilisateur_id = ? AND utilise_le IS NULL',
            [$utilisateurId]
        );
        $this->assertSame(0, (int) ($nonUtilises[0] ?? -1));
    }

    public function testDemandesRapprocheesSontLimitees(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspion();
        $service = $this->creerService($db, $mailer);
        $this->creerUtilisateur($db);

        $premiere = $service->demander('lala@papeterie.test', '10.0.0.1');
        $deuxieme = $service->demander('lala@papeterie.test', '10.0.0.1');

        $this->assertTrue($premiere['ok']);
        $this->assertFalse($deuxieme['ok']);
        $this->assertSame(Messages::MOT_DE_PASSE_OUBLIE_TROP_DE_DEMANDES, $deuxieme['erreur']);

        // Three requests already made in the 15-minute window: refuse.
        $db->runQuery('DELETE FROM demandes_reinitialisation');
        $emailHash = hash('sha256', 'lala@papeterie.test');
        $ipHash = hash('sha256', '10.0.0.2');
        $deuxMinutes = gmdate('Y-m-d H:i:s', time() - 120);
        for ($i = 0; $i < 3; $i++) {
            $db->runQuery(
                'INSERT INTO demandes_reinitialisation (email_hash, ip_hash, cree_le) VALUES (?, ?, ?)',
                [$emailHash, $ipHash, $deuxMinutes]
            );
        }

        $troisieme = $service->demander('lala@papeterie.test', '10.0.0.2');
        $this->assertFalse($troisieme['ok']);
        $this->assertSame(Messages::MOT_DE_PASSE_OUBLIE_TROP_DE_DEMANDES, $troisieme['erreur']);
    }

    public function testMotDePasseTropCourtOuConfirmationDifferenteRefuse(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspion();
        $service = $this->creerService($db, $mailer);
        $utilisateurId = $this->creerUtilisateur($db);
        (new ReinitialisationRepository($db))->creerJeton(
            $utilisateurId,
            hash('sha256', 'jeton-valide'),
            gmdate('Y-m-d H:i:s', time() + 3600)
        );

        $court = $service->reinitialiser('jeton-valide', [
            'mot_de_passe' => 'court',
            'confirmation' => 'court',
        ]);
        $this->assertFalse($court['ok']);
        $this->assertArrayHasKey('mot_de_passe', $court['erreurs']);

        $different = $service->reinitialiser('jeton-valide', [
            'mot_de_passe' => 'NouveauPass1!',
            'confirmation' => 'AutrePass1!',
        ]);
        $this->assertFalse($different['ok']);
        $this->assertArrayHasKey('confirmation', $different['erreurs']);

        // The token is only consumed by a successful reset.
        $nonUtilises = $db->fetchColumn(
            'SELECT COUNT(*) FROM reinitialisations_mdp WHERE utilise_le IS NULL'
        );
        $this->assertSame(1, (int) ($nonUtilises[0] ?? -1));
    }

    public function testLienDeReinitialisationDisponibleEnDeveloppement(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspion();
        $service = $this->creerService($db, $mailer, new Config([
            'app' => ['base_url' => '/', 'env' => 'development'],
        ]));
        $this->creerUtilisateur($db);

        $connu = $service->demander('lala@papeterie.test', '10.0.0.1');
        $this->assertTrue($connu['ok']);
        $this->assertNotNull($connu['lien']);
        $this->assertSame(
            1,
            preg_match('#^/reinitialisation/[a-f0-9]{64}$#', (string) $connu['lien'])
        );

        $inconnu = $service->demander('inconnu@papeterie.test', '10.0.0.2');
        $this->assertTrue($inconnu['ok']);
        $this->assertNull($inconnu['lien']);
    }

    public function testLeJetonNEstJamaisStockeEnClair(): void
    {
        $db = $this->creerDb();
        $mailer = new MailerEspion();
        $service = $this->creerService($db, $mailer);
        $this->creerUtilisateur($db);

        $resultat = $service->demander('lala@papeterie.test', '10.0.0.1');
        $this->assertTrue($resultat['ok']);
        $this->assertCount(1, $mailer->messages);

        $corps = $mailer->messages[0]['corps'];
        $this->assertSame(
            1,
            preg_match('#reinitialisation/([a-f0-9]{64})#', $corps, $correspondances)
        );
        $jetonClair = isset($correspondances[1]) ? $correspondances[1] : '';
        $this->assertNotSame('', $jetonClair);

        $ligne = $db->fetchRow('SELECT jeton_hash FROM reinitialisations_mdp LIMIT 1');
        $jetonStocke = (string) ($ligne['jeton_hash'] ?? '');

        $this->assertNotSame($jetonClair, $jetonStocke);
        $this->assertSame(hash('sha256', $jetonClair), $jetonStocke);
        $this->assertSame(64, strlen($jetonClair));
    }
}
