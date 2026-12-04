-- Store official academic date ranges by year and term.
-- No existing student, claim, ticket, project, or academic settings rows are deleted.

ALTER TABLE users
    MODIFY COLUMN entry_term ENUM('Ganjil','Genap') NULL DEFAULT 'Ganjil'
    AFTER admission_year;

CREATE TABLE academic_period_calendar (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    academic_year VARCHAR(9) NOT NULL,
    term ENUM('Ganjil','Genap') NOT NULL,
    starts_on DATE NOT NULL,
    ends_on DATE NOT NULL,
    updated_by INT UNSIGNED DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_academic_calendar_year_term (academic_year, term),
    KEY idx_academic_calendar_dates (starts_on, ends_on),
    CONSTRAINT chk_academic_calendar_date_range CHECK (ends_on >= starts_on),
    CONSTRAINT fk_academic_calendar_updated_by
        FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE active_academic_period_state (
    id TINYINT UNSIGNED NOT NULL,
    calendar_id INT UNSIGNED DEFAULT NULL,
    academic_year VARCHAR(9) DEFAULT NULL,
    term ENUM('Ganjil','Genap') DEFAULT NULL,
    starts_on DATE DEFAULT NULL,
    ends_on DATE DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 0,
    no_period_checked_on DATE DEFAULT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT chk_single_active_academic_period CHECK (id = 1),
    CONSTRAINT fk_active_academic_calendar
        FOREIGN KEY (calendar_id) REFERENCES academic_period_calendar (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO active_academic_period_state (id, is_active)
VALUES (1, 0);

CREATE OR REPLACE SQL SECURITY INVOKER VIEW current_academic_period AS
SELECT
    p.calendar_id,
    COALESCE(
        p.academic_year,
        CASE
            WHEN MONTH(DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR)) <= 7
                THEN CONCAT(
                    YEAR(DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR)) - 1,
                    '/',
                    YEAR(DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR))
                )
            ELSE CONCAT(
                YEAR(DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR)),
                '/',
                YEAR(DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR)) + 1
            )
        END
    ) AS academic_year,
    COALESCE(
        p.term,
        CASE
            WHEN MONTH(DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR)) <= 7 THEN 'Genap'
            ELSE 'Ganjil'
        END
    ) AS term,
    p.starts_on,
    p.ends_on
FROM (SELECT 1 AS singleton) AS fallback_source
LEFT JOIN (
    SELECT id AS calendar_id, academic_year, term, starts_on, ends_on
    FROM academic_period_calendar
    WHERE DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR) BETWEEN starts_on AND ends_on
    ORDER BY starts_on DESC, id DESC
    LIMIT 1
) AS p ON 1 = 1;

INSERT IGNORE INTO schema_migrations (version)
VALUES ('20261202_automatic_academic_calendar');
