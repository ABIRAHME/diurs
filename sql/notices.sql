-- Notice publishing and optional links to existing DIURS forms.
CREATE TABLE IF NOT EXISTS notices (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(180) NOT NULL,
    slug VARCHAR(180) NOT NULL,
    content_html MEDIUMTEXT NOT NULL,
    button_label VARCHAR(80) NULL,
    button_url VARCHAR(2048) NULL,
    form_id BIGINT UNSIGNED NULL,
    status ENUM('draft', 'published', 'unpublished') NOT NULL DEFAULT 'draft',
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    published_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_notices_slug (slug),
    KEY idx_notices_status_published (status, published_at),
    KEY idx_notices_form (form_id),
    CONSTRAINT fk_notices_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_notices_form FOREIGN KEY (form_id) REFERENCES forms(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
