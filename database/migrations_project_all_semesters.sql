-- Add an explicit project-wide semester option without changing existing assignments.
ALTER TABLE `projects`
  ADD COLUMN `is_all_semesters` tinyint(1) NOT NULL DEFAULT 0 AFTER `semester_id`;
