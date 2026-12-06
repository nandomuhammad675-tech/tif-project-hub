<?php
/**
 * @var array       $project
 * @var array       $images
 * @var array       $members
 * @var array|null  $claimInfo
 * @var array|null  $groupClaim
 * @var bool        $canEdit
 * @var bool        $isTaken
 * @var bool        $semesterMatches
 * @var bool        $isClaimable
 * @var bool        $warActive
 * @var bool        $isWishlisted
 * @var string      $csrf
 */
$imageUrls = array_map(fn($im) => \App\Helpers\ImageUploader::url($im['filename']), $images ?? []);
$imgCount  = count($imageUrls);
?>
<style>
    /* =====================================================================
       Detail proyek: layout terstruktur, efek & animasi (scoped ke .pd)
       ===================================================================== */
    .pd { position: relative; isolation: isolate; --mx: 50%; --my: 50%; }

    /* ---------- Latar aura laut mengambang ---------- */
    .pd-bg { position: absolute; inset: -30px -24px auto -24px; height: 600px; overflow: hidden; pointer-events: none; z-index: -1; }
    .pd-bg i { position: absolute; border-radius: 50%; filter: blur(64px); opacity: .52; }
    .pd-bg i:nth-child(1) { width: 360px; height: 360px; left: -70px; top: 30px; background: radial-gradient(circle, rgba(41,156,184,.55), transparent 70%); }
    .pd-bg i:nth-child(2) { width: 440px; height: 440px; right: -90px; top: -40px; background: radial-gradient(circle, rgba(3,121,146,.42), transparent 70%); }
    .pd-bg i:nth-child(3) { width: 280px; height: 280px; left: 42%; top: 310px; background: radial-gradient(circle, rgba(94,200,220,.45), transparent 70%); }

    /* ---------- Topbar (kembali + statistik ringkas) ---------- */
    .pd-topbar {
        display: flex; align-items: center; justify-content: space-between;
        flex-wrap: wrap; gap: .75rem 1rem; margin-bottom: 1.15rem;
    }
    .pd-back {
        position: relative; display: inline-flex; align-items: center; gap: .45rem;
        padding: .42rem .9rem .42rem .75rem; border-radius: 999px;
        background: rgba(255,255,255,.85); border: 1px solid var(--border);
        box-shadow: var(--shadow-sm); color: var(--text); font-weight: 700; font-size: .84rem;
        transition: transform .22s ease, border-color .22s ease, color .22s ease, box-shadow .22s ease;
    }
    .pd-back .ico { width: 16px; height: 16px; transition: transform .28s cubic-bezier(.34,1.56,.64,1); }
    .pd-back:hover { transform: translateX(-2px); border-color: var(--primary); color: var(--primary); box-shadow: 0 8px 20px rgba(3,121,146,.12); }
    .pd-back:hover .ico { transform: translateX(-4px); }

    .pd-stats { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
    .pd-stat-pill {
        display: inline-flex; align-items: center; gap: .38rem;
        padding: .38rem .78rem; border-radius: 999px;
        background: rgba(255,255,255,.85); border: 1px solid var(--border);
        font-size: .78rem; font-weight: 700; color: var(--muted);
        box-shadow: var(--shadow-sm);
        transition: transform .22s ease, border-color .22s ease, color .22s ease;
    }
    .pd-stat-pill:hover { transform: translateY(-2px); border-color: rgba(3,121,146,.35); color: var(--primary-dark); }
    .pd-stat-pill .ico { width: 14px; height: 14px; color: var(--primary); }
    .pd-stat-pill b { color: var(--text); font-weight: 800; }

    /* ---------- Galeri 3D + Preview Kosong Orbital ---------- */
    .pd .detail-header { gap: 1.75rem; align-items: start; }
    .pd .gallery { position: relative; }
    .pd .gallery-main {
        transform: perspective(950px) rotateX(var(--rx, 0deg)) rotateY(var(--ry, 0deg));
        transition: transform .18s ease-out, box-shadow .32s ease, border-color .32s ease;
        will-change: transform;
        background: linear-gradient(135deg, #dff1f6 0%, #f4fbfd 52%, #d3ecf4 100%);
        background-size: 200% 200%;
        border: 1.5px solid rgba(3,121,146,.18);
        box-shadow: 0 18px 44px rgba(2,37,51,.12);
    }
    .pd .gallery-main:hover {
        box-shadow: 0 26px 60px rgba(3,121,146,.24);
        border-color: rgba(3,121,146,.4);
    }
    .pd .gallery-main .zoom-hint {
        z-index: 4;
        transition: transform .25s ease, background .25s ease;
    }
    .pd .gallery-main:hover .zoom-hint { transform: translateY(-3px); background: rgba(3,121,146,.9); }
    .pd-gal-count {
        position: absolute; top: .85rem; left: .85rem; z-index: 4;
        display: inline-flex; align-items: center; gap: .35rem;
        padding: .3rem .72rem; border-radius: 999px;
        background: rgba(2,26,38,.66); backdrop-filter: blur(8px);
        color: #fff; font-size: .74rem; font-weight: 800; letter-spacing: .02em;
    }
    /* sorotan cahaya mengikuti kursor */
    .pd .gallery-main::after {
        content: ""; position: absolute; inset: 0; z-index: 3; pointer-events: none;
        opacity: 0; transition: opacity .3s ease;
        background: radial-gradient(420px circle at var(--gx, 50%) var(--gy, 50%), rgba(255,255,255,.42), transparent 60%);
    }
    .pd .gallery-main:hover::after { opacity: 1; }
    .pd-shine {
        position: absolute; top: 0; bottom: 0; left: -65%; width: 42%; z-index: 3; pointer-events: none;
        background: linear-gradient(100deg, transparent, rgba(255,255,255,.55), transparent);
        transform: skewX(-18deg);
    }

    /* Placeholder orbital saat proyek belum memiliki foto */
    .pd-empty-grid {
        position: absolute; inset: 0; pointer-events: none; opacity: .45;
        background-image: radial-gradient(rgba(3,121,146,.22) 1px, transparent 1px);
        background-size: 22px 22px;
        mask-image: radial-gradient(circle at center, #000 25%, transparent 78%);
        -webkit-mask-image: radial-gradient(circle at center, #000 25%, transparent 78%);
    }
    .pd .gallery-main.is-empty { cursor: default; }
    .pd .gallery-main .thumb-icon {
        position: relative; z-index: 2;
        width: 108px; height: 108px; border-radius: 30px;
        background: rgba(255,255,255,.92);
        box-shadow: 0 20px 44px rgba(3,121,146,.24), 0 0 0 10px rgba(255,255,255,.45);
    }
    .pd .gallery-main .thumb-icon .ico { width: 48px; height: 48px; }
    .pd-ring {
        position: absolute; left: 50%; top: 50%; border-radius: 50%;
        border: 1.5px dashed rgba(3,121,146,.32);
        transform: translate(-50%, -50%); pointer-events: none;
    }
    .pd-ring.r1 { width: 196px; height: 196px; }
    .pd-ring.r2 { width: 286px; height: 286px; border-color: rgba(41,156,184,.28); }
    .pd-ring.r3 { width: 384px; height: 384px; border-color: rgba(94,200,220,.24); }
    .pd-ring.r1::before, .pd-ring.r2::before {
        content: ""; position: absolute; top: -5px; left: 50%; transform: translateX(-50%);
        width: 9px; height: 9px; border-radius: 50%; background: var(--primary);
        box-shadow: 0 0 12px rgba(3,121,146,.7);
    }
    .pd-ring.r2::before { background: var(--accent); width: 8px; height: 8px; top: auto; bottom: -4px; }
    .pd-empty-label {
        position: absolute; bottom: .9rem; left: 50%; transform: translateX(-50%); z-index: 3;
        display: inline-flex; align-items: center; gap: .4rem; white-space: nowrap;
        padding: .34rem .85rem; border-radius: 999px;
        background: rgba(255,255,255,.88); border: 1px solid rgba(3,121,146,.16);
        backdrop-filter: blur(8px); box-shadow: 0 6px 16px rgba(2,37,51,.08);
        font-size: .75rem; font-weight: 700; color: var(--primary-dark);
    }
    .pd-empty-label .ico { width: 14px; height: 14px; color: var(--primary); }

    .pd .gallery-thumbs button {
        border-radius: 14px;
        transition: transform .22s cubic-bezier(.34,1.56,.64,1), box-shadow .22s ease, border-color .22s ease, opacity .2s ease;
    }
    .pd .gallery-thumbs button:hover { transform: translateY(-4px) scale(1.05); box-shadow: 0 10px 22px rgba(3,121,146,.24); }

    /* ---------- Panel Informasi Proyek (kolom kanan) ---------- */
    .pd-info {
        position: relative; overflow: hidden;
        background: rgba(255,255,255,.92); backdrop-filter: blur(10px);
        border: 1.5px solid var(--border); border-radius: 24px;
        padding: 1.55rem 1.65rem; box-shadow: var(--shadow);
        --mx: 50%; --my: 50%;
        background-image: radial-gradient(340px circle at var(--mx) var(--my), rgba(41,156,184,.08), transparent 65%);
        transition: box-shadow .3s ease, border-color .3s ease;
    }
    .pd-info::before {
        content: ""; position: absolute; left: 0; right: 0; top: 0; height: 4px;
        background: linear-gradient(90deg, #024c5d, #037992, #299cb8, #5ec8dc);
    }
    .pd-info:hover { box-shadow: 0 18px 44px rgba(3,121,146,.13); border-color: rgba(3,121,146,.28); }

    /* ---------- Lencana ---------- */
    .pd .detail-meta { margin-bottom: .75rem; }
    .pd .detail-meta .badge {
        padding: .28rem .72rem; font-size: .74rem;
        transition: transform .22s cubic-bezier(.34,1.56,.64,1), box-shadow .22s ease; cursor: default;
    }
    .pd .detail-meta .badge:hover { transform: translateY(-3px) scale(1.06); box-shadow: 0 8px 16px rgba(3,121,146,.18); }
    .pd .detail-meta .badge .ico { width: 13px; height: 13px; }
    .pd-dot::before {
        content: ""; width: 7px; height: 7px; border-radius: 50%; background: #10b981;
        display: inline-block; margin-right: .32rem; box-shadow: 0 0 0 0 rgba(16,185,129,.6);
    }

    /* ---------- Judul & lead ---------- */
    .pd-title-wrap { display: inline-block; max-width: 100%; margin: 0 0 .85rem; }
    .pd-title { font-size: 1.85rem; font-weight: 800; letter-spacing: -.7px; line-height: 1.18; margin: 0 0 .45rem; color: var(--primary-dark); }
    @supports ((-webkit-background-clip: text) or (background-clip: text)) {
        .pd-title {
            background: linear-gradient(90deg, #024c5d, #037992, #299cb8, #037992, #024c5d);
            background-size: 220% 100%;
            -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;
        }
    }
    .pd-bar { display: block; width: 100%; height: 4px; border-radius: 4px; margin: 0; background: linear-gradient(90deg, #024c5d, #037992, #299cb8, #5ec8dc); transform-origin: left; }
    .pd-lead { font-size: .95rem; color: var(--muted); line-height: 1.62; margin: 0; }

    /* ---------- Daftar info terstruktur ---------- */
    .pd .detail-info-list {
        display: grid; gap: .35rem; margin: 1.15rem 0 1.2rem;
        padding: .9rem 0; border-top: 1px dashed var(--border); border-bottom: 1px dashed var(--border);
    }
    .pd .detail-info-list li {
        border-bottom: 0; padding: .55rem .7rem; border-radius: 14px; border: 1px solid transparent;
        transition: background .22s ease, box-shadow .22s ease, border-color .22s ease, transform .22s ease;
    }
    .pd .detail-info-list li:hover {
        background: #f6fbfd; border-color: var(--border);
        box-shadow: 0 6px 18px rgba(3,121,146,.08);
        transform: translateX(3px);
    }
    .pd-ico {
        width: 34px; height: 34px; border-radius: 11px; display: grid; place-items: center; flex: none;
        color: var(--primary); background: var(--primary-light);
        transition: transform .32s cubic-bezier(.34,1.56,.64,1), background .22s ease, color .22s ease;
    }
    .pd-ico .ico { width: 17px; height: 17px; }
    .pd .detail-info-list li:hover .pd-ico { transform: rotate(-8deg) scale(1.12); background: var(--grad); color: #fff; }
    .pd .detail-info-list li strong { min-width: 110px; font-size: .85rem; }
    .pd-val { font-size: .9rem; font-weight: 600; color: var(--text); }

    .pd .tech span {
        transition: transform .22s cubic-bezier(.34,1.56,.64,1), background .2s ease, border-color .2s ease, color .2s ease, box-shadow .2s ease;
        cursor: default;
    }
    .pd .tech span:hover {
        transform: translateY(-3px) scale(1.04);
        background: var(--primary-light); border-color: var(--primary);
        color: var(--primary-dark); box-shadow: 0 6px 14px rgba(3,121,146,.16);
    }
    .pd .member-chip {
        transition: transform .22s cubic-bezier(.34,1.56,.64,1), background .2s ease, box-shadow .2s ease, border-color .2s ease;
        border: 1px solid transparent;
    }
    .pd .member-chip:hover {
        transform: translateY(-2px); background: var(--primary-light);
        border-color: rgba(3,121,146,.22); box-shadow: 0 6px 14px rgba(3,121,146,.14);
    }
    .pd .member-chip .avatar { box-shadow: 0 0 0 2px #fff; }
    .pd .member-chip.is-leader { background: #fffbeb; border-color: #fde68a; color: #92400e; }
    .pd .member-chip.is-leader .avatar { background: linear-gradient(135deg, #d97706, #f59e0b); }
    .pd .member-chip.is-leader:hover { background: #fef3c7; border-color: #f59e0b; }

    /* ---------- Panel aksi terpisah (Status Klaim + Tombol Link & Wishlist) ---------- */
    .pd-action-panel { display: grid; gap: .85rem; }
    .pd-claim-strip {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .6rem .8rem;
        padding: .75rem .95rem; border-radius: 14px;
        background: #f4f9fb; border: 1px solid var(--border);
    }
    .pd-claim-strip.is-mine { background: #ecfdf5; border-color: #a7f3d0; }
    .pd-claim-strip.is-taken { background: #fffbeb; border-color: #fde68a; }
    .pd-claim-strip.is-open { background: linear-gradient(135deg, #e8f6fa, #f5fbfd); border-color: rgba(3,121,146,.28); }
    .pd-claim-info { display: flex; align-items: center; gap: .55rem; font-size: .84rem; font-weight: 700; color: var(--text); }
    .pd-claim-strip.is-taken .pd-claim-info { color: #92400e; }
    .pd-claim-strip.is-mine .pd-claim-info { color: #065f46; }
    .pd-claim-note { font-size: .76rem; font-weight: 600; color: var(--muted); }

    .pd-actions { display: flex; flex-wrap: wrap; gap: .6rem; }
    .pd-actions form { margin: 0; flex: 1 1 auto; min-width: 170px; }
    .pd-actions form .btn { width: 100%; }
    .pd-actions .btn {
        flex: 1 1 auto; min-width: 160px;
        border-radius: 12px;
        transition: transform .22s cubic-bezier(.34,1.56,.64,1), box-shadow .22s ease, background .2s ease, border-color .2s ease;
    }
    .pd-actions .btn:hover { transform: translateY(-3px); box-shadow: 0 12px 24px rgba(3,121,146,.18); }
    .pd-actions .btn:active { transform: translateY(0) scale(.97); }
    .pd-actions .btn .ico { transition: transform .25s cubic-bezier(.34,1.56,.64,1); }
    .pd-actions .btn:hover .ico { transform: scale(1.16) rotate(-6deg); }

    .pd-wish-btn { background: #fff; }
    .pd-wish-btn:hover { background: #fffbeb; border-color: #fcd34d; color: #b45309; }
    .pd-star { display: inline-block; font-size: 1.05rem; line-height: 1; transition: transform .35s cubic-bezier(.34,1.56,.64,1), color .2s ease; }
    .pd-actions .btn:hover .pd-star { transform: scale(1.35) rotate(72deg); color: #f59e0b; }
    .pd-wish-on { color: #dc2626 !important; border-color: #fecaca !important; background: #fff5f5 !important; }
    .pd-wish-on:hover { background: #fee2e2 !important; border-color: #fca5a5 !important; color: #b91c1c !important; }
    .pd-wish-on .pd-star { color: #f59e0b; }

    /* ---------- Kartu deskripsi ---------- */
    .pd-desc {
        position: relative; overflow: hidden;
        border-radius: 22px; padding: 1.5rem 1.65rem;
        --mx: 50%; --my: 50%;
        background-image: radial-gradient(360px circle at var(--mx) var(--my), rgba(41,156,184,.08), transparent 65%);
        transition: box-shadow .3s ease, transform .3s ease, border-color .3s ease;
    }
    .pd-desc::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 5px; background: var(--grad); }
    .pd-desc:hover { box-shadow: 0 18px 44px rgba(3,121,146,.14); border-color: rgba(3,121,146,.28); }
    .pd-desc-head {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .6rem;
        margin-bottom: .95rem; padding-bottom: .8rem; border-bottom: 1px dashed var(--border);
    }
    .pd-desc-head .card-title { margin: 0; display: flex; align-items: center; gap: .65rem; }
    .pd-desc .pd-ico { width: 34px; height: 34px; }
    .pd-desc-pill {
        display: inline-flex; align-items: center; gap: .35rem;
        font-size: .74rem; font-weight: 700; color: var(--primary-dark);
        background: var(--primary-light); padding: .24rem .68rem; border-radius: 999px;
    }
    .pd-desc-pill .ico { width: 13px; height: 13px; color: var(--primary); }
    .pd-desc-body { font-size: .95rem; line-height: 1.85; white-space: pre-line; color: var(--text); }

    /* ---------- Keyframes (hanya bila gerak diizinkan) ---------- */
    @media (prefers-reduced-motion: no-preference) {
        @keyframes pdFloat { 0%,100% { transform: translateY(0) rotate(0); } 50% { transform: translateY(-10px) rotate(2deg); } }
        @keyframes pdDrift { 0%,100% { transform: translate(0,0) scale(1); } 50% { transform: translate(26px,-22px) scale(1.12); } }
        @keyframes pdMesh { 0%,100% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } }
        @keyframes pdSweep { 0%,62% { left: -65%; } 100% { left: 140%; } }
        @keyframes pdSpin { to { transform: translate(-50%, -50%) rotate(360deg); } }
        @keyframes pdGrad { to { background-position: -220% 0; } }
        @keyframes pdBar { from { transform: scaleX(0); } to { transform: scaleX(1); } }
        @keyframes pdPulse { 0% { box-shadow: 0 0 0 0 rgba(16,185,129,.6); } 70%,100% { box-shadow: 0 0 0 8px rgba(16,185,129,0); } }
        @keyframes pdBeat { 0%,100% { transform: scale(1); } 15% { transform: scale(1.32); } 30% { transform: scale(1); } 45% { transform: scale(1.18); } }
        @keyframes pdTag { from { opacity: 0; transform: translateY(8px) scale(.85); } to { opacity: 1; transform: none; } }

        .pd-bg i:nth-child(1) { animation: pdDrift 14s ease-in-out infinite; }
        .pd-bg i:nth-child(2) { animation: pdDrift 18s ease-in-out -4s infinite reverse; }
        .pd-bg i:nth-child(3) { animation: pdDrift 16s ease-in-out -8s infinite; }
        .pd .gallery-main { animation: pdMesh 9s ease-in-out infinite; }
        .pd-shine { animation: pdSweep 6.5s ease-in-out 1s infinite; }
        .pd .gallery-main .thumb-icon { animation: pdFloat 4.8s ease-in-out infinite; }
        .pd-ring.r1 { animation: pdSpin 18s linear infinite; }
        .pd-ring.r2 { animation: pdSpin 30s linear infinite reverse; }
        .pd-ring.r3 { animation: pdSpin 44s linear infinite; }
        .pd-title { animation: pdGrad 9s linear infinite; }
        .pd-bar { animation: pdBar .8s cubic-bezier(.22,1,.36,1) .45s both; }
        .pd-dot::before { animation: pdPulse 1.8s ease-out infinite; }
        .pd .tech span { animation: pdTag .48s cubic-bezier(.34,1.56,.64,1) both; }
        .pd .tech span:nth-child(1) { animation-delay: .55s; }
        .pd .tech span:nth-child(2) { animation-delay: .63s; }
        .pd .tech span:nth-child(3) { animation-delay: .71s; }
        .pd .tech span:nth-child(4) { animation-delay: .79s; }
        .pd .tech span:nth-child(n+5) { animation-delay: .87s; }
        .pd-wish-on .pd-star { animation: pdBeat 2.4s ease-in-out infinite; }
    }
    @media (max-width: 860px) {
        .pd-ring.r3 { display: none; }
        .pd-title { font-size: 1.55rem; }
        .pd .gallery-main { transform: none; }
        .pd-info { padding: 1.25rem; }
    }
    @media (max-width: 560px) {
        .pd-topbar { gap: .55rem; }
        .pd-stats { width: 100%; }
        .pd-actions form, .pd-actions .btn { min-width: 0; flex: 1 1 100%; width: 100%; }
        .pd-desc { padding: 1.15rem 1.1rem; border-radius: 18px; }
        .pd-empty-label { max-width: calc(100% - 1.5rem); white-space: normal; text-align: center; }
        .pd .detail-info-list li strong { min-width: 92px; }
    }
</style>

<div class="pd" id="pd">
    <div class="pd-bg" aria-hidden="true"><i></i><i></i><i></i></div>

    <div class="pd-topbar">
        <a href="/projects" class="back-link pd-back"><?= icon('arrow-left') ?> Kembali ke Katalog</a>
        <div class="pd-stats">
            <span class="pd-stat-pill" data-reveal="pop" data-delay="0.08"><?= icon('eye') ?> <b><?= (int) ($project['view_count'] ?? 0) ?></b> dilihat</span>
            <?php if (!empty($project['academic_year'])): ?>
            <span class="pd-stat-pill" data-reveal="pop" data-delay="0.16"><?= icon('calendar') ?> TA <b><?= e($project['academic_year']) ?></b></span>
            <?php endif; ?>
            <?php if ($imgCount > 0): ?>
            <span class="pd-stat-pill" data-reveal="pop" data-delay="0.24"><?= icon('image') ?> <b><?= $imgCount ?></b> foto</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="detail-header">
        <div class="gallery" data-gallery="<?= e(json_encode($imageUrls)) ?>">
            <div class="gallery-main<?= $imageUrls ? '' : ' is-empty' ?>" id="pd-tilt">
                <?php if ($imageUrls): ?>
                    <img src="<?= e($imageUrls[0]) ?>" alt="<?= e($project['title']) ?>">
                    <?php if ($imgCount > 1): ?>
                    <span class="pd-gal-count" id="pd-gal-count">1 / <?= $imgCount ?></span>
                    <?php endif; ?>
                    <span class="zoom-hint"><?= icon('zoom-in') ?> Klik untuk memperbesar</span>
                <?php else: ?>
                    <span class="pd-empty-grid" aria-hidden="true"></span>
                    <i class="pd-ring r3" aria-hidden="true"></i>
                    <i class="pd-ring r2" aria-hidden="true"></i>
                    <i class="pd-ring r1" aria-hidden="true"></i>
                    <span class="thumb-icon"><?= category_icon($project['category_icon'] ?? null) ?></span>
                    <span class="pd-empty-label"><?= category_icon($project['category_icon'] ?? null) ?> <?= e($project['category_name'] ?? 'Proyek TIF') ?> · Belum ada foto</span>
                <?php endif; ?>
                <span class="pd-shine" aria-hidden="true"></span>
            </div>
            <?php if ($imgCount > 1): ?>
            <div class="gallery-thumbs">
                <?php foreach ($imageUrls as $i => $u): ?>
                <button type="button" class="<?= $i === 0 ? 'active' : '' ?>" aria-label="Foto <?= $i + 1 ?>"><img src="<?= e($u) ?>" alt="" loading="lazy"></button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="pd-info">
            <div class="detail-meta">
                <span class="badge badge-primary"><?= category_icon($project['category_icon'] ?? null) ?> <?= e($project['category_name'] ?? 'Lainnya') ?></span>
                <span class="badge badge-secondary"><?= e($project['semester_name'] ?? '-') ?></span>
                <?php if ($isTaken): ?>
                    <span class="badge badge-warning">Sudah Diklaim</span>
                <?php elseif (!$isClaimable): ?>
                    <span class="badge badge-secondary">Tidak Dibuka</span>
                <?php else: ?>
                    <span class="badge badge-success pd-dot">Tersedia</span>
                <?php endif; ?>
            </div>

            <div class="pd-title-wrap">
                <h1 class="pd-title"><?= e($project['title']) ?></h1>
                <span class="pd-bar" aria-hidden="true"></span>
            </div>
            <?php if (!empty($project['short_desc'])): ?>
            <p class="pd-lead"><?= e($project['short_desc']) ?></p>
            <?php endif; ?>

            <?php if (!empty($project['course_name']) || !empty($project['technologies']) || !empty($claimInfo)): ?>
            <ul class="detail-info-list">
                <?php if (!empty($project['course_name'])): ?>
                <li>
                    <span class="pd-ico"><?= icon('graduation') ?></span>
                    <strong>Mata Kuliah</strong>
                    <span class="pd-val"><?= e($project['course_name']) ?></span>
                </li>
                <?php endif; ?>
                <?php if (!empty($project['technologies'])): ?>
                <li>
                    <span class="pd-ico"><?= icon('cpu') ?></span>
                    <strong>Teknologi</strong>
                    <span class="tech" style="display:inline-flex;gap:0.35rem;flex-wrap:wrap;">
                        <?= tech_tags($project['technologies']) ?>
                    </span>
                </li>
                <?php endif; ?>
                <?php if (!empty($claimInfo)): ?>
                <li>
                    <span class="pd-ico"><?= icon('users') ?></span>
                    <strong><?= !empty($claimInfo['group_id']) ? 'Kelompok Pengerja' : 'Pemilik Klaim' ?></strong>
                    <span class="pd-val" style="flex:1;">
                        <?php if (!empty($claimInfo['group_id'])): ?>
                        <b><?= e($claimInfo['group_name']) ?></b><br>
                        Ketua: <?= e($claimInfo['leader_name'] ?: 'Ketua Kelompok Belum Ditentukan') ?><br>
                        Anggota:
                        <?php if ($members): ?>
                            <?php foreach ($members as $index => $m): ?><?= $index ? ', ' : '' ?><?= e($m['name'] ?: 'Nama belum tersedia') ?> (NIM: <?= e($m['nim'] ?: '-') ?>)<?= strcasecmp((string) ($m['role_in_project'] ?? ''), 'Ketua') === 0 ? ' — Ketua' : '' ?><?php endforeach; ?>
                        <?php else: ?>
                            Belum ada anggota aktif yang tercatat.
                        <?php endif; ?>
                        <?php else: ?>
                        <b><?= e($claimInfo['student_name'] ?? 'Mahasiswa') ?></b>
                        <?= !empty($claimInfo['student_nim']) ? '<br>NIM: ' . e($claimInfo['student_nim']) : '' ?>
                        <?php endif; ?>
                    </span>
                </li>
                <?php endif; ?>
            </ul>
            <?php endif; ?>

            <div class="pd-action-panel">
                <?php if ($canEdit): ?>
                    <div class="pd-claim-strip is-mine">
                        <span class="pd-claim-info"><?= icon('check-circle') ?> Anda mengerjakan proyek ini</span>
                        <a href="/projects/<?= (int)$project['id'] ?>/edit" class="btn btn-primary btn-sm"><?= icon('pencil') ?> Edit Proyek</a>
                    </div>
                <?php elseif ($isTaken): ?>
                    <div class="pd-claim-strip is-taken">
                        <span class="pd-claim-info"><?= icon('lock') ?> Sudah Diklaim</span>
                        <span class="pd-claim-note">
                            Proyek ini telah diklaim oleh
                            <?= e($claimInfo['group_name'] ?? $claimInfo['student_name'] ?? 'mahasiswa lain') ?>
                            <?= empty($claimInfo['group_id']) && !empty($claimInfo['student_nim']) ? '(NIM ' . e($claimInfo['student_nim']) . ')' : '' ?>
                            untuk <?= e($claimInfo['semester_name'] ?? 'semester ini') ?>.
                        </span>
                    </div>
                <?php elseif (empty($semesterMatches)): ?>
                    <div class="pd-claim-strip is-taken">
                        <span class="pd-claim-info"><?= icon('calendar') ?> Semester proyek tidak sesuai</span>
                        <span class="pd-claim-note">Proyek ini diperuntukkan bagi mahasiswa <?= e($project['semester_name'] ?? 'semester tertentu') ?>.</span>
                        <button type="button" class="btn btn-primary btn-sm" disabled>Klaim Proyek</button>
                    </div>
                <?php elseif (!empty($groupClaim)): ?>
                    <div class="pd-claim-strip is-mine">
                        <span class="pd-claim-info"><?= icon('check-circle') ?> Kamu atau kelompokmu sudah mengklaim <?= e($groupClaim['project_title']) ?> semester ini</span>
                        <a href="/claims/<?= (int) $groupClaim['id'] ?>" class="btn btn-primary btn-sm"><?= icon('ticket') ?> Lihat Tiket</a>
                    </div>
                <?php elseif (empty($isClaimable)): ?>
                    <div class="pd-claim-strip">
                        <span class="pd-claim-info"><?= icon('lock') ?> Proyek belum dibuka untuk klaim</span>
                        <span class="pd-claim-note">Kamu tetap bisa melihat proyek ini, tapi Admin belum membuka klaimnya.</span>
                        <button type="button" class="btn btn-primary btn-sm" disabled>Klaim Proyek</button>
                    </div>
                <?php elseif (empty($warActive)): ?>
                    <div class="pd-claim-strip">
                        <span class="pd-claim-info"><?= icon('calendar') ?> Periode klaim belum dibuka</span>
                        <span class="pd-claim-note">Kamu tetap bisa melihat proyek ini. Klaim aktif saat Admin membuka Project War.</span>
                        <button type="button" class="btn btn-primary btn-sm" disabled>Klaim Proyek</button>
                    </div>
                <?php else: ?>
                    <div class="pd-claim-strip is-open">
                        <div>
                            <div class="pd-claim-info"><?= icon('ticket') ?> Proyek tersedia untuk diklaim</div>
                            <span class="pd-claim-note">Klaim sekarang, atau simpan ke Wishlist dulu untuk nanti.</span>
                        </div>
                        <form method="POST" action="/projects/<?= (int)$project['id'] ?>/claim" data-confirm="Setiap mahasiswa atau kelompok hanya dapat memiliki satu klaim per semester." data-confirm-title="Klaim proyek ini?" data-confirm-ok="Ya, klaim proyek" data-confirm-detail="<?= e($project['title']) ?>">
                            <input type="hidden" name="_token" value="<?= e($csrf ?? \App\Core\Session::getCsrfToken()) ?>">
                            <button type="submit" class="btn btn-primary btn-sm"><?= icon('ticket') ?> Klaim Proyek</button>
                        </form>
                    </div>
                <?php endif; ?>

                <div class="pd-actions">
                    <?php $safeGithub = safe_external_url($project['github_url'] ?? null); ?>
                    <?php $safeDemo = safe_external_url($project['demo_url'] ?? null); ?>
                    <?php if ($safeGithub): ?>
                    <a href="<?= e($safeGithub) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline"><?= icon('git-branch') ?> Repository GitHub</a>
                    <?php endif; ?>
                    <?php if ($safeDemo): ?>
                    <a href="<?= e($safeDemo) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary"><?= icon('external') ?> Lihat Demo</a>
                    <?php endif; ?>

                    <?php if ($isWishlisted): ?>
                        <form method="POST" action="/wishlists/<?= (int)$project['id'] ?>/remove" data-confirm="Proyek ini akan dihapus dari daftar wishlist kamu." data-confirm-title="Hapus dari wishlist?" data-confirm-ok="Ya, hapus" data-confirm-variant="danger" data-confirm-detail="<?= e($project['title']) ?>">
                            <input type="hidden" name="_token" value="<?= e($csrf ?? \App\Core\Session::getCsrfToken()) ?>">
                            <button type="submit" class="btn btn-outline pd-wish-on"><span class="pd-star"><?= icon('bookmark-check') ?></span> Sudah di Wishlist</button>
                        </form>
                    <?php else: ?>
                        <form method="POST" action="/wishlists/<?= (int)$project['id'] ?>/add">
                            <input type="hidden" name="_token" value="<?= e($csrf ?? \App\Core\Session::getCsrfToken()) ?>">
                            <button type="submit" class="btn btn-outline pd-wish-btn"><span class="pd-star"><?= icon('bookmark') ?></span> Tambah ke Wishlist</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card pd-desc">
        <div class="pd-desc-head">
            <h2 class="card-title"><span class="pd-ico"><?= icon('folder') ?></span> Deskripsi Proyek</h2>
            <span class="pd-desc-pill"><?= icon('check-circle') ?> Detail Lengkap</span>
        </div>
        <div class="pd-desc-body"><?= e($project['description']) ?></div>
    </div>
</div>

<div class="lightbox" id="lightbox" aria-modal="true" role="dialog">
    <button type="button" class="lb-btn lb-close" aria-label="Tutup">&times;</button>
    <button type="button" class="lb-btn lb-prev" aria-label="Sebelumnya">&#8249;</button>
    <img src="" alt="Foto proyek">
    <button type="button" class="lb-btn lb-next" aria-label="Berikutnya">&#8250;</button>
    <span class="lb-counter"></span>
</div>

<script nonce="<?= e(csp_nonce()) ?>">
(function () {
    var root = document.getElementById('pd');
    if (!root) return;

    /* ---------- Sinkron penghitung foto di galeri utama ---------- */
    var galCount = document.getElementById('pd-gal-count');
    var thumbs = root.querySelectorAll('.gallery-thumbs button');
    if (galCount && thumbs.length) {
        thumbs.forEach(function (btn, idx) {
            btn.addEventListener('click', function () {
                galCount.textContent = (idx + 1) + ' / ' + thumbs.length;
            });
        });
    }

    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    var fine = window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches;
    if (reduce || !fine) return;

    /* ---------- Galeri: miring 3D + sorotan cahaya ---------- */
    var tilt = document.getElementById('pd-tilt'), raf = null, px = 0, py = 0;
    if (tilt) {
        tilt.addEventListener('pointermove', function (e) {
            var r = tilt.getBoundingClientRect();
            px = (e.clientX - r.left) / r.width;
            py = (e.clientY - r.top) / r.height;
            if (raf) return;
            raf = requestAnimationFrame(function () {
                raf = null;
                tilt.style.setProperty('--ry', ((px - .5) * 9).toFixed(2) + 'deg');
                tilt.style.setProperty('--rx', ((.5 - py) * 7).toFixed(2) + 'deg');
                tilt.style.setProperty('--gx', (px * 100).toFixed(1) + '%');
                tilt.style.setProperty('--gy', (py * 100).toFixed(1) + '%');
            });
        });
        tilt.addEventListener('pointerleave', function () {
            tilt.style.setProperty('--rx', '0deg');
            tilt.style.setProperty('--ry', '0deg');
        });
    }

    /* ---------- Sorotan cahaya mengikuti kursor di panel info & deskripsi ---------- */
    root.querySelectorAll('.pd-info, .pd-desc').forEach(function (card) {
        var r2 = 0;
        card.addEventListener('pointermove', function (e) {
            var cx = e.clientX, cy = e.clientY;
            if (r2) return;
            r2 = requestAnimationFrame(function () {
                r2 = 0;
                var b = card.getBoundingClientRect();
                card.style.setProperty('--mx', ((cx - b.left) / b.width * 100).toFixed(1) + '%');
                card.style.setProperty('--my', ((cy - b.top) / b.height * 100).toFixed(1) + '%');
            });
        });
    });

    /* ---------- Blob latar bergeser halus mengikuti kursor ---------- */
    var bg = root.querySelector('.pd-bg'), t = null;
    if (bg) {
        window.addEventListener('pointermove', function (e) {
            if (t) return;
            t = requestAnimationFrame(function () {
                t = null;
                var x = (e.clientX / window.innerWidth - .5) * 24;
                var y = (e.clientY / window.innerHeight - .5) * 16;
                bg.style.transform = 'translate(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px)';
            });
        }, { passive: true });
        bg.style.transition = 'transform .6s ease-out';
    }
})();
</script>
