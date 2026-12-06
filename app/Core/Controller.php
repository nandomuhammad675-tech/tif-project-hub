<?php

namespace App\Core;

/**
 * Base Controller
 */
class Controller
{
    /**
     * Render view with optional layout
     *
     * @param string $view   Path relatif (contoh: 'student/home')
     * @param array  $data   Data ke view
     * @param string|null $layout  'student' | 'admin' | null
     */
    protected function view(string $view, array $data = [], ?string $layout = null): void
    {
        if (str_contains($view, '..') || !preg_match('/^[A-Za-z0-9_\/-]+$/', $view)) {
            http_response_code(404);
            echo 'View not found.';
            return;
        }

        $viewPath = __DIR__ . '/../Views/' . $view . '.php';

        if (!file_exists($viewPath)) {
            http_response_code(404);
            echo 'View not found: ' . htmlspecialchars($view, ENT_QUOTES, 'UTF-8');
            return;
        }

        // Auto-detect layout dari path view
        if ($layout === null) {
            if (str_starts_with($view, 'admin/') || $view === 'admin/dashboard') {
                $layout = 'admin';
            } elseif (str_starts_with($view, 'auth/')) {
                $layout = null; // auth punya HTML sendiri
            } else {
                $layout = 'student';
            }
        }

        if ($layout !== null && !in_array($layout, ['student', 'admin'], true)) {
            http_response_code(500);
            echo 'Invalid layout.';
            return;
        }

        extract($data, EXTR_SKIP);

        if ($layout) {
            ob_start();
            require $viewPath;
            $content = ob_get_clean();
            require __DIR__ . '/../Views/layouts/' . $layout . '.php';
        } else {
            require $viewPath;
        }
    }

    protected function sanitizeRedirectUrl(?string $url, string $fallback = '/'): string
    {
        $url = trim((string) $url);
        if ($url === '' || preg_match('/[\r\n\0\\\\]/', $url)) {
            return $fallback;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }

        $parts = parse_url($url);
        $currentHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if ($parts === false || empty($parts['host']) || $currentHost === '') {
            return $fallback;
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return $fallback;
        }

        $targetHost = strtolower((string) $parts['host']);
        if (isset($parts['port'])) {
            $targetHost .= ':' . $parts['port'];
        }
        if ($targetHost !== $currentHost) {
            return $fallback;
        }

        $path = (string) ($parts['path'] ?? '/');
        if ($path === '' || !str_starts_with($path, '/') || str_starts_with($path, '//')) {
            $path = '/';
        }
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';
        $fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';
        return $path . $query . $fragment;
    }

    protected function redirect(string $url): void
    {
        header('Location: ' . $this->sanitizeRedirectUrl($url, '/'));
        exit;
    }

    protected function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        exit;
    }

    protected function validateCsrf(): bool
    {
        $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        $valid = is_string($token) && Session::validateCsrfToken($token);
        if (!$valid) {
            \App\Helpers\SecurityLogger::log('security.csrf_failed', [
                'has_token' => is_string($token) && $token !== '',
            ], 'warn');
        }
        return $valid;
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $default;
    }

    protected function inputString(string $key, string $default = ''): string
    {
        $value = $_POST[$key] ?? $default;
        return is_scalar($value) ? trim((string) $value) : $default;
    }

    protected function inputRawString(string $key, string $default = ''): string
    {
        $value = $_POST[$key] ?? $default;
        return is_string($value) ? $value : $default;
    }

    protected function inputInt(string $key, int $default = 0): int
    {
        $value = $_POST[$key] ?? $default;
        return is_scalar($value) ? (int) $value : $default;
    }

    protected function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    protected function queryString(string $key, string $default = ''): string
    {
        $value = $_GET[$key] ?? $default;
        return is_scalar($value) ? trim((string) $value) : $default;
    }

    protected function queryInt(string $key, int $default = 0): int
    {
        $value = $_GET[$key] ?? $default;
        return is_scalar($value) ? (int) $value : $default;
    }

    protected function backWithError(string $message): void
    {
        Session::flash('error', $message);
        $referer = $this->sanitizeRedirectUrl($_SERVER['HTTP_REFERER'] ?? null, '/');
        $this->redirect($referer);
    }

    protected function redirectWithSuccess(string $url, string $message): void
    {
        Session::flash('success', $message);
        $this->redirect($url);
    }
}
