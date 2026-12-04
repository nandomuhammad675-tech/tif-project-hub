<?php

namespace App\Models;

use App\Core\Model;
use PDOException;

/**
 * User Model
 * 
 * Menangani data pengguna (mahasiswa & admin).
 */
class User extends Model
{
    protected string $table = 'users';

    /**
     * Cari user berdasarkan email
     */
    public function findByEmail(string $email): ?array
    {
        return $this->findBy('email', $email);
    }

    /**
     * Cari user berdasarkan NIM
     */
    public function findByNim(string $nim): ?array
    {
        return $this->findBy('nim', $nim);
    }

    /**
     * Kumpulan NIM dan email yang sudah terdaftar, untuk validasi impor massal.
     *
     * @return array{nim: array<string,bool>, email: array<string,bool>}
     */
    public function identitySets(): array
    {
        $nim = [];
        $email = [];
        $rows = $this->db->query('SELECT nim, email FROM users')->fetchAll();
        foreach ($rows as $row) {
            if ($row['nim'] !== null && (string) $row['nim'] !== '') {
                $nim[strtoupper((string) $row['nim'])] = true;
            }
            if ($row['email'] !== null && (string) $row['email'] !== '') {
                $email[strtolower((string) $row['email'])] = true;
            }
        }
        return ['nim' => $nim, 'email' => $email];
    }

    /**
     * Verifikasi password
     */
    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Hash password
     */
    public function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    /**
     * Buat user baru (dengan hash password otomatis)
     */
    public function createUser(array $data): int
    {
        if (isset($data['password'])) {
            $data['password'] = $this->hashPassword($data['password']);
        }
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');

        return $this->create($data);
    }

