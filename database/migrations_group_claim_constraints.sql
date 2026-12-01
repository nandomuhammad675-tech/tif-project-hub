-- Remove legacy one-user-per-semester constraint.
-- Group ownership is now enforced by uq_claim_group_semester.
-- Project ownership remains enforced by uq_project_semester.

ALTER TABLE project_claims
    DROP INDEX uq_user_semester;
