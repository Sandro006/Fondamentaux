<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\CategorieRepository;
use App\Repository\ProduitRepository;
use App\Repository\StockRepository;
use App\Service\StockService;
use App\Utils\CsrfToken;
use App\Utils\Messages;
use flight\Engine;
use flight\Session;

/**
 * Stock management: strictly reserved for the 'gestionnaire' role.
 */
final class StockController
{
    private const PAR_PAGE = 10;

    /** @var Engine */
    private $app;

    /** @var StockRepository */
    private $stock;

    /** @var ProduitRepository */
    private $produits;

    /** @var CategorieRepository */
    private $categories;

    /** @var StockService */
    private $service;

    /** @var Session */
    private $session;

    /** @var CsrfToken */
    private $csrf;

    public function __construct(
        Engine $app,
        StockRepository $stock,
        ProduitRepository $produits,
        CategorieRepository $categories,
        StockService $service,
        Session $session,
        CsrfToken $csrf
    ) {
        $this->app = $app;
        $this->stock = $stock;
        $this->produits = $produits;
        $this->categories = $categories;
        $this->service = $service;
        $this->session = $session;
        $this->csrf = $csrf;
    }

    public function index(): void
    {
        if (!$this->exigerGestionnaire()) {
            return;
        }

        $query = $this->app->request()->query->getData();
        $recherche = isset($query['q']) && is_string($query['q']) ? trim($query['q']) : '';
        $categorieId = isset($query['categorie']) && is_string($query['categorie']) && ctype_digit($query['categorie'])
            ? (int) $query['categorie']
            : 0;
        $alerteSeulement = isset($query['alerte']) && $query['alerte'] === '1';
        $tri = isset($query['tri']) && is_string($query['tri']) ? $query['tri'] : 'stock_asc';
        $pageNum = isset($query['page']) && is_string($query['page']) && ctype_digit($query['page'])
            ? max(1, (int) $query['page'])
            : 1;

        $filtres = [
            'recherche' => $recherche !== '' ? $recherche : null,
            'categorieId' => $categorieId > 0 ? $categorieId : null,
            'alerteSeulement' => $alerteSeulement,
            'tri' => $tri,
        ];

        $total = $this->produits->compterProduits($filtres);
        $totalPages = max(1, (int) ceil($total / self::PAR_PAGE));
        if ($pageNum > $totalPages) {
            $pageNum = $totalPages;
        }

        $filtres['limite'] = self::PAR_PAGE;
        $filtres['decalage'] = ($pageNum - 1) * self::PAR_PAGE;

        $this->app->render('stock/index', [
            'page' => 'stock',
            'resume' => $this->stock->resumeStock(),
            'produits' => $this->produits->listerProduits($filtres),
            'categories' => $this->categories->listerCategories(),
            'filtres' => [
                'q' => $recherche,
                'categorie' => $categorieId,
                'alerte' => $alerteSeulement,
                'tri' => $tri,
            ],
            'pagination' => [
                'page' => $pageNum,
                'total' => $total,
                'total_pages' => $totalPages,
            ],
            'message' => $this->consommerFlash('flash_success'),
            'avertissement' => $this->consommerFlash('flash_warning'),
            'erreur' => $this->consommerFlash('flash_error'),
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function ajuster($id): void
    {
        if (!$this->exigerGestionnaire()) {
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

        $resultat = $this->service->ajusterStock($produitId, $donnees);
        if ($resultat['ok']) {
            $this->session->set('flash_success', Messages::STOCK_MIS_A_JOUR);
            if ($resultat['avertissement'] !== null) {
                $this->session->set('flash_warning', $resultat['avertissement']);
            }
        } else {
            $premierMessage = reset($resultat['erreurs']);
            $this->session->set(
                'flash_error',
                is_string($premierMessage) ? $premierMessage : Messages::STOCK_OPERATION_INVALIDE
            );
        }

        $this->app->redirect('/stock');
    }

    private function exigerGestionnaire(): bool
    {
        $utilisateur = $this->session->get('utilisateur');
        if (!is_array($utilisateur)) {
            $this->app->redirect('/connexion');
            return false;
        }

        $role = isset($utilisateur['role']) && is_string($utilisateur['role']) ? $utilisateur['role'] : '';
        if ($role !== 'gestionnaire') {
            $this->app->halt(403, Messages::ACCES_REFUSE);
            return false;
        }

        return true;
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
