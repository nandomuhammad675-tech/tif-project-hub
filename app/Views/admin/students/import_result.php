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
    .import-scroll { overflow-x: auto; border: 1px solid var(--border); border-radius: 14px; -webkit-overflow-scrolling: touch; }
    .import-actions { display: flex; gap: .7rem; flex-wrap: wrap; margin-top: 1.1rem; }
    .import-ok { color: #047857; font-weight: 700; }
    .import-error { color: #b91c1c; font-weight: 700; }
    @media (max-width: 760px) {
        .import-scroll { overflow: visible; border: 0; border-radius: 0; }
        .import-table, .import-table tbody { display: block; width: 100%; }
        .import-table thead { display: none; }
        .import-table tbody tr {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .5rem .58rem;
            padding: .9rem;
            margin-bottom: .75rem;
            border: 1px solid var(--border);
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 3px 10px rgba(2, 26, 38, .04);
        }
        .import-table tbody tr:last-child { margin-bottom: 0; }
        .import-table tbody tr.is-failed { border-color: #fecdd3; background: #fff7f7; }
        .import-table td {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: center;
            gap: .18rem;
            padding: .42rem .55rem;
            border: 1px solid #e7f0f5;
            border-radius: 10px;
            background: #f8fbfd;
            min-width: 0;
            font-size: .8rem;
            font-weight: 600;
            overflow-wrap: break-word;
        }
        .import-table td::before {
            content: attr(data-label);
            font-size: .6rem;
            font-weight: 800;
            letter-spacing: .05em;
            text-transform: uppercase;
            color: var(--muted);
            line-height: 1.1;
        }
        .import-table td.imr-td-name,
        .import-table td.imr-td-email,
        .import-table td.imr-td-msg { grid-column: 1 / -1; }
        .import-table td.imr-td-name {
            order: -1;
            padding: 0 0 .55rem;
            border: 0;
            border-radius: 0;
            background: transparent;
            border-bottom: 1px solid #eef4f7;
            font-weight: 800;
            font-size: .92rem;
        }
        .import-table td.imr-td-email { overflow-wrap: anywhere; }
        .import-table td.imr-td-msg {
            padding: .55rem 0 0;
            border: 0;
            border-radius: 0;
            background: transparent;
            border-top: 1px solid #eef4f7;
        }
    }
    @media (max-width: 600px) {
        .import-result-summary { gap: .45rem; }
        .import-pill { padding: .42rem .75rem; font-size: .78rem; }
        .import-actions .btn { flex: 1 1 160px; justify-content: center; }
    }
    @media (max-width: 310px) {
        .import-table tbody tr { grid-template-columns: minmax(0, 1fr); }
    }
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
                    <td data-label="Baris">#<?= (int) ($row['row'] ?? 0) ?></td>
                    <td data-label="NIM"><?= e((string) ($row['nim'] ?? '')) ?></td>
                    <td class="imr-td-name" data-label="Nama"><?= e((string) ($row['name'] ?? '')) ?></td>
                    <td class="imr-td-email" data-label="Email"><?= e((string) ($row['email'] ?? '')) ?></td>
                    <td data-label="Status Impor">
                        <span class="<?= ($row['import_status'] ?? '') === 'Berhasil' ? 'import-ok' : 'import-error' ?>">
                            <?= e((string) ($row['import_status'] ?? '')) ?>
                        </span>
                    </td>
                    <td class="imr-td-msg" data-label="Keterangan"><?= e((string) ($row['message'] ?? '')) ?></td>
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
