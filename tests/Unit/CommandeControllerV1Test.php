<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Api\Reponse;
use App\Api\V1\CommandeControllerV1;
use App\Model\CommandeModel;
use flight\Engine;
use PHPUnit\Framework\TestCase;

final class CommandeControllerV1Test extends TestCase
{
    public function testListerEnvoieLesCommandesEnJson(): void
    {
        $commandes = [
            ['id' => 1, 'statut' => 'en_attente'],
            ['id' => 2, 'statut' => 'payee'],
        ];

        // json() is a mapped Engine method (via __call), not a real method
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json'])
            ->getMock();
        $app->expects($this->once())
            ->method('json')
            ->with($commandes, 200);

        $model = $this->getMockBuilder(CommandeModel::class)
            ->disableOriginalConstructor()
            ->getMock();
        $model->expects($this->once())
            ->method('lister')
            ->willReturn($commandes);

        (new CommandeControllerV1(new Reponse($app), $model))->lister();
    }

    public function testLireEnvoieLaCommandeEnJson(): void
    {
        $commande = ['id' => 1, 'statut' => 'en_attente'];

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json'])
            ->getMock();
        $app->expects($this->once())
            ->method('json')
            ->with($commande, 200);

        $model = $this->getMockBuilder(CommandeModel::class)
            ->disableOriginalConstructor()
            ->getMock();
        $model->expects($this->once())
            ->method('trouver')
            ->with(1)
            ->willReturn($commande);

        (new CommandeControllerV1(new Reponse($app), $model))->lire('1');
    }

    public function testLireEnvoie404QuandLaCommandeEstAbsente(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json'])
            ->getMock();
        $app->expects($this->once())
            ->method('json')
            ->with(['erreur' => 'Commande introuvable'], 404);

        $model = $this->getMockBuilder(CommandeModel::class)
            ->disableOriginalConstructor()
            ->getMock();
        $model->expects($this->once())
            ->method('trouver')
            ->with(999)
            ->willReturn(null);

        (new CommandeControllerV1(new Reponse($app), $model))->lire('999');
    }
}
