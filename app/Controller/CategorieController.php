<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\CategorieRepository;
use App\Service\CategorieService;
use App\Utils\CsrfToken;
use App\Utils\Messages;
use flight\Engine;
use flight\Session;

/**
 * Category management: list (all connected roles) and CRUD (gestionnaire / administrateur).
 */
final class CategorieController
{
    /** @var Engine */
    private $app;

    /** @var CategorieRepository */
    private $depot;

    /** @var CategorieService */
    private $service;

    /** @var Session */
    private $session;

    /** @var CsrfToken */
    private $csrf;

    public function __construct(
        Engine $app,
        CategorieRepository $depot,
        CategorieService $service,
        Session $session,
        CsrfToken $csrf
    ) {
        $this->app = $app;
        $this->depot = $depot;
        $this->service = $service;
        $this->session = $session;
        $this->csrf = $csrf;
    }

    public function lister(): void
    {
        if (!$this->exigerConnecte()) {
            return;
        }

        $succes = $this->consommerFlash('flash_success');
        $erreur = $this->consommerFlash('flash_error');

        $this->app->render('categories/index', [
            'page' => 'categories',
            'categories' => $this->depot->listerCategories(),
            'peut_gerer' => $this->estGestionnaireOuAdmin(),
            'message' => $succes,
            'erreur' => $erreur,
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    public function afficherFormulaireCreation(): void
    {
        if (!$this->exigerGestionnaireOuAdmin()) {
            return;
        }

        $this->app->render('categories/formulaire', [
            'page' => 'categories',
            'mode' => 'creation',
            'categorie_id' => null,
            'erreurs' => [],
            'valeurs' => ['nom' => '', 'description' => ''],
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    public function creer(): void
    {
        if (!$this->exigerGestionnaireOuAdmin()) {
            return;
        }

        $donnees = $this->app->request()->data->getData();
        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }

        $resultat = $this->service->creerCategorie($donnees);
        if ($resultat['ok']) {
            $this->session->set('flash_success', Messages::CATEGORIE_CREEE);
            $this->app->redirect('/categories');
            return;
        }

        $this->app->render('categories/formulaire', [
            'page' => 'categories',
            'mode' => 'creation',
            'categorie_id' => null,
            'erreurs' => $resultat['erreurs'],
            'valeurs' => [
                'nom' => $this->champTexte($donnees, 'nom'),
                'description' => $this->champTexte($donnees, 'description'),
            ],
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function afficherFormulaireModification($id): void
    {
        if (!$this->exigerGestionnaireOuAdmin()) {
            return;
        }

        $categorie = $this->depot->trouverCategorie((int) $id);
        if ($categorie === null) {
            $this->app->halt(404, Messages::CATEGORIE_INTROUVABLE);
            return;
        }

        $this->app->render('categories/formulaire', [
            'page' => 'categories',
            'mode' => 'modification',
            'categorie_id' => $categorie['id'],
            'erreurs' => [],
            'valeurs' => [
                'nom' => $categorie['nom'],
                'description' => $categorie['description'] ?? '',
            ],
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function modifier($id): void
    {
        if (!$this->exigerGestionnaireOuAdmin()) {
            return;
        }

        $categorieId = (int) $id;
        if ($this->depot->trouverCategorie($categorieId) === null) {
            $this->app->halt(404, Messages::CATEGORIE_INTROUVABLE);
            return;
        }

        $donnees = $this->app->request()->data->getData();
        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }

        $resultat = $this->service->modifierCategorie($categorieId, $donnees);
        if ($resultat['ok']) {
            $this->session->set('flash_success', Messages::CATEGORIE_MODIFIEE);
            $this->app->redirect('/categories');
            return;
        }

        $this->app->render('categories/formulaire', [
            'page' => 'categories',
            'mode' => 'modification',
            'categorie_id' => $categorieId,
            'erreurs' => $resultat['erreurs'],
            'valeurs' => [
                'nom' => $this->champTexte($donnees, 'nom'),
                'description' => $this->champTexte($donnees, 'description'),
            ],
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function supprimer($id): void
    {
        if (!$this->exigerGestionnaireOuAdmin()) {
            return;
        }

        $donnees = $this->app->request()->data->getData();
        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }

        $categorieId = (int) $id;
        if ($this->depot->trouverCategorie($categorieId) === null) {
            $this->app->halt(404, Messages::CATEGORIE_INTROUVABLE);
            return;
        }

        $resultat = $this->service->supprimerCategorie($categorieId);
        if ($resultat['ok']) {
            $this->session->set('flash_success', Messages::CATEGORIE_SUPPRIMEE);
        } else {
            $this->session->set('flash_error', $resultat['erreurs']['general'] ?? Messages::CATEGORIE_CONTIENT_PRODUITS);
        }

        $this->app->redirect('/categories');
    }

    private function exigerConnecte(): bool
    {
        $utilisateur = $this->session->get('utilisateur');
        if (!is_array($utilisateur)) {
            $this->app->redirect('/connexion');
            return false;
        }

        return true;
    }

    private function exigerGestionnaireOuAdmin(): bool
    {
        if (!$this->exigerConnecte()) {
            return false;
        }

        if (!$this->estGestionnaireOuAdmin()) {
            $this->app->halt(403, Messages::ACCES_REFUSE);
            return false;
        }

        return true;
    }

    private function estGestionnaireOuAdmin(): bool
    {
        $utilisateur = $this->session->get('utilisateur');
        if (!is_array($utilisateur)) {
            return false;
        }

        $role = isset($utilisateur['role']) && is_string($utilisateur['role']) ? $utilisateur['role'] : '';

        return in_array($role, ['gestionnaire', 'administrateur'], true);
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
