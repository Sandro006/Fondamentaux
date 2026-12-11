# TODO — Valider « Avancement binôme, niveau 3, partie 1 »

Objectif : corriger ce qui reste fragile au niveau 2, puis ajouter les 4 fonctionnalités
demandées (mot de passe oublié, vérification e-mail, journal des actions, historique des
statuts de commande) et les tests de sécurité, pour pouvoir cocher le document
`Avancement_binome_niveau3_partie1.md`.

Légende : `[x]` déjà présent dans le code · `[ ]` à faire.

> **Attention aux noms** : le document parle de `AuditLog` et `email_verified_at`.
> Le schéma réel utilise `journal_actions` et `utilisateurs.email_verifie_le`.
> Garder les noms du schéma dans le code, et expliquer l'équivalence dans le document.

---

## 0. État des lieux (vérifié dans le code)

Déjà en place :

- [x] Connexion / inscription / déconnexion, mot de passe haché, verrouillage après échecs
- [x] Profil : modification du nom et de l'e-mail, changement de mot de passe avec l'ancien
- [x] CRUD clients, catégories, produits, stock, commandes
- [x] Suppression logique (`supprime_le`), corbeille, restauration, suppression définitive
- [x] CSRF sur les formulaires, requêtes SQL paramétrées, échappement des vues
- [x] Transitions de statut de commande contrôlées (`CommandeValidator::TRANSITIONS_AUTORISEES`)
- [x] Remise en stock à l'annulation d'une commande
- [x] Tests PHPUnit des modules existants

Tables présentes dans `database/papeterie_simple.sql` mais **inutilisées par le code** :

- `reinitialisations_mdp` (mot de passe oublié)
- `journal_actions` + `types_action` (journal)
- `utilisateurs.email_verifie_le` (vérification e-mail)
- `mouvements_stock` (historique du stock)
- **Pas de table** d'historique des statuts de commande → à créer.

---

## 1. Corrections préalables (avant le niveau 3)

- [ ] **Statut de commande : rôle manquant.** `CommandeController::changerStatut()` ne vérifie
      que « connecté », pas le rôle. Un simple `utilisateur` peut changer un statut en connaissant
      l'URL. Ajouter `exigerRole(['gestionnaire', 'administrateur'])` et un test 403.
- [ ] **Profil fragile.** Vérifier avec un test : nom/e-mail modifiés, e-mail déjà pris refusé,
      mot de passe refusé si l'ancien est faux, rôle jamais modifiable depuis le formulaire.
- [ ] **Suppression logique fragile.** Vérifier les 3 entités (clients, produits, commandes) :
      disparition de la liste, restauration, suppression définitive bloquée si références.
- [ ] **Scripts de base.** Le document demande `schema.sql` et `seed.sql` : le dépôt a
      `database/papeterie_simple.sql` et `database/seed.sql`. Décider de garder ces noms et le
      documenter dans le README (ou fournir des copies nommées `schema.sql` / `seed.sql`).
- [ ] **README** : installation, lancement, comptes de démo, **méthode d'envoi des e-mails**.
- [ ] **Base de travail** : vérifier que `papeterie.db` / `database.sqlite` correspond bien au
      schéma et au seed actuels (le refaire si le schéma a changé).
- [ ] **Nettoyage Git** : pas de `.env`, de base SQLite générée, ni de log dans les commits.
- [ ] **Baseline** : `composer check` (PHPUnit + PHPStan 8) doit passer avant d'ajouter du code.

---

## 2. Étape 1 — Mot de passe oublié

### 2.1 Décisions à prendre (et à justifier dans le document)

- [x] Durée du jeton : **60 minutes** (suffisant pour cliquer, court pour limiter le risque).
- [x] Stockage : **haché SHA-256** dans `reinitialisations_mdp.jeton_hash` (déjà nommé ainsi).
      Le jeton en clair n'existe que dans le lien envoyé. Une fuite de base ne réutilise rien.
- [x] Usage unique : `utilise_le` renseigné à l'emploi + tous les autres jetons de l'utilisateur
      invalidés après changement.
