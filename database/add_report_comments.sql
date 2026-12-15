USE safezone_db;

CREATE TABLE IF NOT EXISTS report_comments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    body TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    moderated_by BIGINT UNSIGNED DEFAULT NULL,
    moderated_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_report_comments_report
        FOREIGN KEY (report_id) REFERENCES reports (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_report_comments_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_report_comments_moderator
        FOREIGN KEY (moderated_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_report_comments_report_status_created (report_id, status, created_at),
    INDEX idx_report_comments_status_created (status, created_at)
) ENGINE=InnoDB;
