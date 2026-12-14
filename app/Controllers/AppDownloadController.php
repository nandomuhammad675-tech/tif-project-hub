<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\MobileRelease;
use App\Helpers\RateLimiter;

/**
 * Mengunduh file APK aplikasi mobile TIF Hub dengan header aman.
 */
class AppDownloadController extends Controller
{
    public function download(): void
    {
        $ip = RateLimiter::clientIp();
        $rateKey = 'web_apk_dl:' . $ip;
        $limit = RateLimiter::check($rateKey, 20, 600);
        if ($limit['blocked']) {
            http_response_code(429);
            Session::flash('error', 'Terlalu banyak permintaan unduhan. Tunggu beberapa menit lalu coba lagi.');
            $this->redirect(Session::get('user_id') ? '/' : '/login');
        }
        RateLimiter::hit($rateKey, 600);

        $release = MobileRelease::info();
        if (empty($release['is_available'])) {
            Session::flash('error', 'File APK TIF Hub Mobile belum tersedia untuk diunduh saat ini.');
            $this->redirect(Session::get('user_id') ? '/' : '/login');
        }

        if (!empty($release['is_local_file']) && !empty($release['local_path']) && is_file($release['local_path'])) {
            $path = (string) $release['local_path'];
            $stream = @fopen($path, 'rb');
            if ($stream === false) {
                Session::flash('error', 'File APK tidak dapat dibaca saat ini.');
                $this->redirect(Session::get('user_id') ? '/' : '/login');
            }

            $safeVersion = preg_replace('/[^A-Za-z0-9._-]/', '', (string) $release['latest_version']) ?: '1.0.0';
            $downloadName = 'TIF-Hub-v' . $safeVersion . '.apk';
            $size = (int) ($release['file_size'] ?: (filesize($path) ?: 0));

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            http_response_code(200);
            header('Content-Type: application/vnd.android.package-archive');
            header('Content-Disposition: attachment; filename="' . $downloadName . '"');
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: no-cache, must-revalidate');
            if ($size > 0) {
                header('Content-Length: ' . $size);
            }

            fpassthru($stream);
            fclose($stream);
            exit;
        }

        $safeExternal = safe_external_url($release['download_url'] ?? '');
        if ($safeExternal === null) {
            Session::flash('error', 'Tautan unduhan aplikasi tidak valid.');
            $this->redirect(Session::get('user_id') ? '/' : '/login');
        }

        header('Location: ' . $safeExternal, true, 302);
        exit;
    }
}
