<?php
$validCount = (int) ($validCount ?? 0);
$invalidCount = (int) ($invalidCount ?? 0);
?>
<style>
    .import-preview { overflow: hidden; }
    .import-summary { display: flex; gap: .8rem; flex-wrap: wrap; margin-bottom: 1.1rem; }
    .import-pill { padding: .55rem .9rem; border-radius: 999px; font-weight: 800; font-size: .82rem; }
    .import-pill.ok { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .import-pill.bad { background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }
    .import-table { width: 100%; border-collapse: collapse; font-size: .84rem; }
    .import-table th, .import-table td { padding: .6rem .65rem; border-bottom: 1px solid var(--border); text-align: left; vertical-align: top; }
    .import-table th { background: #f8fafc; font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); white-space: nowrap; }
    .import-table tr.is-invalid { background: #fff7f7; }
    .import-error { color: #b91c1c; font-weight: 700; }
    .import-ok { color: #047857; font-weight: 700; }
    .import-scroll { overflow-x: auto; border: 1px solid var(--border); border-radius: 14px; }
    .import-actions { display: flex; gap: .7rem; flex-wrap: wrap; margin-top: 1.1rem; }
</style>

<div class="adm-head adm-spot" data-reveal="up">
    <div class="adm-head-main">
        <div class="adm-head-ico"><?= icon('eye') ?></div>
        <div>
            <h1>Pratinjau Impor Mahasiswa</h1>
            <p>Periksa data di bawah. Hanya baris valid yang akan disimpan, dan penyimpanan dilakukan dalam satu transaksi.</p>
        </div>
    </div>
    <div class="adm-head-actions">
        <a href="/admin/students/import" class="btn btn-outline"><?= icon('arrow-left') ?> Unggah Ulang</a>
    </div>
</div>

<section class="ed-card import-preview" data-reveal="up">
    <div class="import-summary">
        <span class="import-pill ok"><?= $validCount ?> baris valid</span>
        <span class="import-pill bad"><?= $invalidCount ?> baris bermasalah</span>
        <span class="import-pill" style="background:#f1f5f9;border:1px solid var(--border);"><?= count($rows) ?> total baris</span>
    </div>

    <div class="import-scroll">
        <table class="import-table">
            <thead>
                <tr>
                    <th>Baris</th>
                    <th>Nama</th>
                    <th>NIM</th>
                    <th>Email</th>
                    <th>Prodi</th>
                    <th>Kelas</th>
                    <th>Golongan</th>
                    <th>Angkatan</th>
                    <th>Semester</th>
                    <th>Status</th>
                    <th>Validasi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                <tr class="<?= empty($row['is_valid']) ? 'is-invalid' : '' ?>">
                    <td><?= (int) $row['row'] ?></td>
                    <td><?= e((string) $row['name']) ?></td>
                    <td><?= e((string) $row['nim']) ?></td>
                    <td><?= e((string) $row['email']) ?></td>
                    <td><?= e((string) $row['program']) ?></td>
                    <td><?= e((string) ($row['class'] ?? '-')) ?></td>
                    <td><?= e((string) ($row['golongan'] ?? '-')) ?></td>
                    <td><?= e((string) $row['admission_year']) ?></td>
                    <td><?= $row['semester'] ? 'Semester ' . (int) $row['semester'] : 'Di luar 1-8' ?></td>
                    <td><?= e(ucwords(str_replace('_', ' ', (string) $row['academic_status']))) ?></td>
                    <td>
                        <?php if (!empty($row['is_valid'])): ?>
                        <span class="import-ok">Siap disimpan</span>
                        <?php else: ?>
                        <span class="import-error"><?= e(implode(' ', (array) $row['errors'])) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <form method="POST" action="/admin/students/import/confirm" class="import-actions">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <button type="submit" class="btn btn-primary" <?= $validCount > 0 ? '' : 'disabled' ?>><?= icon('save') ?> Simpan <?= $validCount ?> Mahasiswa Valid</button>
        <a href="/admin/students/import" class="btn btn-outline">Batal</a>
    </form>
</section>
