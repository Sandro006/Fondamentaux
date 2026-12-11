<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Validates the new password submitted on the reset form.
 *
 * The registration rules are reused on purpose so both flows enforce the
 * same minimum, maximum and confirmation checks.
 */
final class ReinitialisationValidator
{
    /** @var InscriptionValidator */
    private $inscription;

    public function __construct(InscriptionValidator $inscription)
    {
        $this->inscription = $inscription;
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string> field => message; empty when valid
     */
    public function validerNouveauMotDePasse(array $donnees): array
    {
        $motDePasse = $this->texte($donnees, 'mot_de_passe');
        $confirmation = $this->texte($donnees, 'confirmation');

        $erreurs = [];

        $erreurMotDePasse = $this->inscription->validerMotDePasse($motDePasse);
        if ($erreurMotDePasse !== null) {
            $erreurs['mot_de_passe'] = $erreurMotDePasse;
        }

        $erreurConfirmation = $this->inscription->validerConfirmation($motDePasse, $confirmation);
        if ($erreurConfirmation !== null) {
            $erreurs['confirmation'] = $erreurConfirmation;
        }

        return $erreurs;
    }

    /**
     * @param array<string, mixed> $donnees
     */
    private function texte(array $donnees, string $champ): string
    {
        $valeur = $donnees[$champ] ?? '';

        return is_string($valeur) ? $valeur : '';
    }
}
