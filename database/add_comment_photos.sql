USE safezone_db;

ALTER TABLE report_comments
    ADD COLUMN photo_path VARCHAR(255) DEFAULT NULL AFTER body;
