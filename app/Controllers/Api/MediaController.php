<?php

namespace App\Controllers\Api;

use App\Helpers\ImageUploader;

/**
 * Endpoint penyajian media publik (avatar & foto proyek) dengan header CORS aman
 * agar gambar tetap tampil di Flutter Web (Chrome/Edge CanvasKit), Emulator, dan HP nyata.
 *
 * Contoh:
 * - GET /api.php/media?bucket=avatars&file=u1234abcd.jpg
 * - GET /api.php/media/projects/abc123.png
 */
class MediaController extends ApiController
{
    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    public function serve(?string $bucket = null, ?string $filename = null): never
    {
        $bucket = trim((string) ($bucket ?? ($_GET['bucket'] ?? '')));
        $filename = trim((string) ($filename ?? ($_GET['file'] ?? '')));

        $baseDir = match ($bucket) {
            'avatars'  => ImageUploader::avatarDir(),
            'projects' => ImageUploader::dir(),
            default    => null,
        };

        if ($baseDir === null || $filename === '') {
            $this->error('Media tidak ditemukan.', 404);
        }

        // Tolak path traversal, karakter kontrol, subfolder, dotfile, atau nama file di luar whitelist
        if (str_contains($filename, "\0")
            || str_contains($filename, '/')
            || str_contains($filename, '\\')
            || str_starts_with($filename, '.')
            || !preg_match('/^[A-Za-z0-9._-]{1,120}$/', $filename)
            || basename($filename) !== $filename) {
            $this->error('Nama file media tidak valid.', 400);
        }

        $realBase = realpath($baseDir);
        if ($realBase === false) {
            $this->error('Media tidak ditemukan.', 404);
        }

        $realFile = realpath($realBase . DIRECTORY_SEPARATOR . $filename);
        $normalizedBase = rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if ($realFile === false
            || !str_starts_with($realFile, $normalizedBase)
            || !is_file($realFile)) {
            $this->error('Media tidak ditemukan.', 404);
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($realFile);
        if (!is_string($mime) || !in_array($mime, self::ALLOWED_MIMES, true)) {
            $this->error('Format media tidak didukung.', 404);
        }

        $stream = @fopen($realFile, 'rb');
        if ($stream === false) {
            $this->error('Media tidak dapat dibaca.', 404);
        }

        $size = (int) (filesize($realFile) ?: 0);
        $mtime = (int) (filemtime($realFile) ?: 0);
        $etag = '"' . sha1($bucket . '|' . $filename . '|' . $size . '|' . $mtime) . '"';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header_remove('Pragma');
        header_remove('Expires');
        header_remove('Vary');
        header('Access-Control-Allow-Origin: *');
        header('Cross-Origin-Resource-Policy: cross-origin');
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; sandbox");
        header('Cache-Control: public, max-age=86400');
        header('ETag: ' . $etag);

        $ifNoneMatch = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
        if ($ifNoneMatch !== '' && $ifNoneMatch === $etag) {
            fclose($stream);
            http_response_code(304);
            exit;
        }

        http_response_code(200);
        header('Content-Type: ' . $mime);
        if ($size > 0) {
            header('Content-Length: ' . $size);
        }

        fpassthru($stream);
        fclose($stream);
        exit;
    }
}
