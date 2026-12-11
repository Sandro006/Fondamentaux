-- =====================================================================
-- PAPETERIE (SQLite)
-- Les champs à liste de valeurs (rôle, statut, langue, type d'action)
-- sont dans des tables de référence.
-- Mots de passe des comptes de démonstration : Passw0rd!
-- Rappel : exécuter PRAGMA foreign_keys = ON; à chaque connexion.
-- Dates au format 'AAAA-MM-JJ HH:MM:SS' (texte).
-- =====================================================================

PRAGMA foreign_keys = ON;

DROP VIEW  IF EXISTS vue_top_produits;
DROP VIEW  IF EXISTS vue_totaux_commandes;
DROP TABLE IF EXISTS mouvements_stock;
DROP TABLE IF EXISTS journal_actions;
DROP TABLE IF EXISTS lignes_commande;
DROP TABLE IF EXISTS commandes;
DROP TABLE IF EXISTS produits;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS clients;
DROP TABLE IF EXISTS demandes_reinitialisation;
DROP TABLE IF EXISTS verifications_email;
DROP TABLE IF EXISTS reinitialisations_mdp;
DROP TABLE IF EXISTS utilisateurs;
DROP TABLE IF EXISTS types_action;
DROP TABLE IF EXISTS types_mouvement_stock;
DROP TABLE IF EXISTS statuts_commande;
DROP TABLE IF EXISTS langues;
DROP TABLE IF EXISTS roles;

-- ---------------------------------------------------------------------
-- 1. TABLES DE RÉFÉRENCE
-- ---------------------------------------------------------------------
CREATE TABLE roles (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE
);

CREATE TABLE langues (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    code    TEXT NOT NULL UNIQUE,                -- ex. 'fr'
    libelle TEXT NOT NULL                       -- ex. 'Français'
);

CREATE TABLE statuts_commande (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE
);

CREATE TABLE types_action (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE
);

CREATE TABLE types_mouvement_stock (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE
);

-- ---------------------------------------------------------------------
-- 2. UTILISATEURS (le rôle « Visiteur » n'est pas stocké)
-- ---------------------------------------------------------------------
CREATE TABLE utilisateurs (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    nom               TEXT    NOT NULL,
    email             TEXT    NOT NULL UNIQUE,
    mot_de_passe_hash TEXT    NOT NULL,
    role_id           INTEGER NOT NULL,
    langue_id         INTEGER NOT NULL,
    notifications     INTEGER NOT NULL,          -- 1 = oui, 0 = non
    est_actif         INTEGER NOT NULL,          -- 1 = oui, 0 = non
    email_verifie_le  TEXT,
    tentatives_echec  INTEGER NOT NULL,
    bloque_jusqua     TEXT,
    cree_le           TEXT    NOT NULL,
    FOREIGN KEY (role_id)   REFERENCES roles(id),
    FOREIGN KEY (langue_id) REFERENCES langues(id)
);

-- Niveau 3 : mot de passe oublié par e-mail
CREATE TABLE reinitialisations_mdp (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    jeton_hash     TEXT    NOT NULL UNIQUE,
    expire_le      TEXT    NOT NULL,
    utilise_le     TEXT,
    cree_le        TEXT    NOT NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE INDEX idx_reinitialisations_mdp_utilisateur ON reinitialisations_mdp(utilisateur_id);

-- Limitation des demandes : seuls des hachages sont stockés (anti-énumération).
CREATE TABLE demandes_reinitialisation (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    email_hash TEXT    NOT NULL,
    ip_hash    TEXT    NOT NULL,
    cree_le    TEXT    NOT NULL
);

CREATE INDEX idx_demandes_reinitialisation_email ON demandes_reinitialisation(email_hash, cree_le);

CREATE INDEX idx_demandes_reinitialisation_ip ON demandes_reinitialisation(ip_hash, cree_le);

-- Vérification de l'adresse e-mail : jeton haché, à usage unique.
-- email = adresse à prouver (l'adresse actuelle ou une nouvelle en attente).
CREATE TABLE verifications_email (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    email          TEXT    NOT NULL,
    jeton_hash     TEXT    NOT NULL UNIQUE,
    expire_le      TEXT    NOT NULL,
    utilise_le     TEXT,
    cree_le        TEXT    NOT NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE INDEX idx_verifications_email_utilisateur ON verifications_email(utilisateur_id);

-- ---------------------------------------------------------------------
-- 3. CLIENTS (supprime_le : suppression logique / corbeille)
-- ---------------------------------------------------------------------
CREATE TABLE clients (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nom         TEXT    NOT NULL,
    prenom      TEXT,
    email       TEXT    UNIQUE,
    telephone   TEXT,
    adresse     TEXT,
    cree_par    INTEGER,
    cree_le     TEXT    NOT NULL,
    supprime_le TEXT,
    FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

-- ---------------------------------------------------------------------
-- 4. CATEGORIES et PRODUITS
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nom         TEXT NOT NULL UNIQUE,
    description TEXT
);

CREATE TABLE produits (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    categorie_id  INTEGER NOT NULL,
    reference     TEXT    NOT NULL UNIQUE,
    nom           TEXT    NOT NULL,
    description   TEXT,
    prix_unitaire REAL    NOT NULL,              -- en Ariary
    stock         INTEGER NOT NULL,
    seuil_alerte  INTEGER NOT NULL,
    supprime_le   TEXT,
    FOREIGN KEY (categorie_id) REFERENCES categories(id)
);

-- ---------------------------------------------------------------------
-- 5. COMMANDES et LIGNES_COMMANDE
-- ---------------------------------------------------------------------
CREATE TABLE commandes (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id      INTEGER NOT NULL,
    utilisateur_id INTEGER,                      -- employé qui a saisi la commande
    statut_id      INTEGER NOT NULL,
    date_commande  TEXT    NOT NULL,
    note           TEXT,
    supprime_le    TEXT,
    FOREIGN KEY (client_id)      REFERENCES clients(id),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
    FOREIGN KEY (statut_id)      REFERENCES statuts_commande(id)
);

CREATE TABLE lignes_commande (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id   INTEGER NOT NULL,
    produit_id    INTEGER NOT NULL,
    quantite      INTEGER NOT NULL,
    prix_unitaire REAL    NOT NULL,              -- prix figé au moment de la vente
    UNIQUE (commande_id, produit_id),
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id)  REFERENCES produits(id)
);

-- ---------------------------------------------------------------------
-- 6. MOUVEMENTS_STOCK (historique ; produits.stock reste le cache courant)
-- ---------------------------------------------------------------------
CREATE TABLE mouvements_stock (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    produit_id     INTEGER NOT NULL,
    type_id        INTEGER NOT NULL,
    quantite       INTEGER NOT NULL,              -- signé : + entrée, - sortie
    stock_apres    INTEGER NOT NULL,              -- stock du produit après le mouvement
    commande_id    INTEGER,                      -- renseigné pour une vente
    utilisateur_id INTEGER,                      -- auteur du mouvement
    motif          TEXT,
    cree_le        TEXT    NOT NULL,
    FOREIGN KEY (produit_id)     REFERENCES produits(id),
    FOREIGN KEY (type_id)        REFERENCES types_mouvement_stock(id),
    FOREIGN KEY (commande_id)    REFERENCES commandes(id) ON DELETE SET NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE INDEX idx_mouvements_stock_produit ON mouvements_stock(produit_id, cree_le);

CREATE INDEX idx_mouvements_stock_commande ON mouvements_stock(commande_id);

-- ---------------------------------------------------------------------
-- 7. JOURNAL_ACTIONS (niveau 3)
-- ---------------------------------------------------------------------
CREATE TABLE journal_actions (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id  INTEGER,
    type_action_id  INTEGER NOT NULL,
    entite          TEXT    NOT NULL,            -- ex. 'clients', 'commandes'
    entite_id       INTEGER,
    details         TEXT,
    cree_le         TEXT    NOT NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
    FOREIGN KEY (type_action_id) REFERENCES types_action(id)
);

-- ---------------------------------------------------------------------
-- 8. VUES (totaux calculés à un seul endroit)
-- ---------------------------------------------------------------------
CREATE VIEW vue_totaux_commandes AS
SELECT c.id AS commande_id,
       c.client_id,
       s.libelle AS statut,
       c.date_commande,
       c.supprime_le,
       COALESCE(SUM(l.quantite * l.prix_unitaire), 0) AS total
FROM commandes c
JOIN statuts_commande s ON s.id = c.statut_id
LEFT JOIN lignes_commande l ON l.commande_id = c.id
GROUP BY c.id, c.client_id, s.libelle, c.date_commande, c.supprime_le;

CREATE VIEW vue_top_produits AS
SELECT p.id, p.nom,
       SUM(l.quantite)                   AS quantite_vendue,
       SUM(l.quantite * l.prix_unitaire) AS chiffre_affaires
FROM lignes_commande l
JOIN commandes c         ON c.id = l.commande_id AND c.supprime_le IS NULL
JOIN statuts_commande s  ON s.id = c.statut_id AND s.libelle IN ('payee','livree')
JOIN produits p          ON p.id = l.produit_id
GROUP BY p.id, p.nom;

-- =====================================================================
-- DONNÉES DE RÉFÉRENCE
-- =====================================================================
INSERT INTO roles (libelle) VALUES
('utilisateur'), ('gestionnaire'), ('administrateur');

INSERT INTO langues (code, libelle) VALUES
('fr', 'Français'), ('en', 'English');

-- Comptes de démonstration (mot de passe : Passw0rd!)
INSERT INTO utilisateurs
    (nom, email, mot_de_passe_hash, role_id, langue_id,
     notifications, est_actif, email_verifie_le, tentatives_echec, bloque_jusqua, cree_le)
VALUES
    ('Administrateur', 'admin@papeterie.test',
     '$2y$12$dbN96Gjb7nODSNCuxRjSlOqjflr0Gq8nm7xkNZbxCFzPMfJiNxFOa',
     (SELECT id FROM roles WHERE libelle = 'administrateur'),
     (SELECT id FROM langues WHERE code = 'fr'),
     1, 1, '2026-01-01 00:00:00', 0, NULL, '2026-01-01 00:00:00'),
    ('Gestionnaire', 'gestion@papeterie.test',
     '$2y$12$dbN96Gjb7nODSNCuxRjSlOqjflr0Gq8nm7xkNZbxCFzPMfJiNxFOa',
     (SELECT id FROM roles WHERE libelle = 'gestionnaire'),
     (SELECT id FROM langues WHERE code = 'fr'),
     1, 1, '2026-01-01 00:00:00', 0, NULL, '2026-01-01 00:00:00'),
    ('Lala', 'lala@papeterie.test',
     '$2y$12$dbN96Gjb7nODSNCuxRjSlOqjflr0Gq8nm7xkNZbxCFzPMfJiNxFOa',
     (SELECT id FROM roles WHERE libelle = 'utilisateur'),
     (SELECT id FROM langues WHERE code = 'fr'),
     1, 1, '2026-01-01 00:00:00', 0, NULL, '2026-01-01 00:00:00'),
    ('Toky', 'toky@papeterie.test',
     '$2y$12$dbN96Gjb7nODSNCuxRjSlOqjflr0Gq8nm7xkNZbxCFzPMfJiNxFOa',
     (SELECT id FROM roles WHERE libelle = 'utilisateur'),
     (SELECT id FROM langues WHERE code = 'fr'),
     1, 1, '2026-01-01 00:00:00', 0, NULL, '2026-01-01 00:00:00');

INSERT INTO statuts_commande (libelle) VALUES
('en_attente'), ('payee'), ('livree'), ('annulee');

INSERT INTO types_action (libelle) VALUES
('creation'), ('modification'), ('suppression'),
('restauration'), ('connexion'), ('refus_acces');

INSERT INTO types_mouvement_stock (libelle) VALUES
('entree'), ('sortie'), ('ajustement'), ('vente'), ('annulation');
