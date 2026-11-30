-- Add roster-only members without creating authentication accounts.
-- Take a fresh backup before running. This migration preserves existing rows.
-- Preflight: duplicate NIMs and unmapped claimed-project members must be zero.
-- SELECT COUNT(*) FROM (
--   SELECT nim FROM users WHERE nim IS NOT NULL GROUP BY nim HAVING COUNT(*) > 1
-- ) duplicate_user_nims;
-- SELECT COUNT(*) FROM (
--   SELECT pc.project_id, gm.id
--   FROM project_members pm
--   JOIN project_claims pc ON pc.project_id = pm.project_id AND pc.status = 'claimed'
--   JOIN project_group_members gm ON gm.group_id = pc.group_id AND gm.student_user_id = pm.user_id
--   GROUP BY pc.project_id, gm.id HAVING COUNT(*) > 1
-- ) duplicate_project_group_members;

ALTER TABLE project_group_members
    MODIFY student_user_id INT UNSIGNED DEFAULT NULL,
    ADD COLUMN member_name VARCHAR(100) DEFAULT NULL AFTER student_user_id,
    ADD COLUMN member_nim VARCHAR(20) DEFAULT NULL AFTER member_name,
    ADD COLUMN member_class VARCHAR(20) DEFAULT NULL AFTER member_nim,
    ADD UNIQUE KEY uq_project_group_member_nim (member_nim);

UPDATE project_group_members gm
JOIN users u ON u.id = gm.student_user_id
SET gm.member_name = u.name,
    gm.member_nim = u.nim,
    gm.member_class = u.class;

ALTER TABLE project_members
    MODIFY user_id INT UNSIGNED DEFAULT NULL,
    ADD COLUMN group_member_id INT UNSIGNED DEFAULT NULL AFTER user_id,
    ADD COLUMN member_name VARCHAR(100) DEFAULT NULL AFTER group_member_id,
    ADD COLUMN member_nim VARCHAR(20) DEFAULT NULL AFTER member_name,
    ADD COLUMN member_class VARCHAR(20) DEFAULT NULL AFTER member_nim,
    ADD COLUMN removed_at DATETIME DEFAULT NULL AFTER member_class,
    ADD UNIQUE KEY uq_project_group_member (project_id, group_member_id),
    ADD KEY idx_project_members_group_member (group_member_id),
    ADD CONSTRAINT fk_project_members_group_member
        FOREIGN KEY (group_member_id) REFERENCES project_group_members (id) ON DELETE SET NULL;

UPDATE project_members pm
JOIN project_claims pc ON pc.project_id = pm.project_id AND pc.status = 'claimed'
JOIN project_group_members gm
    ON gm.group_id = pc.group_id AND gm.student_user_id = pm.user_id
JOIN users u ON u.id = pm.user_id
SET pm.group_member_id = gm.id,
    pm.member_name = u.name,
    pm.member_nim = u.nim,
    pm.member_class = u.class
WHERE pm.group_member_id IS NULL;

INSERT INTO schema_migrations (version)
VALUES ('20261130_manual_group_members');
