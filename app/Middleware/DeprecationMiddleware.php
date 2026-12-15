<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;

/**
 * Announces the retirement of API v1 through standard HTTP headers.
 *
 * Attach it to the /api/v1 group only: v2 is the successor version and must
 * not carry the deprecation headers.
 */
final class DeprecationMiddleware
{
    /** @var Engine */
    private $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function before(array $params): void
    {
        $response = $this->app->response();
        $response->header('Deprecation', 'true');
        $response->header('Sunset', 'Wed, 30 Jun 2027 23:59:59 GMT');
        $response->header('Link', '</api/v2>; rel="successor-version"');
    }
}
