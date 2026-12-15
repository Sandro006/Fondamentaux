<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Server-side validation for the profile page.
 *
 * Only the fields a user may edit are read: nom, email for the profile form
 * and the three password fields for the password form. Any other key sent by
 * the client (role, role_id, id, ...) is ignored.
 *
 * Name, e-mail and password rules are shared with registration through
 * InscriptionValidator so both forms stay consistent.
 */
final class ProfilValidator
{
    /** @var InscriptionValidator */
    private $inscription;

    public function __construct(InscriptionValidator $inscription)
    {
        $this->inscription = $inscription;
    }

    /**
     * Validate the editable identity fields.
     *
     * @param array<string, mixed> $donnees
     * @return array<string, string> field => message; empty when valid
     */
    public function validerProfil(array $donnees): array
    {
        $erreurs = [];

        $erreurNom = $this->inscription->validerNom($this->texte($donnees, 'nom'));
        if ($erreurNom !== null) {
            $erreurs['nom'] = $erreurNom;
        }

        $erreurEmail = $this->inscription->validerEmail($this->texte($donnees, 'email'));
        if ($erreurEmail !== null) {
            $erreurs['email'] = $erreurEmail;
        }

        return $erreurs;
    }

    /**
     * Validate a password change request.
     *
     * @param array<string, mixed> $donnees
     * @return array<string, string> field => message; empty when valid
     */
    public function validerChangementMotDePasse(array $donnees): array
    {
        $ancien = $this->texte($donnees, 'ancien_mot_de_passe');
        $nouveau = $this->texte($donnees, 'nouveau_mot_de_passe');
        $confirmation = $this->texte($donnees, 'confirmation');

        $erreurs = [];

        if ($ancien === '') {
            $erreurs['ancien_mot_de_passe'] = Messages::ANCIEN_MOT_DE_PASSE_REQUIS;
        }

        $erreurNouveau = $this->inscription->validerMotDePasse($nouveau);
        if ($erreurNouveau !== null) {
            $erreurs['nouveau_mot_de_passe'] = $erreurNouveau;
        } elseif ($ancien !== '' && $nouveau === $ancien) {
            $erreurs['nouveau_mot_de_passe'] = Messages::NOUVEAU_MOT_DE_PASSE_IDENTIQUE;
        }

        $erreurConfirmation = $this->inscription->validerConfirmation($nouveau, $confirmation);
        if ($erreurConfirmation !== null) {
            $erreurs['confirmation'] = $erreurConfirmation;
        }

        return $erreurs;
    }

    /**
     * Read a string field from an untrusted array.
     *
     * @param array<string, mixed> $donnees
     */
    private function texte(array $donnees, string $champ): string
    {
        $valeur = $donnees[$champ] ?? '';

        return is_string($valeur) ? $valeur : '';
    }
}
