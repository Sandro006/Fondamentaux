<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Api\V1\CommandeControllerV1;
use App\Api\V2\CommandeControllerV2;
use App\Controller\AdminEmailController;
use App\Controller\AdminUtilisateurController;
use App\Controller\ClientController;
use App\Controller\CategorieController;
use App\Controller\CommandeController;
use App\Controller\ConnexionController;
use App\Controller\CorbeilleController;
use App\Controller\HomeController;
use App\Controller\InscriptionController;
use App\Controller\MotDePasseOublieController;
use App\Controller\PostController;
use App\Controller\ProduitController;
use App\Controller\ProfilController;
use App\Controller\ReinitialisationController;
use App\Controller\StockController;
use App\Controller\VerificationEmailController;
use App\Middleware\AdminMiddleware;
use App\Middleware\EmailVerifieMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);

    // Posts and auth require SimplePdo. Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/inscription', [InscriptionController::class, 'afficherFormulaire']);
        $router->post('/inscription', [InscriptionController::class, 'traiterInscription']);

        $router->get('/connexion', [ConnexionController::class, 'afficherFormulaire']);
        $router->post('/connexion', [ConnexionController::class, 'traiterConnexion']);
        $router->post('/deconnexion', [ConnexionController::class, 'deconnecter']);

        $router->get('/mot-de-passe-oublie', [MotDePasseOublieController::class, 'afficherFormulaire']);
        $router->post('/mot-de-passe-oublie', [MotDePasseOublieController::class, 'envoyerLien']);
        $router->get('/reinitialisation/@jeton:[a-f0-9]{64}', [ReinitialisationController::class, 'afficherFormulaire']);
        $router->post('/reinitialisation/@jeton:[a-f0-9]{64}', [ReinitialisationController::class, 'reinitialiser']);

        $router->get('/profil', [ProfilController::class, 'afficher']);
        $router->post('/profil', [ProfilController::class, 'modifier']);
        $router->post('/profil/mot-de-passe', [ProfilController::class, 'changerMotDePasse']);

        // E-mail verification: the confirmation link must work even when
        // opened from another browser (no login required).
        $router->get('/verification-email', [VerificationEmailController::class, 'afficher']);
        $router->get('/verification-email/@jeton:[a-f0-9]{64}', [VerificationEmailController::class, 'confirmer']);
        $router->post('/verification-email/renvoyer', [VerificationEmailController::class, 'renvoyer']);

        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        // Business routes: writes are refused until the e-mail is verified.
        $router->group('', function (Router $router): void {
            $router->get('/categories', [CategorieController::class, 'lister']);
            $router->get('/categories/nouveau', [CategorieController::class, 'afficherFormulaireCreation']);
            $router->post('/categories', [CategorieController::class, 'creer']);
            $router->get('/categories/@id:[0-9]+/modifier', [CategorieController::class, 'afficherFormulaireModification']);
            $router->post('/categories/@id:[0-9]+/modifier', [CategorieController::class, 'modifier']);
            $router->post('/categories/@id:[0-9]+/supprimer', [CategorieController::class, 'supprimer']);

            $router->get('/clients', [ClientController::class, 'lister']);
            $router->get('/clients/creer', [ClientController::class, 'afficherFormulaireCreation']);
            $router->post('/clients/creer', [ClientController::class, 'creer']);
            $router->get('/clients/@id:[0-9]+', [ClientController::class, 'afficherDetail']);
            $router->get('/clients/@id:[0-9]+/modifier', [ClientController::class, 'afficherFormulaireModification']);
            $router->post('/clients/@id:[0-9]+/modifier', [ClientController::class, 'modifier']);
            $router->post('/clients/@id:[0-9]+/supprimer', [ClientController::class, 'supprimer']);
            $router->post('/clients/@id:[0-9]+/restaurer', [ClientController::class, 'restaurer']);

            $router->get('/produits', [ProduitController::class, 'lister']);
            $router->get('/produits/nouveau', [ProduitController::class, 'afficherFormulaireCreation']);
            $router->post('/produits', [ProduitController::class, 'creer']);
            $router->get('/produits/@id:[0-9]+/modifier', [ProduitController::class, 'afficherFormulaireModification']);
            $router->post('/produits/@id:[0-9]+/modifier', [ProduitController::class, 'modifier']);
            $router->post('/produits/@id:[0-9]+/supprimer', [ProduitController::class, 'supprimer']);
            $router->post('/produits/@id:[0-9]+/restaurer', [ProduitController::class, 'restaurer']);

            $router->get('/stock', [StockController::class, 'index']);
            $router->post('/stock/@id:[0-9]+/ajuster', [StockController::class, 'ajuster']);

            $router->get('/commandes', [CommandeController::class, 'lister']);
            $router->get('/commandes/nouvelle', [CommandeController::class, 'afficherFormulaire']);
            $router->post('/commandes/nouvelle', [CommandeController::class, 'creer']);
            $router->get('/commandes/@id:[0-9]+', [CommandeController::class, 'detail']);
            $router->post('/commandes/@id:[0-9]+/statut', [CommandeController::class, 'changerStatut']);
            $router->post('/commandes/@id:[0-9]+/supprimer', [CommandeController::class, 'supprimer']);
            $router->post('/commandes/@id:[0-9]+/restaurer', [CommandeController::class, 'restaurer']);

            $router->get('/corbeille', [CorbeilleController::class, 'index']);
            $router->post('/corbeille/@entite:[a-z]+/@id:[0-9]+/restaurer', [CorbeilleController::class, 'restaurer']);
            $router->post('/corbeille/@entite:[a-z]+/@id:[0-9]+/supprimer-definitivement', [CorbeilleController::class, 'supprimerDefinitivement']);
        }, [EmailVerifieMiddleware::class]);

        // Administration: reserved to the 'administrateur' role (403 otherwise).
        $router->group('/admin', function (Router $router): void {
            $router->get('/utilisateurs', [AdminUtilisateurController::class, 'index']);
            $router->post('/utilisateurs/@id:[0-9]+/role', [AdminUtilisateurController::class, 'changerRole']);
            $router->post('/utilisateurs/@id:[0-9]+/renvoyer-verification', [AdminUtilisateurController::class, 'renvoyerVerification']);
            $router->post('/utilisateurs/@id:[0-9]+/annuler-verification', [AdminUtilisateurController::class, 'annulerVerification']);
            $router->get('/emails', [AdminEmailController::class, 'index']);
            $router->post('/emails/valider', [AdminEmailController::class, 'valider']);
        }, [AdminMiddleware::class]);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);

            // Versioned JSON API (TP Webservice). All versions share CommandeModel.
            $router->group('/v1', function (Router $router): void {
                $router->get('/commandes', [CommandeControllerV1::class, 'lister']);
                $router->get('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'lire']);
                $router->post('/commandes', [CommandeControllerV1::class, 'creer']);
                $router->put('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'modifier']);
                $router->delete('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'supprimer']);
            });

            $router->group('/v2', function (Router $router): void {
                $router->get('/commandes', [CommandeControllerV2::class, 'lister']);
                $router->get('/commandes/@id:[0-9]+', [CommandeControllerV2::class, 'lire']);
                $router->post('/commandes', [CommandeControllerV2::class, 'creer']);
                $router->put('/commandes/@id:[0-9]+', [CommandeControllerV2::class, 'modifier']);
                $router->delete('/commandes/@id:[0-9]+', [CommandeControllerV2::class, 'supprimer']);
            });
        });
    }
}, [SecurityHeadersMiddleware::class]);
