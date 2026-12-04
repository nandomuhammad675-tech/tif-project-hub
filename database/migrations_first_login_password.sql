-- Track whether a student is still using the admin-issued NIM as the initial
-- password so the profile can show a non-blocking reminder to update it.

ALTER TABLE users
    ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER password;

INSERT IGNORE INTO schema_migrations (version)
VALUES ('20261202_first_login_password');
