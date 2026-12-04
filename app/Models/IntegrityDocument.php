<?php

namespace App\Models;

use App\Core\Model;
use PDOException;

class IntegrityDocument extends Model
{
    protected string $table = 'integrity_documents';

    public function latestPublished(): ?array
    {
        $stmt = $this->db->query(
            "SELECT * FROM integrity_documents
             WHERE status = 'published'
             ORDER BY published_at DESC, id DESC
             LIMIT 1"
        );
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getAllDocuments(): array
    {
        return $this->db->query(
            "SELECT * FROM integrity_documents
             ORDER BY (status = 'published') DESC, updated_at DESC, id DESC"
        )->fetchAll();
    }

    public function upload(array $file, int $adminId, string $title, string $description): array
    {
        $title = trim($title);
        $description = trim($description);
        if ($title === '') {
            $title = 'Pakta Integritas Project War';
        }
        if (mb_strlen($title) > 150) {
            return ['success' => false, 'message' => 'Judul dokumen maksimal 150 karakter.'];
        }
        if (mb_strlen($description) > 2000) {
            return ['success' => false, 'message' => 'Deskripsi dokumen maksimal 2000 karakter.'];
        }

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $messages = [
                UPLOAD_ERR_INI_SIZE => 'Ukuran dokumen melebihi batas konfigurasi server.',
                UPLOAD_ERR_FORM_SIZE => 'Ukuran dokumen melebihi batas formulir.',
                UPLOAD_ERR_PARTIAL => 'Dokumen hanya terunggah sebagian.',
                UPLOAD_ERR_NO_FILE => 'Pilih dokumen PDF terlebih dahulu.',
            ];
            return ['success' => false, 'message' => $messages[(int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)] ?? 'Upload dokumen gagal.'];
        }

        $maxBytes = 10 * 1024 * 1024;
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            return ['success' => false, 'message' => 'Ukuran dokumen harus lebih dari 0 byte dan maksimal 10 MB.'];
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['success' => false, 'message' => 'Berkas unggahan tidak valid.'];
        }
        $originalName = basename((string) ($file['name'] ?? 'pakta.pdf'));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($extension !== 'pdf') {
            return ['success' => false, 'message' => 'Ekstensi dokumen harus PDF.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);
        if ($mime !== 'application/pdf') {
            return ['success' => false, 'message' => 'Isi file tidak valid sebagai PDF.'];
        }

        $handle = fopen($tmp, 'rb');
        if (!$handle) {
            return ['success' => false, 'message' => 'Dokumen tidak dapat dibaca.'];
        }
        $header = fread($handle, 5);
        fclose($handle);
        if ($header !== '%PDF-') {
            return ['success' => false, 'message' => 'Signature dokumen PDF tidak valid.'];
        }

        $directory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'pakta';
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            return ['success' => false, 'message' => 'Folder penyimpanan dokumen tidak dapat dibuat.'];
        }

        $storedName = 'pakta-' . bin2hex(random_bytes(16)) . '.pdf';
        $destination = $directory . DIRECTORY_SEPARATOR . $storedName;
        if (!move_uploaded_file($tmp, $destination)) {
            return ['success' => false, 'message' => 'Dokumen gagal disimpan.'];
        }
        chmod($destination, 0640);

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO integrity_documents
                    (title, description, filename, original_name, mime_type, file_size,
                     status, uploaded_by, published_at, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, \'draft\', ?, NULL, NOW(), NOW())'
            );
            $stmt->execute([
                $title,
                $description !== '' ? $description : null,
                $storedName,
                $originalName,
                'application/pdf',
                $size,
                $adminId,
            ]);
            $id = (int) $this->db->lastInsertId();
            return ['success' => true, 'message' => 'Dokumen PDF berhasil diunggah sebagai draft. Periksa dokumen lalu terbitkan jika sudah siap.', 'id' => $id];
        } catch (PDOException $e) {
            @unlink($destination);
            error_log('[IntegrityDocument::upload] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Metadata dokumen gagal disimpan.'];
        }
    }

    public function publish(int $id, int $adminId): array
    {
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare('SELECT * FROM integrity_documents WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $document = $stmt->fetch();
            if (!$document || empty($document['filename'])) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Dokumen tidak ditemukan.'];
            }

            $path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'pakta'
                . DIRECTORY_SEPARATOR . basename((string) $document['filename']);
            if (!is_file($path)) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'File dokumen tidak tersedia di penyimpanan.'];
            }

            $this->db->prepare(
                "UPDATE integrity_documents SET status = 'draft', published_at = NULL"
            )->execute();
            $this->db->prepare(
                "UPDATE integrity_documents
                 SET status = 'published', uploaded_by = ?, published_at = NOW(), updated_at = NOW()
                 WHERE id = ?"
            )->execute([$adminId, $id]);
            $this->db->commit();
            return ['success' => true, 'message' => 'Pakta Integritas berhasil diterbitkan.'];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[IntegrityDocument::publish] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Dokumen gagal diterbitkan.'];
        }
    }

    public function unpublish(int $id): array
    {
        $stmt = $this->db->prepare(
            "UPDATE integrity_documents SET status = 'draft', published_at = NULL, updated_at = NOW()
             WHERE id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0
            ? ['success' => true, 'message' => 'Dokumen tidak lagi diterbitkan.']
            : ['success' => false, 'message' => 'Dokumen tidak ditemukan.'];
    }

    public function deleteDraft(int $id): array
    {
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                "SELECT * FROM integrity_documents WHERE id = ? AND status = 'draft' FOR UPDATE"
            );
            $stmt->execute([$id]);
            $document = $stmt->fetch();
            if (!$document) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Draft dokumen tidak ditemukan.'];
            }
            $this->db->prepare('DELETE FROM integrity_documents WHERE id = ?')->execute([$id]);
            $this->db->commit();
            $path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'pakta'
                . DIRECTORY_SEPARATOR . basename((string) $document['filename']);
            if (is_file($path)) {
                @unlink($path);
            }
            return ['success' => true, 'message' => 'Draft dokumen berhasil dihapus.'];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['success' => false, 'message' => 'Dokumen gagal dihapus.'];
        }
    }

    public function storagePath(array $document): ?string
    {
        $filename = basename((string) ($document['filename'] ?? ''));
        if ($filename === '' || !preg_match('/^[A-Za-z0-9_.-]+\.pdf$/i', $filename)) {
            return null;
        }
        $baseDir = realpath(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'pakta');
        if ($baseDir === false) {
            return null;
        }
        $candidate = realpath($baseDir . DIRECTORY_SEPARATOR . $filename);
        if ($candidate === false || !is_file($candidate)) {
            return null;
        }
        $prefix = rtrim($baseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        return str_starts_with($candidate, $prefix) ? $candidate : null;
    }
}
