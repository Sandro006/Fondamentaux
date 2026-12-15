<?php

declare(strict_types=1);

namespace App\Api\V2;

use App\Api\Reponse;
use App\Model\CommandeModel;
use flight\Engine;

final class CommandeControllerV2
{
    private const LIMITE_DEFAUT = 10;
    private const LIMITE_MAX = 100;

    /** @var Engine */
    private $app;

    /** @var Reponse */
    private $reponse;

    /** @var CommandeModel */
    private $model;

    public function __construct(Engine $app, Reponse $reponse, CommandeModel $model)
    {
        $this->app = $app;
        $this->reponse = $reponse;
        $this->model = $model;
    }

    public function lister(): void
    {
        $query = $this->app->request()->query->getData();

        $page = isset($query['page']) && is_scalar($query['page']) ? max(1, (int) $query['page']) : 1;
        $limite = isset($query['limite']) && is_scalar($query['limite'])
            ? (int) $query['limite']
            : self::LIMITE_DEFAUT;
        $limite = max(1, min(self::LIMITE_MAX, $limite));
        $statut = isset($query['statut']) && is_string($query['statut']) && $query['statut'] !== ''
            ? $query['statut']
            : null;
        $decalage = ($page - 1) * $limite;

        $total = $this->model->compter($statut);
        $commandes = $this->model->lister($statut, $limite, $decalage);

        $this->reponse->ok([
            'data' => array_map([CommandePresenterV2::class, 'presenter'], $commandes),
            'meta' => [
                'page' => $page,
                'limite' => $limite,
                'total' => $total,
            ],
        ]);
    }

    /**
     * @param string|int $id
     */
    public function lire($id): void
    {
        $commandeId = (int) $id;
        $commande = $commandeId > 0 ? $this->model->trouver($commandeId) : null;
        if ($commande === null) {
            $this->reponse->erreurDetaillee('INTROUVABLE', 'Commande introuvable', [], 404);
            return;
        }

        $this->reponse->ok(CommandePresenterV2::presenter($commande));
    }

    public function creer(): void
    {
        $data = $this->lireCorps();
        if ($data === null) {
            return;
        }

        $erreurs = $this->valider($data);
        if ($erreurs !== []) {
            $this->reponse->erreurDetaillee('VALIDATION', 'Données invalides', $erreurs);
            return;
        }

        $id = $this->model->creer($this->normaliser($data));
        $this->app->response()->header('Location', '/api/v2/commandes/' . $id);

        $commande = $this->model->trouver($id);
        $this->reponse->ok($commande === null ? null : CommandePresenterV2::presenter($commande), 201);
    }

    /**
     * @param string|int $id
     */
    public function modifier($id): void
    {
        $commandeId = (int) $id;
        if ($commandeId <= 0 || $this->model->trouver($commandeId) === null) {
            $this->reponse->erreurDetaillee('INTROUVABLE', 'Commande introuvable', [], 404);
            return;
        }

        $data = $this->lireCorps();
        if ($data === null) {
            return;
        }

        $erreurs = $this->valider($data);
        if ($erreurs !== []) {
            $this->reponse->erreurDetaillee('VALIDATION', 'Données invalides', $erreurs);
            return;
        }

        $this->model->modifier($commandeId, $this->normaliser($data));

        /** @var array<string, mixed> $commande */
        $commande = $this->model->trouver($commandeId);
        $this->reponse->ok(CommandePresenterV2::presenter($commande));
    }

    /**
     * @param string|int $id
     */
    public function supprimer($id): void
    {
        $commandeId = (int) $id;
        if ($commandeId <= 0 || $this->model->trouver($commandeId) === null) {
            $this->reponse->erreurDetaillee('INTROUVABLE', 'Commande introuvable', [], 404);
            return;
        }

        $this->model->supprimer($commandeId);
        $this->app->response()->status(204);
    }

    /**
     * @return array<string, mixed>|null null when a 400 was already sent.
     */
    private function lireCorps(): ?array
    {
        $brut = (string) $this->app->request()->getBody();
        $data = json_decode($brut, true);
        if (!is_array($data)) {
            $this->reponse->erreurDetaillee('JSON_INVALIDE', 'Corps JSON invalide', [], 400);
            return null;
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function valider(array $data): array
    {
        return CommandeModel::valider([
            'client_id' => $data['client_id'] ?? null,
            'date_commande' => $data['date_commande'] ?? null,
            'statut_id' => $data['statut_id'] ?? null,
            'note' => $data['note'] ?? null,
        ]);
    }

    /**
     * @param array<string, mixed> $data
     * @return array{client_id: int, date_commande: string, statut_id: int, utilisateur_id?: int|null, note?: string|null}
     */
    private function normaliser(array $data): array
    {
        $normalisee = [
            'client_id' => (int) $data['client_id'],
            'date_commande' => (string) $data['date_commande'],
            'statut_id' => (int) $data['statut_id'],
        ];

        if (isset($data['utilisateur_id']) && $data['utilisateur_id'] !== '') {
            $normalisee['utilisateur_id'] = (int) $data['utilisateur_id'];
        }

        if (isset($data['note']) && is_string($data['note'])) {
            $normalisee['note'] = $data['note'];
        }

        return $normalisee;
    }
}
