<?php

namespace App\Helpers;

/**
 * Satu sumber kebenaran metadata rilis aplikasi Android TIF Hub
 * (dipakai bersama oleh API `/api.php/app/version` dan tombol Unduh APK di Website).
 *
 * Cara mengaktifkan / memperbarui file APK:
 * 1. Taruh file `.apk` di `public/downloads/` (mis. `tif-hub-v1.0.0.apk`).
 * 2. Perbarui `storage/app_release.json` (atau env `MOBILE_LATEST_VERSION`, `MOBILE_LATEST_BUILD`, `MOBILE_APK_URL`).
 */
class MobileRelease
{
    public static function downloadsDir(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'downloads';
    }

    /**
     * Ambil metadata rilis Android terbaru yang sudah divalidasi aman.
     *
     * @return array{
     *   latest_version: string,
     *   latest_build: int,
     *   min_supported_build: int,
     *   force_update: bool,
     *   download_url: string,
     *   public_download_route: string,
     *   release_notes: string,
     *   is_available: bool,
     *   is_local_file: bool,
     *   local_path: ?string,
     *   filename: ?string,
     *   file_size: int,
     *   file_size_label: ?string
     * }
     */
    public static function info(): array
    {
        $config = self::readReleaseConfig();

        $latestVersion = trim((string) (getenv('MOBILE_LATEST_VERSION') ?: ($config['latest_version'] ?? '1.0.0')));
        if ($latestVersion === '' || strlen($latestVersion) > 32) {
            $latestVersion = '1.0.0';
        }

        $latestBuild = max(1, (int) (getenv('MOBILE_LATEST_BUILD') ?: ($config['latest_build'] ?? 1)));
        $minBuild    = max(1, (int) (getenv('MOBILE_MIN_BUILD') ?: ($config['min_supported_build'] ?? 1)));

        $envForce = getenv('MOBILE_FORCE_UPDATE');
        $forceUpdate = $envForce !== false && $envForce !== ''
            ? in_array(strtolower(trim((string) $envForce)), ['1', 'true', 'yes'], true)
            : !empty($config['force_update']);

        $releaseNotes = trim((string) (getenv('MOBILE_RELEASE_NOTES') ?: ($config['release_notes'] ?? '')));
        if (mb_strlen($releaseNotes, 'UTF-8') > 1000) {
            $releaseNotes = mb_substr($releaseNotes, 0, 1000, 'UTF-8');
        }

        $rawDownload = trim((string) (getenv('MOBILE_APK_URL') ?: ($config['download_url'] ?? '')));

        $downloadUrl = '';
        $isAvailable = false;
        $isLocalFile = false;
        $localPath = null;
        $filename = null;
        $fileSize = 0;

        if ($rawDownload !== '') {
            $localResolved = self::resolveLocalApk($rawDownload);
            if ($localResolved !== null) {
                $isLocalFile = true;
                $isAvailable = true;
                $localPath   = $localResolved['path'];
                $filename    = $localResolved['filename'];
                $fileSize    = $localResolved['size'];
                $downloadUrl = self::buildPublicUrl('/downloads/' . rawurlencode($filename));
            } elseif (!str_starts_with($rawDownload, '/')) {
                $safeExt = safe_external_url($rawDownload);
                if ($safeExt !== null) {
                    $downloadUrl = $safeExt;
                    $isAvailable = true;
                }
            }
        } else {
            // Deteksi otomatis APK terbaru di public/downloads/*.apk bila download_url belum diisi
            $autoApk = self::detectLatestLocalApk();
            if ($autoApk !== null) {
                $isLocalFile = true;
                $isAvailable = true;
                $localPath   = $autoApk['path'];
                $filename    = $autoApk['filename'];
                $fileSize    = $autoApk['size'];
                $downloadUrl = self::buildPublicUrl('/downloads/' . rawurlencode($filename));
            }
        }

        return [
            'latest_version'        => $latestVersion,
            'latest_build'          => $latestBuild,
            'min_supported_build'   => $minBuild,
            'force_update'          => $forceUpdate,
            'download_url'          => $downloadUrl,
            'public_download_route' => '/download-app',
            'release_notes'         => $releaseNotes,
            'is_available'          => $isAvailable,
            'is_local_file'         => $isLocalFile,
            'local_path'            => $localPath,
            'filename'              => $filename,
            'file_size'             => $fileSize,
            'file_size_label'       => $fileSize > 0 ? self::formatBytes($fileSize) : null,
        ];
    }

    private static function readReleaseConfig(): array
    {
        $path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app_release.json';
        if (!is_file($path)) {
            return [];
        }
        $raw = @file_get_contents($path);
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        return is_array($decoded['android'] ?? null) ? $decoded['android'] : $decoded;
    }

    /**
     * @return array{path: string, filename: string, size: int}|null
     */
    private static function resolveLocalApk(string $rawPath): ?array
    {
        if (!str_starts_with($rawPath, '/downloads/')
            || str_starts_with($rawPath, '//')
            || str_contains($rawPath, '..')
            || preg_match('/[\x00-\x1F\x7F]/', $rawPath)) {
            return null;
        }

        $name = substr($rawPath, strlen('/downloads/'));
        if ($name === '' || !preg_match('/^[A-Za-z0-9._-]{1,120}\.apk$/i', $name)) {
            return null;
        }

        $realDir = realpath(self::downloadsDir());
        if ($realDir === false) {
            return null;
        }

        $realFile = realpath($realDir . DIRECTORY_SEPARATOR . $name);
        $normalizedDir = rtrim($realDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if ($realFile === false || !str_starts_with($realFile, $normalizedDir) || !is_file($realFile)) {
            return null;
        }

        return [
            'path'     => $realFile,
            'filename' => basename($realFile),
            'size'     => (int) (filesize($realFile) ?: 0),
        ];
    }

    /**
     * @return array{path: string, filename: string, size: int}|null
     */
    private static function detectLatestLocalApk(): ?array
    {
        $realDir = realpath(self::downloadsDir());
        if ($realDir === false || !is_dir($realDir)) {
            return null;
        }

        $entries = @scandir($realDir);
        if (!is_array($entries)) {
            return null;
        }

        $best = null;
        $bestMtime = -1;
        $normalizedDir = rtrim($realDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        foreach ($entries as $entry) {
            if (!preg_match('/^[A-Za-z0-9._-]{1,120}\.apk$/i', $entry)) {
                continue;
            }
            $realFile = realpath($realDir . DIRECTORY_SEPARATOR . $entry);
            if ($realFile === false || !str_starts_with($realFile, $normalizedDir) || !is_file($realFile)) {
                continue;
            }
            $mtime = (int) (filemtime($realFile) ?: 0);
            if ($mtime > $bestMtime) {
                $bestMtime = $mtime;
                $best = [
                    'path'     => $realFile,
                    'filename' => basename($realFile),
                    'size'     => (int) (filesize($realFile) ?: 0),
                ];
            }
        }

        return $best;
    }

    private static function buildPublicUrl(string $relativePath): string
    {
        $base = rtrim((string) (getenv('APP_URL') ?: ''), '/');
        if ($base !== '' && safe_external_url($base) !== null) {
            return $base . $relativePath;
        }
        return $relativePath;
    }

    private static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0) . ' KB';
        }
        return $bytes . ' B';
    }
}
