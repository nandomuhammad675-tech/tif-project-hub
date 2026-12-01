<?php

namespace App\Models;

use App\Core\Model;
use PDOException;

class Wishlist extends Model
{
    protected string $table = 'wishlists';

    /**
     * Merge all legacy member saves into one deduplicated group wishlist.
     * Existing rows are retained; duplicate historic saves are not deleted.
     */
    public function getByGroup(int $groupId, int $semesterId = 0): array
    {
        $sql = "SELECT w.*,
                       p.title, p.slug, p.short_desc, p.description, p.thumbnail,
                       p.course_name, p.technologies, p.is_published,
                       c.name AS category_name, c.icon AS category_icon,
                       CASE WHEN p.is_all_semesters = 1 THEN 'Semua Semester' ELSE s.name END AS semester_name,
                       s.code AS semester_code,
                       (SELECT COUNT(*) FROM project_members pm WHERE pm.project_id = p.id) AS member_count,
                       (SELECT u.name FROM project_groups pg
                          JOIN users u ON u.id = pg.manager_user_id
                         WHERE pg.id = :leader_group LIMIT 1) AS leader_name,
                       (SELECT COUNT(*) FROM project_claims pc
                         WHERE pc.project_id = p.id AND pc.semester_id = :semester_claim
                           AND pc.status = 'claimed') AS claim_count,
                       (SELECT COUNT(*) FROM project_claims pc
                         WHERE pc.project_id = p.id AND pc.semester_id = :semester_mine
                           AND pc.status = 'claimed' AND pc.group_id = :owner_group) AS claimed_by_me,
                       (SELECT pc.id FROM project_claims pc
                         WHERE pc.project_id = p.id AND pc.semester_id = :semester_ticket
                           AND pc.status = 'claimed' AND pc.group_id = :ticket_group
                         ORDER BY pc.id DESC LIMIT 1) AS my_claim_id
                FROM (
                    SELECT MIN(wi.id) AS id, wi.project_id, MAX(wi.created_at) AS created_at
                    FROM wishlists wi
                    WHERE wi.group_id = :group_id
                       OR wi.user_id IN (
                           SELECT gm.student_user_id
                           FROM project_group_members gm
                           WHERE gm.group_id = :member_group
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
            'leader_group' => $groupId,
            'semester_claim' => $semesterId,
            'semester_mine' => $semesterId,
            'owner_group' => $groupId,
            'semester_ticket' => $semesterId,
            'ticket_group' => $groupId,
            'group_id' => $groupId,
            'member_group' => $groupId,
        ]);
        return $stmt->fetchAll();
    }

    public function add(int $groupId, int $userId, int $projectId): bool
    {
        $this->db->beginTransaction();
        try {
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
            if (!$stmt->fetch()) {
                $stmt = $this->db->prepare(
                    'INSERT INTO wishlists (user_id, group_id, project_id, created_at)
                     VALUES (?, ?, ?, NOW())'
                );
                $stmt->execute([$userId, $groupId, $projectId]);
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

    public function remove(int $groupId, int $projectId): bool
    {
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

    public function isWishlisted(int $groupId, int $projectId): bool
    {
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
    public function getProjectIdsByGroup(int $groupId): array
    {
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
