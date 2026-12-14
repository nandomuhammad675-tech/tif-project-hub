<?php
/**
 * Variabel di bawah dikirim dari controller (via extract/render).
 * Docblock ini hanya untuk editor (Intelephense) agar tidak menampilkan "Undefined variable".
 *
 * @var array      $categories
 * @var array      $semesters
 * @var array|null $war
 * @var string|null $warStatus
 * @var bool|null  $warActive
 * @var int|null   $availableCount
 * @var array|null $userClaim
 */
$totalProjects = 0; foreach ($categories as $c) { $totalProjects += (int) $c['total']; }
?>
<div class="hero">
    <img src="<?= asset('images/logo-jti.png') ?>" alt="JTI" class="hero-logo">
    <h1>Karya Keren Lahir<br>dari Mahasiswa TIF</h1>
    <p>Cari inspirasi, intip karya teman-temanmu, lalu amankan proyek incaranmu sebelum keduluan!</p>
    <form class="hero-search" method="GET" action="/projects">
        <input type="text" name="q" placeholder="Cari proyek, teknologi, atau ide seru…" aria-label="Cari proyek">
        <button type="submit" class="btn btn-primary">Cari</button>
    </form>
    <div class="hero-stats">
        <div><strong><?= (int) $totalProjects ?></strong>Proyek</div>
        <div><strong><?= count($categories) ?></strong>Kategori</div>
        <div><strong><?= count($semesters) ?></strong>Semester</div>
    </div>
</div>


<!-- Project War / Klaim Proyek -->
<?php
$ws       = $warStatus ?? 'closed';
$hasClaim = !empty($userClaim);
$isActive = !empty($warActive);

if ($hasClaim) {
    $headline = 'Proyekmu sudah aman! 🎉';
    $subline  = 'Kelompokmu sudah mengamankan satu proyek untuk semester ini. Selamat mengerjakan!';
} elseif ($isActive) {
    $headline = 'Project War sedang berlangsung!';
    $subline  = 'Pilih proyek yang kamu minati dan buka detailnya untuk informasi lengkap.';
} elseif ($ws === 'scheduled') {
    $headline = 'Project War segera dimulai';
    $subline  = 'Siapkan dulu proyek incaranmu. Tombol klaim aktif begitu war dibuka.';
} elseif ($ws === 'ended') {
    $headline = 'Project War telah berakhir';
    $subline  = 'Terima kasih sudah ikut! Pantau terus, periode berikutnya akan dibuka admin.';
} else {
    $headline = 'Project War belum dibuka';
    $subline  = 'Admin akan membuka periode war. Sambil menunggu, pahami aturan di atas atau jelajahi menu Proyek.';
}

