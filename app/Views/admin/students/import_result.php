<?php
$successCount = (int) ($successCount ?? 0);
$failedCount = (int) ($failedCount ?? 0);
?>
<style>
    .import-result-summary { display: flex; gap: .8rem; flex-wrap: wrap; margin-bottom: 1.1rem; }
    .import-pill { padding: .55rem .9rem; border-radius: 999px; font-weight: 800; font-size: .82rem; }
    .import-pill.ok { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .import-pill.bad { background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }
    .import-table { width: 100%; border-collapse: collapse; font-size: .84rem; }
    .import-table th, .import-table td { padding: .6rem .65rem; border-bottom: 1px solid var(--border); text-align: left; vertical-align: top; }
    .import-table th { background: #f8fafc; font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
    .import-table tr.is-failed { background: #fff7f7; }
    .import-scroll { overflow-x: auto; border: 1px solid var(--border); border-radius: 14px; }
    .import-actions { display: flex; gap: .7rem; flex-wrap: wrap; margin-top: 1.1rem; }
    .import-ok { color: #047857; font-weight: 700; }
    .import-error { color: #b91c1c; font-weight: 700; }
</style>

<div class="adm-head adm-spot" data-reveal="up">
    <div class="adm-head-main">
        <div class="adm-head-ico"><?= icon('check-circle') ?></div>
        <div>
            <h1>Hasil Impor Mahasiswa</h1>
            <p>Laporan ini menunjukkan baris yang berhasil dibuat dan baris yang perlu diperbaiki.</p>
        </div>
    </div>
    <div class="adm-head-actions">
        <a href="/admin/students/import" class="btn btn-outline"><?= icon('plus') ?> Impor Lagi</a>
        <a href="/admin/students/import/report" class="btn btn-primary"><?= icon('save') ?> Unduh Laporan CSV</a>
        <a href="/admin/students" class="btn btn-outline"><?= icon('users') ?> Kelola Mahasiswa</a>
    </div>
</div>

<section class="ed-card" data-reveal="up">
    <div class="import-result-summary">
        <span class="import-pill ok"><?= $successCount ?> berhasil</span>
        <span class="import-pill bad"><?= $failedCount ?> gagal</span>
        <span class="import-pill" style="background:#f1f5f9;border:1px solid var(--border);"><?= count($report) ?> total baris</span>
    </div>

    <div class="import-scroll">
        <table class="import-table">
            <thead>
                <tr>
                    <th>Baris</th>
                    <th>NIM</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Status Impor</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($report as $row): ?>
                <tr class="<?= ($row['import_status'] ?? '') === 'Berhasil' ? '' : 'is-failed' ?>">
                    <td><?= (int) ($row['row'] ?? 0) ?></td>
                    <td><?= e((string) ($row['nim'] ?? '')) ?></td>
                    <td><?= e((string) ($row['name'] ?? '')) ?></td>
                    <td><?= e((string) ($row['email'] ?? '')) ?></td>
                    <td>
                        <span class="<?= ($row['import_status'] ?? '') === 'Berhasil' ? 'import-ok' : 'import-error' ?>">
                            <?= e((string) ($row['import_status'] ?? '')) ?>
                        </span>
                    </td>
                    <td><?= e((string) ($row['message'] ?? '')) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="import-actions">
        <a href="/admin/students/import/report" class="btn btn-primary"><?= icon('save') ?> Unduh Laporan CSV</a>
        <a href="/admin/students" class="btn btn-outline">Kembali ke Kelola Mahasiswa</a>
    </div>
</section>
