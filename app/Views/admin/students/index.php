<?php
use App\Helpers\ImageUploader;

$pageCount = count($students);
$filterQuery = http_build_query(array_filter($filters ?? [], static fn($value): bool => $value !== ''));
$activeOnPage = 0;
$inactiveOnPage = 0;
foreach ($students as $stItem) {
    if (($stItem['status'] ?? '') === 'active') $activeOnPage++; else $inactiveOnPage++;
}
?>
<style>
.stu-controls {
    display: flex;
    align-items: center;
    gap: .65rem;
    flex-wrap: wrap;
}
.stu-size {
    display: inline-flex;
    align-items: center;
    gap: .5rem;
    padding: .28rem .4rem .28rem .8rem;
    border-radius: 999px;
    background: #f1f5f9;
    border: 1px solid var(--border);
    font-size: .79rem;
    font-weight: 700;
    color: var(--muted);
}
.stu-size select {
    border: 1px solid var(--border);
    border-radius: 999px;
    background: #fff;
    color: var(--ink);
    font: inherit;
    font-weight: 800;
    padding: .3rem .75rem;
    cursor: pointer;
    outline: none;
    transition: border-color .2s;
}
.stu-size select:focus { border-color: var(--primary); }
.stu-size .tdd { width: auto; min-width: 112px; }
.stu-size .tdd-btn {
    min-height: 32px;
    padding: .28rem .65rem .28rem .78rem;
    gap: .38rem;
    border: 1px solid var(--border);
    border-radius: 999px;
    background: #fff;
    color: var(--ink);
    font-size: .79rem;
    font-weight: 800;
    letter-spacing: 0;
    text-transform: none;
}
.stu-size .tdd-chev { width: 15px; height: 15px; }
.stu-per-page .tdd { min-width: 74px; }

.stu-av {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    background: var(--grad);
    color: #fff;
    font-size: .8rem;
    font-weight: 800;
    overflow: hidden;
    border: 2px solid #fff;
    box-shadow: 0 4px 10px rgba(1, 94, 122, .16);
    transition: transform .25s ease;
}
.stu-av img { width: 100%; height: 100%; object-fit: cover; display: block; }
tr:hover .stu-av { transform: scale(1.08); }

.stu-name-cell { display: flex; align-items: center; gap: .7rem; min-width: 180px; }
.stu-name-cell strong { display: block; font-size: .9rem; color: var(--ink); }
.stu-name-cell small { display: block; font-size: .75rem; color: var(--muted); }

.stu-chip {
    display: inline-flex;
    align-items: center;
    padding: .22rem .6rem;
    border-radius: 999px;
    background: #f1f5f9;
    color: var(--ink);
    font-size: .76rem;
    font-weight: 700;
    white-space: nowrap;
}

