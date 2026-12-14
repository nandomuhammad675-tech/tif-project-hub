<?php

namespace App\Controllers\Api;

use App\Models\Notification;

/**
 * Notification API Controller untuk aplikasi mobile TIF Hub.
 * Menggunakan tabel & model `notifications` yang sama persis dengan versi web
 * agar notifikasi Project War, proyek baru, klaim, wishlist, pelanggaran, dan kelompok selalu sinkron.
 */
class NotificationController extends ApiController
{
    private ?Notification $notificationModel = null;

    private function notificationModel(): Notification
    {
        return $this->notificationModel ??= new Notification();
    }

    /**
     * GET /api.php/notifications?page=1&limit=20
     */
    public function index(): never
    {
        $user = $this->requireAuth();
        $userId = (int) $user['id'];
        $isStudent = ($user['role'] ?? '') === 'mahasiswa';

        $model = $this->notificationModel();
        if ($isStudent) {
            $model->syncWarNotificationForStudent($userId);
        }

        $page = max(1, $this->queryInt('page', 1));
        $perPage = max(1, min(50, $this->queryInt('limit', 20)));
        $offset = ($page - 1) * $perPage;

        $rows = $model->getForUser($userId, $perPage, $offset);
        $total = $model->count('user_id = ?', [$userId]);
        $unreadCount = $model->getUnreadCount($userId);
        $totalPages = max(1, (int) ceil($total / $perPage));

        $items = array_map(function (array $row): array {
            $createdAt = isset($row['created_at']) ? (string) $row['created_at'] : null;
            return [
                'id'                   => (int) $row['id'],
                'type'                 => (string) ($row['type'] ?? 'info'),
                'title'                => (string) ($row['title'] ?? ''),
                'message'              => (string) ($row['message'] ?? ''),
                'reference_id'         => isset($row['reference_id']) && $row['reference_id'] !== '' ? (string) $row['reference_id'] : null,
                'url'                  => $this->safeInternalUrl($row['url'] ?? null),
                'is_read'              => !empty($row['is_read']),
                'created_at'           => $createdAt,
                'created_at_formatted' => $createdAt ? time_ago($createdAt) : null,
                'read_at'              => isset($row['read_at']) && $row['read_at'] !== '' ? (string) $row['read_at'] : null,
            ];
        }, $rows);

        $this->ok([
            'unread_count'  => $unreadCount,
            'notifications' => $items,
            'meta'          => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => $totalPages,
            ],
        ], 'Notifikasi dimuat.');
    }

    /**
     * POST /api.php/notifications/{id}/read
     */
    public function markAsRead(string $id): never
    {
        $user = $this->requireAuth();
        $userId = (int) $user['id'];
        if (!ctype_digit($id)) {
            $this->error('ID notifikasi tidak valid.', 422);
        }
        $notificationId = (int) $id;

        if ($notificationId <= 0) {
            $this->error('ID notifikasi tidak valid.', 422);
        }

        $model = $this->notificationModel();
        $existing = $model->find($notificationId);
        if (!$existing || (int) ($existing['user_id'] ?? 0) !== $userId) {
            $this->error('Notifikasi tidak ditemukan.', 404);
        }

        $model->markAsRead($notificationId, $userId);

        $this->ok([
            'notification_id' => $notificationId,
            'unread_count'    => $model->getUnreadCount($userId),
            'url'             => $this->safeInternalUrl($existing['url'] ?? null),
        ], 'Notifikasi ditandai sudah dibaca.');
    }

    /**
     * POST /api.php/notifications/read-all
     */
    public function markAllAsRead(): never
    {
        $user = $this->requireAuth();
        $userId = (int) $user['id'];

        $model = $this->notificationModel();
        $model->markAllAsRead($userId);

        $this->ok([
            'unread_count' => 0,
        ], 'Semua notifikasi ditandai sudah dibaca.');
    }

    private function safeInternalUrl(?string $url): ?string
    {
        $clean = trim((string) $url);
        if ($clean === '' || !str_starts_with($clean, '/') || str_starts_with($clean, '//') || preg_match('/[\r\n]/', $clean)) {
            return null;
        }
        return $clean;
    }
}
