USE safezone_db;

ALTER TABLE reports
    ADD COLUMN province VARCHAR(100) DEFAULT NULL AFTER location_label,
    ADD COLUMN regency VARCHAR(100) DEFAULT NULL AFTER province,
    ADD COLUMN district VARCHAR(100) DEFAULT NULL AFTER regency,
    ADD COLUMN village VARCHAR(100) DEFAULT NULL AFTER district,
    ADD COLUMN administrative_label VARCHAR(255) DEFAULT NULL AFTER village;
