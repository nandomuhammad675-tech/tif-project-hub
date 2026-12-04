<?php
/** @var string $csrf */
$oldEmail = \App\Core\Session::flash('old_email') ?? '';
$error    = \App\Core\Session::flash('error');
$success  = \App\Core\Session::flash('success');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Login - TIF Hub') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #037992;
            --primary-dark: #024c5d;
            --primary-light: #e3f3f7;
            --accent: #2cb5d0;
            --text: #062534;
            --muted: #587486;
            --border: #dbe8ee;
            --danger: #b91c1c;
            --grad: linear-gradient(135deg, #024c5d 0%, #037992 55%, #1fa0bd 125%);
            --ease: cubic-bezier(.16, 1, .3, 1);
            --spring: cubic-bezier(.34, 1.56, .64, 1);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        body {
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif;
            background:
                radial-gradient(960px 620px at 88% 12%, rgba(44, 181, 208, .28), transparent 60%),
                radial-gradient(760px 540px at 8% 88%, rgba(2, 132, 199, .24), transparent 62%),
                linear-gradient(155deg, #01131e 0%, #022738 38%, #024c5d 72%, #0d7a95 115%);
            background-attachment: fixed;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            color: var(--text);
            position: relative;
            overflow-x: hidden;
        }

        /* ---------- Dekorasi Latar Belakang: Grid + Orb + Cahaya Kursor + Gelembung ---------- */
        .bg-grid {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            opacity: .22;
            background-image:
                linear-gradient(rgba(127, 214, 232, .12) 1px, transparent 1px),
                linear-gradient(90deg, rgba(127, 214, 232, .12) 1px, transparent 1px);
            background-size: 56px 56px;
            mask-image: radial-gradient(ellipse 75% 75% at 50% 45%, #000 35%, transparent 100%);
            -webkit-mask-image: radial-gradient(ellipse 75% 75% at 50% 45%, #000 35%, transparent 100%);
        }
        body::before, body::after {
            content: '';
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            filter: blur(8px);
        }
        body::before {
            width: 540px; height: 540px; top: -190px; right: -120px;
            background: radial-gradient(circle, rgba(127, 214, 232, .28), transparent 68%);
            animation: floaty 9s ease-in-out infinite;
        }
        body::after {
            width: 480px; height: 480px; bottom: -210px; left: -140px;
            background: radial-gradient(circle, rgba(44, 181, 208, .35), transparent 68%);
            animation: floaty 11s ease-in-out infinite reverse;
        }
        .cursor-glow {
            position: fixed;
            left: 0; top: 0;
            width: 560px; height: 560px;
            margin: -280px 0 0 -280px;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            opacity: 0;
            transition: opacity .5s ease;
            background: radial-gradient(circle, rgba(94, 200, 220, .18), transparent 65%);
        }
        .cursor-glow.on { opacity: 1; }

        .ocean-bubbles {
            position: fixed;
            inset: 0;
            overflow: hidden;
            pointer-events: none;
            z-index: 0;
        }
        .ocean-bubbles span {
            position: absolute;
            bottom: -48px;
            border-radius: 50%;
            opacity: 0;
            border: 1px solid rgba(255, 255, 255, .28);
            background: radial-gradient(circle at 30% 28%, rgba(255, 255, 255, .36), rgba(255, 255, 255, .04) 65%);
            animation: bubbleRise var(--dur, 14s) linear var(--delay, 0s) infinite;
        }
        @keyframes bubbleRise {
            0%   { opacity: 0; transform: translate(0, 0) scale(.65); }
            12%  { opacity: .55; }
            50%  { transform: translate(var(--drift, 16px), -52vh) scale(1); }
            88%  { opacity: .35; }
            100% { opacity: 0; transform: translate(calc(var(--drift, 16px) * -1), -108vh) scale(1.1); }
        }
        @keyframes floaty { 0%, 100% { transform: translateY(0) scale(1); } 50% { transform: translateY(-22px) scale(1.04); } }
        @keyframes rise { from { opacity: 0; transform: translateY(22px) scale(.98); } to { opacity: 1; transform: none; } }
        @keyframes slideLeft { from { opacity: 0; transform: translateX(-24px); } to { opacity: 1; transform: none; } }
        @keyframes spin { to { transform: rotate(360deg); } }
        @keyframes pulseDot {
            0%   { box-shadow: 0 0 0 0 rgba(94, 200, 220, .7); }
            70%  { box-shadow: 0 0 0 8px rgba(94, 200, 220, 0); }
            100% { box-shadow: 0 0 0 0 rgba(94, 200, 220, 0); }
        }

        /* ---------- Panggung Utama agar Footer Copyright Selalu di Bawah ---------- */
        .login-stage {
            position: relative;
            z-index: 1;
            flex: 1 0 auto;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.5rem 1.25rem;
        }
        .shell {
            width: 100%;
            max-width: 440px;
            display: grid;
            gap: 2.5rem;
            align-items: center;
        }

        /* ---------- Panel Brand (Desktop) ---------- */
        .brand {
            display: none;
            color: #fff;
        }
        .brand .tag {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            background: rgba(255, 255, 255, .12);
            border: 1px solid rgba(127, 214, 232, .34);
            padding: .42rem .95rem;
            border-radius: 999px;
            font-size: .78rem;
            font-weight: 700;
            color: #e6f8fc;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, .14);
            animation: slideLeft .65s var(--ease) .05s both;
        }
        .tag-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #5ec8dc;
            animation: pulseDot 2.2s ease-out infinite;
        }
        .ico { width: 1.15em; height: 1.15em; flex-shrink: 0; }
        .hint .ico { width: 1em; height: 1em; vertical-align: -.15em; margin-right: .22rem; }
        .brand h2 {
            font-size: clamp(2.05rem, 3.2vw, 2.65rem);
            line-height: 1.12;
            font-weight: 800;
            letter-spacing: -1px;
            margin: 1.15rem 0 .85rem;
            text-wrap: balance;
            animation: slideLeft .7s var(--ease) .12s both;
        }
        .brand h2 .accent-txt {
            background: linear-gradient(95deg, #ffffff 10%, #7fd6e8 60%, #a5f3fc 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .brand > p {
            color: rgba(226, 244, 249, .86);
            line-height: 1.7;
            max-width: 32rem;
            font-size: .95rem;
            text-wrap: pretty;
            animation: slideLeft .7s var(--ease) .18s both;
        }
        .features {
            list-style: none;
            margin-top: 1.65rem;
            display: grid;
            gap: .85rem;
        }
        .features li {
            display: flex;
            align-items: flex-start;
            gap: .9rem;
            padding: .85rem 1rem;
            border-radius: 16px;
            background: rgba(255, 255, 255, .06);
            border: 1px solid rgba(127, 214, 232, .16);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            transition: transform .28s var(--spring), background .25s ease, border-color .25s ease, box-shadow .25s ease;
            animation: slideLeft .7s var(--ease) var(--fd, .24s) both;
        }
        .features li:nth-child(1) { --fd: .24s; }
        .features li:nth-child(2) { --fd: .32s; }
        .features li:nth-child(3) { --fd: .40s; }
        .features li:hover {
            transform: translateX(6px);
            background: rgba(255, 255, 255, .11);
            border-color: rgba(127, 214, 232, .38);
            box-shadow: 0 14px 30px rgba(1, 20, 32, .22);
        }
        .features .ico {
            flex: none;
            width: 42px; height: 42px;
            border-radius: 13px;
            background: linear-gradient(135deg, rgba(44, 181, 208, .35), rgba(3, 121, 146, .45));
            border: 1px solid rgba(127, 214, 232, .32);
            color: #a5f3fc;
            display: flex; align-items: center; justify-content: center;
            transition: transform .3s var(--spring), background .25s ease;
        }
        .features li:hover .ico {
            transform: scale(1.08) rotate(-5deg);
            background: linear-gradient(135deg, rgba(94, 200, 220, .48), rgba(3, 121, 146, .6));
            color: #fff;
        }
        .features svg { width: 20px; height: 20px; }
        .features b { display: block; font-size: .94rem; margin-bottom: .16rem; color: #fff; }
        .features span { display: block; font-size: .82rem; line-height: 1.5; max-width: 28rem; color: rgba(219, 239, 246, .82); text-wrap: pretty; }

        /* ---------- Kartu Login ---------- */
        .card {
            position: relative;
            overflow: hidden;
            background: rgba(255, 255, 255, .98);
            border: 1px solid rgba(255, 255, 255, .72);
            border-radius: 26px;
            box-shadow: 0 28px 75px rgba(1, 22, 34, .42), 0 0 0 1px rgba(127, 214, 232, .18);
            padding: 2.1rem 2rem 1.85rem;
            animation: rise .68s var(--ease) .08s both;
        }
        .card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; height: 4px;
            background: linear-gradient(90deg, #024c5d, #037992, #2cb5d0, #037992);
            background-size: 200% 100%;
            animation: barSlide 6s ease infinite;
        }
        @keyframes barSlide {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .logo { text-align: center; margin-bottom: 1.45rem; }
        .logo-pill {
            display: inline-flex;
            align-items: center;
            gap: .82rem;
            background: linear-gradient(135deg, #f4fbfd 0%, #ffffff 100%);
            border: 1px solid #d5e7ef;
            padding: 9px 16px 9px 13px;
            border-radius: 16px;
            box-shadow: 0 8px 22px rgba(3, 121, 146, .12);
            max-width: 100%;
            transition: transform .3s var(--spring), box-shadow .25s ease;
        }
        .logo-pill:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(3, 121, 146, .18);
        }
        .logo-emblems {
            flex: none; height: 42px; width: 114px;
            background: url('/assets/images/logo-jti.png') left center / auto 100% no-repeat;
        }
        .logo-text {
            border-left: 2px solid var(--border); padding-left: .82rem; text-align: left;
            font-size: .62rem; font-weight: 800; letter-spacing: .7px; line-height: 1.25;
            text-transform: uppercase; color: #334155;
        }
        .logo-text b { display: block; font-size: 1.02rem; letter-spacing: -.3px; color: var(--primary-dark); line-height: 1; margin-bottom: .2rem; }
        .logo h1 { font-size: 1.72rem; font-weight: 800; letter-spacing: -.6px; margin-top: 1.05rem; color: var(--text); }
        .logo h1 span { background: var(--grad); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .logo p { color: var(--muted); font-size: .86rem; margin-top: .32rem; }

        /* ---------- Notifikasi Auto-hide ---------- */
        .alert {
            position: relative; overflow: hidden;
            display: flex; align-items: flex-start; gap: .6rem;
            padding: .75rem .5rem .85rem .95rem; border-radius: 12px; margin-bottom: 1.1rem;
            font-size: .85rem; line-height: 1.45;
            max-height: 140px;
            animation: alertIn .45s var(--ease) both;
            transition: opacity .35s ease, transform .35s ease, max-height .4s ease,
                        padding .4s ease, margin .4s ease, border-width .4s ease;
        }
        .alert > svg { flex: none; width: 18px; height: 18px; margin-top: 1px; }
        .alert > span { flex: 1; font-weight: 600; }
        .alert-error { background: #fef2f2; color: var(--danger); border: 1px solid #fecaca; }
        .alert-success { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
        .alert-close {
            flex: none; width: 28px; height: 28px; border: none; background: transparent;
            border-radius: 8px; color: inherit; opacity: .6; cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            transition: opacity .2s, background .2s;
        }
        .alert-close:hover { opacity: 1; background: rgba(0,0,0,.06); }
        .alert-close:focus-visible { outline: 2px solid currentColor; outline-offset: 1px; opacity: 1; }
        .alert-close svg { width: 16px; height: 16px; }
        .alert-bar {
            position: absolute; left: 0; bottom: 0; height: 3px; width: 100%;
            background: currentColor; opacity: .35; transform-origin: left;
            animation: alertBar linear forwards;
        }
        .alert.paused .alert-bar { animation-play-state: paused; }
        .alert.hide {
            opacity: 0; transform: translateY(-8px); max-height: 0;
            padding-top: 0; padding-bottom: 0; margin-bottom: 0; border-width: 0;
        }
        @keyframes alertIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: none; } }
        @keyframes alertBar { from { transform: scaleX(1); } to { transform: scaleX(0); } }

        /* ---------- Form Fields ---------- */
        .form-group { margin-bottom: 1.05rem; }
        .form-group label { display: block; font-size: .85rem; font-weight: 700; margin-bottom: .42rem; color: var(--text); transition: color .2s; }
        .form-group:focus-within label { color: var(--primary); }
        .field { position: relative; }
        .field .lead {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
            width: 18px; height: 18px; color: #94a3b8; pointer-events: none; transition: color .2s, transform .2s;
        }
        .field input {
            width: 100%;
            padding: .82rem .95rem .82rem 2.75rem;
            border: 1.5px solid var(--border);
            border-radius: 13px;
            font: inherit; font-size: .94rem; color: var(--text);
            background: #fafdff;
            transition: border-color .2s, box-shadow .2s, background .2s;
        }
        .field input::placeholder { color: #94a3b8; }
        .field input:hover { border-color: #bfd7e2; }
        .field input:focus {
            outline: none;
            background: #fff;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(3, 121, 146, .14);
        }
        .field:focus-within .lead { color: var(--primary); transform: translateY(-50%) scale(1.06); }
        .field.has-toggle input { padding-right: 3rem; }
        .toggle {
            position: absolute; right: 6px; top: 50%; transform: translateY(-50%);
            width: 38px; height: 38px; border: none; background: transparent; border-radius: 10px;
            color: #64748b; cursor: pointer; display: flex; align-items: center; justify-content: center;
            transition: background .2s, color .2s;
        }
        .toggle:hover { background: var(--primary-light); color: var(--primary); }
        .toggle:focus-visible { outline: 2px solid var(--primary); outline-offset: 1px; }
        .toggle svg { width: 19px; height: 19px; }
        .toggle .eye-off { display: none; }
        .toggle[aria-pressed="true"] .eye { display: none; }
        .toggle[aria-pressed="true"] .eye-off { display: block; }

        .id-mode {
            display: block; max-height: 0; overflow: hidden; margin-top: 0;
            font-size: .75rem; font-weight: 700; color: var(--primary); opacity: 0;
            transition: max-height .2s ease, margin-top .2s ease, opacity .2s ease;
        }
        .id-mode.show { max-height: 1.6em; margin-top: .38rem; opacity: 1; }
        .hint { display: none; margin-top: .4rem; font-size: .78rem; font-weight: 600; color: #b45309; }
        .hint.show { display: block; animation: alertIn .25s ease both; }

        .btn {
            position: relative;
            overflow: hidden;
            width: 100%; margin-top: .35rem;
            padding: .88rem 1rem; border: none; border-radius: 13px;
            background: var(--grad); color: #fff;
            font: inherit; font-size: .97rem; font-weight: 700; cursor: pointer;
            box-shadow: 0 10px 26px rgba(3, 121, 146, .38);
            display: flex; align-items: center; justify-content: center; gap: .6rem;
            transition: transform .22s var(--ease), box-shadow .25s ease, opacity .2s ease;
        }
        .btn::after {
            content: '';
            position: absolute;
            inset: 0;
            pointer-events: none;
            translate: -120% 0;
            background: linear-gradient(110deg, transparent 30%, rgba(255, 255, 255, .32) 50%, transparent 70%);
            transition: translate .7s var(--ease);
        }
        .btn:hover::after { translate: 120% 0; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 14px 34px rgba(3, 121, 146, .5); }
        .btn:active { transform: scale(.98); }
        .btn:focus-visible { outline: 3px solid rgba(3, 121, 146, .4); outline-offset: 2px; }
        .btn[disabled] { opacity: .8; cursor: wait; transform: none; }
        .btn .spinner {
            display: none; width: 18px; height: 18px;
            border: 2.5px solid rgba(255, 255, 255, .4); border-top-color: #fff;
            border-radius: 50%; animation: spin .7s linear infinite;
        }
        .btn.loading .spinner { display: inline-block; }

        .card-foot-note {
            margin-top: 1.15rem;
            padding-top: .95rem;
            border-top: 1px dashed var(--border);
            text-align: center;
            font-size: .77rem;
            color: var(--muted);
            line-height: 1.45;
        }
        .card-foot-note strong { color: var(--primary-dark); }

        /* ---------- Footer Copyright Tetap di Bawah Halaman ---------- */
        .page-foot {
            position: relative;
            z-index: 1;
            width: 100%;
            margin-top: auto;
            padding: .75rem 1.5rem 1.2rem;
            text-align: center;
        }
        .page-foot-pill {
            display: inline-flex;
            align-items: center;
            gap: .55rem;
            padding: .36rem .95rem;
            border-radius: 999px;
            background: rgba(1, 22, 34, .34);
            border: 1px solid rgba(127, 214, 232, .18);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            font-size: .75rem;
            font-weight: 600;
            letter-spacing: .25px;
            color: rgba(226, 244, 249, .84);
        }

        /* ---------- Responsif ---------- */
        @media (min-width: 900px) {
            .shell {
                max-width: 1160px;
                grid-template-columns: minmax(0, 1fr) 432px;
                column-gap: 4.5rem;
            }
            .brand { display: block; max-width: 36rem; }
        }
        @media (min-width: 900px) and (max-width: 1100px) {
            .shell { column-gap: 2.5rem; }
        }
        @media (min-width: 900px) and (max-height: 760px) {
            .login-stage { padding: 1.15rem 1.5rem .75rem; }
            .card { padding: 1.65rem 1.85rem 1.45rem; }
            .logo { margin-bottom: 1rem; }
            .logo h1 { margin-top: .8rem; font-size: 1.55rem; }
            .features { margin-top: 1.2rem; gap: .65rem; }
            .features li { padding: .7rem .9rem; }
            .page-foot { padding: .45rem 1.5rem .8rem; }
        }
        @media (max-width: 480px) {
            .login-stage { padding: 1.25rem 1rem .75rem; }
            .card { padding: 1.75rem 1.25rem 1.45rem; border-radius: 22px; }
            .logo-pill { gap: .6rem; padding: 8px 13px 8px 10px; }
            .logo-emblems { height: 35px; width: 94px; }
            .page-foot { padding: .5rem 1rem 1rem; }
            .page-foot-pill { font-size: .7rem; line-height: 1.35; padding: .35rem .72rem; }
        }
        @media (prefers-reduced-motion: reduce) {
            .ocean-bubbles, .cursor-glow { display: none; }
            *, *::before, *::after { animation: none !important; transition: none !important; }
        }
    </style>
</head>
<body>
    <div class="bg-grid" aria-hidden="true"></div>
    <div class="cursor-glow" id="cursorGlow" aria-hidden="true"></div>
    <div class="ocean-bubbles" id="oceanBubbles" aria-hidden="true"></div>

    <div class="login-stage">
        <main class="shell">
            <!-- Panel brand: tampil di layar lebar -->
            <section class="brand" aria-hidden="false">
                <span class="tag"><i class="tag-dot" aria-hidden="true"></i> <?= icon('graduation') ?> Jurusan Teknologi Informasi</span>
                <h2>Temukan proyek,<br><span class="accent-txt">klaim yang kamu incar.</span></h2>
                <p>TIF Hub memudahkan kamu menjelajahi proyek mahasiswa TIF Politeknik Negeri Jember dari PSDKU Nganjuk dan mengklaim proyek untuk semester kamu.</p>
                <ul class="features">
                    <li>
                        <div class="ico">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                        </div>
                        <div><b>Jelajahi proyek</b><span>Cari lewat kata kunci, lalu saring berdasarkan kategori, semester, atau teknologi. Simpan favoritmu ke wishlist.</span></div>
                    </li>
                    <li>
                        <div class="ico">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </div>
                        <div><b>Klaim proyek semestermu</b><span>Saat jadwal klaim dibuka, pilih satu proyek yang masih tersedia dan dapatkan tiket digitalnya.</span></div>
                    </li>
                    <li>
                        <div class="ico">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </div>
                        <div><b>Lihat karya secara lengkap</b><span>Buka detail proyek beserta foto, teknologi, anggota kelompok, serta link GitHub dan demo-nya.</span></div>
                    </li>
                </ul>
            </section>

            <!-- Kartu login -->
            <section class="card" aria-labelledby="judul">
                <div class="logo">
                    <div class="logo-pill" role="img" aria-label="Logo Jurusan Teknologi Informasi">
                        <span class="logo-emblems" aria-hidden="true"></span>
                        <span class="logo-text" aria-hidden="true"><b>JTI</b>Jurusan<br>Teknologi<br>Informasi</span>
                    </div>
                    <h1 id="judul">Masuk ke <span>TIF Hub</span></h1>
                    <p>Platform Karya Mahasiswa Teknik Informatika</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error" role="alert" data-autohide="7000">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <span><?= e($error) ?></span>
                        <button type="button" class="alert-close" aria-label="Tutup pemberitahuan"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
                        <i class="alert-bar" style="animation-duration: 7000ms" aria-hidden="true"></i>
                    </div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success" role="status" data-autohide="4500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        <span><?= e($success) ?></span>
                        <button type="button" class="alert-close" aria-label="Tutup pemberitahuan"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
                        <i class="alert-bar" style="animation-duration: 4500ms" aria-hidden="true"></i>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/login" id="loginForm" novalidate>
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">

                    <div class="form-group">
                        <label for="email">Email atau NIM</label>
                        <div class="field">
                            <svg class="lead" id="idIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m22 7-10 6L2 7"/></svg>
                            <input type="text" id="email" name="email" value="<?= e($oldEmail) ?>"
                                   placeholder="nama@email.com atau NIM" autocomplete="username"
                                   autocapitalize="none" autocorrect="off" spellcheck="false" required>
                        </div>
                        <span class="id-mode" id="idMode" aria-live="polite"></span>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="field has-toggle">
                            <svg class="lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="3"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            <input type="password" id="password" name="password"
                                   placeholder="Masukkan password" autocomplete="current-password" required>
                            <button type="button" class="toggle" id="togglePw" aria-label="Tampilkan password" aria-pressed="false">
                                <svg class="eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                        <div class="hint" id="capsHint"><?= icon('alert') ?> Caps Lock sedang aktif</div>
                    </div>

                    <button type="submit" class="btn" id="submitBtn">
                        <span class="spinner" aria-hidden="true"></span>
                        <span class="label">Masuk</span>
                    </button>
                </form>

                <p class="card-foot-note">
                    Masuk menggunakan akun <strong>Mahasiswa</strong> (Email/NIM) atau <strong>Administrator</strong>.
                </p>
            </section>
        </main>
    </div>

    <footer class="page-foot">
        <span class="page-foot-pill">COS · Project · © 2026 · TIF Hub Jurusan Teknologi Informasi</span>
    </footer>

    <script>
    (function () {
        'use strict';

        // Efek gelembung laut halus & cahaya kursor (nonaktif pada reduced motion / sentuh)
        var reduce = !!(window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches);
        var fine = !!(window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches);
        if (!reduce) {
            var bubblesBox = document.getElementById('oceanBubbles');
            if (bubblesBox) {
                for (var i = 0; i < 14; i++) {
                    var b = document.createElement('span');
                    var sz = 7 + Math.random() * 18;
                    b.style.width = sz.toFixed(1) + 'px';
                    b.style.height = sz.toFixed(1) + 'px';
                    b.style.left = (Math.random() * 96).toFixed(1) + '%';
                    b.style.setProperty('--dur', (11 + Math.random() * 10).toFixed(1) + 's');
                    b.style.setProperty('--delay', (-Math.random() * 16).toFixed(1) + 's');
                    b.style.setProperty('--drift', ((Math.random() < .5 ? -1 : 1) * (12 + Math.random() * 24)).toFixed(1) + 'px');
                    bubblesBox.appendChild(b);
                }
            }
            if (fine) {
                var glow = document.getElementById('cursorGlow');
                if (glow) {
                    document.addEventListener('pointermove', function (e) {
                        glow.classList.add('on');
                        glow.style.transform = 'translate(' + e.clientX + 'px,' + e.clientY + 'px)';
                    }, { passive: true });
                    document.addEventListener('pointerleave', function () { glow.classList.remove('on'); });
                }
            }
        }

        var form = document.getElementById('loginForm');
        var email = document.getElementById('email');
        var pw = document.getElementById('password');
        var toggle = document.getElementById('togglePw');
        var caps = document.getElementById('capsHint');
        var btn = document.getElementById('submitBtn');
        var label = btn.querySelector('.label');

        // Fokus otomatis: ke password bila email sudah terisi (setelah salah login)
        (email.value ? pw : email).focus();

        // Deteksi email vs NIM: ganti ikon dan tampilkan petunjuk singkat
        var idIcon = document.getElementById('idIcon');
        var idMode = document.getElementById('idMode');
        var ICON_MAIL = '<rect x="2" y="4" width="20" height="16" rx="3"/><path d="m22 7-10 6L2 7"/>';
        var ICON_NIM  = '<path d="M16 10h2M16 14h2M6.17 15a3 3 0 0 1 5.66 0"/><circle cx="9" cy="11" r="2"/><rect x="2" y="5" width="20" height="14" rx="3"/>';
        var curMode = '';
        function detectMode() {
            var v = email.value.trim();
            var m = v === '' ? '' : (v.indexOf('@') > -1 ? 'email' : 'nim');
            if (m === curMode) return;
            curMode = m;
            idIcon.innerHTML = (m === 'nim') ? ICON_NIM : ICON_MAIL;
            idMode.textContent = m === 'nim' ? 'Masuk menggunakan NIM' : (m === 'email' ? 'Masuk menggunakan email' : '');
            idMode.classList.toggle('show', m !== '');
            email.setAttribute('inputmode', m === 'nim' ? 'numeric' : 'email');
        }
        email.addEventListener('input', detectMode);
        detectMode();

        // Tampilkan / sembunyikan password
        toggle.addEventListener('click', function () {
            var show = pw.type === 'password';
            pw.type = show ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
            toggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
            pw.focus();
        });

        // Peringatan Caps Lock
        function checkCaps(e) {
            if (!e.getModifierState) return;
            caps.classList.toggle('show', e.getModifierState('CapsLock'));
        }
        pw.addEventListener('keydown', checkCaps);
        pw.addEventListener('keyup', checkCaps);
        pw.addEventListener('blur', function () { caps.classList.remove('show'); });

        // Notifikasi hilang otomatis; berhenti sementara saat disorot kursor; bisa ditutup manual
        document.querySelectorAll('.alert[data-autohide]').forEach(function (el) {
            var remaining = parseInt(el.dataset.autohide, 10) || 5000;
            var startedAt = 0, timer = null;
            function hide() {
                clearTimeout(timer);
                el.classList.add('hide');
                setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 450);
            }
            function start() { el.classList.remove('paused'); startedAt = Date.now(); timer = setTimeout(hide, remaining); }
            function pause() { el.classList.add('paused'); clearTimeout(timer); remaining -= Date.now() - startedAt; if (remaining < 600) remaining = 600; }
            el.addEventListener('mouseenter', pause);
            el.addEventListener('mouseleave', start);
            el.querySelector('.alert-close').addEventListener('click', hide);
            start();
        });

        // Cegah klik ganda + tampilkan loading
        function reset() { btn.disabled = false; btn.classList.remove('loading'); label.textContent = 'Masuk'; }
        form.addEventListener('submit', function (e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                form.reportValidity();
                return;
            }
            btn.disabled = true;
            btn.classList.add('loading');
            label.textContent = 'Memproses…';
        });
        window.addEventListener('pageshow', reset);
    })();
    </script>
</body>
</html>
