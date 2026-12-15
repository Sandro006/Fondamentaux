<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\DeprecationMiddleware;
use flight\Engine;
use flight\net\Response;
use PHPUnit\Framework\TestCase;

final class DeprecationMiddlewareTest extends TestCase
{
    public function testBeforeAnnonceLaDepreciationDeLaV1(): void
    {
        $headers = [];

        $response = $this->getMockBuilder(Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();

        $response->method('header')
            ->willReturnCallback(static function ($name, $value = null) use (&$headers, $response) {
                if ($value !== null) {
                    $headers[$name] = $value;
                }

                return $response;
            });

        // response() is mapped via __call
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['response'])
            ->getMock();

        $app->method('response')->willReturn($response);

        (new DeprecationMiddleware($app))->before([]);

        $this->assertSame('true', $headers['Deprecation'] ?? null);
        $this->assertSame('Wed, 30 Jun 2027 23:59:59 GMT', $headers['Sunset'] ?? null);
        $this->assertSame('</api/v2>; rel="successor-version"', $headers['Link'] ?? null);
    }
}
