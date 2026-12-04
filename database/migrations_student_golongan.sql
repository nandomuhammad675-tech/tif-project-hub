-- Additive: kolom golongan mahasiswa untuk data impor Excel dan formulir admin.
-- Tidak mengubah atau menghapus data lama.
ALTER TABLE `users`
  ADD COLUMN `golongan` varchar(20) DEFAULT NULL AFTER `class`;
