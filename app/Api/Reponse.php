<?php

declare(strict_types=1);

namespace App\Api;

use flight\Engine;

/**
 * Shared helpers for JSON API responses.
 *
 * Every API version uses the same transport rules (JSON body + HTTP status);
 * only the payload shape differs, and that belongs to the version presenters.
 */
final class Reponse
{
    /** @var Engine */
    private $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * @param mixed $data
     */
    public function ok($data, int $code = 200): void
    {
        $this->app->json($data, $code);
    }

    public function erreur(string $message, int $code): void
    {
        $this->app->json(['erreur' => $message], $code);
    }
}