$statusMap = [
    'active'    => ['Sedang berlangsung', 'is-active'],
    'scheduled' => ['Terjadwal', 'is-scheduled'],
    'ended'     => ['Selesai', 'is-closed'],
    'closed'    => ['Belum dibuka', 'is-closed'],
];
[$statusLabel, $statusCls] = $statusMap[$ws] ?? $statusMap['closed'];
?>
<style>
    .war { margin-bottom: 2.25rem; }
    .war-claim { margin-top: 2.25rem; scroll-margin-top: 96px; }

    /* ---------- Header tiap sub-bagian ---------- */
    .war-sec-head {
        display: flex; align-items: center; justify-content: space-between;
        flex-wrap: wrap; gap: .75rem 1rem; margin-bottom: 1.05rem;
    }
    .war-sec-title { display: flex; align-items: center; gap: .8rem; }
    .war-sec-ico {
        width: 42px; height: 42px; border-radius: 14px; flex: none;
        display: grid; place-items: center;
        background: var(--grad); color: #fff;
        box-shadow: 0 8px 18px rgba(3,121,146,.22);
        transition: transform .35s cubic-bezier(.34,1.56,.64,1);
    }
    .war-sec-head:hover .war-sec-ico { transform: rotate(-6deg) scale(1.06); }
    .war-sec-ico svg { width: 20px; height: 20px; }
    .war-sec-title h3 { font-size: 1.15rem; font-weight: 800; letter-spacing: -.3px; margin: 0; line-height: 1.25; }
    .war-sec-title p { font-size: .83rem; color: var(--muted); margin: .12rem 0 0; }
    .war-sec-pill {
        display: inline-flex; align-items: center; gap: .45rem;
        padding: .38rem .85rem; border-radius: 999px;
        font-size: .78rem; font-weight: 800;
        background: var(--primary-light); color: var(--primary-dark);
        border: 1px solid rgba(3,121,146,.18);
    }
    .war-sec-pill.is-warn {
        background: #fef3c7; color: #92400e; border-color: #fde68a;
    }
    .war-sec-pill .dot {
        width: 8px; height: 8px; border-radius: 50%; background: #f59e0b;
        box-shadow: 0 0 0 0 rgba(245,158,11,.6); animation: warnPulse 1.8s infinite;
    }
    @keyframes warnPulse {
        70% { box-shadow: 0 0 0 8px rgba(245,158,11,0); }
        100% { box-shadow: 0 0 0 0 rgba(245,158,11,0); }
    }

    /* ---------- Cara ikut Project War (horizontal connected steps) ---------- */
    .war-steps-wrap { position: relative; }
    .war-steps-track {
        position: absolute; left: 10%; right: 10%; top: 38px; height: 3px; z-index: 0;
        background: linear-gradient(90deg, rgba(3,121,146,.18), rgba(41,156,184,.45), rgba(3,121,146,.18));
        border-radius: 999px; overflow: hidden; pointer-events: none;
    }
    .war-steps-track::after {
        content: ""; position: absolute; inset: 0; width: 35%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,.95), var(--accent), transparent);
        animation: trackFlow 3.4s ease-in-out infinite;
    }
    @keyframes trackFlow {
        0% { transform: translateX(-120%); }
        100% { transform: translateX(360%); }
    }
    .war-steps {
        position: relative; z-index: 1;
        display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1.1rem;
    }
    .war-step {
        position: relative; overflow: hidden;
        background: var(--card); border: 1.5px solid var(--border); border-radius: 20px;
        padding: 1.25rem 1.3rem 1.35rem; box-shadow: var(--shadow-sm);
        --mx: 50%; --my: 50%;
        background-image: radial-gradient(240px circle at var(--mx) var(--my), rgba(41,156,184,.10), transparent 65%);
        transition: transform .28s cubic-bezier(.16,1,.3,1), box-shadow .28s ease, border-color .28s ease;
    }
    .war-step::before {
        content: ""; position: absolute; left: 0; right: 0; top: 0; height: 3px;
        background: var(--grad); transform: scaleX(0); transform-origin: left;
        transition: transform .35s cubic-bezier(.16,1,.3,1);
    }
    .war-step:hover {
        transform: translateY(-6px);
        border-color: rgba(3,121,146,.42);
        box-shadow: 0 18px 36px rgba(3,121,146,.14);
    }
    .war-step:hover::before { transform: scaleX(1); }
    .ws-top { display: flex; align-items: center; gap: .65rem; margin-bottom: .9rem; }
    .war-step .n {
        width: 38px; height: 38px; border-radius: 13px; flex: none;
        display: grid; place-items: center; font-weight: 800; font-size: .98rem;
        color: #fff; background: var(--grad);
        box-shadow: 0 6px 16px rgba(3,121,146,.28), 0 0 0 4px rgba(227,243,247,.9);
        transition: transform .35s cubic-bezier(.34,1.56,.64,1);
    }
    .war-step:hover .n { transform: scale(1.1) rotate(-6deg); }
    .ws-eyebrow {
        font-size: .7rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase;
        color: var(--primary); background: var(--primary-light);
        padding: .22rem .6rem; border-radius: 999px;
    }
    .ws-arrow {
        margin-left: auto; width: 26px; height: 26px; border-radius: 50%;
        display: grid; place-items: center; font-size: .82rem; font-weight: 800;
        color: var(--primary); background: #f1f7f9;
        transition: transform .25s ease, background .25s ease, color .25s ease;
    }
    .war-step:hover .ws-arrow { transform: translateX(3px); background: var(--primary); color: #fff; }
    .war-step h4 { font-size: 1.02rem; font-weight: 800; margin: 0 0 .35rem; letter-spacing: -.2px; }
    .war-step p { font-size: .86rem; color: var(--muted); line-height: 1.58; margin: 0; }
    .war-step p strong { color: var(--primary-dark); font-weight: 800; }

    /* ---------- Aturan main Project War (2-column summary + vertical timeline) ---------- */
    .war-rules { margin-top: 2.15rem; }
    .wr-layout {
        display: grid; grid-template-columns: minmax(270px, 340px) minmax(0, 1fr);
        gap: 1.35rem; align-items: start;
    }

    /* Panel kiri: ringkasan komitmen */
    .wr-summary {
        position: sticky; top: 92px; overflow: hidden;
        background: linear-gradient(165deg, #ffffff 0%, #f3fafc 100%);
        border: 1.5px solid rgba(3,121,146,.22); border-radius: 22px;
        padding: 1.35rem 1.35rem 1.4rem; box-shadow: var(--shadow);
    }
    .wr-summary::before {
        content: ""; position: absolute; left: 0; right: 0; top: 0; height: 5px;
        background: linear-gradient(90deg, #037992, #299cb8, #f59e0b);
    }
    .wr-sum-badge {
        display: inline-flex; align-items: center; gap: .4rem;
        padding: .26rem .68rem; border-radius: 999px;
        font-size: .7rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase;
        background: var(--primary-light); color: var(--primary-dark);
    }
    .wr-summary h4 {
        font-size: 1.12rem; font-weight: 800; letter-spacing: -.3px;
        margin: .75rem 0 .4rem; line-height: 1.25;
    }
    .wr-summary > p { font-size: .85rem; color: var(--muted); line-height: 1.58; margin: 0; }
    .wr-mini-list {
        list-style: none; margin: 1.05rem 0 1.2rem; padding: 1rem 0 0;
        border-top: 1px dashed var(--border); display: grid; gap: .65rem;
    }
    .wr-mini-list li {
        display: flex; align-items: flex-start; gap: .6rem;
        font-size: .83rem; color: var(--muted); line-height: 1.45;
    }
    .wr-mini-list .m-ico {
        width: 24px; height: 24px; border-radius: 8px; flex: none;
        display: grid; place-items: center; font-size: .76rem; font-weight: 800;
        background: var(--primary-light); color: var(--primary-dark);
    }
    .wr-mini-list li strong { color: var(--text); font-weight: 800; }
    .wr-mini-list li.is-amber .m-ico { background: #fef3c7; color: #b45309; }
    .wr-mini-list li.is-amber strong { color: #92400e; }
    .wr-jump {
        display: inline-flex; align-items: center; justify-content: center; gap: .5rem; width: 100%;
        padding: .72rem 1rem; border-radius: 13px; text-decoration: none;
        font-size: .86rem; font-weight: 800; color: #fff; background: var(--grad);
        box-shadow: 0 8px 20px rgba(3,121,146,.24);
        transition: transform .22s ease, box-shadow .22s ease;
    }
    .wr-jump:hover { color: #fff; transform: translateY(-2px); box-shadow: 0 12px 26px rgba(3,121,146,.34); }
    .wr-jump .arr { transition: transform .25s ease; }
    .wr-jump:hover .arr { transform: translateY(3px); }

    /* Kolom kanan: Timeline vertikal 01 -> 05 */
    .wr-timeline { position: relative; display: grid; gap: .85rem; padding-left: 3.1rem; }
    .wr-timeline::before {
        content: ""; position: absolute; left: 17px; top: 20px; bottom: 20px; width: 3px;
        border-radius: 999px; transform-origin: top;
        background: linear-gradient(180deg, var(--primary) 0%, var(--accent) 42%, #f59e0b 65%, #f59e0b 80%, var(--primary) 100%);
        opacity: .35;
    }
    html.anim .wr-timeline[data-reveal="line"]:not(.is-in)::before { transform: scaleY(0); }
    html.anim .wr-timeline.is-in::before { animation: wrRail 1.1s cubic-bezier(.16,1,.3,1) .12s backwards; }
    @keyframes wrRail { from { transform: scaleY(0); } to { transform: scaleY(1); } }

    .wr-item { position: relative; }
    .wr-node {
        position: absolute; left: -3.1rem; top: 1.05rem;
        width: 36px; height: 36px; border-radius: 50%; z-index: 2;
        display: grid; place-items: center;
        font-size: .78rem; font-weight: 800; letter-spacing: -.2px;
        color: #fff; background: var(--grad);
        border: 3px solid var(--bg);
        box-shadow: 0 4px 12px rgba(3,121,146,.28);
        transition: transform .3s cubic-bezier(.34,1.56,.64,1), box-shadow .3s ease;
    }
    .wr-item.is-warn .wr-node {
        background: linear-gradient(135deg, #d97706, #f59e0b);
        box-shadow: 0 4px 12px rgba(245,158,11,.35);
    }
    .wr-item:hover .wr-node { transform: scale(1.16); box-shadow: 0 0 0 5px rgba(3,121,146,.16); }
    .wr-item.is-warn:hover .wr-node { box-shadow: 0 0 0 5px rgba(245,158,11,.22); }

    .wr-card {
        position: relative; overflow: hidden;
        background: var(--card); border: 1.5px solid var(--border); border-radius: 18px;
        padding: 1rem 1.2rem; box-shadow: var(--shadow-sm);
        --mx: 50%; --my: 50%;
        background-image: radial-gradient(280px circle at var(--mx) var(--my), rgba(41,156,184,.09), transparent 65%);
        transition: transform .26s cubic-bezier(.16,1,.3,1), box-shadow .26s ease, border-color .26s ease;
    }
    .wr-card::before {
        content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 4px;
        background: var(--grad); opacity: .7; transition: width .22s ease, opacity .22s ease;
    }
    .wr-item:hover .wr-card {
        transform: translateX(5px);
        border-color: rgba(3,121,146,.38);
        box-shadow: 0 12px 28px rgba(3,121,146,.12);
    }
    .wr-item:hover .wr-card::before { width: 6px; opacity: 1; }

    .wr-card-top {
        display: flex; align-items: center; gap: .65rem; flex-wrap: wrap;
        margin-bottom: .35rem;
    }
    .wr-ico {
        width: 34px; height: 34px; border-radius: 11px; flex: none;
        display: grid; place-items: center;
        background: var(--primary-light); color: var(--primary);
        transition: transform .3s cubic-bezier(.34,1.56,.64,1);
    }
    .wr-item:hover .wr-ico { transform: scale(1.1) rotate(-5deg); }
    .wr-ico svg { width: 18px; height: 18px; }
    .wr-card-top h4 { font-size: .98rem; font-weight: 800; margin: 0; line-height: 1.25; }
    .wr-tag {
        margin-left: auto; font-size: .68rem; font-weight: 800;
        letter-spacing: .04em; text-transform: uppercase;
        padding: .22rem .65rem; border-radius: 999px;
        background: var(--primary-light); color: var(--primary-dark);
    }
    .wr-card p { font-size: .86rem; color: var(--muted); line-height: 1.56; margin: 0; padding-left: calc(34px + .65rem); }
    .wr-card p strong { color: var(--primary-dark); font-weight: 800; }

    /* Varian peringatan (amber) */
    .wr-item.is-warn .wr-card {
        border-color: #fde68a;
        background-color: #fffdf7;
        background-image: radial-gradient(280px circle at var(--mx) var(--my), rgba(245,158,11,.10), transparent 65%);
    }
    .wr-item.is-warn .wr-card::before { background: linear-gradient(180deg, #d97706, #fbbf24); opacity: 1; }
    .wr-item.is-warn:hover .wr-card { border-color: #f59e0b; box-shadow: 0 12px 28px rgba(217,119,6,.13); }
    .wr-item.is-warn .wr-ico { background: #fef3c7; color: #b45309; }
    .wr-item.is-warn .wr-tag { background: #fef3c7; color: #92400e; }
    .wr-item.is-warn .wr-card p strong { color: #92400e; }

    /* ---------- Banner Klaim Tiket ---------- */
    .war-hero {
        position: relative; overflow: hidden; border-radius: var(--radius-lg); color: #fff;
        padding: 1.9rem 2rem; display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); gap: 1.5rem; align-items: center;
        background: linear-gradient(135deg, #03435a 0%, #037992 62%, #0aa5bf 100%);
        box-shadow: 0 18px 40px rgba(3,121,146,.28);
    }
    .war-hero::before, .war-hero::after { content: ""; position: absolute; border-radius: 50%; background: rgba(255,255,255,.09); pointer-events: none; }
    .war-hero::before { width: 260px; height: 260px; right: -70px; top: -110px; animation: float 8s ease-in-out infinite; }
    .war-hero::after { width: 130px; height: 130px; left: 38%; bottom: -70px; animation: float 10s ease-in-out infinite reverse; }
    .war-hero > * { position: relative; z-index: 1; }
    .war-tag { display: inline-flex; align-items: center; gap: .55rem; font-size: .72rem; font-weight: 800; letter-spacing: 1.2px; text-transform: uppercase; }
    .war-tag .pill { display: inline-flex; align-items: center; gap: .4rem; padding: .28rem .7rem; border-radius: 999px; background: rgba(255,255,255,.16); letter-spacing: .3px; text-transform: none; font-size: .78rem; }
    .war-tag .dot { width: 8px; height: 8px; border-radius: 50%; background: #cbd5e1; }
    .war-tag .is-active .dot, .war-tag .pill.is-active .dot { background: #34d399; box-shadow: 0 0 0 0 rgba(52,211,153,.7); animation: warPulse 1.6s infinite; }
    .war-tag .pill.is-scheduled .dot { background: #fbbf24; }
    @keyframes warPulse { 70% { box-shadow: 0 0 0 9px rgba(52,211,153,0); } 100% { box-shadow: 0 0 0 0 rgba(52,211,153,0); } }
    .war-hero h2 { font-size: 1.7rem; font-weight: 800; letter-spacing: -.5px; line-height: 1.2; margin: .8rem 0 .5rem; }
    .war-hero .war-sub { color: rgba(255,255,255,.85); font-size: .95rem; max-width: 46ch; }

    .war-actions { display: flex; flex-wrap: wrap; gap: .7rem; align-items: center; margin-top: 1.3rem; }
    .war-cta {
        display: inline-flex; align-items: center; gap: .55rem; padding: .85rem 1.5rem; border-radius: 14px; border: 0; cursor: pointer;
        font: inherit; font-weight: 800; font-size: 1rem; text-decoration: none; color: #03435a; background: #fff;
        box-shadow: 0 10px 24px rgba(2,37,51,.28); transition: transform .15s ease, box-shadow .15s ease;
    }
    .war-cta:hover { transform: translateY(-2px); box-shadow: 0 14px 30px rgba(2,37,51,.34); }
    .war-cta.is-live { background: #fde047; color: #3b2f00; animation: warCta 2s ease-in-out infinite; }
    @keyframes warCta { 50% { box-shadow: 0 10px 24px rgba(2,37,51,.28), 0 0 0 8px rgba(253,224,71,.28); } }
    .war-cta[disabled] { opacity: .55; cursor: not-allowed; transform: none; box-shadow: none; animation: none; }
    .war-cta.is-done { cursor: default; background: rgba(255,255,255,.18); color: #fff; box-shadow: none; }
    .war-cta.is-done:hover { transform: none; }
    .war-link { color: #fff; font-weight: 700; font-size: .9rem; text-decoration: underline; text-underline-offset: 3px; opacity: .92; }
    .war-note { font-size: .82rem; color: rgba(255,255,255,.8); }

    .war-timer { background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.22); border-radius: 18px; padding: 1.1rem 1.2rem; backdrop-filter: blur(4px); }
    .war-timer[hidden] { display: none; }
    .war-timer .t-label { font-size: .78rem; font-weight: 700; letter-spacing: .4px; opacity: .9; text-align: center; margin-bottom: .75rem; }
    .war-timer .t-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: .5rem; }
    .war-timer .t-cell { background: rgba(2,37,51,.35); border-radius: 12px; padding: .65rem .2rem; text-align: center; }
    .war-timer .t-cell b { display: block; font-size: 1.6rem; font-weight: 800; line-height: 1.1; font-variant-numeric: tabular-nums; }
    .war-timer .t-cell span { font-size: .68rem; font-weight: 600; opacity: .8; }
    .war-timer .t-foot { font-size: .7rem; opacity: .7; text-align: center; margin-top: .65rem; }
    .war-closed-art { display: grid; place-items: center; text-align: center; opacity: .95; }
    .war-closed-art .big { font-size: 3.6rem; line-height: 1; animation: float 4s ease-in-out infinite; }

    .war-facts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; margin: 1.1rem 0 0; }
    .war-fact {
        display: flex; align-items: center; gap: .9rem;
        background: var(--card); border: 1.5px solid var(--border); border-radius: 18px;
        padding: 1rem 1.15rem; box-shadow: var(--shadow-sm);
        transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
    }
    .war-fact:hover { transform: translateY(-4px); border-color: rgba(3,121,146,.35); box-shadow: var(--shadow-hover); }
    .war-fact .f-ico {
        width: 44px; height: 44px; border-radius: 13px; flex: none;
        display: grid; place-items: center; background: var(--primary-light); color: var(--primary);
        transition: transform .3s cubic-bezier(.34,1.56,.64,1), background .25s ease, color .25s ease;
    }
    .war-fact:hover .f-ico { transform: scale(1.1) rotate(-6deg); background: var(--grad); color: #fff; }
    .war-fact .f-ico svg { width: 22px; height: 22px; }
    .war-fact .f-label { font-size: .75rem; font-weight: 700; letter-spacing: .4px; text-transform: uppercase; color: var(--muted); }
    .war-fact .f-value { font-size: 1.02rem; font-weight: 800; margin-top: .1rem; }
    .war-fact .f-value small { display: block; font-size: .76rem; font-weight: 600; color: var(--muted); margin-top: .1rem; }
    .war-fact .f-value.big { font-size: 1.6rem; color: var(--primary-dark); line-height: 1.1; }

    /* Tombol "Lihat Tiketku" */
    .war-cta.is-ticket { background: #fff; color: #03435a; }
    .war-cta.is-ticket svg { width: 20px; height: 20px; flex: none; }
    .war-cta.is-ticket .arr { transition: transform .2s ease; }
    .war-cta.is-ticket:hover .arr { transform: translateX(4px); }

    /* Kartu tiket mini di hero */
    .war-ticket { position: relative; display: block; text-decoration: none; color: var(--text); background: #fff; border-radius: 20px; padding: 1.15rem 1.3rem 1.05rem; max-width: 360px; width: 100%; justify-self: center; rotate: -2deg; box-shadow: 0 22px 44px rgba(2,37,51,.35); transition: rotate .3s ease, transform .3s ease, box-shadow .3s ease; }
    .war-ticket:hover { rotate: 0deg; transform: translateY(-4px); box-shadow: 0 28px 54px rgba(2,37,51,.42); }
    .war-ticket::before, .war-ticket::after { content: ""; position: absolute; top: 61%; width: 24px; height: 24px; border-radius: 50%; background: #03688a; translate: 0 -50%; }
    .war-ticket::before { left: -12px; }
    .war-ticket::after  { right: -12px; }
    .wt-top { display: flex; align-items: center; justify-content: space-between; gap: .5rem; }
    .wt-label { font-size: .7rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: var(--primary); }
    .wt-ok { font-size: .72rem; font-weight: 800; color: #065f46; background: #d1fae5; padding: .2rem .6rem; border-radius: 999px; }
    .wt-title { font-size: 1.15rem; font-weight: 800; line-height: 1.3; letter-spacing: -.2px; margin-top: .7rem; }
    .wt-sem { font-size: .82rem; color: var(--muted); font-weight: 600; margin-top: .2rem; }
    .wt-cut { border-top: 2px dashed var(--border); margin: 1rem -.3rem .85rem; }
    .wt-bottom { display: flex; align-items: flex-end; justify-content: space-between; gap: .75rem; }
    .wt-bottom small { display: block; font-size: .68rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--muted); }
    .wt-bottom code { display: block; font-size: 1.02rem; font-weight: 800; letter-spacing: .06em; color: var(--primary-dark); margin-top: .1rem; word-break: break-all; }
    .wt-open { flex: none; font-size: .82rem; font-weight: 800; color: var(--primary); }

    @media (max-width: 960px) {
        .wr-layout { grid-template-columns: minmax(0, 1fr); }
        .wr-summary { position: static; }
    }
    @media (max-width: 860px) {
        .war-steps-track { display: none; }
        .war-steps { grid-template-columns: minmax(0, 1fr); }
        .war-ticket { rotate: 0deg; }
        .war-hero { grid-template-columns: minmax(0, 1fr); padding: 1.5rem; }
        .war-facts { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 560px) {
        .wr-summary { padding: 1.1rem; }
        .wr-timeline { padding-left: 2.6rem; }
        .wr-timeline::before { left: 14px; }
        .wr-node { left: -2.6rem; width: 30px; height: 30px; font-size: .72rem; }
        .wr-card p { padding-left: 0; margin-top: .45rem; }
        .wr-tag { margin-left: 0; }
        .war-hero { padding: 1.25rem 1.05rem; border-radius: 18px; gap: 1.1rem; }
        .war-hero h2 { font-size: 1.35rem; }
        .war-actions { flex-direction: column; align-items: stretch; }
        .war-cta { width: 100%; justify-content: center; text-align: center; padding: .8rem 1.1rem; font-size: .92rem; }
        .war-timer { padding: .9rem .8rem; }
        .war-timer .t-grid { gap: .35rem; }
        .war-timer .t-cell { padding: .5rem .15rem; }
        .war-timer .t-cell b { font-size: 1.25rem; }
        .war-ticket { padding: 1rem 1.05rem; }
        .wt-bottom { flex-direction: column; align-items: flex-start; gap: .45rem; }
        .war-fact { padding: .85rem .95rem; gap: .75rem; }
    }
    @media (prefers-reduced-motion: reduce) {
        .war-steps-track::after, .war-sec-pill .dot, .war-hero::before, .war-hero::after,
        .war-closed-art .big, .war-cta.is-live, .war-tag .dot { animation: none !important; }
        .war-step, .wr-card, .wr-node, .war-fact, .war-sec-ico { transition: none; }
    }
</style>

<section class="war">
    <div class="war-sec-head" data-reveal="soft">
        <div class="war-sec-title">
            <span class="war-sec-ico" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
            </span>
            <div>
                <h3>Cara ikut Project War</h3>
                <p>Tiga langkah singkat supaya proyek incaranmu aman.</p>
            </div>
        </div>
        <span class="war-sec-pill">⚡ 3 Langkah Cepat</span>
    </div>

    <div class="war-steps-wrap">
        <div class="war-steps-track" aria-hidden="true"></div>
        <div class="war-steps">
            <div class="war-step" data-reveal="up" data-delay="0.05">
                <div class="ws-top">
                    <div class="n">1</div>
                    <span class="ws-eyebrow">Langkah 01</span>
                    <span class="ws-arrow" aria-hidden="true">→</span>
                </div>
                <h4>Pantau Status War</h4>
                <p>Mahasiswa melihat <strong>status dan jadwal Project War</strong>. Sistem menampilkan countdown dan tombol klaim aktif sesuai periode admin.</p>
            </div>
            <div class="war-step" data-reveal="up" data-delay="0.15">
                <div class="ws-top">
                    <div class="n">2</div>
                    <span class="ws-eyebrow">Langkah 02</span>
                    <span class="ws-arrow" aria-hidden="true">→</span>
                </div>
                <h4>Klaim dan Pilih Proyek</h4>
                <p>Pilih proyek yang kamu mau. Kalau sudah punya kelompok, hubungkan klaimnya ke kelompok lewat Profil.</p>
            </div>
            <div class="war-step" data-reveal="up" data-delay="0.25">
                <div class="ws-top">
                    <div class="n">3</div>
                    <span class="ws-eyebrow">Langkah 03</span>
                    <span class="ws-arrow" aria-hidden="true">✓</span>
                </div>
                <h4>Tiket Proyek Tersimpan</h4>
                <p>Tiketmu otomatis tersimpan di Profil. Kalau klaimnya dihubungkan ke kelompok, semua anggota bisa melihatnya.</p>
            </div>
        </div>
    </div>

    <?php
    $rules = [
        ['bolt',   'Satu proyek, satu pemilik klaim', 'Satu proyek hanya dapat memiliki <strong>satu klaim per semester</strong>, oleh mahasiswa atau kelompok.', '', 'Pemilik Tunggal'],
        ['ticket', 'Satu klaim per semester', 'Setiap kelompok atau mahasiswa tanpa kelompok hanya dapat memiliki <strong>satu proyek per semester</strong>.', '', 'Satu Jatah'],
        ['ban',    'Klaim kedua ditolak', 'Klaim kedua pada semester yang sama <strong>ditolak otomatis</strong>.', 'is-warn', 'Ditolak'],
        ['server', 'Validasi otomatis', 'Setiap klaim diperiksa untuk periode, semester, ketersediaan proyek, dan kepemilikan.', '', 'Cek Otomatis'],
    ];
    $ruleIcons = [
        'bolt'   => '<path d="M13 2 3 14h9l-1 8 10-12h-9z"/>',
        'ticket' => '<path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2M13 17v2M13 11v2"/>',
        'ban'    => '<circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'server' => '<rect x="2" y="3" width="20" height="8" rx="2"/><rect x="2" y="13" width="20" height="8" rx="2"/><path d="M6 7h.01M6 17h.01"/>',
    ];
    ?>
    <div class="war-rules">
        <div class="war-sec-head" data-reveal="soft">
            <div class="war-sec-title">
                <span class="war-sec-ico" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <div>
                    <h3>Aturan main Project War</h3>
                    <p>Aturan singkat supaya pemilihan proyek tetap adil dan tertib untuk semua.</p>
                </div>
            </div>
            <span class="war-sec-pill is-warn"><span class="dot" aria-hidden="true"></span>Wajib dibaca sebelum klaim!</span>
        </div>

        <div class="wr-layout">
            <aside class="wr-summary" data-reveal="left" data-delay="0.06">
                <span class="wr-sum-badge">⚖️ Prinsip Fair Play</span>
                <h4>Pahami Sebelum Mengunci Pilihan</h4>
                <p>Kalau klaim mau dihubungkan ke kelompok, pastikan dulu pilihan proyeknya sudah disepakati bersama.</p>
                <ul class="wr-mini-list">
                    <li><span class="m-ico">1×</span><span><strong>1 jatah klaim</strong> per mahasiswa atau kelompok setiap semester.</span></li>
                    <li class="is-amber"><span class="m-ico">!</span><span>Pelanggaran klaim <strong>ditolak dan dicatat</strong> oleh sistem.</span></li>
                </ul>
                <a href="#klaim-tiket" class="wr-jump">
                    Menuju Kotak Klaim
                    <span class="arr" aria-hidden="true">↓</span>
                </a>
            </aside>

            <div class="wr-timeline" data-reveal="line">
                <?php foreach ($rules as $i => [$ic, $ttl, $txt, $cls, $tag]): ?>
                <div class="wr-item <?= e($cls) ?>" data-reveal="up" data-delay="<?= number_format(0.06 + $i * 0.08, 2) ?>">
                    <span class="wr-node"><?= sprintf('%02d', $i + 1) ?></span>
                    <div class="wr-card">
                        <div class="wr-card-top">
                            <span class="wr-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $ruleIcons[$ic] ?></svg></span>
                            <h4><?= e($ttl) ?></h4>
                            <?php if ($tag): ?><span class="wr-tag"><?= e($tag) ?></span><?php endif; ?>
                        </div>
                        <p><?= $txt ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="war-claim" id="klaim-tiket">
        <div class="war-hero" data-reveal="zoom" data-delay="0.05">
            <div>
                <div class="war-tag">
                    <span>Project War</span>
                    <span class="pill <?= e($statusCls) ?>"><span class="dot"></span><?= e($statusLabel) ?></span>
                </div>
                <h2><?= e($headline) ?></h2>
                <p class="war-sub"><?= e($subline) ?></p>

                <div class="war-actions">
                    <?php if ($hasClaim): ?>
                        <a href="/claims/<?= (int) $userClaim['id'] ?>" class="war-cta is-ticket">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2M13 17v2M13 11v2"/></svg>
                            Lihat Tiketku
                            <svg class="arr" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </a>
                        <span class="war-note">✓ Diklaim <?= e(format_datetime($userClaim['claimed_at'] ?? null)) ?></span>
                    <?php elseif ($isActive && !empty($canOpenClaimSelection)): ?>
                        <a href="/claims/select" class="war-cta is-live" id="btn-klaim-sekarang">🎯 Klaim Proyek Sekarang!</a>
                    <?php elseif ($isActive): ?>
                        <button type="button" class="war-cta" disabled>🎯 Klaim Proyek Belum Tersedia</button>
                        <span class="war-note">Semestermu belum dimulai atau data akademikmu belum lengkap.</span>
                    <?php else: ?>
                        <button type="button" class="war-cta" disabled>🎯 Klaim Proyek Sekarang</button>
                        <span class="war-note">Tombol ini aktif saat Admin membuka Project War.</span>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($hasClaim): ?>
            <a href="/claims/<?= (int) $userClaim['id'] ?>" class="war-ticket" aria-label="Buka tiket proyek <?= e($userClaim['project_title'] ?? '') ?>">
                <div class="wt-top">
                    <span class="wt-label">Tiket Proyek</span>
                    <span class="wt-ok">✓ Aman</span>
                </div>
                <div class="wt-title"><?= e($userClaim['project_title'] ?? '-') ?></div>
                <div class="wt-sem">Project War · Semua Semester</div>
                <div class="wt-cut"></div>
                <div class="wt-bottom">
                    <div>
                        <small>Kode tiket</small>
                        <code><?= e($userClaim['ticket_code'] ?? '-') ?></code>
                    </div>
                    <span class="wt-open">Buka →</span>
                </div>
            </a>
            <?php elseif (!empty($war['starts_at']) || !empty($war['ends_at'])): ?>
            <div class="war-timer" id="war-countdown"
                 data-starts="<?= e($war['starts_at'] ?? '') ?>" data-ends="<?= e($war['ends_at'] ?? '') ?>" data-status="<?= e($ws) ?>" hidden>
                <div class="t-label" id="war-cd-label"></div>
                <div class="t-grid">
                    <div class="t-cell"><b id="war-d">00</b><span>Hari</span></div>
                    <div class="t-cell"><b id="war-h">00</b><span>Jam</span></div>
                    <div class="t-cell"><b id="war-m">00</b><span>Menit</span></div>
                    <div class="t-cell"><b id="war-s">00</b><span>Detik</span></div>
                </div>
                <div class="t-foot">Perkiraan tampilan, validasi tetap dilakukan server.</div>
            </div>
            <?php else: ?>
            <div class="war-closed-art">
                <div class="big"><?= $hasClaim ? '🏆' : ($isActive ? '🔥' : '🎯') ?></div>
            </div>
            <?php endif; ?>
        </div>

        <div class="war-facts">
            <div class="war-fact" data-reveal="up" data-delay="0.06">
                <span class="f-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></span>
                <div>
                    <div class="f-label">Jadwal war</div>
                    <div class="f-value">
                        <?php if (!empty($war['starts_at']) || !empty($war['ends_at'])): ?>
                            <?php if (!empty($war['starts_at'])): ?><small style="margin:0;">Mulai</small><?= e(format_datetime($war['starts_at'])) ?><?php endif; ?>
                            <?php if (!empty($war['ends_at'])): ?><small>Berakhir <?= e(format_datetime($war['ends_at'])) ?></small><?php endif; ?>
                        <?php else: ?>
                            Belum dijadwalkan
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="war-fact" data-reveal="up" data-delay="0.14">
                <span class="f-ico"><?= icon('folder') ?></span>
                <div>
                    <div class="f-label">Proyek tersedia</div>
                    <div class="f-value big"><?= (int) ($availableCount ?? 0) ?></div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php $mobileApp = \App\Helpers\MobileRelease::info(); ?>
<style>
    .app-dl-sec { margin: 2.35rem 0 .85rem; }
    .app-dl-card {
        position: relative;
        overflow: hidden;
        border-radius: 24px;
        padding: 1.55rem 1.7rem;
        background:
            radial-gradient(360px circle at 100% 0%, rgba(103, 232, 249, .22), transparent 62%),
            radial-gradient(280px circle at 0% 100%, rgba(14, 165, 233, .22), transparent 60%),
            linear-gradient(135deg, #012030 0%, #02435b 52%, #037992 100%);
        color: #fff;
        border: 1px solid rgba(127, 214, 232, .26);
        box-shadow: 0 18px 40px rgba(2, 37, 51, .16);
    }
    .app-dl-grid {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.4rem 1.8rem;
        flex-wrap: wrap;
    }
    .app-dl-left {
        display: flex;
        align-items: center;
        gap: 1.15rem;
        flex: 1 1 340px;
        min-width: 0;
    }
    .app-dl-icon-wrap {
        flex: none;
        width: 72px;
        height: 72px;
        padding: 4px;
        border-radius: 22px;
        background: linear-gradient(145deg, rgba(255, 255, 255, .28), rgba(103, 232, 249, .18));
        border: 1px solid rgba(255, 255, 255, .32);
        box-shadow: 0 12px 26px rgba(0, 12, 20, .32);
    }
    .app-dl-icon-wrap img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 18px;
    }
    .app-dl-badges {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: .45rem;
        margin-bottom: .45rem;
    }
    .app-dl-pill {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        padding: .24rem .68rem;
        border-radius: 999px;
        font-size: .71rem;
        font-weight: 800;
        letter-spacing: .04em;
        text-transform: uppercase;
        background: rgba(103, 232, 249, .18);
        color: #cffafe;
        border: 1px solid rgba(103, 232, 249, .34);
    }
    .app-dl-pill.is-muted {
        background: rgba(255, 255, 255, .12);
        color: rgba(255, 255, 255, .92);
        border-color: rgba(255, 255, 255, .22);
    }
    .app-dl-left h3 {
        margin: 0 0 .32rem;
        font-size: 1.24rem;
        font-weight: 800;
        letter-spacing: -.35px;
        line-height: 1.24;
        color: #fff;
    }
    .app-dl-left p {
        margin: 0;
        font-size: .87rem;
        color: rgba(255, 255, 255, .86);
        line-height: 1.54;
        max-width: 520px;
    }
    .app-dl-right {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: .55rem;
        flex: 0 0 auto;
    }
    .app-dl-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .58rem;
        padding: .82rem 1.38rem;
        border-radius: 15px;
        font-size: .9rem;
        font-weight: 800;
        text-decoration: none;
        background: linear-gradient(135deg, #38d6f0 0%, #7ce9fb 100%);
        color: #012433;
        box-shadow: 0 12px 26px rgba(1, 20, 32, .32);
        transition: transform .22s ease, box-shadow .22s ease, filter .2s ease;
        white-space: nowrap;
    }
    .app-dl-btn:hover {
        color: #012433;
        transform: translateY(-2px);
        box-shadow: 0 16px 30px rgba(1, 20, 32, .40);
        filter: brightness(1.04);
    }
    .app-dl-btn.is-soon {
        background: rgba(255, 255, 255, .14);
        color: rgba(255, 255, 255, .94);
        border: 1px solid rgba(255, 255, 255, .28);
        box-shadow: none;
        cursor: default;
        pointer-events: none;
    }
    .app-dl-btn svg { width: 18px; height: 18px; flex: none; }
    .app-dl-note {
        font-size: .74rem;
        color: rgba(255, 255, 255, .76);
        text-align: right;
    }
    .app-dl-guide {
        position: relative;
        z-index: 1;
        margin-top: 1.15rem;
        padding-top: .95rem;
        border-top: 1px solid rgba(255, 255, 255, .14);
    }
    .app-dl-guide summary {
        cursor: pointer;
        list-style: none;
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        font-size: .8rem;
        font-weight: 700;
        color: #bae6fd;
        user-select: none;
    }
    .app-dl-guide summary::-webkit-details-marker { display: none; }
    .app-dl-guide summary .chev {
        width: 15px;
        height: 15px;
        transition: transform .22s ease;
    }
    .app-dl-guide[open] summary .chev { transform: rotate(180deg); }
    .app-dl-steps {
        margin: .75rem 0 0;
        padding: 0;
        list-style: none;
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .7rem;
    }
    .app-dl-steps li {
        display: flex;
        align-items: flex-start;
        gap: .55rem;
        padding: .72rem .82rem;
        border-radius: 13px;
        background: rgba(255, 255, 255, .09);
        border: 1px solid rgba(255, 255, 255, .14);
        font-size: .79rem;
        line-height: 1.45;
        color: rgba(255, 255, 255, .9);
    }
    .app-dl-steps .st-n {
        flex: none;
        width: 22px;
        height: 22px;
        border-radius: 8px;
        display: grid;
        place-items: center;
        font-size: .72rem;
        font-weight: 800;
        background: rgba(103, 232, 249, .24);
        color: #e0f2fe;
    }
    @media (max-width: 768px) {
        .app-dl-card { padding: 1.25rem 1.2rem; border-radius: 20px; }
        .app-dl-left { align-items: flex-start; gap: .9rem; }
        .app-dl-icon-wrap { width: 58px; height: 58px; border-radius: 18px; }
        .app-dl-icon-wrap img { border-radius: 14px; }
        .app-dl-left h3 { font-size: 1.08rem; }
        .app-dl-right { width: 100%; align-items: stretch; }
        .app-dl-btn { width: 100%; }
        .app-dl-note { text-align: center; }
        .app-dl-steps { grid-template-columns: 1fr; }
    }
</style>
<section class="app-dl-sec" id="download-mobile-app" aria-label="Unduh Aplikasi Android TIF Hub" data-reveal="up">
    <div class="app-dl-card">
        <div class="app-dl-grid">
            <div class="app-dl-left">
                <div class="app-dl-icon-wrap">
                    <img src="<?= asset('images/app-icon.png') ?>" alt="Ikon TIF Hub Mobile" width="64" height="64">
                </div>
                <div>
                    <div class="app-dl-badges">
                        <span class="app-dl-pill">Android App</span>
                        <span class="app-dl-pill is-muted">v<?= e($mobileApp['latest_version']) ?></span>
                        <?php if (!empty($mobileApp['file_size_label'])): ?>
                            <span class="app-dl-pill is-muted"><?= e($mobileApp['file_size_label']) ?></span>
                        <?php endif; ?>
                    </div>
                    <h3>Pasang Aplikasi TIF Hub di HP Android</h3>
                    <p>Pantau jadwal Project War, jelajahi project, simpan wishlist, dan kelola kelompokmu langsung dari HP — tersinkron otomatis dengan website.</p>
                </div>
            </div>
            <div class="app-dl-right">
                <?php if (!empty($mobileApp['is_available'])): ?>
                    <a href="<?= e($mobileApp['public_download_route']) ?>" class="app-dl-btn">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        <span>Unduh Aplikasi (.APK)</span>
                    </a>
                    <span class="app-dl-note">Gratis · Resmi TIF Hub Polije · Auto-notifikasi update</span>
                <?php else: ?>
                    <span class="app-dl-btn is-soon" aria-disabled="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                        <span>APK Segera Tersedia</span>
                    </span>
                    <span class="app-dl-note">File APK rilis sedang disiapkan admin</span>
                <?php endif; ?>
            </div>
        </div>
        <details class="app-dl-guide">
            <summary>
                <span>Cara pasang &amp; update aplikasi Android (.APK)</span>
                <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <ol class="app-dl-steps">
                <li><span class="st-n">1</span><span>Ketuk tombol <strong>Unduh Aplikasi (.APK)</strong> di atas lalu tunggu hingga unduhan selesai.</span></li>
                <li><span class="st-n">2</span><span>Buka file APK dan aktifkan izin <strong>Install dari sumber ini</strong> jika diminta Android.</span></li>
                <li><span class="st-n">3</span><span>Login menggunakan <strong>NIM atau Email Polije</strong> yang sama dengan website ini.</span></li>
            </ol>
        </details>
    </div>
</section>


<script nonce="<?= e(csp_nonce()) ?>">
(function () {
  var box = document.getElementById('war-countdown');
  if (box) {
    var starts = box.getAttribute('data-starts');
    var ends   = box.getAttribute('data-ends');
    var status = box.getAttribute('data-status');
    var label  = document.getElementById('war-cd-label');
    var cells  = { d: document.getElementById('war-d'), h: document.getElementById('war-h'), m: document.getElementById('war-m'), s: document.getElementById('war-s') };
    function pad(n) { return n < 10 ? '0' + n : '' + n; }
    function parse(v) { return new Date(v.replace(' ', 'T')).getTime(); }
    function tick() {
      var isEn = !!(window.TifI18n && window.TifI18n.getLang() === 'en');
      var target, text;
      if (status === 'scheduled' && starts) { target = parse(starts); text = isEn ? '⏳ War starts in' : '⏳ War dimulai dalam'; }
      else if (status === 'active' && ends) { target = parse(ends);   text = isEn ? '🔥 War ends in' : '🔥 War berakhir dalam'; }
      else { box.hidden = true; return; }
      box.hidden = false;
      if (label.textContent !== text) label.textContent = text;
      var s = Math.max(0, Math.floor((target - Date.now()) / 1000));
      var d = Math.floor(s / 86400); s %= 86400;
      var h = Math.floor(s / 3600);  s %= 3600;
      var m = Math.floor(s / 60);    s %= 60;
      cells.d.textContent = pad(d); cells.h.textContent = pad(h);
      cells.m.textContent = pad(m); cells.s.textContent = pad(s);
    }
    tick();
    setInterval(tick, 1000);
    window.addEventListener('tif:langchange', tick);
  }

  /* Sorotan cahaya mengikuti kursor di kartu langkah & aturan */
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var fine   = window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches;
  if (!reduce && fine) {
    document.querySelectorAll('.war-step, .wr-card').forEach(function (card) {
      var raf = 0;
      card.addEventListener('pointermove', function (e) {
        var cx = e.clientX, cy = e.clientY;
        if (raf) return;
        raf = requestAnimationFrame(function () {
          raf = 0;
          var r = card.getBoundingClientRect();
          card.style.setProperty('--mx', ((cx - r.left) / r.width * 100).toFixed(1) + '%');
          card.style.setProperty('--my', ((cy - r.top) / r.height * 100).toFixed(1) + '%');
        });
      });
    });
  }
})();
</script>