    public function createManagedStudent(array $data): array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO users
                    (nim, name, email, password, role, class, golongan, semester, admission_year,
                     entry_term, program, status, academic_status, must_change_password,
                     created_at, updated_at)
                 VALUES (?, ?, ?, ?, 'mahasiswa', ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())"
            );
            $stmt->execute([
                $data['nim'],
                $data['name'],
                $data['email'],
                $this->hashPassword($data['nim']),
                $data['class'],
                $data['golongan'] ?? null,
                $data['semester'],
                $data['admission_year'],
                $data['entry_term'] ?? 'Ganjil',
                $data['program'],
                $data['status'],
                $data['academic_status'],
            ]);
            $id = (int) $this->db->lastInsertId();
            $this->db->commit();
            return ['id' => $id];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Buat banyak mahasiswa sekaligus dalam satu transaksi.
     * Dipakai oleh impor Excel agar tidak ada akun setengah jadi.
     */
    public function createManagedStudentsBatch(array $rows): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO users
                    (nim, name, email, password, role, class, golongan, semester, admission_year,
                     entry_term, program, status, academic_status, must_change_password,
                     created_at, updated_at)
                 VALUES (?, ?, ?, ?, 'mahasiswa', ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())"
            );

            $inserted = 0;
            foreach ($rows as $data) {
                $stmt->execute([
                    $data['nim'],
                    $data['name'],
                    $data['email'],
                    $this->hashPassword($data['nim']),
                    $data['class'] ?? null,
                    $data['golongan'] ?? null,
                    $data['semester'] ?? null,
                    $data['admission_year'],
                    $data['entry_term'] ?? 'Ganjil',
                    $data['program'],
                    $data['status'] ?? 'active',
                    $data['academic_status'] ?? 'aktif',
                ]);
                $inserted++;
            }

            $this->db->commit();
            return $inserted;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function updateManagedStudent(int $id, array $data): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE users
                 SET nim = ?, name = ?, email = ?, class = ?, golongan = ?, semester = ?, admission_year = ?,
                     entry_term = ?, program = ?, status = ?, academic_status = ?, updated_at = NOW()
                 WHERE id = ? AND role = 'mahasiswa'"
            );
            $updated = $stmt->execute([
                $data['nim'],
                $data['name'],
                $data['email'],
                $data['class'],
                $data['golongan'] ?? null,
                $data['semester'],
                $data['admission_year'],
                $data['entry_term'],
                $data['program'],
                $data['status'],
                $data['academic_status'],
                $id,
            ]);

            if ($data['status'] !== 'active' || $data['academic_status'] !== 'aktif') {
                $this->db->prepare(
                    "UPDATE group_invitations
                     SET status = 'cancelled', resolved_at = NOW()
                     WHERE invitee_user_id = ? AND status = 'pending'"
                )->execute([$id]);
            }

            $this->db->commit();
            return $updated;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function resetManagedStudentPassword(int $id): bool
    {
        $student = $this->find($id);
        if (!$student || ($student['role'] ?? '') !== 'mahasiswa') {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE users
             SET password = ?, must_change_password = 1, updated_at = NOW()
             WHERE id = ? AND role = 'mahasiswa'"
        );
        return $stmt->execute([$this->hashPassword((string) $student['nim']), $id])
            && $stmt->rowCount() === 1;
    }

    /**
     * Ubah status akun mahasiswa secara atomik (hanya baris dengan role = 'mahasiswa').
     * Bila dinonaktifkan, undangan kelompok yang masih pending ikut dibatalkan.
     */
    public function setStudentAccountStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['active', 'inactive'], true)) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $check = $this->db->prepare("SELECT id FROM users WHERE id = ? AND role = 'mahasiswa' FOR UPDATE");
            $check->execute([$id]);
            if (!$check->fetch()) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                "UPDATE users SET status = ?, updated_at = NOW() WHERE id = ? AND role = 'mahasiswa'"
            );
            $stmt->execute([$status, $id]);

            if ($status !== 'active') {
                $this->db->prepare(
                    "UPDATE group_invitations
                     SET status = 'cancelled', resolved_at = NOW()
                     WHERE invitee_user_id = ? AND status = 'pending'"
                )->execute([$id]);
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function updateStudentPassword(int $id, string $password): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE users
             SET password = ?, must_change_password = 0, updated_at = NOW()
             WHERE id = ? AND role = 'mahasiswa'"
        );
        return $stmt->execute([$this->hashPassword($password), $id]);
    }

    /**
     * Ambil semua mahasiswa aktif
     */
    /**
     * Cari mahasiswa aktif yang belum punya proyek (untuk menambah anggota kelompok)
     */
    public function searchAvailableStudents(string $q, int $limit = 8): array
    {
        $like = '%' . addcslashes($q, '\\%_') . '%';
        $stmt = $this->db->prepare(
            "SELECT id, nim, name, class FROM users
             WHERE role = 'mahasiswa' AND status = 'active' AND academic_status = 'aktif'
               AND NOT EXISTS (
                   SELECT 1 FROM project_members pm
                   WHERE pm.user_id = users.id AND pm.removed_at IS NULL
               )
               AND NOT EXISTS (
                   SELECT 1
                   FROM project_group_members gm
                   JOIN project_groups pg ON pg.id = gm.group_id
                   WHERE gm.student_user_id = users.id AND pg.status = 'active'
               )
               AND (name LIKE ? OR nim LIKE ?)
             ORDER BY name ASC
             LIMIT " . (int) $limit
        );
        $stmt->execute([$like, $like]);
        return $stmt->fetchAll();
    }

    public function getStudents(): array
    {
        $period = Semester::currentPeriod();
        $stmt = $this->db->prepare(
            "SELECT u.id, u.nim, u.name, u.email, u.class, u.semester, u.status, u.avatar,
                    u.admission_year, u.entry_term, u.program, u.academic_status, u.created_at
             FROM users u
             WHERE role = 'mahasiswa' 
             ORDER BY u.name ASC"
        );
        $stmt->execute();
        $students = $stmt->fetchAll();
        foreach ($students as &$student) {
            $student['computed_semester'] = null;

            if (empty($student['admission_year'])) {
                $student['semester_label'] = 'Perlu dilengkapi Admin';
                continue;
            }
            if (($period['status'] ?? '') !== 'active') {
                $student['semester_label'] = 'Kalender akademik belum diatur';
                continue;
            }

            $number = Semester::numberForAdmission(
                (int) $student['admission_year'],
                (string) ($student['entry_term'] ?: 'Ganjil'),
                (string) $period['academic_year'],
                (string) $period['term']
            );
            $student['computed_semester'] = $number !== null && $number <= 8 ? $number : null;
            $student['semester_label'] = $number === null
                ? 'Belum Memulai'
                : ($number > 8 ? 'Di atas semester 8' : 'Semester ' . $number);
        }
        unset($student);
        return $students;
    }

    /**
     * Hitung total mahasiswa
     */
    /**
     * Jumlah mahasiswa yang sudah tergabung di suatu proyek
     */
    public function countStudentsWithProject(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(DISTINCT pm.user_id)
             FROM project_members pm
             JOIN users u ON u.id = pm.user_id
             WHERE u.role = 'mahasiswa' AND pm.removed_at IS NULL"
        )->fetchColumn();
    }

    public function getRecentStudents(int $limit = 5): array
    {
        return $this->db->query(
            "SELECT u.id, u.name, u.nim, u.class, u.semester, u.avatar, u.created_at,
                    (SELECT COUNT(*) FROM project_members pm                     WHERE pm.user_id = u.id AND pm.removed_at IS NULL) AS has_project
             FROM users u
             WHERE u.role = 'mahasiswa'
             ORDER BY u.created_at DESC, u.id DESC
             LIMIT " . (int) $limit
        )->fetchAll();
    }

    public function countStudents(): int
    {
        return $this->count("role = 'mahasiswa'");
    }
}
