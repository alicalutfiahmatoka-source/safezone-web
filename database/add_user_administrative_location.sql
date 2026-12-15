USE safezone_db;

ALTER TABLE users
    ADD COLUMN province_id VARCHAR(10) DEFAULT NULL AFTER role,
    ADD COLUMN province_name VARCHAR(100) DEFAULT NULL AFTER province_id,
    ADD COLUMN regency_id VARCHAR(10) DEFAULT NULL AFTER province_name,
    ADD COLUMN regency_name VARCHAR(100) DEFAULT NULL AFTER regency_id,
    ADD COLUMN district_id VARCHAR(10) DEFAULT NULL AFTER regency_name,
    ADD COLUMN district_name VARCHAR(100) DEFAULT NULL AFTER district_id,
    ADD COLUMN village_id VARCHAR(20) DEFAULT NULL AFTER district_name,
    ADD COLUMN village_name VARCHAR(100) DEFAULT NULL AFTER village_id;
