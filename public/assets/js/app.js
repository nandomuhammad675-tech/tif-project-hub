/* TIF Hub — UI scripts (vanilla JS) */
(function () {
    'use strict';

    /* ---------- Admin sidebar (mobile) ---------- */
    var sb = document.getElementById('sidebar');
    var ov = document.getElementById('sidebarOverlay');
    var tg = document.getElementById('sidebarToggle');
    function toggleSidebar(open) {
        if (!sb) return;
        sb.classList.toggle('open', open);
        if (ov) ov.classList.toggle('open', open);
    }
    if (tg) tg.addEventListener('click', function () { toggleSidebar(!sb.classList.contains('open')); });
    if (ov) ov.addEventListener('click', function () { toggleSidebar(false); });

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
            alert: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4M12 17h.01"/></svg>'
        };
        function notifMeta(type) {
            switch (type) {
                case 'claim_success':          return { icon: NI.check, tone: 'success' };
                case 'group_member_added':     return { icon: NI.users, tone: 'success' };
                case 'group_invite':           return { icon: NI.users, tone: 'info' };
                case 'group_invite_rejected':
                case 'group_invite_cancelled': return { icon: NI.alert, tone: 'warn' };
                case 'group_member_removed':   return { icon: NI.alert, tone: 'danger' };
                default:                       return { icon: NI.bell,  tone: 'info' };
            }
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
                    list.replaceChildren();
                    if (!Array.isArray(data.notifications) || data.notifications.length === 0) {
                        list.appendChild(notifState(NI.bell, 'Belum ada notifikasi',
                            'Kabar soal klaim proyek dan kelompokmu akan muncul di sini.'));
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

        // Polling notifikasi setiap 60 detik.
        window.setInterval(fetchNotifications, 60000);
        fetchNotifications();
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
