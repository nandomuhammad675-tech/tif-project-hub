<?php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$is = fn(string $p, bool $exact = false) => $exact ? $path === $p : str_starts_with($path, $p);
use App\Helpers\ImageUploader;
$adminAvatar = !empty($user['avatar']) ? ImageUploader::avatarUrl($user['avatar']) : null;

$sectionTitle = 'Dashboard';
if ($is('/admin/projects')) $sectionTitle = 'Kelola Proyek';
elseif ($is('/admin/students')) $sectionTitle = 'Mahasiswa';
elseif ($is('/admin/academic-settings')) $sectionTitle = 'Pengaturan Akademik';
elseif ($is('/admin/war')) $sectionTitle = 'Project War';
elseif ($is('/admin/claims')) $sectionTitle = 'Tiket Klaim';
elseif ($is('/admin/violations')) $sectionTitle = 'Pelanggaran';
elseif ($is('/admin/profile')) $sectionTitle = 'Profil Admin';

$ico = [
    'dash'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/></svg>',
    'users'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
    'projects' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M3.3 7 12 12l8.7-5M12 22V12"/></svg>',
    'ticket'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2z"/><path d="M13 5v2M13 17v2M13 11v2"/></svg>',
    'logout'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>',
    'war'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 3 14h9l-1 8 10-12h-9z"/></svg>',
    'alert'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4M12 17h.01"/></svg>',
    'menu'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M3 12h18M3 18h18"/></svg>',
];
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= e($title ?? 'Admin - TIF Hub') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/animations.css') ?>">
    <script>(function(){var r=window.matchMedia&&matchMedia('(prefers-reduced-motion:reduce)').matches;if(!r&&'IntersectionObserver'in window){var d=document.documentElement;d.classList.add('anim');window.addEventListener('pagereveal',function(e){if(e&&e.viewTransition){d.classList.add('vt-active');e.viewTransition.finished.finally(function(){d.classList.remove('vt-active');});}});setTimeout(function(){if(!window.__tifAnimBooted)d.classList.remove('anim');},3000);try{if(sessionStorage.getItem('tif_adm_chrome'))d.classList.add('chrome-ready');else sessionStorage.setItem('tif_adm_chrome','1');if(sessionStorage.getItem('tif_pt')){d.classList.add('pt-in');sessionStorage.removeItem('tif_pt');}}catch(e){}}})();</script>
    <style>
        /* ===== Shared Admin Visual & Animation System ===== */
        .sidebar {
            background:
                radial-gradient(240px circle at 20% 0%, rgba(44, 181, 208, .22), transparent 65%),
                radial-gradient(220px circle at 95% 95%, rgba(1, 94, 122, .35), transparent 65%),
                linear-gradient(180deg, #021a26 0%, #032231 55%, #021823 100%);
            border-right: 1px solid rgba(127, 214, 232, .12);
        }
        .sidebar .brand {
            transition: transform .25s ease;
        }
        .sidebar .brand:hover { transform: translateY(-1px); }
        .side-nav a {
            overflow: hidden;
            transition: transform .25s cubic-bezier(.22, 1, .36, 1), background .25s ease, color .25s ease, box-shadow .25s ease;
        }
        .side-nav a::before {
            content: '';
            position: absolute;
            left: 0;
            top: 22%;
            bottom: 22%;
            width: 3px;
            border-radius: 999px;
            background: #7fd6e8;
            transform: scaleY(0);
            opacity: 0;
            transition: transform .25s cubic-bezier(.22, 1, .36, 1), opacity .25s ease;
        }
        .side-nav a:hover::before { transform: scaleY(.75); opacity: .75; }
        .side-nav a.active::before { transform: scaleY(1); opacity: 1; background: #fff; }
        .side-nav a svg {
            transition: transform .3s cubic-bezier(.22, 1, .36, 1);
        }
        .side-nav a:hover svg { transform: scale(1.12) rotate(-4deg); }
        .side-nav a.active svg { transform: scale(1.06); }
        .side-nav a.active {
            background: linear-gradient(135deg, #037992 0%, #2cb5d0 100%);
            box-shadow: 0 10px 26px rgba(3, 121, 146, .42), inset 0 1px 0 rgba(255, 255, 255, .22);
        }
        .side-user {
            transition: background .25s ease, border-color .25s ease, transform .25s ease;
        }
        .side-user:hover {
            background: rgba(255, 255, 255, .09);
            border-color: rgba(127, 214, 232, .22);
            transform: translateY(-1px);
        }
        .side-user .avatar {
            box-shadow: 0 0 0 2px rgba(127, 214, 232, .28);
            transition: transform .25s ease, box-shadow .25s ease;
        }
        .side-user .side-profile:hover .avatar {
            transform: scale(1.05);
            box-shadow: 0 0 0 3px rgba(127, 214, 232, .52);
        }
        .side-user a[title="Logout"]:hover {
            background: rgba(239, 68, 68, .18);
            color: #fca5a5;
        }

        .admin-main {
            position: relative;
            background:
                radial-gradient(640px circle at 92% -4%, rgba(44, 181, 208, .09), transparent 60%),
                radial-gradient(520px circle at 4% 96%, rgba(1, 94, 122, .06), transparent 62%),
                var(--bg);
        }
        .admin-content { position: relative; z-index: 1; }
        /* Sticky desktop topbar: breadcrumb + prominent language dropdown + quick profile */
        .adm-desk-bar {
            position: sticky;
            top: 0;
            z-index: 140;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: .72rem 2rem;
            background: rgba(255, 255, 255, .82);
            backdrop-filter: saturate(180%) blur(14px);
            -webkit-backdrop-filter: saturate(180%) blur(14px);
            border-bottom: 1px solid rgba(215, 231, 238, .85);
            box-shadow: 0 4px 18px rgba(2, 37, 51, .04);
        }
        .adm-desk-crumb {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            min-width: 0;
            font-size: .86rem;
            color: var(--muted);
            font-weight: 700;
        }
        .adm-desk-crumb .sep { color: #b6cbd6; font-weight: 600; }
        .adm-desk-crumb strong {
            color: var(--ink);
            font-weight: 800;
            letter-spacing: -.01em;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .adm-desk-right {
            display: inline-flex;
            align-items: center;
            gap: .6rem;
            flex-shrink: 0;
        }
        .adm-lang-dd { position: relative; }
        .adm-lang-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .36rem;
            height: 36px;
            width: 82px;
            padding: 0 .6rem;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: #fff;
            color: var(--ink);
            font: inherit;
            font-size: .78rem;
            font-weight: 800;
            cursor: pointer;
            transition: border-color .2s ease, background .2s ease, color .2s ease, box-shadow .2s ease;
        }
        .adm-lang-btn:hover,
        .adm-lang-dd.open .adm-lang-btn {
            border-color: var(--primary);
            background: var(--primary-light);
            color: var(--primary-dark);
            box-shadow: 0 4px 12px rgba(3, 121, 146, .12);
        }
        .adm-lang-btn svg { width: 15px; height: 15px; flex: none; color: var(--primary); }
        .adm-lang-btn .lang-code { display: inline-block; width: 1.4rem; text-align: center; letter-spacing: .03em; }
        .adm-lang-btn .chev { width: 14px; height: 14px; color: var(--muted); transition: transform .2s ease; }
        .adm-lang-dd.open .adm-lang-btn .chev { transform: rotate(180deg); color: var(--primary); }
        .adm-lang-pop {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            width: 238px;
            max-width: calc(100vw - 1.5rem);
            padding: .45rem;
            border-radius: 16px;
            background: #fff;
            color: var(--ink);
            border: 1px solid var(--border);
            box-shadow: 0 22px 48px rgba(2, 26, 38, .22);
            z-index: 420;
            display: grid;
            gap: .25rem;
        }
        .adm-lang-pop[hidden] { display: none; }
        .adm-lang-opt {
            width: 100%;
            display: flex;
            align-items: center;
            gap: .6rem;
            padding: .52rem .58rem;
            border-radius: 11px;
            border: 1px solid transparent;
            background: transparent;
            color: var(--ink);
            font: inherit;
            text-align: left;
            cursor: pointer;
            transition: background .15s ease, border-color .15s ease;
        }
        .adm-lang-opt:hover { background: #f4fafc; }
        .adm-lang-opt.is-active { background: var(--primary-light); border-color: rgba(3, 121, 146, .26); }
        .adm-lang-opt svg.adm-lang-ck { width: 15px; height: 15px; flex: none; color: var(--primary); opacity: 0; }
        .adm-lang-opt.is-active svg.adm-lang-ck { opacity: 1; }
        .adm-desk-user {
            display: inline-flex;
            align-items: center;
            gap: .55rem;
            padding: .24rem .7rem .24rem .3rem;
            border-radius: 999px;
            background: #f4fafc;
            border: 1px solid var(--border);
            color: var(--ink);
            font-size: .8rem;
            font-weight: 700;
            transition: border-color .2s ease, background .2s ease, transform .2s ease;
        }
        .adm-desk-user:hover {
            border-color: var(--primary);
            background: var(--primary-light);
            color: var(--primary-dark);
            transform: translateY(-1px);
        }
        .adm-desk-user .avatar { width: 28px; height: 28px; font-size: .7rem; }
        .adm-desk-user .adm-uname {
            max-width: 150px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .adm-desk-logout {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: #fff;
            color: var(--muted);
            transition: background .2s ease, color .2s ease, border-color .2s ease;
        }
        .adm-desk-logout svg { width: 16px; height: 16px; }
        .adm-desk-logout:hover { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
        @media (min-width: 901px) {
            .admin-content { padding-top: 1.5rem; }
        }
        @media (max-width: 900px) {
            .adm-desk-bar { display: none; }
        }
        .topbar {
            background: rgba(2, 26, 38, .92);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(127, 214, 232, .14);
            gap: .65rem;
        }
        .topbar-title {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            font-size: .92rem;
            font-weight: 800;
            letter-spacing: -.01em;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .topbar-dot {
            flex-shrink: 0;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #2cb5d0;
            box-shadow: 0 0 0 0 rgba(44, 181, 208, .55);
            animation: admPulse 2.2s ease-out infinite;
        }
        .sidebar-top-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: .5rem;
        }
        .sidebar-close {
            display: none;
            width: 34px;
            height: 34px;
            flex-shrink: 0;
            border-radius: 10px;
            border: 1px solid rgba(127, 214, 232, .24);
            background: rgba(255, 255, 255, .08);
            color: #e2e8f0;
            font-size: 1.25rem;
            line-height: 1;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            margin-top: .25rem;
        }
        .sidebar-close:hover { background: rgba(255, 255, 255, .16); color: #fff; }
        .topbar-right {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            flex-shrink: 0;
        }
        .topbar-lang-dd { position: relative; }
        .topbar .topbar-lang {
            width: auto;
            min-width: 66px;
            height: 36px;
            padding: 0 .55rem;
            gap: .28rem;
            border-radius: 10px;
            border: 1px solid rgba(127, 214, 232, .25);
            background: rgba(255, 255, 255, .1);
            color: #e2e8f0;
            font: inherit;
            font-size: .75rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .topbar .topbar-lang svg { width: 14px; height: 14px; color: #7fd6e8; flex: none; }
        .topbar .topbar-lang:hover,
        .topbar-lang-dd.open .topbar-lang { background: rgba(44, 181, 208, .28); color: #fff; border-color: rgba(127, 214, 232, .5); }
        .topbar-lang-pop {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            width: 230px;
            max-width: calc(100vw - 1.5rem);
            padding: .45rem;
            border-radius: 15px;
            background: #fff;
            color: var(--ink);
            border: 1px solid var(--border);
            box-shadow: 0 20px 44px rgba(2, 26, 38, .32);
            z-index: 400;
            display: grid;
            gap: .25rem;
        }
        .topbar-lang-pop[hidden] { display: none; }
        .topbar-lang-head {
            padding: .3rem .55rem .4rem;
            font-size: .67rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: var(--muted);
            border-bottom: 1px solid #eef4f7;
            margin-bottom: .1rem;
        }
        .topbar .topbar-lang-opt {
            width: 100%;
            height: auto;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: .6rem;
            padding: .52rem .58rem;
            border-radius: 11px;
            border: 1px solid transparent;
            background: transparent;
            color: var(--ink);
            font: inherit;
            text-align: left;
            cursor: pointer;
        }
        .topbar .topbar-lang-opt:hover { background: #f4fafc; }
        .topbar .topbar-lang-opt.is-active { background: var(--primary-light); border-color: rgba(3, 121, 146, .25); }
        .topbar-lang-tag {
            width: 28px;
            height: 28px;
            flex: none;
            border-radius: 8px;
            display: grid;
            place-items: center;
            font-size: .7rem;
            font-weight: 800;
            background: #eef4f7;
            color: var(--primary-dark);
        }
        .topbar-lang-opt.is-active .topbar-lang-tag { background: var(--grad); color: #fff; }
        .topbar-lang-txt { flex: 1; min-width: 0; display: flex; flex-direction: column; line-height: 1.2; }
        .topbar-lang-txt strong { font-size: .83rem; font-weight: 800; color: var(--ink); }
        .topbar-lang-txt small { font-size: .7rem; font-weight: 600; color: var(--muted); margin-top: .1rem; }
        .topbar .topbar-lang-opt svg.topbar-lang-ck { width: 15px; height: 15px; flex: none; color: var(--primary); opacity: 0; }
        .topbar .topbar-lang-opt.is-active svg.topbar-lang-ck { opacity: 1; }
        .admin-footer {
            background: rgba(255, 255, 255, .45);
            backdrop-filter: blur(8px);
            margin-top: auto;
        }
        /* Card fallback dipakai halaman import mahasiswa */
        .ed-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 20px;
            box-shadow: var(--shadow-sm);
            padding: 1.35rem;
        }
        .adm-foot-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: .36rem .95rem;
            border-radius: 999px;
            background: linear-gradient(135deg, #f4fbfd 0%, #ffffff 100%);
            border: 1px solid var(--border);
            font-size: .75rem;
            font-weight: 600;
            letter-spacing: .25px;
            color: var(--muted);
            box-shadow: var(--shadow-sm);
        }

        /* Back link pill inside admin pages */
        .admin-content .back-link {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            padding: .42rem .9rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, .92);
            border: 1px solid var(--border);
            color: var(--ink);
            font-size: .82rem;
            font-weight: 700;
            box-shadow: var(--shadow-sm);
            transition: transform .25s cubic-bezier(.22, 1, .36, 1), border-color .2s, box-shadow .2s, color .2s;
        }
        .admin-content .back-link:hover {
            transform: translateX(-3px);
            border-color: var(--primary-300);
            color: var(--primary);
            box-shadow: var(--shadow-md);
        }

        /* Shared Admin Hero / Page Header */
        .adm-head {
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.15rem;
            flex-wrap: wrap;
            padding: 1.35rem 1.55rem;
            margin-bottom: 1.35rem;
            border-radius: 22px;
            background:
                radial-gradient(360px circle at 100% 0%, rgba(44, 181, 208, .16), transparent 65%),
                linear-gradient(135deg, #ffffff 0%, #f4fbfd 100%);
            border: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
        }
        .adm-head::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--grad);
        }
        .adm-head-main {
            display: flex;
            align-items: center;
            gap: 1rem;
            min-width: 0;
            flex: 1 1 340px;
        }
        .adm-head-main > div:not(.adm-head-ico) { min-width: 0; flex: 1; }
        .adm-head-ico {
            width: 50px;
            height: 50px;
            border-radius: 15px;
            flex: 0 0 50px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, #015e7a 0%, #2cb5d0 100%);
            color: #fff;
            box-shadow: 0 10px 24px rgba(1, 94, 122, .22);
            transition: transform .35s cubic-bezier(.22, 1, .36, 1);
        }
        .adm-head:hover .adm-head-ico { transform: rotate(-4deg) scale(1.05); }
        .adm-head-ico svg { width: 23px; height: 23px; }
        .adm-head h1 {
            margin: 0;
            font-size: clamp(1.3rem, 2.3vw, 1.65rem);
            font-weight: 800;
            letter-spacing: -.025em;
            color: var(--ink);
            line-height: 1.18;
            overflow-wrap: break-word;
        }
        .adm-head p {
            margin: .3rem 0 0;
            font-size: .86rem;
            color: var(--muted);
            line-height: 1.45;
            overflow-wrap: break-word;
        }
        .adm-head-actions {
            display: flex;
            align-items: center;
            gap: .6rem;
            flex-wrap: wrap;
            max-width: 100%;
        }

        /* Animated KPI Metric Strip */
        .adm-kpis {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: .95rem;
            margin-bottom: 1.3rem;
        }
        .adm-kpi {
            position: relative;
            overflow: hidden;
            min-width: 0;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 1.05rem 1.15rem;
            box-shadow: var(--shadow-sm);
            transition: transform .3s cubic-bezier(.22, 1, .36, 1), box-shadow .3s ease, border-color .3s ease;
        }
        .adm-kpi::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--c1, #015e7a), var(--c2, #2cb5d0));
        }
        .adm-kpi::after {
            content: '';
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: radial-gradient(240px circle at var(--mx, 50%) var(--my, 50%), rgba(44, 181, 208, .12), transparent 60%);
            opacity: 0;
            transition: opacity .3s ease;
        }
        .adm-kpi:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
            border-color: var(--primary-300);
        }
        .adm-kpi:hover::after { opacity: 1; }
        .adm-kpi-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .5rem;
            margin-bottom: .45rem;
        }
        .adm-kpi-lbl {
            min-width: 0;
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .06em;
            line-height: 1.25;
            text-transform: uppercase;
            color: var(--muted);
        }
        .adm-kpi-ico {
            width: 34px;
            height: 34px;
            flex-shrink: 0;
            border-radius: 10px;
            display: grid;
            place-items: center;
            background: color-mix(in srgb, var(--c1, #015e7a) 11%, transparent);
            color: var(--c1, #015e7a);
            transition: transform .35s cubic-bezier(.22, 1, .36, 1);
        }
        .adm-kpi:hover .adm-kpi-ico { transform: scale(1.12) rotate(6deg); }
        .adm-kpi-ico svg { width: 17px; height: 17px; }
        .adm-kpi-val {
            font-size: clamp(1.45rem, 2.2vw, 1.85rem);
            font-weight: 800;
            letter-spacing: -.03em;
            color: var(--ink);
            line-height: 1.1;
            font-variant-numeric: tabular-nums;
        }
        .adm-kpi-sub {
            margin-top: .25rem;
            font-size: .75rem;
            color: var(--muted);
        }

        /* Cursor Spotlight Utility on Cards */
        .adm-spot {
            position: relative;
            overflow: hidden;
        }
        .adm-spot::after {
            content: '';
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: radial-gradient(300px circle at var(--mx, 50%) var(--my, 50%), rgba(44, 181, 208, .09), transparent 62%);
            opacity: 0;
            transition: opacity .35s ease;
        }
        .adm-spot:hover::after { opacity: 1; }

        /* Search & Filter Toolbar */
        .adm-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .85rem;
            flex-wrap: wrap;
            padding: .85rem 1.05rem;
            margin-bottom: 1.1rem;
            border-radius: 16px;
            background: rgba(255, 255, 255, .92);
            border: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
        }
        .adm-search-wrap {
            position: relative;
            flex: 1 1 250px;
            max-width: 380px;
        }
        .adm-search-ico {
            position: absolute;
            left: .85rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--muted);
            display: flex;
            pointer-events: none;
            transition: color .2s ease;
        }
        .adm-search-ico svg { width: 16px; height: 16px; }
        .adm-search-input {
            width: 100%;
            padding: .56rem 2.2rem .56rem 2.4rem;
            border-radius: 999px;
            border: 1.5px solid var(--border);
            background: #f8fafc;
            font: inherit;
            font-size: .85rem;
            font-weight: 500;
            color: var(--ink);
            outline: none;
            transition: border-color .2s, background .2s, box-shadow .2s;
        }
        .adm-search-input:focus {
            background: #fff;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(3, 121, 146, .13);
        }
        .adm-search-wrap:focus-within .adm-search-ico { color: var(--primary); }
        .adm-search-clear {
            position: absolute;
            right: .55rem;
            top: 50%;
            transform: translateY(-50%);
            width: 24px;
            height: 24px;
            border-radius: 50%;
            border: none;
            background: rgba(100, 116, 139, .14);
            color: var(--muted);
            font-size: .9rem;
            line-height: 1;
            cursor: pointer;
            display: none;
            align-items: center;
            justify-content: center;
            transition: background .18s, color .18s;
        }
        .adm-search-clear.show { display: flex; }
        .adm-search-clear:hover { background: rgba(239, 68, 68, .16); color: #dc2626; }

        .adm-pills {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            flex-wrap: wrap;
            padding: .25rem;
            border-radius: 999px;
            background: #f1f5f9;
            border: 1px solid var(--border);
        }
        .adm-pill {
            display: inline-flex;
            align-items: center;
            gap: .38rem;
            padding: .4rem .82rem;
            border-radius: 999px;
            border: none;
            background: transparent;
            color: var(--muted);
            font: inherit;
            font-size: .79rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: background .2s ease, color .2s ease, transform .2s ease, box-shadow .2s ease;
        }
        .adm-pill:hover { color: var(--ink); background: rgba(255, 255, 255, .65); }
        .adm-pill.active {
            background: var(--grad);
            color: #fff;
            box-shadow: 0 4px 12px rgba(1, 94, 122, .24);
        }
        .adm-pill-cnt {
            padding: .08rem .42rem;
            border-radius: 999px;
            font-size: .7rem;
            background: rgba(15, 23, 42, .08);
            color: inherit;
            font-variant-numeric: tabular-nums;
        }
        .adm-pill.active .adm-pill-cnt { background: rgba(255, 255, 255, .24); }

        /* Animated Status Pill with Pulse */
        .adm-badge {
            display: inline-flex;
            align-items: center;
            gap: .38rem;
            padding: .24rem .68rem;
            border-radius: 999px;
            font-size: .75rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .adm-badge-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            flex-shrink: 0;
        }
        .adm-badge-success { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .adm-badge-success .adm-badge-dot { background: #10b981; animation: admPulseGreen 2.1s infinite; }
        .adm-badge-warning { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
        .adm-badge-warning .adm-badge-dot { background: #f59e0b; animation: admPulseAmber 2.1s infinite; }
        .adm-badge-danger { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        .adm-badge-danger .adm-badge-dot { background: #ef4444; }
        .adm-badge-info { background: #ecfeff; color: #0e7490; border: 1px solid #a5f3fc; }
        .adm-badge-info .adm-badge-dot { background: #06b6d4; }
        .adm-badge-muted { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
        .adm-badge-muted .adm-badge-dot { background: #94a3b8; }

        /* Crisp Animated Table Enhancement */
        .adm-table-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }
        .adm-table-card .table-wrap {
            border: none;
            border-radius: 0;
            box-shadow: none;
            background: transparent;
        }
        .adm-table-card table thead th {
            background: #f8fbfd;
            font-size: .74rem;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: var(--muted);
            font-weight: 800;
            border-bottom: 1.5px solid var(--border);
        }
        .adm-table-card tbody tr {
            transition: background .2s ease, transform .2s ease;
        }
        .adm-table-card tbody tr:hover {
            background: rgba(44, 181, 208, .055);
        }

        /* Animated Empty State */
        .adm-empty {
            text-align: center;
            padding: 3rem 1.5rem;
            background: var(--surface);
            border: 1.5px dashed rgba(3, 121, 146, .24);
            border-radius: 20px;
        }
        .adm-empty-ico {
            width: 64px;
            height: 64px;
            margin: 0 auto 1rem;
            border-radius: 20px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, rgba(1, 94, 122, .12), rgba(44, 181, 208, .18));
            color: var(--primary);
            animation: admFloat 3.6s ease-in-out infinite;
        }
        .adm-empty-ico svg { width: 28px; height: 28px; }
        .adm-empty h3 { margin: 0 0 .35rem; font-size: 1.05rem; font-weight: 800; color: var(--ink); }
        .adm-empty p { margin: 0 auto; max-width: 420px; font-size: .86rem; color: var(--muted); }

        /* Copyable Pill */
        .adm-copy {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .24rem .62rem;
            border-radius: 8px;
            border: 1px dashed rgba(3, 121, 146, .35);
            background: #f0f9fc;
            color: #015e7a;
            font-family: var(--font);
            font-variant-numeric: tabular-nums;
            font-size: .8rem;
            font-weight: 700;
            cursor: pointer;
            transition: background .2s, border-color .2s, transform .2s, color .2s;
        }
        .adm-copy:hover {
            background: #dff3f8;
            border-color: var(--primary);
            transform: translateY(-1px);
        }
        .adm-copy.copied {
            background: #ecfdf5;
            border-color: #10b981;
            border-style: solid;
            color: #047857;
        }
        .adm-copy svg { width: 13px; height: 13px; flex-shrink: 0; }

        /* Form section elevation inside Admin */
        .admin-content .form-section {
            position: relative;
            transition: border-color .25s ease, box-shadow .25s ease, transform .25s ease;
        }
        .admin-content .form-section:focus-within {
            border-color: var(--primary-300);
            box-shadow: 0 12px 28px rgba(1, 94, 122, .08);
        }

        @keyframes admPulse {
            0% { box-shadow: 0 0 0 0 rgba(44, 181, 208, .55); }
            70% { box-shadow: 0 0 0 7px rgba(44, 181, 208, 0); }
            100% { box-shadow: 0 0 0 0 rgba(44, 181, 208, 0); }
        }
        @keyframes admPulseGreen {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, .5); }
            70% { box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }
        @keyframes admPulseAmber {
            0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, .5); }
            70% { box-shadow: 0 0 0 6px rgba(245, 158, 11, 0); }
            100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
        }
        @keyframes admFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-6px); }
        }

        .admin-shell { min-height: 100vh; min-height: 100dvh; }
        .cf-dialog, .lo-dialog {
            max-height: calc(100vh - 2rem);
            max-height: calc(100dvh - 2rem);
            overflow-y: auto;
            overscroll-behavior: contain;
        }

        @media (max-width: 980px) {
            .adm-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 900px) {
            .sidebar-close { display: inline-flex; }
            .admin-content input:not([type="checkbox"]):not([type="radio"]):not([type="range"]),
            .admin-content select,
            .admin-content textarea {
                font-size: 16px;
            }
        }
        @media (max-width: 600px) {
            .adm-head { padding: 1.05rem 1.05rem; border-radius: 18px; gap: .9rem; }
            .adm-head-main { flex-basis: 100%; align-items: flex-start; gap: .78rem; }
            .adm-head-ico { flex: 0 0 42px; width: 42px; height: 42px; border-radius: 12px; }
            .adm-head h1 { font-size: 1.24rem; }
            .adm-head p { font-size: .82rem; }
            .adm-head-actions { width: 100%; gap: .5rem; }
            .adm-head-actions .btn { flex: 1 1 auto; justify-content: center; }
            .adm-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .65rem; }
            .adm-kpi { padding: .82rem .88rem; border-radius: 16px; }
            .adm-kpi-lbl { font-size: .65rem; letter-spacing: .04em; }
            .adm-kpi-ico { width: 30px; height: 30px; border-radius: 9px; }
            .adm-kpi-ico svg { width: 15px; height: 15px; }
            .adm-kpi-val { font-size: 1.48rem; }
            .adm-kpi-sub { font-size: .72rem; line-height: 1.3; }
            .adm-toolbar { padding: .75rem .85rem; gap: .65rem; }
            .adm-search-wrap { flex: 1 1 100%; max-width: none; }
            .adm-pills {
                width: 100%; border-radius: 14px; overflow-x: auto; flex-wrap: nowrap;
                scrollbar-width: none;
            }
            .adm-pills::-webkit-scrollbar { display: none; }
            .adm-pill { flex-shrink: 0; }
            .adm-empty { padding: 2rem 1rem; border-radius: 16px; }
            .adm-foot-pill { font-size: .7rem; padding: .34rem .72rem; line-height: 1.35; }
            .ed-card { padding: 1rem; border-radius: 16px; }
        }
        @media (max-width: 340px) {
            .adm-kpis { grid-template-columns: minmax(0, 1fr); }
        }
        @supports (padding: max(0px)) {
            .topbar {
                padding-left: max(.9rem, env(safe-area-inset-left));
                padding-right: max(.9rem, env(safe-area-inset-right));
            }
            .admin-footer {
                padding-bottom: max(1rem, env(safe-area-inset-bottom));
            }
        }
        @media (max-width: 600px) {
            .admin-footer {
                padding-bottom: calc(4.25rem + env(safe-area-inset-bottom, 0px));
            }
        }
        @media (hover: none) and (pointer: coarse) {
            .adm-kpi:hover, .adm-head:hover .adm-head-ico, .side-nav a:hover { transform: none; }
            .admin-content .btn, .adm-pill { min-height: 40px; }
        }
        @media (prefers-reduced-motion: reduce) {
            .topbar-dot, .adm-badge-dot, .adm-empty-ico { animation: none !important; }
            .adm-kpi, .adm-head-ico, .side-nav a, .side-nav a svg, .side-user, .adm-copy, .admin-content .back-link { transition: none !important; }
        }
    </style>
</head>
<body>
<div class="admin-shell">
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-top-row">
            <a href="/admin" class="brand">
                <div class="logo-pill" role="img" aria-label="Logo Jurusan Teknologi Informasi" data-no-translate>
                    <span class="logo-emblems" aria-hidden="true"></span>
                    <span class="logo-text" aria-hidden="true"><b>JTI</b>Jurusan<br>Teknologi<br>Informasi</span>
                </div>
                <div class="brand-text">TIF Hub <span>Admin</span></div>
            </a>
            <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Tutup menu">&times;</button>
        </div>

        <div class="side-label">Menu Utama</div>
        <nav class="side-nav">
            <a href="/admin" class="<?= $is('/admin', true) ? 'active' : '' ?>"><?= $ico['dash'] ?> Dashboard</a>
            <a href="/admin/projects" class="<?= $is('/admin/projects') ? 'active' : '' ?>"><?= $ico['projects'] ?> Proyek</a>
            <a href="/admin/students" class="<?= $is('/admin/students') ? 'active' : '' ?>"><?= $ico['users'] ?> Mahasiswa</a>
            <a href="/admin/academic-settings" class="<?= $is('/admin/academic-settings') ? 'active' : '' ?>"><?= icon('calendar') ?> Pengaturan Akademik</a>
            <a href="/admin/war" class="<?= $is('/admin/war') ? 'active' : '' ?>"><?= $ico['war'] ?> Project War</a>
            <a href="/admin/claims" class="<?= $is('/admin/claims') ? 'active' : '' ?>"><?= $ico['ticket'] ?> Tiket Klaim</a>
            <a href="/admin/violations" class="<?= $is('/admin/violations') ? 'active' : '' ?>"><?= $ico['alert'] ?> Pelanggaran</a>
        </nav>

        <div class="side-user">
            <a href="/admin/profile" class="side-profile" title="Profil Administrator">
                <span class="avatar"><?php if ($adminAvatar): ?><img src="<?= e($adminAvatar) ?>" alt="Foto <?= e($user['name'] ?? 'Admin') ?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%"><?php else: ?><?= e(initials($user['name'] ?? 'Admin')) ?><?php endif; ?></span>
                <div class="who"><strong><?= e($user['name'] ?? 'Admin') ?></strong><span>Administrator</span></div>
            </a>
            <a href="/logout" title="Logout"><?= $ico['logout'] ?></a>
        </div>
    </aside>

    <div class="admin-main">
        <div class="topbar">
            <button type="button" id="sidebarToggle" aria-label="Buka menu" aria-expanded="false" aria-controls="sidebar"><?= $ico['menu'] ?></button>
            <strong class="topbar-title"><span class="topbar-dot" aria-hidden="true"></span> <?= e($sectionTitle) ?></strong>
            <div class="topbar-right">
                <div class="topbar-lang-dd" data-lang-dd data-no-translate>
                    <button type="button" class="topbar-lang" data-lang-dd-btn aria-haspopup="menu" aria-expanded="false" aria-label="Pilih bahasa / Choose language">
                        <?= icon('globe') ?>
                        <span data-lang-current><?= current_lang() === 'en' ? 'EN' : 'ID' ?></span>
                    </button>
                    <div class="topbar-lang-pop" data-lang-dd-pop role="menu" hidden>
                        <div class="topbar-lang-head">Pilih Bahasa / Language</div>
                        <button type="button" class="topbar-lang-opt<?= current_lang() === 'id' ? ' is-active' : '' ?>" role="menuitemradio" aria-checked="<?= current_lang() === 'id' ? 'true' : 'false' ?>" data-lang-set="id">
                            <span class="topbar-lang-tag">ID</span>
                            <span class="topbar-lang-txt"><strong>Bahasa Indonesia</strong><small>Indonesia (Default)</small></span>
                            <svg class="topbar-lang-ck" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        </button>
                        <button type="button" class="topbar-lang-opt<?= current_lang() === 'en' ? ' is-active' : '' ?>" role="menuitemradio" aria-checked="<?= current_lang() === 'en' ? 'true' : 'false' ?>" data-lang-set="en">
                            <span class="topbar-lang-tag">EN</span>
                            <span class="topbar-lang-txt"><strong>English</strong><small>Bahasa Inggris</small></span>
                            <svg class="topbar-lang-ck" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        </button>
                    </div>
                </div>
                <a href="/admin/profile" aria-label="Profil Administrator" class="topbar-profile">
                    <span class="avatar"><?php if ($adminAvatar): ?><img src="<?= e($adminAvatar) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%"><?php else: ?><?= e(initials($user['name'] ?? 'Admin')) ?><?php endif; ?></span>
                </a>
            </div>
        </div>

        <header class="adm-desk-bar" aria-label="Bilah atas admin">
            <div class="adm-desk-crumb">
                <span class="topbar-dot" aria-hidden="true"></span>
                <span>Panel Admin</span>
                <span class="sep" aria-hidden="true">/</span>
                <strong><?= e($sectionTitle) ?></strong>
            </div>
            <div class="adm-desk-right">
                <div class="adm-lang-dd" data-lang-dd data-no-translate>
                    <button type="button" class="adm-lang-btn" data-lang-dd-btn aria-haspopup="menu" aria-expanded="false" aria-label="Pilih bahasa / Choose language" title="Pilih bahasa / Choose language">
                        <?= icon('globe') ?>
                        <span class="lang-code" data-lang-current><?= current_lang() === 'en' ? 'EN' : 'ID' ?></span>
                        <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="adm-lang-pop" data-lang-dd-pop role="menu" hidden>
                        <div class="topbar-lang-head">Pilih Bahasa / Language</div>
                        <button type="button" class="adm-lang-opt<?= current_lang() === 'id' ? ' is-active' : '' ?>" role="menuitemradio" aria-checked="<?= current_lang() === 'id' ? 'true' : 'false' ?>" data-lang-set="id">
                            <span class="topbar-lang-tag">ID</span>
                            <span class="topbar-lang-txt"><strong>Bahasa Indonesia</strong><small>Indonesia (Default)</small></span>
                            <svg class="adm-lang-ck" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        </button>
                        <button type="button" class="adm-lang-opt<?= current_lang() === 'en' ? ' is-active' : '' ?>" role="menuitemradio" aria-checked="<?= current_lang() === 'en' ? 'true' : 'false' ?>" data-lang-set="en">
                            <span class="topbar-lang-tag">EN</span>
                            <span class="topbar-lang-txt"><strong>English</strong><small>Bahasa Inggris</small></span>
                            <svg class="adm-lang-ck" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        </button>
                    </div>
                </div>
                <a href="/admin/profile" class="adm-desk-user" title="Profil Administrator">
                    <span class="avatar"><?php if ($adminAvatar): ?><img src="<?= e($adminAvatar) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%"><?php else: ?><?= e(initials($user['name'] ?? 'Admin')) ?><?php endif; ?></span>
                    <span class="adm-uname" data-no-translate><?= e($user['name'] ?? 'Admin') ?></span>
                </a>
                <a href="/logout" class="adm-desk-logout" title="Keluar" aria-label="Keluar"><?= $ico['logout'] ?></a>
            </div>
        </header>

        <main class="admin-content">
            <?php include __DIR__ . '/../partials/flash_toasts.php'; ?>
            <?= $content ?? '' ?>
        </main>
        <footer class="admin-footer"><span class="adm-foot-pill">COS · Project · © 2026 · TIF Hub Jurusan Teknologi Informasi</span></footer>
    </div>
</div>
<?php include __DIR__ . '/../partials/logout_modal.php'; ?>
<?php include __DIR__ . '/../partials/confirm_modal.php'; ?>
<script>
/* Shared Admin micro-interactions: cursor spotlight & one-click copy */
(function () {
    var fine = !!(window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches);
    var reduce = !!(window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches);
    if (fine && !reduce) {
        document.addEventListener('pointermove', function (e) {
            var el = e.target.closest('.adm-kpi, .adm-spot');
            if (!el) return;
            var r = el.getBoundingClientRect();
            el.style.setProperty('--mx', (e.clientX - r.left) + 'px');
            el.style.setProperty('--my', (e.clientY - r.top) + 'px');
        }, { passive: true });
    }
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-copy]');
        if (!btn) return;
        e.preventDefault();
        var text = btn.getAttribute('data-copy') || '';
        if (!text) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).catch(function () {});
        } else {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.style.cssText = 'position:fixed;opacity:0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); } catch (err) {}
            ta.remove();
        }
        if (!btn.dataset.origHtml) btn.dataset.origHtml = btn.innerHTML;
        btn.classList.add('copied');
        var copiedLbl = (window.TifI18n && window.TifI18n.translateString) ? window.TifI18n.translateString('Tersalin') : 'Tersalin';
        btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg> ' + copiedLbl;
        clearTimeout(btn._cpTimer);
        btn._cpTimer = setTimeout(function () {
            btn.classList.remove('copied');
            if (btn.dataset.origHtml) btn.innerHTML = btn.dataset.origHtml;
        }, 1600);
    });
})();
</script>
<script src="<?= asset('js/i18n.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<script src="<?= asset('js/animations.js') ?>"></script>
</body>
</html>
