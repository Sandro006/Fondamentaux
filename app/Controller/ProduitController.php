<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\CategorieRepository;
use App\Repository\ProduitRepository;
use App\Service\ProduitService;
use App\Utils\CsrfToken;
use App\Utils\Messages;
use App\Utils\ReferenceProduit;
use flight\Engine;
use flight\Session;

/**
 * Product catalog management: filterable list (all connected roles) and CRUD (gestionnaire / administrateur).
 */
final class ProduitController
{
    private const PAR_PAGE = 10;

    /** @var Engine */
    private $app;

    /** @var ProduitRepository */
    private $produits;

    /** @var CategorieRepository */
    private $categories;

    /** @var ProduitService */
    private $service;

    /** @var Session */
    private $session;

    /** @var CsrfToken */
    private $csrf;

    public function __construct(
        Engine $app,
        ProduitRepository $produits,
        CategorieRepository $categories,
        ProduitService $service,
        Session $session,
        CsrfToken $csrf
    ) {
        $this->app = $app;
        $this->produits = $produits;
        $this->categories = $categories;
        $this->service = $service;
        $this->session = $session;
        $this->csrf = $csrf;
    }

    public function lister(): void
    {
        if (!$this->exigerConnecte()) {
            return;
        }

        $query = $this->app->request()->query->getData();
        $recherche = isset($query['q']) && is_string($query['q']) ? trim($query['q']) : '';
        $categorieId = isset($query['categorie']) && is_string($query['categorie']) && ctype_digit($query['categorie'])
            ? (int) $query['categorie']
            : 0;
        $alerteSeulement = isset($query['alerte']) && $query['alerte'] === '1';
        $inclureSupprimes = isset($query['supprimees']) && $query['supprimees'] === '1' && $this->estGestionnaireOuAdmin();
        $tri = isset($query['tri']) && is_string($query['tri']) ? $query['tri'] : 'nom_asc';
        $pageNum = isset($query['page']) && is_string($query['page']) && ctype_digit($query['page'])
            ? max(1, (int) $query['page'])
            : 1;

        $filtres = [
            'recherche' => $recherche !== '' ? $recherche : null,
            'categorieId' => $categorieId > 0 ? $categorieId : null,
            'alerteSeulement' => $alerteSeulement,
            'inclureSupprimes' => $inclureSupprimes,
            'tri' => $tri,
        ];

        $total = $this->produits->compterProduits($filtres);
        $totalPages = max(1, (int) ceil($total / self::PAR_PAGE));
        if ($pageNum > $totalPages) {
            $pageNum = $totalPages;
        }

        $filtres['limite'] = self::PAR_PAGE;
        $filtres['decalage'] = ($pageNum - 1) * self::PAR_PAGE;

        $this->app->render('produits/index', [
            'page' => 'produits',
            'produits' => $this->produits->listerProduits($filtres),
            'categories' => $this->categories->listerCategories(),
            'filtres' => [
                'q' => $recherche,
                'categorie' => $categorieId,
                'alerte' => $alerteSeulement,
                'supprimees' => $inclureSupprimes,
                'tri' => $tri,
            ],
            'pagination' => [
                'page' => $pageNum,
                'total' => $total,
                'total_pages' => $totalPages,
            ],
            'peut_gerer' => $this->estGestionnaireOuAdmin(),
            'message' => $this->consommerFlash('flash_success'),
            'avertissement' => $this->consommerFlash('flash_warning'),
            'erreur' => $this->consommerFlash('flash_error'),
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    public function afficherFormulaireCreation(): void
    {
        if (!$this->exigerGestionnaireOuAdmin()) {
            return;
        }

        $this->rendreFormulaireCreation([
            'reference' => '',
            'nom' => '',
            'description' => '',
            'categorie_id' => '',
            'prix_unitaire' => '',
            'stock' => '0',
            'seuil_alerte' => '5',
        ], []);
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

        $resultat = $this->service->creerProduit($donnees);
        if ($resultat['ok']) {
            $this->session->set('flash_success', Messages::PRODUIT_CREE);
            if ($resultat['avertissement'] !== null) {
                $this->session->set('flash_warning', $resultat['avertissement']);
            }
            $this->app->redirect('/produits');
            return;
        }

        $this->rendreFormulaireCreation($this->extraireValeurs($donnees), $resultat['erreurs']);
    }

    /**
     * @param string|int $id
     */
    public function afficherFormulaireModification($id): void
    {
        if (!$this->exigerGestionnaireOuAdmin()) {
            return;
        }

        $produit = $this->produits->trouverProduit((int) $id);
        if ($produit === null) {
            $this->app->halt(404, Messages::PRODUIT_INTROUVABLE);
            return;
        }

        $this->app->render('produits/formulaire', [
            'page' => 'produits',
            'mode' => 'modification',
            'produit_id' => $produit['id'],
            'categories' => $this->categories->listerCategories(),
            'erreurs' => [],
            'valeurs' => [
                'reference' => $produit['reference'],
                'nom' => $produit['nom'],
                'description' => $produit['description'] ?? '',
                'categorie_id' => (string) $produit['categorie_id'],
                'prix_unitaire' => (string) $produit['prix_unitaire'],
                'stock' => (string) $produit['stock'],
                'seuil_alerte' => (string) $produit['seuil_alerte'],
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

        $produitId = (int) $id;
        if ($this->produits->trouverProduit($produitId) === null) {
            $this->app->halt(404, Messages::PRODUIT_INTROUVABLE);
            return;
        }

        $donnees = $this->app->request()->data->getData();
        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }

        $resultat = $this->service->modifierProduit($produitId, $donnees);
        if ($resultat['ok']) {
            $this->session->set('flash_success', Messages::PRODUIT_MODIFIE);
            if ($resultat['avertissement'] !== null) {
                $this->session->set('flash_warning', $resultat['avertissement']);
            }
            $this->app->redirect('/produits');
            return;
        }

        $this->app->render('produits/formulaire', [
            'page' => 'produits',
            'mode' => 'modification',
            'produit_id' => $produitId,
            'categories' => $this->categories->listerCategories(),
            'erreurs' => $resultat['erreurs'],
            'valeurs' => $this->extraireValeurs($donnees),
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

        $produitId = (int) $id;
        if ($this->produits->trouverProduit($produitId) === null) {
            $this->app->halt(404, Messages::PRODUIT_INTROUVABLE);
            return;
        }

        $this->service->supprimerProduit($produitId);
        $this->session->set('flash_success', Messages::PRODUIT_SUPPRIME);
        $this->app->redirect('/produits');
    }

    /**
     * @param string|int $id
     */
    public function restaurer($id): void
    {
        if (!$this->exigerGestionnaireOuAdmin()) {
            return;
        }

        $donnees = $this->app->request()->data->getData();
        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }

        $produitId = (int) $id;
        if (!$this->produits->restaurerProduit($produitId)) {
            $this->app->halt(404, Messages::PRODUIT_INTROUVABLE);
            return;
        }

        $this->session->set('flash_success', Messages::PRODUIT_RESTAURE);
        $this->app->redirect('/produits?supprimees=1');
    }

    /**
     * @param array<string, string> $valeurs
     * @param array<string, string> $erreurs
     */
    private function rendreFormulaireCreation(array $valeurs, array $erreurs): void
    {
        $categories = $this->categories->listerCategories();

        $this->app->render('produits/formulaire', [
            'page' => 'produits',
            'mode' => 'creation',
            'produit_id' => null,
            'categories' => $categories,
            'references_auto' => $this->referencesAutomatiques($categories),
            'erreurs' => $erreurs,
            'valeurs' => $valeurs,
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * Next available reference per category, e.g. category "Écriture" -> "ECR-004".
     *
     * @param list<array{id: int, nom: string, description: string|null, nb_produits: int}> $categories
     * @return array<int, string>
     */
    private function referencesAutomatiques(array $categories): array
    {
        $references = [];
        foreach ($categories as $categorie) {
            $prefixe = ReferenceProduit::prefixe($categorie['nom']);
            $references[$categorie['id']] = ReferenceProduit::prochaineReference(
                $prefixe,
                $this->produits->listerReferencesAvecPrefixe($prefixe)
            );
        }

        return $references;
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
     * @return array<string, string>
     */
    private function extraireValeurs(array $donnees): array
    {
        return [
            'reference' => $this->champTexte($donnees, 'reference'),
            'nom' => $this->champTexte($donnees, 'nom'),
            'description' => $this->champTexte($donnees, 'description'),
            'categorie_id' => $this->champTexte($donnees, 'categorie_id'),
            'prix_unitaire' => $this->champTexte($donnees, 'prix_unitaire'),
            'stock' => $this->champTexte($donnees, 'stock'),
            'seuil_alerte' => $this->champTexte($donnees, 'seuil_alerte'),
        ];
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
