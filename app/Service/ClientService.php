<?php
declare(strict_types=1);

namespace App\Service;

use App\Repository\ClientRepository;
use App\Utils\ClientValidator;
use App\Utils\Messages;

final class ClientService
{
    /** @var ClientRepository */
    private $clients;

    /** @var ClientValidator */
    private $validateur;

    public function __construct(ClientRepository $clients, ClientValidator $validateur)
    {
        $this->clients = $clients;
        $this->validateur = $validateur;
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array{ok: bool, erreurs: array<string, string>, clientId: int|null}
     */
    public function creerClient(array $donnees, ?int $utilisateurId): array
    {
        $nom = trim((string) ($donnees['nom'] ?? ''));
        $prenomBrut = trim((string) ($donnees['prenom'] ?? ''));
        $prenom = $prenomBrut === '' ? null : $prenomBrut;
        $emailBrut = trim((string) ($donnees['email'] ?? ''));
        $email = $emailBrut === '' ? null : strtolower($emailBrut);
        $telephoneBrut = trim((string) ($donnees['telephone'] ?? ''));
        $telephone = $telephoneBrut === '' ? null : $telephoneBrut;
        $adresseBrut = trim((string) ($donnees['adresse'] ?? ''));
        $adresse = $adresseBrut === '' ? null : $adresseBrut;

        $erreurs = $this->validateur->validerClient([
            'nom' => $nom,
            'prenom' => $prenomBrut,
            'email' => $emailBrut,
            'telephone' => $telephoneBrut,
            'adresse' => $adresseBrut,
        ]);

        if ($email !== null && $this->clients->emailClientExiste($email)) {
            $erreurs['email'] = Messages::CLIENT_EMAIL_EXISTE;
        }

        if ($erreurs !== []) {
            return ['ok' => false, 'erreurs' => $erreurs, 'clientId' => null];
        }

        $id = $this->clients->creerClient($nom, $prenom, $email, $telephone, $adresse, $utilisateurId);
        return ['ok' => true, 'erreurs' => [], 'clientId' => $id];
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array{ok: bool, erreurs: array<string, string>, clientId: int|null}
     */
    public function modifierClient(int $id, array $donnees): array
    {
        if ($this->clients->trouverClient($id) === null) {
            return ['ok' => false, 'erreurs' => ['general' => Messages::CLIENT_INTROUVABLE], 'clientId' => null];
        }
        $nom = trim((string) ($donnees['nom'] ?? ''));
        $prenomBrut = trim((string) ($donnees['prenom'] ?? ''));
        $prenom = $prenomBrut === '' ? null : $prenomBrut;
        $emailBrut = trim((string) ($donnees['email'] ?? ''));
        $email = $emailBrut === '' ? null : strtolower($emailBrut);
        $telephoneBrut = trim((string) ($donnees['telephone'] ?? ''));
        $telephone = $telephoneBrut === '' ? null : $telephoneBrut;
        $adresseBrut = trim((string) ($donnees['adresse'] ?? ''));
        $adresse = $adresseBrut === '' ? null : $adresseBrut;

        $erreurs = $this->validateur->validerClient([
            'nom' => $nom,
            'prenom' => $prenomBrut,
            'email' => $emailBrut,
            'telephone' => $telephoneBrut,
            'adresse' => $adresseBrut,
        ]);

        if ($email !== null && $this->clients->emailClientExiste($email, $id)) {
            $erreurs['email'] = Messages::CLIENT_EMAIL_EXISTE;
        }

        if ($erreurs !== []) {
            return ['ok' => false, 'erreurs' => $erreurs, 'clientId' => null];
        }

        $this->clients->modifierClient($id, $nom, $prenom, $email, $telephone, $adresse);
        return ['ok' => true, 'erreurs' => [], 'clientId' => $id];
    }

    /**
     * @return array{ok: bool, erreurs: array<string, string>, clientId: int|null}
     */
    public function supprimerClient(int $id): array
    {
        if ($this->clients->trouverClient($id) === null) {
            return ['ok' => false, 'erreurs' => ['general' => Messages::CLIENT_INTROUVABLE], 'clientId' => null];
        }
        $this->clients->supprimerClient($id);
        return ['ok' => true, 'erreurs' => [], 'clientId' => $id];
    }
}
