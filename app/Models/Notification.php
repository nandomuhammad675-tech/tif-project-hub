<?php

namespace App\Models;

use App\Core\Model;
use PDOException;

class Notification extends Model
{
    protected string $table = 'notifications';

    public function createNotification(int $userId, string $type, string $title, string $message, ?string $referenceId = null, ?string $url = null): int
    {
        if ($userId <= 0 || trim($type) === '' || trim($title) === '') {
            return 0;
        }

        try {
            return $this->create([
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'reference_id' => $referenceId,
                'url' => $url,
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (PDOException $e) {
            error_log('[Notification::createNotification] ' . $e->getMessage());
            return 0;
        }
    }

    public function createUnique(int $userId, string $type, string $title, string $message, string $referenceId, ?string $url = null): int
    {
        if ($userId <= 0 || trim($type) === '' || trim($title) === '' || trim($referenceId) === '') {
            return 0;
        }

        try {
            $check = $this->db->prepare(
                "SELECT id FROM notifications WHERE user_id = ? AND type = ? AND reference_id = ? LIMIT 1"
            );
            $check->execute([$userId, $type, $referenceId]);
            if ($check->fetchColumn()) {
                return 0;
            }
            return $this->createNotification($userId, $type, $title, $message, $referenceId, $url);
        } catch (PDOException $e) {
            error_log('[Notification::createUnique] ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Kirim notifikasi massal ke seluruh mahasiswa aktif (bukan admin).
     * Bila $referenceId diisi, otomatis mencegah duplikat per mahasiswa.
     */
    public function notifyActiveStudents(string $type, string $title, string $message, ?string $referenceId = null, ?string $url = null): int
    {
        if (trim($type) === '' || trim($title) === '') {
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        try {
            if ($referenceId !== null && trim($referenceId) !== '') {
                $stmt = $this->db->prepare(
                    "INSERT INTO notifications (user_id, type, title, message, reference_id, url, is_read, created_at)
                     SELECT u.id, ?, ?, ?, ?, ?, 0, ?
                     FROM users u
                     WHERE u.role = 'mahasiswa' AND u.status = 'active'
                       AND NOT EXISTS (
                           SELECT 1 FROM notifications n
                           WHERE n.user_id = u.id AND n.type = ? AND n.reference_id = ?
                       )"
                );
                $stmt->execute([$type, $title, $message, $referenceId, $url, $now, $type, $referenceId]);
            } else {
                $stmt = $this->db->prepare(
                    "INSERT INTO notifications (user_id, type, title, message, reference_id, url, is_read, created_at)
                     SELECT u.id, ?, ?, ?, NULL, ?, 0, ?
                     FROM users u
                     WHERE u.role = 'mahasiswa' AND u.status = 'active'"
                );
                $stmt->execute([$type, $title, $message, $url, $now]);
            }
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log('[Notification::notifyActiveStudents] ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Buat payload notifikasi Project War yang konsisten untuk broadcast & sinkronisasi otomatis.
     *
     * @return array{type:string,title:string,message:string,ref:string,url:string}|null
     */
    public static function buildWarPayload(?array $war, string $status): ?array
    {
        if (!$war) {
            return null;
        }
        $semId = (int) ($war['active_semester_id'] ?? 0);
        $semName = trim((string) ($war['semester_name'] ?? ''));
        $startsAt = (string) ($war['starts_at'] ?? '');
        $endsAt = (string) ($war['ends_at'] ?? '');
        $sig = substr(sha1($semId . '|' . $startsAt . '|' . $endsAt), 0, 16);

        if ($status === 'active') {
            $labelSem = $semName !== '' ? ' untuk ' . $semName : '';
            $deadline = $endsAt !== '' ? ' Segera pilih dan klaim proyek incaranmu sebelum ' . format_datetime($endsAt) . '.' : ' Segera pilih dan klaim proyek incaranmu sekarang!';
            return [
                'type' => 'war_started',
                'title' => 'Project War Sudah Dimulai!',
                'message' => 'Sesi Project War' . $labelSem . ' sedang berlangsung!' . $deadline,
                'ref' => 'war_start_' . $sig,
                'url' => '/claims/select',
            ];
        }

        if ($status === 'scheduled') {
            $labelSem = $semName !== '' ? ' (' . $semName . ')' : '';
            $startTxt = $startsAt !== '' ? format_datetime($startsAt) : 'segera';
            $endTxt = $endsAt !== '' ? ' s/d ' . format_datetime($endsAt) : '';
            return [
                'type' => 'war_scheduled',
                'title' => 'Jadwal Project War Diumumkan',
                'message' => 'Project War' . $labelSem . ' dijadwalkan mulai ' . $startTxt . $endTxt . '. Siapkan wishlist proyek incaranmu!',
                'ref' => 'war_sched_' . $sig,
                'url' => '/',
            ];
        }

        return null;
    }

    /**
     * Pastikan mahasiswa mendapat notifikasi saat Project War terjadwal otomatis mulai
     * (atau ketika mahasiswa baru membuka halaman saat war sudah berlangsung).
     */
    public function syncWarNotificationForStudent(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }
        try {
            $warModel = new WarSetting();
            $war = $warModel->current();
            if (!$war) {
                return;
            }
            $status = $warModel->statusLabel($war);
            $payload = self::buildWarPayload($war, $status);
            if (!$payload) {
                return;
            }
            $this->createUnique(
                $userId,
                $payload['type'],
                $payload['title'],
                $payload['message'],
                $payload['ref'],
                $payload['url']
            );
        } catch (\Throwable $e) {
            error_log('[Notification::syncWarNotificationForStudent] ' . $e->getMessage());
        }
    }

    public function getUnreadCount(int $userId): int
    {
        return $this->count('user_id = ? AND is_read = 0', [$userId]);
    }

    public function getForUser(int $userId, int $limit = 15, int $offset = 0): array
    {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $stmt = $this->db->prepare(
            "SELECT * FROM notifications
             WHERE user_id = ?
             ORDER BY created_at DESC, id DESC
             LIMIT " . $limit . " OFFSET " . $offset
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function markAsRead(int $notificationId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE notifications
             SET is_read = 1, read_at = NOW()
             WHERE id = ? AND user_id = ? AND is_read = 0"
        );
        return $stmt->execute([$notificationId, $userId]);
    }

    public function markAllAsRead(int $userId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE notifications
             SET is_read = 1, read_at = NOW()
             WHERE user_id = ? AND is_read = 0"
        );
        return $stmt->execute([$userId]);
    }
}
