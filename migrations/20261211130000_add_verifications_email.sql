-- Vérification de l'adresse e-mail (SQLite).
-- Jeton haché, à usage unique ; email = adresse à prouver (actuelle ou en attente).

CREATE TABLE IF NOT EXISTS verifications_email (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    email          TEXT    NOT NULL,
    jeton_hash     TEXT    NOT NULL UNIQUE,
    expire_le      TEXT    NOT NULL,
    utilise_le     TEXT,
    cree_le        TEXT    NOT NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_verifications_email_utilisateur
    ON verifications_email(utilisateur_id);

-- Les comptes créés avant cette fonctionnalité sont considérés vérifiés :
-- les bloquer tous serait pire que leur faire confiance. Les nouvelles
-- inscriptions démarrent bien avec email_verifie_le = NULL.
UPDATE utilisateurs SET email_verifie_le = cree_le WHERE email_verifie_le IS NULL;
