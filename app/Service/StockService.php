<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\StockRepository;
use App\Utils\Messages;
use App\Utils\ProduitValidator;
use App\Utils\StockValidator;

/**
 * Business logic for stock adjustments and alert thresholds.
 */
final class StockService
{
    /** @var StockRepository */
    private $depot;

    /** @var StockValidator */
    private $validateur;

    public function __construct(StockRepository $depot, StockValidator $validateur)
    {
        $this->depot = $depot;
        $this->validateur = $validateur;
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array{ok: bool, erreurs: array<string, string>, avertissement: string|null, stock: int|null}
     */
    public function ajusterStock(int $produitId, array $donnees): array
    {
        $operation = isset($donnees['operation']) && is_string($donnees['operation'])
            ? trim($donnees['operation'])
            : '';
        $quantiteBrute = isset($donnees['quantite']) && (is_string($donnees['quantite']) || is_int($donnees['quantite']))
            ? trim((string) $donnees['quantite'])
            : '';
        $seuilBrut = isset($donnees['seuil_alerte']) && (is_string($donnees['seuil_alerte']) || is_int($donnees['seuil_alerte']))
            ? trim((string) $donnees['seuil_alerte'])
            : '';

        $erreurs = $this->validateur->validerAjustement([
            'operation' => $operation,
            'quantite' => $quantiteBrute,
            'seuil_alerte' => $seuilBrut,
        ]);

        if ($erreurs !== []) {
            return ['ok' => false, 'erreurs' => $erreurs, 'avertissement' => null, 'stock' => null];
        }

        $quantite = ProduitValidator::normaliserEntierPositifOuNul($quantiteBrute);
        $nouveauSeuil = $seuilBrut !== ''
            ? ProduitValidator::normaliserEntierPositifOuNul($seuilBrut)
            : null;

        if ($quantite === null) {
            return [
                'ok' => false,
                'erreurs' => ['quantite' => Messages::PRODUIT_STOCK_INVALIDE],
                'avertissement' => null,
                'stock' => null,
            ];
        }

        $resultat = $this->depot->ajusterStockEnTransaction($produitId, $operation, $quantite, $nouveauSeuil);

        if (!$resultat['trouve']) {
            return [
                'ok' => false,
                'erreurs' => ['general' => Messages::PRODUIT_INTROUVABLE],
                'avertissement' => null,
                'stock' => null,
            ];
        }

        if ($resultat['insuffisant']) {
            return [
                'ok' => false,
                'erreurs' => ['general' => Messages::STOCK_INSUFFISANT],
                'avertissement' => null,
                'stock' => $resultat['stock'],
            ];
        }

        $avertissement = $resultat['seuil_alerte'] > $resultat['stock']
            ? Messages::PRODUIT_AVERTISSEMENT_SEUIL
            : null;

        return [
            'ok' => true,
            'erreurs' => [],
            'avertissement' => $avertissement,
            'stock' => $resultat['stock'],
        ];
    }
}
