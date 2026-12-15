<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\InscriptionService;
use App\Service\VerificationEmailService;
use App\Utils\CsrfToken;
use App\Utils\Messages;
use flight\Engine;
use flight\Session;

/**
 * GET /inscription  → show the form
 * POST /inscription → validate, create the account, send the verification
 *                     link, redirect or re-render
 */
final class InscriptionController
{
    /** @var Engine */
    private $app;

    /** @var InscriptionService */
    private $service;

    /** @var VerificationEmailService */
    private $verifications;

    /** @var Session */
    private $session;

    /** @var CsrfToken */
    private $csrf;

    public function __construct(
        Engine $app,
        InscriptionService $service,
        VerificationEmailService $verifications,
        Session $session,
        CsrfToken $csrf
    ) {
        $this->app = $app;
        $this->service = $service;
        $this->verifications = $verifications;
        $this->session = $session;
        $this->csrf = $csrf;
    }

    /**
     * GET /inscription
     */
    public function afficherFormulaire(): void
    {
        $this->rendreFormulaire();
    }

    /**
     * POST /inscription
     */
    public function traiterInscription(): void
    {
        $donnees = $this->app->request()->data->getData();

        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }

        $resultat = $this->service->inscrire($donnees);

        if ($resultat['ok']) {
            if ($resultat['utilisateurId'] !== null) {
                // The account exists with email_verifie_le = NULL; the link is
                // the only way to mark the address as proven.
                $this->verifications->envoyer($resultat['utilisateurId'], $this->adresseIp());
            }

            $this->session->set('flash_success', Messages::INSCRIPTION_SUCCES);
            $this->app->redirect('/connexion');
            return;
        }

        // Re-render with errors. Passwords are never sent back to the view.
        $this->rendreFormulaire($resultat['erreurs'], [
            'nom' => $this->champTexte($donnees, 'nom'),
            'email' => $this->champTexte($donnees, 'email'),
        ]);
    }

    /**
     * @param array<string, string> $erreurs field => message
     * @param array<string, string> $valeurs safe values to pre-fill
     */
    private function rendreFormulaire(array $erreurs = [], array $valeurs = []): void
    {
        $this->app->render('inscription/index', [
            'erreurs' => $erreurs,
            'valeurs' => $valeurs,
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * @param array<string, mixed> $donnees
     */
    private function champTexte(array $donnees, string $champ): string
    {
        $valeur = $donnees[$champ] ?? '';

        return is_string($valeur) ? $valeur : '';
    }

    private function adresseIp(): string
    {
        $request = $this->app->request();
        $ip = isset($request->ip) ? $request->ip : '';

        return is_string($ip) ? $ip : '';
    }
}
