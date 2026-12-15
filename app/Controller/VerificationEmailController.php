<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\VerificationEmailService;
use App\Utils\CsrfToken;
use App\Utils\Messages;
use flight\Engine;
use flight\Session;

/**
 * GET  /verification-email              → status page + resend form
 * GET  /verification-email/{jeton}      → confirm the address
 * POST /verification-email/renvoyer     → send a new link
 */
final class VerificationEmailController
{
    /** @var Engine */
    private $app;

    /** @var VerificationEmailService */
    private $service;

    /** @var Session */
    private $session;

    /** @var CsrfToken */
    private $csrf;

    public function __construct(
        Engine $app,
        VerificationEmailService $service,
        Session $session,
        CsrfToken $csrf
    ) {
        $this->app = $app;
        $this->service = $service;
        $this->session = $session;
        $this->csrf = $csrf;
    }

    /**
     * GET /verification-email
     */
    public function afficher(): void
    {
        $utilisateurId = $this->utilisateurId();
        if ($utilisateurId === null) {
            $this->app->redirect('/connexion');
            return;
        }

        $etat = $this->service->etat($utilisateurId);

        $this->rendre(
            $etat['verifie'],
            $etat['en_attente'],
            $this->consommerFlash('flash_success'),
            $this->consommerFlash('flash_error'),
            true
        );
    }

    /**
     * GET /verification-email/{jeton}
     *
     * @param string|int $jeton
     */
    public function confirmer($jeton): void
    {
        $jetonTexte = is_string($jeton) ? $jeton : '';
        $resultat = $this->service->confirmer($jetonTexte);

        $message = null;
        $erreur = null;

        if ($resultat['ok']) {
            if ($resultat['utilisateur_id'] !== null && $resultat['email'] !== null) {
                $this->synchroniserSession($resultat['utilisateur_id'], $resultat['email']);
            }

            $message = $resultat['change']
                ? Messages::VERIFICATION_EMAIL_CHANGEMENT_SUCCES
                : Messages::VERIFICATION_EMAIL_SUCCES;
        } else {
            $erreur = $resultat['erreur'];
        }

        $utilisateurId = $this->utilisateurId();
        $etat = $utilisateurId !== null ? $this->service->etat($utilisateurId) : null;

        $this->rendre(
            $etat !== null ? $etat['verifie'] : null,
            $etat !== null ? $etat['en_attente'] : null,
            $message,
            $erreur,
            $utilisateurId !== null
        );
    }

    /**
     * POST /verification-email/renvoyer
     */
    public function renvoyer(): void
    {
        $utilisateurId = $this->utilisateurId();
        if ($utilisateurId === null) {
            $this->app->redirect('/connexion');
            return;
        }

        $donnees = $this->app->request()->data->getData();

        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }

        $etat = $this->service->etat($utilisateurId);

        if ($etat['verifie']) {
            $this->session->set('flash_success', Messages::VERIFICATION_EMAIL_DEJA_VERIFIEE);
            $this->app->redirect('/verification-email');
            return;
        }

        $resultat = $this->service->envoyer($utilisateurId, $this->adresseIp());

        if ($resultat['ok']) {
            $this->session->set('flash_success', Messages::VERIFICATION_EMAIL_ENVOYEE);
        } else {
            $this->session->set('flash_error', (string) $resultat['erreur']);
        }

        $this->app->redirect('/verification-email');
    }

    /**
     * @param array{email: string, expire_le: string}|null $enAttente
     */
    private function rendre(
        ?bool $verifie,
        ?array $enAttente,
        ?string $message,
        ?string $erreur,
        bool $connecte
    ): void {
        $this->app->render('verification_email/index', [
            'page' => 'verification_email',
            'verifie' => $verifie,
            'en_attente' => $enAttente,
            'connecte' => $connecte,
            'message' => $message,
            'erreur' => $erreur,
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * Keep the session in sync after a successful confirmation, but only for
     * the account that is actually logged in.
     */
    private function synchroniserSession(int $utilisateurId, string $email): void
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || (int) ($utilisateur['id'] ?? 0) !== $utilisateurId) {
            return;
        }

        $utilisateur['email'] = $email;
        $utilisateur['email_verifie'] = true;
        $this->session->set('utilisateur', $utilisateur);
    }

    private function utilisateurId(): ?int
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || !isset($utilisateur['id'])) {
            return null;
        }

        return (int) $utilisateur['id'];
    }

    private function consommerFlash(string $cle): ?string
    {
        $valeur = $this->session->get($cle);
        $this->session->delete($cle);

        return is_string($valeur) ? $valeur : null;
    }

    private function adresseIp(): string
    {
        $request = $this->app->request();
        $ip = isset($request->ip) ? $request->ip : '';

        return is_string($ip) ? $ip : '';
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
