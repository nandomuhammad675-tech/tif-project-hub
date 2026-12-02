<?php

namespace App\Models;

use App\Core\Model;
use PDOException;

class Wishlist extends Model
{
    protected string $table = 'wishlists';

    /**
     * Show a shared group wishlist when the student has a group, otherwise
     * show only that student's personal wishlist.
     */
    public function getForUser(int $userId, int $groupId, int $semesterId = 0): array
    {
        $sql = "SELECT w.*,
                       p.title, p.slug, p.short_desc, p.description, p.thumbnail,
                       p.course_name, p.technologies, p.is_published,
                       COALESCE(p.is_claimable, 1) AS is_claimable,
                       p.semester_id, p.is_all_semesters,
                       c.name AS category_name, c.icon AS category_icon,
                       CASE WHEN p.is_all_semesters = 1 THEN 'Semua Semester' ELSE s.name END AS semester_name,
                       s.code AS semester_code,
                       (SELECT CASE WHEN pc.group_id IS NULL THEN 1 ELSE
                            (SELECT COUNT(*) FROM project_group_members gm WHERE gm.group_id = pc.group_id)
                        END
                        FROM project_claims pc
                        WHERE pc.project_id = p.id
                          AND pc.semester_id = CASE WHEN p.is_all_semesters = 1 THEN :semester_members ELSE p.semester_id END
                          AND pc.claimed_academic_year = (SELECT academic_year FROM current_academic_period LIMIT 1)
                          AND pc.claimed_term = (SELECT term FROM current_academic_period LIMIT 1)
                          AND pc.status = 'claimed'
                        LIMIT 1) AS member_count,
                       (SELECT u.name FROM project_claims pc
                          JOIN project_groups pg ON pg.id = pc.group_id
                          LEFT JOIN users u ON u.id = pg.leader_user_id
                         WHERE pc.project_id = p.id
                           AND pc.semester_id = CASE WHEN p.is_all_semesters = 1 THEN :semester_leader ELSE p.semester_id END
                           AND pc.claimed_academic_year = (SELECT academic_year FROM current_academic_period LIMIT 1)
                           AND pc.claimed_term = (SELECT term FROM current_academic_period LIMIT 1)
                           AND pc.status = 'claimed' LIMIT 1) AS leader_name,
                       (SELECT COUNT(*) FROM project_claims pc
                         WHERE pc.project_id = p.id
                           AND pc.semester_id = CASE WHEN p.is_all_semesters = 1 THEN :semester_claim ELSE p.semester_id END
                           AND pc.claimed_academic_year = (SELECT academic_year FROM current_academic_period LIMIT 1)
                           AND pc.claimed_term = (SELECT term FROM current_academic_period LIMIT 1)
                           AND pc.status = 'claimed') AS claim_count,
                       (SELECT COUNT(*) FROM project_claims pc
                         WHERE pc.project_id = p.id
                           AND pc.semester_id = CASE WHEN p.is_all_semesters = 1 THEN :semester_mine ELSE p.semester_id END
                           AND pc.claimed_academic_year = (SELECT academic_year FROM current_academic_period LIMIT 1)
                           AND pc.claimed_term = (SELECT term FROM current_academic_period LIMIT 1)
                           AND pc.status = 'claimed'
                           AND (pc.user_id = :owner_user_mine
                                OR (:owner_group_mine > 0 AND pc.group_id = :owner_group_mine_again))
                       ) AS claimed_by_me,
                       (SELECT pc.id FROM project_claims pc
                         WHERE pc.project_id = p.id
                           AND pc.semester_id = CASE WHEN p.is_all_semesters = 1 THEN :semester_ticket ELSE p.semester_id END
                           AND pc.claimed_academic_year = (SELECT academic_year FROM current_academic_period LIMIT 1)
                           AND pc.claimed_term = (SELECT term FROM current_academic_period LIMIT 1)
                           AND pc.status = 'claimed'
                           AND (pc.user_id = :owner_user_ticket
                                OR (:owner_group_ticket > 0 AND pc.group_id = :owner_group_ticket_again))
                         ORDER BY pc.id DESC LIMIT 1) AS my_claim_id
                FROM (
                    SELECT MIN(wi.id) AS id, wi.project_id, MAX(wi.created_at) AS created_at
                    FROM wishlists wi
                    WHERE (
                        (:group_scope = 1 AND (
                            wi.group_id = :wishlist_group
                            OR wi.user_id IN (
                                SELECT gm.student_user_id
                                FROM project_group_members gm
                                WHERE gm.group_id = :member_group
                            )
                        ))
                        OR (:personal_scope = 1 AND wi.user_id = :personal_user)
                    )
                    GROUP BY wi.project_id
                ) group_wishlist
                JOIN wishlists w ON w.id = group_wishlist.id
                JOIN projects p ON p.id = w.project_id
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN semesters s ON s.id = p.semester_id
                ORDER BY group_wishlist.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'semester_members' => $semesterId,
            'semester_leader' => $semesterId,
            'semester_claim' => $semesterId,
            'semester_mine' => $semesterId,
            'owner_user_mine' => $userId,
            'owner_group_mine' => $groupId,
            'owner_group_mine_again' => $groupId,
            'semester_ticket' => $semesterId,
            'owner_user_ticket' => $userId,
            'owner_group_ticket' => $groupId,
            'owner_group_ticket_again' => $groupId,
            'group_scope' => $groupId > 0 ? 1 : 0,
            'wishlist_group' => $groupId,
            'member_group' => $groupId,
            'personal_scope' => $groupId > 0 ? 0 : 1,
            'personal_user' => $userId,
        ]);
        return $stmt->fetchAll();
    }

    public function add(int $groupId, int $userId, int $projectId): bool
    {
        $this->db->beginTransaction();
        try {
            if ($groupId > 0) {
                $stmt = $this->db->prepare(
                    "SELECT pg.id FROM project_groups pg
                     JOIN project_group_members gm ON gm.group_id = pg.id
                     WHERE pg.id = ? AND gm.student_user_id = ? AND pg.status = 'active'
                     LIMIT 1 FOR UPDATE"
                );
                $stmt->execute([$groupId, $userId]);
                if (!$stmt->fetch()) {
                    $this->db->rollBack();
                    return false;
                }
            } else {
                $stmt = $this->db->prepare(
                    "SELECT id FROM users
                     WHERE id = ? AND role = 'mahasiswa' AND status = 'active'
                     LIMIT 1 FOR UPDATE"
                );
                $stmt->execute([$userId]);
                if (!$stmt->fetch()) {
                    $this->db->rollBack();
                    return false;
                }
            }

            if ($groupId > 0) {
                $stmt = $this->db->prepare(
                    'SELECT id FROM wishlists
                     WHERE project_id = ? AND (
                         group_id = ?
                         OR user_id IN (
                             SELECT student_user_id FROM project_group_members WHERE group_id = ?
                         )
                     )
                     LIMIT 1'
                );
                $stmt->execute([$projectId, $groupId, $groupId]);
            } else {
                $stmt = $this->db->prepare(
                    'SELECT id FROM wishlists WHERE project_id = ? AND user_id = ? LIMIT 1'
                );
                $stmt->execute([$projectId, $userId]);
            }
            if (!$stmt->fetch()) {
                $stmt = $this->db->prepare(
                    'INSERT INTO wishlists (user_id, group_id, project_id, created_at)
                     VALUES (?, ?, ?, NOW())'
                );
                $stmt->execute([$userId, $groupId > 0 ? $groupId : null, $projectId]);
            }
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function remove(int $groupId, int $userId, int $projectId): bool
    {
        if ($groupId <= 0) {
            $stmt = $this->db->prepare('DELETE FROM wishlists WHERE project_id = ? AND user_id = ?');
            return $stmt->execute([$projectId, $userId]);
        }

        $stmt = $this->db->prepare(
            'DELETE FROM wishlists
             WHERE project_id = ? AND (
                 group_id = ?
                 OR user_id IN (
                     SELECT student_user_id FROM project_group_members WHERE group_id = ?
                 )
             )'
        );
        return $stmt->execute([$projectId, $groupId, $groupId]);
    }

    public function isWishlisted(int $groupId, int $projectId, int $userId): bool
    {
        if ($groupId <= 0) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM wishlists WHERE project_id = ? AND user_id = ?');
            $stmt->execute([$projectId, $userId]);
            return (int) $stmt->fetchColumn() > 0;
        }

        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM wishlists
             WHERE project_id = ? AND (
                 group_id = ?
                 OR user_id IN (
                     SELECT student_user_id FROM project_group_members WHERE group_id = ?
                 )
             )'
        );
        $stmt->execute([$projectId, $groupId, $groupId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * @return int[]
     */
    public function getProjectIdsForUser(int $groupId, int $userId): array
    {
        if ($groupId <= 0) {
            $stmt = $this->db->prepare('SELECT DISTINCT project_id FROM wishlists WHERE user_id = ?');
            $stmt->execute([$userId]);
            return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
        }

        $stmt = $this->db->prepare(
            'SELECT DISTINCT project_id FROM wishlists
             WHERE group_id = ?
                OR user_id IN (
                    SELECT student_user_id FROM project_group_members WHERE group_id = ?
                )'
        );
        $stmt->execute([$groupId, $groupId]);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }
}
