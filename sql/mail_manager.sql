-- Import into the existing DIURS database selected in phpMyAdmin.
CREATE TABLE IF NOT EXISTS mail_campaigns (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    request_token CHAR(32) CHARACTER SET ascii NOT NULL UNIQUE,
    source ENUM('students','forms','contacts') NOT NULL,
    source_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    field_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    source_label VARCHAR(255) NOT NULL,
    subject VARCHAR(180) NOT NULL,
    body_html MEDIUMTEXT NOT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_mail_campaign_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mail_deliveries (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    campaign_id BIGINT UNSIGNED NOT NULL,
    batch_token CHAR(32) CHARACTER SET ascii NOT NULL,
    recipient_id BIGINT UNSIGNED NOT NULL,
    email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
    recipient_name VARCHAR(180) NOT NULL,
    queued_by BIGINT UNSIGNED NOT NULL,
    consent_confirmed TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('queued','sending','retry','sent','failed','uncertain') NOT NULL DEFAULT 'queued',
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    available_at DATETIME NOT NULL,
    attempted_at DATETIME NULL,
    sent_at DATETIME NULL,
    last_error VARCHAR(255) NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY uq_mail_campaign_email (campaign_id,email),
    KEY idx_mail_batch (campaign_id,batch_token),
    KEY idx_mail_recipient (campaign_id,recipient_id),
    KEY idx_mail_work (status,available_at,id),
    KEY idx_mail_attempted (attempted_at),
    CONSTRAINT fk_mail_delivery_campaign FOREIGN KEY (campaign_id) REFERENCES mail_campaigns(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mail_send_attempts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    delivery_id BIGINT UNSIGNED NOT NULL,
    attempted_at DATETIME NOT NULL,
    KEY idx_mail_rate (attempted_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mail_worker_health (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    checked_at DATETIME NOT NULL,
    last_error VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
