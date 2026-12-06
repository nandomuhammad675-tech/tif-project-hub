<?php
/**
 * Halaman Edit Profil Administrator
 * Disamakan persis dengan UI & pengalaman halaman Edit Profil Mahasiswa:
 * - Header bersih (back link + judul + subjudul)
 * - Sidebar kiri: cover + avatar + tombol Ganti foto / Hapus foto + 2 tab (Data Diri & Keamanan)
 * - Konten kanan: panel Informasi Akun & panel Ganti Password
 *
 * @var array  $user
 * @var array  $row
 * @var array  $old
 * @var array  $errors
 * @var string $tab     'profile' | 'security'
 * @var string $csrf
 */
use App\Helpers\ImageUploader;

$old    = is_array($old ?? null) ? $old : [];
$errors = is_array($errors ?? null) ? $errors : [];
$tab    = ($tab ?? 'profile') === 'security' ? 'security' : 'profile';

$avatarUrl = ImageUploader::avatarUrl($row['avatar'] ?? null);
$maxBytes  = ImageUploader::avatarMaxBytes();
$maxMb     = round($maxBytes / 1048576, 1);

$val = function (string $key, string $default = '') use ($old, $row): string {
    return e((string) ($old[$key] ?? $row[$key] ?? $default));
};
$err = function (string $key) use ($errors): string {
    return isset($errors[$key]) ? '<span class="fe-err">' . e($errors[$key]) . '</span>' : '';
};
$has = function (string $key) use ($errors): string {
    return isset($errors[$key]) ? ' is-invalid' : '';
};

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/admin/profile/edit', PHP_URL_PATH) ?: '/admin/profile/edit';
if (!in_array($currentPath, ['/admin/profile/edit', '/admin/profile/password', '/admin/profile/avatar'], true)) {
    $currentPath = '/admin/profile/edit';
}
?>
<style>
    .ed-back {
        display: inline-flex; align-items: center; gap: .4rem;
        font-size: .85rem; font-weight: 700; color: var(--muted);
        margin-bottom: .75rem;
        transition: color .18s ease, transform .22s cubic-bezier(.16,1,.3,1);
    }
    .ed-back:hover { color: var(--primary); transform: translateX(-3px); }
    .ed-back .ico { width: 16px; height: 16px; }

    .ed-head { margin-bottom: 1.4rem; }
    .ed-head h1 { font-size: 1.75rem; font-weight: 800; letter-spacing: -.5px; color: var(--ink); line-height: 1.2; }
    .ed-head p { color: var(--muted); margin-top: .22rem; font-size: .92rem; }

    .ed-layout { display: grid; grid-template-columns: 320px minmax(0, 1fr); gap: 1.5rem; align-items: start; }
    .ed-side { position: sticky; top: 92px; }
    .ed-card {
        background: var(--card); border: 1px solid var(--border); border-radius: var(--radius-lg);
        box-shadow: var(--shadow); overflow: hidden;
        transition: box-shadow .28s ease, border-color .28s ease;
    }
    .ed-card:hover { box-shadow: 0 14px 36px rgba(3,121,146,.11); border-color: rgba(3,121,146,.22); }

    /* ---------- Sidebar Kiri ---------- */
    .ed-cover {
        height: 92px; position: relative; overflow: hidden;
        background: linear-gradient(135deg, #024c5d 0%, #037992 55%, #1fa0bd 100%);
        background-size: 200% 200%;
    }
    .ed-cover::before, .ed-cover::after {
        content: ""; position: absolute; border-radius: 50%; background: rgba(255,255,255,.12); pointer-events: none;
    }
    .ed-cover::before { width: 140px; height: 140px; right: -36px; top: -56px; }
    .ed-cover::after { width: 70px; height: 70px; left: 26px; bottom: -34px; }
    .ed-cover-shine {
        position: absolute; top: 0; bottom: 0; left: -60%; width: 42%;
        background: linear-gradient(100deg, transparent, rgba(255,255,255,.24), transparent);
        transform: skewX(-20deg); pointer-events: none;
    }

    .ed-who { text-align: center; padding: 0 1.4rem 1.2rem; }
    .ed-avatar {
        position: relative; z-index: 2; width: 92px; height: 92px; margin: -46px auto 0;
        border-radius: 50%; overflow: hidden; border: 4px solid #fff;
        background: var(--grad); color: #fff;
        display: grid; place-items: center; font-size: 1.8rem; font-weight: 800;
        box-shadow: 0 8px 22px rgba(2,37,51,.18);
        transition: transform .35s cubic-bezier(.34,1.56,.64,1);
    }
    .ed-avatar:hover { transform: scale(1.05); }
    .ed-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .ed-who h2 { font-size: 1.15rem; font-weight: 800; margin-top: .75rem; letter-spacing: -.2px; color: var(--ink); }
    .ed-who .em { color: var(--muted); font-size: .82rem; word-break: break-all; margin-top: .12rem; }

    .ed-photo-actions {
        display: flex; justify-content: center; gap: .5rem; flex-wrap: wrap; margin-top: .85rem;
    }
    .ed-photo-link {
        display: inline-flex; align-items: center; gap: .4rem;
        font-size: .8rem; font-weight: 700; color: var(--primary);
        padding: .36rem .82rem; border-radius: 999px; background: var(--primary-light);
        border: 0; font-family: inherit; cursor: pointer;
        transition: background .18s ease, transform .2s cubic-bezier(.34,1.56,.64,1);
    }
    .ed-photo-link:hover { background: #d3ecf3; transform: translateY(-2px); }
    .ed-photo-link.is-danger { color: #b91c1c; background: #fee2e2; }
    .ed-photo-link.is-danger:hover { background: #fecaca; }
    .ed-photo-link .ico { width: 15px; height: 15px; }
    .ed-photo-err {
        margin: .65rem 0 0; font-size: .78rem; font-weight: 700; color: #b91c1c;
        background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; padding: .45rem .7rem;
    }
    .ed-photo-err[hidden] { display: none; }

    /* ---------- Tab Navigasi Sidebar ---------- */
    .ed-nav { display: grid; gap: .35rem; padding: .8rem; border-top: 1px dashed var(--border); }
    .ed-tab {
        display: flex; align-items: center; gap: .75rem; width: 100%; text-align: left;
        padding: .72rem .88rem; border: 0; border-radius: 12px; background: transparent;
        font: inherit; font-size: .9rem; font-weight: 700; color: var(--muted); cursor: pointer;
        transition: background .2s ease, color .2s ease, transform .2s ease;
    }
    .ed-tab .ico { width: 19px; height: 19px; flex: none; transition: transform .25s cubic-bezier(.34,1.56,.64,1); }
    .ed-tab small { display: block; font-size: .72rem; font-weight: 500; color: var(--muted); }
    .ed-tab:hover { background: #f1f7f9; color: var(--text); transform: translateX(2px); }
    .ed-tab:hover .ico { transform: scale(1.1); }
    .ed-tab.is-active { background: var(--primary-light); color: var(--primary-dark); }
    .ed-tab.is-active small { color: var(--primary); }
    .ed-tab:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }

    /* ---------- Panel Form Kanan ---------- */
    .ed-main { min-width: 0; }
    .ed-panel[hidden] { display: none; }
    .ed-panel { animation: edIn .3s cubic-bezier(.16,1,.3,1) both; }
    @keyframes edIn { from { opacity: 0; transform: translateY(10px) scale(.99); } to { opacity: 1; transform: none; } }

    .ed-panel-head {
        display: flex; align-items: center; gap: .9rem;
        padding: 1.3rem 1.6rem; border-bottom: 1px solid var(--border); background: var(--grad-soft);
    }
    .ed-panel-head .ph-ico {
        width: 44px; height: 44px; border-radius: 14px; display: grid; place-items: center;
        background: #fff; color: var(--primary); box-shadow: var(--shadow-sm); flex: none;
        transition: transform .32s cubic-bezier(.34,1.56,.64,1);
    }
    .ed-panel:hover .ph-ico { transform: rotate(-6deg) scale(1.06); }
    .ed-panel-head .ph-ico .ico { width: 22px; height: 22px; }
    .ed-panel-head h2 { font-size: 1.1rem; font-weight: 800; letter-spacing: -.2px; color: var(--ink); margin: 0; }
    .ed-panel-head p { font-size: .82rem; color: var(--muted); margin: .1rem 0 0; }

    .ed-form { padding: 1.5rem 1.6rem 1.6rem; }
    .ed-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 1.25rem; }
    .ed-grid .full { grid-column: 1 / -1; }

    .ed-field { position: relative; }
    .ed-field > .ico-l {
        position: absolute; left: .9rem; top: 50%; transform: translateY(-50%);
        width: 18px; height: 18px; color: var(--muted); pointer-events: none;
        transition: color .2s ease;
    }
    .ed-field .form-control { padding-left: 2.7rem; }
    .ed-field.has-eye .form-control { padding-right: 2.8rem; }
    .ed-field .form-control:focus ~ .ico-l, .ed-field:focus-within > .ico-l { color: var(--primary); }

    .ed-eye {
        position: absolute; right: .45rem; top: 50%; transform: translateY(-50%);
        width: 34px; height: 34px; display: grid; place-items: center;
        border: 0; background: transparent; border-radius: 10px; color: var(--muted); cursor: pointer;
        transition: background .18s ease, color .18s ease;
    }
    .ed-eye:hover { background: #f1f7f9; color: var(--primary); }
    .ed-eye .ico { width: 18px; height: 18px; }
    .ed-eye .off { display: none; }
    .ed-eye.is-on .on { display: none; }
    .ed-eye.is-on .off { display: block; }

    .form-control[readonly] { background: #f4f8fa; color: var(--muted); cursor: not-allowed; }
    .form-control.is-invalid { border-color: #ef4444; background: #fffafa; }
    .form-control.is-invalid:focus { box-shadow: 0 0 0 4px rgba(239,68,68,.14); }
    .fe-err { display: block; margin-top: .35rem; font-size: .78rem; font-weight: 600; color: #b91c1c; }

    .lock-tag {
        display: inline-flex; align-items: center; gap: .25rem; margin-left: .4rem;
        font-size: .68rem; font-weight: 700; color: var(--muted);
        background: #eef4f7; border-radius: 999px; padding: .1rem .5rem; vertical-align: middle;
    }
    .lock-tag .ico { width: 11px; height: 11px; }

    .ed-actions {
        display: flex; align-items: center; justify-content: flex-end; gap: .7rem; flex-wrap: wrap;
        margin-top: .6rem; padding-top: 1.2rem; border-top: 1px dashed var(--border);
    }
    .ed-dirty {
        margin-right: auto; display: inline-flex; align-items: center; gap: .45rem;
        font-size: .8rem; font-weight: 700; color: #b45309; opacity: 0; transition: opacity .2s ease;
    }
    .ed-dirty::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: #f59e0b; }
    .ed-dirty.is-show { opacity: 1; }
    .ed-actions .btn[disabled] { opacity: .55; cursor: not-allowed; transform: none !important; box-shadow: none; }

    /* ---------- Kekuatan Password ---------- */
    .pw-meter { display: grid; grid-template-columns: repeat(4, 1fr); gap: .35rem; margin-top: .6rem; }
    .pw-meter i { height: 5px; border-radius: 999px; background: #e3edf1; transition: background .25s ease; }
    .pw-meter[data-s="1"] i:nth-child(1) { background: #ef4444; }
    .pw-meter[data-s="2"] i:nth-child(-n+2) { background: #f59e0b; }
    .pw-meter[data-s="3"] i:nth-child(-n+3) { background: #22c55e; }
    .pw-meter[data-s="4"] i { background: #059669; }
    .pw-label { display: flex; justify-content: space-between; font-size: .76rem; margin-top: .35rem; color: var(--muted); font-weight: 600; }
    .pw-match { font-size: .78rem; font-weight: 700; margin-top: .35rem; display: block; min-height: 1.1em; }
    .pw-match.ok { color: #059669; }
    .pw-match.no { color: #b91c1c; }

    .ed-tips {
        display: grid; gap: .3rem; margin: 0 0 1.2rem; padding: .85rem 1rem; list-style: none;
        background: #f4fafc; border: 1px solid #d8ebf1; border-radius: 12px; font-size: .8rem; color: var(--muted);
    }
    .ed-tips li { display: flex; gap: .5rem; align-items: center; }
    .ed-tips li::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: var(--accent); flex: none; }

    /* ---------- Modal Hapus Foto ---------- */
    .del-modal {
        position: fixed; inset: 0; z-index: 1000; display: grid; place-items: center; padding: 1rem;
        background: rgba(2,37,51,.62); backdrop-filter: blur(3px);
    }
    .del-modal[hidden] { display: none; }
    .del-dialog {
        width: 100%; max-width: 360px; background: #fff; border-radius: 22px;
        padding: 1.8rem 1.5rem 1.4rem; text-align: center;
        box-shadow: 0 30px 80px rgba(2,37,51,.4); animation: edIn .22s ease both;
    }
    .del-dialog img {
        width: 110px; height: 110px; border-radius: 50%; object-fit: cover;
        border: 4px solid #fee2e2; margin: 0 auto 1rem; display: block;
    }
    .del-dialog h3 { font-size: 1.15rem; font-weight: 800; color: var(--ink); }
    .del-dialog p { font-size: .85rem; color: var(--muted); margin-top: .3rem; line-height: 1.5; }
    .del-btns { display: grid; gap: .55rem; margin-top: 1.3rem; }
    .del-btns .btn { width: 100%; justify-content: center; }
    .del-confirm { background: #dc2626; color: #fff; border-color: #dc2626; }
    .del-confirm:hover { background: #b91c1c; border-color: #b91c1c; }

    /* ---------- Modal Crop & Konfirmasi Foto ---------- */
    .crop-modal {
        position: fixed; inset: 0; z-index: 1000; display: grid; place-items: center; padding: 1rem;
        background: rgba(2,37,51,.62); backdrop-filter: blur(3px);
    }
    .crop-modal[hidden] { display: none; }
    .crop-dialog {
        width: 100%; max-width: 380px; max-height: calc(100dvh - 2rem); overflow-y: auto; overscroll-behavior: contain;
        background: #fff; border-radius: 22px; padding: 1.4rem;
        text-align: center; box-shadow: 0 30px 80px rgba(2,37,51,.4); animation: cfPop .22s ease;
    }
    .crop-dialog h3 { font-size: 1.15rem; font-weight: 800; color: var(--ink); }
    .crop-sub { font-size: .83rem; color: var(--muted); margin-top: .25rem; }
    .crop-stage {
        position: relative; width: min(300px, 100%); aspect-ratio: 1; margin: 1.1rem auto;
        overflow: hidden; border-radius: 16px; background: #0b1f2a; touch-action: none; cursor: grab; user-select: none;
    }
    .crop-stage.is-drag { cursor: grabbing; }
    .crop-stage img { position: absolute; max-width: none; user-select: none; pointer-events: none; }
    .crop-mask {
        position: absolute; inset: 0; pointer-events: none;
        background: radial-gradient(circle closest-side at center, transparent 99%, rgba(2,37,51,.62) 100%);
    }
    .crop-mask::after { content: ""; position: absolute; inset: 0; border-radius: 50%; border: 2px solid rgba(255,255,255,.92); }
    .crop-zoom { display: flex; align-items: center; gap: .6rem; padding: 0 .25rem; }
    .crop-zoom input[type=range] { flex: 1; accent-color: var(--primary); }
    .crop-zoom button {
        width: 34px; height: 34px; border-radius: 50%; border: 1.5px solid var(--border);
        background: #fff; font-size: 1.15rem; font-weight: 700; line-height: 1; cursor: pointer; color: var(--primary-dark);
    }
    .crop-zoom button:hover { border-color: var(--primary); color: var(--primary); }
    .crop-btns { display: flex; gap: .5rem; justify-content: center; margin-top: 1.2rem; }
    .crop-tip { font-size: .75rem; color: var(--muted); margin-top: .7rem; }

    @keyframes cfPop { from { opacity: 0; transform: translateY(14px) scale(.96); } to { opacity: 1; transform: none; } }
    .cf-dialog { max-width: 360px; padding: 1.8rem 1.5rem 1.4rem; }
    .cf-preview {
        position: relative; width: 148px; height: 148px; margin: 0 auto 1.1rem;
        border-radius: 50%; padding: 5px; background: var(--grad); box-shadow: 0 12px 30px rgba(3,121,146,.3);
    }
    .cf-preview img {
        width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block;
        border: 4px solid #fff; background: var(--grad);
    }
    .cf-badge {
        position: absolute; right: 2px; bottom: 6px; width: 34px; height: 34px; border-radius: 50%;
        display: grid; place-items: center; background: #10b981; color: #fff; border: 3px solid #fff;
    }
    .cf-badge svg { width: 16px; height: 16px; }
    .cf-btns { display: grid; gap: .55rem; margin-top: 1.3rem; }
    .cf-btns .row { display: grid; grid-template-columns: 1fr 1fr; gap: .55rem; }
    .cf-btns .btn { width: 100%; justify-content: center; }
    .cf-btns .btn[disabled] { opacity: .7; cursor: wait; }

    /* ---------- Animasi cover halus ---------- */
    @media (prefers-reduced-motion: no-preference) {
        @keyframes edCoverFlow { 0%,100% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } }
        @keyframes edShine { 0%,65% { left: -60%; } 100% { left: 140%; } }
        .ed-cover { animation: edCoverFlow 10s ease-in-out infinite; }
        .ed-cover-shine { animation: edShine 7s ease-in-out 1.2s infinite; }
    }

    @media (max-width: 960px) {
        .ed-layout { grid-template-columns: 1fr; }
        .ed-side { position: static; }
        .ed-nav { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 560px) {
        .ed-grid { grid-template-columns: 1fr; }
        .ed-nav { grid-template-columns: 1fr; }
        .ed-form, .ed-panel-head { padding-left: 1.05rem; padding-right: 1.05rem; }
        .ed-actions .btn { flex: 1 1 120px; }
        .ed-dirty { width: 100%; margin-right: 0; }
    }
    @media (prefers-reduced-motion: reduce) {
        .ed-panel, .ed-cover, .ed-cover-shine, .crop-dialog { animation: none !important; }
        .ed-card, .ed-tab, .ed-avatar, .ed-back { transition: none !important; }
    }
</style>

<a href="/admin/profile" class="ed-back" data-reveal="left"><?= icon('arrow-left') ?> Kembali ke profil</a>
<div class="ed-head" data-reveal="up">
    <h1>Edit Profil</h1>
    <p>Perbarui data dirimu dan jaga keamanan akun administrator.</p>
</div>

<div class="ed-layout">
    <!-- ===================== SIDEBAR KIRI ===================== -->
    <aside class="ed-side" data-reveal="left" data-delay="0.06">
        <div class="ed-card">
            <div class="ed-cover"><span class="ed-cover-shine" aria-hidden="true"></span></div>
            <div class="ed-who">
                <div class="ed-avatar">
                    <?php if ($avatarUrl): ?>
                        <img src="<?= e($avatarUrl) ?>" alt="Foto profil <?= e($row['name'] ?? 'Admin') ?>">
                    <?php else: ?>
                        <?= e(initials($row['name'] ?? 'Admin')) ?>
                    <?php endif; ?>
                </div>
                <h2><?= e($row['name'] ?? 'Administrator') ?></h2>
                <p class="em"><?= e($row['email'] ?? '') ?></p>

                <form id="ed-avatar-form" method="POST" action="/admin/profile/avatar" enctype="multipart/form-data">
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="_redirect" value="<?= e($currentPath) ?>">
                    <input type="file" id="ed-avatar-input" name="avatar" accept="image/jpeg,image/png,image/webp" hidden>

                    <div class="ed-photo-actions">
                        <label for="ed-avatar-input" class="ed-photo-link" id="ed-pick-photo">
                            <?= icon('camera') ?> <?= $avatarUrl ? 'Ganti foto' : 'Tambah foto' ?>
                        </label>
                        <?php if ($avatarUrl): ?>
                        <button type="button" class="ed-photo-link is-danger" id="open-del">
                            <?= icon('trash') ?> Hapus foto
                        </button>
                        <?php endif; ?>
                    </div>
                    <p class="ed-photo-err" id="ed-avatar-error" hidden></p>
                </form>
            </div>

            <nav class="ed-nav" role="tablist" aria-label="Pengaturan akun administrator">
                <button type="button" class="ed-tab <?= $tab === 'profile' ? 'is-active' : '' ?>"
                        data-tab="profile" data-url="/admin/profile/edit"
                        role="tab" aria-selected="<?= $tab === 'profile' ? 'true' : 'false' ?>">
                    <?= icon('user') ?><span>Data Diri<small>Nama lengkap, email login</small></span>
                </button>
                <button type="button" class="ed-tab <?= $tab === 'security' ? 'is-active' : '' ?>"
                        data-tab="security" data-url="/admin/profile/password"
                        role="tab" aria-selected="<?= $tab === 'security' ? 'true' : 'false' ?>">
                    <?= icon('lock') ?><span>Keamanan<small>Ganti password</small></span>
                </button>
            </nav>
        </div>
    </aside>

    <!-- ===================== KONTEN KANAN ===================== -->
    <div class="ed-main" data-reveal="up" data-delay="0.08">
        <!-- ---------- Data Diri ---------- -->
        <section class="ed-card ed-panel" id="panel-profile" <?= $tab === 'profile' ? '' : 'hidden' ?>>
            <div class="ed-panel-head">
                <span class="ph-ico"><?= icon('user') ?></span>
                <div>
                    <h2>Informasi Akun</h2>
                    <p>Data ini tampil di profil dan sidebar administrator.</p>
                </div>
            </div>
            <form class="ed-form" id="form-profile" method="POST" action="/admin/profile/update" novalidate>
                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                <div class="ed-grid">
                    <div class="form-group full">
                        <label for="name">Nama Lengkap</label>
                        <div class="ed-field">
                            <input type="text" class="form-control<?= $has('name') ?>" id="name" name="name"
                                   value="<?= $val('name') ?>" maxlength="100" autocomplete="name" required>
                            <?= icon('user', 'ico-l') ?>
                        </div>
                        <?= $err('name') ?>
                    </div>

                    <div class="form-group full">
                        <label for="email">Email</label>
                        <div class="ed-field">
                            <input type="email" class="form-control<?= $has('email') ?>" id="email" name="email"
                                   value="<?= $val('email') ?>" maxlength="150" autocomplete="email" required>
                            <?= icon('mail', 'ico-l') ?>
                        </div>
                        <?= $err('email') ?>
                    </div>

                    <div class="form-group full">
                        <label>Peran <span class="lock-tag"><?= icon('lock') ?> Terkunci</span></label>
                        <div class="ed-field">
                            <input type="text" class="form-control" value="Administrator" readonly>
                            <?= icon('shield', 'ico-l') ?>
                        </div>
                    </div>
                </div>

                <div class="ed-actions">
                    <span class="ed-dirty" id="dirty-profile">Ada perubahan belum disimpan</span>
                    <a href="/admin/profile" class="btn btn-outline">Batal</a>
                    <button type="submit" class="btn btn-primary" id="save-profile" disabled>
                        <?= icon('save') ?> Simpan perubahan
                    </button>
                </div>
            </form>
        </section>

        <!-- ---------- Keamanan ---------- -->
        <section class="ed-card ed-panel" id="panel-security" <?= $tab === 'security' ? '' : 'hidden' ?>>
            <div class="ed-panel-head">
                <span class="ph-ico"><?= icon('shield') ?></span>
                <div>
                    <h2>Ganti Password</h2>
                    <p>Masukkan password lama untuk memastikan ini benar-benar kamu.</p>
                </div>
            </div>
            <form class="ed-form" id="form-security" method="POST" action="/admin/profile/password" novalidate>
                <input type="hidden" name="_token" value="<?= e($csrf) ?>">

                <ul class="ed-tips">
                    <li>Minimal 8 karakter, makin panjang makin aman.</li>
                    <li>Kombinasikan huruf besar, huruf kecil, angka, dan simbol.</li>
                </ul>

                <div class="form-group">
                    <label for="current_password">Password saat ini</label>
                    <div class="ed-field has-eye">
                        <input type="password" class="form-control<?= $has('current_password') ?>" id="current_password"
                               name="current_password" autocomplete="current-password" required>
                        <?= icon('lock', 'ico-l') ?>
                        <button type="button" class="ed-eye" data-eye="current_password" aria-label="Tampilkan password">
                            <?= icon('eye', 'on') ?><?= icon('eye-off', 'off') ?>
                        </button>
                    </div>
                    <?= $err('current_password') ?>
                </div>

                <div class="ed-grid">
                    <div class="form-group">
                        <label for="new_password">Password baru</label>
                        <div class="ed-field has-eye">
                            <input type="password" class="form-control<?= $has('new_password') ?>" id="new_password"
                                   name="new_password" autocomplete="new-password" minlength="8" required>
                            <?= icon('lock', 'ico-l') ?>
                            <button type="button" class="ed-eye" data-eye="new_password" aria-label="Tampilkan password">
                                <?= icon('eye', 'on') ?><?= icon('eye-off', 'off') ?>
                            </button>
                        </div>
                        <div class="pw-meter" id="pw-meter" data-s="0"><i></i><i></i><i></i><i></i></div>
                        <div class="pw-label"><span>Kekuatan password</span><b id="pw-text">-</b></div>
                        <?= $err('new_password') ?>
                    </div>

                    <div class="form-group">
                        <label for="new_password_confirmation">Ulangi password baru</label>
                        <div class="ed-field has-eye">
                            <input type="password" class="form-control<?= $has('new_password_confirmation') ?>" id="new_password_confirmation"
                                   name="new_password_confirmation" autocomplete="new-password" required>
                            <?= icon('lock', 'ico-l') ?>
                            <button type="button" class="ed-eye" data-eye="new_password_confirmation" aria-label="Tampilkan password">
                                <?= icon('eye', 'on') ?><?= icon('eye-off', 'off') ?>
                            </button>
                        </div>
                        <span class="pw-match" id="pw-match"></span>
                        <?= $err('new_password_confirmation') ?>
                    </div>
                </div>

                <div class="ed-actions">
                    <a href="/admin/profile" class="btn btn-outline">Batal</a>
                    <button type="submit" class="btn btn-primary" id="save-security" disabled>
                        <?= icon('shield') ?> Ganti password
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>

<?php if ($avatarUrl): ?>
<!-- Modal Konfirmasi Hapus Foto -->
<div class="del-modal" id="del-modal" hidden role="alertdialog" aria-modal="true" aria-labelledby="del-title">
    <div class="del-dialog">
        <img src="<?= e($avatarUrl) ?>" alt="Foto profil saat ini">
        <h3 id="del-title">Hapus foto profil?</h3>
        <p>Fotomu akan diganti dengan inisial <strong><?= e(initials($row['name'] ?? 'Admin')) ?></strong>. Kamu bisa unggah foto baru kapan saja.</p>
        <form method="POST" action="/admin/profile/avatar/remove" id="del-form" class="del-btns">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="_redirect" value="<?= e($currentPath) ?>">
            <button type="submit" class="btn del-confirm" id="del-confirm">Ya, hapus foto</button>
            <button type="button" class="btn btn-outline btn-sm" id="del-cancel">Batal</button>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal Crop Foto -->
<div class="crop-modal" id="ed-crop-modal" hidden role="dialog" aria-modal="true" aria-labelledby="ed-crop-title">
    <div class="crop-dialog">
        <h3 id="ed-crop-title">Atur Foto Profil</h3>
        <p class="crop-sub">Geser foto dan atur zoom sampai posisinya pas di dalam lingkaran.</p>
        <div class="crop-stage" id="ed-crop-stage">
            <img id="ed-crop-img" alt="" draggable="false">
            <div class="crop-mask"></div>
        </div>
        <div class="crop-zoom">
            <button type="button" id="ed-crop-zout" aria-label="Perkecil">&minus;</button>
            <input type="range" id="ed-crop-zoom" min="1" max="4" step="0.01" value="1" aria-label="Zoom">
            <button type="button" id="ed-crop-zin" aria-label="Perbesar">+</button>
        </div>
        <p class="crop-tip">Tips: scroll mouse juga bisa untuk zoom (maks. <?= $maxMb ?> MB).</p>
        <div class="crop-btns">
            <button type="button" class="btn btn-outline btn-sm" id="ed-crop-reset">Reset</button>
            <button type="button" class="btn btn-outline btn-sm" id="ed-crop-cancel">Batal</button>
            <button type="button" class="btn btn-primary btn-sm" id="ed-crop-apply">Lanjut</button>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Simpan Foto -->
<div class="crop-modal" id="ed-confirm-modal" hidden role="dialog" aria-modal="true" aria-labelledby="ed-cf-title">
    <div class="crop-dialog cf-dialog">
        <div class="cf-preview">
            <img id="ed-cf-img" alt="Pratinjau foto profil baru">
            <span class="cf-badge"><?= icon('check') ?></span>
        </div>
        <h3 id="ed-cf-title">Pakai foto ini?</h3>
        <p class="crop-sub">Beginilah tampilan foto profilmu di TIF Hub. Foto lamamu akan diganti.</p>
        <div class="cf-btns">
            <button type="button" class="btn btn-primary" id="ed-cf-save">Ya, simpan foto</button>
            <div class="row">
                <button type="button" class="btn btn-outline btn-sm" id="ed-cf-again">Atur ulang</button>
                <button type="button" class="btn btn-outline btn-sm" id="ed-cf-cancel">Batal</button>
            </div>
        </div>
    </div>
</div>

<script nonce="<?= e(csp_nonce()) ?>">
(function () {
    var $ = function (id) { return document.getElementById(id); };

    /* ---------- 1. Hapus foto ---------- */
    var dm = $('del-modal');
    if (dm) {
        $('open-del').addEventListener('click', function () { dm.hidden = false; });
        $('del-cancel').addEventListener('click', function () { dm.hidden = true; });
        dm.addEventListener('mousedown', function (e) { if (e.target === dm) dm.hidden = true; });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') dm.hidden = true; });
        $('del-form').addEventListener('submit', function () {
            var b = $('del-confirm'); b.disabled = true; b.textContent = 'Menghapus…';
        });
    }

    /* ---------- 2. Tab Data Diri / Keamanan ---------- */
    var tabs = document.querySelectorAll('.ed-tab');
    function revealInside(panel) {
        if (!panel) return;
        panel.querySelectorAll('[data-reveal]').forEach(function (el) { el.classList.add('is-in'); });
    }
    function showTab(name, updateUrl) {
        tabs.forEach(function (t) {
            var on = t.getAttribute('data-tab') === name;
            t.classList.toggle('is-active', on);
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            if (on && updateUrl && t.getAttribute('data-url')) {
                try { history.replaceState(null, '', t.getAttribute('data-url')); } catch (e) {}
            }
        });
        ['profile', 'security'].forEach(function (n) {
            var panel = $('panel-' + n);
            if (!panel) return;
            var on = (n === name);
            panel.hidden = !on;
            if (on) revealInside(panel);
        });
    }
    tabs.forEach(function (t) {
        t.addEventListener('click', function () { showTab(t.getAttribute('data-tab'), true); });
    });
    revealInside($('panel-' + '<?= e($tab) ?>'));
    if ((location.hash === '#security' || location.hash === '#profile') && !document.querySelector('.fe-err')) {
        showTab(location.hash.slice(1), true);
    }

    /* ---------- 3. Simpan Biodata aktif saat ada perubahan ---------- */
    var fp = $('form-profile'), sp = $('save-profile'), dp = $('dirty-profile');
    if (fp && sp && dp) {
        var initial = {};
        ['name', 'email'].forEach(function (k) { initial[k] = fp.elements[k].value; });
        var startDirty = !!document.querySelector('#panel-profile .fe-err');
        function checkDirty() {
            var changed = startDirty;
            ['name', 'email'].forEach(function (k) {
                if (fp.elements[k].value.trim() !== initial[k].trim()) changed = true;
            });
            sp.disabled = !changed;
            dp.classList.toggle('is-show', changed);
        }
        fp.addEventListener('input', function () { startDirty = false; checkDirty(); });
        checkDirty();

        fp.addEventListener('submit', function (e) {
            var ok = true;
            fp.querySelectorAll('.js-err').forEach(function (n) { n.remove(); });
            fp.querySelectorAll('.is-invalid').forEach(function (n) { n.classList.remove('is-invalid'); });
            function bad(el, msg) {
                ok = false; el.classList.add('is-invalid');
                var s = document.createElement('span'); s.className = 'fe-err js-err'; s.textContent = msg;
                el.closest('.form-group').appendChild(s);
            }
            var nameEl = fp.elements.name, emailEl = fp.elements.email;
            if (nameEl.value.trim().length < 3) bad(nameEl, 'Nama minimal 3 karakter.');
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailEl.value.trim())) bad(emailEl, 'Format email tidak valid.');
            if (!ok) { e.preventDefault(); return; }
            sp.disabled = true; sp.textContent = 'Menyimpan…';
        });
    }

    /* ---------- 4. Tampil/Sembunyi & Kekuatan Password ---------- */
    document.querySelectorAll('.ed-eye').forEach(function (b) {
        b.addEventListener('click', function () {
            var inp = $(b.getAttribute('data-eye'));
            if (!inp) return;
            var show = inp.type === 'password';
            inp.type = show ? 'text' : 'password';
            b.classList.toggle('is-on', show);
            b.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        });
    });

    var cur = $('current_password'), pw = $('new_password'), pc = $('new_password_confirmation');
    var meter = $('pw-meter'), ptxt = $('pw-text'), pm = $('pw-match'), ss = $('save-security');
    if (cur && pw && pc && meter && ss) {
        var labels = ['-', 'Lemah', 'Cukup', 'Kuat', 'Sangat kuat'];
        function score(v) {
            if (!v) return 0;
            var s = 0;
            if (v.length >= 6) s++;
            if (v.length >= 10) s++;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
            if (/\d/.test(v) && /[^A-Za-z0-9]/.test(v)) s++;
            return Math.min(4, Math.max(v.length >= 6 ? 1 : 0, s));
        }
        function checkSec() {
            var s = score(pw.value);
            meter.setAttribute('data-s', s);
            ptxt.textContent = labels[s];
            if (pc.value === '') { pm.textContent = ''; pm.className = 'pw-match'; }
            else if (pc.value === pw.value) { pm.textContent = 'Password cocok'; pm.className = 'pw-match ok'; }
            else { pm.textContent = 'Password belum cocok'; pm.className = 'pw-match no'; }
            ss.disabled = !(cur.value !== '' && pw.value.length >= 8 && pw.value === pc.value);
        }
        [cur, pw, pc].forEach(function (i) { i.addEventListener('input', checkSec); });
        checkSec();
        $('form-security').addEventListener('submit', function () { ss.disabled = true; ss.textContent = 'Menyimpan…'; });
    }

    /* ---------- 5. Crop & Konfirmasi Foto Profil ---------- */
    var avForm = $('ed-avatar-form'), avInput = $('ed-avatar-input'), errBox = $('ed-avatar-error');
    var modal = $('ed-crop-modal'), stage = $('ed-crop-stage'), cimg = $('ed-crop-img'), zoomEl = $('ed-crop-zoom');
    var confirmModal = $('ed-confirm-modal'), cfImg = $('ed-cf-img'), cfSave = $('ed-cf-save');
    if (!avForm || !avInput || !modal || !confirmModal) return;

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
        try { var dt = new DataTransfer(); if (file) dt.items.add(file); avInput.files = dt.files; }
        catch (e) { if (!file) avInput.value = ''; }
    }
    function resetAll() {
        syncInput(null); avInput.value = '';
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
    function cancelAll() { closeModal(modal); closeModal(confirmModal); resetAll(); }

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
    $('ed-crop-zin').addEventListener('click', function () { setZoom(st.zoom + 0.2); });
    $('ed-crop-zout').addEventListener('click', function () { setZoom(st.zoom - 0.2); });
    $('ed-crop-reset').addEventListener('click', fit);
    $('ed-crop-cancel').addEventListener('click', cancelAll);
    window.addEventListener('resize', function () { if (!modal.hidden && st.w) fit(); });

    function toBlob(canvas, q) {
        return new Promise(function (res) { canvas.toBlob(res, 'image/jpeg', q); });
    }
    $('ed-crop-apply').addEventListener('click', async function () {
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
        avForm.submit();
    });
    $('ed-cf-again').addEventListener('click', function () {
        closeModal(confirmModal);
        if (sourceUrl) openCropper();
    });
    $('ed-cf-cancel').addEventListener('click', cancelAll);

    avInput.addEventListener('change', function () {
        var file = avInput.files && avInput.files[0];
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
