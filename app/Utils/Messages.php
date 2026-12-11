<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Centralized user-facing texts (French).
 *
 * Never put a password value, a hash or a technical detail in these messages:
 * they are rendered to the user and may end up in logs.
 */
final class Messages
{
    // Inscription
    public const NOM_REQUIS = 'Le nom est obligatoire.';
    public const NOM_TROP_LONG = 'Le nom ne peut pas dépasser 100 caractères.';
    public const EMAIL_REQUIS = "L'e-mail est obligatoire.";
    public const EMAIL_INVALIDE = "Le format de l'e-mail est invalide.";
    public const EMAIL_DEJA_UTILISE = 'Cet e-mail est déjà utilisé.';
    public const MOT_DE_PASSE_REQUIS = 'Le mot de passe est obligatoire.';
    public const MOT_DE_PASSE_TROP_COURT = 'Le mot de passe doit contenir au moins 8 caractères.';
    public const MOT_DE_PASSE_TROP_LONG = 'Le mot de passe ne peut pas dépasser 72 caractères.';
    public const CONFIRMATION_REQUISE = 'La confirmation du mot de passe est obligatoire.';
    public const CONFIRMATION_DIFFERENTE = 'La confirmation ne correspond pas au mot de passe.';
    public const INSCRIPTION_SUCCES = 'Compte créé, vous pouvez vous connecter.';

    // Connexion / déconnexion
    public const CONNEXION_ECHEC = 'E-mail ou mot de passe incorrect.';
    public const CONNEXION_BLOQUEE = 'Trop de tentatives échouées. Réessayez dans quelques minutes.';
    public const DECONNEXION_SUCCES = 'Vous êtes déconnecté.';

    // Sécurité transversale
    public const CSRF_INVALIDE = 'Le formulaire a expiré ou est invalide. Merci de réessayer.';
    public const ACCES_REFUSE = "Vous n'avez pas les droits nécessaires pour effectuer cette action.";

    // Catégories
    public const CATEGORIE_NOM_REQUIS = 'Le nom de la catégorie est obligatoire.';
    public const CATEGORIE_NOM_TROP_COURT = 'Le nom de la catégorie doit contenir au moins 2 caractères.';
    public const CATEGORIE_NOM_TROP_LONG = 'Le nom de la catégorie ne peut pas dépasser 100 caractères.';
    public const CATEGORIE_NOM_EXISTE = 'Une catégorie porte déjà ce nom.';
    public const CATEGORIE_DESCRIPTION_TROP_LONGUE = 'La description ne peut pas dépasser 255 caractères.';
    public const CATEGORIE_INTROUVABLE = 'Catégorie introuvable.';
    public const CATEGORIE_CONTIENT_PRODUITS = 'Impossible de supprimer cette catégorie : des produits y sont encore rattachés. Déplacez ou supprimez ces produits d’abord.';
    public const CATEGORIE_CREEE = 'Catégorie créée.';
    public const CATEGORIE_MODIFIEE = 'Catégorie modifiée.';
    public const CATEGORIE_SUPPRIMEE = 'Catégorie supprimée.';

    // Produits
    public const PRODUIT_REFERENCE_REQUISE = 'La référence du produit est obligatoire.';
    public const PRODUIT_REFERENCE_TROP_COURTE = 'La référence doit contenir au moins 2 caractères.';
    public const PRODUIT_REFERENCE_TROP_LONGUE = 'La référence ne peut pas dépasser 50 caractères.';
    public const PRODUIT_REFERENCE_FORMAT = 'La référence ne peut contenir que des lettres, des chiffres et des tirets.';
    public const PRODUIT_REFERENCE_EXISTE = 'Cette référence produit existe déjà.';
    public const PRODUIT_NOM_REQUIS = 'Le nom du produit est obligatoire.';
    public const PRODUIT_NOM_TROP_COURT = 'Le nom du produit doit contenir au moins 2 caractères.';
    public const PRODUIT_NOM_TROP_LONG = 'Le nom du produit ne peut pas dépasser 150 caractères.';
    public const PRODUIT_DESCRIPTION_TROP_LONGUE = 'La description ne peut pas dépasser 500 caractères.';
    public const PRODUIT_CATEGORIE_REQUISE = 'La catégorie est obligatoire.';
    public const PRODUIT_CATEGORIE_INVALIDE = "La catégorie sélectionnée n'existe pas.";
    public const PRODUIT_PRIX_REQUIS = 'Le prix unitaire est obligatoire.';
    public const PRODUIT_PRIX_INVALIDE = 'Le prix unitaire doit être un nombre positif (2 décimales maximum).';
    public const PRODUIT_PRIX_TROP_ELEVE = 'Le prix unitaire dépasse le plafond autorisé.';
    public const PRODUIT_STOCK_REQUIS = 'Le stock est obligatoire.';
    public const PRODUIT_STOCK_INVALIDE = 'Le stock doit être un entier positif ou nul.';
    public const PRODUIT_SEUIL_REQUIS = "Le seuil d'alerte est obligatoire.";
    public const PRODUIT_SEUIL_INVALIDE = "Le seuil d'alerte doit être un entier positif ou nul.";
    public const PRODUIT_AVERTISSEMENT_SEUIL = "Attention : le seuil d'alerte est supérieur au stock actuel.";
    public const PRODUIT_INTROUVABLE = 'Produit introuvable.';
    public const PRODUIT_CREE = 'Produit créé.';
    public const PRODUIT_MODIFIE = 'Produit modifié.';
    public const PRODUIT_SUPPRIME = 'Produit supprimé.';

