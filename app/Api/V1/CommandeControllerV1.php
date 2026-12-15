<?php

declare(strict_types=1);

namespace App\Api\V1;

use App\Api\Reponse;
use App\Model\CommandeModel;
use flight\Engine;

final class CommandeControllerV1
{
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
        $this->reponse->ok($this->model->lister());
    }

    /**
     * @param string|int $id
     */
    public function lire($id): void
    {
        $commandeId = (int) $id;
        if ($commandeId <= 0) {
            $this->reponse->erreur('Commande introuvable', 404);
            return;
        }

        $commande = $this->model->trouver($commandeId);
        if ($commande === null) {
            $this->reponse->erreur('Commande introuvable', 404);
            return;
        }

        $this->reponse->ok($commande);
    }

    public function creer(): void
    {
        $data = $this->lireCorps();
        if ($data === null) {
            return;
        }

        $erreur = $this->champsObligatoiresManquants($data);
        if ($erreur !== null) {
            $this->reponse->erreur($erreur, 400);
            return;
        }

        $id = $this->model->creer($this->normaliser($data));
        $this->app->response()->header('Location', '/api/v1/commandes/' . $id);
        $this->reponse->ok($this->model->trouver($id), 201);
    }

    /**
     * @param string|int $id
     */
    public function modifier($id): void
    {
        $commandeId = (int) $id;
        if ($commandeId <= 0 || $this->model->trouver($commandeId) === null) {
            $this->reponse->erreur('Commande introuvable', 404);
            return;
        }

        $data = $this->lireCorps();
        if ($data === null) {
            return;
        }

        $erreur = $this->champsObligatoiresManquants($data);
        if ($erreur !== null) {
            $this->reponse->erreur($erreur, 400);
            return;
        }

        $this->model->modifier($commandeId, $this->normaliser($data));
        $this->reponse->ok($this->model->trouver($commandeId));
    }

    /**
     * @param string|int $id
     */
    public function supprimer($id): void
    {
        $commandeId = (int) $id;
        if ($commandeId <= 0 || $this->model->trouver($commandeId) === null) {
            $this->reponse->erreur('Commande introuvable', 404);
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
            $this->reponse->erreur('Corps JSON invalide', 400);
            return null;
        }

        return $data;
    }

    /**
     * Minimal presence check; the shared model validation arrives in partie 5.
     *
     * @param array<string, mixed> $data
     */
    private function champsObligatoiresManquants(array $data): ?string
    {
        $manquants = [];
        foreach (['client_id', 'date_commande', 'statut_id'] as $champ) {
            if (!isset($data[$champ]) || $data[$champ] === '') {
                $manquants[] = $champ;
            }
        }

        return $manquants === [] ? null : 'Champs obligatoires manquants : ' . implode(', ', $manquants);
    }

    /**
     * Casts the request payload to the shape expected by CommandeModel.
     * Field-by-field validation arrives in partie 5.
     *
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
