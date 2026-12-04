<?php
$total = count($projects);
$published = 0;
$draft = 0;
$free = 0;
foreach ($projects as $item) {
    if (!empty($item['is_published'])) $published++; else $draft++;
    if ((int) ($item['member_count'] ?? 0) === 0) $free++;
}
?>
<style>
    .apj-thumb {
        width: 52px;
        height: 40px;
        border-radius: 10px;
        overflow: hidden;
        flex-shrink: 0;
        background: linear-gradient(135deg, #e7f6fa, #f4fafc);
        border: 1px solid var(--border);
        display: grid;
        place-items: center;
        color: var(--primary);
    }
    .apj-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform .35s cubic-bezier(.22, 1, .36, 1);
    }
    tr:hover .apj-thumb img { transform: scale(1.08); }
    .apj-meta {
        display: flex;
        align-items: center;
        gap: .45rem;
        margin-top: .22rem;
        flex-wrap: wrap;
        font-size: .75rem;
        color: var(--muted);
    }
    .apj-team {
        display: inline-flex;
        align-items: center;
        gap: .28rem;
        padding: .1rem .48rem;
        border-radius: 999px;
        font-weight: 700;
        font-size: .71rem;
    }
    .apj-team.is-taken { background: #ecfeff; color: #015e7a; border: 1px solid #bae6fd; }
    .apj-team.is-free { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .apj-chip {
        display: inline-flex;
        align-items: center;
        gap: .3rem;
        padding: .24rem .62rem;
        border-radius: 999px;
        background: #f1f5f9;
        color: var(--ink);
        font-size: .77rem;
        font-weight: 600;
        white-space: nowrap;
    }
    .apj-num {
        display: inline-flex;
        align-items: center;
        gap: .3rem;
        font-variant-numeric: tabular-nums;
        font-weight: 700;
        color: var(--ink);
        font-size: .83rem;
    }
    .apj-num svg { width: 15px; height: 15px; color: var(--primary); }
    .apj-shown {
        padding: .72rem 1.15rem;
        border-bottom: 1px solid var(--border);
        background: #fafdff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        font-size: .8rem;
        color: var(--muted);
    }
    .apj-shown strong { color: var(--ink); }
    @media (max-width: 600px) {
        .apj-shown { flex-wrap: wrap; padding: .65rem .9rem; }
    }
    @media (prefers-reduced-motion: reduce) {
        .apj-thumb img { transition: none; }
    }
</style>

<div class="adm-head adm-spot" data-reveal="up">
    <div class="adm-head-main">
        <div class="adm-head-ico"><?= icon('box') ?></div>
        <div>
            <h1>Kelola Proyek</h1>
            <p>Atur daftar proyek katalog, kategori semester, dokumentasi foto, dan status publikasi.</p>
        </div>
    </div>
    <div class="adm-head-actions">
        <a href="/admin/projects/create" class="btn btn-primary"><?= icon('plus') ?> Tambah Proyek</a>
    </div>
</div>

<div class="adm-kpis">
    <div class="adm-kpi" style="--c1:#015e7a;--c2:#2cb5d0" data-reveal="zoom" data-delay="0.04">
        <div class="adm-kpi-top">
            <span class="adm-kpi-lbl">Total Proyek</span>
            <span class="adm-kpi-ico"><?= icon('box') ?></span>
        </div>
        <div class="adm-kpi-val" data-count="<?= $total ?>"><?= $total ?></div>
        <div class="adm-kpi-sub">Terdaftar di katalog admin</div>
    </div>
    <div class="adm-kpi" style="--c1:#059669;--c2:#34d399" data-reveal="zoom" data-delay="0.09">
        <div class="adm-kpi-top">
            <span class="adm-kpi-lbl">Published</span>
            <span class="adm-kpi-ico"><?= icon('eye') ?></span>
        </div>
        <div class="adm-kpi-val" data-count="<?= $published ?>"><?= $published ?></div>
        <div class="adm-kpi-sub">Tampil untuk mahasiswa</div>
    </div>
    <div class="adm-kpi" style="--c1:#d97706;--c2:#fbbf24" data-reveal="zoom" data-delay="0.14">
        <div class="adm-kpi-top">
            <span class="adm-kpi-lbl">Draft</span>
            <span class="adm-kpi-ico"><?= icon('pencil') ?></span>
        </div>
        <div class="adm-kpi-val" data-count="<?= $draft ?>"><?= $draft ?></div>
        <div class="adm-kpi-sub">Disembunyikan sementara</div>
    </div>
    <div class="adm-kpi" style="--c1:#0284c7;--c2:#38bdf8" data-reveal="zoom" data-delay="0.19">
        <div class="adm-kpi-top">
            <span class="adm-kpi-lbl">Belum Diambil</span>
            <span class="adm-kpi-ico"><?= icon('ticket') ?></span>
        </div>
        <div class="adm-kpi-val" data-count="<?= $free ?>"><?= $free ?></div>
        <div class="adm-kpi-sub">Siap diklaim saat Project War</div>
    </div>
</div>

<?php if ($projects): ?>
    <div class="adm-toolbar" data-reveal="up" data-delay="0.12">
        <div class="adm-search-wrap">
            <span class="adm-search-ico"><?= icon('search') ?></span>
            <input type="search" id="prj-q" class="adm-search-input" placeholder="Cari judul, kategori, atau semester…" autocomplete="off" aria-label="Cari proyek">
            <button type="button" id="prj-clear" class="adm-search-clear" aria-label="Bersihkan pencarian">&times;</button>
        </div>
        <div class="adm-pills" id="prj-pills" role="tablist" aria-label="Filter status proyek">
            <button type="button" class="adm-pill active" data-filter="all">Semua <span class="adm-pill-cnt"><?= $total ?></span></button>
            <button type="button" class="adm-pill" data-filter="published">Published <span class="adm-pill-cnt"><?= $published ?></span></button>
            <button type="button" class="adm-pill" data-filter="draft">Draft <span class="adm-pill-cnt"><?= $draft ?></span></button>
            <button type="button" class="adm-pill" data-filter="free">Belum Diambil <span class="adm-pill-cnt"><?= $free ?></span></button>
            <button type="button" class="adm-pill" data-filter="taken">Ada Kelompok <span class="adm-pill-cnt"><?= $total - $free ?></span></button>
        </div>
    </div>

    <div class="adm-table-card" data-reveal="up" data-delay="0.16">
        <div class="apj-shown">
            <span>Menampilkan <strong id="prj-count"><?= $total ?></strong> dari <strong><?= $total ?></strong> proyek</span>
            <span class="text-xs">Klik <strong>Edit</strong> untuk mengatur foto sampul, deskripsi, atau status publikasi.</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Proyek</th>
                        <th>Kategori</th>
                        <th>Semester</th>
                        <th>Galeri</th>
                        <th>Status</th>
                        <th>Dilihat</th>
                        <th style="width:185px;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="prj-tbody">
                <?php foreach ($projects as $p):
                    $isPub = !empty($p['is_published']);
                    $memCount = (int) ($p['member_count'] ?? 0);
                    $searchBlob = mb_strtolower(trim(($p['title'] ?? '') . ' ' . ($p['category_name'] ?? '') . ' ' . ($p['semester_name'] ?? '')), 'UTF-8');
                ?>
                    <tr data-pub="<?= $isPub ? '1' : '0' ?>" data-taken="<?= $memCount > 0 ? '1' : '0' ?>" data-search="<?= e($searchBlob) ?>">
                        <td>
                            <div class="cell-project">
                                <div class="apj-thumb"><?= project_thumb($p + ['category_icon' => null]) ?></div>
                                <div>
                                    <strong><?= e($p['title']) ?></strong>
                                    <div class="apj-meta">
                                        <?php if ($memCount > 0): ?>
                                            <span class="apj-team is-taken"><?= icon('users', 'ico-sm') ?> <?= $memCount ?> anggota</span>
                                        <?php else: ?>
                                            <span class="apj-team is-free">Belum diambil</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td><span class="apj-chip"><?= e($p['category_name'] ?? '-') ?></span></td>
                        <td><span class="apj-chip"><?= e($p['semester_name'] ?? '-') ?></span></td>
                        <td>
                            <span class="apj-num">
                                <?= icon('image') ?>
                                <?= (int) ($p['image_count'] ?? 0) ?> foto
                            </span>
                        </td>
                        <td>
                            <?php if ($isPub): ?>
                                <span class="adm-badge adm-badge-success"><span class="adm-badge-dot"></span> Published</span>
                            <?php else: ?>
                                <span class="adm-badge adm-badge-muted"><span class="adm-badge-dot"></span> Draft</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="apj-num"><?= icon('eye') ?> <?= (int) ($p['view_count'] ?? 0) ?></span>
                        </td>
                        <td>
                            <div class="row-actions">
                                <a href="/admin/projects/<?= (int) $p['id'] ?>/edit" class="btn btn-sm btn-outline"><?= icon('pencil') ?> Edit</a>
                                <form method="POST" action="/admin/projects/<?= (int) $p['id'] ?>/delete"
                                      data-confirm="Proyek ini beserta seluruh foto galeri dan data kelompoknya akan dihapus permanen."
                                      data-confirm-title="Hapus proyek?"
                                      data-confirm-detail="<?= e($p['title']) ?>"
                                      data-confirm-ok="Ya, hapus"
                                      data-confirm-variant="danger">
                                    <input type="hidden" name="_token" value="<?= e(\App\Core\Session::getCsrfToken()) ?>">
                                    <button type="submit" class="btn btn-sm btn-danger"><?= icon('trash') ?> Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div id="prj-filter-empty" class="adm-empty" style="border:none;border-radius:0;" hidden>
            <div class="adm-empty-ico"><?= icon('search') ?></div>
            <h3>Tidak ada proyek yang cocok</h3>
            <p>Coba ubah kata kunci pencarian atau pilih tab filter status yang lain.</p>
            <button type="button" id="prj-reset" class="btn btn-outline btn-sm mt-2">Reset Filter</button>
        </div>
    </div>

    <script>
    (function () {
        var q = document.getElementById('prj-q');
        var clear = document.getElementById('prj-clear');
        var pills = document.getElementById('prj-pills');
        var tbody = document.getElementById('prj-tbody');
        var countEl = document.getElementById('prj-count');
        var emptyEl = document.getElementById('prj-filter-empty');
        var resetBtn = document.getElementById('prj-reset');
        if (!q || !tbody) return;
        var active = 'all';
        var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));

        function apply() {
            var term = q.value.trim().toLowerCase();
            if (clear) clear.classList.toggle('show', term.length > 0);
            var shown = 0;
            rows.forEach(function (tr) {
                var ok = true;
                if (active === 'published') ok = tr.dataset.pub === '1';
                else if (active === 'draft') ok = tr.dataset.pub === '0';
                else if (active === 'free') ok = tr.dataset.taken === '0';
                else if (active === 'taken') ok = tr.dataset.taken === '1';
                if (ok && term) {
                    ok = (tr.dataset.search || '').indexOf(term) !== -1;
                }
                tr.style.display = ok ? '' : 'none';
                if (ok) shown++;
            });
            if (countEl) countEl.textContent = shown;
            if (emptyEl) emptyEl.hidden = shown > 0;
        }

        q.addEventListener('input', apply);
        if (clear) clear.addEventListener('click', function () { q.value = ''; apply(); q.focus(); });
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
        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                q.value = '';
                active = 'all';
                pills.querySelectorAll('.adm-pill').forEach(function (b) {
                    b.classList.toggle('active', b.dataset.filter === 'all');
                });
                apply();
            });
        }
    })();
    </script>
<?php else: ?>
    <div class="adm-empty" data-reveal="zoom">
        <div class="adm-empty-ico"><?= icon('box') ?></div>
        <h3>Belum ada proyek</h3>
        <p>Tambahkan proyek pertama agar mahasiswa bisa menelusuri katalog dan mengklaim saat Project War.</p>
        <a href="/admin/projects/create" class="btn btn-primary mt-2"><?= icon('plus') ?> Tambah Proyek Pertama</a>
    </div>
<?php endif; ?>
