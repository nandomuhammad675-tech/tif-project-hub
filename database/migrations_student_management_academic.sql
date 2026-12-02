-- Add admin-managed student cohort and academic-period data.
-- Back up the database before applying. This migration does not delete or reset rows.
-- Run once, after the existing Project War/group migrations.
--
-- Preflight: each query must return zero rows before adding period uniqueness.
-- Resolve conflicts without deleting history.
-- SELECT user_id,
--        CASE WHEN MONTH(claimed_at) >= 8 THEN YEAR(claimed_at) ELSE YEAR(claimed_at) - 1 END AS start_year,
--        CASE WHEN MONTH(claimed_at) IN (1, 8, 9, 10, 11, 12) THEN 'Ganjil' ELSE 'Genap' END AS term,
--        COUNT(*)
-- FROM project_claims
-- GROUP BY user_id, start_year, term
-- HAVING COUNT(*) > 1;
-- SELECT project_id,
--        CASE WHEN MONTH(claimed_at) >= 8 THEN YEAR(claimed_at) ELSE YEAR(claimed_at) - 1 END AS start_year,
--        CASE WHEN MONTH(claimed_at) IN (1, 8, 9, 10, 11, 12) THEN 'Ganjil' ELSE 'Genap' END AS term,
--        COUNT(*)
-- FROM project_claims
-- GROUP BY project_id, start_year, term
-- HAVING COUNT(*) > 1;
-- SELECT group_id,
--        CASE WHEN MONTH(claimed_at) >= 8 THEN YEAR(claimed_at) ELSE YEAR(claimed_at) - 1 END AS start_year,
--        CASE WHEN MONTH(claimed_at) IN (1, 8, 9, 10, 11, 12) THEN 'Ganjil' ELSE 'Genap' END AS term,
--        COUNT(*)
-- FROM project_claims
-- WHERE group_id IS NOT NULL
-- GROUP BY group_id, start_year, term
-- HAVING COUNT(*) > 1;

ALTER TABLE users
    ADD COLUMN admission_year SMALLINT UNSIGNED DEFAULT NULL AFTER class,
    ADD COLUMN entry_term ENUM('Ganjil','Genap') DEFAULT NULL AFTER admission_year,
    ADD COLUMN program VARCHAR(150) DEFAULT NULL AFTER entry_term,
    ADD COLUMN academic_status ENUM(
        'aktif',
        'tidak_aktif',
        'mengundurkan_diri',
        'belum_membayar_ukt'
    ) NOT NULL DEFAULT 'aktif' AFTER status,
    ADD KEY idx_users_admission_year (admission_year),
    ADD KEY idx_users_academic_status (academic_status);

ALTER TABLE project_claims
    ADD COLUMN claimed_academic_year VARCHAR(9) DEFAULT NULL AFTER semester_id,
    ADD COLUMN claimed_term ENUM('Ganjil','Genap') DEFAULT NULL AFTER claimed_academic_year,
    ADD COLUMN claimed_semester_number TINYINT UNSIGNED DEFAULT NULL AFTER claimed_term,
    ADD COLUMN claimed_student_name VARCHAR(100) DEFAULT NULL AFTER claimed_semester_number,
    ADD COLUMN claimed_student_nim VARCHAR(20) DEFAULT NULL AFTER claimed_student_name,
    ADD COLUMN claimed_project_title VARCHAR(200) DEFAULT NULL AFTER claimed_student_nim,
    ADD COLUMN claimed_group_name VARCHAR(150) DEFAULT NULL AFTER claimed_project_title;

UPDATE project_claims pc
JOIN semesters s ON s.id = pc.semester_id
JOIN users u ON u.id = pc.user_id
JOIN projects p ON p.id = pc.project_id
LEFT JOIN project_groups pg ON pg.id = pc.group_id
SET pc.claimed_academic_year = CASE
        WHEN MONTH(pc.claimed_at) >= 8
            THEN CONCAT(YEAR(pc.claimed_at), '/', YEAR(pc.claimed_at) + 1)
        ELSE CONCAT(YEAR(pc.claimed_at) - 1, '/', YEAR(pc.claimed_at))
    END,
    pc.claimed_term = CASE
        WHEN MONTH(pc.claimed_at) IN (1, 8, 9, 10, 11, 12) THEN 'Ganjil'
        ELSE 'Genap'
    END,
    pc.claimed_semester_number = CAST(SUBSTRING(s.code, 2) AS UNSIGNED),
    pc.claimed_student_name = u.name,
    pc.claimed_student_nim = u.nim,
    pc.claimed_project_title = p.title,
    pc.claimed_group_name = pg.name
WHERE pc.claimed_academic_year IS NULL;

-- A project's semester number is a curriculum level, not an academic period.
-- Enforce one active-period owner using the recorded academic year and term.
ALTER TABLE project_claims
    DROP INDEX uq_project_semester,
    DROP INDEX uq_claim_user_semester,
    DROP INDEX uq_claim_group_semester,
    ADD UNIQUE KEY uq_project_claim_period (project_id, claimed_academic_year, claimed_term),
    ADD UNIQUE KEY uq_user_claim_period (user_id, claimed_academic_year, claimed_term),
    ADD UNIQUE KEY uq_group_claim_period (group_id, claimed_academic_year, claimed_term);

CREATE TABLE academic_period_settings (
    id TINYINT UNSIGNED NOT NULL,
    academic_year VARCHAR(9) NOT NULL,
    term ENUM('Ganjil','Genap') NOT NULL,
    starts_on DATE DEFAULT NULL,
    ends_on DATE DEFAULT NULL,
    updated_by INT UNSIGNED DEFAULT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT chk_single_academic_period CHECK (id = 1),
    CONSTRAINT fk_academic_period_updated_by
        FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS schema_migrations (
    version VARCHAR(120) NOT NULL,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO schema_migrations (version)
VALUES ('20261202_student_management_academic');
