-- Individual accounts, group invitations, manual chair, and integrity pact.
-- Additive and safe: existing users, members, claims, and projects are preserved.
-- MySQL commits DDL implicitly.

ALTER TABLE project_groups
    ADD COLUMN created_by_user_id INT UNSIGNED DEFAULT NULL AFTER manager_user_id,
    ADD COLUMN leader_user_id INT UNSIGNED DEFAULT NULL AFTER created_by_user_id,
    ADD KEY idx_project_groups_leader (leader_user_id),
    ADD CONSTRAINT fk_project_groups_leader
        FOREIGN KEY (leader_user_id) REFERENCES users (id) ON DELETE SET NULL;

UPDATE project_groups pg
JOIN users u ON u.id = pg.account_user_id
SET pg.created_by_user_id = pg.account_user_id
WHERE pg.created_by_user_id IS NULL;

-- Existing role/leader data is not assumed to be an explicit decision.
UPDATE project_groups pg
SET pg.leader_user_id = NULL;

CREATE TABLE IF NOT EXISTS group_invitations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    group_id INT UNSIGNED NOT NULL,
    invitee_user_id INT UNSIGNED NOT NULL,
    inviter_user_id INT UNSIGNED NOT NULL,
    status ENUM('pending','accepted','rejected','cancelled') NOT NULL DEFAULT 'pending',
    invited_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_group_invitations_invitee_status (invitee_user_id, status),
    KEY idx_group_invitations_group_status (group_id, status),
    CONSTRAINT fk_group_invitations_group
        FOREIGN KEY (group_id) REFERENCES project_groups (id) ON DELETE CASCADE,
    CONSTRAINT fk_group_invitations_invitee
        FOREIGN KEY (invitee_user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_group_invitations_inviter
        FOREIGN KEY (inviter_user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS integrity_documents (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL DEFAULT 'Pakta Integritas Project War',
    description TEXT DEFAULT NULL,
    filename VARCHAR(255) DEFAULT NULL,
    original_name VARCHAR(255) DEFAULT NULL,
    mime_type VARCHAR(100) DEFAULT NULL,
    file_size INT UNSIGNED DEFAULT NULL,
    status ENUM('draft','published') NOT NULL DEFAULT 'draft',
    uploaded_by INT UNSIGNED DEFAULT NULL,
    published_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_integrity_documents_status (status),
    CONSTRAINT fk_integrity_documents_user
        FOREIGN KEY (uploaded_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS schema_migrations (
    version VARCHAR(120) NOT NULL,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO schema_migrations (version)
VALUES ('20261201_individual_group_invitations');
