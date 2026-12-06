<?php
/**
 * @var array       $wishlists
 * @var array       $user
 * @var array|null  $war
 * @var bool        $warActive
 * @var array|null  $userClaim
 * @var string      $csrf
 */
$total = count($wishlists);
$hasClaim = !empty($userClaim);

/*
 * Tentukan status tiap proyek SATU KALI di sini, supaya kartu hanya menampilkan
 * satu penjelasan yang jelas (sebelumnya status, catatan, dan tombol nonaktif
 * mengulang hal yang sama tiga kali).
 *   group: open (bisa diklaim) | mine (klaim saya) | closed (tidak bisa)
 *   tone : ok | info | warn | muted
 */
$items = [];
$cnt = ['open' => 0, 'mine' => 0, 'closed' => 0];
foreach ($wishlists as $w) {
    $isPublished = !empty($w['is_published']);
    $claimedByMe = (int) ($w['claimed_by_me'] ?? 0) > 0;
    $claimCount  = (int) ($w['claim_count'] ?? 0);
    $claimable   = (int) ($w['is_claimable'] ?? 1) === 1;
    $semesterMatches = !empty($w['is_all_semesters'])
        ? !empty($allSemesterEligible)
        : ((int) ($studentSemester['id'] ?? 0) > 0
            && (int) ($w['semester_id'] ?? 0) === (int) ($studentSemester['id'] ?? 0));
    $takenByOther = !$claimedByMe && $claimCount > 0;
    $canClaim = false;

    if (!$isPublished) {
        $group = 'closed'; $tone = 'muted'; $badge = 'badge-secondary'; $ico = 'ban';
        $label = 'Tidak tersedia';
        $note  = 'Proyek ini sudah tidak dipublikasikan oleh admin.';
    } elseif ($claimedByMe) {
        $group = 'mine'; $tone = 'ok'; $badge = 'badge-success'; $ico = 'check-circle';
        $label = 'Sudah kamu klaim';
        $note  = 'Proyek ini sudah jadi milikmu. Buka tiket untuk melihat bukti klaim.';
    } elseif ($takenByOther) {
        $group = 'closed'; $tone = 'warn'; $badge = 'badge-warning'; $ico = 'lock';
        $label = 'Sudah diklaim';
        $note  = 'Proyek ini sudah diklaim mahasiswa lain dan tidak bisa diambil lagi.';
    } elseif (!$claimable) {
        $group = 'closed'; $tone = 'muted'; $badge = 'badge-secondary'; $ico = 'lock';
        $label = 'Belum dibuka';
        $note  = 'Admin belum membuka proyek ini untuk diklaim.';
    } elseif (!$semesterMatches) {
        $group = 'closed'; $tone = 'warn'; $badge = 'badge-secondary'; $ico = 'calendar';
        if (!empty($w['is_all_semesters'])) {
            $label = 'Ketua belum ditentukan';
            $note  = 'Tentukan Ketua Kelompok aktif terlebih dahulu agar proyek Semua Semester bisa diklaim.';
        } else {
            $label = 'Semester tidak sesuai';
            $note  = 'Proyek ini untuk mahasiswa ' . ($w['semester_name'] ?? 'semester lain') . ', jadi belum bisa kamu klaim.';
        }
    } elseif ($hasClaim) {
        $group = 'closed'; $tone = 'info'; $badge = 'badge-info'; $ico = 'check-circle';
        $label = 'Kamu sudah punya proyek';
        $note  = 'Kamu sudah memiliki proyek di semester ini, jadi tidak bisa mengklaim proyek lain.';
    } elseif ($warActive) {
        $group = 'open'; $tone = 'ok'; $badge = 'badge-success'; $ico = 'check-circle'; $canClaim = true;
        $label = 'Bisa diklaim sekarang';
        $note  = 'Periode klaim sedang dibuka. Kamu bisa langsung mengklaim proyek ini.';
    } else {
        $group = 'open'; $tone = 'info'; $badge = 'badge-info'; $ico = 'calendar';
        $label = 'Tersedia';
        $note  = 'Proyek masih tersedia. Klaim bisa dilakukan saat periode klaim dibuka.';
    }
    $cnt[$group]++;
    $items[] = compact('w', 'isPublished', 'claimedByMe', 'canClaim', 'group', 'tone', 'badge', 'ico', 'label', 'note');
}
?>
<style>
    .wl-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.1rem; }
    .wl-head h1 { font-size: 1.75rem; font-weight: 800; letter-spacing: -.5px; }
    .wl-head p { color: var(--muted); margin-top: .2rem; max-width: 650px; }
    .wl-head .btn { flex: none; }

    /* ---------- Info periode klaim ---------- */
    .wl-banner {
        display: flex; align-items: center; gap: .85rem;
        padding: .9rem 1.1rem; margin-bottom: 1rem;
        background: linear-gradient(135deg, #e3f3f7, #f5fbfd);
        border: 1px solid rgba(3,121,146,.24); border-radius: 16px;
    }
    .wl-banner.is-live { background: linear-gradient(135deg, #dcfce7, #f3fdf7); border-color: #a7f3d0; }
    .wl-banner-ico { width: 40px; height: 40px; border-radius: 13px; display: grid; place-items: center; flex: none; background: #fff; color: var(--primary); box-shadow: var(--shadow-sm); }
    .wl-banner.is-live .wl-banner-ico { color: #047857; }
    .wl-banner-ico .ico { width: 20px; height: 20px; }
    .wl-banner-txt { min-width: 0; }
    .wl-banner-txt strong { display: block; font-size: .92rem; font-weight: 800; color: var(--text); }
    .wl-banner-txt span { display: block; font-size: .8rem; color: var(--muted); line-height: 1.5; margin-top: .1rem; }

    /* ---------- Ringkasan + filter ---------- */
    .wl-tools { display: flex; align-items: center; justify-content: space-between; gap: .8rem; flex-wrap: wrap; margin-bottom: 1.1rem; }
    .wl-count { font-size: .85rem; color: var(--muted); font-weight: 600; }
    .wl-count b { color: var(--text); font-weight: 800; }
    .wl-filters { display: flex; gap: .45rem; flex-wrap: wrap; }
    .wl-chip {
        display: inline-flex; align-items: center; gap: .4rem; padding: .42rem .85rem;
        border: 1.5px solid var(--border); border-radius: 999px; background: #fff;
        font: inherit; font-size: .8rem; font-weight: 700; color: var(--muted); cursor: pointer;
        transition: background .15s ease, color .15s ease, border-color .15s ease;
    }
    .wl-chip i { font-style: normal; font-size: .72rem; font-weight: 800; min-width: 20px; padding: .05rem .4rem; border-radius: 999px; background: #eef4f7; color: var(--muted); text-align: center; }
    .wl-chip:hover { border-color: rgba(3,121,146,.4); color: var(--primary-dark); }
    .wl-chip.is-active { background: var(--primary); border-color: var(--primary); color: #fff; }
    .wl-chip.is-active i { background: rgba(255,255,255,.22); color: #fff; }
    .wl-chip:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
    .wl-filter-empty { text-align: center; padding: 2rem 1rem; color: var(--muted); font-size: .9rem; border: 1.5px dashed var(--border); border-radius: 18px; background: #fbfdfe; }
    .wl-filter-empty[hidden], .wl-card[hidden] { display: none; }

    /* ---------- Kartu ---------- */
    .wl-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(285px, 100%), 1fr)); gap: 1.15rem; }
    .wl-card {
        display: flex; flex-direction: column; overflow: hidden;
        background: var(--card); border: 1.5px solid var(--border); border-radius: 20px;
        box-shadow: var(--shadow-sm);
        transition: transform .25s cubic-bezier(.16,1,.3,1), box-shadow .25s ease, border-color .25s ease;
    }
    .wl-card:hover { transform: translateY(-4px); box-shadow: 0 18px 38px rgba(3,121,146,.14); border-color: rgba(3,121,146,.32); }
    .wl-card.is-closed .wl-thumb { filter: saturate(.55); }
    .wl-thumb { position: relative; display: block; aspect-ratio: 16 / 10; background: linear-gradient(135deg, #dff1f6, #f4fbfd); overflow: hidden; }
    .wl-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .45s ease; }
    .wl-card:hover .wl-thumb img { transform: scale(1.05); }
    .wl-thumb .thumb-icon { position: absolute; inset: 0; margin: auto; }
    .wl-thumb .thumb-icon .ico { width: 40px; height: 40px; color: var(--primary); }
    .wl-thumb .wl-bookmark {
        position: absolute; top: .65rem; right: .65rem; z-index: 2;
        width: 34px; height: 34px; border-radius: 11px; display: grid; place-items: center;
        background: rgba(255,255,255,.92); color: var(--primary); border: 1px solid rgba(3,121,146,.18);
        box-shadow: 0 5px 14px rgba(2,37,51,.12);
    }
    .wl-bookmark .ico { width: 16px; height: 16px; }

    .wl-body { display: flex; flex-direction: column; flex: 1; padding: 1rem 1.1rem 1.15rem; }
    .wl-badges { display: flex; flex-wrap: wrap; gap: .35rem; margin-bottom: .55rem; }
    .wl-body h3 { font-size: 1.04rem; font-weight: 800; letter-spacing: -.2px; line-height: 1.32; overflow-wrap: anywhere; }
    .wl-body h3 a { color: inherit; }
    .wl-body h3 a:hover { color: var(--primary); }
    .wl-meta { display: grid; gap: .3rem; margin-top: .6rem; font-size: .8rem; color: var(--muted); }
    .wl-meta span { display: flex; align-items: flex-start; gap: .45rem; line-height: 1.4; }
    .wl-meta .ico { width: 14px; height: 14px; color: var(--primary); flex: none; margin-top: .15rem; }
    .wl-meta b { color: var(--text); font-weight: 700; }

    /* Status + alasan jadi satu blok (menggantikan badge pojok + catatan + tombol nonaktif) */
    .wl-state { display: flex; gap: .6rem; align-items: flex-start; margin-top: .8rem; padding: .7rem .8rem; border-radius: 13px; border: 1px solid var(--border); background: #f4fafc; }
    .wl-state .ico { width: 18px; height: 18px; flex: none; margin-top: .05rem; }
    .wl-state strong { display: block; font-size: .82rem; font-weight: 800; line-height: 1.3; }
    .wl-state span { display: block; margin-top: .15rem; font-size: .76rem; line-height: 1.5; font-weight: 500; }
    .wl-state.is-ok   { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
    .wl-state.is-info { background: #eff8fb; border-color: #cfe7ef; color: var(--primary-dark); }
    .wl-state.is-warn { background: #fffbeb; border-color: #fde68a; color: #92400e; }
    .wl-state.is-muted{ background: #f4f6f8; border-color: #e2e8ee; color: #475569; }

    .wl-actions { display: grid; gap: .5rem; margin-top: auto; padding-top: 1rem; }
    .wl-actions-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: .5rem; align-items: stretch; }
    .wl-actions .btn { justify-content: center; width: 100%; }
    .wl-actions form { margin: 0; }
    .wl-remove button {
        height: 100%; min-height: 38px; width: 42px; border-radius: 11px; border: 1.5px solid #fecaca;
        background: #fff; color: #b91c1c; display: grid; place-items: center; cursor: pointer;
        transition: background .15s ease, transform .15s ease;
    }
    .wl-remove button:hover { background: #fee2e2; transform: translateY(-1px); }
    .wl-remove button .ico { width: 17px; height: 17px; }
    .wl-disabled {
        display: inline-flex; align-items: center; justify-content: center; gap: .4rem; width: 100%;
        padding: .62rem .9rem; border-radius: 11px; font-size: .82rem; font-weight: 700;
        color: var(--muted); background: #f4f8fa; border: 1px dashed var(--border);
    }
    .wl-disabled .ico { width: 15px; height: 15px; }

    .wl-empty { text-align: center; padding: 3rem 1.25rem; background: var(--card); border: 1.5px dashed var(--border); border-radius: 22px; box-shadow: var(--shadow-sm); }
    .wl-empty .icon { width: 68px; height: 68px; margin: 0 auto 1rem; border-radius: 20px; display: grid; place-items: center; background: var(--primary-light); color: var(--primary); }
    .wl-empty .icon .ico { width: 32px; height: 32px; }
    .wl-empty h2 { font-size: 1.2rem; font-weight: 800; }
    .wl-empty p { color: var(--muted); margin: .35rem auto 1rem; max-width: 430px; }

    @media (max-width: 640px) {
        .wl-head { align-items: flex-start; }
        .wl-head h1 { font-size: 1.5rem; }
        .wl-head .btn { width: 100%; justify-content: center; }
        .wl-banner { padding: .75rem .85rem; gap: .7rem; }
        .wl-banner-ico { width: 36px; height: 36px; border-radius: 11px; }
        .wl-tools { flex-direction: column; align-items: stretch; gap: .6rem; }
        .wl-filters { flex-wrap: nowrap; overflow-x: auto; margin: 0 -.2rem; padding: .1rem .2rem .3rem; scrollbar-width: none; }
        .wl-filters::-webkit-scrollbar { display: none; }
        .wl-chip { flex: none; }
        .wl-grid { gap: .95rem; }
        .wl-thumb { aspect-ratio: 21 / 9; }
        .wl-body { padding: .9rem .95rem 1rem; }
    }
    @media (prefers-reduced-motion: reduce) {
        .wl-card, .wl-thumb img, .wl-remove button, .wl-chip { transition: none; }
    }
</style>

<div class="wl-head">
    <div>
        <h1>Wishlist Saya</h1>
        <p>Proyek yang kamu simpan ada di sini, tinggal buka lagi kapan pun kamu mau.</p>
    </div>
    <a href="/projects" class="btn btn-outline btn-sm"><?= icon('folder') ?> Jelajahi Katalog</a>
</div>

<div class="wl-banner <?= $warActive ? 'is-live' : '' ?>" role="status">
    <span class="wl-banner-ico"><?= icon($warActive ? 'check-circle' : 'calendar') ?></span>
    <div class="wl-banner-txt">
        <strong><?= $warActive ? 'Periode klaim sedang dibuka' : 'Periode klaim belum dibuka' ?></strong>
        <span>
            <?= $warActive
                ? 'Proyek berlabel “Bisa diklaim sekarang” bisa langsung kamu klaim dari halaman ini.'
                : 'Kamu tetap bisa menyimpan dan mempelajari proyek. Tombol klaim muncul saat periode klaim dibuka.' ?>
        </span>
    </div>
</div>

<?php if ($total === 0): ?>
<div class="wl-empty">
    <div class="icon"><?= icon('bookmark') ?></div>
    <h2>Wishlist masih kosong</h2>
    <p>Belum ada proyek yang kamu simpan. Lihat katalog, lalu tekan <strong>Tambah ke Wishlist</strong> di proyek yang menarik buatmu.</p>
    <a href="/projects" class="btn btn-primary"><?= icon('search') ?> Cari Proyek</a>
</div>
<?php else: ?>

<div class="wl-tools">
    <p class="wl-count"><b><?= $total ?></b> proyek tersimpan</p>
    <div class="wl-filters" role="group" aria-label="Saring wishlist">
        <button type="button" class="wl-chip is-active" data-filter="all" aria-pressed="true">Semua <i><?= $total ?></i></button>
        <?php if ($cnt['open'] > 0): ?>
        <button type="button" class="wl-chip" data-filter="open" aria-pressed="false">Bisa diklaim <i><?= $cnt['open'] ?></i></button>
        <?php endif; ?>
        <?php if ($cnt['mine'] > 0): ?>
        <button type="button" class="wl-chip" data-filter="mine" aria-pressed="false">Klaim saya <i><?= $cnt['mine'] ?></i></button>
        <?php endif; ?>
        <?php if ($cnt['closed'] > 0): ?>
        <button type="button" class="wl-chip" data-filter="closed" aria-pressed="false">Tidak bisa diklaim <i><?= $cnt['closed'] ?></i></button>
        <?php endif; ?>
    </div>
</div>

<div class="wl-grid" id="wl-grid">
    <?php foreach ($items as $it):
        $w = $it['w'];
        $projectId = (int) $w['project_id'];
        $memberCount = (int) ($w['member_count'] ?? 0);
    ?>
    <article class="wl-card<?= $it['group'] === 'closed' ? ' is-closed' : '' ?>" data-group="<?= e($it['group']) ?>">
        <?php if ($it['isPublished']): ?>
        <a href="/projects/<?= e($w['slug']) ?>" class="wl-thumb" aria-label="Lihat detail <?= e($w['title']) ?>">
        <?php else: ?>
        <div class="wl-thumb">
        <?php endif; ?>
            <?= project_thumb($w) ?>
            <span class="wl-bookmark" title="Tersimpan di wishlist"><?= icon('bookmark-check') ?></span>
        <?php if ($it['isPublished']): ?>
        </a>
        <?php else: ?>
        </div>
        <?php endif; ?>

        <div class="wl-body">
            <div class="wl-badges">
                <span class="badge badge-primary"><?= category_icon($w['category_icon'] ?? null) ?> <?= e($w['category_name'] ?? 'Lainnya') ?></span>
                <?php if (!empty($w['semester_name'])): ?>
                <span class="badge badge-secondary"><?= e($w['semester_name']) ?></span>
                <?php endif; ?>
            </div>

            <h3>
                <?php if ($it['isPublished']): ?>
                <a href="/projects/<?= e($w['slug']) ?>"><?= e($w['title']) ?></a>
                <?php else: ?>
                <?= e($w['title']) ?>
                <?php endif; ?>
            </h3>

            <div class="wl-meta">
                <span><?= icon('graduation') ?> <span><b>Mata kuliah:</b> <?= e($w['course_name'] ?: 'Belum ditentukan') ?></span></span>
                <?php if ($memberCount > 0): ?>
                <span><?= icon('users') ?> <span><?= $memberCount ?> anggota<?= !empty($w['leader_name']) ? ' · Ketua: ' . e($w['leader_name']) : '' ?></span></span>
                <?php endif; ?>
            </div>

            <div class="wl-state is-<?= e($it['tone']) ?>">
                <?= icon($it['ico']) ?>
                <div>
                    <strong><?= e($it['label']) ?></strong>
                    <span><?= e($it['note']) ?></span>
                </div>
            </div>

            <div class="wl-actions">
                <?php if ($it['claimedByMe'] && !empty($w['my_claim_id'])): ?>
                <a href="/claims/<?= (int) $w['my_claim_id'] ?>" class="btn btn-primary"><?= icon('ticket') ?> Lihat Tiket Klaim</a>
                <?php elseif ($it['canClaim']): ?>
                <form method="POST" action="/wishlists/<?= $projectId ?>/claim"
                      data-confirm="Klaim akan diproses sesuai ketentuan Project War."
                      data-confirm-title="Klaim proyek ini?"
                      data-confirm-ok="Ya, klaim proyek"
                      data-confirm-detail="<?= e($w['title']) ?>">
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                    <button type="submit" class="btn btn-primary"><?= icon('ticket') ?> Klaim Proyek</button>
                </form>
                <?php endif; ?>

                <div class="wl-actions-row">
                    <?php if ($it['isPublished']): ?>
                    <a href="/projects/<?= e($w['slug']) ?>" class="btn btn-outline btn-sm"><?= icon('eye') ?> Lihat Detail Proyek</a>
                    <?php else: ?>
                    <span class="wl-disabled"><?= icon('eye-off') ?> Detail tidak tersedia</span>
                    <?php endif; ?>
                    <form class="wl-remove" method="POST" action="/wishlists/<?= $projectId ?>/remove"
                          data-confirm="Proyek ini akan dihapus dari daftar wishlist kamu."
                          data-confirm-title="Hapus dari wishlist?"
                          data-confirm-ok="Ya, hapus"
                          data-confirm-variant="danger"
                          data-confirm-detail="<?= e($w['title']) ?>">
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <button type="submit" aria-label="Hapus <?= e($w['title']) ?> dari wishlist" title="Hapus dari wishlist"><?= icon('trash') ?></button>
                    </form>
                </div>
            </div>
        </div>
    </article>
    <?php endforeach; ?>
</div>
<p class="wl-filter-empty" id="wl-filter-empty" hidden>Tidak ada proyek pada kategori ini.</p>

<script nonce="<?= e(csp_nonce()) ?>">
(function () {
    var chips = document.querySelectorAll('.wl-chip');
    var cards = document.querySelectorAll('.wl-card');
    var empty = document.getElementById('wl-filter-empty');
    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            var f = chip.getAttribute('data-filter');
            var shown = 0;
            chips.forEach(function (c) {
                var on = c === chip;
                c.classList.toggle('is-active', on);
                c.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            cards.forEach(function (card) {
                var ok = f === 'all' || card.getAttribute('data-group') === f;
                card.hidden = !ok;
                if (ok) shown++;
            });
            if (empty) empty.hidden = shown > 0;
        });
    });
})();
</script>
<?php endif; ?>
