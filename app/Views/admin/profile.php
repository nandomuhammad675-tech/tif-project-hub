<?php
/**
 * Halaman Profil Administrator (Halaman 1)
 * Gaya selaras dengan Profil Mahasiswa: kartu identitas kiri (foto + crop instan)
 * dan ringkasan akun serta pintasan pengaturan mudah dipahami di kanan.
 *
 * @var array  $user
 * @var array  $row
 * @var string $csrf
 */
use App\Helpers\ImageUploader;

$avatarUrl = ImageUploader::avatarUrl($row['avatar'] ?? null);
$maxBytes  = ImageUploader::avatarMaxBytes();
$maxMb     = round($maxBytes / 1048576, 1);
$isActive  = ($row['status'] ?? 'active') === 'active';
$updatedAt = $row['updated_at'] ?? ($row['created_at'] ?? null);
?>
<style>
/* =========================================================================
   Halaman Profil Administrator (scoped ke .ap-shell)
   ========================================================================= */
.ap-shell { position: relative; isolation: isolate; }
.ap-bg {
    position: absolute; inset: -24px -20px auto -20px; height: 480px;
    overflow: hidden; pointer-events: none; z-index: -1;
}
.ap-bg i {
    position: absolute; border-radius: 50%; filter: blur(68px); opacity: .45;
}
.ap-bg i:nth-child(1) {
    width: 320px; height: 320px; left: -60px; top: 10px;
    background: radial-gradient(circle, rgba(41,156,184,.48), transparent 70%);
}
.ap-bg i:nth-child(2) {
    width: 380px; height: 380px; right: -70px; top: -40px;
    background: radial-gradient(circle, rgba(3,121,146,.36), transparent 70%);
}
.ap-bg i:nth-child(3) {
    width: 240px; height: 240px; left: 45%; top: 210px;
    background: radial-gradient(circle, rgba(94,200,220,.42), transparent 70%);
}

/* ---------- Header Halaman (clean & konsisten dengan Profil Mahasiswa) ---------- */
.ap-head {
    margin-bottom: 1.45rem;
    display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem; flex-wrap: wrap;
}
.ap-head h1 {
    font-size: 1.8rem; font-weight: 800; letter-spacing: -.5px; line-height: 1.2; color: var(--ink);
}
.ap-head p { color: var(--muted); margin-top: .25rem; font-size: .92rem; }
.ap-head-actions { display: flex; align-items: center; gap: .6rem; flex-wrap: wrap; }