- [x] Envoi : **simulé** dans un fichier de log (pas de SMTP dans le projet). Prévoir une
      interface `Mailer` pour brancher un vrai envoi plus tard.
- [x] Message identique que le compte existe ou non (anti-énumération).

### 2.2 Fichiers à créer

| Fichier | Rôle |
|---|---|
| `app/Repository/ReinitialisationRepository.php` | Seul fichier SQL sur `reinitialisations_mdp` (+ table de limitation) |
| `app/Service/MotDePasseOublieService.php` | Demander / valider / réinitialiser |
| `app/Utils/ReinitialisationValidator.php` | Valider le nouveau mot de passe (réutiliser `InscriptionValidator`) |
| `app/Service/Mailer.php` (+ `app/Service/LogMailer.php`) | Envoi simulé dans `app/log/mails/AAAA-MM-JJ.log` |
| `app/Controller/MotDePasseOublieController.php` | `GET/POST /mot-de-passe-oublie` |
| `app/Controller/ReinitialisationController.php` | `GET/POST /reinitialisation/@jeton:[a-f0-9]{64}` |
| `app/views/mot_de_passe_oublie/index.php` | Formulaire e-mail |
| `app/views/reinitialisation/index.php` | Formulaire nouveau mot de passe |
| `app/Utils/Messages.php` (ajout) | Textes centralisés |
| `app/config/routes.php` (ajout) | 4 routes |
| `tests/Unit/MotDePasseOublieTest.php` | Tests service + jetons |

### 2.3 Méthodes du dépôt

```
creerJeton(utilisateurId:int, jetonHash:string, expireLe:string):int
trouverValide(jetonHash:string):?array        // utilise_le IS NULL AND expire_le > maintenant
marquerUtilise(id:int, utiliseLe:string):bool // UPDATE ... WHERE id=? AND utilise_le IS NULL
invaliderPourUtilisateur(utilisateurId:int):void
compterDemandesDepuis(utilisateurId:int, depuis:string):int
```

Pour la limitation : ajouter une table légère `demandes_reinitialisation` (`email_hash`, `ip_hash`,
`cree_le`) ou, au minimum, limiter par utilisateur + session. Une table permet la même limite
pour une adresse inconnue sans révéler si elle existe. Décider et documenter.

### 2.4 Règles

- [ ] Demande : e-mail nettoyé ; toujours le **même** message de succès.
- [ ] Max 3 demandes / 15 min et délai minimum de 60 s entre deux envois.
- [ ] Jeton : `bin2hex(random_bytes(32))` ; stocker `hash('sha256', $jeton)`.
- [ ] Lien : `base_url . 'reinitialisation/' . $jeton`.
- [ ] Réinit : jeton valide + non expiré + non utilisé ; valider la force du mot de passe ;
      hacher avec `PasswordHasher` ; transaction (mot de passe + `utilise_le` + invalidation) ;
      journaliser ; rediriger vers `/connexion`.
- [ ] CSRF sur les deux formulaires.
- [ ] Ne jamais écrire le mot de passe ni le jeton en clair dans les logs (sauf le lien simulé,
      qui est le but du fichier de log : le protéger/ignorer dans Git).

### 2.5 Tests

- [ ] Compte inconnu : même message, aucun jeton créé.
- [ ] Jeton expiré : refus avec message clair.
- [ ] Jeton déjà utilisé : refus.
- [ ] Jeton valide : mot de passe changé, jeton marqué utilisé, autres jetons invalidés.
- [ ] Plusieurs demandes rapprochées : limitées.
- [ ] Nouveau mot de passe trop court / confirmation différente : refus.

---

## 3. Étape 2 — Vérification de l'adresse e-mail

### 3.1 Décisions

- [ ] **Règle d'accès avant vérification** (à trancher et justifier) : recommandé
      « connexion autorisée, actions d'écriture bloquées, bandeau + renvoi du lien ».
      Évite de bloquer l'utilisateur si l'e-mail n'arrive pas, tout en limitant l'abus.
- [ ] Durée du jeton : 24 h (à justifier).
- [ ] Jeton haché, usage unique, renvoi limité (même limiteur que le mot de passe oublié).

