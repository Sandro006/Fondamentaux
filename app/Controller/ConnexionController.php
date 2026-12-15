<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\ConnexionService;
use App\Utils\CsrfToken;
use App\Utils\Messages;
use flight\Engine;
use flight\Session;

/**
 * GET /connexion   → login form
 * POST /connexion  → authenticate, regenerate the session, redirect
 * POST /deconnexion → destroy the session data
 */
final class ConnexionController
{
    /** @var Engine */
    private $app;

    /** @var ConnexionService */
    private $service;

    /** @var Session */
    private $session;

    /** @var CsrfToken */
    private $csrf;

    public function __construct(
        Engine $app,
        ConnexionService $service,
        Session $session,
        CsrfToken $csrf
    ) {
        $this->app = $app;
        $this->service = $service;
        $this->session = $session;
        $this->csrf = $csrf;
    }

    /**
     * GET /connexion
     */
    public function afficherFormulaire(): void
    {
        $flash = $this->session->get('flash_success');
        $this->session->delete('flash_success');

        $this->app->render('connexion/index', [
            'erreur' => null,
            'email' => '',
            'message' => is_string($flash) ? $flash : null,
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * POST /connexion
     */
    public function traiterConnexion(): void
    {
        $donnees = $this->app->request()->data->getData();

        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }

        $resultat = $this->service->connecter(
            $this->champTexte($donnees, 'email'),
            $this->champTexte($donnees, 'mot_de_passe')
        );

        if ($resultat['ok'] && $resultat['utilisateur'] !== null) {
            $utilisateur = $resultat['utilisateur'];

            // New session id after a privilege change (fixation protection).
            $this->session->regenerate(true);
            $this->session->set('utilisateur', [
                'id' => $utilisateur['id'],
                'nom' => $utilisateur['nom'],
                'email' => $utilisateur['email'],
                'role_id' => $utilisateur['role_id'],
                'role' => $utilisateur['role'],
                'email_verifie' => $utilisateur['email_verifie'],
            ]);
            // Rotate the CSRF token for the authenticated session.
            $this->csrf->regenerer($this->session);

            $this->app->redirect('/');
            return;
        }

        $this->app->render('connexion/index', [
            'erreur' => $resultat['erreur'],
            'email' => $this->champTexte($donnees, 'email'),
            'message' => null,
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * POST /deconnexion
     */
    public function deconnecter(): void
    {
        $donnees = $this->app->request()->data->getData();

        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }

        $this->session->clear();
        $this->session->regenerate(true);
        $this->session->set('flash_success', Messages::DECONNEXION_SUCCES);

        $this->app->redirect('/connexion');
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
