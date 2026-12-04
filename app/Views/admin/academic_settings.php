<?php $periodConfigured = !empty($academicPeriod['calendar_id']); ?>

<a href="/admin/students" class="back-link"><?= icon('arrow-left') ?> Kembali ke Mahasiswa</a>

<div class="adm-head adm-spot mt-2" data-reveal="up">
    <div class="adm-head-main">
        <div class="adm-head-ico"><?= icon('calendar') ?></div>
        <div>
            <h1>Pengaturan Akademik</h1>
            <p>Informasi periode kalender yang digunakan untuk fitur Project War.</p>
        </div>
    </div>
</div>

<div class="alert <?= $periodConfigured ? 'alert-success' : 'alert-info' ?>" role="status">
    <?php if ($periodConfigured): ?>
        Periode terdeteksi hari ini: <strong><?= e($academicPeriod['academic_year']) ?> · <?= e($academicPeriod['term']) ?></strong>
        (<?= e($academicPeriod['starts_on']) ?>–<?= e($academicPeriod['ends_on']) ?>), berdasarkan tanggal server Asia/Jakarta.
    <?php else: ?>
        Tidak ada rentang kalender yang mencakup tanggal hari ini. Periode klaim Project War belum aktif.
    <?php endif; ?>
</div>

<section class="adm-table-card mt-3" data-reveal="up">
    <h2 class="card-title">Jadwal kalender tersimpan</h2>
    <p class="text-muted">Periode aktif ditentukan dari tanggal server, bukan pilihan manual.</p>
    <?php if (empty($calendarEntries)): ?>
        <div class="adm-empty">
            <h3>Belum ada rentang kalender tersimpan</h3>
            <p>Fitur Project War yang memerlukan periode akademik aktif tidak tersedia sampai rentang kalender diatur.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="adm-table">
                <thead>
                    <tr><th>Tahun Akademik</th><th>Semester</th><th>Rentang Tanggal Resmi</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($calendarEntries as $entry): ?>
                        <?php $isCurrentCalendarEntry = (int) ($academicPeriod['calendar_id'] ?? 0) === (int) $entry['id']; ?>
                        <tr>
                            <td><?= e($entry['academic_year']) ?></td>
                            <td><?= e($entry['term']) ?></td>
                            <td><?= e($entry['starts_on']) ?> – <?= e($entry['ends_on']) ?></td>
                            <td><?= $isCurrentCalendarEntry ? 'Aktif berdasarkan tanggal' : 'Terjadwal' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
