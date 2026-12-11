-- Mot de passe oublié : limitation des demandes (MySQL).
-- Seuls des hachages sont stockés : la table ne révèle ni e-mail ni IP.

CREATE TABLE IF NOT EXISTS `demandes_reinitialisation` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email_hash` CHAR(64)     NOT NULL,
    `ip_hash`    CHAR(64)     NOT NULL,
    `cree_le`    DATETIME     NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_demandes_reinitialisation_email` (`email_hash`, `cree_le`),
    KEY `idx_demandes_reinitialisation_ip` (`ip_hash`, `cree_le`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
