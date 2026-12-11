<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\ProfilService;
use App\Utils\CsrfToken;
use App\Utils\Messages;
use flight\Engine;
use flight\Session;

/**
 * GET  /profil               → show the profile and the two forms
 * POST /profil               → update name and e-mail
 * POST /profil/mot-de-passe   → change the password (old password required)
 *
 * The connected user id always comes from the session. No id, role or
 * role_id is ever read from the request.
 */
final class ProfilController
{
    /** @var Engine */
    private $app;

    /** @var ProfilService */
    private $service;

    /** @var Session */
    private $session;

    /** @var CsrfToken */
    private $csrf;

    public function __construct(Engine $app, ProfilService $service, Session $session, CsrfToken $csrf)
    {
        $this->app = $app;
        $this->service = $service;
        $this->session = $session;
        $this->csrf = $csrf;
    }

    /**
     * GET /profil
     */
    public function afficher(): void
    {
        $utilisateurId = $this->utilisateurId();
        if ($utilisateurId === null) {
            $this->app->redirect('/connexion');
            return;
        }

        $profil = $this->service->obtenirProfil($utilisateurId);
        if ($profil === null) {
            $this->session->clear();
            $this->app->redirect('/connexion');
            return;
        }

        $this->rendre(
            $profil,
            [],
            [],
            [],
            $this->consommerFlash('flash_success'),
            $this->consommerFlash('flash_error')
        );
    }

    /**
     * POST /profil
     */
    public function modifier(): void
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

        $resultat = $this->service->modifierProfil($utilisateurId, $donnees, $this->adresseIp());

        if ($resultat['ok'] && $resultat['profil'] !== null) {
            // The returned profile still has the current address while a new
            // one waits for confirmation, so copying it never exposes an
            // unverified e-mail in the session.
            $this->mettreAJourSession($resultat['profil']);
            $this->session->set(
                'flash_success',
                $resultat['email_en_attente']
                    ? Messages::VERIFICATION_EMAIL_ENVOYEE_NOUVELLE_ADRESSE
                    : Messages::PROFIL_MIS_A_JOUR
            );
            $this->app->redirect('/profil');
            return;
        }

        $profil = $this->service->obtenirProfil($utilisateurId);
        if ($profil === null) {
            $this->session->clear();
            $this->app->redirect('/connexion');
            return;
        }

        $this->rendre($profil, $resultat['erreurs'], [], [
            'nom' => $this->champTexte($donnees, 'nom'),
            'email' => $this->champTexte($donnees, 'email'),
        ]);
    }

    /**
     * POST /profil/mot-de-passe
     */
    public function changerMotDePasse(): void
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

        $resultat = $this->service->changerMotDePasse($utilisateurId, $donnees);

        if ($resultat['ok']) {
            // A credential change rotates the session id and the CSRF token.
            $this->session->regenerate(true);
            $this->csrf->regenerer($this->session);
            $this->session->set('flash_success', Messages::MOT_DE_PASSE_MODIFIE);
            $this->app->redirect('/profil');
            return;
        }

        $profil = $this->service->obtenirProfil($utilisateurId);
        if ($profil === null) {
            $this->session->clear();
            $this->app->redirect('/connexion');
            return;
        }

        $this->rendre($profil, [], $resultat['erreurs']);
    }

    private function utilisateurId(): ?int
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || !isset($utilisateur['id'])) {
            return null;
        }

        return (int) $utilisateur['id'];
    }

    /**
     * Keep the session display data in sync after a profile update.
     *
     * id, role_id and role are intentionally left untouched: the profile
     * request can never change them.
     *
     * @param array{id: int, nom: string, email: string, role_id: int, role: string} $profil
     */
    private function mettreAJourSession(array $profil): void
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur)) {
            return;
        }

        $utilisateur['nom'] = $profil['nom'];
        $utilisateur['email'] = $profil['email'];

        $this->session->set('utilisateur', $utilisateur);
    }

    /**
     * Render the page with only the fields the view needs.
     *
     * @param array{id: int, nom: string, email: string, role_id: int, role: string, mot_de_passe_hash?: string, email_verifie_le?: string|null} $profil
     * @param array<string, string> $erreurs
     * @param array<string, string> $erreursMotDePasse
     * @param array<string, string> $valeurs
     */
    private function rendre(
        array $profil,
        array $erreurs,
        array $erreursMotDePasse,
        array $valeurs = [],
        ?string $message = null,
        ?string $erreur = null
    ): void {
        $etat = $this->service->etatVerificationEmail($profil['id']);

        $this->app->render('profil/index', [
            'page' => 'profil',
            'profil' => [
                'id' => $profil['id'],
                'nom' => $profil['nom'],
                'email' => $profil['email'],
                'role' => $profil['role'],
                'email_verifie' => $etat['verifie'],
            ],
            'email_en_attente' => $etat['en_attente'],
            'valeurs' => [
                'nom' => $valeurs['nom'] ?? $profil['nom'],
                'email' => $valeurs['email'] ?? $profil['email'],
            ],
            'erreurs' => $erreurs,
            'erreurs_mot_de_passe' => $erreursMotDePasse,
            'message' => $message,
            'erreur' => $erreur,
            'csrf_token' => $this->csrf->token($this->session),
        ]);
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