    // Clients
    public const CLIENT_NOM_REQUIS = 'Le nom du client est obligatoire.';
    public const CLIENT_INTROUVABLE = 'Client introuvable.';
    public const CLIENT_EMAIL_EXISTE = 'Cet e-mail est déjà utilisé par un autre client.';
    public const CLIENT_CREE = 'Client créé.';
    public const CLIENT_MODIFIE = 'Client modifié.';
    public const CLIENT_SUPPRIME = 'Client supprimé.';
    public const CLIENT_RESTORE = 'Client restauré.';

    // Stock
    public const STOCK_OPERATION_INVALIDE = "Type d'opération de stock invalide.";
    public const STOCK_QUANTITE_REQUISE = 'La quantité est obligatoire.';
    public const STOCK_QUANTITE_INVALIDE = 'La quantité doit être un entier strictement positif.';
    public const STOCK_INSUFFISANT = 'Stock insuffisant pour effectuer ce retrait (le stock ne peut pas devenir négatif).';
    public const STOCK_MIS_A_JOUR = 'Stock mis à jour.';

    // Commandes
    public const COMMANDE_INTROUVABLE = 'Commande introuvable.';
    public const COMMANDE_CLIENT_REQUIS = 'Le client est obligatoire.';
    public const COMMANDE_CLIENT_INVALIDE = 'Le client sélectionné est invalide ou supprimé.';
    public const COMMANDE_LIGNES_REQUISES = 'La commande doit contenir au moins une ligne de produit.';
    public const COMMANDE_PRODUIT_REQUIS = 'Le produit est obligatoire.';
    public const COMMANDE_PRODUIT_INVALIDE = 'Le produit sélectionné est introuvable ou supprimé.';
    public const COMMANDE_QUANTITE_REQUISE = 'La quantité est obligatoire.';
    public const COMMANDE_QUANTITE_INVALIDE = 'La quantité doit être un entier strictement positif.';
    public const COMMANDE_QUANTITE_TROP_ELEVEE = 'La quantité ne peut pas dépasser 100 000 unités.';
    public const COMMANDE_STOCK_INSUFFISANT = 'Stock insuffisant pour un ou plusieurs produits demandés.';
    public const COMMANDE_NOTE_TROP_LONGUE = 'La note ne peut pas dépasser 255 caractères.';
    public const COMMANDE_STATUT_INVALIDE = 'Le statut demandé est invalide.';
    public const COMMANDE_TRANSITION_INVALIDE = 'Ce changement de statut n’est pas autorisé pour cette commande.';
    public const COMMANDE_CREEE = 'Commande créée.';
    public const COMMANDE_STATUT_MODIFIE = 'Statut de la commande mis à jour.';
    public const COMMANDE_ANNULEE = 'Commande annulée et stock restauré.';
    public const COMMANDE_SUPPRIMEE = 'Commande supprimée.';
    public const COMMANDE_RESTAUREE = 'Commande restaurée.';
    public const COMMANDE_SUPPRESSION_REFUSEE = 'Seule une commande annulée ou livrée peut être supprimée.';
    public const COMMANDE_DEJA_SUPPRIMEE = 'Cette commande est déjà supprimée.';
    public const COMMANDE_NON_SUPPRIMEE = "Cette commande n'est pas supprimée.";
}
