<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\UtilisateurRepository;
use App\Utils\InscriptionValidator;
use App\Utils\Messages;
use App\Utils\PasswordHasher;
use PDOException;

/**
 * Registration business logic: clean, validate, hash, create.
 *
 * The role never comes from the request: a public sign-up is always
 * 'utilisateur'.
 */
final class InscriptionService
{
    /** @var UtilisateurRepository */
    private $depot;

    /** @var InscriptionValidator */
    private $validateur;

    /** @var PasswordHasher */
    private $securite;

    public function __construct(
        UtilisateurRepository $depot,
        InscriptionValidator $validateur,
        PasswordHasher $securite
    ) {
        $this->depot = $depot;
        $this->validateur = $validateur;
        $this->securite = $securite;
    }

    /**
     * Register an account.
     *
     * @param array<string, mixed> $donnees Raw request data (never trusted)
     * @return array{ok: bool, erreurs: array<string, string>, utilisateurId: int|null}
     */
    public function inscrire(array $donnees): array
    {
        // 1. Clean: trim name/e-mail, lowercase e-mail. Passwords are kept
        //    exactly as typed (spaces are legitimate password characters).
        $nom = trim($this->texte($donnees, 'nom'));
        $email = strtolower(trim($this->texte($donnees, 'email')));
        $motDePasse = $this->texte($donnees, 'mot_de_passe');
        $confirmation = $this->texte($donnees, 'confirmation');

        $propres = [
            'nom' => $nom,
            'email' => $email,
            'mot_de_passe' => $motDePasse,
            'confirmation' => $confirmation,
        ];

        // 2. Validate before touching the database.
        $erreurs = $this->validateur->validerInscription($propres);

        // 3. E-mail must be unique.
        if ($erreurs === [] && $this->depot->emailExiste($email)) {
            $erreurs['email'] = Messages::EMAIL_DEJA_UTILISE;
        }

        if ($erreurs !== []) {
            return ['ok' => false, 'erreurs' => $erreurs, 'utilisateurId' => null];
        }

        // 4-6. Hash, then resolve server-controlled reference ids.
        $hash = $this->securite->hacherMotDePasse($motDePasse);
        $roleId = $this->depot->trouverIdRole('utilisateur');
        $langueId = $this->depot->trouverIdLangue('fr');

        // 7. Create the account. The UNIQUE constraint is the last line of
        //    defence if two requests pass the check above at the same time.
        try {
            $utilisateurId = $this->depot->creerUtilisateur($nom, $email, $hash, $roleId, $langueId);
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                return [
                    'ok' => false,
                    'erreurs' => ['email' => Messages::EMAIL_DEJA_UTILISE],
                    'utilisateurId' => null,
                ];
            }

            throw $e;
        }

        // 8. Result.
        return ['ok' => true, 'erreurs' => [], 'utilisateurId' => $utilisateurId];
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
