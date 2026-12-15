<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\CommandeRepository;
use App\Service\CommandeService;
use App\Utils\CsrfToken;
use App\Utils\Messages;
use flight\Engine;
use flight\Session;

final class CommandeController
{
    private const PAR_PAGE = 10;

    /** @var Engine */
    private $app;

    /** @var CommandeRepository */
    private $depot;

    /** @var CommandeService */
    private $service;

    /** @var Session */
    private $session;

    /** @var CsrfToken */
    private $csrf;

    public function __construct(
        Engine $app,
        CommandeRepository $depot,
        CommandeService $service,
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

        $query = $this->app->request()->query->getData();
        $recherche = isset($query['q']) && is_string($query['q']) ? trim($query['q']) : '';
        $statutId = isset($query['statut_id']) && is_string($query['statut_id']) && ctype_digit($query['statut_id'])
            ? (int) $query['statut_id']
            : 0;
        $dateDebut = isset($query['date_debut']) && is_string($query['date_debut']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $query['date_debut']) === 1
            ? $query['date_debut']
            : '';
        $dateFin = isset($query['date_fin']) && is_string($query['date_fin']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $query['date_fin']) === 1
            ? $query['date_fin']
            : '';
        $inclureSupprimes = isset($query['supprimees']) && $query['supprimees'] === '1' && $this->estGestionnaireOuAdmin();
        $enRetardSeulement = isset($query['en_retard']) && $query['en_retard'] === '1';
        $tri = isset($query['tri']) && is_string($query['tri']) ? $query['tri'] : 'date_desc';
        $pageNum = isset($query['page']) && is_string($query['page']) && ctype_digit($query['page'])
            ? max(1, (int) $query['page'])
            : 1;

        $filtres = [
            'rechercheClient' => $recherche !== '' ? $recherche : null,
            'statutId' => $statutId > 0 ? $statutId : null,
            'dateDebut' => $dateDebut !== '' ? $dateDebut : null,
            'dateFin' => $dateFin !== '' ? $dateFin : null,
            'inclureSupprimes' => $inclureSupprimes,
            'enRetardSeulement' => $enRetardSeulement,
            'tri' => $tri,
        ];

        $total = $this->depot->compterCommandes($filtres);
        $totalPages = max(1, (int) ceil($total / self::PAR_PAGE));
        if ($pageNum > $totalPages) {
            $pageNum = $totalPages;
        }

        $filtres['limite'] = self::PAR_PAGE;
        $filtres['decalage'] = ($pageNum - 1) * self::PAR_PAGE;

        $this->app->render('commandes/index', [
            'page' => 'commandes',
            'commandes' => $this->depot->listerCommandes($filtres),
            'statuts' => $this->depot->listerStatuts(),
            'filtres' => [
                'q' => $recherche,
                'statut_id' => $statutId > 0 ? (string) $statutId : '',
                'date_debut' => $dateDebut,
                'date_fin' => $dateFin,
                'supprimees' => $inclureSupprimes ? '1' : '',
                'en_retard' => $enRetardSeulement ? '1' : '',
                'tri' => $tri,
            ],
            'pagination' => [
                'page' => $pageNum,
                'total' => $total,
                'total_pages' => $totalPages,
            ],
            'peut_gerer' => $this->estGestionnaireOuAdmin(),
            'message' => $this->consommerFlash('flash_success'),
            'erreur' => $this->consommerFlash('flash_error'),
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    public function afficherFormulaire(): void
    {
        if (!$this->exigerConnecte()) {
            return;
        }

        $this->app->render('commandes/formulaire', [
            'page' => 'commandes',
            'clients' => $this->depot->listerClientsActifs(),
            'produits' => $this->depot->listerProduitsActifs(),
            'erreurs' => [],
            'valeurs' => [
                'client_id' => '',
                'note' => '',
                'lignes' => [['produit_id' => '', 'quantite' => '1']],
            ],
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    public function creer(): void
    {
        if (!$this->exigerConnecte()) {
            return;
        }

        $donnees = $this->app->request()->data->getData();
        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }

        $lignes = $this->extraireLignesFormulaire($donnees);
        $utilisateur = $this->session->get('utilisateur');
        $utilisateurId = is_array($utilisateur) && isset($utilisateur['id']) ? (int) $utilisateur['id'] : null;

        $resultat = $this->service->creerCommande([
            'client_id' => $donnees['client_id'] ?? '',
            'note' => $donnees['note'] ?? '',
            'lignes' => $lignes,
        ], $utilisateurId);

        if ($resultat['ok'] && $resultat['commandeId'] !== null) {
            $this->session->set('flash_success', Messages::COMMANDE_CREEE);
            $this->app->redirect('/commandes/' . $resultat['commandeId']);
            return;
        }

        $this->app->render('commandes/formulaire', [
            'page' => 'commandes',
            'clients' => $this->depot->listerClientsActifs(),
            'produits' => $this->depot->listerProduitsActifs(),
            'erreurs' => $resultat['erreurs'],
            'valeurs' => [
                'client_id' => $this->champTexte($donnees, 'client_id'),
                'note' => $this->champTexte($donnees, 'note'),
                'lignes' => $lignes !== [] ? $lignes : [['produit_id' => '', 'quantite' => '1']],
            ],
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function detail($id): void
    {
        if (!$this->exigerConnecte()) {
            return;
        }

        $commandeId = (int) $id;
        if ($commandeId <= 0) {
            $this->app->halt(404, Messages::COMMANDE_INTROUVABLE);
            return;
        }

        $commande = $this->depot->trouverCommande($commandeId);
        if ($commande === null) {
            $this->app->halt(404, Messages::COMMANDE_INTROUVABLE);
            return;
        }

        $this->app->render('commandes/detail', [
            'page' => 'commandes',
            'commande' => $commande,
            'lignes' => $this->depot->listerLignes($commandeId),
            'peut_gerer' => $this->estGestionnaireOuAdmin(),
            'message' => $this->consommerFlash('flash_success'),
            'erreur' => $this->consommerFlash('flash_error'),
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function changerStatut($id): void
    {
        if (!$this->exigerConnecte()) {
            return;
        }

        $donnees = $this->app->request()->data->getData();
        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }

        $commandeId = (int) $id;
        if ($commandeId <= 0 || $this->depot->trouverCommande($commandeId) === null) {
            $this->app->halt(404, Messages::COMMANDE_INTROUVABLE);
            return;
        }

        $statut = trim($this->champTexte($donnees, 'statut'));

        $utilisateur = $this->session->get('utilisateur');
        $utilisateurId = is_array($utilisateur) && isset($utilisateur['id']) ? (int) $utilisateur['id'] : null;

        $resultat = $this->service->changerStatut($commandeId, $statut, $utilisateurId);
        if ($resultat['ok']) {
            $this->session->set(
                'flash_success',
                $statut === 'annulee' ? Messages::COMMANDE_ANNULEE : Messages::COMMANDE_STATUT_MODIFIE
            );
        } else {
            $msg = reset($resultat['erreurs']);
            $this->session->set('flash_error', is_string($msg) ? $msg : Messages::COMMANDE_TRANSITION_INVALIDE);
        }

        $this->app->redirect('/commandes/' . $commandeId);
    }

    /**
     * @param string|int $id
     */
    public function supprimer($id): void
    {
        if (!$this->exigerConnecte()) {
            return;
        }
        if (!$this->exigerRole(['gestionnaire', 'administrateur'])) {
            return;
        }

        $donnees = $this->app->request()->data->getData();
        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }

        $commandeId = (int) $id;
        if ($commandeId <= 0 || $this->depot->trouverCommande($commandeId) === null) {
            $this->app->halt(404, Messages::COMMANDE_INTROUVABLE);
            return;
        }

        $resultat = $this->service->supprimerCommande($commandeId);
        if ($resultat['ok']) {
            $this->session->set('flash_success', Messages::COMMANDE_SUPPRIMEE);
            $this->app->redirect('/commandes');
            return;
        }

        $msg = reset($resultat['erreurs']);
        $this->session->set('flash_error', is_string($msg) ? $msg : Messages::COMMANDE_SUPPRESSION_REFUSEE);
        $this->app->redirect('/commandes/' . $commandeId);
    }

    /**
     * @param string|int $id
     */
    public function restaurer($id): void
    {
        if (!$this->exigerConnecte()) {
            return;
        }
        if (!$this->exigerRole(['gestionnaire', 'administrateur'])) {
            return;
        }

        $donnees = $this->app->request()->data->getData();
        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }

        $commandeId = (int) $id;
        if ($commandeId <= 0 || $this->depot->trouverCommande($commandeId) === null) {
            $this->app->halt(404, Messages::COMMANDE_INTROUVABLE);
            return;
        }

        $resultat = $this->service->restaurerCommande($commandeId);
        if ($resultat['ok']) {
            $this->session->set('flash_success', Messages::COMMANDE_RESTAUREE);
        } else {
            $msg = reset($resultat['erreurs']);
            $this->session->set('flash_error', is_string($msg) ? $msg : Messages::COMMANDE_NON_SUPPRIMEE);
        }

        $this->app->redirect('/commandes/' . $commandeId);
    }

    /**
     * @param array<string, mixed> $donnees
     * @return list<array{produit_id: string, quantite: string}>
     */
    private function extraireLignesFormulaire(array $donnees): array
    {
        $lignes = [];
        if (isset($donnees['lignes']) && is_array($donnees['lignes'])) {
            foreach ($donnees['lignes'] as $ligne) {
                if (!is_array($ligne)) {
                    continue;
                }
                $lignes[] = [
                    'produit_id' => isset($ligne['produit_id']) && is_scalar($ligne['produit_id']) ? (string) $ligne['produit_id'] : '',
                    'quantite' => isset($ligne['quantite']) && is_scalar($ligne['quantite']) ? (string) $ligne['quantite'] : '',
                ];
            }
        }

        return $lignes;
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

    /**
     * @param list<string> $rolesAutorises
     */
    private function exigerRole(array $rolesAutorises): bool
    {
        $utilisateur = $this->session->get('utilisateur');
        $role = is_array($utilisateur) && isset($utilisateur['role']) && is_string($utilisateur['role'])
            ? $utilisateur['role']
            : '';

        if (!in_array($role, $rolesAutorises, true)) {
            $this->app->halt(403, Messages::ACCES_REFUSE);
            return false;
        }

        return true;
    }

    private function estGestionnaireOuAdmin(): bool
    {
        $utilisateur = $this->session->get('utilisateur');
        $role = is_array($utilisateur) && isset($utilisateur['role']) && is_string($utilisateur['role'])
            ? $utilisateur['role']
            : '';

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
