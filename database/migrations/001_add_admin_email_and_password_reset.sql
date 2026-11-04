ALTER TABLE usuario_admin
    ADD COLUMN email VARCHAR(254) NULL AFTER cpf;

CREATE INDEX idx_usuario_admin_email ON usuario_admin (email);

CREATE TABLE password_resets (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_password_resets_token_hash (token_hash),
    KEY idx_password_resets_usuario_id (usuario_id),
    KEY idx_password_resets_expiration (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