.student-status-action { min-width: 108px; justify-content: center; }
.student-status-action.is-active { color: #047857; border-color: #a7f3d0; background: #ecfdf5; }
.student-status-action.is-active:hover { background: #fee2e2; border-color: #fca5a5; color: #b91c1c; }
.student-status-action.is-inactive { color: #be123c; border-color: #fecdd3; background: #fff1f2; }
.student-status-action.is-inactive:hover { background: #ecfdf5; border-color: #a7f3d0; color: #047857; }

.academic-panel { margin-bottom: 1.15rem; overflow: hidden; }
.academic-panel > summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.05rem 1.25rem;
    cursor: pointer;
    list-style: none;
    color: var(--ink);
    font-weight: 800;
}
.academic-panel > summary::-webkit-details-marker { display: none; }
.academic-panel > summary::after { content: '+'; color: var(--primary); font-size: 1.35rem; }
.academic-panel[open] > summary::after { content: '−'; }
.academic-panel[open] > summary { border-bottom: 1px solid var(--border); }
.academic-panel-title { display: flex; align-items: center; gap: .75rem; }
.academic-panel-title p { margin: .15rem 0 0; color: var(--muted); font-size: .8rem; font-weight: 500; }
.academic-panel-body { padding: 1.25rem; }
.cohort-alert {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 1rem;
    padding: .9rem 1rem;
    border: 1px solid #fde68a;
    border-radius: 14px;
    background: #fffbeb;
    color: #854d0e;
    transition: opacity .16s ease, transform .16s ease;
}
.cohort-alert.is-closing {
    opacity: 0;
    transform: translateY(-4px);
    pointer-events: none;
}
.cohort-alert[hidden],
.cohort-alert.is-dismissed {
    display: none !important;
}
.cohort-alert p { margin: 0; }
.cohort-alert-actions {
    display: flex;
    align-items: center;
    gap: .75rem;
    flex-shrink: 0;
}
.cohort-alert a { color: var(--primary-dark); font-weight: 800; white-space: nowrap; }
.cohort-alert-close {
    position: relative;
    z-index: 2;
    width: 32px;
    height: 32px;
    padding: 0;
    border-radius: 10px;
    border: 1px solid rgba(180, 83, 9, .32);
    background: #fff;
    color: #92400e;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
    box-shadow: 0 1px 2px rgba(133, 77, 14, .08);
    transition: background .15s ease, color .15s ease, border-color .15s ease, transform .15s ease;
}
.cohort-alert-close svg {
    width: 16px;
    height: 16px;
    pointer-events: none;
}
.cohort-alert-close:hover {
    background: #fef3c7;
    color: #78350f;
    border-color: rgba(180, 83, 9, .55);
    transform: scale(1.05);
}
.period-summary {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    padding: .35rem .7rem;
    border: 1px solid var(--border);
    border-radius: 999px;
    background: #f8fbfd;
    color: var(--muted);
    font-size: .78rem;
    font-weight: 700;
    white-space: nowrap;
}

.stu-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
    padding: .95rem 1.25rem;
    border-top: 1px solid var(--border);
    background: #fafdff;
    font-size: .82rem;
    color: var(--muted);
}
.student-pages { display: flex; align-items: center; gap: .35rem; }
.student-pages a {
    min-width: 36px;
    height: 36px;
    display: grid;
    place-items: center;
    border: 1px solid var(--border);
    border-radius: 10px;
    background: #fff;
    color: var(--text);
    font-weight: 700;
    text-decoration: none;
    transition: transform .2s ease, border-color .2s ease, background .2s ease, color .2s ease;
}
.student-pages a:hover:not(.disabled):not(.active) {
    transform: translateY(-1px);
    border-color: var(--primary-300);
    color: var(--primary);
}
.student-pages a.active {
    border-color: transparent;
    background: var(--grad);
    color: #fff;
    box-shadow: 0 6px 14px rgba(1, 94, 122, .25);
}
.student-pages a.disabled { pointer-events: none; opacity: .42; }

/* ===== Header & Toolbar filter ===== */
.stu-head-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: .55rem;
}
.stu-controls { width: 100%; }
.stu-controls .adm-search-wrap { flex: 1 1 260px; }
.stu-submit { flex-shrink: 0; }

@media (max-width: 1180px) {
    .stu-controls {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: .6rem;
        align-items: stretch;
    }
    .stu-controls .adm-search-wrap { grid-column: 1 / -1; max-width: none; }
    .stu-filter {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        gap: .3rem;
        min-width: 0;
        padding: .5rem .6rem .6rem;
        border-radius: 12px;
        font-size: .66rem;
        letter-spacing: .05em;
        text-transform: uppercase;
    }
    .stu-filter select {
        width: 100%;
        min-width: 0;
        border-radius: 9px;
        padding: .42rem .6rem;
        font-size: .82rem;
        letter-spacing: 0;
        text-transform: none;
        text-overflow: ellipsis;
    }
    .stu-filter .tdd { width: 100%; min-width: 0; }
    .stu-filter .tdd-btn {
        width: 100%;
        min-height: 36px;
        border-radius: 10px;
        padding: .4rem .58rem .4rem .68rem;
        font-size: .82rem;
        font-weight: 700;
    }
    .stu-controls .adm-pills { grid-column: span 2; justify-content: center; align-self: center; }
    .stu-controls .adm-pills .adm-pill { flex: 1 1 0; justify-content: center; }
    .stu-controls .stu-per-page {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        padding: .35rem .5rem .35rem .72rem;
        min-height: 44px;
        align-self: center;
    }
    .stu-controls .stu-per-page select { width: auto; min-width: 68px; }
    .stu-controls .stu-per-page .tdd { width: auto; min-width: 76px; }
    .stu-controls .stu-per-page .tdd-btn { min-height: 34px; padding: .3rem .56rem .3rem .68rem; border-radius: 999px; }
    .stu-submit { width: 100%; justify-content: center; align-self: center; min-height: 44px; }
}

/* ===== Responsif: Tabel jadi kartu rapi di HP ===== */
@media (max-width: 760px) {
    .stu-controls { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .55rem; }
    .stu-controls .stu-filter {
        padding: .46rem .56rem .54rem;
        gap: .26rem;
        font-size: .65rem;
        background: #f8fafc;
    }
    .stu-controls .stu-filter select {
        font-size: .82rem;
        padding: .42rem .55rem;
        min-height: 36px;
    }
    .stu-controls .adm-pills {
        grid-column: 1 / -1;
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .22rem;
        width: 100%;
        padding: .24rem;
        border-radius: 13px;
        overflow: visible;
    }
    .stu-controls .adm-pills .adm-pill {
        flex: none;
        min-width: 0;
        min-height: 36px;
        padding: .38rem .32rem;
        font-size: .74rem;
        gap: .26rem;
        justify-content: center;
        white-space: nowrap;
    }
    .stu-controls .adm-pills .adm-pill-cnt {
        padding: .06rem .34rem;
        font-size: .68rem;
    }
    .stu-controls .stu-per-page {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        padding: .35rem .5rem .35rem .72rem;
        min-height: 44px;
        align-self: stretch;
    }
    .stu-controls .stu-per-page select { width: auto; min-width: 68px; }
    .stu-controls .stu-per-page .tdd { width: auto; min-width: 76px; }
    .stu-submit { align-self: stretch; min-height: 44px; }

    .stu-table-card {
        background: transparent;
        border: none;
        box-shadow: none;
        overflow: visible;
    }
    .stu-table-card .table-wrap { overflow: visible; }
    .stu-table { display: block; width: 100%; }
    .stu-table tbody { display: flex; flex-direction: column; gap: .75rem; width: 100%; }
    .stu-table thead { display: none; }
    .stu-table tbody tr {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .52rem .6rem;
        padding: .9rem;
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 16px;
        box-shadow: 0 3px 12px rgba(2, 26, 38, .05);
    }
    .stu-table tbody tr:hover { background: #fff; }
    .stu-table tbody tr:hover td { background: transparent; }
    .stu-table td {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        justify-content: center;
        gap: .2rem;
        min-width: 0;
        padding: 0;
        border: 0;
        font-size: .82rem;
    }
    .stu-table td::before {
        content: attr(data-label);
        font-size: .61rem;
        font-weight: 800;
        letter-spacing: .05em;
        text-transform: uppercase;
        color: var(--muted);
        line-height: 1.1;
    }
    .stu-table td.stu-td-name {
        grid-column: 1 / -1;
        order: 1;
        padding-bottom: .62rem;
        border-bottom: 1px solid #eef4f7;
    }
    .stu-table td.stu-td-name::before,
    .stu-table td.stu-td-actions::before { display: none; }
    .stu-table td.stu-td-nim { order: 2; padding: .15rem 0; }
    .stu-table td.stu-td-nim .adm-copy { max-width: 100%; overflow: hidden; text-overflow: ellipsis; font-size: .76rem; padding: .2rem .52rem; }
    .stu-table td.stu-td-account { order: 3; align-items: flex-end; text-align: right; padding: .15rem 0; }
    .stu-table td.stu-td-account .adm-badge { font-size: .72rem; padding: .2rem .58rem; }
    .stu-table td.stu-td-email {
        grid-column: 1 / -1;
        order: 4;
        padding: .44rem .6rem;
        border-radius: 10px;
        background: #f8fbfd;
        border: 1px solid #e7f0f5;
        overflow-wrap: anywhere;
        font-size: .79rem;
        color: var(--ink);
    }
    .stu-table td.stu-td-cohort,
    .stu-table td.stu-td-semester,
    .stu-table td.stu-td-program,
    .stu-table td.stu-td-academic {
        padding: .44rem .58rem;
        border-radius: 10px;
        background: #f8fbfd;
        border: 1px solid #e7f0f5;
    }
    .stu-table td.stu-td-cohort { order: 5; }
    .stu-table td.stu-td-semester { order: 6; }
    .stu-table td.stu-td-program { order: 7; }
    .stu-table td.stu-td-academic { order: 8; }
    .stu-table td.stu-td-cohort .stu-chip,
    .stu-table td.stu-td-semester .stu-chip,
    .stu-table td.stu-td-program .stu-chip,
    .stu-table td.stu-td-academic .stu-chip {
        background: transparent;
        padding: 0;
        border-radius: 0;
        font-size: .79rem;
        font-weight: 700;
        color: var(--ink);
        white-space: normal;
        line-height: 1.25;
        max-width: 100%;
        overflow-wrap: break-word;
    }
    .stu-table td.stu-td-actions {
        grid-column: 1 / -1;
        order: 9;
        padding-top: .62rem;
        border-top: 1px solid #eef4f7;
    }
    .stu-table .row-actions { width: 100%; display: flex; align-items: center; gap: .5rem; }
    .stu-table .row-actions .btn-icon { width: 40px; height: 40px; flex-shrink: 0; justify-content: center; }
    .stu-table .row-actions form { flex: 1 1 auto; min-width: 0; }
    .stu-table .student-status-action { width: 100%; min-height: 40px; }
    .stu-name-cell { min-width: 0; width: 100%; }
    .stu-name-cell > div { min-width: 0; flex: 1; }
    .stu-name-cell strong { overflow-wrap: break-word; font-size: .95rem; line-height: 1.28; }
    .stu-chip { white-space: normal; max-width: 100%; }

    .stu-table-card #stu-filter-empty {
        border: 1.5px dashed rgba(3, 121, 146, .24) !important;
        border-radius: 16px !important;
    }
    .stu-foot {
        margin-top: .75rem;
        border: 1px solid var(--border);
        border-radius: 16px;
        background: #fff;
        box-shadow: var(--shadow-sm);
    }
}

@media (max-width: 640px) {
    .stu-head-actions {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .5rem;
        width: 100%;
    }
    .stu-head-actions .adm-badge {
        grid-column: 1 / -1;
        justify-self: start;
    }
    .stu-head-actions .btn {
        flex: none;
        width: 100%;
        min-height: 42px;
        padding: .52rem .65rem;
        font-size: .8rem;
        line-height: 1.25;
        white-space: normal;
        text-align: center;
        justify-content: center;
        gap: .4rem;
    }
    .stu-head-actions .btn svg { flex-shrink: 0; }
    .stu-head-actions .btn-primary {
        grid-column: 1 / -1;
        font-size: .86rem;
        padding: .6rem .9rem;
    }
    .stu-foot { flex-direction: column; align-items: flex-start; gap: .75rem; padding: .85rem .95rem; }
    .student-pages { flex-wrap: wrap; }
    .cohort-alert {
        display: block;
        padding: .9rem 3.1rem .95rem .95rem;
        font-size: .85rem;
        line-height: 1.5;
    }
    .cohort-alert-actions { display: block; margin-top: .65rem; }
    .cohort-alert a {
        display: inline-flex;
        align-items: center;
        white-space: normal;
        padding: .42rem .75rem;
        border-radius: 10px;
        background: #fff;
        border: 1px solid #fcd34d;
        font-size: .8rem;
    }
    .cohort-alert-close { position: absolute; top: .6rem; right: .6rem; }
    .academic-panel > summary { align-items: flex-start; padding: .9rem 1rem; }
    .academic-panel-body { padding: .95rem; }
    .period-summary { white-space: normal; }
}

@media (max-width: 340px) {
    .stu-head-actions { grid-template-columns: minmax(0, 1fr); }
    .stu-controls { grid-template-columns: minmax(0, 1fr); }
}
@media (max-width: 310px) {
    .stu-table tbody tr { grid-template-columns: minmax(0, 1fr); }
    .stu-table td.stu-td-account { align-items: flex-start; text-align: left; }
    .stu-table .row-actions { flex-wrap: wrap; }
}
@media (prefers-reduced-motion: reduce) {
    .stu-av, .student-pages a { transition: none; }
}
</style>

<div class="adm-head adm-spot stu-head" data-reveal="up">
    <div class="adm-head-main">
        <div class="adm-head-ico"><?= icon('users') ?></div>
        <div>
            <h1>Kelola Mahasiswa</h1>
            <p>Pantau daftar akun mahasiswa TIF Hub, cek identitas akademik, serta aktif/nonaktifkan akses login.</p>
        </div>
    </div>
    <div class="adm-head-actions stu-head-actions">
        <span class="adm-badge adm-badge-info"><span class="adm-badge-dot"></span> <?= (int) $totalStudents ?> Terdaftar</span>
        <a href="/admin/academic-settings" class="btn btn-outline"><?= icon('calendar') ?> Pengaturan Akademik</a>
        <a href="/admin/students/import" class="btn btn-outline"><?= icon('folder') ?> Import Excel</a>
        <a href="/admin/students/create" class="btn btn-primary"><?= icon('plus') ?> Tambah Mahasiswa</a>
    </div>
</div>

<div class="adm-kpis">
    <div class="adm-kpi" style="--c1:#015e7a;--c2:#2cb5d0" data-reveal="zoom" data-delay="0.04">
        <div class="adm-kpi-top">
            <span class="adm-kpi-lbl">Total Mahasiswa</span>
            <span class="adm-kpi-ico"><?= icon('users') ?></span>
        </div>
        <div class="adm-kpi-val" data-count="<?= (int) $totalStudents ?>"><?= (int) $totalStudents ?></div>
        <div class="adm-kpi-sub">Seluruh akun mahasiswa di sistem</div>
    </div>
    <div class="adm-kpi" style="--c1:#0284c7;--c2:#38bdf8" data-reveal="zoom" data-delay="0.09">
        <div class="adm-kpi-top">
            <span class="adm-kpi-lbl">Pada Halaman Ini</span>
            <span class="adm-kpi-ico"><?= icon('eye') ?></span>
        </div>
        <div class="adm-kpi-val" data-count="<?= $pageCount ?>"><?= $pageCount ?></div>
        <div class="adm-kpi-sub">Baris ke <?= (int) $firstShown ?>–<?= (int) $lastShown ?></div>
    </div>
    <div class="adm-kpi" style="--c1:#059669;--c2:#34d399" data-reveal="zoom" data-delay="0.14">
        <div class="adm-kpi-top">
            <span class="adm-kpi-lbl">Aktif (Halaman)</span>
            <span class="adm-kpi-ico"><?= icon('check-circle') ?></span>
        </div>
        <div class="adm-kpi-val" data-count="<?= $activeOnPage ?>"><?= $activeOnPage ?></div>
        <div class="adm-kpi-sub">Dapat masuk &amp; klaim proyek</div>
    </div>
    <div class="adm-kpi" style="--c1:#d97706;--c2:#fbbf24" data-reveal="zoom" data-delay="0.19">
        <div class="adm-kpi-top">
            <span class="adm-kpi-lbl">Nonaktif (Halaman)</span>
            <span class="adm-kpi-ico"><?= icon('lock') ?></span>
        </div>
        <div class="adm-kpi-val" data-count="<?= $inactiveOnPage ?>"><?= $inactiveOnPage ?></div>
        <div class="adm-kpi-sub">Akses login ditangguhkan</div>
    </div>
</div>

<?php if (!empty($studentsNeedingCohort)): ?>
<div class="cohort-alert" id="cohortAlertBanner" data-missing="<?= (int) $studentsNeedingCohort ?>" role="status">
    <p><strong><?= (int) $studentsNeedingCohort ?> data mahasiswa perlu dilengkapi.</strong>
        Angkatan yang kosong tidak ditebak; lengkapi melalui aksi Edit Mahasiswa. Semester awal masuk yang kosong otomatis dianggap Ganjil.</p>
    <div class="cohort-alert-actions">
        <a href="/admin/students?admission_year=missing">Tampilkan data yang perlu dilengkapi</a>
        <button type="button" class="cohort-alert-close" id="cohortAlertClose" aria-label="Tutup pemberitahuan" title="Tutup pemberitahuan">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
</div>
<script>
(function () {
    var box = document.getElementById('cohortAlertBanner');
    var btn = document.getElementById('cohortAlertClose');
    if (!box) return;
    var key = 'tif_hide_cohort_alert_v2';
    var count = box.getAttribute('data-missing') || '';
    function hideNow() {
        box.classList.add('is-dismissed');
        box.hidden = true;
        box.style.setProperty('display', 'none', 'important');
        if (box.parentNode) box.parentNode.removeChild(box);
    }
    try {
        localStorage.removeItem('tif_cohort_alert_dismissed');
        if (localStorage.getItem(key) === count || sessionStorage.getItem(key) === count) {
            hideNow();
            return;
        }
    } catch (e) {}
    if (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            try { localStorage.setItem(key, count); } catch (err) {}
            try { sessionStorage.setItem(key, count); } catch (err) {}
            box.classList.add('is-closing');
            setTimeout(hideNow, 150);
        });
    }
})();
</script>
<?php endif; ?>

