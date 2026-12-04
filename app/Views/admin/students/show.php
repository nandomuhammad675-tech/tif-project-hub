<?php
use App\Helpers\ImageUploader;
$studentAvatar = ImageUploader::avatarUrl($student['avatar'] ?? null);
$isActive = ($student['status'] ?? '') === 'active';
?>
<style>
    .st-grid {
        display: grid;
        grid-template-columns: 330px 1fr;
        gap: 1.35rem;
        align-items: start;
    }
    .st-id {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 22px;
        overflow: hidden;
        box-shadow: var(--shadow-sm);
    }
    .st-cover {
        position: relative;
        height: 112px;
        background: linear-gradient(135deg, #014358 0%, #037992 55%, #2cb5d0 100%);
        overflow: hidden;
    }
    .st-cover::before,
    .st-cover::after {
        content: '';
        position: absolute;
        border-radius: 50%;
        pointer-events: none;
    }
    .st-cover::before {
        width: 190px;
        height: 190px;
        right: -50px;
        top: -70px;
        background: radial-gradient(circle, rgba(255, 255, 255, .24), transparent 68%);
        animation: stBlob 7s ease-in-out infinite alternate;
    }
    .st-cover::after {
        width: 140px;
        height: 140px;
        left: -40px;
        bottom: -75px;
        background: radial-gradient(circle, rgba(127, 214, 232, .32), transparent 68%);
        animation: stBlob 9s ease-in-out infinite alternate-reverse;
    }
    .st-id-body {
        padding: 0 1.4rem 1.45rem;
        text-align: center;
    }
    .st-av-ring {
        position: relative;
        width: 102px;
        height: 102px;
        margin: -51px auto .85rem;
        padding: 4px;
        border-radius: 50%;
        background: linear-gradient(135deg, #2cb5d0, #015e7a, #7fd6e8);
        box-shadow: 0 12px 26px rgba(1, 94, 122, .22);
    }
    .st-av {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        overflow: hidden;
        background: linear-gradient(135deg, #015e7a, #2cb5d0);
        color: #fff;
        display: grid;
        place-items: center;
        font-size: 1.85rem;
        font-weight: 800;
        border: 3px solid #fff;
    }
    .st-av img { width: 100%; height: 100%; object-fit: cover; }
    .st-name {
        margin: 0;
        font-size: 1.15rem;
        font-weight: 800;
        color: var(--ink);
        letter-spacing: -.015em;
    }
    .st-email {
        margin: .25rem 0 .7rem;
        font-size: .82rem;
        color: var(--muted);
        word-break: break-word;
    }
    .st-mini {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: .6rem;
        margin-top: 1.1rem;
        padding-top: 1rem;
        border-top: 1px solid var(--border);
    }
    .st-mini-box {
        background: #f8fbfd;
        border: 1px solid var(--border);
        border-radius: 14px;
        padding: .65rem .5rem;
        transition: transform .22s ease, border-color .22s ease;
    }
    .st-mini-box:hover {
        transform: translateY(-2px);
        border-color: var(--primary-300);
    }
    .st-mini-box small {
        display: block;
        font-size: .68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: var(--muted);
    }
    .st-mini-box strong {
        display: block;
        margin-top: .18rem;
        font-size: .98rem;
        font-weight: 800;
        color: var(--primary-dark);
    }

    .st-panel {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 22px;
        padding: 1.45rem 1.55rem;
        box-shadow: var(--shadow-sm);
    }
    .st-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        padding-bottom: .95rem;
        margin-bottom: .95rem;
        border-bottom: 1px solid var(--border);
    }
    .st-panel-head h2 {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--ink);
    }
    .st-rows {
        display: grid;
        gap: .45rem;
    }
    .st-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        padding: .72rem .9rem;
        border-radius: 14px;
        border: 1px solid transparent;
        background: #fafdff;
        transition: transform .2s ease, background .2s ease, border-color .2s ease;
    }
    .st-row:hover {
        transform: translateX(3px);
        background: #f0f9fc;
        border-color: rgba(3, 121, 146, .2);
    }
    .st-row-lbl {
        display: inline-flex;
        align-items: center;
        gap: .65rem;
        font-size: .84rem;
        font-weight: 700;
        color: var(--muted);
    }
    .st-row-ico {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        background: #e7f6fa;
        color: var(--primary);
        flex-shrink: 0;
    }
    .st-row-ico svg { width: 16px; height: 16px; }
    .st-row-val {
        font-size: .9rem;
        font-weight: 700;
        color: var(--ink);
        word-break: break-word;
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        flex-wrap: wrap;
    }
    .st-note {
        margin-top: 1.05rem;
        padding: .82rem 1rem;
        border-radius: 14px;
        background: linear-gradient(135deg, #f0f9fc, #f8fcfd);
        border: 1px solid #ccebf3;
        display: flex;
        align-items: flex-start;
        gap: .6rem;
        font-size: .81rem;
        color: #0e4a5c;
        line-height: 1.45;
    }
    .st-note svg { width: 17px; height: 17px; flex-shrink: 0; margin-top: 1px; color: var(--primary); }

    @keyframes stBlob {
        from { transform: translate(0, 0) scale(1); }
        to { transform: translate(-12px, 8px) scale(1.08); }
    }
    @media (max-width: 860px) {
        .st-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 560px) {
        .st-panel { padding: 1.05rem; border-radius: 18px; }
        .st-id { border-radius: 18px; }
        .st-id-body { padding: 0 1rem 1.15rem; }
        .st-row { flex-direction: column; align-items: flex-start; gap: .3rem; }
    }
    @media (prefers-reduced-motion: reduce) {
        .st-cover::before, .st-cover::after { animation: none; }
        .st-mini-box, .st-row { transition: none; }
    }
</style>

<a href="/admin/students" class="back-link"><?= icon('arrow-left') ?> Kembali ke daftar mahasiswa</a>

<div class="adm-head adm-spot mt-2" data-reveal="up">
    <div class="adm-head-main">
        <div class="adm-head-ico"><?= icon('user') ?></div>
        <div>
            <h1>Detail Mahasiswa</h1>
            <p>Informasi profil dan identitas akademik terdaftar mahasiswa (mode lihat).</p>
        </div>
    </div>
    <div class="adm-head-actions">
        <?php if ($isActive): ?>
            <span class="adm-badge adm-badge-success"><span class="adm-badge-dot"></span> Akun Aktif</span>
        <?php else: ?>
            <span class="adm-badge adm-badge-muted"><span class="adm-badge-dot"></span> Akun Nonaktif</span>
        <?php endif; ?>
        <a href="/admin/students/<?= (int) $student['id'] ?>/edit" class="btn btn-outline"><?= icon('edit') ?> Edit Mahasiswa</a>
    </div>
</div>

<div class="st-grid">
    <aside class="st-id adm-spot" data-reveal="left" data-delay="0.06">
        <div class="st-cover"></div>
        <div class="st-id-body">
            <div class="st-av-ring">
                <div class="st-av">
                    <?php if ($studentAvatar): ?>
                        <img src="<?= e($studentAvatar) ?>" alt="Foto <?= e($student['name']) ?>">
                    <?php else: ?>
                        <?= e(initials($student['name'])) ?>
                    <?php endif; ?>
                </div>
            </div>
            <h2 class="st-name"><?= e($student['name']) ?></h2>
            <p class="st-email"><?= e($student['email']) ?></p>

            <?php if (!empty($student['nim'])): ?>
                <button type="button" class="adm-copy" data-copy="<?= e($student['nim']) ?>" title="Klik untuk menyalin NIM">
                    <?= icon('id-card') ?> <?= e($student['nim']) ?>
                </button>
            <?php endif; ?>

            <div class="st-mini">
                <div class="st-mini-box">
                    <small>Semester</small>
                    <strong><?= e($student['semester_display'] ?? 'Perlu dilengkapi Admin') ?></strong>
                </div>
                <div class="st-mini-box">
                    <small>Kelas</small>
                    <strong><?= e($student['class'] ?: '-') ?></strong>
                </div>
            </div>
        </div>
    </aside>

    <section class="st-panel adm-spot" data-reveal="right" data-delay="0.1">
        <div class="st-panel-head">
            <h2>Informasi Akun &amp; Akademik</h2>
            <span class="text-xs text-muted">ID #<?= (int) ($student['id'] ?? 0) ?></span>
        </div>

        <div class="st-rows">
            <div class="st-row">
                <span class="st-row-lbl"><span class="st-row-ico"><?= icon('user') ?></span> Nama Lengkap</span>
                <span class="st-row-val"><?= e($student['name']) ?></span>
            </div>
            <div class="st-row">
                <span class="st-row-lbl"><span class="st-row-ico"><?= icon('id-card') ?></span> NIM</span>
                <span class="st-row-val">
                    <?php if (!empty($student['nim'])): ?>
                        <button type="button" class="adm-copy" data-copy="<?= e($student['nim']) ?>"><?= e($student['nim']) ?></button>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </span>
            </div>
            <div class="st-row">
                <span class="st-row-lbl"><span class="st-row-ico"><?= icon('mail') ?></span> Email</span>
                <span class="st-row-val">
                    <button type="button" class="adm-copy" data-copy="<?= e($student['email']) ?>"><?= e($student['email']) ?></button>
                </span>
            </div>
            <div class="st-row">
                <span class="st-row-lbl"><span class="st-row-ico"><?= icon('users-class') ?></span> Kelas</span>
                <span class="st-row-val"><?= e($student['class'] ?: '-') ?></span>
            </div>
            <div class="st-row">
                <span class="st-row-lbl"><span class="st-row-ico"><?= icon('calendar') ?></span> Angkatan / Awal Masuk</span>
                <span class="st-row-val">
                    <?php if (!empty($student['admission_year'])): ?>
                        <?= e($student['admission_year']) ?> / <?= e($student['entry_term'] ?: 'Ganjil') ?>
                    <?php else: ?>
                        Perlu dilengkapi Admin
                    <?php endif; ?>
                </span>
            </div>
            <div class="st-row">
                <span class="st-row-lbl"><span class="st-row-ico"><?= icon('graduation') ?></span> Program Studi</span>
                <span class="st-row-val"><?= !empty($student['program']) ? e($student['program']) : 'Perlu dilengkapi Admin' ?></span>
            </div>
            <div class="st-row">
                <span class="st-row-lbl"><span class="st-row-ico"><?= icon('graduation') ?></span> Semester Otomatis</span>
                <span class="st-row-val"><?= e($student['semester_display'] ?? 'Perlu dilengkapi Admin') ?></span>
            </div>
            <div class="st-row">
                <span class="st-row-lbl"><span class="st-row-ico"><?= icon('shield') ?></span> Status Mahasiswa</span>
                <span class="st-row-val"><?= e(str_replace('_', ' ', ucfirst($student['academic_status'] ?? 'aktif'))) ?></span>
            </div>
            <div class="st-row">
                <span class="st-row-lbl"><span class="st-row-ico"><?= icon('shield') ?></span> Status Akun</span>
                <span class="st-row-val">
                    <?php if ($isActive): ?>
                        <span class="adm-badge adm-badge-success"><span class="adm-badge-dot"></span> Aktif</span>
                    <?php else: ?>
                        <span class="adm-badge adm-badge-muted"><span class="adm-badge-dot"></span> Nonaktif</span>
                    <?php endif; ?>
                </span>
            </div>
            <div class="st-row">
                <span class="st-row-lbl"><span class="st-row-ico"><?= icon('calendar') ?></span> Terdaftar Pada</span>
                <span class="st-row-val"><?= format_datetime($student['created_at'] ?? null) ?></span>
            </div>
        </div>

        <div class="st-note">
            <?= icon('shield') ?>
            <span>Password tidak ditampilkan di halaman ini. Password awal dan hasil reset menggunakan NIM; mahasiswa dapat menggantinya melalui Profil → Keamanan.</span>
        </div>

        <form method="POST" action="/admin/students/<?= (int) $student['id'] ?>/reset-password"
              data-confirm="Password akan diganti dan password lama tidak dapat digunakan."
              data-confirm-title="Reset password mahasiswa?"
              data-confirm-ok="Ya, reset password"
              data-confirm-variant="danger">
            <input type="hidden" name="_token" value="<?= e(\App\Core\Session::getCsrfToken()) ?>">
            <button type="submit" class="btn btn-outline mt-2">Reset Password</button>
        </form>
    </section>
</div>
