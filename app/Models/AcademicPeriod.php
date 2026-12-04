<?php

namespace App\Models;

use App\Core\Model;
use DomainException;
use LogicException;
use RuntimeException;

class AcademicPeriod extends Model
{
    protected string $table = 'academic_period_calendar';

    public function current(): ?array
    {
        $today = (string) $this->db->query(
            'SELECT DATE(UTC_TIMESTAMP() + INTERVAL 7 HOUR)'
        )->fetchColumn();

        try {
            $period = $this->periodForDate($today);
        } catch (\Throwable $e) {
            // A missing/unavailable calendar table must not disable the
            // automatic semester behavior that existed before this feature.
            error_log('[AcademicPeriod::current] Calendar lookup failed: ' . $e->getMessage());
            $period = null;
        }

        if ($period !== null) {
            $period['source'] = 'calendar';
            try {
                $this->synchronizeCurrentPeriod($period, $today);
            } catch (\Throwable $e) {
                // Use the configured official period even if the optional
                // cache table is missing or cannot be synchronized yet.
                error_log('[AcademicPeriod::current] Period cache sync failed: ' . $e->getMessage());
                try {
                    $this->synchronizeStudentSemesters($period);
                } catch (\Throwable $syncError) {
                    error_log('[AcademicPeriod::current] Student semester sync failed: ' . $syncError->getMessage());
                }
            }
            return $period;
        }

        $fallback = Semester::automaticPeriodForDate(
            new \DateTimeImmutable($today . ' 12:00:00', new \DateTimeZone('Asia/Jakarta'))
        );
        $this->synchronizeFallbackPeriod($fallback, $today);
        return $fallback;
    }

