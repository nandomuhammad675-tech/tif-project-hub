-- Add group semester identity and preserve one claim per student and semester
-- while allowing project_claims.group_id to remain NULL until linked.
-- Back up the database before running this additive migration.
--
-- Preflight checks must return zero:
-- SELECT COUNT(*) FROM (
--   SELECT user_id, semester_id FROM project_claims
--   GROUP BY user_id, semester_id HAVING COUNT(*) > 1
-- ) duplicate_student_semester_claims;
-- SELECT COUNT(*) FROM project_groups pg
-- LEFT JOIN users u ON u.id = pg.account_user_id
-- LEFT JOIN semesters s ON s.code = CONCAT('S', u.semester)
-- WHERE s.id IS NULL;
-- SELECT COUNT(*) FROM project_group_members gm
-- JOIN project_groups pg ON pg.id = gm.group_id
-- JOIN users owner ON owner.id = pg.account_user_id
-- JOIN users member ON member.id = gm.student_user_id
-- WHERE owner.semester <> member.semester;
-- Resolve any existing mismatches before continuing; this migration preserves rows.

ALTER TABLE project_groups
    ADD COLUMN semester_id INT UNSIGNED DEFAULT NULL AFTER name,
    ADD KEY idx_project_groups_semester (semester_id),
    ADD CONSTRAINT fk_project_groups_semester
        FOREIGN KEY (semester_id) REFERENCES semesters (id) ON DELETE RESTRICT;

UPDATE project_groups pg
JOIN users owner ON owner.id = pg.account_user_id
JOIN semesters s ON s.code = CONCAT('S', owner.semester)
SET pg.semester_id = s.id;

ALTER TABLE project_claims
    ADD UNIQUE KEY uq_claim_user_semester (user_id, semester_id);

INSERT IGNORE INTO schema_migrations (version)
VALUES ('20261202_individual_claims_group_semester');
