<?php

declare(strict_types=1);

namespace App\Api\V1;

/**
 * La v1 garde les champs bruts du modèle, sans les ajouts destinés à la v2.
 */
final class CommandePresenterV1
{
    /**
     * @param array<string, mixed> $commande
     * @return array<string, mixed>
     */
    public static function presenter(array $commande): array
    {
        // `total` est calculé pour la v2 : la v1 ne doit pas changer d'un octet.
        unset($commande['total']);

        return $commande;
    }
}
