CREATE TABLE IF NOT EXISTS journal_audit (
    id_audit INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_utilisateur INT UNSIGNED DEFAULT NULL,
    action VARCHAR(80) NOT NULL,
    description VARCHAR(500) NOT NULL,
    cible_type VARCHAR(60) DEFAULT NULL,
    cible_id INT UNSIGNED DEFAULT NULL,
    adresse_ip VARCHAR(45) NOT NULL DEFAULT '',
    agent VARCHAR(255) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_audit),
    KEY idx_audit_date (created_at),
    CONSTRAINT fk_audit_user FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
