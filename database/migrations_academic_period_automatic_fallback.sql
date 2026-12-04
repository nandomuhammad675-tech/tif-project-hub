-- Restore automatic academic-period fallback when no official calendar range
-- covers today's date. Official configured date ranges always take priority.
-- Run once after migrations_automatic_academic_calendar.sql.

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
VALUES ('20261203_academic_period_automatic_fallback');
