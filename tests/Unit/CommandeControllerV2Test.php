<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Api\Reponse;
use App\Api\V2\CommandeControllerV2;
use App\Api\V2\CommandePresenterV2;
use App\Model\CommandeModel;
use App\Utils\Messages;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

final class CommandeControllerV2Test extends TestCase
{
    /**
     * @param mixed $jsonAttendu null when json() must not be called
     */
    private function creerApp(Request $request, Response $response, $jsonAttendu = null, int $code = 200): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json', 'request', 'response'])
            ->getMock();

        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response);

        if ($jsonAttendu === null) {
            $app->expects($this->never())->method('json');
        } else {
            $app->expects($this->once())->method('json')->with($jsonAttendu, $code);
        }

        return $app;
    }

    private function creerRequete(string $methode, string $url, string $corps = ''): Request
    {
        // Request::init() fusionne la query de l'URL dans $_GET : on isole chaque test.
        $_GET = [];

        return new Request([
            'url' => $url,
            'base' => '',
            'method' => $methode,
            'type' => $corps !== '' ? 'application/json' : 'text/plain',
            'body' => $corps,
            'query' => new Collection(),
            'data' => new Collection(),
        ]);
    }

    /**
     * @return CommandeModel&\PHPUnit\Framework\MockObject\MockObject
     */
    private function creerModel(): CommandeModel
    {
        return $this->getMockBuilder(CommandeModel::class)
            ->disableOriginalConstructor()
            ->getMock();
    }

    /**
     * @return array<string, mixed>
     */
    private function ligne(): array
    {
        return [
            'id' => 1,
            'client_id' => 1,
            'utilisateur_id' => null,
            'statut_id' => 2,
            'date_commande' => '2026-12-15 10:00:00',
            'note' => null,
            'supprime_le' => null,
            'statut' => 'payee',
            'total' => 15000.0,
        ];
    }

    public function testListerEnvoieDataEtMetaAvecPaginationEtFiltre(): void
    {
        $ligne = $this->ligne();

        $app = $this->creerApp(
            $this->creerRequete('GET', '/api/v2/commandes?page=2&limite=5&statut=payee'),
            new Response(),
            [
                'data' => [CommandePresenterV2::presenter($ligne)],
                'meta' => ['page' => 2, 'limite' => 5, 'total' => 12],
            ]
        );

        $model = $this->creerModel();
        $model->expects($this->once())
            ->method('compter')
            ->with('payee')
            ->willReturn(12);
        $model->expects($this->once())
            ->method('lister')
            ->with('payee', 5, 5)
            ->willReturn([$ligne]);

        (new CommandeControllerV2($app, new Reponse($app), $model))->lister();
    }

    public function testListerAppliqueLesValeursParDefautEtLesBornes(): void
    {
        $app = $this->creerApp(
            $this->creerRequete('GET', '/api/v2/commandes?page=0&limite=999'),
            new Response(),
            [
                'data' => [],
                'meta' => ['page' => 1, 'limite' => 100, 'total' => 0],
            ]
        );

        $model = $this->creerModel();
        $model->method('compter')->with(null)->willReturn(0);
        $model->expects($this->once())
            ->method('lister')
            ->with(null, 100, 0)
            ->willReturn([]);

        (new CommandeControllerV2($app, new Reponse($app), $model))->lister();
    }

    public function testLireEnvoieLaCommandeFormatee(): void
    {
        $app = $this->creerApp(
            $this->creerRequete('GET', '/api/v2/commandes/1'),
            new Response(),
            CommandePresenterV2::presenter($this->ligne())
        );

        $model = $this->creerModel();
        $model->expects($this->once())
            ->method('trouver')
            ->with(1)
            ->willReturn($this->ligne());

        (new CommandeControllerV2($app, new Reponse($app), $model))->lire('1');
    }

    public function testLireEnvoie404Structure(): void
    {
        $app = $this->creerApp(
            $this->creerRequete('GET', '/api/v2/commandes/999'),
            new Response(),
            [
                'erreur' => [
                    'code' => 'INTROUVABLE',
                    'message' => 'Commande introuvable',
                    'champs' => (object) [],
                ],
            ],
            404
        );

        $model = $this->creerModel();
        $model->expects($this->once())
            ->method('trouver')
            ->with(999)
            ->willReturn(null);

        (new CommandeControllerV2($app, new Reponse($app), $model))->lire('999');
    }

    public function testCreerEnvoie400StructureAvecLeDetailDesChamps(): void
    {
        $app = $this->creerApp(
            $this->creerRequete('POST', '/api/v2/commandes', '{}'),
            new Response(),
            [
                'erreur' => [
                    'code' => 'VALIDATION',
                    'message' => 'Données invalides',
                    'champs' => (object) [
                        'client_id' => Messages::COMMANDE_CLIENT_REQUIS,
                        'date_commande' => 'date au format AAAA-MM-JJ attendue',
                        'statut_id' => Messages::COMMANDE_STATUT_INVALIDE,
                    ],
                ],
            ],
            400
        );

        $model = $this->creerModel();
        $model->expects($this->never())->method('creer');

        (new CommandeControllerV2($app, new Reponse($app), $model))->creer();
    }
}
