<?php
$importErrors = $importErrors ?? [];
?>
<style>
    .import-wrap { max-width: 860px; }
    .import-card { padding: clamp(1.1rem, 3vw, 1.7rem); }
    .import-card h2 { margin: 0 0 .35rem; }
    .import-card > p { color: var(--muted); margin: 0 0 1.2rem; }
    .import-drop {
        border: 2px dashed #b5dce6;
        border-radius: 16px;
        background: linear-gradient(135deg, #f3fbfd, #f9fcfd);
        padding: 1.5rem;
        text-align: center;
    }
    .import-drop input[type=file] { max-width: 100%; }
    .import-actions { display: flex; gap: .7rem; flex-wrap: wrap; margin-top: 1.1rem; }
    .import-tips { margin: 1.2rem 0 0; padding-left: 1.1rem; color: var(--muted); font-size: .86rem; line-height: 1.65; }
    .import-alert { margin-bottom: 1rem; }
    @media (max-width: 600px) {
        .import-drop { padding: 1.15rem .9rem; border-radius: 14px; }
        .import-drop input[type=file] { width: 100%; font-size: .86rem; }
        .import-actions .btn { flex: 1 1 160px; justify-content: center; }
        .import-tips { font-size: .82rem; padding-left: 1rem; }
    }
</style>

<div class="adm-head adm-spot" data-reveal="up">
    <div class="adm-head-main">
        <div class="adm-head-ico"><?= icon('folder') ?></div>
        <div>
            <h1>Import Mahasiswa dari Excel</h1>
            <p>Unggah data mahasiswa sekaligus, periksa pratinjau, lalu simpan dalam satu transaksi.</p>
        </div>
    </div>
    <div class="adm-head-actions">
        <a href="/admin/students" class="btn btn-outline"><?= icon('arrow-left') ?> Kembali</a>
        <a href="/admin/students/import/template" class="btn btn-primary"><?= icon('save') ?> Unduh Template</a>
    </div>
</div>

<div class="import-wrap">
    <?php if (!empty($importErrors)): ?>
    <div class="alert alert-error import-alert" role="alert">
        <strong>Impor belum dapat diproses:</strong>
        <ul style="margin:.4rem 0 0;padding-left:1.1rem;">
            <?php foreach ($importErrors as $message): ?>
            <li><?= e((string) $message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <section class="ed-card import-card" data-reveal="up">
        <h2>1. Unggah File</h2>
        <p>Gunakan template resmi agar nama kolom sesuai. Format yang didukung: <strong>.xlsx</strong> atau <strong>.xls</strong>, maksimal 10 MB.</p>

        <form method="POST" action="/admin/students/import/preview" enctype="multipart/form-data">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
            <div class="import-drop">
                <?= icon('folder') ?>
                <p style="margin:.5rem 0 .9rem;font-weight:700;">Pilih file Excel berisi data mahasiswa</p>
                <input type="file" name="file" accept=".xlsx,.xls" required>
            </div>
            <div class="import-actions">
                <button type="submit" class="btn btn-primary"><?= icon('eye') ?> Pratinjau Data</button>
                <a href="/admin/students/import/template" class="btn btn-outline"><?= icon('save') ?> Unduh Template</a>
            </div>
        </form>

        <ul class="import-tips">
            <li>Kolom wajib: Nama Lengkap, NIM, Email, Program Studi, Angkatan, Status Mahasiswa.</li>
            <li>Kolom opsional: Kelas dan Golongan.</li>
            <li>NIM disimpan sebagai teks dan menjadi password awal mahasiswa.</li>
            <li>Semester awal masuk otomatis Ganjil; semester berjalan dihitung dari angkatan.</li>
            <li>NIM dan email harus unik, baik di dalam file maupun di database.</li>
            <li>Data tidak langsung disimpan. Kamu akan melihat pratinjau dan konfirmasi terlebih dahulu.</li>
        </ul>
    </section>
</div>