<div class="adm-toolbar" data-reveal="up" data-delay="0.1">
    <form method="GET" action="/admin/students" class="stu-controls">
        <div class="adm-search-wrap">
            <span class="adm-search-ico"><?= icon('search') ?></span>
            <input type="search" id="stu-q" name="q" class="adm-search-input" value="<?= e($filters['q'] ?? '') ?>"
                   placeholder="Cari nama, NIM, atau email…" autocomplete="off" aria-label="Cari mahasiswa">
            <button type="button" id="stu-clear" class="adm-search-clear" aria-label="Bersihkan pencarian">&times;</button>
        </div>
        <label class="stu-size stu-filter">Angkatan
            <select name="admission_year" onchange="this.form.submit()">
                <option value="">Semua Angkatan</option>
                <option value="missing" <?= ($filters['admission_year'] ?? '') === 'missing' ? 'selected' : '' ?>>Belum dilengkapi</option>
                <?php foreach ($admissionYears as $year): ?>
                    <option value="<?= e($year) ?>" <?= ($filters['admission_year'] ?? '') === (string) $year ? 'selected' : '' ?>><?= e($year) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="stu-size stu-filter">Semester
            <select name="semester" onchange="this.form.submit()">
                <option value="">Semua Semester</option>
                <?php for ($semesterNumber = 1; $semesterNumber <= 8; $semesterNumber++): ?>
                    <option value="<?= $semesterNumber ?>" <?= ($filters['semester'] ?? '') === (string) $semesterNumber ? 'selected' : '' ?>>Semester <?= $semesterNumber ?></option>
                <?php endfor; ?>
                <option value="not_started" <?= ($filters['semester'] ?? '') === 'not_started' ? 'selected' : '' ?>>Belum Memulai</option>
            </select>
        </label>
        <label class="stu-size stu-filter">Status mahasiswa
            <select name="academic_status" onchange="this.form.submit()">
                <option value="">Semua</option>
                <?php foreach (['aktif' => 'Aktif', 'tidak_aktif' => 'Tidak Aktif', 'mengundurkan_diri' => 'Mengundurkan Diri', 'belum_membayar_ukt' => 'Belum Membayar UKT'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= ($filters['academic_status'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="stu-size stu-filter">Status akun
            <select name="account_status" onchange="this.form.submit()">
                <option value="">Semua</option>
                <option value="active" <?= ($filters['account_status'] ?? '') === 'active' ? 'selected' : '' ?>>Aktif</option>
                <option value="inactive" <?= ($filters['account_status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </label>
        <div class="adm-pills" id="stu-pills" role="tablist" aria-label="Filter status di halaman ini">
            <button type="button" class="adm-pill active" data-filter="all">Semua <span class="adm-pill-cnt"><?= $pageCount ?></span></button>
            <button type="button" class="adm-pill" data-filter="active">Aktif <span class="adm-pill-cnt"><?= $activeOnPage ?></span></button>
            <button type="button" class="adm-pill" data-filter="inactive">Nonaktif <span class="adm-pill-cnt"><?= $inactiveOnPage ?></span></button>
        </div>
        <label class="stu-size stu-filter stu-per-page">
            <span>Tampilkan</span>
            <select id="per-page" name="per_page" data-tdd-min="104" onchange="this.form.submit()">
                <option value="10" <?= $perPage === '10' ? 'selected' : '' ?>>10</option>
                <option value="50" <?= $perPage === '50' ? 'selected' : '' ?>>50</option>
                <option value="100" <?= $perPage === '100' ? 'selected' : '' ?>>100</option>
                <option value="all" <?= $perPage === 'all' ? 'selected' : '' ?>>Semua</option>
            </select>
        </label>
        <button type="submit" class="btn btn-primary stu-submit"><?= icon('search') ?> Cari</button>
    </form>
</div>

<?php if ($students): ?>
<div class="adm-table-card stu-table-card" data-reveal="up" data-delay="0.15">
    <div class="table-wrap">
        <table class="stu-table">
            <thead>
                <tr>
                    <th>NIM</th>
                    <th>Mahasiswa</th>
                    <th>Email</th>
                    <th>Angkatan</th>
                    <th>Program Studi</th>
                    <th>Semester</th>
                    <th>Status Mahasiswa</th>
                    <th>Status Akun</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="stu-tbody">
            <?php foreach ($students as $s):
                $studentAvatar = ImageUploader::avatarUrl($s['avatar'] ?? null);
                $isAct = ($s['status'] ?? '') === 'active';
                $searchBlob = mb_strtolower(trim(($s['nim'] ?? '') . ' ' . ($s['name'] ?? '') . ' ' . ($s['email'] ?? '') . ' ' . ($s['program'] ?? '') . ' ' . ($s['admission_year'] ?? '')), 'UTF-8');
            ?>
                <tr data-status="<?= e($s['status'] ?? 'inactive') ?>" data-search="<?= e($searchBlob) ?>">
                    <td class="stu-td-nim" data-label="NIM">
                        <?php if (!empty($s['nim'])): ?>
                            <button type="button" class="adm-copy" data-copy="<?= e($s['nim']) ?>" title="Klik untuk salin NIM"><?= e($s['nim']) ?></button>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td class="stu-td-name" data-label="Mahasiswa">
                        <div class="stu-name-cell">
                            <span class="stu-av">
                                <?php if ($studentAvatar): ?>
                                    <img src="<?= e($studentAvatar) ?>" alt="Foto <?= e($s['name']) ?>">
                                <?php else: ?>
                                    <?= e(initials($s['name'])) ?>
                                <?php endif; ?>
                            </span>
                            <div>
                                <strong><?= e($s['name']) ?></strong>
                                <small>ID #<?= (int) $s['id'] ?></small>
                            </div>
                        </div>
                    </td>
                    <td class="stu-td-email" data-label="Email"><?= e($s['email']) ?></td>
                    <td class="stu-td-cohort" data-label="Angkatan">
                        <span class="stu-chip">
                            <?= !empty($s['admission_year']) ? e($s['admission_year']) : 'Perlu dilengkapi Admin' ?>
                        </span>
                    </td>
                    <td class="stu-td-program" data-label="Program Studi">
                        <span class="stu-chip">
                            <?= !empty($s['program']) ? e($s['program']) : 'Perlu dilengkapi Admin' ?>
                        </span>
                    </td>
                    <td class="stu-td-semester" data-label="Semester"><span class="stu-chip"><?= e($s['semester_label'] ?? 'Perlu dilengkapi Admin') ?></span></td>
                    <td class="stu-td-academic" data-label="Status Mahasiswa"><span class="stu-chip"><?= e(str_replace('_', ' ', ucfirst($s['academic_status'] ?? 'aktif'))) ?></span></td>
                    <td class="stu-td-account" data-label="Status Akun">
                        <?php if ($isAct): ?>
                            <span class="adm-badge adm-badge-success"><span class="adm-badge-dot"></span> Aktif</span>
                        <?php else: ?>
                            <span class="adm-badge adm-badge-muted"><span class="adm-badge-dot"></span> Nonaktif</span>
                        <?php endif; ?>
                    </td>
                    <td class="stu-td-actions" data-label="Aksi">
                        <div class="row-actions">
                            <a href="/admin/students/<?= (int) $s['id'] ?>" class="btn btn-sm btn-outline btn-icon" title="Lihat detail mahasiswa" aria-label="Lihat mahasiswa <?= e($s['name']) ?>"><?= icon('eye') ?></a>
                            <?php if ($isAct): ?>
                            <form method="POST" action="/admin/students/<?= (int) $s['id'] ?>/delete"
                                  data-confirm="Akun akan dinonaktifkan dan tidak bisa login. Riwayat klaim serta tiket tetap tersimpan."
                                  data-confirm-title="Nonaktifkan akun?"
                                  data-confirm-ok="Ya, nonaktifkan"
                                  data-confirm-variant="danger"
                                  data-confirm-detail="<?= e($s['name']) ?>">
                                <input type="hidden" name="_token" value="<?= e(\App\Core\Session::getCsrfToken()) ?>">
                                <button type="submit" class="btn btn-sm btn-outline student-status-action is-active" title="Nonaktifkan akun" aria-label="Nonaktifkan akun <?= e($s['name']) ?>">Nonaktifkan</button>
                            </form>
                            <?php else: ?>
                            <form method="POST" action="/admin/students/<?= (int) $s['id'] ?>/activate"
                                  data-confirm="Akun akan diaktifkan kembali dan dapat login."
                                  data-confirm-title="Aktifkan akun?"
                                  data-confirm-ok="Ya, aktifkan"
                                  data-confirm-variant="primary"
                                  data-confirm-detail="<?= e($s['name']) ?>">
                                <input type="hidden" name="_token" value="<?= e(\App\Core\Session::getCsrfToken()) ?>">
                                <button type="submit" class="btn btn-sm btn-outline student-status-action is-inactive" title="Aktifkan akun" aria-label="Aktifkan akun <?= e($s['name']) ?>">Aktifkan</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div id="stu-filter-empty" class="adm-empty" style="border:none;border-radius:0;" hidden>
        <div class="adm-empty-ico"><?= icon('search') ?></div>
        <h3>Tidak ada mahasiswa yang cocok di halaman ini</h3>
        <p>Coba kata kunci lain atau pilih tampilkan <strong>Semua</strong> agar seluruh daftar mahasiswa ikut disaring.</p>
    </div>

    <div class="stu-foot">
        <span>
            Menampilkan <strong><?= (int) $firstShown ?>–<?= (int) $lastShown ?></strong> dari <strong><?= (int) $totalStudents ?></strong> mahasiswa (<span id="stu-shown"><?= $pageCount ?></span> cocok di tampilan)
        </span>
        <?php if ($perPage !== 'all' && $totalPages > 1): ?>
        <div class="student-pages" aria-label="Navigasi halaman mahasiswa">
            <a href="?<?= e($filterQuery) ?><?= $filterQuery !== '' ? '&amp;' : '' ?>per_page=<?= e($perPage) ?>&amp;page=<?= max(1, $page - 1) ?>" class="<?= $page <= 1 ? 'disabled' : '' ?>" aria-label="Halaman sebelumnya">&lsaquo;</a>
            <?php
            $startPage = max(1, $page - 2);
            $endPage = min($totalPages, $startPage + 4);
            $startPage = max(1, $endPage - 4);
            ?>
            <?php for ($p = $startPage; $p <= $endPage; $p++): ?>
                <a href="?<?= e($filterQuery) ?><?= $filterQuery !== '' ? '&amp;' : '' ?>per_page=<?= e($perPage) ?>&amp;page=<?= $p ?>" class="<?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <a href="?<?= e($filterQuery) ?><?= $filterQuery !== '' ? '&amp;' : '' ?>per_page=<?= e($perPage) ?>&amp;page=<?= min($totalPages, $page + 1) ?>" class="<?= $page >= $totalPages ? 'disabled' : '' ?>" aria-label="Halaman berikutnya">&rsaquo;</a>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    var q = document.getElementById('stu-q');
    var clear = document.getElementById('stu-clear');
    var pills = document.getElementById('stu-pills');
    var tbody = document.getElementById('stu-tbody');
    var shownEl = document.getElementById('stu-shown');
    var emptyEl = document.getElementById('stu-filter-empty');
    if (!q || !tbody) return;
    var active = 'all';
    var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));

    function apply() {
        var term = q.value.trim().toLowerCase();
        if (clear) clear.classList.toggle('show', term.length > 0);
        var shown = 0;
        rows.forEach(function (tr) {
            var ok = active === 'all' || tr.dataset.status === active;
            if (ok && term) ok = (tr.dataset.search || '').indexOf(term) !== -1;
            tr.style.display = ok ? '' : 'none';
            if (ok) shown++;
        });
        if (shownEl) shownEl.textContent = shown;
        if (emptyEl) emptyEl.hidden = shown > 0;
    }

    q.addEventListener('input', apply);
    if (clear) clear.addEventListener('click', function () {
        q.value = '';
        apply();
        if (q.form) q.form.submit();
    });
    if (pills) {
        pills.addEventListener('click', function (e) {
            var btn = e.target.closest('.adm-pill');
            if (!btn) return;
            pills.querySelectorAll('.adm-pill').forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            active = btn.dataset.filter || 'all';
            apply();
        });
    }
})();
</script>
<?php else: ?>
<div class="adm-empty" data-reveal="zoom">
    <div class="adm-empty-ico"><?= icon('users') ?></div>
    <h3>Tidak ada mahasiswa yang cocok</h3>
    <p>Ubah filter pencarian atau tambahkan mahasiswa baru melalui menu Admin.</p>
</div>
<?php endif; ?>
