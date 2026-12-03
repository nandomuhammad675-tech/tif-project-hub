-- Snapshot data klaim agar riwayat tidak berubah saat ketua/semester berubah.
-- Additive: tidak menghapus kolom atau data lama.
ALTER TABLE `project_claims`
  ADD COLUMN `claimed_target_type` varchar(20) DEFAULT NULL AFTER `claimed_semester_number`,
  ADD COLUMN `claimed_project_semester_id` int unsigned DEFAULT NULL AFTER `claimed_target_type`,
  ADD COLUMN `claimed_claimant_semester_id` int unsigned DEFAULT NULL AFTER `claimed_project_semester_id`,
  ADD COLUMN `claimed_leader_user_id` int unsigned DEFAULT NULL AFTER `claimed_claimant_semester_id`,
  ADD COLUMN `claimed_leader_name` varchar(100) DEFAULT NULL AFTER `claimed_leader_user_id`,
  ADD COLUMN `claimed_leader_semester_id` int unsigned DEFAULT NULL AFTER `claimed_leader_name`,
  ADD COLUMN `claimed_leader_semester_number` tinyint unsigned DEFAULT NULL AFTER `claimed_leader_semester_id`;

-- Backfill snapshot untuk klaim yang sudah ada. Nilai lama tidak diubah.
UPDATE `project_claims` pc
JOIN `projects` p ON p.id = pc.project_id
LEFT JOIN `project_groups` pg ON pg.id = pc.group_id
LEFT JOIN `users` leader ON leader.id = pg.leader_user_id
LEFT JOIN `semesters` leader_semester ON leader_semester.code = CONCAT('S', leader.semester)
LEFT JOIN `users` claimant ON claimant.id = pc.user_id
LEFT JOIN `semesters` claimant_semester ON claimant_semester.code = CONCAT('S', claimant.semester)
SET
  pc.claimed_target_type = CASE WHEN p.is_all_semesters = 1 THEN 'all_semesters' ELSE 'specific_semester' END,
  pc.claimed_project_semester_id = CASE WHEN p.is_all_semesters = 1 THEN NULL ELSE p.semester_id END,
  pc.claimed_claimant_semester_id = COALESCE(pc.claimed_claimant_semester_id, claimant_semester.id),
  pc.claimed_leader_user_id = COALESCE(pc.claimed_leader_user_id, pg.leader_user_id),
  pc.claimed_leader_name = COALESCE(pc.claimed_leader_name, leader.name),
  pc.claimed_leader_semester_id = COALESCE(pc.claimed_leader_semester_id, leader_semester.id),
  pc.claimed_leader_semester_number = COALESCE(pc.claimed_leader_semester_number, leader.semester);
