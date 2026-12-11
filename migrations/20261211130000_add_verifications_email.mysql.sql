-- Vérification de l'adresse e-mail (MySQL).
-- Jeton haché, à usage unique ; email = adresse à prouver (actuelle ou en attente).

CREATE TABLE IF NOT EXISTS `verifications_email` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `utilisateur_id` INT UNSIGNED NOT NULL,
    `email`          VARCHAR(254) NOT NULL,
    `jeton_hash`     CHAR(64)     NOT NULL,
    `expire_le`      DATETIME     NOT NULL,
    `utilise_le`     DATETIME     NULL,
    `cree_le`        DATETIME     NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_verifications_email_jeton` (`jeton_hash`),
    KEY `idx_verifications_email_utilisateur` (`utilisateur_id`),
    CONSTRAINT `fk_verifications_email_utilisateur`
        FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Les comptes créés avant cette fonctionnalité sont considérés vérifiés :
-- les bloquer tous serait pire que leur faire confiance. Les nouvelles
-- inscriptions démarrent bien avec email_verifie_le = NULL.
UPDATE `utilisateurs` SET `email_verifie_le` = `cree_le` WHERE `email_verifie_le` IS NULL;
