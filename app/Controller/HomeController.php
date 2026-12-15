<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\ProduitRepository;
use App\Repository\TableauDeBordRepository;
use flight\Engine;
use flight\Session;

/**
 * GET / — visitor entry point and dashboard.
 *
 * A visitor (no session user) gets the public landing page; a connected user
 * gets the dashboard.
 */
final class HomeController
{
    /** @var Engine */
    private $app;

    /** @var Session */
    private $session;

    /** @var TableauDeBordRepository */
    private $tableauDeBord;

    /** @var ProduitRepository */
    private $produits;

    public function __construct(
        Engine $app,
        Session $session,
        TableauDeBordRepository $tableauDeBord,
        ProduitRepository $produits
    ) {
        $this->app = $app;
        $this->session = $session;
        $this->tableauDeBord = $tableauDeBord;
        $this->produits = $produits;
    }

    public function index(): void
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur)) {
            $this->app->render('landing/index', [
                'title' => 'Papeterie — Gestion simple de votre papeterie',
                'produits' => $this->produits->listerProduits(['limite' => 12]),
            ]);
            return;
        }

        $role = isset($utilisateur['role']) && is_string($utilisateur['role']) ? $utilisateur['role'] : '';

        if ($role === 'utilisateur') {
            $this->app->redirect('/commandes/nouvelle');
            return;
        }

        $query = $this->app->request()->query->getData();
        $periode = isset($query['periode']) && is_string($query['periode']) ? $query['periode'] : 'tout';
        $dateDebut = isset($query['date_debut']) && is_string($query['date_debut']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $query['date_debut']) === 1
            ? $query['date_debut']
            : null;
        $dateFin = isset($query['date_fin']) && is_string($query['date_fin']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $query['date_fin']) === 1
            ? $query['date_fin']
            : null;

        if ($dateDebut === null && $dateFin === null) {
            if ($periode === '7j') {
                $dateDebut = gmdate('Y-m-d', strtotime('-6 days'));
                $dateFin = gmdate('Y-m-d');
            } elseif ($periode === '30j') {
                $dateDebut = gmdate('Y-m-d', strtotime('-29 days'));
                $dateFin = gmdate('Y-m-d');
            } elseif ($periode === '90j') {
                $dateDebut = gmdate('Y-m-d', strtotime('-89 days'));
                $dateFin = gmdate('Y-m-d');
            } else {
                $periode = 'tout';
            }
        } else {
            $periode = 'personnalisee';
        }

        $granularite = in_array($periode, ['7j', '30j'], true) ? 'jour' : 'mois';

        $this->app->render('accueil/index', [
            'page' => 'accueil',
            'utilisateur' => $utilisateur,
            'indicateurs' => $this->tableauDeBord->indicateurs($dateDebut, $dateFin),
            'alertes' => $this->tableauDeBord->alertes(),
            'evolution' => $this->tableauDeBord->evolutionCommandes($dateDebut, $dateFin, $granularite),
            'repartition_statuts' => $this->tableauDeBord->repartitionStatuts($dateDebut, $dateFin),
            'top_produits' => $this->tableauDeBord->topProduits($dateDebut, $dateFin, 5),
            'commandes_recentes' => $this->tableauDeBord->commandesRecentes($dateDebut, $dateFin, 5),
            'filtres' => [
                'periode' => $periode,
                'date_debut' => $dateDebut ?? '',
                'date_fin' => $dateFin ?? '',
                'granularite' => $granularite,
            ],
            'peut_voir_ca' => in_array($role, ['gestionnaire', 'administrateur'], true),
        ]);
    }
}
