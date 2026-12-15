<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Builds product references from a category name: "Écriture" -> "ECR-004".
 *
 * The prefix is the first 3 alphanumeric characters of the accent-stripped,
 * uppercased category name. Existing references sharing that prefix determine
 * the next sequence number.
 */
final class ReferenceProduit
{
    public const LONGUEUR_PREFIXE = 3;
    public const PREFIXE_PAR_DEFAUT = 'CAT';

    /** @var array<string, string> */
    private const CARACTERES = [
        'à' => 'A', 'á' => 'A', 'â' => 'A', 'ä' => 'A', 'ã' => 'A', 'å' => 'A',
        'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ä' => 'A', 'Ã' => 'A', 'Å' => 'A',
        'ç' => 'C', 'Ç' => 'C',
        'è' => 'E', 'é' => 'E', 'ê' => 'E', 'ë' => 'E',
        'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'ì' => 'I', 'í' => 'I', 'î' => 'I', 'ï' => 'I',
        'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I',
        'ñ' => 'N', 'Ñ' => 'N',
        'ò' => 'O', 'ó' => 'O', 'ô' => 'O', 'ö' => 'O', 'õ' => 'O',
        'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Ö' => 'O', 'Õ' => 'O',
        'ù' => 'U', 'ú' => 'U', 'û' => 'U', 'ü' => 'U',
        'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U',
        'ý' => 'Y', 'ÿ' => 'Y', 'Ý' => 'Y', 'Ÿ' => 'Y',
        'œ' => 'OE', 'Œ' => 'OE', 'æ' => 'AE', 'Æ' => 'AE',
    ];

    public static function prefixe(string $nomCategorie): string
    {
        $translittere = strtr(trim($nomCategorie), self::CARACTERES);
        $nettoye = (string) preg_replace('/[^A-Z0-9]/', '', strtoupper($translittere));

        if ($nettoye === '') {
            return self::PREFIXE_PAR_DEFAUT;
        }

        return substr($nettoye, 0, self::LONGUEUR_PREFIXE);
    }

    public static function formater(string $prefixe, int $numero): string
    {
        return self::normaliserPrefixe($prefixe)
            . '-'
            . str_pad((string) max(1, $numero), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Extracts the sequence number of "PREFIX-123"; null when the reference
     * does not follow that exact shape.
     */
    public static function numeroReference(string $reference, string $prefixe): ?int
    {
        // References are stored zero-padded ("ECR-042"): accept leading
        // zeros but reject a zero sequence ("ECR-000").
        $motif = '/^' . preg_quote(self::normaliserPrefixe($prefixe), '/') . '-0*([1-9][0-9]*)$/';

        if (preg_match($motif, strtoupper(trim($reference)), $correspondances) !== 1) {
            return null;
        }

        return (int) $correspondances[1];
    }

    /**
     * @param list<string> $referencesExistantes
     */
    public static function prochaineReference(string $prefixe, array $referencesExistantes): string
    {
        $maximum = 0;
        foreach ($referencesExistantes as $reference) {
            $numero = self::numeroReference($reference, $prefixe);
            if ($numero !== null && $numero > $maximum) {
                $maximum = $numero;
            }
        }

        return self::formater($prefixe, $maximum + 1);
    }

    private static function normaliserPrefixe(string $prefixe): string
    {
        $nettoye = (string) preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($prefixe)));

        if ($nettoye === '') {
            return self::PREFIXE_PAR_DEFAUT;
        }

        return substr($nettoye, 0, self::LONGUEUR_PREFIXE);
    }
}