    public function periodForDate(string $date): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id AS calendar_id, academic_year, term, starts_on, ends_on
             FROM academic_period_calendar
             WHERE starts_on <= ? AND ends_on >= ?
             ORDER BY starts_on ASC, id ASC'
        );
        $stmt->execute([$date, $date]);
        $periods = $stmt->fetchAll();
        if (count($periods) > 1) {
            throw new LogicException('Rentang kalender akademik aktif saling bertumpuk.');
        }

        return $periods[0] ?? null;
    }

    public function calendarEntries(): array
    {
        return $this->db->query(
            'SELECT id, academic_year, term, starts_on, ends_on, updated_at
             FROM academic_period_calendar
             ORDER BY starts_on DESC, term ASC'
        )->fetchAll();
    }

    public function findCalendarEntry(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, academic_year, term, starts_on, ends_on
             FROM academic_period_calendar
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $entry = $stmt->fetch();
        return $entry ?: null;
    }

    public function saveCalendarEntry(array $data, int $adminId, ?int $id = null): void
    {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }

        try {
            if ($id !== null) {
                $stmt = $this->db->prepare(
                    'SELECT id FROM academic_period_calendar WHERE id = ? FOR UPDATE'
                );
                $stmt->execute([$id]);
                if (!$stmt->fetch()) {
                    throw new \OutOfBoundsException('Jadwal kalender akademik tidak ditemukan.');
                }
            }

            $stmt = $this->db->prepare(
                'SELECT id
                 FROM academic_period_calendar
                 WHERE id <> ?
                   AND ((academic_year = ? AND term = ?)
                        OR (starts_on <= ? AND ends_on >= ?))
                 LIMIT 1
                 FOR UPDATE'
            );
            $stmt->execute([
                $id ?? 0,
                $data['academic_year'],
                $data['term'],
                $data['ends_on'],
                $data['starts_on'],
            ]);
            if ($stmt->fetch()) {
                throw new DomainException(
                    'Jadwal tersebut bertabrakan dengan periode yang sudah tersimpan.'
                );
            }

            if ($id === null) {
                $stmt = $this->db->prepare(
                    'INSERT INTO academic_period_calendar
                        (academic_year, term, starts_on, ends_on, updated_by)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $data['academic_year'],
                    $data['term'],
                    $data['starts_on'],
                    $data['ends_on'],
                    $adminId,
                ]);
            } else {
                $stmt = $this->db->prepare(
                    'UPDATE academic_period_calendar
                     SET academic_year = ?, term = ?, starts_on = ?, ends_on = ?,
                         updated_by = ?, updated_at = NOW()
                     WHERE id = ?'
                );
                $stmt->execute([
                    $data['academic_year'],
                    $data['term'],
                    $data['starts_on'],
                    $data['ends_on'],
                    $adminId,
                    $id,
                ]);
            }

            if ($ownsTransaction) {
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        if ($ownsTransaction) {
            $this->current();
        }
    }

    /**
     * Keep the legacy derived users.semester value synchronized while the
     * official calendar has no date range covering today. The state row is
     * marked as having no official period, but the derived semester is NOT
     * cleared; it is calculated from the fallback period instead.
     */
    private function synchronizeFallbackPeriod(array $period, string $today): void
    {
        try {
            $cached = $this->db->query(
                'SELECT * FROM active_academic_period_state WHERE id = 1'
            )->fetch();
        } catch (\Throwable $e) {
            error_log('[AcademicPeriod::synchronizeFallbackPeriod] State lookup failed: ' . $e->getMessage());
            try {
                $this->synchronizeStudentSemesters($period);
            } catch (\Throwable $syncError) {
                error_log('[AcademicPeriod::synchronizeFallbackPeriod] Student sync failed: ' . $syncError->getMessage());
            }
            return;
        }

        if ($cached
            && (int) ($cached['is_active'] ?? 0) === 0
            && (string) ($cached['no_period_checked_on'] ?? '') === $today
            && (string) ($cached['academic_year'] ?? '') === (string) $period['academic_year']
            && (string) ($cached['term'] ?? '') === (string) $period['term']
            && ($cached['starts_on'] ?? null) === null
            && ($cached['ends_on'] ?? null) === null) {
            return;
        }

        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }

        try {
            if ($cached) {
                $this->db->query(
                    'SELECT id FROM active_academic_period_state WHERE id = 1 FOR UPDATE'
                )->fetch();
                $this->db->prepare(
                    'UPDATE active_academic_period_state
                     SET calendar_id = NULL, academic_year = ?, term = ?,
                         starts_on = NULL, ends_on = NULL, is_active = 0,
                         no_period_checked_on = ?, updated_at = NOW()
                     WHERE id = 1'
                )->execute([$period['academic_year'], $period['term'], $today]);
            }

            $this->synchronizeStudentSemesters($period);

            if ($ownsTransaction) {
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[AcademicPeriod::synchronizeFallbackPeriod] ' . $e->getMessage());

            // Preserve automatic semester calculation even if the optional
            // active-period cache table is unavailable or outdated.
            try {
                $this->synchronizeStudentSemesters($period);
            } catch (\Throwable $syncError) {
                error_log('[AcademicPeriod::synchronizeFallbackPeriod] Student sync failed: ' . $syncError->getMessage());
            }
        }
    }

    private function synchronizeCurrentPeriod(?array $period, string $today): void
    {
        $cached = $this->db->query(
            'SELECT * FROM active_academic_period_state WHERE id = 1'
        )->fetch();
        if (!$cached) {
            throw new RuntimeException('Cache periode akademik belum dimigrasikan.');
        }

        if ($period === null) {
            if ((int) $cached['is_active'] === 0
                && ($cached['no_period_checked_on'] ?? null) === $today) {
                return;
            }
        } elseif (!$this->periodStateChanged($cached, $period)) {
            return;
        }

        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->query(
                'SELECT * FROM active_academic_period_state WHERE id = 1 FOR UPDATE'
            );
            $cached = $stmt->fetch();
            if (!$cached) {
                throw new RuntimeException('Cache periode akademik belum dimigrasikan.');
            }

            if ($period === null) {
                if ((int) $cached['is_active'] === 1
                    || ($cached['no_period_checked_on'] ?? null) !== $today) {
                    $this->db->prepare(
                        'UPDATE active_academic_period_state
                         SET is_active = 0, calendar_id = NULL, no_period_checked_on = ?,
                             updated_at = NOW()
                         WHERE id = 1'
                    )->execute([$today]);
                }
            } else {
                if ($this->periodStateChanged($cached, $period)) {
                    $this->db->prepare(
                        'UPDATE active_academic_period_state
                         SET calendar_id = ?, academic_year = ?, term = ?, starts_on = ?, ends_on = ?,
                             is_active = 1, no_period_checked_on = NULL, updated_at = NOW()
                         WHERE id = 1'
                    )->execute([
                        $period['calendar_id'],
                        $period['academic_year'],
                        $period['term'],
                        $period['starts_on'],
                        $period['ends_on'],
                    ]);
                }
            }

            $this->synchronizeStudentSemesters($period);

            if ($ownsTransaction) {
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** Update the cached users.semester field only when the active calendar changes. */
    private function synchronizeStudentSemesters(?array $period): void
    {
        $students = $this->db->query(
            "SELECT id, admission_year, COALESCE(entry_term, 'Ganjil') AS entry_term
             FROM users WHERE role = 'mahasiswa'"
        )->fetchAll();
        $update = $this->db->prepare(
            "UPDATE users SET semester = ? WHERE id = ? AND role = 'mahasiswa' AND NOT (semester <=> ?)"
        );

        foreach ($students as $student) {
            $semesterNumber = null;
            if ($period !== null && !empty($student['admission_year'])) {
                $calculated = Semester::numberForAdmission(
                    (int) $student['admission_year'],
                    (string) $student['entry_term'],
                    (string) $period['academic_year'],
                    (string) $period['term']
                );
                $semesterNumber = ($calculated !== null && $calculated <= 8) ? $calculated : null;
            }

            $update->execute([$semesterNumber, (int) $student['id'], $semesterNumber]);
        }
    }

    private function periodStateChanged(array $cached, array $period): bool
    {
        return (int) $cached['is_active'] !== 1
            || (int) ($cached['calendar_id'] ?? 0) !== (int) $period['calendar_id']
            || (string) ($cached['academic_year'] ?? '') !== (string) $period['academic_year']
            || (string) ($cached['term'] ?? '') !== (string) $period['term']
            || (string) ($cached['starts_on'] ?? '') !== (string) $period['starts_on']
            || (string) ($cached['ends_on'] ?? '') !== (string) $period['ends_on'];
    }

}