### 3.2 Schéma

Le schéma n'a pas de table de vérification. Ajouter :

```sql
CREATE TABLE verifications_email (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    email          TEXT NOT NULL,      -- adresse à vérifier (actuelle ou en attente)
    jeton_hash     TEXT NOT NULL UNIQUE,
    expire_le      TEXT NOT NULL,
    utilise_le     TEXT,
    cree_le        TEXT NOT NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);
CREATE INDEX idx_verifications_email_utilisateur ON verifications_email(utilisateur_id);
```

- [ ] Ajouter la table dans `database/papeterie_simple.sql`.
- [ ] Ajouter une migration `migrations/AAAA..._add_verifications_email.sql` pour une base existante.
- [ ] Mettre à jour `database/seed.sql` si nécessaire (aucune donnée de démo requise).

### 3.3 Fichiers à créer

| Fichier | Rôle |
|---|---|
| `app/Repository/VerificationEmailRepository.php` | SQL sur `verifications_email` |
| `app/Service/VerificationEmailService.php` | Envoyer / renvoyer / confirmer / changer d'e-mail |
| `app/Controller/VerificationEmailController.php` | `GET /verification-email/@jeton`, `POST /verification-email/renvoyer` |
| `app/Middleware/EmailVerifieMiddleware.php` (ou helper) | Bloquer les écritures si non vérifié |
| `app/views/verification_email/index.php` | Message + renvoi |
| `app/views/profil/index.php` (modif) | Bandeau + changement d'e-mail en attente |
| `tests/Unit/VerificationEmailTest.php` | Tests |

### 3.4 Règles

- [ ] À l'inscription : créer le compte (`email_verifie_le = NULL`) puis envoyer le lien.
- [ ] Confirmation : `UPDATE utilisateurs SET email_verifie_le = ? WHERE id = ?` + `utilise_le`.
- [ ] Changement d'e-mail : **ne pas** modifier `utilisateurs.email` tout de suite. Créer une
      vérification pour la nouvelle adresse ; l'ancienne reste active. À la confirmation :
      remplacer l'e-mail, mettre `email_verifie_le = maintenant`, invalider les autres jetons.
- [ ] Refuser une nouvelle adresse déjà utilisée par un autre compte.
- [ ] Renvoi limité ; message neutre.
- [ ] CSRF sur le renvoi et le changement d'e-mail.

### 3.5 Tests

- [ ] Inscription : lien envoyé, `email_verifie_le` NULL.
- [ ] Jeton valide : `email_verifie_le` rempli.
- [ ] Jeton expiré / déjà utilisé : refus.
- [ ] Changement d'e-mail : ancienne adresse conservée tant que la nouvelle n'est pas confirmée.
- [ ] Accès en écriture bloqué tant que non vérifié (selon la règle choisie).

---

## 4. Étape 3 — Journal des actions sensibles

### 4.1 Socle

| Fichier | Rôle |
|---|---|
| `app/Repository/JournalRepository.php` | Seul fichier SQL sur `journal_actions` |
| `app/Service/JournalService.php` | `enregistrer(type, entite, entiteId, utilisateurId, details)` |
| `app/Controller/AdminJournalController.php` | `GET /admin/journal` (filtres + pagination) |
| `app/Middleware/AdminMiddleware.php` | Réserver `/admin/*` à `administrateur` (403 sinon) |
| `app/views/admin/journal/index.php` | Tableau paginé |
| `tests/Unit/JournalTest.php` | Tests |

- [ ] Compléter `types_action` : `connexion_echouee`, `changement_role`,
      `reinitialisation_mdp`, `verification_email` (dans le schéma + le seed + une migration).
- [ ] `details` en JSON contrôlé (`{"champ":"role","ancien":"utilisateur","nouveau":"gestionnaire"}`).
- [ ] **Jamais** de mot de passe, hash, jeton, e-mail complet ou données personnelles inutiles.
      Pour une connexion échouée : `utilisateur_id` si connu, sinon NULL, sans adresse e-mail.

### 4.2 Points d'accroche (actions à journaliser)

