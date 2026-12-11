<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\UtilisateurRepository;
use App\Repository\VerificationEmailRepository;
use App\Utils\Messages;
use RuntimeException;

/**
 * Administration of accounts: assign roles and manage e-mail verification.
 *
 * Only an administrator reaches this service (see AdminMiddleware). The role
 * is validated against the roles table and the last administrator can never
 * lose the role, so the application always keeps an admin.
 */
final class AdminUtilisateurService
{
    /** @var UtilisateurRepository */
    private $utilisateurs;

    /** @var VerificationEmailRepository */
    private $jetons;

    /** @var VerificationEmailService */
    private $emails;

    public function __construct(
        UtilisateurRepository $utilisateurs,
        VerificationEmailRepository $jetons,
        VerificationEmailService $emails
    ) {
        $this->utilisateurs = $utilisateurs;
        $this->jetons = $jetons;
        $this->emails = $emails;
    }

    /**
     * Every account with its role, verification date and pending token.
     *
     * @return list<array{
     *     id: int,
     *     nom: string,
     *     email: string,
     *     role_id: int,
     *     role: string,
     *     email_verifie_le: string|null,
     *     en_attente: array{email: string, expire_le: string}|null
     * }>
     */
    public function lister(): array
    {
        $out = [];

        foreach ($this->utilisateurs->listerTous() as $utilisateur) {
            $out[] = [
                'id' => $utilisateur['id'],
                'nom' => $utilisateur['nom'],
                'email' => $utilisateur['email'],
                'role_id' => $utilisateur['role_id'],
                'role' => $utilisateur['role'],
                'email_verifie_le' => $utilisateur['email_verifie_le'],
                'en_attente' => $this->jetons->trouverDernierEnAttente($utilisateur['id']),
            ];
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    public function listerRoles(): array
    {
        return $this->utilisateurs->listerRoles();
    }

    /**
     * Change the role of one account.
     *
     * @return array{
     *     ok: bool,
     *     erreur: string|null,
     *     utilisateur: array{id: int, role: string, role_id: int}|null
     * }
     */
    public function changerRole(int $utilisateurId, string $role): array
    {
        $utilisateur = $this->utilisateurs->trouverParId($utilisateurId);

        if ($utilisateur === null) {
            return ['ok' => false, 'erreur' => Messages::UTILISATEUR_INTROUVABLE, 'utilisateur' => null];
        }

        try {
            $roleId = $this->utilisateurs->trouverIdRole($role);
        } catch (RuntimeException $e) {
            return ['ok' => false, 'erreur' => Messages::ADMIN_ROLE_INVALIDE, 'utilisateur' => null];
        }

        // Never leave the application without an administrator.
        if (
            $utilisateur['role'] === 'administrateur'
            && $role !== 'administrateur'
            && $this->utilisateurs->compterAdministrateursSauf($utilisateurId) === 0
        ) {
            return ['ok' => false, 'erreur' => Messages::ADMIN_DERNIER_ADMIN, 'utilisateur' => null];
        }

        $this->utilisateurs->modifierRole($utilisateurId, $roleId);

        return [
            'ok' => true,
            'erreur' => null,
            'utilisateur' => ['id' => $utilisateurId, 'role' => $role, 'role_id' => $roleId],
        ];
    }

    /**
     * Send a fresh verification link to the current address.
     *
     * @return array{ok: bool, erreur: string|null}
     */
    public function renvoyerVerification(int $utilisateurId, string $ip): array
    {
        $utilisateur = $this->utilisateurs->trouverParId($utilisateurId);

        if ($utilisateur === null) {
            return ['ok' => false, 'erreur' => Messages::UTILISATEUR_INTROUVABLE];
        }

        if ($utilisateur['email_verifie_le'] !== null) {
            return ['ok' => false, 'erreur' => Messages::ADMIN_EMAIL_DEJA_VERIFIE];
        }

        $resultat = $this->emails->envoyer($utilisateurId, $ip);

        return ['ok' => $resultat['ok'], 'erreur' => $resultat['erreur']];
    }

    /**
     * Invalidate every pending verification token of one account.
     *
     * @return bool False when the account does not exist
     */
    public function annulerVerification(int $utilisateurId): bool
    {
        if ($this->utilisateurs->trouverParId($utilisateurId) === null) {
            return false;
        }

        $this->jetons->invaliderPourUtilisateur($utilisateurId);

        return true;
    }
}
