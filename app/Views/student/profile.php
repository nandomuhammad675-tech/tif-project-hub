<?php
/**
 * @var array      $user
 * @var array      $myProjects
 * @var array      $claims
 * @var array      $teams
 * @var array|null $activeClaim
 * @var array|null $war
 */
use App\Helpers\ImageUploader;
use App\Core\Session;

$avatarUrl   = ImageUploader::avatarUrl($user['avatar'] ?? null);
$maxBytes    = ImageUploader::avatarMaxBytes();
$maxMb       = round($maxBytes / 1048576, 1);
$csrf        = Session::getCsrfToken();
$projectCnt  = count($myProjects ?? []);
$ticketCnt   = count($claims ?? []);
$teamCnt     = count($teams ?? []);
?>
<style>
    /* =====================================================================
       Halaman Profil Mahasiswa (scoped ke .pf-shell)
       ===================================================================== */
    .pf-shell { position: relative; isolation: isolate; }
    .pf-bg { position: absolute; inset: -30px -24px auto -24px; height: 540px; overflow: hidden; pointer-events: none; z-index: -1; }
    .pf-bg i { position: absolute; border-radius: 50%; filter: blur(64px); opacity: .5; }
    .pf-bg i:nth-child(1) { width: 340px; height: 340px; left: -60px; top: 20px; background: radial-gradient(circle, rgba(41,156,184,.5), transparent 70%); }
    .pf-bg i:nth-child(2) { width: 400px; height: 400px; right: -80px; top: -40px; background: radial-gradient(circle, rgba(3,121,146,.38), transparent 70%); }
    .pf-bg i:nth-child(3) { width: 250px; height: 250px; left: 46%; top: 260px; background: radial-gradient(circle, rgba(94,200,220,.42), transparent 70%); }

    /* ---------- Header halaman ---------- */
    .pf-head {
        margin-bottom: 1.5rem;
        display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem; flex-wrap: wrap;
    }
    .pf-head h1 { font-size: 1.8rem; font-weight: 800; letter-spacing: -.5px; line-height: 1.2; }
    .pf-head p { color: var(--muted); margin-top: .25rem; font-size: .92rem; }
    .pf-head-actions { display: flex; align-items: center; gap: .6rem; flex-wrap: wrap; }
    .pf-live-pill {
        display: inline-flex; align-items: center; gap: .45rem;
        padding: .42rem .85rem; border-radius: 999px;
        background: rgba(255,255,255,.9); border: 1px solid var(--border);
        box-shadow: var(--shadow-sm); font-size: .78rem; font-weight: 700; color: #047857;
    }
    .pf-live-pill i {
        width: 8px; height: 8px; border-radius: 50%; background: #10b981;
        box-shadow: 0 0 0 0 rgba(16,185,129,.6);
    }

    /* ---------- Layout 2 kolom ---------- */
    .pf-layout { display: grid; grid-template-columns: 356px minmax(0, 1fr); gap: 1.5rem; align-items: start; }
    .pf-side { position: sticky; top: 90px; }

    /* ---------- Kartu Profil Kiri ---------- */
    .pf-card {
        position: relative; background: var(--card);
        border: 1.5px solid var(--border); border-radius: 24px;
        box-shadow: var(--shadow); overflow: hidden;
        --mx: 50%; --my: 50%;
        background-image: radial-gradient(320px circle at var(--mx) var(--my), rgba(41,156,184,.08), transparent 65%);
        transition: box-shadow .3s ease, border-color .3s ease;
    }
    .pf-card:hover { box-shadow: 0 18px 42px rgba(3,121,146,.14); border-color: rgba(3,121,146,.28); }
    .pf-cover {
        height: 118px; position: relative; overflow: hidden;
        background: linear-gradient(135deg, #024c5d 0%, #037992 52%, #1fa0bd 100%);
        background-size: 200% 200%;
    }
    .pf-cover::before, .pf-cover::after {
        content: ""; position: absolute; border-radius: 50%; background: rgba(255,255,255,.14); pointer-events: none;
    }
    .pf-cover::before { width: 160px; height: 160px; right: -45px; top: -65px; }
    .pf-cover::after { width: 92px; height: 92px; left: 22px; bottom: -46px; }
    .pf-cover-shine {
        position: absolute; top: 0; bottom: 0; left: -60%; width: 42%;
        background: linear-gradient(100deg, transparent, rgba(255,255,255,.28), transparent);
        transform: skewX(-20deg); pointer-events: none;
    }
    .pf-body { padding: 0 1.4rem 1.45rem; text-align: center; }

    .pf-avatar-wrap { position: relative; width: 116px; height: 116px; margin: -58px auto 0; z-index: 2; }
    .pf-avatar-ring {
        position: absolute; inset: -4px; border-radius: 50%;
        background: conic-gradient(from 0deg, #5ec8dc, #037992, #299cb8, #5ec8dc);
        opacity: .65; filter: blur(.5px); transition: opacity .3s ease, transform .5s ease;
    }
    .pf-avatar-wrap:hover .pf-avatar-ring { opacity: 1; }
    .pf-avatar {
        position: relative; width: 116px; height: 116px; border-radius: 50%; overflow: hidden;
        border: 5px solid #fff; background: var(--grad); color: #fff;
        display: grid; place-items: center; font-size: 2.2rem; font-weight: 800;
        box-shadow: 0 10px 28px rgba(2,37,51,.22);
    }
    .pf-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .4s ease; }
    .pf-avatar-wrap:hover .pf-avatar img { transform: scale(1.06); }
    .pf-cam {
        position: absolute; right: 2px; bottom: 4px; z-index: 3; width: 38px; height: 38px; border-radius: 50%;
        display: grid; place-items: center; cursor: pointer;
        background: var(--primary); color: #fff; border: 3px solid #fff;
        box-shadow: 0 6px 16px rgba(3,121,146,.38);
        transition: transform .25s cubic-bezier(.34,1.56,.64,1), background .2s ease;
    }
    .pf-cam:hover, .pf-cam:focus-visible { transform: scale(1.15) rotate(-8deg); background: var(--primary-dark); outline: none; }
    .pf-cam svg { width: 17px; height: 17px; }

    .pf-actions[hidden], .pf-error[hidden] { display: none; }
    .pf-error { margin: .75rem 0 0; font-size: .82rem; font-weight: 600; color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; padding: .5rem .75rem; }
    .pf-name { font-size: 1.26rem; font-weight: 800; margin-top: .85rem; letter-spacing: -.3px; line-height: 1.25; }
    .pf-email { color: var(--muted); font-size: .84rem; margin: .2rem 0 .65rem; overflow-wrap: anywhere; }
    .pf-prodi-badge {
        display: inline-flex; align-items: center; gap: .38rem;
        padding: .28rem .78rem; border-radius: 999px;
        font-size: .74rem; font-weight: 700;
        background: var(--primary-light); color: var(--primary-dark);
    }
    .pf-prodi-badge .ico { width: 13px; height: 13px; color: var(--primary); }

    /* Statistik mini interaktif */
    .pf-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: .55rem; margin: 1.15rem 0; }
    .pf-stat {
        position: relative; overflow: hidden; cursor: pointer; border: 1px solid #d9eaf0;
        background: linear-gradient(180deg, #f7fbfd, #ebf5f9);
        border-radius: 16px; padding: .82rem .4rem; font: inherit;
        transition: transform .24s cubic-bezier(.34,1.56,.64,1), box-shadow .24s ease, border-color .24s ease;
    }
    .pf-stat::before {
        content: ""; position: absolute; left: 0; right: 0; top: 0; height: 3px;
        background: var(--grad); transform: scaleX(0); transition: transform .25s ease;
    }
    .pf-stat:hover { transform: translateY(-4px); border-color: rgba(3,121,146,.35); box-shadow: 0 10px 22px rgba(3,121,146,.14); }
    .pf-stat:hover::before { transform: scaleX(1); }
    .pf-stat b { display: block; font-size: 1.4rem; font-weight: 800; color: var(--primary-dark); line-height: 1.1; }
    .pf-stat span { display: block; font-size: .72rem; font-weight: 700; color: var(--muted); margin-top: .18rem; }

    /* Biodata ringkas */
    .pf-info { margin: 0; text-align: left; border-top: 1px dashed var(--border); padding-top: .45rem; }
    .pf-info div {
        display: flex; align-items: center; justify-content: space-between; gap: .75rem;
        padding: .58rem .45rem; border-radius: 11px; border-bottom: 1px solid #eef4f7;
        font-size: .84rem; transition: background .18s ease, transform .18s ease;
    }
    .pf-info div:hover { background: #f5fafc; transform: translateX(2px); }
    .pf-info div:last-child { border-bottom: 0; }
    .pf-info dt { display: flex; align-items: center; gap: .5rem; color: var(--muted); font-weight: 600; flex: none; }
    .pf-info dt .ico { width: 15px; height: 15px; color: var(--primary); opacity: .9; }
    .pf-info dd { margin: 0; font-weight: 700; text-align: right; color: var(--text); min-width: 0; overflow-wrap: break-word; }
    .pf-info dd.is-email { font-size: .8rem; font-weight: 600; word-break: normal; overflow-wrap: anywhere; }
    .pf-status { display: inline-flex; align-items: center; gap: .4rem; font-size: .78rem; font-weight: 700; color: #047857; background: #d1fae5; border-radius: 999px; padding: .16rem .65rem; }
    .pf-status::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: #10b981; box-shadow: 0 0 0 3px rgba(16,185,129,.22); }
    .pf-edit-btn { margin-top: 1.1rem; border-radius: 13px; padding: .72rem 1rem; }
    .pf-edit-btn .ico { width: 16px; height: 16px; }

    /* ---------- Konten kanan: Tab navigasi & Panel ---------- */
    .pf-main { min-width: 0; display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; }
    .pf-side { min-width: 0; }
    .pf-tabs {
        scroll-margin-top: 90px;
        display: flex; align-items: center; gap: .45rem; flex-wrap: wrap;
        background: rgba(255,255,255,.88); backdrop-filter: blur(8px);
        border: 1.5px solid var(--border); border-radius: 18px;
        padding: .45rem; box-shadow: var(--shadow-sm);
    }
    .pf-tab {
        display: inline-flex; align-items: center; gap: .45rem;
        padding: .52rem .95rem; border-radius: 12px; border: 0; cursor: pointer;
        background: transparent; color: var(--muted); font: inherit; font-size: .84rem; font-weight: 700;
        transition: background .2s ease, color .2s ease, transform .2s ease, box-shadow .2s ease;
    }
    .pf-tab:hover { color: var(--primary-dark); background: var(--primary-light); }
    .pf-tab.is-active {
        background: var(--grad); color: #fff;
        box-shadow: 0 6px 16px rgba(3,121,146,.28);
    }
    .pf-tab .ico { width: 15px; height: 15px; }
    .pf-tab .t-cnt {
        font-size: .72rem; font-weight: 800; padding: .08rem .48rem; border-radius: 999px;
        background: #e6f2f6; color: var(--primary-dark);
    }
    .pf-tab.is-active .t-cnt { background: rgba(255,255,255,.24); color: #fff; }

    /* Panel wrapper tiap section agar tertata rapi */
    .pf-panel {
        scroll-margin-top: 90px;
        background: var(--card); border: 1.5px solid var(--border); border-radius: 22px;
        padding: 1.35rem 1.45rem; box-shadow: var(--shadow-sm);
        transition: box-shadow .25s ease, border-color .25s ease;
    }
    .pf-panel:hover { box-shadow: var(--shadow); border-color: rgba(3,121,146,.24); }
    .pf-panel[hidden] { display: none; }
    .pf-panel.is-switching { animation: pfTabIn .38s cubic-bezier(.16,1,.3,1) both; }
    @keyframes pfTabIn { from { opacity: 0; transform: translateY(10px) scale(.99); } to { opacity: 1; transform: none; } }

    .pf-section-head {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap;
        gap: .65rem 1rem; margin-bottom: 1.1rem; padding-bottom: .85rem; border-bottom: 1px dashed var(--border);
    }
    .pf-sec-left { display: flex; align-items: center; gap: .75rem; }
    .pf-sec-ico {
        width: 38px; height: 38px; border-radius: 12px; flex: none;
        display: grid; place-items: center; background: var(--primary-light); color: var(--primary);
        transition: transform .3s cubic-bezier(.34,1.56,.64,1);
    }
    .pf-panel:hover .pf-sec-ico { transform: rotate(-6deg) scale(1.06); }
    .pf-sec-ico .ico { width: 19px; height: 19px; }
    .pf-section-head h2 { font-size: 1.12rem; font-weight: 800; letter-spacing: -.25px; display: flex; align-items: center; gap: .5rem; margin: 0; }
    .pf-section-head p { font-size: .8rem; color: var(--muted); margin: .1rem 0 0; }
    .pf-section-head .count {
        font-size: .74rem; font-weight: 800; background: var(--primary-light);
        color: var(--primary-dark); border-radius: 999px; padding: .14rem .58rem;
    }

    /* ---------- Kartu Tiket Digital ---------- */
    .pf-ticket {
        position: relative; overflow: hidden;
        display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;
        background: linear-gradient(135deg, #ffffff 0%, #f7fbfd 100%);
        border: 1.5px solid #d5e8ef; border-radius: 18px;
        padding: 1.05rem 1.25rem; margin-bottom: .75rem;
        --mx: 50%; --my: 50%;
        background-image: radial-gradient(260px circle at var(--mx) var(--my), rgba(41,156,184,.10), transparent 65%);
        transition: transform .25s cubic-bezier(.16,1,.3,1), box-shadow .25s ease, border-color .25s ease;
    }
    .pf-ticket:last-child { margin-bottom: 0; }
    .pf-ticket::before {
        content: ""; position: absolute; left: 0; top: 12px; bottom: 12px; width: 4px;
        border-radius: 0 4px 4px 0; background: var(--grad);
    }
    .pf-ticket:hover { transform: translateY(-3px); border-color: rgba(3,121,146,.4); box-shadow: 0 12px 28px rgba(3,121,146,.12); }
    .pf-ticket .t-ico {
        width: 48px; height: 48px; border-radius: 15px; flex: none;
        display: grid; place-items: center; background: var(--grad); color: #fff;
        box-shadow: 0 8px 18px rgba(3,121,146,.24);
        transition: transform .3s cubic-bezier(.34,1.56,.64,1);
    }
    .pf-ticket:hover .t-ico { transform: rotate(-8deg) scale(1.08); }
    .pf-ticket .t-ico .ico { width: 22px; height: 22px; }
    .pf-ticket .t-main { flex: 1; min-width: 200px; }
    .pf-code-row { display: inline-flex; align-items: center; gap: .35rem; }
    .pf-ticket .t-code {
        display: inline-block; font-family: var(--font); font-variant-numeric: tabular-nums;
        font-size: .76rem; font-weight: 800; letter-spacing: .04em;
        color: var(--primary-dark); background: var(--primary-light);
        border: 1px solid rgba(3,121,146,.18); border-radius: 8px; padding: .18rem .58rem;
    }
    .pf-copy {
        border: 1px solid var(--border); background: #fff; color: var(--muted);
        border-radius: 7px; padding: .16rem .45rem; font: inherit; font-size: .7rem; font-weight: 700;
        cursor: pointer; transition: all .18s ease;
    }
    .pf-copy:hover { border-color: var(--primary); color: var(--primary); background: var(--primary-light); }
    .pf-copy.is-copied { border-color: #10b981; background: #d1fae5; color: #065f46; }
    .pf-ticket h3 { font-size: 1.04rem; font-weight: 800; margin: .35rem 0 .15rem; }
    .pf-ticket .t-meta { font-size: .8rem; color: var(--muted); font-weight: 500; }
    .pf-ticket .t-side { display: flex; align-items: center; gap: .6rem; }

    /* Empty state lebih ringkas di dalam panel */
    .pf-panel .empty-state { padding: 2.2rem 1.25rem; border-radius: 16px; }
    .pf-panel .project-grid { grid-template-columns: repeat(auto-fill, minmax(min(250px, 100%), 1fr)); gap: 1.15rem; }

    /* ---------- Pengatur foto (crop) ---------- */
    .crop-modal { position: fixed; inset: 0; z-index: 1000; display: grid; place-items: center; padding: 1rem; background: rgba(2,37,51,.62); backdrop-filter: blur(3px); }
    .crop-modal[hidden] { display: none; }
    .crop-dialog { width: 100%; max-width: 380px; background: #fff; border-radius: 22px; padding: 1.4rem; text-align: center; box-shadow: 0 30px 80px rgba(2,37,51,.4); animation: cfPop .22s ease; }
    .crop-dialog h3 { font-size: 1.15rem; font-weight: 800; }
    .crop-sub { font-size: .83rem; color: var(--muted); margin-top: .25rem; }
    .crop-stage { position: relative; width: min(300px, 100%); aspect-ratio: 1; margin: 1.1rem auto; overflow: hidden; border-radius: 16px; background: #0b1f2a; touch-action: none; cursor: grab; user-select: none; }
    .crop-stage.is-drag { cursor: grabbing; }
    .crop-stage img { position: absolute; max-width: none; user-select: none; pointer-events: none; }
    .crop-mask { position: absolute; inset: 0; pointer-events: none; background: radial-gradient(circle closest-side at center, transparent 99%, rgba(2,37,51,.62) 100%); }
    .crop-mask::after { content: ""; position: absolute; inset: 0; border-radius: 50%; border: 2px solid rgba(255,255,255,.92); }
    .crop-zoom { display: flex; align-items: center; gap: .6rem; padding: 0 .25rem; }
    .crop-zoom input[type=range] { flex: 1; accent-color: var(--primary); }
    .crop-zoom button { width: 34px; height: 34px; border-radius: 50%; border: 1.5px solid var(--border); background: #fff; font-size: 1.15rem; font-weight: 700; line-height: 1; cursor: pointer; color: var(--primary-dark); }
    .crop-zoom button:hover { border-color: var(--primary); color: var(--primary); }
    .crop-btns { display: flex; gap: .5rem; justify-content: center; margin-top: 1.2rem; }
    .crop-tip { font-size: .75rem; color: var(--muted); margin-top: .7rem; }

    @keyframes cfPop { from { opacity: 0; transform: translateY(14px) scale(.96); } to { opacity: 1; transform: none; } }
    .cf-dialog { max-width: 360px; padding: 1.8rem 1.5rem 1.4rem; }
    .cf-preview { position: relative; width: 148px; height: 148px; margin: 0 auto 1.1rem; border-radius: 50%; padding: 5px; background: var(--grad); box-shadow: 0 12px 30px rgba(3,121,146,.3); }
    .cf-preview > div, .cf-preview img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: grid; place-items: center; border: 4px solid #fff; background: var(--grad); color: #fff; font-size: 2.2rem; font-weight: 800; }
    .cf-badge { position: absolute; right: 2px; bottom: 6px; width: 34px; height: 34px; border-radius: 50%; display: grid; place-items: center; background: #10b981; color: #fff; border: 3px solid #fff; }
    .cf-badge svg { width: 16px; height: 16px; }
    .cf-badge.is-danger { background: #dc2626; }
    .cf-btns { display: grid; gap: .55rem; margin-top: 1.3rem; }
    .cf-btns .row { display: grid; grid-template-columns: 1fr 1fr; gap: .55rem; }
    .cf-btns .btn { width: 100%; justify-content: center; }
    .cf-btns .btn[disabled] { opacity: .7; cursor: wait; }

    /* ---------- Kelompok proyek ---------- */
    .team-card {
        background: #fbfdfe; border: 1.5px solid var(--border); border-radius: 18px;
        box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 1rem;
        transition: box-shadow .25s ease, transform .25s ease, border-color .25s ease;
    }
    .team-card:last-child { margin-bottom: 0; }
    .team-card:hover { box-shadow: 0 12px 28px rgba(3,121,146,.10); border-color: rgba(3,121,146,.3); transform: translateY(-2px); }
    .team-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; padding: 1.05rem 1.25rem; background: var(--grad-soft); border-bottom: 1px solid var(--border); }
    .team-kicker { display: inline-flex; align-items: center; gap: .3rem; font-size: .7rem; font-weight: 800; letter-spacing: .6px; text-transform: uppercase; color: var(--primary); }
    .team-kicker.is-lead { color: #b45309; }
    .team-head h3 { font-size: 1.04rem; font-weight: 800; letter-spacing: -.2px; margin-top: .18rem; }
    .team-count { flex: none; font-size: .75rem; font-weight: 800; color: var(--primary-dark); background: #fff; border: 1px solid var(--border); border-radius: 999px; padding: .26rem .8rem; }
    .team-list { list-style: none; margin: 0; padding: .45rem .8rem; background: #fff; }
    .team-row { display: flex; align-items: center; gap: .8rem; padding: .62rem .55rem; border-radius: 13px; transition: background .18s ease, transform .18s ease; }
    .team-row + .team-row { border-top: 1px solid #eef4f7; }
    .team-row:hover { background: #f4fafc; transform: translateX(3px); }
    .team-av {
        width: 40px; height: 40px; border-radius: 13px; flex: none; display: grid; place-items: center;
        font-size: .82rem; font-weight: 800; color: var(--primary-dark); background: var(--primary-light);
        transition: transform .25s cubic-bezier(.34,1.56,.64,1);
    }
    .team-row:hover .team-av { transform: scale(1.08) rotate(-4deg); }
    .team-av.is-lead { background: linear-gradient(135deg, #d97706, #f59e0b); color: #fff; box-shadow: 0 6px 14px rgba(245,158,11,.25); }
    .team-info { flex: 1; min-width: 0; }
    .team-info strong { display: block; font-size: .92rem; font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .team-info strong em { font-style: normal; font-weight: 700; color: var(--primary); font-size: .78rem; }
    .team-info small { display: block; font-size: .78rem; color: var(--muted); }
    .team-role { flex: none; font-size: .7rem; font-weight: 800; letter-spacing: .3px; text-transform: uppercase; border-radius: 999px; padding: .22rem .68rem; color: var(--primary-dark); background: var(--primary-light); }
    .team-role.is-lead { color: #92400e; background: #fef3c7; }
    .team-del { flex: none; }
    .team-member-actions { display: flex; align-items: center; gap: .35rem; flex: none; }
    .team-edit-toggle { width: 34px; height: 34px; border-radius: 10px; border: 0; display: grid; place-items: center; cursor: pointer; background: #f1f7f9; color: var(--primary); transition: background .15s ease, transform .2s cubic-bezier(.34,1.56,.64,1); }
    .team-edit-toggle:hover { background: var(--primary-light); transform: scale(1.08); }
    .team-edit-toggle .ico { width: 17px; height: 17px; }
    .team-del button { width: 34px; height: 34px; border-radius: 10px; border: 0; display: grid; place-items: center; cursor: pointer; background: #f1f7f9; color: var(--muted); transition: background .15s ease, color .15s ease, transform .2s cubic-bezier(.34,1.56,.64,1); }
    .team-del button:hover { background: #fee2e2; color: #b91c1c; transform: scale(1.08); }
    .team-del button .ico { width: 17px; height: 17px; }
    .team-row.is-editing { flex-wrap: wrap; }
    .team-edit-form { flex: 1 0 100%; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .55rem; padding: .8rem; border-radius: 12px; background: #f7fbfc; border: 1px solid var(--border); }
    .team-edit-form[hidden] { display: none; }
    .team-edit-form label { display: grid; gap: .25rem; font-size: .73rem; font-weight: 700; color: var(--muted); }
    .team-edit-form input { width: 100%; min-width: 0; padding: .58rem .65rem; border: 1px solid var(--border); border-radius: 9px; font: inherit; font-size: .82rem; background: #fff; }
    .team-edit-form input:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(3,121,146,.12); }
    .team-edit-actions { grid-column: 1 / -1; display: flex; gap: .45rem; }
    @media (max-width: 700px) { .team-edit-form { grid-template-columns: minmax(0, 1fr); } .team-edit-actions { grid-column: auto; } }
    .team-foot { padding: .9rem 1.25rem 1.05rem; border-top: 1px dashed var(--border); display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; font-size: .8rem; color: var(--muted); background: #fff; }
    .btn-leave { background: #fff; color: #b91c1c; border: 1px solid #fecaca; }
    .btn-leave:hover { background: #fee2e2; }

    /* ---------- Keyframes animasi profil ---------- */
    @media (prefers-reduced-motion: no-preference) {
        @keyframes pfDrift { 0%,100% { transform: translate(0,0) scale(1); } 50% { transform: translate(22px,-18px) scale(1.1); } }
        @keyframes pfCover { 0%,100% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } }
        @keyframes pfShine { 0%,65% { left: -60%; } 100% { left: 140%; } }
        @keyframes pfSpin  { to { transform: rotate(360deg); } }
        @keyframes pfPulse { 0% { box-shadow: 0 0 0 0 rgba(16,185,129,.65); } 70%,100% { box-shadow: 0 0 0 8px rgba(16,185,129,0); } }

        .pf-bg i:nth-child(1) { animation: pfDrift 14s ease-in-out infinite; }
        .pf-bg i:nth-child(2) { animation: pfDrift 18s ease-in-out -4s infinite reverse; }
        .pf-bg i:nth-child(3) { animation: pfDrift 16s ease-in-out -8s infinite; }
        .pf-cover { animation: pfCover 10s ease-in-out infinite; }
        .pf-cover-shine { animation: pfShine 7s ease-in-out 1.2s infinite; }
        .pf-avatar-ring { animation: pfSpin 12s linear infinite; }
        .pf-live-pill i { animation: pfPulse 1.8s ease-out infinite; }
    }

    @media (max-width: 960px) {
        .pf-layout { grid-template-columns: minmax(0, 1fr); }
        .pf-side { position: static; }
    }
    @media (max-width: 600px) {
        .pf-bg { inset: -30px -14px auto -14px; }
    }
    @media (max-width: 560px) {
        .team-role { display: none; }
        .pf-tabs { overflow-x: auto; flex-wrap: nowrap; scrollbar-width: none; }
        .pf-tabs::-webkit-scrollbar { display: none; }
        .pf-tab { flex-shrink: 0; }
        .pf-panel { padding: 1.05rem; border-radius: 18px; }
        .pf-ticket { padding: .95rem 1rem; }
        .pf-ticket .t-side { width: 100%; justify-content: space-between; }
        .pf-stats { gap: .4rem; }
        .pf-stat b { font-size: 1.22rem; }
    }
    @media (prefers-reduced-motion: reduce) {
        .crop-dialog, .pf-panel.is-switching { animation: none; }
        .pf-card, .pf-stat, .pf-ticket, .team-card, .pf-cam, .pf-avatar img, .pf-tab { transition: none; }
    }
</style>

<div class="pf-shell" id="pf-shell">
    <div class="pf-bg" aria-hidden="true"><i></i><i></i><i></i></div>

    <div class="pf-head" data-reveal="up">
        <div>
            <h1>Profil Saya</h1>
            <p>Biodata, tiket, proyek, dan kelompokmu ada di satu tempat.</p>
        </div>
        <div class="pf-head-actions">
            <span class="pf-live-pill"><i aria-hidden="true"></i>Akun Aktif</span>
            <a href="/projects" class="btn btn-outline btn-sm">Jelajahi Proyek →</a>
        </div>
    </div>

    <div class="pf-layout">
        <!-- ===================== KOLOM KIRI: PROFIL ===================== -->
        <aside class="pf-side" data-reveal="left" data-delay="0.06">
            <div class="pf-card" id="pf-card">
                <div class="pf-cover">
                    <span class="pf-cover-shine" aria-hidden="true"></span>
                </div>
                <div class="pf-body">
                    <form id="avatar-form" method="POST" action="/profile/avatar" enctype="multipart/form-data">
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <div class="pf-avatar-wrap">
                            <span class="pf-avatar-ring" aria-hidden="true"></span>
                            <div class="pf-avatar" id="avatar-preview">
                                <?php if ($avatarUrl): ?>
                                    <img src="<?= e($avatarUrl) ?>" alt="Foto profil <?= e($user['name']) ?>">
                                <?php else: ?>
                                    <?= e(initials($user['name'])) ?>
                                <?php endif; ?>
                            </div>
                            <label for="avatar-input" class="pf-cam" tabindex="0" title="<?= $avatarUrl ? 'Ganti foto profil' : 'Tambah foto profil' ?>" aria-label="<?= $avatarUrl ? 'Ganti foto profil' : 'Tambah foto profil' ?>">
                                <?= icon('camera') ?>
                            </label>
                            <input type="file" id="avatar-input" name="avatar" accept="image/jpeg,image/png,image/webp" hidden>
                        </div>

                        <p class="pf-error" id="avatar-error" hidden></p>
                    </form>

                    <h2 class="pf-name"><?= e($user['name']) ?></h2>
                    <p class="pf-email"><?= e($user['email']) ?></p>
                    <span class="pf-prodi-badge"><?= icon('graduation') ?> Mahasiswa Teknik Informatika</span>

                    <div class="pf-stats">
                        <button type="button" class="pf-stat" data-pf-jump="projects" title="Lihat proyek saya">
                            <b data-count="<?= (int) $projectCnt ?>"><?= (int) $projectCnt ?></b>
                            <span>Proyek</span>
                        </button>
                        <button type="button" class="pf-stat" data-pf-jump="tickets" title="Lihat tiket saya">
                            <b data-count="<?= (int) $ticketCnt ?>"><?= (int) $ticketCnt ?></b>
                            <span>Tiket</span>
                        </button>
                        <button type="button" class="pf-stat" data-pf-jump="all" title="Lihat semua ringkasan">
                            <?php if (!empty($user['semester'])): ?>
                            <b data-count="<?= (int) $user['semester'] ?>"><?= (int) $user['semester'] ?></b>
                            <?php else: ?>
                            <b>-</b>
                            <?php endif; ?>
                            <span>Semester</span>
                        </button>
                    </div>

                    <dl class="pf-info">
                        <div><dt><?= icon('id-card') ?>NIM</dt><dd><?= e($user['nim'] ?? '-') ?></dd></div>
                        <div><dt><?= icon('mail') ?>Email</dt><dd class="is-email"><?= e($user['email'] ?? '-') ?></dd></div>
                        <div><dt><?= icon('users-class') ?>Kelas</dt><dd><?= e($user['class'] ?: '-') ?></dd></div>
                        <div><dt><?= icon('calendar') ?>Semester</dt><dd><?= e((string) ($user['semester_label'] ?? $user['semester'] ?? 'Belum Memulai')) ?></dd></div>
                        <div><dt><?= icon('graduation') ?>Prodi</dt><dd>Teknik Informatika</dd></div>
                        <div><dt><?= icon('shield') ?>Status</dt><dd><span class="pf-status">Aktif</span></dd></div>
                    </dl>

                    <a href="/profile/edit" class="btn btn-primary btn-block pf-edit-btn"><?= icon('pencil') ?> Edit Akun &amp; Password</a>
                </div>
            </div>
        </aside>

        <!-- ===================== KOLOM KANAN: TIKET, PROYEK & KELOMPOK ===================== -->
        <div class="pf-main">
            <div class="pf-tabs" role="tablist" aria-label="Bagian profil" data-reveal="up" data-delay="0.08">
                <button type="button" class="pf-tab is-active" role="tab" aria-selected="true" data-pf-tab="all">
                    <?= icon('box') ?> Semua
                </button>
                <button type="button" class="pf-tab" role="tab" aria-selected="false" data-pf-tab="tickets">
                    <?= icon('ticket') ?> Tiket <span class="t-cnt"><?= (int) $ticketCnt ?></span>
                </button>
                <button type="button" class="pf-tab" role="tab" aria-selected="false" data-pf-tab="projects">
                    <?= icon('folder') ?> Proyek <span class="t-cnt"><?= (int) $projectCnt ?></span>
                </button>
                <button type="button" class="pf-tab" role="tab" aria-selected="false" data-pf-tab="integrity">
                    <?= icon('shield') ?> Pakta Integritas
                </button>
                <?php if ($teamCnt > 0): ?>
                <button type="button" class="pf-tab" role="tab" aria-selected="false" data-pf-tab="teams">
                    <?= icon('users') ?> Kelompok <span class="t-cnt"><?= (int) $teamCnt ?></span>
                </button>
                <?php endif; ?>
            </div>

            <section class="pf-panel" data-pf-section="tickets" data-reveal="up" data-delay="0.12">
                <div class="pf-section-head">
                    <div class="pf-sec-left">
                        <span class="pf-sec-ico"><?= icon('ticket') ?></span>
                        <div>
                            <h2>Tiket Proyek Saya <?php if ($ticketCnt): ?><span class="count"><?= (int) $ticketCnt ?></span><?php endif; ?></h2>
                            <p>Bukti klaim Project War yang sudah kamu amankan.</p>
                        </div>
                    </div>
                </div>

                <?php if (empty($claims)): ?>
                <div class="empty-state">
                    <div class="icon"><?= icon('ticket') ?></div>
                    <p><strong>Belum ada tiket proyek.</strong></p>
                    <p class="text-sm">Klaim proyek kelompok lewat tombol <strong>KLAIM PROYEK SEKARANG!</strong> di Beranda saat Project War dibuka.</p>
                    <a href="/#klaim-tiket" class="btn btn-primary btn-sm" style="margin-top:1rem;">Ke Beranda</a>
                </div>
                <?php else: ?>
                    <?php foreach ($claims as $c): ?>
                    <div class="pf-ticket">
                        <span class="t-ico"><?= icon('ticket') ?></span>
                        <div class="t-main">
                            <div class="pf-code-row">
                                <span class="t-code"><?= e($c['ticket_code']) ?></span>
                                <button type="button" class="pf-copy" data-copy="<?= e($c['ticket_code']) ?>" title="Salin kode tiket">Salin</button>
                            </div>
                            <h3><?= e($c['project_title']) ?></h3>
                            <div class="t-meta">
                                <?= e($c['semester_name'] ?? '-') ?><?= !empty($c['academic_year']) ? ' · ' . e($c['academic_year']) : '' ?><?= !empty($c['claimed_term']) ? ' · ' . e($c['claimed_term']) : '' ?>
                                · Diklaim <?= e(format_datetime($c['claimed_at'])) ?>
                                <?php if (!empty($c['group_name'])): ?>
                                    · <?= e($c['group_name']) ?>
                                <?php else: ?>
                                    · Pemilik: <?= e($c['student_name'] ?? $user['name']) ?><?= !empty($c['student_nim']) ? ' · ' . e($c['student_nim']) : '' ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="t-side">
                            <?php if (($c['status'] ?? '') === 'claimed'): ?>
                                <span class="badge badge-success">● Terklaim</span>
                            <?php else: ?>
                                <span class="badge badge-secondary"><?= e($c['status'] ?? '-') ?></span>
                            <?php endif; ?>
                            <?php if (!empty($c['can_link_to_group'])): ?>
                            <form method="POST" action="/profile/claims/<?= (int) $c['id'] ?>/link"
                                  data-confirm="Klaim akan dihubungkan ke kelompok aktif tanpa mengubah pemilik tiket."
                                  data-confirm-title="Hubungkan klaim ke kelompok?"
                                  data-confirm-ok="Ya, hubungkan">
                                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                <button type="submit" class="btn btn-outline btn-sm">Hubungkan ke Kelompok</button>
                            </form>
                            <?php endif; ?>
                            <a href="/claims/<?= (int) $c['id'] ?>" class="btn btn-outline btn-sm">Lihat detail →</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>

            <section class="pf-panel" data-pf-section="integrity" data-reveal="up" data-delay="0.30">
                <div class="pf-section-head">
                    <div class="pf-sec-left">
                        <span class="pf-sec-ico"><?= icon('shield') ?></span>
                        <div>
                            <h2>Pakta Integritas Project War</h2>
                            <p>Dokumen resmi penyelenggara.</p>
                        </div>
                    </div>
                </div>
                <?php if (!empty($integrityDocument) && !empty($integrityDocument['filename'])): ?>
                <div class="pf-card" style="padding:1.2rem;">
                    <h3><?= e($integrityDocument['title']) ?></h3>
                    <?php if (!empty($integrityDocument['description'])): ?>
                    <p class="text-sm"><?= e($integrityDocument['description']) ?></p>
                    <?php endif; ?>
                    <p class="text-xs text-muted">Status: Dokumen diterbitkan<?= !empty($integrityDocument['published_at']) ? ' · ' . e(format_datetime($integrityDocument['published_at'])) : '' ?></p>
                    <div class="flex gap-1" style="margin-top:.8rem;">
                        <a class="btn btn-outline btn-sm" href="/pakta/view" target="_blank" rel="noopener">Lihat Dokumen</a>
                        <a class="btn btn-primary btn-sm" href="/pakta/download">Download Pakta Integritas</a>
                    </div>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <div class="icon"><?= icon('shield') ?></div>
                    <p><strong>Dokumen Pakta Integritas belum tersedia.</strong></p>
                </div>
                <?php endif; ?>
            </section>

            <section class="pf-panel" data-pf-section="projects" data-reveal="up" data-delay="0.18">
                <div class="pf-section-head">
                    <div class="pf-sec-left">
                        <span class="pf-sec-ico"><?= icon('folder') ?></span>
                        <div>
                            <h2>Proyek Saya <?php if ($projectCnt): ?><span class="count"><?= (int) $projectCnt ?></span><?php endif; ?></h2>
                            <p>Daftar proyek yang sedang atau pernah kamu kerjakan.</p>
                        </div>
                    </div>
                </div>

                <?php if (empty($myProjects)): ?>
                <div class="empty-state">
                    <div class="icon"><?= icon('folder') ?></div>
                    <p><strong>Belum ada proyek.</strong></p>
                    <p class="text-sm">Proyek yang kamu kerjakan akan tampil di sini.</p>
                    <a href="/projects" class="btn btn-primary btn-sm" style="margin-top:1rem;">Jelajahi Proyek</a>
                </div>
                <?php else: ?>
                <div class="project-grid">
                    <?php foreach ($myProjects as $p) { $opts = ['role' => $p['role_in_project']]; include __DIR__ . '/../partials/project_card.php'; } ?>
                </div>
                <?php endif; ?>
            </section>

            <?php if (!empty($teams)): ?>
            <section class="pf-panel" id="kelompok" data-pf-section="teams" data-reveal="up" data-delay="0.24">
                <div class="pf-section-head">
                    <div class="pf-sec-left">
                        <span class="pf-sec-ico"><?= icon('users') ?></span>
                        <div>
                            <h2>Kelompok Proyek <span class="count"><?= (int) $teamCnt ?></span></h2>
                            <p>Teman sekelompokmu dan proyek yang mereka klaim.</p>
                        </div>
                    </div>
                    <a href="/profile/edit#members" class="btn btn-outline btn-sm"><?= icon('users') ?> Kelola Anggota</a>
                </div>
                <?php foreach ($teams as $t):
                    $isManager = !empty($t['is_manager']);
                    $isLead = ($t['role'] ?? '') === 'Ketua';
                    $pid = (int) $t['id'];
                ?>
                <div class="team-card">
                    <div class="team-head">
                        <div>
                            <span class="team-kicker<?= $isLead ? ' is-lead' : '' ?>"><?= $isLead ? '👑 Kamu adalah Ketua' : '👥 Kamu adalah Anggota' ?></span>
                            <h3><?= e($t['title']) ?></h3>
                        </div>
                        <span class="team-count"><?= count($t['members']) ?> anggota</span>
                    </div>

                    <ul class="team-list">
                        <?php foreach ($t['members'] as $m):
                            $isMe = (int) $m['id'] === (int) ($user['id'] ?? 0);
                            $isK  = ($m['role_in_project'] ?? '') === 'Ketua';
                            $meta = trim((string) ($m['nim'] ?? '') . (!empty($m['class']) ? ' · ' . $m['class'] : ''));
                        ?>
                        <li class="team-row">
                            <span class="team-av<?= $isK ? ' is-lead' : '' ?>"><?= e(initials($m['name'])) ?></span>
                            <span class="team-info">
                                <strong><?= e($m['name']) ?><?php if ($isMe): ?> <em>(Kamu)</em><?php endif; ?></strong>
                                <small><?= e($meta) ?></small>
                            </span>
                            <span class="team-role<?= $isK ? ' is-lead' : '' ?>"><?= $isK ? 'Ketua' : 'Anggota' ?></span>
                            <?php if ($isManager): ?>
                            <div class="team-member-actions">
                                <?php if (empty($m['student_user_id'])): ?>
                                <button type="button" class="team-edit-toggle" aria-expanded="false" aria-label="Edit data <?= e($m['name']) ?>" title="Edit data anggota"><?= icon('pencil') ?></button>
                                <?php endif; ?>
                                <?php if (!$isK): ?>
                            <form class="team-del" method="POST" action="/profile/projects/<?= $pid ?>/members/remove"
                                  data-confirm="<?= e($m['name']) ?> akan dikeluarkan dari kelompok dan bisa bergabung ke proyek lain."
                                  data-confirm-title="Keluarkan anggota?" data-confirm-ok="Ya, keluarkan" data-confirm-variant="danger">
                                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="membership_id" value="<?= (int) $m['membership_id'] ?>">
                                <button type="submit" aria-label="Keluarkan <?= e($m['name']) ?>" title="Keluarkan dari kelompok"><?= icon('trash') ?></button>
                            </form>
                                <?php endif; ?>
                            </div>
                            <?php if (empty($m['student_user_id'])): ?>
                            <form class="team-edit-form" method="POST" action="/profile/projects/<?= $pid ?>/members/update" hidden>
                                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="membership_id" value="<?= (int) $m['membership_id'] ?>">
                                <label>Nama
                                    <input type="text" name="member_name" value="<?= e($m['name']) ?>" minlength="3" maxlength="100" required>
                                </label>
                                <label>NIM
                                    <input type="text" name="member_nim" value="<?= e($m['nim'] ?? '') ?>" minlength="3" maxlength="20" pattern="[A-Za-z0-9-]+" required>
                                </label>
                                <label>Kelas
                                    <input type="text" name="member_class" value="<?= e($m['class'] ?? '') ?>" maxlength="20">
                                </label>
                                <div class="team-edit-actions">
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                    <button type="button" class="btn btn-outline btn-sm team-edit-cancel">Batal</button>
                                </div>
                            </form>
                            <?php endif; ?>
                            <?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>

                    <?php if (!$isLead): ?>
                    <div class="team-foot">
                        <span>Anggota kelompok dikelola oleh Ketua.</span>
                        <form method="POST" action="/profile/projects/<?= $pid ?>/leave"
                              data-confirm="Kamu akan keluar dari kelompok ini dan tidak lagi tercatat sebagai anggota proyeknya."
                              data-confirm-title="Keluar dari kelompok?" data-confirm-ok="Ya, keluar" data-confirm-variant="danger">
                            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                            <button type="submit" class="btn btn-sm btn-leave">Keluar dari kelompok</button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </section>
            <?php else: ?>
            <section class="pf-panel" id="kelompok" data-pf-section="teams" data-reveal="up">
                <div class="empty-state">
                    <div class="icon"><?= icon('users') ?></div>
                    <p><strong>Kamu belum tergabung dalam kelompok.</strong></p>
                    <p class="text-sm">Buat kelompok atau terima undangan lewat Edit Profil.</p>
                    <a href="/profile/edit#members" class="btn btn-primary btn-sm" style="margin-top:1rem;">Kelola Kelompok</a>
                </div>
            </section>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="crop-modal" id="crop-modal" hidden role="dialog" aria-modal="true" aria-labelledby="crop-title">
    <div class="crop-dialog">
        <h3 id="crop-title">Atur Foto Profil</h3>
        <p class="crop-sub">Geser foto dan atur zoom sampai posisinya pas di dalam lingkaran.</p>
        <div class="crop-stage" id="crop-stage">
            <img id="crop-img" alt="" draggable="false">
            <div class="crop-mask"></div>
        </div>
        <div class="crop-zoom">
            <button type="button" id="crop-zout" aria-label="Perkecil">&minus;</button>
            <input type="range" id="crop-zoom" min="1" max="4" step="0.01" value="1" aria-label="Zoom">
            <button type="button" id="crop-zin" aria-label="Perbesar">+</button>
        </div>
        <p class="crop-tip">Tips: scroll mouse juga bisa untuk zoom.</p>
        <div class="crop-btns">
            <button type="button" class="btn btn-outline btn-sm" id="crop-reset">Reset</button>
            <button type="button" class="btn btn-outline btn-sm" id="crop-cancel">Batal</button>
            <button type="button" class="btn btn-primary btn-sm" id="crop-apply">Lanjut</button>
        </div>
    </div>
</div>

<!-- Pop up konfirmasi simpan foto -->
<div class="crop-modal" id="confirm-modal" hidden role="dialog" aria-modal="true" aria-labelledby="cf-title">
    <div class="crop-dialog cf-dialog">
        <div class="cf-preview">
            <img id="cf-img" alt="Pratinjau foto profil baru">
            <span class="cf-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span>
        </div>
        <h3 id="cf-title">Pakai foto ini?</h3>
        <p class="crop-sub">Beginilah tampilan fotomu di TIF Hub. Foto profil lamamu akan diganti.</p>
        <div class="cf-btns">
            <button type="button" class="btn btn-primary" id="cf-save">Ya, simpan foto</button>
            <div class="row">
                <button type="button" class="btn btn-outline btn-sm" id="cf-again">Atur ulang</button>
                <button type="button" class="btn btn-outline btn-sm" id="cf-cancel">Batal</button>
            </div>
        </div>
    </div>
</div>

<script nonce="<?= e(csp_nonce()) ?>">
/* Tab filter + salin kode tiket + efek spotlight profil */
(function () {
    var shell = document.getElementById('pf-shell');
    if (!shell) return;

    var tabs = shell.querySelectorAll('[data-pf-tab]');
    var sections = shell.querySelectorAll('[data-pf-section]');
    var activeTab = 'all';

    function activate(tab, shouldScroll) {
        if (!shell.querySelector('[data-pf-tab="' + tab + '"]')) tab = 'all';
        activeTab = tab;
        tabs.forEach(function (b) {
            var on = b.getAttribute('data-pf-tab') === tab;
            b.classList.toggle('is-active', on);
            b.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        sections.forEach(function (sec) {
            var name = sec.getAttribute('data-pf-section');
            var show = (tab === 'all' || tab === name);
            sec.hidden = !show;
            if (show) {
                if (sec.hasAttribute('data-reveal')) sec.classList.add('is-in');
                sec.querySelectorAll('[data-reveal]:not(.is-in)').forEach(function (el) { el.classList.add('is-in'); });
                sec.classList.remove('is-switching');
                void sec.offsetWidth;
                sec.classList.add('is-switching');
            }
        });
        if (shouldScroll) {
            var target = tab === 'all'
                ? shell.querySelector('.pf-tabs')
                : shell.querySelector('[data-pf-section="' + tab + '"]');
            if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    tabs.forEach(function (b) {
        b.addEventListener('click', function () { activate(b.getAttribute('data-pf-tab'), false); });
    });
    shell.querySelectorAll('[data-pf-jump]').forEach(function (b) {
        b.addEventListener('click', function () { activate(b.getAttribute('data-pf-jump'), true); });
    });

    if (location.hash === '#kelompok') {
        activate('teams', true);
    }

    /* Salin kode tiket */
    shell.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('.pf-copy') : null;
        if (!btn) return;
        var code = btn.getAttribute('data-copy') || '';
        if (!code) return;
        var done = function () {
            btn.classList.add('is-copied');
            btn.textContent = '✓ Tersalin';
            setTimeout(function () { btn.classList.remove('is-copied'); btn.textContent = 'Salin'; }, 1800);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code).then(done, function () {});
        } else {
            var ta = document.createElement('textarea');
            ta.value = code; ta.style.position = 'fixed'; ta.style.opacity = '0';
            document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); done(); } catch (err) {}
            document.body.removeChild(ta);
        }
    });

    /* Spotlight mengikuti kursor */
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    var fine = window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches;
    if (!reduce && fine) {
        shell.querySelectorAll('.pf-card, .pf-ticket').forEach(function (el) {
            var raf = 0;
            el.addEventListener('pointermove', function (e) {
                var cx = e.clientX, cy = e.clientY;
                if (raf) return;
                raf = requestAnimationFrame(function () {
                    raf = 0;
                    var r = el.getBoundingClientRect();
                    el.style.setProperty('--mx', ((cx - r.left) / r.width * 100).toFixed(1) + '%');
                    el.style.setProperty('--my', ((cy - r.top) / r.height * 100).toFixed(1) + '%');
                });
            });
        });
    }
})();
</script>
<script nonce="<?= e(csp_nonce()) ?>">
document.querySelectorAll('.team-edit-toggle').forEach(function (button) {
    button.addEventListener('click', function () {
        var row = button.closest('.team-row');
        var form = row && row.querySelector('.team-edit-form');
        if (!row || !form) return;
        var open = form.hidden;
        document.querySelectorAll('.team-edit-form').forEach(function (other) { other.hidden = true; });
        document.querySelectorAll('.team-edit-toggle').forEach(function (toggle) { toggle.setAttribute('aria-expanded', 'false'); });
        document.querySelectorAll('.team-row.is-editing').forEach(function (editing) { editing.classList.remove('is-editing'); });
        if (open) {
            form.hidden = false;
            row.classList.add('is-editing');
            button.setAttribute('aria-expanded', 'true');
            form.querySelector('[name="member_name"]').focus();
        }
    });
});
document.querySelectorAll('.team-edit-cancel').forEach(function (button) {
    button.addEventListener('click', function () {
        var row = button.closest('.team-row');
        var form = row && row.querySelector('.team-edit-form');
        var toggle = row && row.querySelector('.team-edit-toggle');
        if (form) form.hidden = true;
        if (row) row.classList.remove('is-editing');
        if (toggle) toggle.setAttribute('aria-expanded', 'false');
    });
});
</script>

<script nonce="<?= e(csp_nonce()) ?>">
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var form = $('avatar-form'), input = $('avatar-input'), errBox = $('avatar-error');
    var modal = $('crop-modal'), stage = $('crop-stage'), cimg = $('crop-img'), zoomEl = $('crop-zoom');
    var confirmModal = $('confirm-modal'), cfImg = $('cf-img'), cfSave = $('cf-save');
    if (!form || !input || !modal || !confirmModal) return;

    var maxBytes    = <?= (int) $maxBytes ?>;
    var maxOriginal = 10 * 1024 * 1024;
    var allowed     = ['image/jpeg', 'image/png', 'image/webp'];
    var OUT         = 512;
    var st          = { w: 0, h: 0, S: 300, zoom: 1, cx: 0, cy: 0 };
    var sourceUrl = null, previewUrl = null, croppedFile = null;

    function showError(m) { errBox.textContent = m; errBox.hidden = false; }
    function hideError() { errBox.hidden = true; }
    function revoke(u) { if (u) URL.revokeObjectURL(u); }

    function openModal(m)  { m.hidden = false; document.body.style.overflow = 'hidden'; }
    function closeModal(m) { m.hidden = true; if (modal.hidden && confirmModal.hidden) document.body.style.overflow = ''; }

    function syncInput(file) {
        try { var dt = new DataTransfer(); if (file) dt.items.add(file); input.files = dt.files; }
        catch (e) { if (!file) input.value = ''; }
    }
    function resetAll() {
        syncInput(null); input.value = '';
        croppedFile = null;
        revoke(sourceUrl); sourceUrl = null;
        revoke(previewUrl); previewUrl = null;
        hideError();
    }

    function base() { return st.S / Math.min(st.w, st.h); }
    function clamp() {
        var sc = base() * st.zoom, dw = st.w * sc, dh = st.h * sc;
        st.cx = Math.min(dw / 2, Math.max(st.S - dw / 2, st.cx));
        st.cy = Math.min(dh / 2, Math.max(st.S - dh / 2, st.cy));
    }
    function render() {
        var sc = base() * st.zoom, dw = st.w * sc, dh = st.h * sc;
        cimg.style.width = dw + 'px';  cimg.style.height = dh + 'px';
        cimg.style.left = (st.cx - dw / 2) + 'px';  cimg.style.top = (st.cy - dh / 2) + 'px';
        zoomEl.value = st.zoom;
    }
    function setZoom(z) {
        z = Math.min(4, Math.max(1, z));
        var r = (base() * z) / (base() * st.zoom), h = st.S / 2;
        st.zoom = z;
        st.cx = h + (st.cx - h) * r;  st.cy = h + (st.cy - h) * r;
        clamp(); render();
    }
    function fit() {
        st.S = stage.clientWidth;
        st.zoom = 1; st.cx = st.S / 2; st.cy = st.S / 2;
        clamp(); render();
    }
    function openCropper() {
        openModal(modal);
        cimg.onload = function () { st.w = cimg.naturalWidth; st.h = cimg.naturalHeight; fit(); };
        cimg.src = sourceUrl;
        if (cimg.complete && cimg.naturalWidth) { st.w = cimg.naturalWidth; st.h = cimg.naturalHeight; fit(); }
    }
    function cancelAll() {
        closeModal(modal); closeModal(confirmModal);
        resetAll();
    }

    var drag = null;
    stage.addEventListener('pointerdown', function (e) {
        drag = { x: e.clientX, y: e.clientY, cx: st.cx, cy: st.cy };
        stage.setPointerCapture(e.pointerId);
        stage.classList.add('is-drag');
    });
    stage.addEventListener('pointermove', function (e) {
        if (!drag) return;
        st.cx = drag.cx + (e.clientX - drag.x);
        st.cy = drag.cy + (e.clientY - drag.y);
        clamp(); render();
    });
    function endDrag() { drag = null; stage.classList.remove('is-drag'); }
    stage.addEventListener('pointerup', endDrag);
    stage.addEventListener('pointercancel', endDrag);
    stage.addEventListener('wheel', function (e) {
        e.preventDefault();
        setZoom(st.zoom + (e.deltaY < 0 ? 0.1 : -0.1));
    }, { passive: false });
    zoomEl.addEventListener('input', function () { setZoom(parseFloat(zoomEl.value)); });
    $('crop-zin').addEventListener('click', function () { setZoom(st.zoom + 0.2); });
    $('crop-zout').addEventListener('click', function () { setZoom(st.zoom - 0.2); });
    $('crop-reset').addEventListener('click', fit);
    $('crop-cancel').addEventListener('click', cancelAll);
    window.addEventListener('resize', function () { if (!modal.hidden && st.w) { fit(); } });

    function toBlob(canvas, q) {
        return new Promise(function (res) { canvas.toBlob(res, 'image/jpeg', q); });
    }
    $('crop-apply').addEventListener('click', async function () {
        var canvas = document.createElement('canvas');
        canvas.width = OUT; canvas.height = OUT;
        var ctx = canvas.getContext('2d');
        ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, OUT, OUT);
        ctx.imageSmoothingQuality = 'high';
        var k = OUT / st.S, sc = base() * st.zoom, dw = st.w * sc, dh = st.h * sc;
        ctx.drawImage(cimg, (st.cx - dw / 2) * k, (st.cy - dh / 2) * k, dw * k, dh * k);

        var blob = null, q = 0.9;
        while (q >= 0.5) {
            blob = await toBlob(canvas, q);
            if (blob && blob.size <= maxBytes) break;
            q -= 0.1;
        }
        if (!blob || blob.size > maxBytes) { cancelAll(); showError('Foto gagal diproses. Coba foto lain.'); return; }

        croppedFile = new File([blob], 'avatar.jpg', { type: 'image/jpeg' });
        syncInput(croppedFile);
        revoke(previewUrl);
        previewUrl = URL.createObjectURL(blob);
        cfImg.src = previewUrl;

        closeModal(modal);
        openModal(confirmModal);
    });

    cfSave.addEventListener('click', function () {
        cfSave.disabled = true;
        cfSave.textContent = 'Menyimpan…';
        form.submit();
    });
    $('cf-again').addEventListener('click', function () {
        closeModal(confirmModal);
        if (sourceUrl) openCropper();
    });
    $('cf-cancel').addEventListener('click', cancelAll);

    input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        if (!file) return;
        hideError();
        if (allowed.indexOf(file.type) === -1) { resetAll(); showError('Format foto harus JPG, PNG, atau WEBP.'); return; }
        if (file.size > maxOriginal) { resetAll(); showError('Foto asli terlalu besar (maksimal 10 MB).'); return; }
        revoke(sourceUrl);
        sourceUrl = URL.createObjectURL(file);
        openCropper();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (!confirmModal.hidden) cancelAll();
        else if (!modal.hidden) cancelAll();
    });
    [modal, confirmModal].forEach(function (m) {
        if (!m) return;
        m.addEventListener('mousedown', function (e) {
            if (e.target === m) cancelAll();
        });
    });

    var cam = document.querySelector('.pf-cam');
    if (cam) {
        cam.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); }
        });
    }
})();
</script>
