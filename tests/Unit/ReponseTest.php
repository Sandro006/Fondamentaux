<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Api\Reponse;
use flight\Engine;
use PHPUnit\Framework\TestCase;

final class ReponseTest extends TestCase
{
    public function testOkEnvoieLesDonneesAvecLeStatut(): void
    {
        // json() is a mapped Engine method (via __call), not a real method
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json'])
            ->getMock();

        $app->expects($this->once())
            ->method('json')
            ->with(['id' => 1], 201);

        (new Reponse($app))->ok(['id' => 1], 201);
    }

    public function testErreurEnvoieLeMessageEtLeStatut(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json'])
            ->getMock();

        $app->expects($this->once())
            ->method('json')
            ->with(['erreur' => 'Commande introuvable'], 404);

        (new Reponse($app))->erreur('Commande introuvable', 404);
    }

    public function testRouteIntrouvableEnvoie404Json(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json'])
            ->getMock();

        $app->expects($this->once())
            ->method('json')
            ->with(['erreur' => 'Route introuvable'], 404);

        (new Reponse($app))->routeIntrouvable();
    }

    public function testUrlEstApi(): void
    {
        $this->assertTrue(Reponse::urlEstApi('/api'));
        $this->assertTrue(Reponse::urlEstApi('/api/'));
        $this->assertTrue(Reponse::urlEstApi('/api/v1/commandes'));
        $this->assertTrue(Reponse::urlEstApi('/api/v9/commandes'));
        $this->assertFalse(Reponse::urlEstApi('/commandes'));
        $this->assertFalse(Reponse::urlEstApi('/apiculture'));
        $this->assertFalse(Reponse::urlEstApi('/'));
    }
}
