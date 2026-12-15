<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\VerificationEmailRepository;
use App\Utils\Messages;

/**
 * Reads the simulated mailbox (log/mails/*.log) for the administration page.
 *
 * Only verification links can be acted on: a password-reset link is shown as
 * a label but its token is never extracted nor exposed, because validating it
 * would mean taking over an account.
 *
 * Everything displayed is untrusted file content: views escape it with app_e().
 */
final class AdminEmailService
{
    /** Must match LogMailer's block separator (70 dashes). */
    private const SEPARATEUR = '----------------------------------------------------------------------';

    /** @var VerificationEmailService */
    private $verifications;

    /** @var VerificationEmailRepository */
    private $jetons;

    /** @var string */
    private $repertoire;

    public function __construct(
        VerificationEmailService $verifications,
        VerificationEmailRepository $jetons
    ) {
        $this->verifications = $verifications;
        $this->jetons = $jetons;
        $this->repertoire = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'log' . DIRECTORY_SEPARATOR . 'mails';
    }

    /**
     * Test/CLI factory: read another directory without adding a scalar
     * constructor parameter (Dice reflects constructors).
     */
    public static function avecRepertoire(
        string $repertoire,
        VerificationEmailService $verifications,
        VerificationEmailRepository $jetons
    ): self {
        $service = new self($verifications, $jetons);
        $service->repertoire = $repertoire;

        return $service;
    }

    /**
     * Newest simulated e-mails first.
     *
     * @return list<array{
     *     date: string,
     *     destinataire: string,
     *     sujet: string,
     *     type: string,
     *     jeton: string|null,
     *     email_cible: string|null,
     *     expire_le: string|null,
     *     utilise_le: string|null
     * }>
     */
    public function lister(int $limite = 50): array
    {
        $fichiers = glob(rtrim(str_replace('\\', '/', $this->repertoire), '/') . '/*.log');
        if ($fichiers === false || $fichiers === []) {
            return [];
        }

        // File names are dates: newest day first.
        rsort($fichiers);

        $mails = [];
        foreach ($fichiers as $fichier) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}\.log$/', basename($fichier)) !== 1) {
                continue;
            }

            if (!is_readable($fichier)) {
                continue;
            }

            $contenu = file_get_contents($fichier);
            if ($contenu === false) {
                continue;
            }

            // Blocks are appended chronologically: reverse for newest first.
            foreach (array_reverse($this->analyser($contenu)) as $mail) {
                $mails[] = $mail;

                if (count($mails) >= $limite) {
                    return $mails;
                }
            }
        }

        return $mails;
    }

    /**
     * Validate a verification link exactly like clicking it in the e-mail.
     *
     * @return array{ok: bool, erreur: string|null, email: string|null, change: bool}
     */
    public function validerVerification(string $jeton): array
    {
        if (preg_match('/^[a-f0-9]{64}$/', $jeton) !== 1) {
            return [
                'ok' => false,
                'erreur' => Messages::VERIFICATION_EMAIL_JETON_INVALIDE,
                'email' => null,
                'change' => false,
            ];
        }

        $resultat = $this->verifications->confirmer($jeton);

        return [
            'ok' => $resultat['ok'],
            'erreur' => $resultat['erreur'],
            'email' => $resultat['email'],
            'change' => $resultat['change'],
        ];
    }

    /**
     * @return list<array{
     *     date: string,
     *     destinataire: string,
     *     sujet: string,
     *     type: string,
     *     jeton: string|null,
     *     email_cible: string|null,
     *     expire_le: string|null,
     *     utilise_le: string|null
     * }>
     */
    private function analyser(string $contenu): array
    {
        $normalise = str_replace(["\r\n", "\r"], "\n", $contenu);
        $blocs = explode(self::SEPARATEUR, $normalise);

        $out = [];
        foreach ($blocs as $bloc) {
            $bloc = trim($bloc);
            if ($bloc === '') {
                continue;
            }

            // Date, recipient and subject are single lines: never let .+
            // swallow the body (the /s flag would make it span lines).
            if (preg_match('/^\[([^\]]+)\] À : ([^\n]+)\nSujet : ([^\n]+)\n\n(.*)$/s', $bloc, $correspondances) !== 1) {
                continue;
            }

            $corps = $correspondances[4];
            $type = 'autre';
            $jeton = null;

            if (preg_match('#/verification-email/([a-f0-9]{64})#', $corps, $jetonTrouve) === 1) {
                $type = 'verification_email';
                $jeton = $jetonTrouve[1];
            } elseif (strpos($corps, '/reinitialisation/') !== false) {
                // Never expose or validate a password-reset token here.
                $type = 'reinitialisation_mdp';
            }

            $emailCible = null;
            $expireLe = null;
            $utiliseLe = null;

            if ($jeton !== null) {
                $ligne = $this->jetons->trouverParHash(hash('sha256', $jeton));
                if ($ligne !== null) {
                    $emailCible = $ligne['email'];
                    $expireLe = $ligne['expire_le'];
                    $utiliseLe = $ligne['utilise_le'];
                }
            }

            $out[] = [
                'date' => $correspondances[1],
                'destinataire' => $correspondances[2],
                'sujet' => $correspondances[3],
                'type' => $type,
                'jeton' => $jeton,
                'email_cible' => $emailCible,
                'expire_le' => $expireLe,
                'utilise_le' => $utiliseLe,
            ];
        }

        return $out;
    }
}