- [ ] Connexions échouées : `ConnexionService::connecter()` (motif : détection d'attaque).
- [ ] Suppressions logiques : clients, produits, commandes, corbeille.
- [ ] Suppressions définitives : `CorbeilleController::supprimerDefinitivement()`.
- [ ] Restaurations : corbeille.
- [ ] Changements de rôle : **fonctionnalité absente → à créer** (voir 4.3).
- [ ] Réinitialisation de mot de passe réussie.
- [ ] Vérification / changement d'e-mail.
- [ ] Changement de statut de commande (en plus de l'historique de l'étape 4).
- [ ] Refus d'accès (403) sur `/admin/*` : optionnel mais utile.

### 4.3 Écran de gestion des rôles (manquant)

Le document exige « changements de rôle enregistrés », mais il n'existe aucune page pour changer
un rôle. À créer :

- [ ] `app/Controller/AdminUtilisateurController.php` : lister les utilisateurs, modifier le rôle.
- [ ] `app/views/admin/utilisateurs/index.php`.
- [ ] Routes `/admin/utilisateurs` (GET) et `/admin/utilisateurs/@id/role` (POST).
- [ ] Règles : admin seulement ; ne pas se retirer soi-même le dernier rôle admin ; ignorer tout
      autre champ ; journaliser ancien/nouveau rôle.

### 4.4 Écran journal

- [ ] Réservé à `administrateur` (403 pour les autres, même en connaissant l'URL).
- [ ] Colonnes : date, type d'action, utilisateur, entité, entité id, détails.
- [ ] Filtres : action, utilisateur, date début/fin ; pagination ; état vide.
- [ ] Trier par date décroissante.

### 4.5 Tests

- [ ] Un échec de connexion crée une ligne.
- [ ] Une suppression logique et une suppression définitive créent une ligne.
- [ ] Un changement de rôle crée une ligne avec ancien et nouveau rôle.
- [ ] Aucun mot de passe / jeton dans `details`.
- [ ] Non-admin sur `/admin/journal` : 403.
- [ ] Filtres et pagination corrects.

---

## 5. Étape 4 — Historique des changements de statut des commandes

### 5.1 Migration

```sql
CREATE TABLE historique_statuts_commande (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id       INTEGER NOT NULL,
    ancien_statut_id  INTEGER,                -- NULL à la création
    nouveau_statut_id INTEGER NOT NULL,
    utilisateur_id    INTEGER,
    cree_le           TEXT NOT NULL,
    FOREIGN KEY (commande_id)       REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (ancien_statut_id)  REFERENCES statuts_commande(id),
    FOREIGN KEY (nouveau_statut_id) REFERENCES statuts_commande(id),
    FOREIGN KEY (utilisateur_id)    REFERENCES utilisateurs(id) ON DELETE SET NULL
);
CREATE INDEX idx_historique_statuts_commande ON historique_statuts_commande(commande_id, cree_le);
```

- [ ] Ajouter au schéma `database/papeterie_simple.sql` + migration `..._add_historique_statuts_commande.sql`.
- [ ] Mettre à jour le seed si besoin.

### 5.2 Code

- [ ] `CommandeRepository::ajouterHistoriqueStatut(commandeId, ancienId, nouveauId, utilisateurId)`.
- [ ] `CommandeRepository::listerHistoriqueStatuts(commandeId)` (jointure sur les libellés).
- [ ] Appeler à la **création** de commande (ligne initiale : `NULL → en_attente`).
- [ ] Appeler dans `changerStatutEnTransaction()`, **dans la même transaction** que le statut,
      le stock et l'annulation.
- [ ] Afficher dans `app/views/commandes/detail.php` : date, ancien → nouveau, utilisateur.
- [ ] État vide : « Aucun changement de statut ».

### 5.3 Transitions (déjà codées, à recopier dans le document)

| Départ | Ensuite | Rôle autorisé |
|---|---|---|
| `en_attente` | `payee`, `annulee` | gestionnaire, administrateur |
| `payee` | `livree`, `annulee` | gestionnaire, administrateur |
| `livree` | — | — |
| `annulee` | — | — |

- [ ] Corriger le contrôle de rôle dans `changerStatut()` (voir section 1).
- [ ] Vérifier que `annulee` restaure le stock (déjà fait) et que l'historique le note.

### 5.4 Tests

- [ ] Création : une ligne `NULL → en_attente`.
- [ ] `en_attente → payee → livree` : 2 lignes, bon utilisateur, bonne date.
- [ ] `livree → en_attente` : refus, aucune ligne.
- [ ] Annulation : ligne créée et stock restauré.
- [ ] Utilisateur sans rôle : 403, aucune ligne.
- [ ] Échec de transaction : ni statut ni historique partiel.

---

## 6. Étape 5 — Tests de sécurité (à cocher dans le document)

| Test | Attendu | À vérifier |
|---|---|---|
| Jeton de réinitialisation expiré | refusé, message clair | [ ] |
| Jeton déjà utilisé | refusé | [ ] |
| Demande pour une adresse inconnue | même message | [ ] |
| Plusieurs demandes rapprochées | limite appliquée | [ ] |
| `/admin/journal` avec un non-admin | 403 | [ ] |
| Changement de statut par un utilisateur | refus | [ ] |

Autres tests à ajouter :

- [ ] CSRF invalide sur chaque nouveau POST : 403.
- [ ] Jeton de réinitialisation non devinable (32 octets) et stocké haché.
- [ ] Changement d'e-mail : pas de remplacement sans confirmation.
- [ ] Aucune donnée sensible dans `journal_actions`.
- [ ] Id non numérique / inexistant : 404, pas 500.
- [ ] `composer check` vert.

---

## 7. Étape 6 — Jalon

- [ ] Dépôt Git propre, commits lisibles (un commit par étape).
- [ ] README à jour (installation, lancement, comptes de démo, e-mails simulés).
- [ ] `schema.sql` / `seed.sql` (ou `papeterie_simple.sql` / `seed.sql`) à jour.
- [ ] Démo des 3 fonctions : mot de passe oublié, vérification e-mail, journal.
- [ ] Renseigner l'adresse du dernier commit dans le document.

---

## 8. Réponses proposées pour remplir le document

Ces valeurs sont des propositions ; à adapter après le travail réel.

- **Durée du jeton** : 60 minutes. Assez long pour cliquer, assez court pour qu'un lien intercepté
  ne serve pas des jours.
- **Jeton en clair ou haché** : haché (SHA-256). Une fuite de la base ne donne alors aucun lien
  utilisable ; seul l'e-mail contient le jeton en clair.
- **Envoi réel ou simulé** : simulé dans `app/log/mails/` (pas de SMTP). Une interface `Mailer`
  permet de brancher un vrai envoi sans changer le service.
- **Pourquoi expirer et usage unique (3 lignes)** : un jeton qui ne périme pas reste valable
  indéfiniment si l'e-mail est conservé ou intercepté. Un jeton réutilisable permet de changer le
  mot de passe plusieurs fois avec le même lien. Expiration courte + usage unique + jeton haché
  limitent la fenêtre d'attaque.
- **Règle d'accès avant vérification** : connexion autorisée, écritures métier bloquées, bandeau
  avec renvoi du lien. Justification : on ne perd pas l'utilisateur si l'e-mail échoue, et on
  décourage la création de comptes jetables.
- **Actions journalisées** :

| Action | Raison |
|---|---|
| `connexion_echouee` | détecter une tentative de force brute |
| `suppression` / `restauration` | tracer la disparition/récupération de données |
| `suppression définitive` | opération irréversible |
| `changement_role` | élever un privilège est sensible |
| `reinitialisation_mdp` | prendre le contrôle d'un compte |
| `verification_email` | prouver l'identité de l'adresse |

- **Transitions** : voir le tableau de la section 5.3.

---

## 9. Ordre de travail suggéré

1. Corrections + baseline `composer check` (section 1).
2. Mot de passe oublié + tests (section 2).
3. Vérification e-mail + tests (section 3).
4. Journal + gestion des rôles + écran admin + tests (section 4).
5. Historique des statuts + tests (section 5).
6. Tests de sécurité, README, scripts, démo, remplissage du document (sections 6–8).
