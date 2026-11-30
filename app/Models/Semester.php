<?php

namespace App\Models;

use App\Core\Model;

class Semester extends Model
{
    protected string $table = 'semesters';

    public function allOrdered(): array
    {
        return $this->db->query(
            "SELECT * FROM {$this->table} WHERE code IN ('S1', 'S2', 'S3', 'S4', 'S5') ORDER BY id ASC"
        )->fetchAll();
    }

    public function isValidId(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM {$this->table} WHERE id = ? AND code IN ('S1', 'S2', 'S3', 'S4', 'S5')"
        );
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
