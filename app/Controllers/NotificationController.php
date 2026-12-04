<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\Notification;

class NotificationController extends Controller
{
    private Notification $notificationModel;

    public function __construct()
    {
        $this->notificationModel = new Notification();
    }

    public function index(): void
    {
        Auth::requireStudent();
        $userId = (int) Auth::id();
        $this->notificationModel->syncWarNotificationForStudent($userId);
        $page = max(1, (int) $this->query('page', 1));
        $perPage = 15;
        $offset = ($page - 1) * $perPage;

        $notifications = $this->notificationModel->getForUser($userId, $perPage, $offset);
        $total = $this->notificationModel->count('user_id = ?', [$userId]);
        $totalPages = max(1, (int) ceil($total / $perPage));

        $this->view('notifications/index', [
            'title' => 'Notifikasi - TIF Hub',
            'user' => Auth::user(),
            'notifications' => $notifications,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'csrf' => Session::getCsrfToken(),
        ]);
    }

    public function markAsRead(string $id): void
    {
        Auth::requireStudent();
        if (!$this->validateCsrf()) {
            $this->csrfFailure('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
            return;
        }

        $notificationId = (int) $id;
        $userId = (int) Auth::id();
        $notification = $this->notificationModel->find($notificationId);
        if (!$notification || (int) $notification['user_id'] !== $userId) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => 'Notifikasi tidak ditemukan.'], 404);
            }
            Session::flash('error', 'Notifikasi tidak ditemukan.');
            $this->redirect('/notifications');
            return;
        }

        $this->notificationModel->markAsRead($notificationId, $userId);
        $redirectUrl = $this->safeInternalUrl($notification['url'] ?? null) ?? '/notifications';

        if ($this->isAjax()) {
            $this->json([
                'success' => true,
                'unread_count' => $this->notificationModel->getUnreadCount($userId),
                'redirect_url' => $redirectUrl,
            ]);
            return;
        }

        $this->redirect($redirectUrl);
    }

    public function markAllAsRead(): void
    {
        Auth::requireStudent();
        if (!$this->validateCsrf()) {
            $this->csrfFailure('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
            return;
        }

        $userId = (int) Auth::id();
        $this->notificationModel->markAllAsRead($userId);

        if ($this->isAjax()) {
            $this->json(['success' => true, 'unread_count' => 0]);
            return;
        }

        Session::flash('success', 'Semua notifikasi ditandai sudah dibaca.');
        $this->redirect('/notifications');
    }

    public function fetchDropdown(): void
    {
        Auth::requireStudent();
        $userId = (int) Auth::id();
        $this->notificationModel->syncWarNotificationForStudent($userId);
        $notifications = $this->notificationModel->getForUser($userId, 8, 0);

        $this->json([
            'unread_count' => $this->notificationModel->getUnreadCount($userId),
            'notifications' => array_map(function (array $notification): array {
                return [
                    'id' => (int) $notification['id'],
                    'type' => (string) $notification['type'],
                    'title' => (string) $notification['title'],
                    'message' => (string) $notification['message'],
                    'url' => $this->safeInternalUrl($notification['url'] ?? null) ?? '/notifications',
                    'is_read' => (int) $notification['is_read'],
                    'created_at_formatted' => time_ago($notification['created_at'] ?? null),
                ];
            }, $notifications),
        ]);
    }

    private function csrfFailure(string $message): void
    {
        if ($this->isAjax()) {
            $this->json(['success' => false, 'message' => $message], 422);
        }
        Session::flash('error', $message);
        $this->redirect('/notifications');
    }

    private function safeInternalUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '' || !str_starts_with($url, '/') || str_starts_with($url, '//') || preg_match('/[\r\n]/', $url)) {
            return null;
        }
        return $url;
    }

    private function isAjax(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}
