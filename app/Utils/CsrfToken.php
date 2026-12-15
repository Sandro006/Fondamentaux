<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Session;

/**
 * Per-session anti-CSRF token for state-changing form posts.
 *
 * The token is compared with hash_equals() (constant time). A missing or
 * malformed token is always rejected.
 */
final class CsrfToken
{
    private const SESSION_KEY = 'csrf_token';

    /**
     * Return the current token, creating it on first use.
     */
    public function token(Session $session): string
    {
        $token = $session->get(self::SESSION_KEY);

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $session->set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    /**
     * Check a token submitted with a form.
     */
    public function verifier(Session $session, ?string $soumis): bool
    {
        $attendu = $session->get(self::SESSION_KEY);

        if (!is_string($attendu) || $attendu === '' || !is_string($soumis) || $soumis === '') {
            return false;
        }

        return hash_equals($attendu, $soumis);
    }

    /**
     * Drop the token (e.g. after a successful login) so the next page gets a
     * fresh one.
     */
    public function regenerer(Session $session): void
    {
        $session->delete(self::SESSION_KEY);
    }
}
