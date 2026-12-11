<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Messages;
use flight\Engine;
use flight\Session;

/**
 * Blocks business write actions until the account e-mail is verified.
 *
 * Chosen rule: login stays possible and read-only pages stay available, so a
 * user is never locked out when the verification e-mail does not arrive; only
 * state-changing requests (POST) are refused. The profile page (where the
 * address can be changed or the link resent) is deliberately outside the
 * protected group.
 */
final class EmailVerifieMiddleware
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
        $method = strtoupper((string) $this->app->request()->method);

        // Read-only requests are always allowed.
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        $utilisateur = $this->session->get('utilisateur');

        // Not logged in: authentication is handled by the route itself.
        if (!is_array($utilisateur)) {
            return;
        }

        // Missing flag (session created before this feature) is treated as
        // unverified: logging in again refreshes it.
        if (($utilisateur['email_verifie'] ?? false) === true) {
            return;
        }

        $this->app->halt(403, Messages::EMAIL_NON_VERIFIE);
    }
}
