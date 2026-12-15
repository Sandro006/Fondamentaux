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

    /**
     * Format d'erreur structuré de la v2.
     *
     * @param array<string, string> $champs
     */
    public function erreurDetaillee(string $code, string $message, array $champs = [], int $httpCode = 400): void
    {
        $this->app->json([
            'erreur' => [
                'code' => $code,
                'message' => $message,
                'champs' => (object) $champs,
            ],
        ], $httpCode);
    }

    /**
     * JSON 404 used when no route matches an /api URL.
     */
    public function routeIntrouvable(): void
    {
        $this->erreur('Route introuvable', 404);
    }

    /**
     * True for /api and /api/... so unknown API URLs answer in JSON instead
     * of the HTML 404 page. strpos() keeps PHP 7.4 compatibility.
     */
    public static function urlEstApi(string $url): bool
    {
        return $url === '/api' || strpos($url, '/api/') === 0;
    }
}
