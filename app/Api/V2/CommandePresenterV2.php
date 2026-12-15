<?php

declare(strict_types=1);

namespace App\Api\V2;

/**
 * Format de sortie de la v2 : montant typé et champ date explicite.
 */
final class CommandePresenterV2
{
    /**
     * @param array<string, mixed> $commande
     * @return array<string, mixed>
     */
    public static function presenter(array $commande): array
    {
        return [
            'id' => (int) $commande['id'],
            'client_id' => (int) $commande['client_id'],
            'statut' => (string) $commande['statut'],
            'date_commande' => (string) $commande['date_commande'],
            'note' => $commande['note'] ?? null,
            'montant' => [
                'valeur' => (int) round((float) ($commande['total'] ?? 0)),
                'devise' => 'MGA',
            ],
        ];
    }
}
