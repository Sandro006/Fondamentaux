<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Messages;
use flight\Engine;
use flight\Session;

/**
 * Restricts /admin/* routes to the 'administrateur' role.
 *
 * A non-admin (or a guest) gets a 403 even when the URL is known: hiding the
 * menu entry is not a security control.
 */
final class AdminMiddleware
{
    /** @var Engine */
    private $app;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function before(array $params): void
    {
        $utilisateur = $this->session->get('utilisateur');

        if (is_array($utilisateur) && ($utilisateur['role'] ?? '') === 'administrateur') {
            return;
        }

        $this->app->halt(403, Messages::ACCES_REFUSE);
    }
}
