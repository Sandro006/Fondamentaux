<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\UtilisateurRepository;
use App\Utils\Messages;
use App\Utils\PasswordHasher;

/**
 * Login business logic: verify credentials, count failures, lock briefly.
 *
 * Error messages stay generic so the response does not reveal whether an
 * e-mail exists.
 */
final class ConnexionService
{
    private const MAX_TENTATIVES = 5;
    private const DUREE_BLOCAGE_MINUTES = 15;

    /**
     * Valid bcrypt hash used when the account does not exist, so a failed
     * login costs the same time in both cases.
     */
    private const DUMMY_HASH = '$2y$12$tQXm1qkn9/POF1PzvWOhNulJAfShR4uLAMSu.STyQR6IwYJ7c9Icu';

    /** @var UtilisateurRepository */
    private $depot;

    /** @var PasswordHasher */
    private $securite;

    public function __construct(UtilisateurRepository $depot, PasswordHasher $securite)
    {
        $this->depot = $depot;
        $this->securite = $securite;
    }

    /**
     * Attempt a login.
     *
     * @return array{
     *     ok: bool,
     *     erreur: string|null,
     *     utilisateur: array{
     *         id: int,
     *         nom: string,
     *         email: string,
     *         role_id: int,
     *         role: string,
     *         email_verifie: bool
     *     }|null
     * }
     */
    public function connecter(string $email, string $motDePasse): array
    {
        $email = strtolower(trim($email));

        if ($email === '' || $motDePasse === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $this->echec(Messages::CONNEXION_ECHEC);
        }

        $utilisateur = $this->depot->trouverParEmail($email);

        if ($utilisateur === null) {
            // Same bcrypt cost as a real check to limit timing leaks.
            $this->securite->verifierMotDePasse($motDePasse, self::DUMMY_HASH);
            return $this->echec(Messages::CONNEXION_ECHEC);
        }

        $maintenant = gmdate('Y-m-d H:i:s');
        $bloqueJusqua = $utilisateur['bloque_jusqua'];

        if ($bloqueJusqua !== null && $bloqueJusqua > $maintenant) {
            return $this->echec(Messages::CONNEXION_BLOQUEE);
        }

        // An inactive account can never log in.
        if ($utilisateur['est_actif'] !== 1) {
            return $this->echec(Messages::CONNEXION_ECHEC);
        }

        if (!$this->securite->verifierMotDePasse($motDePasse, $utilisateur['mot_de_passe_hash'])) {
            // A previous lock that has expired restarts the counter at zero.
            $tentatives = $bloqueJusqua !== null ? 0 : $utilisateur['tentatives_echec'];
            $tentatives++;

            $nouveauBlocage = null;
            if ($tentatives >= self::MAX_TENTATIVES) {
                $nouveauBlocage = gmdate('Y-m-d H:i:s', time() + self::DUREE_BLOCAGE_MINUTES * 60);
            }

            $this->depot->enregistrerEchecConnexion($utilisateur['id'], $tentatives, $nouveauBlocage);

            return $this->echec(
                $nouveauBlocage !== null ? Messages::CONNEXION_BLOQUEE : Messages::CONNEXION_ECHEC
            );
        }

        $this->depot->reinitialiserTentatives($utilisateur['id']);

        return [
            'ok' => true,
            'erreur' => null,
            'utilisateur' => [
                'id' => $utilisateur['id'],
                'nom' => $utilisateur['nom'],
                'email' => $utilisateur['email'],
                'role_id' => $utilisateur['role_id'],
                'role' => $utilisateur['role'],
                'email_verifie' => $utilisateur['email_verifie_le'] !== null,
            ],
        ];
    }

    /**
     * @return array{
     *     ok: false,
     *     erreur: string,
     *     utilisateur: null
     * }
     */
    private function echec(string $message): array
    {
        return ['ok' => false, 'erreur' => $message, 'utilisateur' => null];
    }
}
