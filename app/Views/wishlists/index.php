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
?>
<style>
    .wl-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.1rem; }
    .wl-head h1 { font-size: 1.75rem; font-weight: 800; letter-spacing: -.5px; }
    .wl-head p { color: var(--muted); margin-top: .2rem; max-width: 650px; }
    .wl-head .btn { flex: none; }

    .wl-banner {
        display: flex; align-items: flex-start; gap: .8rem; flex-wrap: wrap;
        padding: .95rem 1.1rem; margin-bottom: 1.2rem;
        background: linear-gradient(135deg, #e3f3f7, #f5fbfd);
        border: 1px solid rgba(3,121,146,.24); border-radius: 16px;
        font-size: .86rem; color: var(--muted); line-height: 1.55;
    }
    .wl-banner .ico { width: 20px; height: 20px; flex: none; color: var(--primary); margin-top: .1rem; }
    .wl-banner strong { color: var(--text); }
    .wl-banner .wl-period {
        display: inline-flex; align-items: center; gap: .35rem; margin-left: auto;
        font-size: .76rem; font-weight: 800; color: var(--primary-dark);
        background: #fff; border: 1px solid var(--border); border-radius: 999px;
        padding: .3rem .75rem; white-space: nowrap;
    }
    .wl-period.is-live { color: #065f46; background: #d1fae5; border-color: #a7f3d0; }

    .wl-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(285px, 1fr)); gap: 1.15rem; }
    .wl-card {
        display: flex; flex-direction: column; overflow: hidden;
        background: var(--card); border: 1.5px solid var(--border); border-radius: 20px;
        box-shadow: var(--shadow-sm);
        transition: transform .25s cubic-bezier(.16,1,.3,1), box-shadow .25s ease, border-color .25s ease;
    }
    .wl-card:hover { transform: translateY(-4px); box-shadow: 0 18px 38px rgba(3,121,146,.14); border-color: rgba(3,121,146,.32); }
    .wl-thumb { position: relative; display: block; aspect-ratio: 16 / 10; background: linear-gradient(135deg, #dff1f6, #f4fbfd); overflow: hidden; }
    .wl-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .45s ease; }
    .wl-card:hover .wl-thumb img { transform: scale(1.05); }
    .wl-thumb .thumb-icon { position: absolute; inset: 0; display: grid; place-items: center; }
    .wl-thumb .thumb-icon .ico { width: 52px; height: 52px; color: var(--primary); }
    .wl-thumb .wl-status { position: absolute; top: .7rem; left: .7rem; z-index: 2; }
    .wl-thumb .wl-bookmark {
        position: absolute; top: .65rem; right: .65rem; z-index: 2;
        width: 34px; height: 34px; border-radius: 11px; display: grid; place-items: center;
        background: rgba(255,255,255,.92); color: var(--primary); border: 1px solid rgba(3,121,146,.18);
        box-shadow: 0 5px 14px rgba(2,37,51,.12);
    }
    .wl-bookmark .ico { width: 16px; height: 16px; }

    .wl-body { display: flex; flex-direction: column; flex: 1; padding: 1rem 1.1rem 1.15rem; }
    .wl-badges { display: flex; flex-wrap: wrap; gap: .35rem; margin-bottom: .55rem; }
    .wl-body h3 { font-size: 1.04rem; font-weight: 800; letter-spacing: -.2px; line-height: 1.32; }
    .wl-body h3 a { color: inherit; }
    .wl-body h3 a:hover { color: var(--primary); }
    .wl-meta { display: grid; gap: .28rem; margin-top: .55rem; font-size: .8rem; color: var(--muted); }
    .wl-meta span { display: flex; align-items: center; gap: .42rem; }
    .wl-meta .ico { width: 14px; height: 14px; color: var(--primary); flex: none; }
    .wl-note { margin-top: .65rem; padding: .5rem .65rem; border-radius: 10px; font-size: .76rem; font-weight: 600; background: #f4fafc; color: var(--muted); border: 1px dashed var(--border); }
    .wl-note.is-warn { background: #fffbeb; color: #92400e; border-color: #fde68a; }
    .wl-note.is-ok { background: #ecfdf5; color: #065f46; border-color: #a7f3d0; }

    .wl-actions { display: grid; gap: .45rem; margin-top: auto; padding-top: 1rem; }
    .wl-actions-row { display: grid; grid-template-columns: 1fr auto; gap: .45rem; }
    .wl-actions .btn { justify-content: center; }
    .wl-remove button {
        width: 38px; height: 38px; border-radius: 11px; border: 1.5px solid #fecaca;
        background: #fff; color: #b91c1c; display: grid; place-items: center; cursor: pointer;
        transition: background .15s ease, transform .15s ease;
    }
    .wl-remove button:hover { background: #fee2e2; transform: translateY(-1px); }
    .wl-remove button .ico { width: 17px; height: 17px; }
    .wl-disabled {
        display: inline-flex; align-items: center; justify-content: center; gap: .4rem; width: 100%;
        padding: .62rem .9rem; border-radius: 11px; font-size: .84rem; font-weight: 700;
        color: var(--muted); background: #f4f8fa; border: 1px dashed var(--border);
    }
    .wl-empty { text-align: center; padding: 3rem 1.25rem; background: var(--card); border: 1.5px dashed var(--border); border-radius: 22px; box-shadow: var(--shadow-sm); }
    .wl-empty .icon { width: 68px; height: 68px; margin: 0 auto 1rem; border-radius: 20px; display: grid; place-items: center; background: var(--primary-light); color: var(--primary); }
    .wl-empty .icon .ico { width: 32px; height: 32px; }
    .wl-empty h2 { font-size: 1.2rem; font-weight: 800; }
    .wl-empty p { color: var(--muted); margin: .35rem auto 1rem; max-width: 430px; }

    @media (max-width: 640px) {
        .wl-head { align-items: flex-start; }
        .wl-head .btn { width: 100%; justify-content: center; }
        .wl-banner .wl-period { margin-left: 0; }
    }
    @media (prefers-reduced-motion: reduce) {
        .wl-card, .wl-thumb img, .wl-remove button { transition: none; }
    }
</style>

<div class="wl-head">
    <div>
        <h1>Wishlist Saya</h1>
        <p>Simpan proyek yang kamu minati dan buka kembali kapan saja.</p>
    </div>
    <a href="/projects" class="btn btn-outline btn-sm"><?= icon('folder') ?> Jelajahi Katalog</a>
</div>

<div class="wl-banner">
    <?= icon('shield') ?>
    <span class="wl-period <?= $warActive ? 'is-live' : '' ?>">
        <?= icon('calendar') ?> <?= $warActive ? 'Periode klaim dibuka' : 'Periode klaim belum dibuka' ?>
    </span>
</div>

<?php if ($total === 0): ?>
<div class="wl-empty">
    <div class="icon"><?= icon('bookmark') ?></div>
    <h2>Wishlist masih kosong</h2>
    <p>Belum ada proyek yang kamu simpan. Telusuri katalog dan tekan tombol <strong>Tambah ke Wishlist</strong> pada proyek yang kamu minati.</p>
    <a href="/projects" class="btn btn-primary"><?= icon('search') ?> Cari Proyek</a>
</div>
<?php else: ?>
<div class="wl-grid">
    <?php foreach ($wishlists as $w):
        $projectId   = (int) $w['project_id'];
        $isPublished = !empty($w['is_published']);
        $claimedByMe = (int) ($w['claimed_by_me'] ?? 0) > 0;
        $claimCount  = (int) ($w['claim_count'] ?? 0);
        $memberCount = (int) ($w['member_count'] ?? 0);
        $claimable   = (int) ($w['is_claimable'] ?? 1) === 1;
        $semesterMatches = !empty($w['is_all_semesters'])
            ? !empty($allSemesterEligible)
            : ((int) ($studentSemester['id'] ?? 0) > 0
                && (int) ($w['semester_id'] ?? 0) === (int) ($studentSemester['id'] ?? 0));
        $takenByOther = !$claimedByMe && $claimCount > 0;
        if (!$isPublished) {
            $statusClass = 'badge-secondary';
            $statusLabel = 'Tidak tersedia lagi';
            $noteClass   = 'is-warn';
            $note        = 'Proyek ini sudah tidak dipublikasikan admin.';
        } elseif ($claimedByMe) {
            $statusClass = 'badge-success';
            $statusLabel = 'Sudah kamu klaim';
            $noteClass   = 'is-ok';
            $note        = 'Selamat! Proyek ini sudah menjadi milikmu. Buka tiket digital untuk melihat bukti klaim.';
        } elseif ($takenByOther) {
            $statusClass = 'badge-warning';
            $statusLabel = 'Sudah diklaim';
            $noteClass   = 'is-warn';
            $note        = 'Proyek ini sudah diklaim mahasiswa lain dan tidak tersedia lagi.';
        } elseif (!$claimable) {
            $statusClass = 'badge-secondary';
            $statusLabel = 'Tidak dibuka';
            $noteClass   = 'is-warn';
            $note        = 'Admin belum membuka proyek ini untuk klaim.';
        } elseif (!$semesterMatches) {
            $statusClass = 'badge-secondary';
            $statusLabel = 'Belum memenuhi syarat klaim';
            $noteClass   = 'is-warn';
            $note        = !empty($w['is_all_semesters'])
                ? 'Kelompok harus memiliki Ketua Kelompok aktif dengan semester yang dapat dihitung untuk mengklaim proyek Semua Semester.'
                : 'Proyek ini diperuntukkan bagi mahasiswa ' . ($w['semester_name'] ?? 'semester lain') . '.';
        } elseif ($hasClaim) {
            $statusClass = 'badge-info';
            $statusLabel = 'Tersedia';
            $noteClass   = '';
            $note        = 'Kamu sudah memiliki proyek pada semester ini, sehingga tidak dapat mengklaim proyek lain.';
        } elseif ($warActive) {
            $statusClass = 'badge-success';
            $statusLabel = 'Tersedia sekarang';
            $noteClass   = 'is-ok';
            $note        = 'Periode klaim sedang dibuka. Buka detail proyek untuk melakukan klaim.';
        } else {
            $statusClass = 'badge-info';
            $statusLabel = 'Tersedia';
            $noteClass   = '';
            $note        = 'Proyek masih tersedia. Buka detail untuk mempelajari proyek dan klaim saat periode aktif.';
        }
    ?>
    <article class="wl-card">
        <?php if ($isPublished): ?>
        <a href="/projects/<?= e($w['slug']) ?>" class="wl-thumb" aria-label="Lihat detail <?= e($w['title']) ?>">
        <?php else: ?>
        <div class="wl-thumb">
        <?php endif; ?>
            <?= project_thumb($w) ?>
            <span class="wl-status"><span class="badge <?= e($statusClass) ?>"><?= e($statusLabel) ?></span></span>
            <span class="wl-bookmark" title="Tersimpan di wishlist"><?= icon('bookmark-check') ?></span>
        <?php if ($isPublished): ?>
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
                <?php if ($isPublished): ?>
                <a href="/projects/<?= e($w['slug']) ?>"><?= e($w['title']) ?></a>
                <?php else: ?>
                <?= e($w['title']) ?>
                <?php endif; ?>
            </h3>

            <div class="wl-meta">
                <span><?= icon('users-class') ?> <b>Mata kuliah:</b> <?= e($w['course_name'] ?: 'Belum ditentukan') ?></span>
                <span><?= icon('calendar') ?> <b>Semester:</b> <?= e($w['semester_name'] ?: 'Belum ditentukan') ?></span>
                <?php if ($memberCount > 0): ?>
                <span><?= icon('users') ?> <?= $memberCount ?> anggota<?= !empty($w['leader_name']) ? ' · Ketua: ' . e($w['leader_name']) : '' ?></span>
                <?php endif; ?>
            </div>

            <p class="wl-note <?= e($noteClass) ?>"><?= e($note) ?></p>

            <div class="wl-actions">
                <?php if ($claimedByMe && !empty($w['my_claim_id'])): ?>
                <a href="/claims/<?= (int) $w['my_claim_id'] ?>" class="btn btn-primary btn-block"><?= icon('ticket') ?> Lihat Tiket Klaim</a>
                <?php elseif (!$isPublished): ?>
                <span class="wl-disabled"><?= icon('ban') ?> Proyek tidak tersedia</span>
                <?php elseif ($takenByOther): ?>
                <span class="wl-disabled"><?= icon('lock') ?> Sudah diklaim mahasiswa lain</span>
                <?php elseif (!$claimable): ?>
                <span class="wl-disabled"><?= icon('lock') ?> Proyek belum dibuka untuk klaim</span>
                <?php elseif (!$semesterMatches): ?>
                <span class="wl-disabled"><?= icon('calendar') ?> <?= !empty($w['is_all_semesters']) ? 'Tentukan Ketua Kelompok terlebih dahulu' : 'Semester proyek tidak sesuai' ?></span>
                <?php elseif ($hasClaim): ?>
                <span class="wl-disabled"><?= icon('check-circle') ?> Kamu sudah punya proyek semester ini</span>
                <?php elseif ($warActive): ?>
                <form method="POST" action="/wishlists/<?= $projectId ?>/claim"
                      data-confirm="Klaim akan diproses sesuai ketentuan Project War."
                      data-confirm-title="Klaim proyek ini?"
                      data-confirm-ok="Ya, klaim proyek"
                      data-confirm-detail="<?= e($w['title']) ?>">
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                    <button type="submit" class="btn btn-primary btn-block"><?= icon('ticket') ?> Klaim Proyek</button>
                </form>
                <?php else: ?>
                <a href="/projects/<?= e($w['slug']) ?>" class="btn btn-outline btn-block"><?= icon('eye') ?> Lihat Detail Proyek</a>
                <?php endif; ?>

                <div class="wl-actions-row">
                    <?php if ($isPublished): ?>
                    <a href="/projects/<?= e($w['slug']) ?>" class="btn btn-outline btn-sm"><?= icon('eye') ?> Lihat Detail</a>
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
<?php endif; ?>
