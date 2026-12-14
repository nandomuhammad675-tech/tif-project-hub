<?php
/** @var string $csrf */
$oldEmail = \App\Core\Session::flash('old_email') ?? '';
$error    = \App\Core\Session::flash('error');
$success  = \App\Core\Session::flash('success');
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= e($title ?? 'Login - TIF Hub') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #037992;
            --primary-dark: #024c5d;
            --primary-deep: #012536;
            --primary-light: #e5f5f9;
            --accent: #2cb5d0;
            --accent-bright: #7ee3f5;
            --text: #062534;
            --muted: #567385;
            --border: #d7e7ee;
            --danger: #b91c1c;
            --grad: linear-gradient(135deg, #024c5d 0%, #037992 52%, #1fa4c2 120%);
            --ease: cubic-bezier(.16, 1, .3, 1);
            --spring: cubic-bezier(.34, 1.56, .64, 1);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        @view-transition { navigation: auto; }
        @keyframes authVtOut { from { opacity: 1; } to { opacity: 0; } }
        @keyframes authVtIn  { from { opacity: 0; } to { opacity: 1; } }
        ::view-transition-old(root) { animation: authVtOut .18s ease-out both; }
        ::view-transition-new(root) { animation: authVtIn .26s ease-out both; }
        @media (prefers-reduced-motion: reduce) { @view-transition { navigation: none; } }
        html { -webkit-text-size-adjust: 100%; }
        body {
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
            background:
                radial-gradient(920px 640px at 88% 8%, rgba(44, 181, 208, .32), transparent 58%),
                radial-gradient(820px 580px at 6% 92%, rgba(14, 165, 233, .26), transparent 60%),
                radial-gradient(540px 420px at 48% 48%, rgba(3, 121, 146, .22), transparent 68%),
                linear-gradient(148deg, #010f19 0%, #022132 36%, #024457 72%, #0a6f8a 118%);
            background-attachment: fixed;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            color: var(--text);
            position: relative;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* ---------- Ambient Canvas: Aurora Orbs, Fine Dot Matrix, Light Beam, Bubbles ---------- */
        .bg-dots {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            opacity: .32;
            background-image: radial-gradient(rgba(165, 243, 252, .26) 1.15px, transparent 1.25px);
            background-size: 28px 28px;
            mask-image: radial-gradient(ellipse 80% 78% at 50% 45%, #000 32%, transparent 100%);
            -webkit-mask-image: radial-gradient(ellipse 80% 78% at 50% 45%, #000 32%, transparent 100%);
        }
        .bg-beam {
            position: fixed;
            inset: -20%;
            pointer-events: none;
            z-index: 0;
            background: conic-gradient(from 215deg at 32% 38%,
                transparent 0deg,
                rgba(94, 200, 220, .09) 34deg,
                transparent 72deg,
                rgba(56, 189, 248, .07) 140deg,
                transparent 210deg,
                rgba(44, 181, 208, .08) 295deg,
                transparent 360deg);
            filter: blur(36px);
            animation: beamDrift 26s ease-in-out infinite alternate;
        }
        @keyframes beamDrift {
            0%   { transform: translate3d(-2%, -1%, 0) rotate(0deg) scale(1); }
            100% { transform: translate3d(2%, 2%, 0) rotate(12deg) scale(1.06); }
        }
        body::before, body::after {
            content: '';
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            filter: blur(46px);
        }
        body::before {
            width: 560px; height: 560px; top: -210px; right: -130px;
            background: radial-gradient(circle, rgba(126, 227, 245, .34), transparent 66%);
            animation: floaty 11s ease-in-out infinite;
        }
        body::after {
            width: 520px; height: 520px; bottom: -220px; left: -140px;
            background: radial-gradient(circle, rgba(14, 165, 233, .32), transparent 66%);
            animation: floaty 13s ease-in-out infinite reverse;
        }
        .cursor-glow {
            position: fixed;
            left: 0; top: 0;
            width: 600px; height: 600px;
            margin: -300px 0 0 -300px;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            opacity: 0;
            transition: opacity .5s ease;
            background: radial-gradient(circle, rgba(126, 227, 245, .17), transparent 62%);
            will-change: transform;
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
            border: 1px solid rgba(255, 255, 255, .26);
            background: radial-gradient(circle at 30% 28%, rgba(255, 255, 255, .36), rgba(255, 255, 255, .04) 65%);
            animation: bubbleRise var(--dur, 14s) linear var(--delay, 0s) infinite;
        }
        @keyframes bubbleRise {
            0%   { opacity: 0; transform: translate(0, 0) scale(.65); }
            12%  { opacity: .5; }
            50%  { transform: translate(var(--drift, 16px), -52vh) scale(1); }
            88%  { opacity: .3; }
            100% { opacity: 0; transform: translate(calc(var(--drift, 16px) * -1), -108vh) scale(1.1); }
        }
        @keyframes floaty { 0%, 100% { transform: translateY(0) scale(1); } 50% { transform: translateY(-24px) scale(1.05); } }
        @keyframes rise { from { opacity: 0; transform: translateY(24px) scale(.975); } to { opacity: 1; transform: none; } }
        @keyframes slideLeft { from { opacity: 0; transform: translateX(-22px); } to { opacity: 1; transform: none; } }
        @keyframes spin { to { transform: rotate(360deg); } }
        @keyframes pulseDot {
            0%   { box-shadow: 0 0 0 0 rgba(110, 231, 183, .75); }
            70%  { box-shadow: 0 0 0 8px rgba(110, 231, 183, 0); }
            100% { box-shadow: 0 0 0 0 rgba(110, 231, 183, 0); }
        }
        @keyframes shimmerTxt {
            0%, 100% { background-position: 0% 50%; }
            50%      { background-position: 100% 50%; }
        }
        @keyframes barSlide {
            0%, 100% { background-position: 0% 50%; }
            50%      { background-position: 100% 50%; }
        }

        /* ---------- Top Utility Bar (Clean on both Mobile & Desktop) ---------- */
        .login-topbar {
            position: relative;
            z-index: 30;
            width: 100%;
            max-width: 1220px;
            margin: 0 auto;
            padding: 1.05rem 1.5rem 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
        }
        .topbar-brand-mini {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            padding: .4rem .82rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, .09);
            border: 1px solid rgba(165, 243, 252, .22);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            color: #ecfeff;
            font-size: .76rem;
            font-weight: 700;
            letter-spacing: .2px;
        }
        .topbar-brand-mini .dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #6ee7b7;
            animation: pulseDot 2.2s ease-out infinite;
        }
        @media (min-width: 960px) {
            .topbar-brand-mini { visibility: hidden; pointer-events: none; }
        }

        /* ---------- Switcher Bahasa (lebar terkunci 0px shift) ---------- */
        .login-lang {
            position: relative;
            flex: none;
        }
        .login-lang-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .4rem;
            height: 38px;
            width: 82px;
            padding: 0 .65rem;
            border-radius: 12px;
            background: rgba(2, 24, 36, .48);
            border: 1px solid rgba(165, 243, 252, .28);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            color: #f0fdff;
            font: inherit;
            font-size: .78rem;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 8px 20px rgba(1, 16, 26, .24);
            transition: background .2s ease, border-color .2s ease, transform .2s var(--spring);
        }
        .login-lang-btn:hover,
        .login-lang.open .login-lang-btn {
            background: rgba(3, 121, 146, .68);
            border-color: rgba(165, 243, 252, .62);
            transform: translateY(-1px);
        }
        .login-lang-btn svg { width: 15px; height: 15px; flex: none; color: #7ee3f5; }
        .login-lang-btn .lang-code { display: inline-block; width: 1.45rem; text-align: center; letter-spacing: .03em; }
        .login-lang-btn .chev { width: 14px; height: 14px; color: rgba(226, 244, 249, .8); transition: transform .2s ease; }
        .login-lang.open .login-lang-btn .chev { transform: rotate(180deg); color: #fff; }
        .login-lang-pop {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            width: 236px;
            max-width: calc(100vw - 2rem);
            padding: .45rem;
            border-radius: 16px;
            background: rgba(255, 255, 255, .98);
            color: var(--text);
            border: 1px solid rgba(215, 231, 238, .95);
            box-shadow: 0 24px 56px rgba(1, 18, 30, .42);
            backdrop-filter: blur(14px);
            display: grid;
            gap: .25rem;
            z-index: 40;
        }
        .login-lang-pop[hidden] { display: none; }
        .login-lang-head {
            padding: .32rem .55rem .42rem;
            font-size: .67rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: var(--muted);
            border-bottom: 1px solid #eef4f7;
            margin-bottom: .1rem;
        }
        .login-lang-opt {
            width: 100%;
            display: flex;
            align-items: center;
            gap: .62rem;
            padding: .52rem .58rem;
            border-radius: 11px;
            border: 1px solid transparent;
            background: transparent;
            color: var(--text);
            font: inherit;
            text-align: left;
            cursor: pointer;
            transition: background .15s ease, border-color .15s ease;
        }
        .login-lang-opt:hover { background: #f3fafc; }
        .login-lang-opt.is-active { background: var(--primary-light); border-color: rgba(3, 121, 146, .28); }
        .login-lang-tag {
            width: 29px; height: 29px; flex: none; border-radius: 9px;
            display: grid; place-items: center; font-size: .7rem; font-weight: 800;
            background: #eaf3f7; color: var(--primary-dark);
        }
        .login-lang-opt.is-active .login-lang-tag { background: var(--grad); color: #fff; }
        .login-lang-txt { flex: 1; min-width: 0; display: flex; flex-direction: column; line-height: 1.2; }
        .login-lang-txt strong { font-size: .84rem; font-weight: 800; color: var(--text); }
        .login-lang-txt small { font-size: .71rem; font-weight: 600; color: var(--muted); margin-top: .1rem; }
        .login-lang-ck { width: 15px; height: 15px; flex: none; color: var(--primary); opacity: 0; }
        .login-lang-opt.is-active .login-lang-ck { opacity: 1; }

        /* ---------- Panggung Utama ---------- */
        .login-stage {
            position: relative;
            z-index: 1;
            flex: 1 0 auto;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem 1.5rem 1.5rem;
        }
        .shell {
            width: 100%;
            max-width: 448px;
            display: grid;
            gap: 1.65rem;
            align-items: center;
        }

        /* ---------- Intro Mobile Ringkas (Tampil di < 960px) ---------- */
        .mobile-intro {
            text-align: center;
            color: #fff;
            animation: rise .55s var(--ease) both;
        }
        .mobile-intro h2 {
            font-size: 1.52rem;
            line-height: 1.18;
            font-weight: 800;
            letter-spacing: -.6px;
            text-wrap: balance;
        }
        .mobile-intro h2 span {
            background: linear-gradient(95deg, #ffffff 10%, #7ee3f5 55%, #bae6fd 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .mobile-intro p {
            margin-top: .42rem;
            font-size: .82rem;
            line-height: 1.5;
            color: rgba(224, 244, 250, .82);
        }

        /* ---------- Panel Brand (Desktop >= 960px) ---------- */
        .brand {
            display: none;
            color: #fff;
        }
        .brand .tag {
            display: inline-flex;
            align-items: center;
            gap: .52rem;
            background: rgba(255, 255, 255, .1);
            border: 1px solid rgba(165, 243, 252, .3);
            padding: .44rem 1rem;
            border-radius: 999px;
            font-size: .78rem;
            font-weight: 700;
            color: #e8fbff;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            box-shadow: 0 10px 26px rgba(0, 0, 0, .18), inset 0 1px 0 rgba(255, 255, 255, .16);
            animation: slideLeft .65s var(--ease) .04s both;
        }
        .tag-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #6ee7b7;
            animation: pulseDot 2.2s ease-out infinite;
        }
        .ico { width: 1.15em; height: 1.15em; flex-shrink: 0; }
        .hint .ico { width: 1em; height: 1em; vertical-align: -.15em; margin-right: .22rem; }
        .brand h2 {
            font-size: clamp(2.25rem, 3.55vw, 2.95rem);
            line-height: 1.1;
            font-weight: 800;
            letter-spacing: -1.35px;
            margin: 1.25rem 0 .9rem;
            text-wrap: balance;
            animation: slideLeft .7s var(--ease) .1s both;
        }
        .brand h2 .accent-txt {
            background: linear-gradient(95deg, #ffffff 0%, #7ee3f5 42%, #bae6fd 72%, #ffffff 100%);
            background-size: 200% auto;
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            animation: shimmerTxt 7s ease-in-out infinite;
        }
        .brand > p {
            color: rgba(224, 243, 250, .86);
            line-height: 1.72;
            max-width: 33rem;
            font-size: .96rem;
            text-wrap: pretty;
            animation: slideLeft .7s var(--ease) .16s both;
        }
        .features {
            list-style: none;
            margin-top: 1.75rem;
            display: grid;
            gap: .82rem;
        }
        .features li {
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            gap: .95rem;
            padding: .92rem 1.08rem;
            border-radius: 18px;
            background: linear-gradient(135deg, rgba(255, 255, 255, .085), rgba(255, 255, 255, .04));
            border: 1px solid rgba(165, 243, 252, .16);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            box-shadow: 0 10px 24px rgba(1, 16, 28, .16), inset 0 1px 0 rgba(255, 255, 255, .09);
            transition: transform .3s var(--spring), background .25s ease, border-color .25s ease, box-shadow .25s ease;
            animation: slideLeft .7s var(--ease) var(--fd, .22s) both;
            --mx: 50%;
            --my: 50%;
        }
        .features li::before {
            content: '';
            position: absolute;
            inset: 0;
            pointer-events: none;
            opacity: 0;
            background: radial-gradient(240px circle at var(--mx) var(--my), rgba(126, 227, 245, .18), transparent 65%);
            transition: opacity .3s ease;
        }
        .features li:hover::before { opacity: 1; }
        .features li:nth-child(1) { --fd: .22s; }
        .features li:nth-child(2) { --fd: .30s; }
        .features li:nth-child(3) { --fd: .38s; }
        .features li:hover {
            transform: translateX(6px);
            background: linear-gradient(135deg, rgba(255, 255, 255, .13), rgba(255, 255, 255, .06));
            border-color: rgba(165, 243, 252, .4);
            box-shadow: 0 16px 34px rgba(1, 18, 30, .28), inset 0 1px 0 rgba(255, 255, 255, .16);
        }
        .features .ico-box {
            flex: none;
            width: 44px; height: 44px;
            border-radius: 14px;
            background: linear-gradient(135deg, rgba(44, 181, 208, .34), rgba(3, 121, 146, .52));
            border: 1px solid rgba(165, 243, 252, .32);
            color: #a5f3fc;
            display: flex; align-items: center; justify-content: center;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .25);
            transition: transform .3s var(--spring), background .25s ease, color .25s ease;
        }
        .features li:hover .ico-box {
            transform: scale(1.08) rotate(-5deg);
            background: linear-gradient(135deg, rgba(94, 200, 220, .52), rgba(3, 121, 146, .7));
            color: #fff;
        }
        .features .ico-box svg { width: 20px; height: 20px; }
        .features .f-copy { flex: 1; min-width: 0; }
        .features b { display: block; font-size: .95rem; margin-bottom: .16rem; color: #fff; letter-spacing: -.15px; }
        .features span { display: block; font-size: .82rem; line-height: 1.5; max-width: 28rem; color: rgba(219, 239, 246, .82); text-wrap: pretty; }
        .features .f-num {
            flex: none;
            font-size: .7rem;
            font-weight: 800;
            letter-spacing: .06em;
            color: rgba(165, 243, 252, .52);
            align-self: flex-start;
            padding-top: .15rem;
        }

        .brand-trust {
            display: flex;
            flex-wrap: wrap;
            gap: .55rem;
            margin-top: 1.35rem;
            animation: slideLeft .7s var(--ease) .46s both;
        }
        .trust-pill {
            display: inline-flex;
            align-items: center;
            gap: .38rem;
            padding: .34rem .75rem;
            border-radius: 999px;
            background: rgba(1, 22, 34, .34);
            border: 1px solid rgba(165, 243, 252, .18);
            color: rgba(224, 244, 250, .86);
            font-size: .73rem;
            font-weight: 700;
        }
        .trust-pill svg { width: 13px; height: 13px; color: #6ee7b7; }

        /* ---------- Bingkai Kaca + Kartu Login ---------- */
        .card-frame {
            position: relative;
            padding: 7px;
            border-radius: 32px;
            background: linear-gradient(145deg, rgba(165, 243, 252, .32), rgba(255, 255, 255, .08) 45%, rgba(44, 181, 208, .22));
            box-shadow:
                0 34px 90px rgba(1, 14, 24, .54),
                0 0 0 1px rgba(165, 243, 252, .22);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            animation: rise .68s var(--ease) .06s both;
        }
        .card {
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(360px 180px at 50% -18%, rgba(44, 181, 208, .12), transparent 72%),
                linear-gradient(180deg, #ffffff 0%, #f9fdff 100%);
            border-radius: 26px;
            padding: 2.1rem 2rem 1.85rem;
        }
        .card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; height: 4px;
            background: linear-gradient(90deg, #024c5d, #037992, #2cb5d0, #7ee3f5, #037992);
            background-size: 220% 100%;
            animation: barSlide 6s ease infinite;
        }

        /* ---------- Header Logo Terintegrasi (Airy, Tanpa Kotak Kaku) ---------- */
        .logo { text-align: center; margin-bottom: 1.55rem; }
        .logo-lockup {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: .55rem .95rem;
            border-radius: 16px;
            background: rgba(255, 255, 255, .94);
            border: 1px solid rgba(3, 121, 146, .14);
            box-shadow: 0 6px 18px rgba(2, 55, 72, .08);
            max-width: 100%;
            transition: transform .3s var(--spring), background .25s ease, border-color .25s ease, box-shadow .25s ease;
        }
        .logo-lockup:hover {
            transform: translateY(-2px);
            background: #fff;
            border-color: rgba(3, 121, 146, .26);
            box-shadow: 0 10px 24px rgba(2, 55, 72, .12);
        }
        .logo-jti-img {
            display: block;
            height: auto;
            max-height: 42px;
            width: auto;
            max-width: min(296px, 100%);
            object-fit: contain;
        }
        .login-app-dl {
            margin-top: 1.05rem;
            padding: .75rem .88rem;
            border-radius: 16px;
            background: linear-gradient(135deg, rgba(227, 243, 247, .75), rgba(240, 249, 252, .95));
            border: 1px solid rgba(3, 121, 146, .16);
            display: flex;
            align-items: center;
            gap: .75rem;
        }
        .login-app-dl img {
            flex: none;
            width: 38px;
            height: 38px;
            border-radius: 11px;
            box-shadow: 0 5px 12px rgba(2, 55, 72, .16);
        }
        .login-app-dl-txt {
            flex: 1;
            min-width: 0;
        }
        .login-app-dl-txt strong {
            display: block;
            font-size: .8rem;
            font-weight: 800;
            color: var(--text);
            line-height: 1.22;
        }
        .login-app-dl-txt small {
            display: block;
            font-size: .71rem;
            color: var(--muted);
            line-height: 1.3;
            margin-top: .12rem;
        }
        .login-app-dl-btn {
            flex: none;
            display: inline-flex;
            align-items: center;
            gap: .36rem;
            padding: .48rem .82rem;
            border-radius: 11px;
            font-size: .75rem;
            font-weight: 800;
            text-decoration: none;
            color: #fff;
            background: var(--grad);
            box-shadow: 0 6px 14px rgba(3, 121, 146, .24);
            transition: transform .2s ease, box-shadow .2s ease;
            white-space: nowrap;
        }
        .login-app-dl-btn:hover {
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 9px 18px rgba(3, 121, 146, .34);
        }
        .login-app-dl-btn.is-soon {
            background: #e2eef3;
            color: #476574;
            box-shadow: none;
            pointer-events: none;
        }
        .login-app-dl-btn svg { width: 14px; height: 14px; }
        @media (max-width: 420px) {
            .login-app-dl { flex-wrap: wrap; }
            .login-app-dl-btn { width: 100%; justify-content: center; }
        }
        .logo h1 {
            font-size: 1.72rem;
            font-weight: 800;
            letter-spacing: -.65px;
            margin-top: 1.1rem;
            color: var(--text);
            line-height: 1.2;
        }
        .logo h1 span {
            background: var(--grad);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .logo p {
            color: var(--muted);
            font-size: .85rem;
            margin-top: .34rem;
            font-weight: 500;
        }

        /* ---------- Notifikasi Auto-hide ---------- */
        .alert {
            position: relative; overflow: hidden;
            display: flex; align-items: flex-start; gap: .6rem;
            padding: .78rem .55rem .88rem .95rem; border-radius: 14px; margin-bottom: 1.15rem;
            font-size: .84rem; line-height: 1.45;
            max-height: 150px;
            animation: alertIn .42s var(--ease) both;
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
        .alert-close:hover { opacity: 1; background: rgba(0, 0, 0, .06); }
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

        /* ---------- Form Fields (Zero-Jump Mode Pill + Luminous Focus) ---------- */
        .form-group { margin-bottom: 1.1rem; }
        .label-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .5rem;
            margin-bottom: .44rem;
            min-height: 1.25rem;
        }
        .form-group label {
            display: block;
            font-size: .84rem;
            font-weight: 700;
            color: var(--text);
            transition: color .2s;
        }
        .form-group:focus-within label { color: var(--primary); }

        .id-mode {
            display: inline-flex;
            align-items: center;
            gap: .28rem;
            padding: .14rem .55rem;
            border-radius: 999px;
            background: var(--primary-light);
            color: var(--primary-dark);
            font-size: .69rem;
            font-weight: 700;
            opacity: 0;
            transform: translateY(3px) scale(.96);
            pointer-events: none;
            transition: opacity .22s ease, transform .22s var(--ease);
            white-space: nowrap;
        }
        .id-mode.show {
            opacity: 1;
            transform: none;
        }

        .field { position: relative; }
        .field .lead {
            position: absolute; left: 15px; top: 50%; transform: translateY(-50%);
            width: 18px; height: 18px; color: #8da6b7; pointer-events: none;
            transition: color .2s ease, transform .22s var(--spring);
        }
        .field input {
            width: 100%;
            padding: .86rem 1rem .86rem 2.85rem;
            border: 1.5px solid var(--border);
            border-radius: 14px;
            font: inherit; font-size: .94rem; font-weight: 500; color: var(--text);
            background: #f8fcfe;
            box-shadow: inset 0 1px 2px rgba(2, 37, 51, .03);
            transition: border-color .2s ease, box-shadow .22s ease, background .2s ease, transform .2s ease;
        }
        .field input::placeholder { color: #94adb9; font-weight: 400; }
        .field input:hover { border-color: #b4d2df; background: #fff; }
        .field input:focus {
            outline: none;
            background: #fff;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(3, 121, 146, .13), 0 6px 18px rgba(3, 121, 146, .08);
        }
        .field:focus-within .lead { color: var(--primary); transform: translateY(-50%) scale(1.08); }
        .field.has-toggle input { padding-right: 3.15rem; }
        .toggle {
            position: absolute; right: 6px; top: 50%; transform: translateY(-50%);
            width: 40px; height: 40px; border: none; background: transparent; border-radius: 11px;
            color: #647f90; cursor: pointer; display: flex; align-items: center; justify-content: center;
            transition: background .2s ease, color .2s ease, transform .18s var(--spring);
        }
        .toggle:hover { background: var(--primary-light); color: var(--primary); }
        .toggle:active { transform: translateY(-50%) scale(.92); }
        .toggle:focus-visible { outline: 2px solid var(--primary); outline-offset: 1px; }
        .toggle svg { width: 19px; height: 19px; }
        .toggle .eye-off { display: none; }
        .toggle[aria-pressed="true"] .eye { display: none; }
        .toggle[aria-pressed="true"] .eye-off { display: block; }

        .hint {
            display: none;
            margin-top: .44rem;
            padding: .36rem .62rem;
            border-radius: 9px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            font-size: .76rem;
            font-weight: 700;
            color: #b45309;
        }
        .hint.show { display: inline-flex; align-items: center; gap: .3rem; animation: alertIn .25s ease both; }

        /* ---------- Tombol Masuk Utama ---------- */
        .btn {
            position: relative;
            overflow: hidden;
            width: 100%;
            margin-top: .45rem;
            padding: .94rem 1.1rem;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, #024c5d 0%, #037992 50%, #1ea4c2 100%);
            background-size: 160% 100%;
            color: #fff;
            font: inherit; font-size: .98rem; font-weight: 800; letter-spacing: -.1px;
            cursor: pointer;
            box-shadow: 0 12px 28px rgba(3, 121, 146, .38), inset 0 1px 0 rgba(255, 255, 255, .24);
            display: flex; align-items: center; justify-content: center; gap: .55rem;
            transition: transform .24s var(--spring), box-shadow .25s ease, background-position .4s ease, opacity .2s ease;
        }
        .btn::after {
            content: '';
            position: absolute;
            inset: 0;
            pointer-events: none;
            translate: -120% 0;
            background: linear-gradient(110deg, transparent 28%, rgba(255, 255, 255, .34) 50%, transparent 72%);
            transition: translate .72s var(--ease);
        }
        .btn:hover::after { translate: 120% 0; }
        .btn:hover {
            transform: translateY(-2px);
            background-position: 100% 50%;
            box-shadow: 0 16px 36px rgba(3, 121, 146, .5), inset 0 1px 0 rgba(255, 255, 255, .3);
        }
        .btn:active { transform: scale(.985); }
        .btn:focus-visible { outline: 3px solid rgba(3, 121, 146, .42); outline-offset: 2px; }
        .btn[disabled] { opacity: .82; cursor: wait; transform: none; }
        .btn .btn-arrow {
            width: 17px; height: 17px;
            transition: transform .26s var(--spring);
        }
        .btn:hover .btn-arrow { transform: translateX(4px); }
        .btn.loading .btn-arrow { display: none; }
        .btn .spinner {
            display: none; width: 18px; height: 18px;
            border: 2.5px solid rgba(255, 255, 255, .38); border-top-color: #fff;
            border-radius: 50%; animation: spin .7s linear infinite;
        }
        .btn.loading .spinner { display: inline-block; }

        /* ---------- Keterangan Peran Akun (Pill Rapi) ---------- */
        .card-foot-note {
            margin-top: 1.25rem;
            padding-top: 1rem;
            border-top: 1px dashed #d5e6ee;
            text-align: center;
        }
        .card-foot-label {
            display: block;
            font-size: .74rem;
            font-weight: 600;
            color: var(--muted);
            margin-bottom: .55rem;
        }
        .role-badges {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            gap: .45rem;
        }
        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: .34rem;
            padding: .3rem .68rem;
            border-radius: 999px;
            background: #f1f8fb;
            border: 1px solid #d7e8f0;
            font-size: .72rem;
            font-weight: 700;
            color: var(--primary-dark);
        }
        .role-badge svg { width: 13px; height: 13px; color: var(--primary); }

        /* ---------- Footer Copyright ---------- */
        .page-foot {
            position: relative;
            z-index: 1;
            width: 100%;
            margin-top: auto;
            padding: .65rem 1.5rem 1.25rem;
            text-align: center;
        }
        .page-foot-pill {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            padding: .38rem 1rem;
            border-radius: 999px;
            background: rgba(1, 20, 32, .36);
            border: 1px solid rgba(165, 243, 252, .18);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            font-size: .74rem;
            font-weight: 600;
            letter-spacing: .22px;
            color: rgba(224, 244, 250, .82);
        }

        /* ---------- Responsif Desktop & Tablet & Mobile ---------- */
        @media (min-width: 960px) {
            .shell {
                max-width: 1180px;
                grid-template-columns: minmax(0, 1fr) 446px;
                column-gap: 4.5rem;
            }
            .brand { display: block; max-width: 37rem; }
            .mobile-intro { display: none; }
        }
        @media (min-width: 960px) and (max-width: 1140px) {
            .shell { column-gap: 2.5rem; }
        }
        @media (min-width: 960px) and (max-height: 760px) {
            .login-topbar { padding-top: .75rem; }
            .login-stage { padding: .8rem 1.5rem .75rem; }
            .card { padding: 1.65rem 1.8rem 1.45rem; }
            .logo { margin-bottom: 1.05rem; }
            .logo h1 { margin-top: .85rem; font-size: 1.52rem; }
            .brand h2 { font-size: 2.15rem; margin: .9rem 0 .65rem; }
            .features { margin-top: 1.15rem; gap: .62rem; }
            .features li { padding: .72rem .92rem; }
            .brand-trust { margin-top: 1rem; }
            .page-foot { padding: .4rem 1.5rem .8rem; }
        }
        @media (max-width: 959px) {
            .field input { font-size: 16px; }
        }
        @media (max-width: 480px) {
            .login-topbar { padding: .85rem 1rem 0; }
            .login-stage { padding: .95rem 1rem 1rem; }
            .shell { gap: 1.15rem; }
            .mobile-intro h2 { font-size: 1.38rem; }
            .mobile-intro p { font-size: .79rem; }
            .card-frame { padding: 5px; border-radius: 27px; }
            .card { padding: 1.65rem 1.25rem 1.4rem; border-radius: 22px; }
            .logo { margin-bottom: 1.25rem; }
            .logo-lockup { gap: .62rem; padding: .44rem .78rem; }
            .logo-emblems { height: 33px; width: 90px; }
            .logo h1 { font-size: 1.48rem; margin-top: .9rem; }
            .logo p { font-size: .8rem; }
            .btn { padding: .9rem 1rem; }
            .page-foot { padding: .45rem 1rem 1rem; }
            .page-foot-pill { font-size: .69rem; line-height: 1.35; padding: .35rem .75rem; }
        }
        @supports (padding: max(0px)) {
            .login-topbar {
                padding-left: max(1rem, env(safe-area-inset-left));
                padding-right: max(1rem, env(safe-area-inset-right));
                padding-top: max(.85rem, env(safe-area-inset-top));
            }
            .page-foot { padding-bottom: max(1rem, env(safe-area-inset-bottom)); }
        }
        @media (prefers-reduced-motion: reduce) {
            .ocean-bubbles, .cursor-glow, .bg-beam { display: none; }
            *, *::before, *::after { animation: none !important; transition: none !important; }
        }
    </style>
</head>
<body>
    <div class="bg-dots" aria-hidden="true"></div>
    <div class="bg-beam" aria-hidden="true"></div>
    <div class="cursor-glow" id="cursorGlow" aria-hidden="true"></div>
    <div class="ocean-bubbles" id="oceanBubbles" aria-hidden="true"></div>

    <header class="login-topbar">
        <span class="topbar-brand-mini">
            <i class="dot" aria-hidden="true"></i>
            <span>Jurusan Teknologi Informasi</span>
        </span>
        <div class="login-lang" data-lang-dd data-no-translate>
            <button type="button" class="login-lang-btn" data-lang-dd-btn aria-haspopup="menu" aria-expanded="false" aria-label="Pilih bahasa / Choose language">
                <?= icon('globe') ?>
                <span class="lang-code" data-lang-current><?= current_lang() === 'en' ? 'EN' : 'ID' ?></span>
                <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div class="login-lang-pop" data-lang-dd-pop role="menu" hidden>
                <div class="login-lang-head">Pilih Bahasa / Language</div>
                <button type="button" class="login-lang-opt<?= current_lang() === 'id' ? ' is-active' : '' ?>" role="menuitemradio" aria-checked="<?= current_lang() === 'id' ? 'true' : 'false' ?>" data-lang-set="id">
                    <span class="login-lang-tag">ID</span>
                    <span class="login-lang-txt"><strong>Bahasa Indonesia</strong><small>Indonesia (Default)</small></span>
                    <svg class="login-lang-ck" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                </button>
                <button type="button" class="login-lang-opt<?= current_lang() === 'en' ? ' is-active' : '' ?>" role="menuitemradio" aria-checked="<?= current_lang() === 'en' ? 'true' : 'false' ?>" data-lang-set="en">
                    <span class="login-lang-tag">EN</span>
                    <span class="login-lang-txt"><strong>English</strong><small>Bahasa Inggris</small></span>
                    <svg class="login-lang-ck" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                </button>
            </div>
        </div>
    </header>

    <div class="login-stage">
        <main class="shell">
            <!-- Intro ringkas khusus layar mobile / tablet -->
            <div class="mobile-intro">
                <h2>Temukan proyek,<br><span>klaim yang kamu incar.</span></h2>
                <p>Jelajahi karya mahasiswa TIF &amp; amankan proyek semestermu.</p>
            </div>

            <!-- Panel brand: tampil di desktop -->
            <section class="brand" aria-hidden="false">
                <span class="tag"><i class="tag-dot" aria-hidden="true"></i> <?= icon('graduation') ?> Jurusan Teknologi Informasi</span>
                <h2>Temukan proyek,<br><span class="accent-txt">klaim yang kamu incar.</span></h2>
                <p>TIF Hub memudahkan kamu menjelajahi proyek mahasiswa TIF Politeknik Negeri Jember dari PSDKU Nganjuk dan mengklaim proyek untuk semester kamu.</p>
                <ul class="features">
                    <li>
                        <div class="ico-box">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                        </div>
                        <div class="f-copy">
                            <b>Jelajahi proyek</b>
                            <span>Cari lewat kata kunci, lalu saring berdasarkan kategori, semester, atau teknologi. Simpan favoritmu ke wishlist.</span>
                        </div>
                        <span class="f-num" aria-hidden="true">01</span>
                    </li>
                    <li>
                        <div class="ico-box">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </div>
                        <div class="f-copy">
                            <b>Klaim proyek semestermu</b>
                            <span>Saat jadwal klaim dibuka, pilih satu proyek yang masih tersedia dan dapatkan tiket digitalnya.</span>
                        </div>
                        <span class="f-num" aria-hidden="true">02</span>
                    </li>
                    <li>
                        <div class="ico-box">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </div>
                        <div class="f-copy">
                            <b>Lihat karya secara lengkap</b>
                            <span>Buka detail proyek beserta foto, teknologi, anggota kelompok, serta link GitHub dan demo-nya.</span>
                        </div>
                        <span class="f-num" aria-hidden="true">03</span>
                    </li>
                </ul>
                <div class="brand-trust" aria-hidden="true">
                    <span class="trust-pill"><?= icon('zap') ?> Project War Real-time</span>
                    <span class="trust-pill"><?= icon('ticket') ?> Tiket Klaim Digital</span>
                    <span class="trust-pill"><?= icon('shield') ?> Terintegrasi Akun Kampus</span>
                </div>
            </section>

            <!-- Kartu login berbingkai kaca -->
            <div class="card-frame">
                <section class="card" aria-labelledby="judul">
                    <div class="logo">
                        <div class="logo-lockup" data-no-translate>
                            <img src="<?= asset('images/logo-jti.png') ?>" alt="Logo Jurusan Teknologi Informasi Politeknik Negeri Jember" class="logo-jti-img">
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
                            <div class="label-row">
                                <label for="email">Email atau NIM</label>
                                <span class="id-mode" id="idMode" aria-live="polite"></span>
                            </div>
                            <div class="field">
                                <svg class="lead" id="idIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m22 7-10 6L2 7"/></svg>
                                <input type="text" id="email" name="email" value="<?= e($oldEmail) ?>"
                                       placeholder="nama@email.com atau NIM" autocomplete="username"
                                       inputmode="email" autocapitalize="none" autocorrect="off" spellcheck="false" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="label-row">
                                <label for="password">Password</label>
                            </div>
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
                            <svg class="btn-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </button>
                    </form>

                    <div class="card-foot-note">
                        <span class="card-foot-label">Mendukung akses akun resmi</span>
                        <div class="role-badges">
                            <span class="role-badge"><?= icon('user') ?> Mahasiswa (Email / NIM)</span>
                            <span class="role-badge"><?= icon('shield') ?> Administrator</span>
                        </div>
                    </div>

                    <?php $loginMobileApp = \App\Helpers\MobileRelease::info(); ?>
                    <div class="login-app-dl">
                        <img src="<?= asset('images/app-icon.png') ?>" alt="TIF Hub Android" width="38" height="38">
                        <div class="login-app-dl-txt">
                            <strong>Aplikasi Android TIF Hub</strong>
                            <small>v<?= e($loginMobileApp['latest_version']) ?><?= !empty($loginMobileApp['file_size_label']) ? ' · ' . e($loginMobileApp['file_size_label']) : ' · Akses praktis di HP' ?></small>
                        </div>
                        <?php if (!empty($loginMobileApp['is_available'])): ?>
                            <a href="<?= e($loginMobileApp['public_download_route']) ?>" class="login-app-dl-btn">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                <span>Unduh APK</span>
                            </a>
                        <?php else: ?>
                            <span class="login-app-dl-btn is-soon">Segera Hadir</span>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <footer class="page-foot">
        <span class="page-foot-pill">COS · Project · © 2026 · TIF Hub Jurusan Teknologi Informasi</span>
    </footer>

    <script src="<?= asset('js/i18n.js') ?>"></script>
    <script nonce="<?= e(csp_nonce()) ?>">
    (function () {
        'use strict';

        function tr(idText) {
            return (window.TifI18n && window.TifI18n.translateString)
                ? window.TifI18n.translateString(idText)
                : idText;
        }

        // Efek gelembung laut halus, cahaya kursor, & sorotan kartu fitur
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
                    var gx = 0, gy = 0, rafGlow = 0;
                    document.addEventListener('pointermove', function (e) {
                        gx = e.clientX; gy = e.clientY;
                        if (rafGlow) return;
                        rafGlow = requestAnimationFrame(function () {
                            rafGlow = 0;
                            glow.classList.add('on');
                            glow.style.transform = 'translate3d(' + gx + 'px,' + gy + 'px,0)';
                        });
                    }, { passive: true });
                    document.documentElement.addEventListener('mouseleave', function () { glow.classList.remove('on'); });
                }
                document.querySelectorAll('.features li').forEach(function (item) {
                    item.addEventListener('pointermove', function (e) {
                        var r = item.getBoundingClientRect();
                        item.style.setProperty('--mx', (e.clientX - r.left).toFixed(1) + 'px');
                        item.style.setProperty('--my', (e.clientY - r.top).toFixed(1) + 'px');
                    }, { passive: true });
                });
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

        // Deteksi email vs NIM: ganti ikon & badge mode tanpa menggeser layout
        var idIcon = document.getElementById('idIcon');
        var idMode = document.getElementById('idMode');
        var ICON_MAIL = '<rect x="2" y="4" width="20" height="16" rx="3"/><path d="m22 7-10 6L2 7"/>';
        var ICON_NIM  = '<path d="M16 10h2M16 14h2M6.17 15a3 3 0 0 1 5.66 0"/><circle cx="9" cy="11" r="2"/><rect x="2" y="5" width="20" height="14" rx="3"/>';
        var curMode = '';
        function paintMode(force) {
            var v = email.value.trim();
            var m = v === ''
                ? ''
                : (v.indexOf('@') > -1
                    ? 'email'
                    : (/^[a-zA-Z]?\d{3,}[a-zA-Z0-9-]*$/.test(v) ? 'nim' : ''));
            if (!force && m === curMode) return;
            curMode = m;
            idIcon.innerHTML = (m === 'nim') ? ICON_NIM : ICON_MAIL;
            idMode.textContent = m === 'nim' ? tr('Masuk menggunakan NIM') : (m === 'email' ? tr('Masuk menggunakan email') : '');
            idMode.classList.toggle('show', m !== '');
        }
        email.addEventListener('input', function () { paintMode(false); });
        paintMode(true);

        // Tampilkan / sembunyikan password
        toggle.addEventListener('click', function () {
            var show = pw.type === 'password';
            pw.type = show ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
            toggle.setAttribute('aria-label', tr(show ? 'Sembunyikan password' : 'Tampilkan password'));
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
        function reset() {
            btn.disabled = false;
            btn.classList.remove('loading');
            label.textContent = tr('Masuk');
        }
        form.addEventListener('submit', function (e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                form.reportValidity();
                return;
            }
            btn.disabled = true;
            btn.classList.add('loading');
            label.textContent = tr('Memproses…');
        });
        window.addEventListener('pageshow', reset);
        window.addEventListener('tif:langchange', function () {
            paintMode(true);
            if (!btn.classList.contains('loading')) label.textContent = tr('Masuk');
            toggle.setAttribute('aria-label', tr(pw.type === 'text' ? 'Sembunyikan password' : 'Tampilkan password'));
        });
    })();
    </script>
</body>
</html>
