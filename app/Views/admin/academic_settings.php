
<?php

// Ambil periode akademik otomatis berdasarkan tanggal server.
$academicPeriod = \App\Models\Semester::currentPeriod();

$calendarEntries = is_array($calendarEntries ?? null)
    ? $calendarEntries
    : [];

$academicYear = (string) ($academicPeriod['academic_year'] ?? '');
$term = (string) ($academicPeriod['term'] ?? '');

$formatDate = static function ($value): string {
    $value = trim((string) ($value ?? ''));

    if ($value === '') {
        return '—';
    }

    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches)) {
        return $matches[3] . '/' . $matches[2] . '/' . $matches[1];
    }

    return $value;
};

?>

<style>
    .academic-page {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .academic-current {
        padding: 1rem 1.25rem;
        border-radius: 14px;
        background: #e7f7ee;
        border: 1px solid #b9e8cd;
        color: #176b46;
        line-height: 1.7;
    }

    .academic-current strong {
        font-weight: 800;
    }

    .academic-archive {
        padding: clamp(1rem, 2.5vw, 1.5rem);
    }

    .academic-archive-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: .75rem;
        margin-bottom: 1.2rem;
    }

    .academic-archive-header .card-title {
        margin-bottom: .35rem;
    }

    .academic-archive-description {
        color: var(--muted);
        font-size: .9rem;
        line-height: 1.6;
        margin: 0;
    }

    .academic-term {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: .35rem .7rem;
        border-radius: 999px;
        font-size: .78rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .academic-term.ganjil {
        background: #e9f2ff;
        color: #245da5;
    }

    .academic-term.genap {
        background: #f1eaff;
        color: #6842a5;
    }

    .academic-archive table {
        width: 100%;
        border-collapse: collapse;
    }

    .academic-archive th,
    .academic-archive td {
        padding: .95rem 1rem;
        text-align: left;
        vertical-align: middle;
    }

    .academic-archive th {
        white-space: nowrap;
    }

    .academic-archive td {
        line-height: 1.5;
    }

    .academic-reference {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        padding: .35rem .65rem;
        border-radius: 999px;
        background: #eef2f7;
        color: #526174;
        font-size: .75rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .academic-empty {
        text-align: center;
        padding: 2.5rem 1rem;
    }

    .academic-empty h3 {
        margin-bottom: .5rem;
    }

    .academic-empty p {
        color: var(--muted);
        margin: 0;
        line-height: 1.6;
    }

    @media (max-width: 700px) {
        .academic-current {
            padding: .9rem 1rem;
            font-size: .88rem;
            line-height: 1.55;
        }
        .academic-archive .table-wrap {
            overflow: visible;
        }
        .academic-table,
        .academic-table tbody {
            display: block;
            width: 100%;
        }
        .academic-table thead {
            display: none;
        }
        .academic-table tbody tr {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .52rem .6rem;
            padding: .9rem;
            border: 1px solid var(--border);
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 3px 10px rgba(2, 26, 38, .04);
            margin-bottom: .75rem;
        }
        .academic-table tbody tr:last-child {
            margin-bottom: 0;
        }
        .academic-table tbody tr:hover td {
            background: transparent;
        }
        .academic-archive td {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: center;
            gap: .2rem;
            padding: .44rem .58rem;
            border: 1px solid #e7f0f5;
            border-radius: 10px;
            background: #f8fbfd;
            min-width: 0;
            font-size: .82rem;
            font-weight: 700;
            color: var(--ink);
        }
        .academic-table td::before {
            content: attr(data-label);
            font-size: .61rem;
            font-weight: 800;
            letter-spacing: .05em;
            text-transform: uppercase;
            color: var(--muted);
            line-height: 1.1;
        }
        .academic-table td.ac-td-note {
            grid-column: 1 / -1;
            padding: .5rem 0 0;
            border: 0;
            border-radius: 0;
            background: transparent;
            border-top: 1px solid #eef4f7;
        }
        .academic-table td.ac-td-note::before { display: none; }
    }
    @media (max-width: 310px) {
        .academic-table tbody tr {
            grid-template-columns: minmax(0, 1fr);
        }
    }
</style>

<div class="academic-page">

    <!-- NAVIGASI -->
    <a href="/admin/students" class="back-link">
        <?= icon('arrow-left') ?>
        Kembali ke Mahasiswa
    </a>

    <!-- HEADER -->
    <div class="adm-head adm-spot mt-2" data-reveal="up">
        <div class="adm-head-main">
            <div class="adm-head-ico">
                <?= icon('calendar') ?>
            </div>

            <div>
                <h1>Pengaturan Akademik</h1>

                <p>
                    Semester mahasiswa dihitung otomatis berdasarkan
                    tahun angkatan dan tanggal server Asia/Jakarta.
                    Admin tidak perlu mengatur kalender secara manual.
                </p>
            </div>
        </div>
    </div>

    <!-- PERIODE AKADEMIK OTOMATIS -->
    <div class="academic-current" role="status">

        <?php if ($academicYear !== '' && $term !== ''): ?>

            <strong>
                <?= icon('check-circle') ?>
                Periode Akademik Saat Ini:
            </strong>

            <strong>
                <?= e($academicYear) ?> · <?= e($term) ?>
            </strong>

            <p style="margin:.3rem 0 0;font-size:.88rem">
                Semester mahasiswa diperbarui berdasarkan angkatan
                dan tanggal server secara otomatis.
            </p>

        <?php else: ?>

            <strong>Perhitungan semester otomatis tersedia.</strong>

            <p style="margin:.3rem 0 0;font-size:.88rem">
                Periode akademik ditentukan berdasarkan tanggal
                server Asia/Jakarta.
            </p>

        <?php endif; ?>

    </div>

    <!-- ARSIP JADWAL AKADEMIK -->
    <section class="adm-table-card academic-archive" data-reveal="up">

        <div class="academic-archive-header">

            <div>
                <h2 class="card-title">
                    Riwayat Jadwal Akademik
                </h2>

                <p class="academic-archive-description">
                    Jadwal lama hanya disimpan sebagai arsip.
                    Data tersebut tidak digunakan untuk menentukan
                    semester mahasiswa saat ini.
                </p>
            </div>

            <span class="academic-reference">
                <?= icon('calendar') ?>
                Arsip
            </span>

        </div>

        <?php if (empty($calendarEntries)): ?>

            <div class="academic-empty adm-empty">

                <div style="margin-bottom:.75rem">
                    <?= icon('calendar') ?>
                </div>

                <h3>Belum Ada Riwayat Jadwal</h3>

                <p>
                    Semester mahasiswa tetap dihitung secara otomatis
                    berdasarkan tahun angkatan dan tanggal server.
                </p>

            </div>

        <?php else: ?>

            <div class="table-wrap">

                <table class="adm-table academic-table">

                    <thead>
                        <tr>
                            <th>Tahun Akademik</th>
                            <th>Semester</th>
                            <th>Tanggal Mulai</th>
                            <th>Tanggal Akhir</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($calendarEntries as $entry): ?>

                            <?php
                            $entryTerm = (string) ($entry['term'] ?? '');

                            $termClass = strtolower($entryTerm) === 'genap'
                                ? 'genap'
                                : 'ganjil';
                            ?>

                            <tr>

                                <td data-label="Tahun Akademik">
                                    <strong>
                                        <?= e($entry['academic_year'] ?? '-') ?>
                                    </strong>
                                </td>

                                <td data-label="Semester">
                                    <span class="academic-term <?= e($termClass) ?>">
                                        <?= e($entryTerm ?: '-') ?>
                                    </span>
                                </td>

                                <td data-label="Tanggal Mulai">
                                    <?= e($formatDate($entry['starts_on'] ?? '')) ?>
                                </td>

                                <td data-label="Tanggal Akhir">
                                    <?= e($formatDate($entry['ends_on'] ?? '')) ?>
                                </td>

                                <td class="ac-td-note" data-label="Keterangan">
                                    <span class="academic-reference">
                                        Arsip saja
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

</div>
