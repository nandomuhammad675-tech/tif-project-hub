-- ============================================================
-- Bersihkan proyek dummy/demo hasil seed (ID 1-8, dibuat admin
-- pada 2026-11-23 09:38:06) beserta data yang menempel padanya.
--
-- AMAN:
--   * Hanya menyentuh proyek dengan ID 1-8 DAN created_by = 1
--     DAN created_at = '2026-11-23 09:38:06' (seed awal).
--   * Tidak menghapus users, profil mahasiswa, semesters,
--     categories, war_settings, maupun tiket bantuan.
--   * project_claims, project_members, wishlists, project_images
--     ikut terhapus lewat foreign key ON DELETE CASCADE; di sini
--     dihapus eksplisit agar jumlahnya terlihat saat audit.
--
-- Jalankan setelah backup:
--   mysqldump -uroot tif_hub > database/backups/tif_hub-before-purge-<stamp>.sql
-- ============================================================

USE tif_hub;

START TRANSACTION;

-- Kumpulan ID proyek dummy (dipakai berulang)
CREATE TEMPORARY TABLE tmp_dummy_projects (id INT UNSIGNED PRIMARY KEY);
INSERT INTO tmp_dummy_projects (id)
SELECT id FROM projects
WHERE id BETWEEN 1 AND 8
  AND created_by = 1
  AND created_at = '2026-11-23 09:38:06';

-- Audit sebelum hapus (satu per satu: MySQL tidak bisa membuka
-- temporary table lebih dari sekali dalam satu query UNION)
SELECT COUNT(*) AS project_dummy      FROM projects         WHERE id IN (SELECT id FROM tmp_dummy_projects);
SELECT COUNT(*) AS member_dummy       FROM project_members  WHERE project_id IN (SELECT id FROM tmp_dummy_projects);
SELECT COUNT(*) AS claim_dummy        FROM project_claims   WHERE project_id IN (SELECT id FROM tmp_dummy_projects);
SELECT COUNT(*) AS wishlist_dummy     FROM wishlists        WHERE project_id IN (SELECT id FROM tmp_dummy_projects);
SELECT COUNT(*) AS image_dummy        FROM project_images   WHERE project_id IN (SELECT id FROM tmp_dummy_projects);
SELECT COUNT(*) AS violation_dummy    FROM claim_violations WHERE project_id IN (SELECT id FROM tmp_dummy_projects);

DELETE FROM claim_violations WHERE project_id IN (SELECT id FROM tmp_dummy_projects);
DELETE FROM project_images   WHERE project_id IN (SELECT id FROM tmp_dummy_projects);
DELETE FROM wishlists        WHERE project_id IN (SELECT id FROM tmp_dummy_projects);
DELETE FROM project_claims   WHERE project_id IN (SELECT id FROM tmp_dummy_projects);
DELETE FROM project_members  WHERE project_id IN (SELECT id FROM tmp_dummy_projects);
DELETE FROM projects         WHERE id IN (SELECT id FROM tmp_dummy_projects);

DROP TEMPORARY TABLE tmp_dummy_projects;

COMMIT;

-- Verifikasi akhir: harus 0 proyek, katalog tampil "Belum ada proyek tersedia."
SELECT COUNT(*) AS sisa_projects FROM projects;
SELECT COUNT(*) AS sisa_claims FROM project_claims;
SELECT COUNT(*) AS sisa_members FROM project_members;
SELECT COUNT(*) AS sisa_wishlists FROM wishlists;
