<?php
declare(strict_types=1);

namespace App\Controller;

use App\Repository\ClientRepository;
use App\Service\ClientService;
use App\Utils\CsrfToken;
use App\Utils\Messages;
use flight\Engine;
use flight\Session;

final class ClientController
{
    private const PAR_PAGE = 10;

    /** @var Engine */
    private $app;
    /** @var ClientRepository */
    private $depot;
    /** @var ClientService */
    private $service;
    /** @var Session */
    private $session;
    /** @var CsrfToken */
    private $csrf;

    public function __construct(Engine $app, ClientRepository $depot, ClientService $service, Session $session, CsrfToken $csrf)
    {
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
        $commandes = isset($query['commandes']) && is_string($query['commandes']) && in_array($query['commandes'], ['avec', 'sans'], true)
            ? $query['commandes']
            : '';
        $tri = isset($query['tri']) && is_string($query['tri']) ? $query['tri'] : 'nom_asc';
        $inclureSupprimes = isset($query['supprimees']) && $query['supprimees'] === '1';
        $pageNum = isset($query['page']) && is_string($query['page']) && ctype_digit($query['page'])
            ? max(1, (int) $query['page'])
            : 1;

        $filtres = [
            'recherche' => $recherche !== '' ? $recherche : null,
            'commandes' => $commandes !== '' ? $commandes : null,
            'inclureSupprimes' => $inclureSupprimes,
            'tri' => $tri,
        ];

        $total = $this->depot->compterClients($filtres);
        $totalPages = max(1, (int) ceil($total / self::PAR_PAGE));
        if ($pageNum > $totalPages) {
            $pageNum = $totalPages;
        }

        $filtres['limite'] = self::PAR_PAGE;
        $filtres['decalage'] = ($pageNum - 1) * self::PAR_PAGE;

        $succes = $this->consommerFlash('flash_success');
        $erreur = $this->consommerFlash('flash_error');
        $this->app->render('clients/index', [
            'page' => 'clients',
            'clients' => $this->depot->listerClients($filtres),
            'filtres' => [
                'q' => $recherche,
                'commandes' => $commandes,
                'supprimees' => $inclureSupprimes ? '1' : '',
                'tri' => $tri,
            ],
            'pagination' => [
                'page' => $pageNum,
                'total' => $total,
                'total_pages' => $totalPages,
            ],
            'message' => $succes,
            'erreur' => $erreur,
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function afficherDetail($id): void
    {
        if (!$this->exigerConnecte()) {
            return;
        }

        $client = $this->depot->trouverDetailClient((int) $id);
        if ($client === null || $client['supprime_le'] !== null) {
            $this->app->halt(404, Messages::CLIENT_INTROUVABLE);
            return;
        }

        $commandes = $this->depot->listerCommandesClient($client['id']);
        $totalCumule = 0.0;
        $enAttente = 0;
        foreach ($commandes as $cmd) {
            if ($cmd['statut'] !== 'annulee') {
                $totalCumule += $cmd['total'];
            }
            if ($cmd['statut'] === 'en_attente') {
                $enAttente++;
            }
        }

        $this->app->render('clients/detail', [
            'page' => 'clients',
            'client' => $client,
            'commandes' => $commandes,
            'resume' => [
                'nb_commandes' => count($commandes),
                'total_cumule' => $totalCumule,
                'derniere_commande' => $commandes[0]['date_commande'] ?? null,
                'en_attente' => $enAttente,
            ],
            'message' => $this->consommerFlash('flash_success'),
            'erreur' => $this->consommerFlash('flash_error'),
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    public function afficherFormulaireCreation(): void
    {
        if (!$this->exigerConnecte()) {
            return;
        }
        $this->app->render('clients/formulaire', [
            'page' => 'clients',
            'mode' => 'creation',
            'client_id' => null,
            'erreurs' => [],
            'valeurs' => ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '', 'adresse' => ''],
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
        $utilisateur = $this->session->get('utilisateur');
        $utilisateurId = is_array($utilisateur) && isset($utilisateur['id']) ? (int) $utilisateur['id'] : null;

        $resultat = $this->service->creerClient($donnees, $utilisateurId);
        if ($resultat['ok']) {
            $this->session->set('flash_success', Messages::CLIENT_CREE);
            $this->app->redirect('/clients');
            return;
        }
        $this->app->render('clients/formulaire', [
            'page' => 'clients',
            'mode' => 'creation',
            'client_id' => null,
            'erreurs' => $resultat['erreurs'],
            'valeurs' => [
                'nom' => $this->champTexte($donnees, 'nom'),
                'prenom' => $this->champTexte($donnees, 'prenom'),
                'email' => $this->champTexte($donnees, 'email'),
                'telephone' => $this->champTexte($donnees, 'telephone'),
                'adresse' => $this->champTexte($donnees, 'adresse'),
            ],
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function afficherFormulaireModification($id): void
    {
        if (!$this->exigerConnecte()) {
            return;
        }
        $client = $this->depot->trouverClient((int) $id);
        if ($client === null || $client['supprime_le'] !== null) {
            $this->app->halt(404, Messages::CLIENT_INTROUVABLE);
            return;
        }
        $this->app->render('clients/formulaire', [
            'page' => 'clients',
            'mode' => 'modification',
            'client_id' => $client['id'],
            'erreurs' => [],
            'valeurs' => [
                'nom' => $client['nom'],
                'prenom' => $client['prenom'] ?? '',
                'email' => $client['email'] ?? '',
                'telephone' => $client['telephone'] ?? '',
                'adresse' => $client['adresse'] ?? '',
            ],
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function modifier($id): void
    {
        if (!$this->exigerConnecte()) {
            return;
        }
        $clientId = (int) $id;
        $client = $this->depot->trouverClient($clientId);
        if ($client === null || $client['supprime_le'] !== null) {
            $this->app->halt(404, Messages::CLIENT_INTROUVABLE);
            return;
        }
        $donnees = $this->app->request()->data->getData();
        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }
        $resultat = $this->service->modifierClient($clientId, $donnees);
        if ($resultat['ok']) {
            $this->session->set('flash_success', Messages::CLIENT_MODIFIE);
            $this->app->redirect('/clients');
            return;
        }
        $this->app->render('clients/formulaire', [
            'page' => 'clients',
            'mode' => 'modification',
            'client_id' => $clientId,
            'erreurs' => $resultat['erreurs'],
            'valeurs' => [
                'nom' => $this->champTexte($donnees, 'nom'),
                'prenom' => $this->champTexte($donnees, 'prenom'),
                'email' => $this->champTexte($donnees, 'email'),
                'telephone' => $this->champTexte($donnees, 'telephone'),
                'adresse' => $this->champTexte($donnees, 'adresse'),
            ],
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function supprimer($id): void
    {
        if (!$this->exigerConnecte()) {
            return;
        }
        $donnees = $this->app->request()->data->getData();
        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }
        $clientId = (int) $id;
        $client = $this->depot->trouverClient($clientId);
        if ($client === null || $client['supprime_le'] !== null) {
            $this->app->halt(404, Messages::CLIENT_INTROUVABLE);
            return;
        }
        $this->service->supprimerClient($clientId);
        $this->session->set('flash_success', Messages::CLIENT_SUPPRIME);
        $this->app->redirect('/clients');
    }

    /**
     * @param string|int $id
     */
    public function restaurer($id): void
    {
        if (!$this->exigerConnecte()) {
            return;
        }
        $donnees = $this->app->request()->data->getData();
        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }
        $clientId = (int) $id;
        $client = $this->depot->trouverClient($clientId);
        if ($client === null) {
            $this->app->halt(404, Messages::CLIENT_INTROUVABLE);
            return;
        }
        $this->depot->restaurerClient($clientId);
        $this->session->set('flash_success', Messages::CLIENT_RESTORE);
        $this->app->redirect('/clients?supprimees=1');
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
