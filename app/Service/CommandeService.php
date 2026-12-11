<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\CommandeRepository;
use App\Utils\CommandeValidator;
use App\Utils\Messages;

/**
 * Business logic for client orders (creation, status transitions, soft delete/restore).
 */
final class CommandeService
{
    /** @var CommandeRepository */
    private $depot;

    /** @var CommandeValidator */
    private $validateur;

    public function __construct(CommandeRepository $depot, CommandeValidator $validateur)
    {
        $this->depot = $depot;
        $this->validateur = $validateur;
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array{ok: bool, erreurs: array<string, string>, commandeId: int|null}
     */
    public function creerCommande(array $donnees, ?int $utilisateurId = null): array
    {
        $clientBrut = $donnees['client_id'] ?? null;
        $noteBrute = isset($donnees['note']) && is_string($donnees['note']) ? trim($donnees['note']) : '';
        $note = $noteBrute !== '' ? $noteBrute : null;

        $lignesBrutes = isset($donnees['lignes']) && is_array($donnees['lignes']) ? $donnees['lignes'] : [];
        $lignesNettoyees = [];
        foreach ($lignesBrutes as $ligne) {
            if (!is_array($ligne)) {
                continue;
            }
            $pid = isset($ligne['produit_id']) && is_scalar($ligne['produit_id']) ? trim((string) $ligne['produit_id']) : '';
            $qte = isset($ligne['quantite']) && is_scalar($ligne['quantite']) ? trim((string) $ligne['quantite']) : '';
            if ($pid === '' && $qte === '') {
                continue;
            }
            $lignesNettoyees[] = [
                'produit_id' => $ligne['produit_id'] ?? '',
                'quantite' => $ligne['quantite'] ?? '',
            ];
        }

        $erreurs = $this->validateur->validerCommande([
            'client_id' => $clientBrut,
            'note' => $noteBrute,
            'lignes' => $lignesNettoyees,
        ]);

        if ($erreurs !== []) {
            return ['ok' => false, 'erreurs' => $erreurs, 'commandeId' => null];
        }

        $clientId = CommandeValidator::normaliserEntierStrictPositif($clientBrut);
        if ($clientId === null) {
            return ['ok' => false, 'erreurs' => ['client_id' => Messages::COMMANDE_CLIENT_INVALIDE], 'commandeId' => null];
        }

        // Merge duplicate product lines before checking stock and inserting into DB.
        $lignesFusionnees = [];
        foreach ($lignesNettoyees as $ligne) {
            $produitId = CommandeValidator::normaliserEntierStrictPositif($ligne['produit_id']);
            $quantite = CommandeValidator::normaliserEntierStrictPositif($ligne['quantite']);
            if ($produitId === null || $quantite === null) {
                return ['ok' => false, 'erreurs' => ['lignes' => Messages::COMMANDE_LIGNES_REQUISES], 'commandeId' => null];
            }
            if (!isset($lignesFusionnees[$produitId])) {
                $lignesFusionnees[$produitId] = 0;
            }
            $lignesFusionnees[$produitId] += $quantite;
            if ($lignesFusionnees[$produitId] > CommandeValidator::QUANTITE_MAX) {
                return ['ok' => false, 'erreurs' => ['lignes' => Messages::COMMANDE_QUANTITE_TROP_ELEVEE], 'commandeId' => null];
            }
        }

        $resultat = $this->depot->creerCommandeEnTransaction(
            $clientId,
            $utilisateurId,
            $note,
            $lignesFusionnees
        );

        if (!$resultat['ok']) {
            $message = Messages::COMMANDE_STOCK_INSUFFISANT;
            $champ = $resultat['champ'] ?? 'general';
            if ($resultat['erreur'] === 'client_invalide') {
                $message = Messages::COMMANDE_CLIENT_INVALIDE;
            } elseif ($resultat['erreur'] === 'produit_invalide') {
                $message = Messages::COMMANDE_PRODUIT_INVALIDE;
            }

            return ['ok' => false, 'erreurs' => [$champ => $message], 'commandeId' => null];
        }

        return ['ok' => true, 'erreurs' => [], 'commandeId' => $resultat['commandeId']];
    }

    /**
     * @return array{ok: bool, erreurs: array<string, string>, commandeId: int|null}
     */
    public function changerStatut(int $commandeId, string $nouveauStatut, ?int $utilisateurId = null): array
    {
        $statutNettoye = trim($nouveauStatut);

        $resultat = $this->depot->changerStatutEnTransaction(
            $commandeId,
            $statutNettoye,
            function (string $cible, string $actuel): ?string {
                return $this->validateur->validerStatut($cible, $actuel);
            }
        );

        if (!$resultat['ok']) {
            $erreur = $resultat['erreur'];
            if ($erreur === 'introuvable') {
                return ['ok' => false, 'erreurs' => ['general' => Messages::COMMANDE_INTROUVABLE], 'commandeId' => null];
            }
            if ($erreur === 'statut_invalide') {
                return ['ok' => false, 'erreurs' => ['statut' => Messages::COMMANDE_STATUT_INVALIDE], 'commandeId' => null];
            }

            return ['ok' => false, 'erreurs' => ['statut' => (string) $erreur], 'commandeId' => null];
        }

        return ['ok' => true, 'erreurs' => [], 'commandeId' => $commandeId];
    }

    /**
     * @return array{ok: bool, erreurs: array<string, string>, commandeId: int|null}
     */
    public function supprimerCommande(int $commandeId, ?int $utilisateurId = null): array
    {
        $commande = $this->depot->trouverCommande($commandeId);
        if ($commande === null) {
            return ['ok' => false, 'erreurs' => ['general' => Messages::COMMANDE_INTROUVABLE], 'commandeId' => null];
        }

        if ($commande['supprime_le'] !== null) {
            return ['ok' => false, 'erreurs' => ['general' => Messages::COMMANDE_DEJA_SUPPRIMEE], 'commandeId' => null];
        }

        if (!in_array($commande['statut'], ['annulee', 'livree'], true)) {
            return ['ok' => false, 'erreurs' => ['general' => Messages::COMMANDE_SUPPRESSION_REFUSEE], 'commandeId' => null];
        }

        if (!$this->depot->supprimerCommande($commandeId)) {
            return ['ok' => false, 'erreurs' => ['general' => Messages::COMMANDE_INTROUVABLE], 'commandeId' => null];
        }

        return ['ok' => true, 'erreurs' => [], 'commandeId' => $commandeId];
    }

    /**
     * @return array{ok: bool, erreurs: array<string, string>, commandeId: int|null}
     */
    public function restaurerCommande(int $commandeId, ?int $utilisateurId = null): array
    {
        $commande = $this->depot->trouverCommande($commandeId);
        if ($commande === null) {
            return ['ok' => false, 'erreurs' => ['general' => Messages::COMMANDE_INTROUVABLE], 'commandeId' => null];
        }

        if ($commande['supprime_le'] === null) {
            return ['ok' => false, 'erreurs' => ['general' => Messages::COMMANDE_NON_SUPPRIMEE], 'commandeId' => null];
        }

        if (!$this->depot->restaurerCommande($commandeId)) {
            return ['ok' => false, 'erreurs' => ['general' => Messages::COMMANDE_INTROUVABLE], 'commandeId' => null];
        }

        return ['ok' => true, 'erreurs' => [], 'commandeId' => $commandeId];
    }
}
