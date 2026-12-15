<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Api\Reponse;
use App\Api\V1\CommandeControllerV1;
use App\Model\CommandeModel;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

final class CommandeControllerV1Test extends TestCase
{
    /**
     * @param mixed $jsonAttendu null when json() must not be called
     */
    private function creerApp(Request $request, Response $response, $jsonAttendu = null, int $code = 200): Engine
    {
        // json(), request() and response() are mapped Engine methods (via __call)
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

    public function testListerEnvoieLesCommandesEnJson(): void
    {
        $commandes = [
            ['id' => 1, 'statut' => 'en_attente'],
            ['id' => 2, 'statut' => 'payee'],
        ];

        $app = $this->creerApp($this->creerRequete('GET', '/api/v1/commandes'), new Response(), $commandes);

        $model = $this->creerModel();
        $model->expects($this->once())
            ->method('lister')
            ->willReturn($commandes);

        (new CommandeControllerV1($app, new Reponse($app), $model))->lister();
    }

    public function testLireEnvoieLaCommandeEnJson(): void
    {
        $commande = ['id' => 1, 'statut' => 'en_attente'];

        $app = $this->creerApp($this->creerRequete('GET', '/api/v1/commandes/1'), new Response(), $commande);

        $model = $this->creerModel();
        $model->expects($this->once())
            ->method('trouver')
            ->with(1)
            ->willReturn($commande);

        (new CommandeControllerV1($app, new Reponse($app), $model))->lire('1');
    }

    public function testLireEnvoie404QuandLaCommandeEstAbsente(): void
    {
        $app = $this->creerApp(
            $this->creerRequete('GET', '/api/v1/commandes/999'),
            new Response(),
            ['erreur' => 'Commande introuvable'],
            404
        );

        $model = $this->creerModel();
        $model->expects($this->once())
            ->method('trouver')
            ->with(999)
            ->willReturn(null);

        (new CommandeControllerV1($app, new Reponse($app), $model))->lire('999');
    }

    public function testCreerEnvoie201AvecLocation(): void
    {
        $response = new Response();
        $app = $this->creerApp(
            $this->creerRequete(
                'POST',
                '/api/v1/commandes',
                '{"client_id":1,"date_commande":"2026-12-15","statut_id":1}'
            ),
            $response,
            ['id' => 7],
            201
        );

        $model = $this->creerModel();
        $model->expects($this->once())
            ->method('creer')
            ->with(['client_id' => 1, 'date_commande' => '2026-12-15', 'statut_id' => 1])
            ->willReturn(7);
        $model->method('trouver')->with(7)->willReturn(['id' => 7]);

        (new CommandeControllerV1($app, new Reponse($app), $model))->creer();

        $this->assertSame('/api/v1/commandes/7', $response->headers()['Location'] ?? null);
    }

    public function testCreerRefuseUnCorpsJsonInvalide(): void
    {
        $app = $this->creerApp(
            $this->creerRequete('POST', '/api/v1/commandes', 'pas du json'),
            new Response(),
            ['erreur' => 'Corps JSON invalide'],
            400
        );

        $model = $this->creerModel();
        $model->expects($this->never())->method('creer');

        (new CommandeControllerV1($app, new Reponse($app), $model))->creer();
    }

    public function testCreerRefuseLesChampsInvalides(): void
    {
        $app = $this->creerApp(
            $this->creerRequete('POST', '/api/v1/commandes', '{"client_id":0,"date_commande":"15/12/2026","statut_id":0}'),
            new Response(),
            ['erreur' => 'client_id : Le client sélectionné est invalide ou supprimé. ; date_commande : date au format AAAA-MM-JJ attendue ; statut_id : Le statut demandé est invalide.'],
            400
        );

        $model = $this->creerModel();
        $model->expects($this->never())->method('creer');

        (new CommandeControllerV1($app, new Reponse($app), $model))->creer();
    }

    public function testModifierEnvoieLaCommandeMiseAJour(): void
    {
        $miseAJour = ['id' => 1, 'note' => 'Payée'];

        $app = $this->creerApp(
            $this->creerRequete(
                'PUT',
                '/api/v1/commandes/1',
                '{"client_id":1,"date_commande":"2026-12-16","statut_id":2,"note":"Payée"}'
            ),
            new Response(),
            $miseAJour
        );

        $model = $this->creerModel();
        $model->method('trouver')->with(1)->willReturn($miseAJour);
        $model->expects($this->once())
            ->method('modifier')
            ->with(1, [
                'client_id' => 1,
                'date_commande' => '2026-12-16',
                'statut_id' => 2,
                'note' => 'Payée',
            ])
            ->willReturn(true);

        (new CommandeControllerV1($app, new Reponse($app), $model))->modifier('1');
    }

    public function testModifierEnvoie404SiLaCommandeNExistePas(): void
    {
        $app = $this->creerApp(
            $this->creerRequete('PUT', '/api/v1/commandes/999', '{"client_id":1}'),
            new Response(),
            ['erreur' => 'Commande introuvable'],
            404
        );

        $model = $this->creerModel();
        $model->method('trouver')->with(999)->willReturn(null);
        $model->expects($this->never())->method('modifier');

        (new CommandeControllerV1($app, new Reponse($app), $model))->modifier('999');
    }

    public function testSupprimerEnvoie204SansCorps(): void
    {
        $response = new Response();
        $app = $this->creerApp($this->creerRequete('DELETE', '/api/v1/commandes/1'), $response);

        $model = $this->creerModel();
        $model->method('trouver')->with(1)->willReturn(['id' => 1]);
        $model->expects($this->once())
            ->method('supprimer')
            ->with(1)
            ->willReturn(true);

        (new CommandeControllerV1($app, new Reponse($app), $model))->supprimer('1');

        $this->assertSame(204, $response->status());
    }

    public function testSupprimerEnvoie404SiLaCommandeNExistePas(): void
    {
        $app = $this->creerApp(
            $this->creerRequete('DELETE', '/api/v1/commandes/999'),
            new Response(),
            ['erreur' => 'Commande introuvable'],
            404
        );

        $model = $this->creerModel();
        $model->method('trouver')->with(999)->willReturn(null);
        $model->expects($this->never())->method('supprimer');

        (new CommandeControllerV1($app, new Reponse($app), $model))->supprimer('999');
    }
}
