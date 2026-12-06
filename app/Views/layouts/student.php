<?php $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'; ?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= e($title ?? 'TIF Hub') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/animations.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/responsive-fixes.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/student-ux.css') ?>">
    <script nonce="<?= e(csp_nonce()) ?>">(function(){var r=window.matchMedia&&matchMedia('(prefers-reduced-motion:reduce)').matches;if(!r&&'IntersectionObserver'in window){var d=document.documentElement;d.classList.add('anim');window.addEventListener('pagereveal',function(e){if(e&&e.viewTransition){d.classList.add('vt-active');e.viewTransition.finished.finally(function(){d.classList.remove('vt-active');});}});setTimeout(function(){if(!window.__tifAnimBooted)d.classList.remove('anim');},3000);try{if(sessionStorage.getItem('tif_nav_chrome'))d.classList.add('chrome-ready');else sessionStorage.setItem('tif_nav_chrome','1');if(sessionStorage.getItem('tif_pt')){d.classList.add('pt-in');sessionStorage.removeItem('tif_pt');}}catch(e){}}})();</script>
</head>
<body style="display:flex;flex-direction:column;">
<div class="stu-aurora" aria-hidden="true"><span></span><span></span></div>
<nav class="navbar" id="site-nav" aria-label="Navigasi utama">
    <a href="/" class="brand" aria-label="TIF Hub - Beranda">
        <img src="<?= asset('images/logo-jti.png') ?>" alt="Logo JTI">
        <div class="brand-text">
            TIF Hub
            <span>Jurusan Teknologi Informasi</span>
        </div>
    </a>

    <div class="nav-right">
        <div class="nav-links" id="nav-menu">
            <a href="/" class="<?= $uri === '/' ? 'active' : '' ?>"><?= icon('home', 'nav-ico') ?><span>Beranda</span></a>
            <a href="/projects" class="<?= str_starts_with($uri, '/projects') ? 'active' : '' ?>"><?= icon('folder', 'nav-ico') ?><span>Proyek</span></a>
            <a href="/wishlists" class="<?= str_starts_with($uri, '/wishlists') ? 'active' : '' ?>"><?= icon('bookmark', 'nav-ico') ?><span>Wishlist</span></a>
            <a href="/profile" class="<?= str_starts_with($uri, '/profile') ? 'active' : '' ?>"><?= icon('user', 'nav-ico') ?><span>Profil</span></a>

            <div class="user-chip">
                <?php if (!empty($user['avatar'])): ?>
                <a href="/profile" class="user-avatar-link" aria-label="Profil saya"><img class="avatar" style="object-fit:cover;" src="<?= e(\App\Helpers\ImageUploader::avatarUrl($user['avatar'])) ?>" alt="Foto <?= e($user['name'] ?? '') ?>"></a>
                <?php else: ?>
                <span class="avatar"><?= e(initials($user['name'] ?? '')) ?></span>
                <?php endif; ?>
                <span class="user-meta">
                    <span class="user-name"><?= e($user['name'] ?? '') ?></span>
                    <small class="user-role">Mahasiswa</small>
                </span>
                <a href="/logout" class="btn btn-sm btn-outline user-logout" aria-label="Keluar dari akun"><?= icon('log-out', 'nav-ico') ?><span>Keluar</span></a>
            </div>
        </div>

        <div class="lang-dd" data-lang-dd data-no-translate>
            <button type="button" class="lang-dd-btn" data-lang-dd-btn aria-haspopup="menu" aria-expanded="false" aria-label="Pilih bahasa / Choose language" title="Pilih bahasa / Choose language">
                <?= icon('globe', 'lang-ico') ?>
                <span class="lang-code" data-lang-current><?= current_lang() === 'en' ? 'EN' : 'ID' ?></span>
                <svg class="lang-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div class="lang-dd-pop" data-lang-dd-pop role="menu" hidden>
                <div class="lang-dd-head">Pilih Bahasa / Language</div>
                <button type="button" class="lang-opt<?= current_lang() === 'id' ? ' is-active' : '' ?>" role="menuitemradio" aria-checked="<?= current_lang() === 'id' ? 'true' : 'false' ?>" data-lang-set="id">
                    <span class="lang-tag">ID</span>
                    <span class="lang-opt-txt"><strong>Bahasa Indonesia</strong><small>Indonesia (Default)</small></span>
                    <svg class="lang-ck" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                </button>
                <button type="button" class="lang-opt<?= current_lang() === 'en' ? ' is-active' : '' ?>" role="menuitemradio" aria-checked="<?= current_lang() === 'en' ? 'true' : 'false' ?>" data-lang-set="en">
                    <span class="lang-tag">EN</span>
                    <span class="lang-opt-txt"><strong>English</strong><small>Bahasa Inggris</small></span>
                    <svg class="lang-ck" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                </button>
            </div>
        </div>

        <div class="nav-notifications" id="notif-wrapper" data-csrf="<?= e(\App\Core\Session::getCsrfToken()) ?>" style="position:relative;">
            <button type="button" id="notif-bell" class="btn-icon" aria-label="Notifikasi" aria-expanded="false">
                <?= icon('bell') ?>
                <span id="notif-badge" class="notif-badge" style="display:none;">0</span>
            </button>
            <div id="notif-dropdown" class="notif-dropdown" hidden>
                <div class="notif-header">
                    <span>Notifikasi</span>
                    <div class="notif-header-actions">
                        <form method="POST" action="/notifications/read-all">
                            <input type="hidden" name="_token" value="<?= e(\App\Core\Session::getCsrfToken()) ?>">
                            <button type="submit" class="notif-mark-all">Tandai dibaca</button>
                        </form>
                        <a href="/notifications">Lihat Semua</a>
                    </div>
                </div>
                <div id="notif-list"></div>
            </div>
        </div>

        <button type="button" class="nav-toggle" id="nav-toggle" aria-label="Buka menu" aria-expanded="false" aria-controls="nav-menu">
            <span></span><span></span><span></span>
        </button>
    </div>
</nav>
<div class="nav-backdrop" id="nav-backdrop" aria-hidden="true"></div>
<main class="container" style="flex:1;width:100%;">
    <?php include __DIR__ . '/../partials/flash_toasts.php'; ?>
    <?= $content ?? '' ?>
</main>
<footer class="site-footer">
    <img src="<?= asset('images/logo-jti.png') ?>" alt="JTI">
    <p><span class="site-foot-pill">COS · Project · © 2026 · TIF Hub Jurusan Teknologi Informasi</span></p>
</footer>
<?php include __DIR__ . '/../partials/logout_modal.php'; ?>
<?php include __DIR__ . '/../partials/confirm_modal.php'; ?>
<script src="<?= asset('js/i18n.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<script src="<?= asset('js/animations.js') ?>"></script>
</body>
</html>