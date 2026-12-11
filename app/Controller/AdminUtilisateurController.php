<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AdminUtilisateurService;
use App\Utils\CsrfToken;
use App\Utils\Messages;
use flight\Engine;
use flight\Session;

/**
 * GET  /admin/utilisateurs                            → accounts, roles, verifications
 * POST /admin/utilisateurs/{id}/role                   → change a role
 * POST /admin/utilisateurs/{id}/renvoyer-verification  → send a new e-mail link
 * POST /admin/utilisateurs/{id}/annuler-verification   → invalidate pending tokens
 *
 * Every action is reserved to administrators by AdminMiddleware.
 */
final class AdminUtilisateurController
{
    /** @var Engine */
    private $app;

    /** @var AdminUtilisateurService */
    private $service;

    /** @var Session */
    private $session;

    /** @var CsrfToken */
    private $csrf;

    public function __construct(
        Engine $app,
        AdminUtilisateurService $service,
        Session $session,
        CsrfToken $csrf
    ) {
        $this->app = $app;
        $this->service = $service;
        $this->session = $session;
        $this->csrf = $csrf;
    }

    /**
     * GET /admin/utilisateurs
     */
    public function index(): void
    {
        $this->app->render('admin/utilisateurs/index', [
            'page' => 'admin_utilisateurs',
            'utilisateurs' => $this->service->lister(),
            'roles' => $this->service->listerRoles(),
            'message' => $this->consommerFlash('flash_success'),
            'erreur' => $this->consommerFlash('flash_error'),
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * POST /admin/utilisateurs/{id}/role
     *
     * @param string|int $id
     */
    public function changerRole($id): void
    {
        $donnees = $this->app->request()->data->getData();

        if (!$this->csrfValide($donnees)) {
            return;
        }

        $resultat = $this->service->changerRole($this->identifiant($id), $this->champTexte($donnees, 'role'));

        if ($resultat['ok']) {
            if ($resultat['utilisateur'] !== null) {
                $this->synchroniserSession($resultat['utilisateur']);
            }
            $this->session->set('flash_success', Messages::ADMIN_ROLE_MODIFIE);
        } elseif ($resultat['erreur'] === Messages::UTILISATEUR_INTROUVABLE) {
            $this->app->halt(404, Messages::UTILISATEUR_INTROUVABLE);
            return;
        } else {
            $this->session->set('flash_error', (string) $resultat['erreur']);
        }

        $this->app->redirect('/admin/utilisateurs');
    }

    /**
     * POST /admin/utilisateurs/{id}/renvoyer-verification
     *
     * @param string|int $id
     */
    public function renvoyerVerification($id): void
    {
        $donnees = $this->app->request()->data->getData();

        if (!$this->csrfValide($donnees)) {
            return;
        }

        $resultat = $this->service->renvoyerVerification($this->identifiant($id), $this->adresseIp());

        if ($resultat['ok']) {
            $this->session->set('flash_success', Messages::ADMIN_VERIFICATION_RENVOYEE);
        } elseif ($resultat['erreur'] === Messages::UTILISATEUR_INTROUVABLE) {
            $this->app->halt(404, Messages::UTILISATEUR_INTROUVABLE);
            return;
        } else {
            $this->session->set('flash_error', (string) $resultat['erreur']);
        }

        $this->app->redirect('/admin/utilisateurs');
    }

    /**
     * POST /admin/utilisateurs/{id}/annuler-verification
     *
     * @param string|int $id
     */
    public function annulerVerification($id): void
    {
        $donnees = $this->app->request()->data->getData();

        if (!$this->csrfValide($donnees)) {
            return;
        }

        if (!$this->service->annulerVerification($this->identifiant($id))) {
            $this->app->halt(404, Messages::UTILISATEUR_INTROUVABLE);
            return;
        }

        $this->session->set('flash_success', Messages::ADMIN_VERIFICATION_ANNULEE);
        $this->app->redirect('/admin/utilisateurs');
    }

    /**
     * @param array<string, mixed> $donnees
     */
    private function csrfValide(array $donnees): bool
    {
        if ($this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            return true;
        }

        $this->app->halt(403, Messages::CSRF_INVALIDE);

        return false;
    }

    /**
     * Keep the session in sync when an administrator changes their own role.
     *
     * @param array{id: int, role: string, role_id: int} $utilisateur
     */
    private function synchroniserSession(array $utilisateur): void
    {
        $connecte = $this->session->get('utilisateur');

        if (!is_array($connecte) || (int) ($connecte['id'] ?? 0) !== $utilisateur['id']) {
            return;
        }

        $connecte['role'] = $utilisateur['role'];
        $connecte['role_id'] = $utilisateur['role_id'];
        $this->session->set('utilisateur', $connecte);
    }

    /**
     * @param string|int $id Route segment (the pattern already enforces digits)
     */
    private function identifiant($id): int
    {
        return is_numeric($id) ? (int) $id : 0;
    }

    private function adresseIp(): string
    {
        $request = $this->app->request();
        $ip = isset($request->ip) ? $request->ip : '';

        return is_string($ip) ? $ip : '';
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
