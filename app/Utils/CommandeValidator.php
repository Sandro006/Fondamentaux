<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Server-side validation rules for client orders (commandes) and order lines.
 */
final class CommandeValidator
{
    public const NOTE_MAX = 255;
    public const QUANTITE_MAX = 100000;

    /** @var array<string, list<string>> */
    public const TRANSITIONS_AUTORISEES = [
        'en_attente' => ['payee', 'annulee'],
        'payee' => ['livree', 'annulee'],
        'livree' => [],
        'annulee' => [],
    ];

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    public function validerCommande(array $donnees): array
    {
        $erreurs = [];

        $errClient = $this->validerClientId($donnees['client_id'] ?? null);
        if ($errClient !== null) {
            $erreurs['client_id'] = $errClient;
        }

        $errNote = $this->validerNote($donnees['note'] ?? null);
        if ($errNote !== null) {
            $erreurs['note'] = $errNote;
        }

        $lignes = isset($donnees['lignes']) && is_array($donnees['lignes']) ? $donnees['lignes'] : [];
        $erreursLignes = $this->validerLignes($lignes);
        foreach ($erreursLignes as $cle => $message) {
            $erreurs[$cle] = $message;
        }

        return $erreurs;
    }

    /**
     * @param mixed $clientId
     */
    public function validerClientId($clientId): ?string
    {
        $id = self::normaliserEntierStrictPositif($clientId);
        if ($id === null) {
            $brut = is_scalar($clientId) ? trim((string) $clientId) : '';
            return $brut === '' ? Messages::COMMANDE_CLIENT_REQUIS : Messages::COMMANDE_CLIENT_INVALIDE;
        }

        return null;
    }

    /**
     * @param array<int|string, mixed> $lignes
     * @return array<string, string>
     */
    public function validerLignes(array $lignes): array
    {
        if ($lignes === []) {
            return ['lignes' => Messages::COMMANDE_LIGNES_REQUISES];
        }

        $erreurs = [];
        foreach ($lignes as $index => $ligne) {
            if (!is_array($ligne)) {
                $erreurs['lignes'] = Messages::COMMANDE_LIGNES_REQUISES;
                continue;
            }

            $produitId = self::normaliserEntierStrictPositif($ligne['produit_id'] ?? null);
            if ($produitId === null) {
                $erreurs['lignes.' . $index . '.produit_id'] = Messages::COMMANDE_PRODUIT_REQUIS;
            }

            $errQuantite = $this->validerQuantite($ligne['quantite'] ?? null);
            if ($errQuantite !== null) {
                $erreurs['lignes.' . $index . '.quantite'] = $errQuantite;
            }
        }

        return $erreurs;
    }

    /**
     * @param mixed $quantite
     */
    public function validerQuantite($quantite): ?string
    {
        $brut = is_scalar($quantite) ? trim((string) $quantite) : '';
        if ($brut === '') {
            return Messages::COMMANDE_QUANTITE_REQUISE;
        }

        $valeur = self::normaliserEntierStrictPositif($quantite);
        if ($valeur === null) {
            return Messages::COMMANDE_QUANTITE_INVALIDE;
        }

        if ($valeur > self::QUANTITE_MAX) {
            return Messages::COMMANDE_QUANTITE_TROP_ELEVEE;
        }

        return null;
    }

    /**
     * @param mixed $note
     */
    public function validerNote($note): ?string
    {
        if ($note === null) {
            return null;
        }

        if (!is_string($note)) {
            return Messages::COMMANDE_NOTE_TROP_LONGUE;
        }

        if (mb_strlen(trim($note), 'UTF-8') > self::NOTE_MAX) {
            return Messages::COMMANDE_NOTE_TROP_LONGUE;
        }

        return null;
    }

    public function validerStatut(string $libelle, string $statutActuel): ?string
    {
        if (!array_key_exists($libelle, self::TRANSITIONS_AUTORISEES)) {
            return Messages::COMMANDE_STATUT_INVALIDE;
        }

        $suivants = self::TRANSITIONS_AUTORISEES[$statutActuel] ?? [];
        if (!in_array($libelle, $suivants, true)) {
            return Messages::COMMANDE_TRANSITION_INVALIDE;
        }

        return null;
    }

    /**
     * Parses a strict positive integer (> 0), rejecting decimals, signs, text, NaN, and 0.
     *
     * @param mixed $valeur
     */
    public static function normaliserEntierStrictPositif($valeur): ?int
    {
        if (is_int($valeur)) {
            return $valeur > 0 ? $valeur : null;
        }

        if (!is_string($valeur)) {
            return null;
        }

        $nettoye = trim(str_replace(["\u{00A0}", ' '], '', $valeur));
        if ($nettoye === '' || !ctype_digit($nettoye)) {
            return null;
        }

        $entier = (int) $nettoye;
        if ((string) $entier !== ltrim($nettoye, '0') && $entier === 0) {
            return null;
        }

        return $entier > 0 ? $entier : null;
    }
}