.ap-live-pill {
    display: inline-flex; align-items: center; gap: .45rem;
    padding: .42rem .88rem; border-radius: 999px;
    background: #ecfdf5; border: 1px solid #a7f3d0;
    font-size: .78rem; font-weight: 700; color: #047857;
}
.ap-live-pill.is-off {
    background: #f1f5f9; border-color: #cbd5e1; color: #475569;
}
.ap-live-pill i {
    width: 8px; height: 8px; border-radius: 50%; background: #10b981;
    box-shadow: 0 0 0 0 rgba(16,185,129,.6);
}
.ap-live-pill.is-off i { background: #94a3b8; animation: none !important; }

/* ---------- Layout 2 Kolom ---------- */
.ap-layout {
    display: grid;
    grid-template-columns: 344px minmax(0, 1fr);
    gap: 1.45rem;
    align-items: start;
}
.ap-side { position: sticky; top: 88px; }

/* ---------- Kartu Identitas Kiri ---------- */
.ap-card {
    position: relative; background: var(--card);
    border: 1.5px solid var(--border); border-radius: 24px;
    box-shadow: var(--shadow); overflow: hidden;
    --mx: 50%; --my: 50%;
    background-image: radial-gradient(320px circle at var(--mx) var(--my), rgba(41,156,184,.08), transparent 65%);
    transition: box-shadow .3s ease, border-color .3s ease, transform .3s ease;
}
.ap-card:hover {
    box-shadow: 0 18px 42px rgba(3,121,146,.14);
    border-color: rgba(3,121,146,.32);
}
.ap-cover {
    height: 118px; position: relative; overflow: hidden;
    background: linear-gradient(135deg, #024c5d 0%, #037992 52%, #1fa0bd 100%);
    background-size: 200% 200%;
}
.ap-cover::before, .ap-cover::after {
    content: ""; position: absolute; border-radius: 50%; background: rgba(255,255,255,.14); pointer-events: none;
}
.ap-cover::before { width: 164px; height: 164px; right: -45px; top: -68px; }
.ap-cover::after { width: 92px; height: 92px; left: 22px; bottom: -46px; }
.ap-cover-shine {
    position: absolute; top: 0; bottom: 0; left: -60%; width: 42%;
    background: linear-gradient(100deg, transparent, rgba(255,255,255,.28), transparent);
    transform: skewX(-20deg); pointer-events: none;
}
.ap-body { padding: 0 1.45rem 1.5rem; text-align: center; }

.ap-avatar-wrap { position: relative; width: 118px; height: 118px; margin: -59px auto 0; z-index: 2; }
.ap-avatar-ring {
    position: absolute; inset: -4px; border-radius: 50%;
    background: conic-gradient(from 0deg, #5ec8dc, #037992, #299cb8, #5ec8dc);
    opacity: .72; filter: blur(.4px); transition: opacity .3s ease;
}
.ap-avatar-wrap:hover .ap-avatar-ring { opacity: 1; }
.ap-avatar {
    position: relative; width: 118px; height: 118px; border-radius: 50%; overflow: hidden;
    border: 5px solid #fff; background: var(--grad); color: #fff;
    display: grid; place-items: center; font-size: 2.15rem; font-weight: 800;
    box-shadow: 0 10px 28px rgba(2,37,51,.22);
}
.ap-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .4s ease; }
.ap-avatar-wrap:hover .ap-avatar img { transform: scale(1.06); }
.ap-cam {
    position: absolute; right: 2px; bottom: 4px; z-index: 3; width: 38px; height: 38px; border-radius: 50%;
    display: grid; place-items: center; cursor: pointer;
    background: var(--primary); color: #fff; border: 3px solid #fff;
    box-shadow: 0 6px 16px rgba(3,121,146,.38);
    transition: transform .25s cubic-bezier(.34,1.56,.64,1), background .2s ease;
}
.ap-cam:hover, .ap-cam:focus-visible { transform: scale(1.15) rotate(-8deg); background: var(--primary-dark); outline: none; }
.ap-cam svg { width: 17px; height: 17px; }

.ap-error {
    margin: .75rem 0 0; font-size: .8rem; font-weight: 700; color: #b91c1c;
    background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; padding: .5rem .75rem;
}
.ap-error[hidden] { display: none; }
.ap-name { font-size: 1.24rem; font-weight: 800; margin-top: .85rem; letter-spacing: -.3px; line-height: 1.25; color: var(--ink); }
.ap-email { color: var(--muted); font-size: .84rem; margin: .2rem 0 .65rem; overflow-wrap: anywhere; }
.ap-role-badge {
    display: inline-flex; align-items: center; gap: .38rem;
    padding: .3rem .82rem; border-radius: 999px;
    font-size: .74rem; font-weight: 700;
    background: var(--primary-light); color: var(--primary-dark);
    border: 1px solid rgba(3,121,146,.16);
}
.ap-role-badge .ico { width: 13px; height: 13px; color: var(--primary); }

/* Aksi foto mini di bawah badge */
.ap-photo-quick {
    display: flex; align-items: center; justify-content: center; gap: .45rem; flex-wrap: wrap;
    margin-top: .85rem;
}
.ap-photo-pill {
    display: inline-flex; align-items: center; gap: .35rem;
    padding: .34rem .78rem; border-radius: 999px; border: 0;
    background: var(--primary-light); color: var(--primary-dark);
    font: inherit; font-size: .76rem; font-weight: 700; cursor: pointer;
    transition: background .18s ease, transform .18s ease;
}
.ap-photo-pill:hover { background: #cdeaf2; transform: translateY(-1px); }
.ap-photo-pill.is-danger { background: #fee2e2; color: #b91c1c; }
.ap-photo-pill.is-danger:hover { background: #fecaca; }
.ap-photo-pill .ico { width: 14px; height: 14px; }

/* Ringkasan info kartu kiri */
.ap-info {
    margin: 1.1rem 0 0; text-align: left;
    border-top: 1px dashed var(--border); padding-top: .5rem;
}
.ap-info div {
    display: flex; align-items: center; justify-content: space-between; gap: .75rem;
    padding: .56rem .45rem; border-radius: 11px; border-bottom: 1px solid #eef4f7;
    font-size: .83rem; transition: background .18s ease, transform .18s ease;
}
.ap-info div:hover { background: #f4fafc; transform: translateX(3px); }
.ap-info div:last-child { border-bottom: 0; }
.ap-info dt { display: flex; align-items: center; gap: .5rem; color: var(--muted); font-weight: 600; flex: none; }
.ap-info dt .ico { width: 15px; height: 15px; color: var(--primary); opacity: .9; }
.ap-info dd { margin: 0; font-weight: 700; text-align: right; color: var(--text); min-width: 0; overflow-wrap: anywhere; }

.ap-edit-btn { margin-top: 1.15rem; border-radius: 14px; padding: .76rem 1rem; }

/* ---------- Kolom Kanan: Panel Konten ---------- */
.ap-main { min-width: 0; display: grid; gap: 1.25rem; }
.ap-panel {
    background: var(--card); border: 1.5px solid var(--border); border-radius: 22px;
    padding: 1.35rem 1.45rem; box-shadow: var(--shadow-sm);
    --mx: 50%; --my: 50%;
    background-image: radial-gradient(320px circle at var(--mx) var(--my), rgba(41,156,184,.06), transparent 65%);
    transition: box-shadow .28s ease, border-color .28s ease;
}
.ap-panel:hover { box-shadow: var(--shadow); border-color: rgba(3,121,146,.28); }
.ap-sec-head {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap;
    gap: .65rem 1rem; margin-bottom: 1.1rem; padding-bottom: .85rem; border-bottom: 1px dashed var(--border);
}
.ap-sec-left { display: flex; align-items: center; gap: .78rem; }
.ap-sec-ico {
    width: 40px; height: 40px; border-radius: 13px; flex: none;
    display: grid; place-items: center; background: var(--primary-light); color: var(--primary);
    transition: transform .3s cubic-bezier(.34,1.56,.64,1);
}
.ap-panel:hover .ap-sec-ico { transform: rotate(-6deg) scale(1.07); }
.ap-sec-ico .ico { width: 20px; height: 20px; }
.ap-sec-head h2 { font-size: 1.08rem; font-weight: 800; letter-spacing: -.2px; margin: 0; color: var(--ink); }
.ap-sec-head p { font-size: .8rem; color: var(--muted); margin: .12rem 0 0; }

/* Baris Detail Akun */
.ap-rows { display: grid; gap: .5rem; }
.ap-row {
    display: flex; align-items: center; justify-content: space-between; gap: 1rem;
    padding: .78rem .95rem; border-radius: 14px; border: 1px solid #edf4f7;
    background: #fafdff;
    transition: transform .22s cubic-bezier(.16,1,.3,1), background .22s ease, border-color .22s ease;
}
.ap-row:hover {
    transform: translateX(4px); background: #f1f9fc; border-color: rgba(3,121,146,.25);
}
.ap-row-lbl {
    display: inline-flex; align-items: center; gap: .68rem;
    color: var(--muted); font-size: .84rem; font-weight: 700;
}
.ap-row-ico {
    width: 34px; height: 34px; border-radius: 10px; flex-shrink: 0;
    display: grid; place-items: center;
    background: var(--primary-light); color: var(--primary);
    transition: transform .25s cubic-bezier(.34,1.56,.64,1);
}
.ap-row:hover .ap-row-ico { transform: scale(1.08) rotate(-4deg); }
.ap-row-ico .ico { width: 16px; height: 16px; }
.ap-row strong {
    text-align: right; overflow-wrap: anywhere; color: var(--ink); font-size: .9rem; font-weight: 700;
}

/* ---------- Kartu Aksi Pengaturan (3 Pintasan Jelas) ---------- */
.ap-hub-grid {
    display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .85rem;
}
.ap-hub-item {
    position: relative; overflow: hidden;
    display: flex; flex-direction: column; align-items: flex-start; gap: .55rem;
    padding: 1.15rem 1.05rem; border-radius: 18px;
    border: 1.5px solid var(--border); background: linear-gradient(180deg, #ffffff 0%, #f8fcfe 100%);
    text-decoration: none; color: inherit;
    transition: transform .28s cubic-bezier(.34,1.56,.64,1), box-shadow .28s ease, border-color .28s ease;
}
.ap-hub-item::before {
    content: ""; position: absolute; left: 0; right: 0; top: 0; height: 3px;
    background: var(--grad); transform: scaleX(0); transform-origin: left;
    transition: transform .3s ease;
}
.ap-hub-item:hover {
    transform: translateY(-5px);
    border-color: rgba(3,121,146,.38);
    box-shadow: 0 14px 30px rgba(3,121,146,.14);
}
.ap-hub-item:hover::before { transform: scaleX(1); }
.ap-hub-ico {
    width: 44px; height: 44px; border-radius: 14px;
    display: grid; place-items: center;
    background: var(--primary-light); color: var(--primary);
    transition: transform .3s cubic-bezier(.34,1.56,.64,1), background .25s ease, color .25s ease;
}
.ap-hub-item:hover .ap-hub-ico {
    background: var(--grad); color: #fff; transform: scale(1.08) rotate(-6deg);
}
.ap-hub-ico .ico { width: 20px; height: 20px; }
.ap-hub-item h3 { font-size: .95rem; font-weight: 800; color: var(--ink); margin: 0; }
.ap-hub-item p { font-size: .78rem; color: var(--muted); margin: 0; line-height: 1.45; flex: 1; }
.ap-hub-go {
    display: inline-flex; align-items: center; gap: .35rem; margin-top: .2rem;
    font-size: .78rem; font-weight: 800; color: var(--primary);
    transition: gap .22s ease;
}
.ap-hub-item:hover .ap-hub-go { gap: .55rem; }

/* ---------- Tips Keamanan ---------- */
.ap-tips-box {
    display: grid; gap: .5rem;
    padding: .95rem 1.1rem; border-radius: 16px;
    background: linear-gradient(135deg, #f0f9fc 0%, #f8fcfd 100%);
    border: 1px solid #ccebf3;
}
.ap-tip-item {
    display: flex; align-items: flex-start; gap: .6rem;
    font-size: .82rem; color: #0e4a5c; line-height: 1.45;
}
.ap-tip-item .ico { width: 16px; height: 16px; color: var(--primary); flex-shrink: 0; margin-top: 2px; }

/* ---------- Modal Crop & Konfirmasi Foto ---------- */
.ap-crop-modal {
    position: fixed; inset: 0; z-index: 1000; display: grid; place-items: center; padding: 1rem;
    background: rgba(2,37,51,.62); backdrop-filter: blur(4px);
}
.ap-crop-modal[hidden] { display: none; }
.ap-crop-dialog {
    width: 100%; max-width: 380px; max-height: calc(100dvh - 2rem); overflow-y: auto; overscroll-behavior: contain;
    background: #fff; border-radius: 22px; padding: 1.45rem;
    text-align: center; box-shadow: 0 30px 80px rgba(2,37,51,.4);
    animation: apPopIn .24s cubic-bezier(.16,1,.3,1);
}
.ap-crop-dialog h3 { font-size: 1.15rem; font-weight: 800; color: var(--ink); margin: 0; }
.ap-crop-sub { font-size: .83rem; color: var(--muted); margin-top: .28rem; }
.ap-crop-stage {
    position: relative; width: min(300px, 100%); aspect-ratio: 1; margin: 1.1rem auto;
    overflow: hidden; border-radius: 16px; background: #0b1f2a;
    touch-action: none; cursor: grab; user-select: none;
}
.ap-crop-stage.is-drag { cursor: grabbing; }
.ap-crop-stage img { position: absolute; max-width: none; user-select: none; pointer-events: none; }
.ap-crop-mask {
    position: absolute; inset: 0; pointer-events: none;
    background: radial-gradient(circle closest-side at center, transparent 99%, rgba(2,37,51,.62) 100%);
}
.ap-crop-mask::after {
    content: ""; position: absolute; inset: 0; border-radius: 50%; border: 2px solid rgba(255,255,255,.92);
}
.ap-crop-zoom { display: flex; align-items: center; gap: .6rem; padding: 0 .25rem; }
.ap-crop-zoom input { flex: 1; accent-color: var(--primary); }
.ap-crop-zoom button {
    width: 34px; height: 34px; border-radius: 50%; border: 1.5px solid var(--border);
    background: #fff; color: var(--primary-dark); font-size: 1.15rem; font-weight: 700; cursor: pointer;
}
.ap-crop-zoom button:hover { border-color: var(--primary); color: var(--primary); }
.ap-crop-tip { font-size: .75rem; color: var(--muted); margin-top: .65rem; }
.ap-crop-btns { display: flex; gap: .5rem; justify-content: center; margin-top: 1.15rem; }

.ap-cf-dialog { max-width: 360px; padding: 1.8rem 1.5rem 1.4rem; }
.ap-cf-preview {
    position: relative; width: 146px; height: 146px; margin: 0 auto 1.05rem;
    border-radius: 50%; padding: 5px; background: var(--grad);
    box-shadow: 0 12px 30px rgba(3,121,146,.28);
}
.ap-cf-preview img {
    width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block;
    border: 4px solid #fff; background: #eef6f9;
}
.ap-cf-badge {
    position: absolute; right: 2px; bottom: 6px; width: 34px; height: 34px; border-radius: 50%;
    display: grid; place-items: center; background: #10b981; color: #fff; border: 3px solid #fff;
}
.ap-cf-badge svg { width: 16px; height: 16px; }
.ap-cf-btns { display: grid; gap: .55rem; margin-top: 1.25rem; }
.ap-cf-btns .row { display: grid; grid-template-columns: 1fr 1fr; gap: .55rem; }
.ap-cf-btns .btn { width: 100%; justify-content: center; }

/* ---------- Animasi Profil ---------- */
@keyframes apPopIn { from { opacity: 0; transform: translateY(12px) scale(.96); } to { opacity: 1; transform: none; } }
@media (prefers-reduced-motion: no-preference) {
    @keyframes apDrift { 0%,100% { transform: translate(0,0) scale(1); } 50% { transform: translate(20px,-16px) scale(1.08); } }
    @keyframes apCoverFlow { 0%,100% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } }
    @keyframes apCoverShine { 0%,65% { left: -60%; } 100% { left: 140%; } }
    @keyframes apSpin { to { transform: rotate(360deg); } }
    @keyframes apPulseLive { 0% { box-shadow: 0 0 0 0 rgba(16,185,129,.65); } 70%,100% { box-shadow: 0 0 0 8px rgba(16,185,129,0); } }

    .ap-bg i:nth-child(1) { animation: apDrift 14s ease-in-out infinite; }
    .ap-bg i:nth-child(2) { animation: apDrift 18s ease-in-out -4s infinite reverse; }
    .ap-bg i:nth-child(3) { animation: apDrift 16s ease-in-out -8s infinite; }
    .ap-cover { animation: apCoverFlow 10s ease-in-out infinite; }
    .ap-cover-shine { animation: apCoverShine 7s ease-in-out 1.2s infinite; }
    .ap-avatar-ring { animation: apSpin 12s linear infinite; }
    .ap-live-pill i { animation: apPulseLive 1.8s ease-out infinite; }
}

@media (max-width: 1020px) {
    .ap-layout { grid-template-columns: 1fr; }
    .ap-side { position: static; }
    .ap-hub-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 600px) {
    .ap-hub-grid { grid-template-columns: 1fr; }
    .ap-panel { padding: 1.05rem; border-radius: 18px; }
    .ap-body { padding: 0 1.05rem 1.25rem; }
    .ap-row { flex-direction: column; align-items: flex-start; gap: .35rem; }
    .ap-row strong { text-align: left; }
}
@media (prefers-reduced-motion: reduce) {
    .ap-crop-dialog, .ap-bg i, .ap-cover, .ap-cover-shine, .ap-avatar-ring, .ap-live-pill i { animation: none !important; }
    .ap-card, .ap-panel, .ap-row, .ap-hub-item, .ap-cam { transition: none !important; }
}
</style>

<div class="ap-shell" id="ap-shell">
    <div class="ap-bg" aria-hidden="true"><i></i><i></i><i></i></div>

    <div class="ap-head" data-reveal="up">
        <div>
            <h1>Profil Administrator</h1>
            <p>Kelola biodata, foto profil, dan keamanan kata sandi administrator di satu tempat.</p>
        </div>
        <div class="ap-head-actions">
            <span class="ap-live-pill<?= $isActive ? '' : ' is-off' ?>">
                <i aria-hidden="true"></i><?= $isActive ? 'Akun Aktif' : 'Nonaktif' ?>
            </span>
        </div>
    </div>

    <div class="ap-layout">
        <!-- ===================== KARTU IDENTITAS KIRI ===================== -->
        <aside class="ap-side" data-reveal="left" data-delay="0.06">
            <div class="ap-card adm-spot">
                <div class="ap-cover">
                    <span class="ap-cover-shine" aria-hidden="true"></span>
                </div>
                <div class="ap-body">
                    <form id="ap-avatar-form" method="POST" action="/admin/profile/avatar" enctype="multipart/form-data">
                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="_redirect" value="/admin/profile">
                        <div class="ap-avatar-wrap">
                            <span class="ap-avatar-ring" aria-hidden="true"></span>
                            <div class="ap-avatar">
                                <?php if ($avatarUrl): ?>
                                    <img src="<?= e($avatarUrl) ?>" alt="Foto profil <?= e($row['name'] ?? 'Admin') ?>">
                                <?php else: ?>
                                    <?= e(initials($row['name'] ?? 'Admin')) ?>
                                <?php endif; ?>
                            </div>
                            <label for="ap-avatar-input" class="ap-cam" tabindex="0"
                                   title="<?= $avatarUrl ? 'Ganti foto profil' : 'Tambah foto profil' ?>"
                                   aria-label="<?= $avatarUrl ? 'Ganti foto profil' : 'Tambah foto profil' ?>">
                                <?= icon('camera') ?>
                            </label>
                            <input type="file" id="ap-avatar-input" name="avatar" accept="image/jpeg,image/png,image/webp" hidden>
                        </div>
                        <p class="ap-error" id="ap-avatar-error" hidden></p>
                    </form>

                    <h2 class="ap-name"><?= e($row['name'] ?? 'Administrator') ?></h2>
                    <p class="ap-email"><?= e($row['email'] ?? '') ?></p>
                    <span class="ap-role-badge"><?= icon('shield') ?> Administrator TIF Hub</span>

                    <div class="ap-photo-quick">
                        <label for="ap-avatar-input" class="ap-photo-pill" style="cursor:pointer;">
                            <?= icon('camera') ?> <?= $avatarUrl ? 'Ganti Foto' : 'Unggah Foto' ?>
                        </label>
                        <?php if ($avatarUrl): ?>
                        <form method="POST" action="/admin/profile/avatar/remove" style="margin:0;"
                              data-confirm="Foto profil akan dihapus dan tampilan kembali ke inisial nama."
                              data-confirm-title="Hapus foto profil?"
                              data-confirm-ok="Ya, hapus foto"
                              data-confirm-variant="danger">
                            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                            <input type="hidden" name="_redirect" value="/admin/profile">
                            <button type="submit" class="ap-photo-pill is-danger"><?= icon('trash') ?> Hapus</button>
                        </form>
                        <?php endif; ?>
                    </div>

                    <dl class="ap-info">
                        <div><dt><?= icon('user') ?>Nama</dt><dd><?= e($row['name'] ?? '-') ?></dd></div>
                        <div><dt><?= icon('shield') ?>Peran</dt><dd>Administrator</dd></div>
                        <div>
                            <dt><?= icon('check-circle') ?>Status</dt>
                            <dd>
                                <?php if ($isActive): ?>
                                    <span class="adm-badge adm-badge-success"><span class="adm-badge-dot"></span> Aktif</span>
                                <?php else: ?>
                                    <span class="adm-badge adm-badge-muted"><span class="adm-badge-dot"></span> Nonaktif</span>
                                <?php endif; ?>
                            </dd>
                        </div>
                    </dl>

                    <a href="/admin/profile/edit" class="btn btn-primary btn-block ap-edit-btn">
                        <?= icon('pencil') ?> Edit Akun &amp; Kata Sandi
                    </a>
                </div>
            </div>
        </aside>

        <!-- ===================== KONTEN KANAN ===================== -->
        <div class="ap-main">
            <!-- Panel Informasi Akun -->
            <section class="ap-panel adm-spot" data-reveal="up" data-delay="0.08">
                <div class="ap-sec-head">
                    <div class="ap-sec-left">
                        <span class="ap-sec-ico"><?= icon('id-card') ?></span>
                        <div>
                            <h2>Informasi Akun</h2>
                            <p>Rincian identitas yang digunakan pada panel administrator TIF Hub.</p>
                        </div>
                    </div>
                    <?php if ($isActive): ?>
                        <span class="adm-badge adm-badge-success"><span class="adm-badge-dot"></span> Terverifikasi</span>
                    <?php endif; ?>
                </div>

                <div class="ap-rows">
                    <div class="ap-row">
                        <span class="ap-row-lbl"><span class="ap-row-ico"><?= icon('user') ?></span> Nama Lengkap</span>
                        <strong><?= e($row['name'] ?? '-') ?></strong>
                    </div>
                    <div class="ap-row">
                        <span class="ap-row-lbl"><span class="ap-row-ico"><?= icon('mail') ?></span> Email Login</span>
                        <strong>
                            <?php if (!empty($row['email'])): ?>
                                <button type="button" class="adm-copy" data-copy="<?= e($row['email']) ?>" title="Salin alamat email">
                                    <?= e($row['email']) ?>
                                </button>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </strong>
                    </div>
                    <div class="ap-row">
                        <span class="ap-row-lbl"><span class="ap-row-ico"><?= icon('shield') ?></span> Hak Akses</span>
                        <strong>Administrator Penuh</strong>
                    </div>
                    <div class="ap-row">
                        <span class="ap-row-lbl"><span class="ap-row-ico"><?= icon('calendar') ?></span> Terakhir Diperbarui</span>
                        <strong><?= e(format_datetime($updatedAt)) ?></strong>
                    </div>
                </div>
            </section>

            <!-- Panel Pusat Pengaturan Cepat -->
            <section class="ap-panel adm-spot" data-reveal="up" data-delay="0.14">
                <div class="ap-sec-head">
                    <div class="ap-sec-left">
                        <span class="ap-sec-ico"><?= icon('pencil') ?></span>
                        <div>
                            <h2>Pengaturan Profil &amp; Keamanan</h2>
                            <p>Pilih bagian yang ingin Anda perbarui dengan cepat.</p>
                        </div>
                    </div>
                </div>

                <div class="ap-hub-grid">
                    <a href="/admin/profile/edit" class="ap-hub-item">
                        <span class="ap-hub-ico"><?= icon('user') ?></span>
                        <h3>Biodata &amp; Email</h3>
                        <p>Ubah nama tampilan dan alamat email untuk masuk ke admin.</p>
                        <span class="ap-hub-go">Ubah biodata →</span>
                    </a>

                    <a href="/admin/profile/password" class="ap-hub-item">
                        <span class="ap-hub-ico"><?= icon('lock') ?></span>
                        <h3>Kata Sandi</h3>
                        <p>Ganti kata sandi secara berkala untuk menjaga keamanan akun.</p>
                        <span class="ap-hub-go">Ganti sandi →</span>
                    </a>

                    <label for="ap-avatar-input" class="ap-hub-item" style="cursor:pointer;">
                        <span class="ap-hub-ico"><?= icon('camera') ?></span>
                        <h3>Foto Profil</h3>
                        <p>Unggah foto baru, atur crop lingkaran, atau kembalikan ke inisial.</p>
                        <span class="ap-hub-go">Pilih foto →</span>
                    </label>
                </div>
            </section>

            <!-- Tips Keamanan Admin -->
            <section class="ap-panel adm-spot" data-reveal="up" data-delay="0.2">
                <div class="ap-sec-head">
                    <div class="ap-sec-left">
                        <span class="ap-sec-ico"><?= icon('shield') ?></span>
                        <div>
                            <h2>Panduan Keamanan Administrator</h2>
                            <p>Langkah sederhana agar akun pengelola TIF Hub tetap aman.</p>
                        </div>
                    </div>
                </div>
                <div class="ap-tips-box">
                    <div class="ap-tip-item">
                        <?= icon('check-circle') ?>
                        <span>Gunakan kombinasi huruf besar, huruf kecil, angka, dan simbol minimal 8 karakter saat mengganti kata sandi.</span>
                    </div>
                    <div class="ap-tip-item">
                        <?= icon('check-circle') ?>
                        <span>Klik langsung ikon kamera pada foto profil di samping kiri untuk mengganti dan memotong foto secara instan.</span>
                    </div>
                    <div class="ap-tip-item">
                        <?= icon('check-circle') ?>
                        <span>Pastikan selalu keluar (<em>Logout</em>) setelah selesai mengelola data di perangkat bersama.</span>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<!-- Modal Crop Foto -->
<div class="ap-crop-modal" id="ap-crop-modal" hidden role="dialog" aria-modal="true" aria-labelledby="ap-crop-title">
    <div class="ap-crop-dialog">
        <h3 id="ap-crop-title">Atur Foto Profil</h3>
        <p class="ap-crop-sub">Geser foto dan atur zoom sampai posisinya pas di dalam lingkaran.</p>
        <div class="ap-crop-stage" id="ap-crop-stage">
            <img id="ap-crop-img" alt="" draggable="false">
            <div class="ap-crop-mask"></div>
        </div>
        <div class="ap-crop-zoom">
            <button type="button" id="ap-crop-zout" aria-label="Perkecil">&minus;</button>
            <input type="range" id="ap-crop-zoom" min="1" max="4" step="0.01" value="1" aria-label="Zoom">
            <button type="button" id="ap-crop-zin" aria-label="Perbesar">+</button>
        </div>
        <p class="ap-crop-tip">Tips: geser gambar atau scroll mouse untuk zoom (maks. <?= $maxMb ?> MB).</p>
        <div class="ap-crop-btns">
            <button type="button" class="btn btn-outline btn-sm" id="ap-crop-reset">Reset</button>
            <button type="button" class="btn btn-outline btn-sm" id="ap-crop-cancel">Batal</button>
            <button type="button" class="btn btn-primary btn-sm" id="ap-crop-apply">Lanjut</button>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Simpan Foto -->
<div class="ap-crop-modal" id="ap-confirm-modal" hidden role="dialog" aria-modal="true" aria-labelledby="ap-cf-title">
    <div class="ap-crop-dialog ap-cf-dialog">
        <div class="ap-cf-preview">
            <img id="ap-cf-img" alt="Pratinjau foto profil baru">
            <span class="ap-cf-badge"><?= icon('check') ?></span>
        </div>
        <h3 id="ap-cf-title">Pakai foto ini?</h3>
        <p class="ap-crop-sub">Beginilah tampilan foto profil Anda di panel administrator TIF Hub.</p>
        <div class="ap-cf-btns">
            <button type="button" class="btn btn-primary" id="ap-cf-save">Ya, simpan foto</button>
            <div class="row">
                <button type="button" class="btn btn-outline btn-sm" id="ap-cf-again">Atur ulang</button>
                <button type="button" class="btn btn-outline btn-sm" id="ap-cf-cancel">Batal</button>
            </div>
        </div>
    </div>
</div>

<script nonce="<?= e(csp_nonce()) ?>">
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var form = $('ap-avatar-form'), input = $('ap-avatar-input'), errBox = $('ap-avatar-error');
    var modal = $('ap-crop-modal'), stage = $('ap-crop-stage'), cimg = $('ap-crop-img'), zoomEl = $('ap-crop-zoom');
    var confirmModal = $('ap-confirm-modal'), cfImg = $('ap-cf-img'), cfSave = $('ap-cf-save');
    if (!form || !input || !modal || !confirmModal) return;

    var maxBytes    = <?= (int) $maxBytes ?>;
    var maxOriginal = 10 * 1024 * 1024;
    var allowed     = ['image/jpeg', 'image/png', 'image/webp'];
    var OUT         = 512;
    var st          = { w: 0, h: 0, S: 300, zoom: 1, cx: 0, cy: 0 };
    var sourceUrl = null, previewUrl = null;

    function showError(m) { errBox.textContent = m; errBox.hidden = false; }
    function hideError() { errBox.hidden = true; errBox.textContent = ''; }
    function revoke(u) { if (u) URL.revokeObjectURL(u); }

    function openModal(m) { m.hidden = false; document.body.style.overflow = 'hidden'; }
    function closeModal(m) { m.hidden = true; if (modal.hidden && confirmModal.hidden) document.body.style.overflow = ''; }

    function syncInput(file) {
        try {
            var dt = new DataTransfer();
            if (file) dt.items.add(file);
            input.files = dt.files;
        } catch (e) {
            if (!file) input.value = '';
        }
    }
    function resetAll() {
        syncInput(null); input.value = '';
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
        cimg.style.width = dw + 'px';
        cimg.style.height = dh + 'px';
        cimg.style.left = (st.cx - dw / 2) + 'px';
        cimg.style.top = (st.cy - dh / 2) + 'px';
        zoomEl.value = st.zoom;
    }
    function setZoom(z) {
        z = Math.min(4, Math.max(1, z));
        var r = (base() * z) / (base() * st.zoom), h = st.S / 2;
        st.zoom = z;
        st.cx = h + (st.cx - h) * r;
        st.cy = h + (st.cy - h) * r;
        clamp(); render();
    }
    function fit() {
        st.S = stage.clientWidth || 300;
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
        closeModal(modal); closeModal(confirmModal); resetAll();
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
    $('ap-crop-zin').addEventListener('click', function () { setZoom(st.zoom + 0.2); });
    $('ap-crop-zout').addEventListener('click', function () { setZoom(st.zoom - 0.2); });
    $('ap-crop-reset').addEventListener('click', fit);
    $('ap-crop-cancel').addEventListener('click', cancelAll);
    window.addEventListener('resize', function () { if (!modal.hidden && st.w) fit(); });

    function toBlob(canvas, q) {
        return new Promise(function (res) { canvas.toBlob(res, 'image/jpeg', q); });
    }
    $('ap-crop-apply').addEventListener('click', async function () {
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

        syncInput(new File([blob], 'avatar.jpg', { type: 'image/jpeg' }));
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
    $('ap-cf-again').addEventListener('click', function () {
        closeModal(confirmModal);
        if (sourceUrl) openCropper();
    });
    $('ap-cf-cancel').addEventListener('click', cancelAll);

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
        if (e.key === 'Escape' && (!modal.hidden || !confirmModal.hidden)) cancelAll();
    });
})();
</script>
