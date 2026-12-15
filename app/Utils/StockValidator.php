<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Server-side validation for stock adjustments.
 */
final class StockValidator
{
    /** @var list<string> */
    public const OPERATIONS = ['entree', 'sortie', 'definir'];

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    public function validerAjustement(array $donnees): array
    {
        $erreurs = [];

        $operation = $this->texte($donnees, 'operation');
        if (!in_array($operation, self::OPERATIONS, true)) {
            $erreurs['operation'] = Messages::STOCK_OPERATION_INVALIDE;
        }

        $quantiteBrute = trim($this->texte($donnees, 'quantite'));
        if ($quantiteBrute === '') {
            $erreurs['quantite'] = Messages::STOCK_QUANTITE_REQUISE;
        } else {
            $quantite = ProduitValidator::normaliserEntierPositifOuNul($quantiteBrute);
            if ($quantite === null) {
                $erreurs['quantite'] = Messages::PRODUIT_STOCK_INVALIDE;
            } elseif (($operation === 'entree' || $operation === 'sortie') && $quantite <= 0) {
                $erreurs['quantite'] = Messages::STOCK_QUANTITE_INVALIDE;
            }
        }

        if (array_key_exists('seuil_alerte', $donnees) && trim($this->texte($donnees, 'seuil_alerte')) !== '') {
            $seuil = ProduitValidator::normaliserEntierPositifOuNul($this->texte($donnees, 'seuil_alerte'));
            if ($seuil === null) {
                $erreurs['seuil_alerte'] = Messages::PRODUIT_SEUIL_INVALIDE;
            }
        }

        return $erreurs;
    }

    /**
     * @param array<string, mixed> $donnees
     */
    private function texte(array $donnees, string $champ): string
    {
        $valeur = $donnees[$champ] ?? '';

        return is_string($valeur) || is_int($valeur) || is_float($valeur)
            ? (string) $valeur
            : '';
    }
}
