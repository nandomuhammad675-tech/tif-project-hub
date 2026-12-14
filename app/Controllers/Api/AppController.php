<?php

namespace App\Controllers\Api;

use App\Helpers\MobileRelease;
use App\Helpers\RateLimiter;

/**
 * Endpoint metadata versi aplikasi mobile (untuk cek update mandiri tanpa Play Store).
 * Menggunakan sumber data tunggal bersama halaman Unduh APK di Website (`MobileRelease`).
 */
class AppController extends ApiController
{
    public function version(): never
    {
        $ip = RateLimiter::clientIp();
        $rateKey = 'api_app_version:' . $ip;
        $limit = RateLimiter::check($rateKey, 60, 60);
        if ($limit['blocked']) {
            $this->error('Terlalu banyak permintaan pengecekan versi. Coba lagi sebentar lagi.', 429);
        }
        RateLimiter::hit($rateKey, 60);

        $release = MobileRelease::info();

        $this->ok([
            'app' => [
                'latest_version'      => $release['latest_version'],
                'latest_build'        => $release['latest_build'],
                'min_supported_build' => $release['min_supported_build'],
                'force_update'        => $release['force_update'],
                'download_url'        => $release['download_url'],
                'release_notes'       => $release['release_notes'],
            ],
        ], 'Informasi versi aplikasi dimuat.');
    }
}
