<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Password hashing dedicated to credentials (never a generic hash).
 *
 * bcrypt is chosen because it is available on every PHP 7.4+ build, salts
 * automatically and is deliberately slow. Argon2id is a fine alternative when
 * the PHP build ships with it (see docs/note_recherche_authentification.md).
 *
 * @see https://www.php.net/manual/en/function.password-hash.php
 */
final class PasswordHasher
{
    /**
     * bcrypt work factor. 12 is a deliberate cost: slow enough to hinder
     * brute force, fast enough for a small application (~0.2 s per hash).
     */
    private const COST = 12;

    /**
     * Hash a password for storage. The returned value includes the salt.
     */
    public function hacherMotDePasse(string $motDePasse): string
    {
        return password_hash($motDePasse, PASSWORD_BCRYPT, ['cost' => self::COST]);
    }

    /**
     * Check a password against a stored hash.
     */
    public function verifierMotDePasse(string $motDePasse, string $hash): bool
    {
        return password_verify($motDePasse, $hash);
    }
}
