<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\ClientRepository;
use App\Repository\CorbeilleRepository;
use App\Repository\ProduitRepository;
use App\Service\CommandeService;
use App\Utils\CsrfToken;
use App\Utils\Messages;
use flight\Engine;
use flight\Session;

final class CorbeilleController
{
    /** @var Engine */
    private $app;

    /** @var CorbeilleRepository */
    private $corbeille;

    /** @var ClientRepository */
    private $clients;

    /** @var ProduitRepository */
    private $produits;

    /** @var CommandeService */
    private $commandes;

    /** @var Session */
    private $session;

    /** @var CsrfToken */
    private $csrf;

    public function __construct(
        Engine $app,
        CorbeilleRepository $corbeille,
        ClientRepository $clients,
        ProduitRepository $produits,
        CommandeService $commandes,
        Session $session,
        CsrfToken $csrf
    ) {
        $this->app = $app;
        $this->corbeille = $corbeille;
        $this->clients = $clients;
        $this->produits = $produits;
        $this->commandes = $commandes;
        $this->session = $session;
        $this->csrf = $csrf;
    }

    public function index(): void
    {
        if (!$this->exigerGestionnaireOuAdmin()) {
            return;
        }

        $this->app->render('corbeille/index', [
            'page' => 'corbeille',
            'clients' => $this->corbeille->listerClientsSupprimes(),
            'produits' => $this->corbeille->listerProduitsSupprimes(),
            'commandes' => $this->corbeille->listerCommandesSupprimees(),
            'est_admin' => $this->estAdmin(),
            'message' => $this->consommerFlash('flash_success'),
            'erreur' => $this->consommerFlash('flash_error'),
            'csrf_token' => $this->csrf->token($this->session),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function restaurer(string $entite, $id): void
    {
        if (!$this->exigerGestionnaireOuAdmin()) {
            return;
        }

        $donnees = $this->app->request()->data->getData();
        $jeton = isset($donnees['csrf_token']) && is_string($donnees['csrf_token']) ? $donnees['csrf_token'] : '';
        if (!$this->csrf->verifier($this->session, $jeton)) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }

        $entiteId = (int) $id;
        if ($entiteId <= 0) {
            $this->app->halt(404);
            return;
        }

        if ($entite === 'clients') {
            if (!$this->clients->restaurerClient($entiteId)) {
                $this->app->halt(404, Messages::CLIENT_INTROUVABLE);
                return;
            }
            $this->session->set('flash_success', Messages::CLIENT_RESTORE);
        } elseif ($entite === 'produits') {
            if (!$this->produits->restaurerProduit($entiteId)) {
                $this->app->halt(404, Messages::PRODUIT_INTROUVABLE);
                return;
            }
            $this->session->set('flash_success', Messages::PRODUIT_RESTAURE);
        } elseif ($entite === 'commandes') {
            $res = $this->commandes->restaurerCommande($entiteId);
            if (!$res['ok']) {
                $msg = reset($res['erreurs']);
                $this->session->set('flash_error', is_string($msg) ? $msg : Messages::COMMANDE_INTROUVABLE);
                $this->app->redirect('/corbeille');
                return;
            }
            $this->session->set('flash_success', Messages::COMMANDE_RESTAUREE);
        } else {
            $this->app->halt(404);
            return;
        }

        $this->app->redirect('/corbeille');
    }

    /**
     * @param string|int $id
     */
    public function supprimerDefinitivement(string $entite, $id): void
    {
        if (!$this->exigerAdmin()) {
            return;
        }

        $donnees = $this->app->request()->data->getData();
        $jeton = isset($donnees['csrf_token']) && is_string($donnees['csrf_token']) ? $donnees['csrf_token'] : '';
        if (!$this->csrf->verifier($this->session, $jeton)) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }

        $entiteId = (int) $id;
        if ($entiteId <= 0) {
            $this->app->halt(404);
            return;
        }

        if ($entite === 'clients') {
            $res = $this->corbeille->supprimerClientDefinitivement($entiteId);
            if ($res === 'introuvable') {
                $this->app->halt(404, Messages::CLIENT_INTROUVABLE);
                return;
            }
            if ($res === 'reference') {
                $this->session->set('flash_error', Messages::CORBEILLE_SUPPRESSION_BLOQUEE_CLIENT);
            } else {
                $this->session->set('flash_success', Messages::CORBEILLE_SUPPRESSION_DEFINITIVE_CLIENT);
            }
        } elseif ($entite === 'produits') {
            $res = $this->corbeille->supprimerProduitDefinitivement($entiteId);
            if ($res === 'introuvable') {
                $this->app->halt(404, Messages::PRODUIT_INTROUVABLE);
                return;
            }
            if ($res === 'reference') {
                $this->session->set('flash_error', Messages::CORBEILLE_SUPPRESSION_BLOQUEE_PRODUIT);
            } else {
                $this->session->set('flash_success', Messages::CORBEILLE_SUPPRESSION_DEFINITIVE_PRODUIT);
            }
        } elseif ($entite === 'commandes') {
            $res = $this->corbeille->supprimerCommandeDefinitivement($entiteId);
            if ($res === 'introuvable') {
                $this->app->halt(404, Messages::COMMANDE_INTROUVABLE);
                return;
            }
            $this->session->set('flash_success', Messages::CORBEILLE_SUPPRESSION_DEFINITIVE_COMMANDE);
        } else {
            $this->app->halt(404);
            return;
        }

        $this->app->redirect('/corbeille');
    }

    private function exigerGestionnaireOuAdmin(): bool
    {
        $utilisateur = $this->session->get('utilisateur');
        if (!is_array($utilisateur)) {
            $this->app->redirect('/connexion');
            return false;
        }

        $role = isset($utilisateur['role']) && is_string($utilisateur['role']) ? $utilisateur['role'] : '';
        if (!in_array($role, ['gestionnaire', 'administrateur'], true)) {
            $this->app->halt(403, Messages::ACCES_REFUSE);
            return false;
        }

        return true;
    }

    private function exigerAdmin(): bool
    {
        $utilisateur = $this->session->get('utilisateur');
        if (!is_array($utilisateur)) {
            $this->app->redirect('/connexion');
            return false;
        }

        if (!$this->estAdmin()) {
            $this->app->halt(403, Messages::ACCES_REFUSE);
            return false;
        }

        return true;
    }

    private function estAdmin(): bool
    {
        $utilisateur = $this->session->get('utilisateur');
        $role = is_array($utilisateur) && isset($utilisateur['role']) && is_string($utilisateur['role'])
            ? $utilisateur['role']
            : '';

        return $role === 'administrateur';
    }

    private function consommerFlash(string $cle): ?string
    {
        $valeur = $this->session->get($cle);
        $this->session->delete($cle);

        return is_string($valeur) ? $valeur : null;
    }
}
