<?php

namespace App\Models;

use App\Core\Model;

class Semester extends Model
{
    protected string $table = 'semesters';

    public function allOrdered(): array
    {
        return $this->db->query(
            "SELECT * FROM {$this->table} WHERE code IN ('S1', 'S2', 'S3', 'S4', 'S5', 'S6', 'S7', 'S8') ORDER BY id ASC"
        )->fetchAll();
    }

    public function isValidId(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM {$this->table} WHERE id = ? AND code IN ('S1', 'S2', 'S3', 'S4', 'S5', 'S6', 'S7', 'S8')"
        );

        $stmt->execute([$id]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function forStudent(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT admission_year, entry_term
             FROM users
             WHERE id = ? AND role = 'mahasiswa'
             LIMIT 1"
        );

        $stmt->execute([$userId]);
        $student = $stmt->fetch();

        if (!$student) {
            return null;
        }

        if (empty($student['admission_year'])) {
            return [
                'id' => null,
                'number' => null,
                'name' => 'Angkatan belum dilengkapi',
                'code' => null,
                'status' => 'cohort_incomplete',
            ];
        }

        // Ambil periode akademik otomatis berdasarkan tanggal server.
        $period = self::currentPeriod();

        $number = self::numberForAdmission(
            (int) $student['admission_year'],
            (string) ($student['entry_term'] ?: 'Ganjil'),
            (string) $period['academic_year'],
            (string) $period['term']
        );

        if ($number === null) {
            return [
                'id' => null,
                'number' => null,
                'name' => 'Belum Memulai',
                'code' => null,
                'status' => 'not_started',
                'academic_year' => $period['academic_year'],
                'term' => $period['term'],
            ];
        }

        if ($number > 8) {
            return [
                'id' => null,
                'number' => $number,
                'name' => 'Di atas semester 8',
                'code' => null,
                'status' => 'beyond_program',
                'academic_year' => $period['academic_year'],
                'term' => $period['term'],
            ];
        }

        $semester = $this->findByCode($number);

        return $semester ? array_merge($semester, [
            'number' => $number,
            'status' => 'active',
            'academic_year' => $period['academic_year'],
            'term' => $period['term'],
        ]) : null;
    }

    /**
     * Menentukan periode akademik secara otomatis
     * berdasarkan tanggal server Asia/Jakarta.
     *
     * Januari - Juli  : Genap tahun akademik sebelumnya.
     * Agustus - Desember : Ganjil tahun akademik berjalan.
     *
     * Tidak memerlukan konfigurasi kalender manual.
     */
    public static function currentPeriod(?\DateTimeImmutable $date = null): array
    {
        $timezone = new \DateTimeZone('Asia/Jakarta');

        $effectiveDate = ($date ?? new \DateTimeImmutable('now', $timezone))
            ->setTimezone($timezone);

        return self::automaticPeriodForDate($effectiveDate);
    }

    /**
     * Perhitungan periode akademik otomatis.
     */
    public static function automaticPeriodForDate(
        \DateTimeImmutable $date
    ): array {
        $timezone = new \DateTimeZone('Asia/Jakarta');

        $date = $date->setTimezone($timezone);

        $year = (int) $date->format('Y');
        $month = (int) $date->format('n');

        if ($month <= 7) {
            // Januari sampai Juli = Genap.
            $startYear = $year - 1;
            $term = 'Genap';
        } else {
            // Agustus sampai Desember = Ganjil.
            $startYear = $year;
            $term = 'Ganjil';
        }

        return [
            'academic_year' => $startYear . '/' . ($startYear + 1),
            'term' => $term,
            'starts_on' => '',
            'ends_on' => '',
            'calendar_id' => null,
            'status' => 'active',
            'source' => 'automatic_fallback',
        ];
    }

    /**
     * Menghitung semester mahasiswa berdasarkan angkatan
     * dan semester awal masuk.
     */
    public static function numberForAdmission(
        int $admissionYear,
        string $entryTerm,
        string $activeAcademicYear,
        string $activeTerm
    ): ?int {
        if (
            !preg_match('/^(\d{4})\/(\d{4})$/', $activeAcademicYear, $matches)
            || (int) $matches[2] !== (int) $matches[1] + 1
            || !in_array($entryTerm, ['Ganjil', 'Genap'], true)
            || !in_array($activeTerm, ['Ganjil', 'Genap'], true)
        ) {
            return null;
        }

        $entryIndex = $admissionYear * 2
            + ($entryTerm === 'Genap' ? 1 : 0);

        $activeIndex = (int) $matches[1] * 2
            + ($activeTerm === 'Genap' ? 1 : 0);

        $number = $activeIndex - $entryIndex + 1;

        return $number < 1 ? null : $number;
    }

    /**
     * Mengambil data master semester berdasarkan kode S1-S8.
     */
    private function findByCode(int $number): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id, name, code
             FROM {$this->table}
             WHERE code = ?
             AND code IN ('S1', 'S2', 'S3', 'S4', 'S5', 'S6', 'S7', 'S8')
             LIMIT 1"
        );

        $stmt->execute(['S' . $number]);

        $semester = $stmt->fetch();

        return $semester ?: null;
    }
}
