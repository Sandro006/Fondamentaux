<?php

declare(strict_types=1);

namespace App\Api\V1;

use App\Api\Reponse;
use App\Model\CommandeModel;

class CommandeControllerV1
{
    /** @var Reponse */
    private $reponse;

    /** @var CommandeModel */
    private $model;

    public function __construct(Reponse $reponse, CommandeModel $model)
    {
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
}
