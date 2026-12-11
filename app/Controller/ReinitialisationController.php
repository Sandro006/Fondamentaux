<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\MotDePasseOublieService;
use App\Utils\CsrfToken;
use App\Utils\Messages;
use flight\Engine;
use flight\Session;

/**
 * GET  /reinitialisation/{jeton} → new password form when the token is valid
 * POST /reinitialisation/{jeton} → validate and change the password
 */
final class ReinitialisationController
{
    /** @var Engine */
    private $app;

    /** @var MotDePasseOublieService */
    private $service;

    /** @var Session */
    private $session;

    /** @var CsrfToken */
    private $csrf;

    public function __construct(
        Engine $app,
        MotDePasseOublieService $service,
        Session $session,
        CsrfToken $csrf
    ) {
        $this->app = $app;
        $this->service = $service;
        $this->session = $session;
        $this->csrf = $csrf;
    }

    /**
     * @param string|int $jeton
     */
    public function afficherFormulaire($jeton): void
    {
        $jetonTexte = is_string($jeton) ? $jeton : '';

        if (!$this->service->jetonValide($jetonTexte)) {
            $this->rendre($jetonTexte, false, [], Messages::REINITIALISATION_JETON_INVALIDE);
            return;
        }

        $this->rendre($jetonTexte, true, []);
    }

    /**
     * @param string|int $jeton
     */
    public function reinitialiser($jeton): void
    {
        $jetonTexte = is_string($jeton) ? $jeton : '';
        $donnees = $this->app->request()->data->getData();

        if (!$this->csrf->verifier($this->session, $this->champTexte($donnees, 'csrf_token'))) {
            $this->app->halt(403, Messages::CSRF_INVALIDE);
            return;
        }

        $resultat = $this->service->reinitialiser($jetonTexte, $donnees);

        if ($resultat['ok']) {
            $this->session->set('flash_success', Messages::REINITIALISATION_SUCCES);
            $this->app->redirect('/connexion');
            return;
        }

        $this->rendre($jetonTexte, $this->service->jetonValide($jetonTexte), $resultat['erreurs']);
    }

    /**
     * @param array<string, string> $erreurs
     */
    private function rendre(
        string $jeton,
        bool $jetonValide,
        array $erreurs,
        ?string $erreur = null
    ): void {
        $this->app->render('reinitialisation/index', [
            'jeton' => $jeton,
            'jeton_valide' => $jetonValide,
            'erreurs' => $erreurs,
            'erreur' => $erreur,
            'csrf_token' => $this->csrf->token($this->session),
        ]);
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
