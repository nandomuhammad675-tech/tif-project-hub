<?php
/**
 * @var array      $projects
 * @var array      $categories
 * @var array      $semesters
 * @var array      $filters
 * @var string     $sort
 * @var int        $page
 * @var int        $totalPages
 * @var int        $total
 * @var array|null $userProject
 * @var array|null $wishlistIds
 * @var string|null $csrf
 */

// Bangun URL katalog dengan mempertahankan filter lain (dipakai chip & tombol)
$catalogUrl = function (array $override = []) use ($filters, $sort): string {
    $params = array_merge($filters, ['sort' => $sort], $override);
    $params = array_filter($params, fn($v, $k) => $v !== '' && $v !== null && !($k === 'sort' && $v === 'newest'), ARRAY_FILTER_USE_BOTH);
    return '/projects' . ($params ? '?' . http_build_query($params) : '');
};

$availabilityOptions = [
    ''          => 'Semua',
    'available' => 'Tersedia',
    'taken'     => 'Sudah Diklaim',
];
$sortOptions = [
    'newest'  => 'Terbaru',
    'popular' => 'Terpopuler',
    'title'   => 'Judul A-Z',
];

// Daftar filter yang sedang aktif (untuk chip yang bisa dihapus satu per satu)
$activeFilters = [];
if ($filters['q'] !== '') {
    $activeFilters[] = ['label' => 'Kata kunci: ' . $filters['q'], 'remove' => $catalogUrl(['q' => '', 'page' => ''])];
}
foreach ($categories as $c) {
    if ((string) $filters['category_id'] === (string) $c['id']) {
        $activeFilters[] = ['label' => 'Kategori: ' . $c['name'], 'remove' => $catalogUrl(['category_id' => '', 'page' => ''])];
    }
}
foreach ($semesters as $s) {
    if ((string) $filters['semester_id'] === (string) $s['id']) {
        $activeFilters[] = ['label' => $s['name'], 'remove' => $catalogUrl(['semester_id' => '', 'page' => ''])];
    }
}
if (($filters['availability'] ?? '') !== '' && isset($availabilityOptions[$filters['availability']])) {
    $activeFilters[] = ['label' => 'Status: ' . $availabilityOptions[$filters['availability']], 'remove' => $catalogUrl(['availability' => '', 'page' => ''])];
}
$hasFilter = !empty($activeFilters);
$iconX = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>';
?>
<style>
    /* ---------- Katalog: header & banner ---------- */
    .catalog-head { margin-bottom: 1.25rem; }
    .catalog-head h1 { font-size: 1.75rem; font-weight: 800; letter-spacing: -0.5px; }
    .catalog-head p { color: var(--muted); margin-top: .2rem; }
    .work-banner {
        display: flex; align-items: center; gap: .85rem; flex-wrap: wrap;
        padding: .9rem 1.15rem; margin-bottom: 1.25rem;
        background: linear-gradient(135deg, #e3f3f7, #f3fafc);
        border: 1px solid rgba(3,121,146,.25); border-radius: var(--radius);
    }
    .work-banner .wb-ico {
        width: 40px; height: 40px; border-radius: 12px; flex: none;
        display: grid; place-items: center; background: var(--primary); color: #fff;
    }
    .work-banner .wb-ico .ico { width: 20px; height: 20px; }
    .work-banner .wb-text { flex: 1; min-width: 200px; font-size: .9rem; color: var(--muted); }
    .work-banner .wb-text strong { display: block; color: var(--text); font-size: 1rem; }

    /* ---------- Katalog: panel filter ---------- */
    .filter-panel {
        background: var(--card); border: 1px solid var(--border);
        border-radius: var(--radius-lg); box-shadow: var(--shadow);
        padding: 1.15rem 1.25rem; margin-bottom: 1.25rem;
    }
    .fp-search { position: relative; display: flex; gap: .6rem; }
    .fp-search .fp-search-ico {
        position: absolute; left: 1rem; top: 50%; transform: translateY(-50%);
        color: var(--muted); pointer-events: none; display: flex;
    }
    .fp-search .fp-search-ico .ico { width: 18px; height: 18px; }
    .fp-search input { padding-left: 2.8rem; height: 48px; font-size: .95rem; }
    .fp-search .btn { height: 48px; padding: 0 1.5rem; }

    .fp-row { margin-top: 1.05rem; }
    .fp-label {
        display: block; font-size: .72rem; font-weight: 700; letter-spacing: .6px;
        text-transform: uppercase; color: var(--muted); margin-bottom: .5rem;
    }
    .chip-row { display: flex; flex-wrap: wrap; gap: .5rem; }
    .chip {
        display: inline-flex; align-items: center; gap: .4rem;
        padding: .45rem .9rem; border-radius: 999px; font-size: .85rem; font-weight: 600;
        color: var(--text); background: #fff; border: 1.5px solid var(--border);
        text-decoration: none; transition: all .15s ease; white-space: nowrap;
    }
    .chip .ico { width: 15px; height: 15px; }
    .chip:hover { border-color: var(--primary); color: var(--primary); transform: translateY(-1px); }
    .chip.is-active { background: var(--primary); border-color: var(--primary); color: #fff; box-shadow: 0 4px 12px rgba(3,121,146,.25); }
    .chip.is-active:hover { color: #fff; }

    .fp-grid { display: grid; grid-template-columns: 1fr 1fr 1.3fr; gap: 1rem; margin-top: 1.05rem; align-items: end; }
    .segmented { display: inline-flex; background: #eef5f8; border-radius: 12px; padding: 4px; gap: 2px; width: 100%; }
    .segmented a {
        flex: 1; text-align: center; padding: .55rem .7rem; border-radius: 9px;
        font-size: .85rem; font-weight: 600; color: var(--muted); text-decoration: none;
        transition: all .15s ease; white-space: nowrap;
    }
    .segmented a:hover { color: var(--primary); }
    .segmented a.is-active { background: #fff; color: var(--primary-dark); box-shadow: 0 1px 4px rgba(2,37,51,.12); }
    .fp-grid .form-control { height: 44px; padding-top: 0; padding-bottom: 0; }

    .active-bar {
        display: flex; align-items: center; flex-wrap: wrap; gap: .5rem;
        margin-top: 1.05rem; padding-top: 1rem; border-top: 1px dashed var(--border);
    }
    .active-bar .ab-title { font-size: .8rem; color: var(--muted); font-weight: 600; margin-right: .25rem; }
    .tag-active {
        display: inline-flex; align-items: center; gap: .4rem;
        background: var(--primary-light); color: var(--primary-dark);
        border-radius: 999px; padding: .3rem .4rem .3rem .8rem; font-size: .8rem; font-weight: 600;
    }
    .tag-active a {
        display: grid; place-items: center; width: 20px; height: 20px; border-radius: 50%;
        background: rgba(3,121,146,.15); color: var(--primary-dark);
    }
    .tag-active a:hover { background: var(--primary); color: #fff; }
    .reset-link { margin-left: auto; font-size: .82rem; font-weight: 700; color: #b91c1c; text-decoration: none; }
    .reset-link:hover { text-decoration: underline; }

    .result-bar { display: flex; justify-content: space-between; align-items: center; margin: 0 0 1rem; color: var(--muted); font-size: .9rem; }
    .result-bar strong { color: var(--text); }


    /* ---------- Tombol wishlist di kartu proyek ---------- */
    .project-card .actions { display: grid; gap: .48rem; }
    .pc-wish-form { margin: 0; }
    .pc-wish-btn {
        gap: .4rem; font-weight: 700; color: var(--primary-dark);
        background: #f8fbfd; border-color: var(--border);
        transition: transform .18s ease, background .2s ease, border-color .2s ease, color .2s ease, box-shadow .2s ease;
    }
    .pc-wish-btn:hover {
        background: #fffbeb; border-color: #fcd34d; color: #b45309;
        box-shadow: 0 6px 14px rgba(245,158,11,.14);
    }
    .pc-wish-btn .pc-star {
        display: inline-block; font-size: .95rem; line-height: 1;
        transition: transform .35s cubic-bezier(.34,1.56,.64,1), color .2s ease;
    }
    .pc-wish-btn:hover .pc-star { transform: scale(1.3) rotate(72deg); color: #f59e0b; }
    .pc-wish-btn.is-on {
        background: #fff5f5; border-color: #fecaca; color: #dc2626;
    }
    .pc-wish-btn.is-on .pc-star { color: #f59e0b; }
    .pc-wish-btn.is-on:hover { background: #fee2e2; border-color: #fca5a5; color: #b91c1c; }
    @media (prefers-reduced-motion: reduce) { .pc-wish-btn, .pc-wish-btn .pc-star { transition: none; } }

    @media (max-width: 960px) {
        .fp-grid { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 768px) {
        .fp-grid { grid-template-columns: minmax(0, 1fr); }
        .chip-row.scroll { flex-wrap: nowrap; overflow-x: auto; -webkit-overflow-scrolling: touch; padding-bottom: .35rem; scrollbar-width: none; }
        .chip-row.scroll::-webkit-scrollbar { display: none; }
        .chip-row.scroll .chip { flex: 0 0 auto; flex-shrink: 0; }
        .fp-search .btn { padding: 0 1.1rem; }
        .reset-link { margin-left: 0; }
    }
    @media (max-width: 560px) {
        .filter-panel { padding: .95rem 1rem; border-radius: 18px; }
        .fp-search input { height: 44px; font-size: .88rem; min-width: 0; }
        .fp-search .btn { height: 44px; padding: 0 .95rem; font-size: .86rem; }
        .segmented a { padding: .5rem .45rem; font-size: .78rem; }
        .result-bar { flex-wrap: wrap; gap: .4rem; }
        .work-banner { flex-direction: column; align-items: stretch; }
        .work-banner .btn { width: 100%; justify-content: center; }
    }
</style>

<div class="catalog-head">
    <h1>Katalog Proyek</h1>
    <p>Cari proyek yang kamu suka. Ketik kata kunci, atau persempit pilihan lewat kategori dan status.</p>
</div>

<?php if (!empty($userProject)): ?>
<div class="work-banner">
    <span class="wb-ico"><?= icon('ticket') ?></span>
    <div class="wb-text">
        Proyek yang sedang kamu kerjakan
        <strong><?= e($userProject['title']) ?></strong>
    </div>
    <a href="/projects/<?= e($userProject['slug']) ?>" class="btn btn-primary btn-sm">Lihat proyek →</a>
</div>
<?php endif; ?>

<form method="GET" action="/projects" class="filter-panel" id="filter-form">
    <!-- Nilai filter berbasis chip/segmen ikut terkirim saat mencari -->
    <input type="hidden" name="category_id" value="<?= e((string) $filters['category_id']) ?>">
    <input type="hidden" name="availability" value="<?= e((string) ($filters['availability'] ?? '')) ?>">

    <div class="fp-search">
        <span class="fp-search-ico"><?= icon('search') ?></span>
        <input type="text" name="q" class="form-control" value="<?= e($filters['q']) ?>" placeholder="Cari nama proyek atau teknologi, misalnya: Laravel, IoT, kasir…" aria-label="Cari proyek">
        <button type="submit" class="btn btn-primary">Cari</button>
    </div>

    <div class="fp-row">
        <span class="fp-label">Kategori</span>
        <div class="chip-row scroll">
            <a href="<?= e($catalogUrl(['category_id' => '', 'page' => ''])) ?>" class="chip <?= (string) $filters['category_id'] === '' ? 'is-active' : '' ?>">Semua</a>
            <?php foreach ($categories as $c): ?>
            <a href="<?= e($catalogUrl(['category_id' => $c['id'], 'page' => ''])) ?>"
               class="chip <?= (string) $filters['category_id'] === (string) $c['id'] ? 'is-active' : '' ?>">
                <?= category_icon($c['icon'] ?? '') ?><?= e($c['name']) ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="fp-grid">
        <div>
            <span class="fp-label">Status proyek</span>
            <div class="segmented">
                <?php foreach ($availabilityOptions as $val => $label): ?>
                <a href="<?= e($catalogUrl(['availability' => $val, 'page' => ''])) ?>"
                   class="<?= (string) ($filters['availability'] ?? '') === (string) $val ? 'is-active' : '' ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <div>
            <label class="fp-label" for="f-semester">Semester</label>
            <select name="semester_id" id="f-semester" class="form-control" data-auto-submit>
                <option value="">Semua semester</option>
                <?php foreach ($semesters as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= (string) $filters['semester_id'] === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="fp-label" for="f-sort">Urutkan berdasarkan</label>
            <select name="sort" id="f-sort" class="form-control" data-auto-submit>
                <?php foreach ($sortOptions as $val => $label): ?>
                <option value="<?= e($val) ?>" <?= $sort === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <?php if ($hasFilter): ?>
    <div class="active-bar">
        <span class="ab-title">Filter aktif:</span>
        <?php foreach ($activeFilters as $f): ?>
        <span class="tag-active"><?= e($f['label']) ?>
            <a href="<?= e($f['remove']) ?>" title="Hapus filter ini" aria-label="Hapus filter <?= e($f['label']) ?>"><?= $iconX ?></a>
        </span>
        <?php endforeach; ?>
        <a href="/projects" class="reset-link">Reset semua filter</a>
    </div>
    <?php endif; ?>
</form>

<div class="result-bar">
    <span><strong><?= (int) $total ?></strong> proyek ditemukan<?= $hasFilter ? ' sesuai filter' : '' ?></span>
</div>

<?php if (empty($projects)): ?>
<div class="empty-state">
    <div class="icon"><?= icon($hasFilter ? 'search' : 'folder') ?></div>
    <?php if ($hasFilter): ?>
    <p>Yah, belum ada proyek yang cocok.<br>Coba kata kunci lain atau kurangi filternya.</p>
    <a href="/projects" class="btn btn-primary" style="margin-top:1rem;">Reset semua filter</a>
    <?php else: ?>
    <p><strong>Belum ada proyek tersedia.</strong><br>Proyek yang dibuka admin akan tampil di sini saat Project War dimulai.</p>
    <?php endif; ?>
</div>
<?php else: ?>
<?php
$wishlistSet = array_flip($wishlistIds ?? []);
$currentBack = $_SERVER['REQUEST_URI'] ?? '/projects';
$csrfToken   = $csrf ?? \App\Core\Session::getCsrfToken();
?>
<div class="project-grid">
    <?php foreach ($projects as $p) {
        $opts = [
            'show_wishlist' => true,
            'show_claim'    => true,
            'wishlisted'    => isset($wishlistSet[(int) $p['id']]),
            'student_semester_id' => (int) ($studentSemesterId ?? 0),
            'all_semesters_eligible' => !empty($allSemesterEligible),
            'user_claim'    => $userClaim ?? null,
            'has_claim'     => !empty($hasClaim),
            'war_active'    => !empty($warActive),
            'csrf'          => $csrfToken,
            'back'          => $currentBack,
        ];
        include __DIR__ . '/../partials/project_card.php';
    } ?>
</div>

<?php if ($totalPages > 1): ?>
<div class="pagination">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <?php if ($i === $page): ?>
            <span class="active"><?= $i ?></span>
        <?php else: ?>
            <a href="<?= e($catalogUrl(['page' => $i])) ?>"><?= $i ?></a>
        <?php endif; ?>
    <?php endfor; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<script nonce="<?= e(csp_nonce()) ?>">
/* Pertahankan posisi scroll saat toggle wishlist dari katalog */
(function () {
    var KEY = 'tif_catalog_scroll';
    var here = location.pathname + location.search;
    try {
        var raw = sessionStorage.getItem(KEY);
        if (raw) {
            sessionStorage.removeItem(KEY);
            var saved = JSON.parse(raw);
            if (saved && saved.path === here && typeof saved.y === 'number') {
                requestAnimationFrame(function () { window.scrollTo(0, saved.y); });
            }
        }
    } catch (e) {}
    document.addEventListener('submit', function (e) {
        if (e.defaultPrevented) return;
        var f = e.target;
        if (!f || !f.classList || !f.classList.contains('pc-wish-form')) return;
        try { sessionStorage.setItem(KEY, JSON.stringify({ path: here, y: window.scrollY })); } catch (err) {}
    });
})();
</script>
