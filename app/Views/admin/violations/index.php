<?php
$totalV = count($violations);
$cntPending = 0;
$cntApproved = 0;
$cntRejected = 0;
foreach ($violations as $item) {
    $st = $item['status'] ?? 'pending';
    if ($st === 'pending') $cntPending++;
    elseif ($st === 'approved') $cntApproved++;
    elseif ($st === 'rejected') $cntRejected++;
}
?>
<style>
    .vl-list {
        display: grid;
        gap: 1rem;
    }
    .vl-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 20px;
        box-shadow: var(--shadow-sm);
        overflow: hidden;
        transition: transform .25s cubic-bezier(.22, 1, .36, 1), box-shadow .25s ease, border-color .25s ease;
    }
    .vl-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
        border-color: var(--primary-300);
    }
    .vl-card.is-pending { border-left: 4px solid #f59e0b; }
    .vl-card.is-approved { border-left: 4px solid #ef4444; }
    .vl-card.is-rejected { border-left: 4px solid #06b6d4; }

    .vl-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        flex-wrap: wrap;
        padding: .85rem 1.25rem;
        background: #fafdff;
        border-bottom: 1px solid var(--border);
    }
    .vl-time {
        display: inline-flex;
        align-items: center;
        flex-wrap: wrap;
        gap: .45rem;
        font-size: .81rem;
        font-weight: 700;
        color: var(--muted);
    }
    .vl-time svg { width: 15px; height: 15px; color: var(--primary); }
    .vl-sem {
        padding: .18rem .58rem;
        border-radius: 999px;
        background: #e7f6fa;
        color: #015e7a;
        font-size: .74rem;
        font-weight: 700;
    }

    .vl-body {
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
        gap: 1.25rem;
        padding: 1.2rem 1.25rem;
        align-items: start;
    }
    .vl-body > * { min-width: 0; }
    .vl-student {
        display: flex;
        align-items: center;
        gap: .75rem;
        margin-bottom: .85rem;
    }
    .vl-student > div { min-width: 0; }
    .vl-student h3, .vl-proj, .vl-reason, .vl-reviewed { overflow-wrap: anywhere; }
    .vl-av {
        width: 44px;
        height: 44px;
        border-radius: 14px;
        flex-shrink: 0;
        display: grid;
        place-items: center;
        background: var(--grad);
        color: #fff;
        font-weight: 800;
        font-size: .9rem;
    }
    .vl-student h3 {
        margin: 0 0 .2rem;
        font-size: 1rem;
        font-weight: 800;
        color: var(--ink);
    }
    .vl-proj {
        display: flex;
        align-items: center;
        gap: .5rem;
        padding: .6rem .85rem;
        border-radius: 12px;
        background: #f4fbfd;
        border: 1px solid #d4eef5;
        font-size: .85rem;
        font-weight: 700;
        color: var(--ink);
        margin-bottom: .7rem;
    }
    .vl-proj svg { width: 16px; height: 16px; color: var(--primary); flex-shrink: 0; }
    .vl-reason {
        padding: .72rem .9rem;
        border-radius: 12px;
        background: #fffbeb;
        border: 1px solid #fde68a;
        font-size: .82rem;
        color: #92400e;
        line-height: 1.5;
    }
    .vl-reason strong {
        display: block;
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: #b45309;
        margin-bottom: .18rem;
    }

    .vl-action-box {
        padding: 1rem 1.05rem;
        border-radius: 16px;
        background: #f8fafc;
        border: 1px solid var(--border);
    }
    .vl-action-title {
        font-size: .78rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: var(--ink);
        margin: 0 0 .65rem;
        display: flex;
        align-items: center;
        gap: .4rem;
    }
    .vl-action-title svg { width: 15px; height: 15px; color: var(--primary); }
    .vl-form {
        display: grid;
        gap: .6rem;
    }
    .vl-form label {
        display: block;
        font-size: .75rem;
        font-weight: 700;
        color: var(--muted);
        margin-bottom: .22rem;
    }
    .vl-btns {
        display: flex;
        gap: .5rem;
        flex-wrap: wrap;
        margin-top: .25rem;
    }
    .vl-btns .btn { flex: 1 1 130px; justify-content: center; }

    .vl-reviewed {
        padding: 1rem 1.05rem;
        border-radius: 16px;
        border: 1px solid var(--border);
        background: #fafdff;
    }
    .vl-reviewed.is-approved { background: #fef2f2; border-color: #fecaca; }
    .vl-reviewed.is-rejected { background: #f0f9ff; border-color: #bae6fd; }
    .vl-reviewed h4 {
        margin: 0 0 .45rem;
        font-size: .92rem;
        font-weight: 800;
        color: var(--ink);
    }
    .vl-reviewed p {
        margin: .22rem 0;
        font-size: .82rem;
        color: var(--muted);
        line-height: 1.45;
    }
    .vl-reviewed .vl-note {
        margin-top: .55rem;
        padding: .55rem .72rem;
        border-radius: 10px;
        background: rgba(255, 255, 255, .8);
        border: 1px solid rgba(15, 23, 42, .08);
        font-size: .82rem;
        color: var(--ink);
    }

    @media (max-width: 860px) {
        .vl-body { grid-template-columns: 1fr; }
    }
    @media (max-width: 560px) {
        .vl-top { padding: .75rem 1rem; }
        .vl-body { padding: 1rem; gap: 1rem; }
        .vl-card { border-radius: 16px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .vl-card { transition: none; }
    }
</style>

<div class="adm-head adm-spot" data-reveal="up">
    <div class="adm-head-main">
        <div class="adm-head-ico"><?= icon('alert') ?></div>
        <div>
            <h1>Pelanggaran Klaim</h1>
            <p>Percobaan klaim ganda tercatat otomatis di sini. Sanksi pengurangan nilai hanya berlaku setelah Anda setujui.</p>
        </div>
    </div>
    <div class="adm-head-actions">
        <a href="/admin/claims" class="btn btn-outline btn-sm"><?= icon('ticket') ?> Lihat Tiket Klaim</a>
    </div>
</div>

<?php if ($status === ''): ?>
<div class="adm-kpis">
    <div class="adm-kpi" style="--c1:#015e7a;--c2:#2cb5d0" data-reveal="zoom" data-delay="0.04">
        <div class="adm-kpi-top">
            <span class="adm-kpi-lbl">Total Laporan</span>
            <span class="adm-kpi-ico"><?= icon('alert') ?></span>
        </div>
        <div class="adm-kpi-val" data-count="<?= $totalV ?>"><?= $totalV ?></div>
        <div class="adm-kpi-sub">Semua catatan percobaan klaim</div>
    </div>
    <div class="adm-kpi" style="--c1:#d97706;--c2:#fbbf24" data-reveal="zoom" data-delay="0.09">
        <div class="adm-kpi-top">
            <span class="adm-kpi-lbl">Menunggu Review</span>
            <span class="adm-kpi-ico"><?= icon('shield') ?></span>
        </div>
        <div class="adm-kpi-val" data-count="<?= $cntPending ?>"><?= $cntPending ?></div>
        <div class="adm-kpi-sub">Perlu keputusan admin</div>
    </div>
    <div class="adm-kpi" style="--c1:#dc2626;--c2:#f87171" data-reveal="zoom" data-delay="0.14">
        <div class="adm-kpi-top">
            <span class="adm-kpi-lbl">Disetujui Sanksi</span>
            <span class="adm-kpi-ico"><?= icon('check-circle') ?></span>
        </div>
        <div class="adm-kpi-val" data-count="<?= $cntApproved ?>"><?= $cntApproved ?></div>
        <div class="adm-kpi-sub">Pengurangan poin diterapkan</div>
    </div>
    <div class="adm-kpi" style="--c1:#0284c7;--c2:#38bdf8" data-reveal="zoom" data-delay="0.19">
        <div class="adm-kpi-top">
            <span class="adm-kpi-lbl">Ditolak / Bebas</span>
            <span class="adm-kpi-ico"><?= icon('check') ?></span>
        </div>
        <div class="adm-kpi-val" data-count="<?= $cntRejected ?>"><?= $cntRejected ?></div>
        <div class="adm-kpi-sub">Tidak dikenai pengurangan poin</div>
    </div>
</div>
<?php endif; ?>

<div class="adm-toolbar" data-reveal="up" data-delay="0.1">
    <div class="adm-search-wrap">
        <span class="adm-search-ico"><?= icon('search') ?></span>
        <input type="search" id="vl-q" class="adm-search-input" placeholder="Cari nama mahasiswa, NIM, atau proyek…" autocomplete="off" aria-label="Cari pelanggaran">
        <button type="button" id="vl-clear" class="adm-search-clear" aria-label="Bersihkan pencarian">&times;</button>
    </div>

    <div class="adm-pills" role="navigation" aria-label="Filter status pelanggaran">
        <a href="/admin/violations" class="adm-pill <?= $status === '' ? 'active' : '' ?>">Semua</a>
        <a href="/admin/violations?status=pending" class="adm-pill <?= $status === 'pending' ? 'active' : '' ?>">Menunggu</a>
        <a href="/admin/violations?status=approved" class="adm-pill <?= $status === 'approved' ? 'active' : '' ?>">Disetujui Sanksi</a>
        <a href="/admin/violations?status=rejected" class="adm-pill <?= $status === 'rejected' ? 'active' : '' ?>">Ditolak</a>
    </div>
</div>

<?php if ($violations): ?>
    <div class="vl-list" id="vl-list">
    <?php foreach ($violations as $idx => $v):
        $vst = $v['status'] ?? 'pending';
        $searchBlob = mb_strtolower(trim(($v['student_name'] ?? '') . ' ' . ($v['student_nim'] ?? '') . ' ' . ($v['project_title'] ?? '') . ' ' . ($v['reason'] ?? '')), 'UTF-8');
        $delay = number_format(min($idx, 6) * 0.05, 2, '.', '');
    ?>
        <article class="vl-card adm-spot is-<?= e($vst) ?>" data-reveal="up" data-delay="<?= $delay ?>" data-search="<?= e($searchBlob) ?>">
            <div class="vl-top">
                <div class="vl-time">
                    <?= icon('calendar') ?>
                    <span><?= format_datetime($v['attempted_at'] ?? null) ?></span>
                    <?php if (!empty($v['semester_name'])): ?>
                        <span class="vl-sem"><?= e($v['semester_name']) ?></span>
                    <?php endif; ?>
                </div>
                <div>
                    <?php if ($vst === 'pending'): ?>
                        <span class="adm-badge adm-badge-warning"><span class="adm-badge-dot"></span> Menunggu Peninjauan</span>
                    <?php elseif ($vst === 'approved'): ?>
                        <span class="adm-badge adm-badge-danger"><span class="adm-badge-dot"></span> Disetujui · -<?= (float) ($v['penalty_points'] ?? 0) ?> poin</span>
                    <?php else: ?>
                        <span class="adm-badge adm-badge-info"><span class="adm-badge-dot"></span> Ditolak · Tanpa Sanksi</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="vl-body">
                <div>
                    <div class="vl-student">
                        <div class="vl-av"><?= e(initials($v['student_name'] ?? 'M')) ?></div>
                        <div>
                            <h3><?= e($v['student_name']) ?></h3>
                            <?php if (!empty($v['student_nim'])): ?>
                                <button type="button" class="adm-copy" data-copy="<?= e($v['student_nim']) ?>"><?= e($v['student_nim']) ?></button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="vl-proj">
                        <?= icon('box') ?>
                        <span>Proyek dicoba: <?= e($v['project_title'] ?? '-') ?></span>
                    </div>

                    <div class="vl-reason">
                        <strong>Alasan Tercatat</strong>
                        <?= e($v['reason'] ?? '-') ?>
                    </div>
                </div>

                <div>
                    <?php if ($vst === 'pending'): ?>
                    <div class="vl-action-box">
                        <h4 class="vl-action-title"><?= icon('shield') ?> Keputusan Peninjauan</h4>
                        <form method="POST" action="/admin/violations/<?= (int) $v['id'] ?>/review" class="vl-form" data-vl-form>
                            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                            <input type="hidden" name="status" value="">
                            <div>
                                <label for="vl-pts-<?= (int) $v['id'] ?>">Poin Pengurangan Nilai</label>
                                <input id="vl-pts-<?= (int) $v['id'] ?>" type="number" step="0.01" min="0" max="100" name="penalty_points" class="form-control" placeholder="Contoh: 5 atau 10 (wajib jika disetujui)">
                            </div>
                            <div>
                                <label for="vl-note-<?= (int) $v['id'] ?>">Catatan Admin (opsional)</label>
                                <input id="vl-note-<?= (int) $v['id'] ?>" type="text" name="admin_note" class="form-control" placeholder="Tulis keterangan hasil tinjauan…">
                            </div>
                            <div class="vl-btns">
                                <button type="button" class="btn btn-danger btn-sm"
                                        data-vl-action="approved"
                                        data-vl-student="<?= e($v['student_name']) ?>">
                                    <?= icon('alert') ?> Setujui Sanksi
                                </button>
                                <button type="button" class="btn btn-outline btn-sm"
                                        data-vl-action="rejected"
                                        data-vl-student="<?= e($v['student_name']) ?>">
                                    <?= icon('check') ?> Tolak (Abaikan)
                                </button>
                            </div>
                        </form>
                    </div>
                    <?php else: ?>
                    <div class="vl-reviewed is-<?= e($vst) ?>">
                        <?php if ($vst === 'approved'): ?>
                            <h4>Sanksi Disetujui · Pengurangan <?= (float) ($v['penalty_points'] ?? 0) ?> poin</h4>
                        <?php else: ?>
                            <h4>Laporan Ditolak · Tidak Ada Sanksi</h4>
                        <?php endif; ?>
                        <p>Ditinjau oleh <strong><?= e($v['reviewer_name'] ?? 'Admin') ?></strong> pada <?= format_datetime($v['reviewed_at'] ?? null) ?></p>
                        <?php if (!empty($v['admin_note'])): ?>
                            <div class="vl-note"><strong>Catatan:</strong> <?= e($v['admin_note']) ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
    </div>

    <div id="vl-filter-empty" class="adm-empty mt-2" hidden>
        <div class="adm-empty-ico"><?= icon('search') ?></div>
        <h3>Tidak ada catatan yang cocok</h3>
        <p>Ubah kata kunci pencarian untuk melihat data pelanggaran lainnya.</p>
    </div>

    <script nonce="<?= e(csp_nonce()) ?>">
    (function () {
        var q = document.getElementById('vl-q');
        var clear = document.getElementById('vl-clear');
        var list = document.getElementById('vl-list');
        var emptyEl = document.getElementById('vl-filter-empty');
        var cards = list ? Array.prototype.slice.call(list.querySelectorAll('.vl-card')) : [];

        function filterCards() {
            if (!q || !list) return;
            var term = q.value.trim().toLowerCase();
            if (clear) clear.classList.toggle('show', term.length > 0);
            var shown = 0;
            cards.forEach(function (c) {
                var ok = !term || (c.dataset.search || '').indexOf(term) !== -1;
                c.style.display = ok ? '' : 'none';
                if (ok) shown++;
            });
            if (emptyEl) emptyEl.hidden = shown > 0;
        }
        if (q) q.addEventListener('input', filterCards);
        if (clear) clear.addEventListener('click', function () { q.value = ''; filterCards(); q.focus(); });

        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-vl-action]');
            if (!btn) return;
            var form = btn.closest('form');
            if (!form) return;
            var action = btn.dataset.vlAction;
            var student = btn.dataset.vlStudent || 'mahasiswa ini';
            var statusInput = form.querySelector('input[name="status"]');
            var ptsInput = form.querySelector('input[name="penalty_points"]');
            var ptsVal = ptsInput ? ptsInput.value.trim() : '';

            var en = !!(window.TifI18n && window.TifI18n.getLang() === 'en');
            var opts = action === 'approved'
                ? {
                    title: en ? 'Approve violation penalty?' : 'Setujui sanksi pelanggaran?',
                    text: en ? 'The student will receive a score deduction according to the points entered.' : 'Mahasiswa akan dikenakan pengurangan nilai sesuai poin yang Anda masukkan.',
                    detail: student + (ptsVal ? ' (-' + ptsVal + (en ? ' pts)' : ' poin)') : ''),
                    okText: en ? 'Yes, approve penalty' : 'Ya, setujui sanksi',
                    variant: 'danger'
                }
                : {
                    title: en ? 'Reject violation report?' : 'Tolak laporan pelanggaran?',
                    text: en ? 'The report will be closed without applying any score deduction to the student.' : 'Laporan akan ditandai selesai tanpa menjatuhkan pengurangan nilai kepada mahasiswa.',
                    detail: student,
                    okText: en ? 'Yes, reject report' : 'Ya, tolak laporan',
                    variant: 'primary'
                };

            var runSubmit = function () {
                if (statusInput) statusInput.value = action;
                form.submit();
            };

            if (typeof window.tifConfirm === 'function') {
                window.tifConfirm(opts).then(function (ok) { if (ok) runSubmit(); });
            } else {
                runSubmit();
            }
        });
    })();
    </script>
<?php else: ?>
    <div class="adm-empty" data-reveal="zoom">
        <div class="adm-empty-ico"><?= icon('shield') ?></div>
        <h3>Tidak ada catatan pelanggaran<?= $status !== '' ? ' pada filter ini' : '' ?></h3>
        <p><?= $status !== '' ? 'Coba pilih tab status lain atau lihat seluruh catatan.' : 'Belum ada percobaan klaim ganda yang tercatat oleh sistem.' ?></p>
        <?php if ($status !== ''): ?>
            <a href="/admin/violations" class="btn btn-outline btn-sm mt-2">Lihat Semua Status</a>
        <?php endif; ?>
    </div>
<?php endif; ?>
