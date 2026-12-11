<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;

/**
 * Simulated mailer: writes each message to app/log/mails/AAAA-MM-JJ.log.
 *
 * This is the only place where a reset link (and therefore its clear-text
 * token) is written on disk. The log directory is gitignored; never log a
 * password or a password hash.
 */
final class LogMailer implements Mailer
{
    /** @var string */
    private $repertoire;

    public function __construct()
    {
        $this->repertoire = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'log' . DIRECTORY_SEPARATOR . 'mails';
    }

    /**
     * Test/CLI factory: write to another directory without adding a scalar
     * constructor parameter (Dice reflects constructors and PHP 8.5 warns on
     * untyped built-in parameters).
     */
    public static function avecRepertoire(string $repertoire): self
    {
        $mailer = new self();
        $mailer->repertoire = $repertoire;

        return $mailer;
    }

    public function envoyer(string $destinataire, string $sujet, string $corps): void
    {
        if (!is_dir($this->repertoire) && !mkdir($this->repertoire, 0775, true) && !is_dir($this->repertoire)) {
            throw new RuntimeException('Impossible de créer le répertoire des e-mails simulés.');
        }

        $maintenant = gmdate('Y-m-d H:i:s');
        $fichier = $this->repertoire . DIRECTORY_SEPARATOR . gmdate('Y-m-d') . '.log';
        $bloc = sprintf(
            "[%s] À : %s\nSujet : %s\n\n%s\n%s\n",
            $maintenant,
            $destinataire,
            $sujet,
            $corps,
            str_repeat('-', 70)
        );

        if (file_put_contents($fichier, $bloc, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Impossible d’écrire l’e-mail simulé.');
        }
    }
}
