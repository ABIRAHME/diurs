-- Apply to an existing DIURS database to enable the public contact form and admin inbox.
USE diurs;

CREATE TABLE IF NOT EXISTS contact_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(254) NOT NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    ip_hash CHAR(64) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_contact_messages_created (created_at),
    KEY idx_contact_messages_ip (ip_hash, created_at)
) ENGINE=InnoDB;

ALTER TABLE contact_messages
    ADD COLUMN IF NOT EXISTS is_read TINYINT(1) NOT NULL DEFAULT 0 AFTER ip_hash,
    ADD COLUMN IF NOT EXISTS read_at DATETIME NULL AFTER is_read;
