<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AdminEmailService;
use App\Utils\CsrfToken;
use App\Utils\Messages;
use flight\Engine;
use flight\Session;

/**
 * GET  /admin/emails         → simulated mailbox (log/mails/*.log)
 * POST /admin/emails/valider → validate a verification link
 *
 * Reserved to administrators by AdminMiddleware. Password-reset links are
 * displayed as a label only and can never be validated here.
 */
final class AdminEmailController
{
    /** @var Engine */
    private $app;

    /** @var AdminEmailService */
    private $service;

    /** @var Session */
    private $session;

    /** @var CsrfToken */
    private $csrf;

    public function __construct(
        Engine $app,
        AdminEmailService $service,
        Session $session,
        CsrfToken $csrf
    ) {
        $this->app = $app;
        $this->service = $service;
        $this->session = $session;
        $this->csrf = $csrf;
    }

    /**
     * GET /admin/emails
     */
    public function index(): void
    {
        $this->app->render('admin/emails/index', [
            'page' => 'admin_emails',
            'mails' => $this->service->lister(),
            'message' => $this->consommerFlash('flash_success'),
            'erreur' => $this->consommerFlash('flash_error'),
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * POST /admin/emails/valider
     */
    public function valider(): void
    {
        $donnees = $this->app->request()->data->getData();

        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }

        $resultat = $this->service->validerVerification($this->champTexte($donnees, 'jeton'));

        if ($resultat['ok']) {
            $this->session->set(
                'flash_success',
                $resultat['change']
                    ? Messages::VERIFICATION_EMAIL_CHANGEMENT_SUCCES
                    : Messages::VERIFICATION_EMAIL_SUCCES
            );
        } else {
            $this->session->set('flash_error', (string) $resultat['erreur']);
        }

        $this->app->redirect('/admin/emails');
    }

    private function consommerFlash(string $cle): ?string
    {
        $valeur = $this->session->get($cle);
        $this->session->delete($cle);

        return is_string($valeur) ? $valeur : null;
    }

    /**
     * @param array<string, mixed> $donnees
     */
    private function champTexte(array $donnees, string $champ): string
    {
        $valeur = $donnees[$champ] ?? '';

        return is_string($valeur) ? $valeur : '';
    }
}
