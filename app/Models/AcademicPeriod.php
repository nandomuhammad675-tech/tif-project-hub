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
        $period = $this->periodForDate($today);
        $this->synchronizeCurrentPeriod($period, $today);
        return $period;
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
