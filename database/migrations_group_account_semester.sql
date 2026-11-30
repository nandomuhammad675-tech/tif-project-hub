-- One-time, additive migration for shared group accounts and group-owned data.
-- Required: take a fresh backup and run the preflight queries below first.
-- This migration does not delete users, projects, claims, wishlist rows, or tickets.
-- MySQL commits DDL implicitly, so do not wrap this migration in a transaction.
--
-- Preflight: all counts must be zero before continuing.
-- SELECT COUNT(*) FROM (
--   SELECT pm.user_id FROM project_members pm
--   JOIN project_claims pc ON pc.project_id=pm.project_id AND pc.status='claimed'
--   GROUP BY pm.user_id HAVING COUNT(DISTINCT pc.user_id)>1
-- ) conflicting_claimed_rosters;
-- SELECT COUNT(*) FROM (
--   SELECT user_id,semester_id FROM project_claims
--   GROUP BY user_id,semester_id HAVING COUNT(*)>1
-- ) duplicate_account_semesters;
-- SELECT COUNT(*) FROM (
--   SELECT project_id,semester_id FROM project_claims
--   GROUP BY project_id,semester_id HAVING COUNT(*)>1
-- ) duplicate_project_semesters;
--
-- Application migration state is recorded in schema_migrations after successful
-- execution. If this file fails partway, inspect information_schema and resume
-- manually; do not blindly rerun its ALTER TABLE statements.

CREATE TABLE project_groups (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    account_user_id INT UNSIGNED NOT NULL,
    manager_user_id INT UNSIGNED NOT NULL,
    active_project_id INT UNSIGNED DEFAULT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_project_groups_account (account_user_id),
    KEY idx_project_groups_manager (manager_user_id),
    KEY idx_project_groups_project (active_project_id),
    CONSTRAINT fk_project_groups_account FOREIGN KEY (account_user_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_project_groups_manager FOREIGN KEY (manager_user_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_project_groups_project FOREIGN KEY (active_project_id) REFERENCES projects (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE project_group_members (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    group_id INT UNSIGNED NOT NULL,
    student_user_id INT UNSIGNED NOT NULL,
    role_in_group ENUM('Pengelola','Anggota') NOT NULL DEFAULT 'Anggota',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_project_group_member (group_id, student_user_id),
    UNIQUE KEY uq_student_single_group (student_user_id),
    KEY idx_project_group_members_group (group_id),
    CONSTRAINT fk_project_group_members_group FOREIGN KEY (group_id) REFERENCES project_groups (id) ON DELETE RESTRICT,
    CONSTRAINT fk_project_group_members_student FOREIGN KEY (student_user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE project_claims
    ADD COLUMN group_id INT UNSIGNED DEFAULT NULL AFTER user_id,
    ADD UNIQUE KEY uq_claim_group_semester (group_id, semester_id),
    ADD KEY idx_project_claims_group (group_id),
    ADD CONSTRAINT fk_project_claims_group FOREIGN KEY (group_id) REFERENCES project_groups (id) ON DELETE RESTRICT;

ALTER TABLE wishlists
    ADD COLUMN group_id INT UNSIGNED DEFAULT NULL AFTER user_id,
    ADD KEY idx_wishlists_group (group_id),
    ADD CONSTRAINT fk_wishlists_group FOREIGN KEY (group_id) REFERENCES project_groups (id) ON DELETE RESTRICT;

ALTER TABLE claim_violations
    ADD COLUMN group_id INT UNSIGNED DEFAULT NULL AFTER user_id,
    ADD KEY idx_claim_violations_group (group_id),
    ADD CONSTRAINT fk_claim_violations_group FOREIGN KEY (group_id) REFERENCES project_groups (id) ON DELETE RESTRICT;

ALTER TABLE tickets
    ADD COLUMN group_id INT UNSIGNED DEFAULT NULL AFTER user_id,
    ADD KEY idx_tickets_group (group_id),
    ADD CONSTRAINT fk_tickets_group FOREIGN KEY (group_id) REFERENCES project_groups (id) ON DELETE RESTRICT;

CREATE TABLE schema_migrations (
    version VARCHAR(120) NOT NULL,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- One group per account that already owns claims, wishlist rows, violations, or tickets.
-- Current claimed-project rosters are mapped to the account that owns their claim.
INSERT INTO project_groups (name, account_user_id, manager_user_id, active_project_id)
SELECT CONCAT('Kelompok ', u.name), u.id, u.id,
       MAX(CASE WHEN pc.semester_id = ws.active_semester_id THEN pc.project_id ELSE NULL END)
FROM users u
LEFT JOIN project_claims pc ON pc.user_id = u.id
LEFT JOIN war_settings ws ON ws.id = (SELECT MIN(id) FROM war_settings)
WHERE u.role = 'mahasiswa'
  AND (
      pc.id IS NOT NULL
      OR EXISTS (SELECT 1 FROM wishlists w WHERE w.user_id = u.id)
      OR EXISTS (SELECT 1 FROM tickets t WHERE t.user_id = u.id)
      OR EXISTS (SELECT 1 FROM claim_violations cv WHERE cv.user_id = u.id)
  )
  AND NOT EXISTS (
      SELECT 1
      FROM project_members pm
      JOIN project_claims owner_claim ON owner_claim.project_id = pm.project_id
           AND owner_claim.status = 'claimed'
      WHERE pm.user_id = u.id AND owner_claim.user_id <> u.id
  )
GROUP BY u.id, u.name;

-- Add account holders as their own group manager/identity when not already
-- present as a member of another account's claimed project.
INSERT IGNORE INTO project_group_members (group_id, student_user_id, role_in_group)
SELECT pg.id, pg.account_user_id, 'Pengelola'
FROM project_groups pg;

-- Preserve the existing roster of each claimed project as group identities.
INSERT IGNORE INTO project_group_members (group_id, student_user_id, role_in_group)
SELECT pg.id, pm.user_id,
       CASE WHEN pm.role_in_project = 'Ketua' THEN 'Pengelola' ELSE 'Anggota' END
FROM project_members pm
JOIN project_claims pc ON pc.project_id = pm.project_id AND pc.status = 'claimed'
JOIN project_groups pg ON pg.account_user_id = pc.user_id;

UPDATE project_claims pc
JOIN project_groups pg ON pg.account_user_id = pc.user_id
SET pc.group_id = pg.id;

UPDATE wishlists w
JOIN project_group_members gm ON gm.student_user_id = w.user_id
SET w.group_id = gm.group_id;

UPDATE claim_violations cv
JOIN project_group_members gm ON gm.student_user_id = cv.user_id
SET cv.group_id = gm.group_id;

UPDATE tickets t
JOIN project_group_members gm ON gm.student_user_id = t.user_id
SET t.group_id = gm.group_id;

INSERT INTO schema_migrations (version) VALUES ('20261130_group_account_semester');
