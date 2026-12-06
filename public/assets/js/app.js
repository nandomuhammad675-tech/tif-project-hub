/* TIF Hub — UI scripts (vanilla JS) */
(function () {
    'use strict';

    /* ---------- Admin sidebar (mobile) ---------- */
    var sb = document.getElementById('sidebar');
    var ov = document.getElementById('sidebarOverlay');
    var tg = document.getElementById('sidebarToggle');
    var sbClose = document.getElementById('sidebarClose');
    function toggleSidebar(open) {
        if (!sb) return;
        sb.classList.toggle('open', open);
        if (ov) ov.classList.toggle('open', open);
        if (tg) tg.setAttribute('aria-expanded', String(open));
        document.body.style.overflow = open ? 'hidden' : '';
    }
    if (tg) tg.addEventListener('click', function () { toggleSidebar(!sb.classList.contains('open')); });
    if (sbClose) sbClose.addEventListener('click', function () { toggleSidebar(false); });
    if (ov) ov.addEventListener('click', function () { toggleSidebar(false); });
    if (sb) {
        sb.addEventListener('click', function (e) {
            if (window.innerWidth <= 900 && e.target.closest('.side-nav a')) toggleSidebar(false);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && sb.classList.contains('open')) toggleSidebar(false);
        });
        window.addEventListener('resize', function () {
            if (window.innerWidth > 900 && sb.classList.contains('open')) toggleSidebar(false);
        });
    }

    /* ---------- Navbar mahasiswa (menu hamburger di HP/tablet) ---------- */
    var siteNav = document.getElementById('site-nav');
    var navToggle = document.getElementById('nav-toggle');
    var navBackdrop = document.getElementById('nav-backdrop');
    function setNav(open) {
        if (!siteNav || !navToggle) return;
        siteNav.classList.toggle('nav-open', open);
        navToggle.setAttribute('aria-expanded', String(open));
        navToggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
        if (navBackdrop) navBackdrop.classList.toggle('show', open);
        if (open) {
            // Tutup dropdown notifikasi agar tidak menumpuk dengan menu
            var nd = document.getElementById('notif-dropdown');
            var nb = document.getElementById('notif-bell');
            if (nd) nd.hidden = true;
            if (nb) nb.setAttribute('aria-expanded', 'false');
        }
    }
    if (siteNav && navToggle) {
        navToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            setNav(!siteNav.classList.contains('nav-open'));
        });
        if (navBackdrop) navBackdrop.addEventListener('click', function () { setNav(false); });
        siteNav.querySelectorAll('.nav-links a').forEach(function (a) {
            a.addEventListener('click', function () { setNav(false); });
        });
        var navBell = document.getElementById('notif-bell');
        if (navBell) navBell.addEventListener('click', function () { setNav(false); });
        document.addEventListener('click', function (e) {
            if (siteNav.classList.contains('nav-open') && !siteNav.contains(e.target)) setNav(false);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && siteNav.classList.contains('nav-open')) {
                setNav(false);
                navToggle.focus();
            }
        });
        window.addEventListener('resize', function () {
            if (window.innerWidth > 1200) setNav(false);
        });
    }

    /* Progress bar & count-up sekarang ditangani animations.js */

    /* ---------- Gallery + lightbox (halaman detail proyek) ---------- */
    var gal = document.querySelector('[data-gallery]');
    if (gal) {
        var imgs = JSON.parse(gal.dataset.gallery || '[]');
        var idx = 0;
        var main = gal.querySelector('.gallery-main img');
        var thumbs = gal.querySelectorAll('.gallery-thumbs button');
        var lb = document.getElementById('lightbox');
        var lbImg = lb ? lb.querySelector('img') : null;
        var lbCount = lb ? lb.querySelector('.lb-counter') : null;

        function show(i) {
            idx = (i + imgs.length) % imgs.length;
            if (main) { main.src = imgs[idx]; swap(main); }
            thumbs.forEach(function (b, n) { b.classList.toggle('active', n === idx); });
            if (lb && lb.classList.contains('open')) { lbImg.src = imgs[idx]; swap(lbImg); lbCount.textContent = (idx + 1) + ' / ' + imgs.length; }
        }
        // Efek fade + zoom halus tiap ganti foto
        function swap(img) { img.classList.remove('swap'); void img.offsetWidth; img.classList.add('swap'); }
        thumbs.forEach(function (b, n) { b.addEventListener('click', function () { show(n); }); });
        function openLb() { if (!lb || !imgs.length) return; lb.classList.add('open'); lbImg.src = imgs[idx]; swap(lbImg); lbCount.textContent = (idx + 1) + ' / ' + imgs.length; document.body.style.overflow = 'hidden'; }
        function closeLb() { if (!lb) return; lb.classList.remove('open'); document.body.style.overflow = ''; }
        var mainBox = gal.querySelector('.gallery-main');
        if (mainBox && imgs.length) mainBox.addEventListener('click', openLb);
        if (lb) {
            lb.querySelector('.lb-close').addEventListener('click', closeLb);
            lb.querySelector('.lb-prev').addEventListener('click', function (e) { e.stopPropagation(); show(idx - 1); });
            lb.querySelector('.lb-next').addEventListener('click', function (e) { e.stopPropagation(); show(idx + 1); });
            lb.addEventListener('click', function (e) { if (e.target === lb) closeLb(); });
            document.addEventListener('keydown', function (e) {
                if (!lb.classList.contains('open')) return;
                if (e.key === 'Escape') closeLb();
                if (e.key === 'ArrowLeft') show(idx - 1);
                if (e.key === 'ArrowRight') show(idx + 1);
            });
            if (imgs.length < 2) lb.querySelectorAll('.lb-prev,.lb-next').forEach(function (b) { b.style.display = 'none'; });
        }
    }

    /* ---------- Notifikasi ---------- */
    var notifWrapper = document.getElementById('notif-wrapper');
    if (notifWrapper) {
        var bell = document.getElementById('notif-bell');
        var badge = document.getElementById('notif-badge');
        var dropdown = document.getElementById('notif-dropdown');
        var list = document.getElementById('notif-list');
        var csrfToken = notifWrapper.getAttribute('data-csrf') || '';

        function localNotificationUrl(value) {
            try {
                var parsed = new URL(value || '/notifications', window.location.origin);
                return parsed.origin === window.location.origin
                    ? parsed.pathname + parsed.search + parsed.hash
                    : '/notifications';
            } catch (error) {
                return '/notifications';
            }
        }

        // Ikon statis (aman untuk innerHTML) + warna menurut jenis notifikasi
        var NI = {
            bell: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>',
            check: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>',
            users: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
            alert: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4M12 17h.01"/></svg>',
            zap: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 2 3 14h9l-1 8 10-12h-9z"/></svg>',
            calendar: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/></svg>',
            box: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>',
            bookmark: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21 12 16 5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>',
            shield: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>',
            lock: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
            close: '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>'
        };
        function notifMeta(type) {
            switch (type) {
                case 'war_started':              return { icon: NI.zap,      tone: 'war' };
                case 'war_scheduled':            return { icon: NI.calendar, tone: 'info' };
                case 'war_closed':               return { icon: NI.lock,     tone: 'warn' };
                case 'project_published':        return { icon: NI.box,      tone: 'info' };
                case 'wishlist_project_claimed': return { icon: NI.bookmark, tone: 'warn' };
                case 'integrity_published':      return { icon: NI.shield,   tone: 'info' };
                case 'violation_approved':       return { icon: NI.alert,    tone: 'danger' };
                case 'violation_rejected':       return { icon: NI.shield,   tone: 'success' };
                case 'claim_success':            return { icon: NI.check,    tone: 'success' };
                case 'group_member_added':       return { icon: NI.users,    tone: 'success' };
                case 'group_invite':             return { icon: NI.users,    tone: 'info' };
                case 'group_invite_rejected':
                case 'group_invite_cancelled':   return { icon: NI.alert,    tone: 'warn' };
                case 'group_member_removed':     return { icon: NI.alert,    tone: 'danger' };
                default:                         return { icon: NI.bell,     tone: 'info' };
            }
        }

        // Toast notifikasi live di halaman mahasiswa (tidak tampil di admin karena #notif-wrapper hanya di layout mahasiswa)
        var SEEN_KEY = 'tif_seen_notif_ids';
        var initialFetchDone = false;
        function loadSeenIds() {
            try {
                var raw = sessionStorage.getItem(SEEN_KEY);
                var arr = raw ? JSON.parse(raw) : [];
                return Array.isArray(arr) ? arr : [];
            } catch (e) { return []; }
        }
        function saveSeenIds(ids) {
            try { sessionStorage.setItem(SEEN_KEY, JSON.stringify(ids.slice(-60))); } catch (e) {}
        }
        function markNotifReadAndGo(notification) {
            fetch('/notifications/' + encodeURIComponent(notification.id) + '/read', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': csrfToken
                }
            })
                .then(function (response) {
                    if (!response.ok) throw new Error('Gagal menandai notifikasi dibaca.');
                    return response.json();
                })
                .then(function (result) {
                    if (result && typeof result.unread_count !== 'undefined') {
                        updateNotificationBadge(result.unread_count);
                    }
                    window.location.assign(localNotificationUrl((result && result.redirect_url) || notification.url));
                })
                .catch(function () {
                    window.location.assign(localNotificationUrl(notification.url));
                });
        }
        function getLiveStack() {
            var stack = document.getElementById('live-notif-stack');
            if (!stack) {
                stack = document.createElement('div');
                stack.id = 'live-notif-stack';
                stack.className = 'live-notif-stack';
                stack.setAttribute('aria-live', 'polite');
                document.body.appendChild(stack);
            }
            return stack;
        }
        function showLiveNotifToast(notification) {
            var meta = notifMeta(notification.type);
            var stack = getLiveStack();
            var el = document.createElement('div');
            el.className = 'live-notif tone-' + meta.tone;
            el.setAttribute('role', 'status');

            var ico = document.createElement('span');
            ico.className = 'ln-ico';
            ico.innerHTML = meta.icon;

            var body = document.createElement('div');
            body.className = 'ln-body';
            var title = document.createElement('strong');
            title.className = 'ln-title';
            title.textContent = notification.title || 'Notifikasi Baru';
            var msg = document.createElement('p');
            msg.className = 'ln-msg';
            msg.textContent = notification.message || '';
            var cta = document.createElement('span');
            cta.className = 'ln-cta';
            cta.textContent = notification.type === 'war_started' ? 'Ikut Project War →' : 'Lihat detail →';
            body.appendChild(title);
            if (notification.message) body.appendChild(msg);
            body.appendChild(cta);

            var closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'ln-close';
            closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
            closeBtn.innerHTML = NI.close;

            var bar = document.createElement('span');
            bar.className = 'ln-bar';

            el.appendChild(ico);
            el.appendChild(body);
            el.appendChild(closeBtn);
            el.appendChild(bar);

            var timer = null;
            var rem = 8000;
            var started = Date.now();
            function dismiss() {
                if (el.classList.contains('is-leaving')) return;
                clearTimeout(timer);
                el.classList.add('is-leaving');
                setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 250);
            }
            function startTimer() {
                started = Date.now();
                timer = setTimeout(dismiss, rem);
            }
            el.addEventListener('mouseenter', function () { clearTimeout(timer); rem -= (Date.now() - started); });
            el.addEventListener('mouseleave', function () { if (rem > 200) startTimer(); else dismiss(); });
            closeBtn.addEventListener('click', function (e) { e.stopPropagation(); dismiss(); });
            el.addEventListener('click', function () {
                dismiss();
                markNotifReadAndGo(notification);
            });

            stack.appendChild(el);
            startTimer();
        }
        function handleLiveToasts(notifications) {
            if (!Array.isArray(notifications) || !notifications.length) {
                initialFetchDone = true;
                return;
            }
            var seen = loadSeenIds();
            var seenMap = {};
            seen.forEach(function (id) { seenMap[String(id)] = true; });

            var unseenUnread = notifications.filter(function (n) {
                return !Number(n.is_read) && !seenMap[String(n.id)];
            });

            if (unseenUnread.length) {
                // Saat buka tab pertama kali, tampilkan maks 1 toast (prioritaskan Project War);
                // saat polling berjalan dan ada kabar baru masuk, tampilkan hingga 2 toast.
                var toShow = [];
                if (!initialFetchDone) {
                    var warItem = unseenUnread.find(function (n) { return n.type === 'war_started'; });
                    toShow = [warItem || unseenUnread[0]];
                } else {
                    toShow = unseenUnread.slice(0, 2);
                }

                // Hindari toast di halaman /notifications agar tidak duplikat dengan daftar utama
                if (window.location.pathname !== '/notifications') {
                    toShow.forEach(showLiveNotifToast);
                    bell.classList.remove('has-new');
                    void bell.offsetWidth;
                    bell.classList.add('has-new');
                }
            }

            notifications.forEach(function (n) {
                if (!seenMap[String(n.id)]) {
                    seen.push(n.id);
                    seenMap[String(n.id)] = true;
                }
            });
            saveSeenIds(seen);
            initialFetchDone = true;
        }

        var notifHeadLabel = dropdown ? dropdown.querySelector('.notif-header > span') : null;

        function updateNotificationBadge(count) {
            var unread = Math.max(0, Number(count) || 0);
            if (unread > 0) {
                badge.textContent = unread > 99 ? '99+' : String(unread);
                badge.style.display = 'block';
                bell.setAttribute('aria-label', 'Notifikasi, ' + unread + ' belum dibaca');
            } else {
                badge.style.display = 'none';
                bell.setAttribute('aria-label', 'Notifikasi');
            }
            if (notifHeadLabel) {
                notifHeadLabel.textContent = 'Notifikasi';
                if (unread > 0) {
                    var pill = document.createElement('span');
                    pill.className = 'notif-count';
                    pill.textContent = unread > 99 ? '99+' : String(unread);
                    notifHeadLabel.appendChild(pill);
                }
            }
        }

        function notifState(icon, title, hint, retry) {
            var box = document.createElement('div');
            box.className = 'notif-state';
            var ico = document.createElement('span');
            ico.className = 'ns-ico';
            ico.innerHTML = icon;
            var t = document.createElement('strong');
            t.textContent = title;
            box.appendChild(ico);
            box.appendChild(t);
            if (hint) {
                var h = document.createElement('p');
                h.textContent = hint;
                box.appendChild(h);
            }
            if (retry) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'ns-retry';
                btn.textContent = 'Coba lagi';
                btn.addEventListener('click', function () { fetchNotifications(true); });
                box.appendChild(btn);
            }
            return box;
        }

        function notifSkeleton() {
            var wrap = document.createElement('div');
            wrap.className = 'notif-skel';
            wrap.setAttribute('aria-hidden', 'true');
            for (var i = 0; i < 3; i++) {
                var row = document.createElement('div');
                row.className = 'ns-row';
                row.innerHTML = '<i class="ns-c"></i><span><i class="ns-l"></i><i class="ns-l s"></i></span>';
                wrap.appendChild(row);
            }
            return wrap;
        }

        function fetchNotifications(showLoading) {
            if (showLoading === true && !list.children.length) {
                list.replaceChildren(notifSkeleton());
            }
            fetch('/notifications/fetch', {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(function (response) {
                    if (!response.ok) throw new Error('Gagal mengambil notifikasi.');
                    return response.json();
                })
                .then(function (data) {
                    updateNotificationBadge(data.unread_count);
                    handleLiveToasts(data.notifications);
                    list.replaceChildren();
                    if (!Array.isArray(data.notifications) || data.notifications.length === 0) {
                        list.appendChild(notifState(NI.bell, 'Belum ada notifikasi',
                            'Kabar Project War, proyek baru, klaim, dan kelompokmu akan muncul di sini.'));
                        return;
                    }

                    data.notifications.forEach(function (notification) {
                        var meta = notifMeta(notification.type);
                        var unreadItem = !Number(notification.is_read);

                        var item = document.createElement('a');
                        item.href = localNotificationUrl(notification.url);
                        item.className = 'notif-item' + (unreadItem ? ' unread' : '');

                        var ico = document.createElement('span');
                        ico.className = 'ni-ico tone-' + meta.tone;
                        ico.innerHTML = meta.icon;

                        var body = document.createElement('span');
                        body.className = 'ni-body';
                        var title = document.createElement('strong');
                        title.textContent = notification.title || 'Notifikasi';
                        var message = document.createElement('p');
                        message.textContent = notification.message || '';
                        var time = document.createElement('small');
                        time.textContent = notification.created_at_formatted || '';
                        body.appendChild(title);
                        if (notification.message) body.appendChild(message);
                        body.appendChild(time);

                        item.appendChild(ico);
                        item.appendChild(body);
                        if (unreadItem) {
                            var dot = document.createElement('i');
                            dot.className = 'ni-dot';
                            dot.setAttribute('aria-label', 'Belum dibaca');
                            item.appendChild(dot);
                        }

                        if (unreadItem) {
                            item.addEventListener('click', function (event) {
                                event.preventDefault();
                                fetch('/notifications/' + encodeURIComponent(notification.id) + '/read', {
                                    method: 'POST',
                                    credentials: 'same-origin',
                                    headers: {
                                        'X-Requested-With': 'XMLHttpRequest',
                                        'X-CSRF-Token': csrfToken
                                    }
                                })
                                    .then(function (response) {
                                        if (!response.ok) throw new Error('Notifikasi tidak dapat ditandai dibaca.');
                                        return response.json();
                                    })
                                    .then(function (result) {
                                        if (!result.success) throw new Error(result.message || 'Gagal memperbarui notifikasi.');
                                        updateNotificationBadge(result.unread_count);
                                        window.location.assign(localNotificationUrl(result.redirect_url || notification.url));
                                    })
                                    .catch(function (error) {
                                        console.error(error);
                                        fetchNotifications();
                                    });
                            });
                        }
                        list.appendChild(item);
                    });
                })
                .catch(function (error) {
                    console.error(error);
                    if (dropdown && !dropdown.hidden) {
                        list.replaceChildren(notifState(NI.alert, 'Notifikasi belum bisa dimuat',
                            'Periksa koneksi internetmu, lalu coba lagi.', true));
                    }
                });
        }

        function closeNotifDropdown() {
            if (!dropdown.hidden) {
                dropdown.hidden = true;
                bell.setAttribute('aria-expanded', 'false');
            }
        }

        bell.addEventListener('click', function () {
            dropdown.hidden = !dropdown.hidden;
            bell.setAttribute('aria-expanded', String(!dropdown.hidden));
            if (!dropdown.hidden) fetchNotifications(true);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !dropdown.hidden) {
                closeNotifDropdown();
                bell.focus();
            }
        });

        document.addEventListener('click', function (event) {
            if (!notifWrapper.contains(event.target)) {
                dropdown.hidden = true;
                bell.setAttribute('aria-expanded', 'false');
            }
        });

        // Polling notifikasi setiap 30 detik & saat kembali ke tab
        window.setInterval(function () {
            if (!document.hidden) fetchNotifications(false);
        }, 30000);
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) fetchNotifications(false);
        });
        fetchNotifications(false);
    }

    /* ---------- Admin: foto proyek ---------- */
    var dz = document.getElementById('dropzone');
    if (!dz) return;

    var input = dz.querySelector('input[type=file]');
    var grid = document.getElementById('newImages');
    var note = document.getElementById('uploadNote');
    var form = dz.closest('form');

    // Batas dibaca dari server (lihat form.php) supaya pesan error jelas sebelum upload
    var MAX_FILES = parseInt(dz.dataset.maxCount, 10) || 10;
    var FILE_MAX = parseInt(dz.dataset.maxFile, 10) || 5 * 1048576;
    var POST_MAX = parseInt(dz.dataset.maxPost, 10) || 0; // 0 = tanpa batas
    var OVERHEAD = 300 * 1024;                            // perkiraan field form lain
    var MAX_DIM = 1600, QUALITY = 0.85;
    var ALLOWED = /^image\/(jpeg|png|webp|gif)$/;

    var files = [];   // File[] yang akan dikirim
    var keys = [];    // penanda file asli (cegah duplikat), sejajar dengan files
    var urls = [];    // object URL preview, di-revoke tiap render
    var warn = '';
    var busy = 0;

    function fmt(bytes) { return bytes > 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.round(bytes / 1024) + ' KB'; }
    function total() { return files.reduce(function (n, f) { return n + f.size; }, 0); }
    function hasFiles(e) { return !!(e.dataTransfer && e.dataTransfer.types && Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') > -1); }

    function syncInput() {
        try {
            var dt = new DataTransfer();
            files.forEach(function (f) { dt.items.add(f); });
            input.files = dt.files;
        } catch (err) { /* browser lama: pakai pilihan asli */ }
        render();
    }

    // Kompres di browser: resize maks 1600px. JPG tetap JPG; PNG/WEBP jadi WEBP (transparansi aman).
    // GIF tidak disentuh agar animasinya tetap jalan.
    function compress(file) {
        return new Promise(function (resolve) {
            if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return resolve(file);
            var url = URL.createObjectURL(file);
            var im = new Image();
            im.onload = function () {
                var w = im.naturalWidth, h = im.naturalHeight, r = Math.min(1, MAX_DIM / Math.max(w, h));
                if (r === 1 && file.size < 900 * 1024) { URL.revokeObjectURL(url); return resolve(file); }
                var isJpeg = file.type === 'image/jpeg';
                var c = document.createElement('canvas');
                c.width = Math.round(w * r); c.height = Math.round(h * r);
                var ctx = c.getContext('2d');
                if (isJpeg) { ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height); }
                ctx.drawImage(im, 0, 0, c.width, c.height);
                var outType = isJpeg ? 'image/jpeg' : 'image/webp';
                c.toBlob(function (blob) {
                    URL.revokeObjectURL(url);
                    // Safari belum bisa encode WEBP -> blob.type bukan WEBP; pakai file asli saja
                    if (!blob || blob.type !== outType || blob.size >= file.size) return resolve(file);
                    var ext = isJpeg ? '.jpg' : '.webp';
                    resolve(new File([blob], file.name.replace(/\.\w+$/, '') + ext, { type: outType }));
                }, outType, QUALITY);
            };
            im.onerror = function () { URL.revokeObjectURL(url); resolve(file); };
            im.src = url;
        });
    }

    function render() {
        urls.forEach(function (u) { URL.revokeObjectURL(u); });
        urls = [];
        grid.innerHTML = '';
        files.forEach(function (f, i) {
            var tile = document.createElement('div');
            tile.className = 'img-tile';
            var box = document.createElement('div'); box.className = 'img-box';
            var im = document.createElement('img'); im.alt = f.name;
            var u = URL.createObjectURL(f); urls.push(u); im.src = u;
            box.appendChild(im);
            var bar = document.createElement('div'); bar.className = 'tile-bar';
            var nm = document.createElement('span'); nm.textContent = fmt(f.size);
            bar.appendChild(nm);
            var rm = document.createElement('button'); rm.type = 'button'; rm.className = 'rm-btn'; rm.innerHTML = '&times;'; rm.title = 'Batalkan';
            rm.addEventListener('click', function () { files.splice(i, 1); keys.splice(i, 1); warn = ''; syncInput(); });
            tile.appendChild(box); tile.appendChild(bar); tile.appendChild(rm);
            grid.appendChild(tile);
        });
        var msg = busy ? 'Memproses foto…' : (files.length ? files.length + ' foto baru siap diunggah (' + fmt(total()) + ')' : '');
        if (warn) msg += (msg ? ' · ' : '') + warn;
        if (note) note.textContent = msg;
    }

    function addFiles(list) {
        var rejected = [];
        var arr = Array.prototype.slice.call(list).filter(function (f) {
            if (!ALLOWED.test(f.type)) { rejected.push('"' + f.name + '" bukan JPG/PNG/WEBP/GIF'); return false; }
            return true;
        });

        // Lewati duplikat
        var batch = [];
        arr.forEach(function (f) {
            var k = f.name + '|' + f.size + '|' + f.lastModified;
            if (keys.indexOf(k) > -1 || batch.some(function (b) { return b.key === k; })) return;
            batch.push({ file: f, key: k });
        });

        var slots = MAX_FILES - files.length;
        if (batch.length > slots) {
            rejected.push('maksimal ' + MAX_FILES + ' foto sekali simpan');
            batch = batch.slice(0, Math.max(0, slots));
        }
        if (!batch.length) { warn = rejected.join('; '); render(); return; }

        busy++; warn = ''; render();
        Promise.all(batch.map(function (b) { return compress(b.file); })).then(function (done) {
            done.forEach(function (f, n) {
                if (f.size > FILE_MAX) { rejected.push('"' + batch[n].file.name + '" lebih dari ' + fmt(FILE_MAX)); return; }
                if (POST_MAX && total() + f.size + OVERHEAD > POST_MAX) { rejected.push('"' + batch[n].file.name + '" melewati batas total upload server (' + fmt(POST_MAX) + ')'); return; }
                files.push(f); keys.push(batch[n].key);
            });
            warn = rejected.join('; ');
        }).then(function () { busy--; syncInput(); }, function () { busy--; warn = 'Foto gagal diproses.'; syncInput(); });
    }

    input.addEventListener('change', function () { addFiles(Array.prototype.slice.call(input.files)); });
    ['dragenter', 'dragover'].forEach(function (ev) { dz.addEventListener(ev, function (e) { if (!hasFiles(e)) return; e.preventDefault(); dz.classList.add('drag'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.remove('drag'); }); });
    dz.addEventListener('drop', function (e) { if (hasFiles(e) && e.dataTransfer.files.length) addFiles(e.dataTransfer.files); });

    // Cegah submit selagi foto masih diproses (agar tidak ada foto yang tertinggal)
    if (form) form.addEventListener('submit', function (e) {
        if (busy) { e.preventDefault(); if (window.tifAlert) { tifAlert({ title: 'Foto masih diproses', text: 'Tunggu sebentar sampai foto selesai diproses, lalu simpan lagi.', variant: 'warning' }); } else { alert('Foto masih diproses, tunggu sebentar lalu simpan lagi.'); } }
    });

    /* Foto yang sudah ada: tandai hapus / pilih cover / atur urutan */
    var tiles = Array.prototype.slice.call(document.querySelectorAll('.img-tile[data-existing]'));
    var oldGrid = tiles.length ? tiles[0].parentNode : null;

    tiles.forEach(function (tile) {
        var del = tile.querySelector('input[type=checkbox]');
        var cov = tile.querySelector('input[type=radio]');
        if (del) del.addEventListener('change', function () { tile.classList.toggle('to-delete', del.checked); if (del.checked && cov && cov.checked) cov.checked = false; refreshCover(); });
        if (cov) cov.addEventListener('change', refreshCover);
        var pic = tile.querySelector('img'); if (pic) pic.draggable = false;

        // Tombol geser (juga jalan di HP)
        tile.querySelectorAll('.mv-btn').forEach(function (b) {
            b.addEventListener('click', function () {
                if (!oldGrid) return;
                if (b.dataset.move === '-1') {
                    var prev = tile.previousElementSibling;
                    if (prev) oldGrid.insertBefore(tile, prev);
                } else {
                    var next = tile.nextElementSibling;
                    if (next) oldGrid.insertBefore(next, tile);
                }
            });
        });
    });

    // Seret & lepas untuk mengubah urutan (desktop)
    var dragEl = null;
    tiles.forEach(function (tile) {
        tile.addEventListener('dragstart', function (e) {
            dragEl = tile; tile.classList.add('dragging');
            if (e.dataTransfer) { e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', 'tile'); } catch (err) { /* abaikan */ } }
        });
        tile.addEventListener('dragend', function () {
            tile.classList.remove('dragging');
            tiles.forEach(function (t) { t.classList.remove('drag-over'); });
            dragEl = null;
        });
        tile.addEventListener('dragover', function (e) {
            if (!dragEl || dragEl === tile) return;
            e.preventDefault(); tile.classList.add('drag-over');
        });
        tile.addEventListener('dragleave', function () { tile.classList.remove('drag-over'); });
        tile.addEventListener('drop', function (e) {
            e.preventDefault(); tile.classList.remove('drag-over');
            if (!dragEl || dragEl === tile || !oldGrid) return;
            var kids = Array.prototype.slice.call(oldGrid.children);
            if (kids.indexOf(dragEl) < kids.indexOf(tile)) oldGrid.insertBefore(dragEl, tile.nextSibling);
            else oldGrid.insertBefore(dragEl, tile);
        });
    });

    function refreshCover() {
        tiles.forEach(function (t) {
            var r = t.querySelector('input[type=radio]');
            t.classList.toggle('is-cover', !!(r && r.checked));
        });
    }
    refreshCover();
})();

/* ============================================================
   GLOBAL CUSTOM SELECT DROPDOWN (TifSelect)
   Menggantikan <select> bawaan browser yang kaku dengan dropdown
   modern bergaya TIF Hub di seluruh web Admin & Mahasiswa.
   ============================================================ */
(function () {
    if (window.TifSelect) return;

    var CHEV = '<svg class="tdd-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
    var CK = '<svg class="tdd-ck" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
    var ICONS = {
        calendar: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>',
        filter: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 3H2l8 9.46V19l4 2v-8.54z"/></svg>',
        users: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        tag: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/><path d="M7 7h.01"/></svg>'
    };

    var instances = [];
    var uid = 0;

    function parts(text) {
        var cleaned = String(text || '').replace(/\s+/g, ' ').trim();
        var split = cleaned.split(' — ');
        return { name: split[0] || '', desc: split[1] || '' };
    }

    function shouldSkip(sel) {
        if (!sel || sel.tagName !== 'SELECT') return true;
        if (sel._tdd) return true;
        if (sel.multiple || sel.size > 1) return true;
        if (sel.hasAttribute('data-native-select') || sel.hasAttribute('data-dd')) return true;
        if (sel.classList.contains('dd-native') || sel.classList.contains('cl-native') || sel.classList.contains('cs-native') || sel.classList.contains('tdd-native')) return true;
        if (sel.closest('.dd, .cl-dd, .cs-wrap')) return true;
        return false;
    }

    function closeAll(except) {
        for (var i = 0; i < instances.length; i++) {
            if (instances[i] !== except) instances[i].close(false);
        }
    }

    function enhance(sel) {
        if (shouldSkip(sel)) return sel && sel._tdd ? sel._tdd : null;

        var id = ++uid;
        var isCompact = sel.hasAttribute('data-tdd-compact');
        var minAttr = parseInt(sel.getAttribute('data-tdd-min') || '0', 10) || 0;
        var iconKey = sel.getAttribute('data-tdd-icon') || '';
        var leadSvg = ICONS[iconKey] || '';

        var root = document.createElement('div');
        root.className = 'tdd' + (isCompact ? ' is-compact' : '');
        if (sel.disabled) root.classList.add('is-disabled');

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'tdd-btn';
        btn.setAttribute('aria-haspopup', 'listbox');
        btn.setAttribute('aria-expanded', 'false');
        btn.setAttribute('aria-controls', 'tdd-pop-' + id);
        if (sel.disabled) btn.disabled = true;

        var ariaLabel = sel.getAttribute('aria-label');
        if (ariaLabel) btn.setAttribute('aria-label', ariaLabel);

        var leadSpan = null;
        if (leadSvg) {
            leadSpan = document.createElement('span');
            leadSpan.className = 'tdd-lead';
            leadSpan.innerHTML = leadSvg;
            btn.appendChild(leadSpan);
        }

        var valSpan = document.createElement('span');
        valSpan.className = 'tdd-val';
        btn.appendChild(valSpan);
        btn.insertAdjacentHTML('beforeend', CHEV);

        var pop = document.createElement('ul');
        pop.id = 'tdd-pop-' + id;
        pop.className = 'tdd-pop' + (isCompact ? ' is-compact' : '');
        pop.setAttribute('role', 'listbox');

        var label = sel.id ? document.querySelector('label[for="' + sel.id.replace(/"/g, '\\"') + '"]') : null;
        if (label) {
            if (!label.id) label.id = 'tdd-lbl-' + id;
            pop.setAttribute('aria-labelledby', label.id);
        } else if (ariaLabel) {
            pop.setAttribute('aria-label', ariaLabel);
        }

        sel.parentNode.insertBefore(root, sel);
        root.appendChild(btn);
        root.appendChild(sel);
        document.body.appendChild(pop);

        sel.classList.add('tdd-native');
        sel.tabIndex = -1;
        sel.setAttribute('aria-hidden', 'true');

        var items = [];
        var activeIdx = -1;
        var openState = false;
        var typeBuf = '';
        var typeTimer = null;
        var rebuildQueued = false;

        function getSelectedIndex() {
            return sel.selectedIndex >= 0 ? sel.selectedIndex : 0;
        }

        function setValDisplay(opt) {
            valSpan.textContent = '';
            if (!opt) return;
            var p = parts(opt.textContent);
            valSpan.appendChild(document.createTextNode(p.name));
            if (p.desc && opt.value !== '') {
                var sm = document.createElement('small');
                sm.textContent = p.desc;
                valSpan.appendChild(sm);
            }
        }

        function paint() {
            var idx = getSelectedIndex();
            var opt = sel.options[idx] || null;
            setValDisplay(opt);
            root.classList.toggle('is-empty', !opt || opt.value === '');
            root.classList.toggle('is-disabled', !!sel.disabled);
            btn.disabled = !!sel.disabled;
            for (var i = 0; i < items.length; i++) {
                var isSel = i === idx;
                items[i].classList.toggle('is-sel', isSel);
                items[i].setAttribute('aria-selected', isSel ? 'true' : 'false');
            }
        }

        function rebuild() {
            rebuildQueued = false;
            pop.textContent = '';
            items = [];
            for (var i = 0; i < sel.options.length; i++) {
                var o = sel.options[i];
                var p = parts(o.textContent);
                var li = document.createElement('li');
                li.id = 'tdd-opt-' + id + '-' + i;
                li.className = 'tdd-opt' + (o.value === '' ? ' is-ph' : '') + (o.disabled ? ' is-dis' : '');
                li.setAttribute('role', 'option');
                li.setAttribute('data-idx', String(i));
                li.innerHTML = CK;
                var txt = document.createElement('span');
                txt.className = 'tdd-ot';
                txt.appendChild(document.createTextNode(p.name));
                if (p.desc) {
                    var sm = document.createElement('small');
                    sm.textContent = p.desc;
                    txt.appendChild(sm);
                }
                li.appendChild(txt);
                pop.appendChild(li);
                items.push(li);
            }
            paint();
        }

        function queueRebuild() {
            if (rebuildQueued) return;
            rebuildQueued = true;
            setTimeout(rebuild, 0);
        }

        function setActive(index, shouldScroll) {
            if (!items.length) return;
            var next = Math.max(0, Math.min(items.length - 1, index));
            activeIdx = next;
            for (var i = 0; i < items.length; i++) {
                items[i].classList.toggle('is-act', i === activeIdx);
            }
            pop.setAttribute('aria-activedescendant', items[activeIdx].id);
            if (shouldScroll !== false && items[activeIdx].scrollIntoView) {
                items[activeIdx].scrollIntoView({ block: 'nearest' });
            }
        }

        function place() {
            var r = btn.getBoundingClientRect();
            var vw = window.innerWidth || document.documentElement.clientWidth || 360;
            var vh = window.innerHeight || document.documentElement.clientHeight || 640;
            var margin = 10;

            if (r.width === 0 && r.height === 0) return;

            var maxAllowedW = Math.max(120, vw - margin * 2);
            var targetMin = minAttr || (isCompact ? 76 : (r.width < 185 ? 200 : r.width));
            var width = Math.min(maxAllowedW, Math.max(r.width, targetMin));

            var left = r.left;
            if (left + width > vw - margin) left = Math.max(margin, vw - margin - width);
            if (left < margin) left = margin;

            pop.style.width = Math.round(width) + 'px';
            pop.style.left = Math.round(left) + 'px';

            var maxCap = isCompact ? 220 : 300;
            var spaceBelow = vh - r.bottom - margin;
            var spaceAbove = r.top - margin;
            var estH = Math.min(pop.scrollHeight || maxCap, maxCap);
            var openUp = spaceBelow < Math.min(estH, 180) && spaceAbove > spaceBelow;

            var avail = Math.max(120, (openUp ? spaceAbove : spaceBelow) - 8);
            pop.style.maxHeight = Math.round(Math.min(maxCap, avail)) + 'px';
            pop.classList.toggle('is-up', openUp);

            if (openUp) {
                pop.style.top = 'auto';
                pop.style.bottom = Math.round(vh - r.top + 6) + 'px';
            } else {
                pop.style.bottom = 'auto';
                pop.style.top = Math.round(r.bottom + 6) + 'px';
            }
        }

        function open() {
            if (sel.disabled || openState) return;
            closeAll(api);
            if (items.length !== sel.options.length) rebuild();
            openState = true;
            place();
            root.classList.add('open');
            pop.classList.add('is-open');
            btn.setAttribute('aria-expanded', 'true');
            setActive(getSelectedIndex(), true);
        }

        function close(focusBack) {
            if (!openState) return;
            openState = false;
            root.classList.remove('open');
            pop.classList.remove('is-open');
            btn.setAttribute('aria-expanded', 'false');
            if (focusBack) btn.focus();
        }

        function choose(index) {
            if (index < 0 || index >= sel.options.length) return;
            if (sel.options[index].disabled) return;
            var changed = sel.selectedIndex !== index;
            sel.selectedIndex = index;
            paint();
            close(true);
            if (changed) {
                sel.dispatchEvent(new Event('input', { bubbles: true }));
                sel.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            openState ? close(false) : open();
        });

        btn.addEventListener('keydown', function (e) {
            var k = e.key;
            if (!openState) {
                if (k === 'ArrowDown' || k === 'ArrowUp' || k === 'Enter' || k === ' ') {
                    e.preventDefault();
                    open();
                }
                return;
            }
            if (k === 'ArrowDown') { e.preventDefault(); setActive(activeIdx + 1, true); }
            else if (k === 'ArrowUp') { e.preventDefault(); setActive(activeIdx - 1, true); }
            else if (k === 'Home') { e.preventDefault(); setActive(0, true); }
            else if (k === 'End') { e.preventDefault(); setActive(items.length - 1, true); }
            else if (k === 'Enter' || k === ' ') { e.preventDefault(); choose(activeIdx); }
            else if (k === 'Escape') { e.preventDefault(); e.stopPropagation(); close(true); }
            else if (k === 'Tab') { close(false); }
            else if (k.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
                typeBuf += k.toLowerCase();
                clearTimeout(typeTimer);
                typeTimer = setTimeout(function () { typeBuf = ''; }, 650);
                for (var i = 0; i < sel.options.length; i++) {
                    if (sel.options[i].textContent.trim().toLowerCase().indexOf(typeBuf) === 0) {
                        setActive(i, true);
                        break;
                    }
                }
            }
        });

        pop.addEventListener('pointerdown', function (e) { e.stopPropagation(); });
        pop.addEventListener('mousedown', function (e) { e.stopPropagation(); });
        pop.addEventListener('click', function (e) {
            var li = e.target.closest('.tdd-opt');
            if (!li) return;
            e.stopPropagation();
            choose(parseInt(li.getAttribute('data-idx') || '-1', 10));
        });
        pop.addEventListener('mousemove', function (e) {
            var li = e.target.closest('.tdd-opt');
            if (!li) return;
            var i = parseInt(li.getAttribute('data-idx') || '-1', 10);
            if (i >= 0 && i !== activeIdx) setActive(i, false);
        });

        if (label) {
            label.addEventListener('click', function (e) {
                if (root.contains(e.target)) return;
                e.preventDefault();
                btn.focus();
                openState ? close(false) : open();
            });
        }

        sel.addEventListener('change', paint);
        sel.addEventListener('tif:sync', paint);
        sel.addEventListener('invalid', function () { btn.focus(); open(); });

        if (typeof MutationObserver !== 'undefined') {
            var mo = new MutationObserver(queueRebuild);
            mo.observe(sel, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['disabled', 'selected'] });
        }

        var api = {
            root: root,
            pop: pop,
            open: open,
            close: close,
            sync: paint,
            rebuild: rebuild,
            isOpen: function () { return openState; },
            reposition: function () {
                if (!openState) return;
                var r = btn.getBoundingClientRect();
                var vh = window.innerHeight || document.documentElement.clientHeight || 640;
                if (r.bottom < 0 || r.top > vh) { close(false); return; }
                place();
            }
        };

        sel._tdd = api;
        instances.push(api);
        rebuild();
        return api;
    }

    function enhanceAll(container) {
        var scope = container && container.querySelectorAll ? container : document;
        var selects = scope.querySelectorAll('select');
        for (var i = 0; i < selects.length; i++) enhance(selects[i]);
    }

    function sync(sel) {
        if (sel && sel._tdd) sel._tdd.sync();
    }

    document.addEventListener('pointerdown', function (e) {
        var parentLbl = e.target && e.target.closest ? e.target.closest('label') : null;
        for (var i = 0; i < instances.length; i++) {
            var inst = instances[i];
            if (parentLbl && parentLbl.contains(inst.root)) continue;
            if (inst.isOpen() && !inst.root.contains(e.target) && !inst.pop.contains(e.target)) {
                inst.close(false);
            }
        }
    });

    window.addEventListener('resize', function () {
        for (var i = 0; i < instances.length; i++) instances[i].reposition();
    }, { passive: true });

    window.addEventListener('scroll', function (e) {
        for (var i = 0; i < instances.length; i++) {
            var inst = instances[i];
            if (inst.isOpen() && e.target !== inst.pop && !inst.pop.contains(e.target)) {
                inst.reposition();
            }
        }
    }, true);

    window.addEventListener('pageshow', function () { closeAll(); });
    window.addEventListener('tif:langchange', function () {
        setTimeout(function () {
            for (var i = 0; i < instances.length; i++) instances[i].rebuild();
        }, 20);
    });

    window.TifSelect = {
        enhance: enhance,
        enhanceAll: enhanceAll,
        sync: sync,
        closeAll: closeAll
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { enhanceAll(); });
    } else {
        enhanceAll();
    }
})();

/* Auto-submit filter dropdown tanpa atribut inline onchange="..." (kompatibel CSP nonce ketat) */
(function () {
    document.addEventListener('change', function (e) {
        var el = e.target && e.target.closest ? e.target.closest('select[data-auto-submit]') : null;
        if (!el || !el.form) return;
        if (typeof el.form.requestSubmit === 'function') {
            el.form.requestSubmit();
        } else {
            el.form.submit();
        }
    });
})();
