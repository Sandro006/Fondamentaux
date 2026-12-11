-- Mot de passe oublié : limitation des demandes (SQLite).
-- Seuls des hachages sont stockés : la table ne révèle ni e-mail ni IP.

CREATE TABLE IF NOT EXISTS demandes_reinitialisation (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    email_hash TEXT    NOT NULL,
    ip_hash    TEXT    NOT NULL,
    cree_le    TEXT    NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_demandes_reinitialisation_email
    ON demandes_reinitialisation(email_hash, cree_le);

CREATE INDEX IF NOT EXISTS idx_demandes_reinitialisation_ip
    ON demandes_reinitialisation(ip_hash, cree_le);

CREATE INDEX IF NOT EXISTS idx_reinitialisations_mdp_utilisateur
    ON reinitialisations_mdp(utilisateur_id);
