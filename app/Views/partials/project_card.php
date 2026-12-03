<?php
/** @var array $p  data proyek
 *  @var array $opts ['role' => string|null]  (opsional, untuk halaman profil) */
$taken = (int) ($p['member_count'] ?? 0) > 0;
$imgCount = (int) ($p['image_count'] ?? 0);
$studentSemesterId = (int) ($opts['student_semester_id'] ?? 0);
$sameSemester = !empty($p['is_all_semesters'])
    ? (array_key_exists('all_semesters_eligible', $opts)
        ? !empty($opts['all_semesters_eligible'])
        : $studentSemesterId > 0)
    : ($studentSemesterId > 0 && (int) ($p['semester_id'] ?? 0) === $studentSemesterId);
$userClaim = $opts['user_claim'] ?? null;
$claimedByCurrentUser = $userClaim && (int) ($userClaim['project_id'] ?? 0) === (int) ($p['id'] ?? 0);
?>
<article class="project-card">
    <a href="/projects/<?= e($p['slug']) ?>" class="thumb" aria-label="<?= e($p['title']) ?>">
        <?= project_thumb($p) ?>
        <?php if (!isset($opts['role'])): ?>
        <span class="thumb-status">
            <?php if ($taken): ?>
                <span class="badge badge-glass" style="color:#92400e">● Sudah Diklaim</span>
            <?php elseif (isset($p['is_claimable']) && !(int) $p['is_claimable']): ?>
                <span class="badge badge-glass" style="color:#64748b">● Tidak Dibuka</span>
            <?php else: ?>
                <span class="badge badge-glass" style="color:#065f46">● Tersedia</span>
            <?php endif; ?>
        </span>
        <?php endif; ?>
    </a>
    <div class="body">
        <div class="badges">
            <span class="badge badge-primary"><?= e($p['category_name'] ?? 'Lainnya') ?></span>
            <?php if (isset($opts['role'])): ?>
                <span class="badge badge-secondary"><?= e($opts['role']) ?></span>
            <?php else: ?>
                <span class="badge badge-secondary"><?= e($p['semester_name'] ?? '-') ?></span>
            <?php endif; ?>
        </div>
        <h3><?= e($p['title']) ?></h3>
        <p class="desc"><?= e($p['short_desc'] ?: truncate($p['description'] ?? '', 90)) ?></p>
        <div class="tech"><?= tech_tags($p['technologies'] ?? '') ?></div>
        <div class="actions">
            <a href="/projects/<?= e($p['slug']) ?>" class="btn btn-primary btn-sm btn-block">Lihat Detail →</a>
            <?php if (!empty($opts['show_claim'])): ?>
                <?php if ($claimedByCurrentUser): ?>
                    <a href="/claims/<?= (int) $userClaim['id'] ?>" class="btn btn-outline btn-sm btn-block">Lihat Tiket</a>
                <?php elseif ($taken): ?>
                    <button type="button" class="btn btn-outline btn-sm btn-block" disabled>Sudah Diklaim</button>
                <?php elseif (!$sameSemester): ?>
                    <button type="button" class="btn btn-outline btn-sm btn-block" disabled>Semester tidak sesuai</button>
                <?php elseif (!empty($opts['has_claim'])): ?>
                    <button type="button" class="btn btn-outline btn-sm btn-block" disabled>Sudah ada klaim aktif</button>
                <?php elseif (isset($p['is_claimable']) && !(int) $p['is_claimable']): ?>
                    <button type="button" class="btn btn-outline btn-sm btn-block" disabled>Klaim belum dibuka</button>
                <?php elseif (!empty($opts['war_active'])): ?>
                    <form method="POST" action="/projects/<?= (int) $p['id'] ?>/claim"
                          data-confirm="Proyek akan diklaim untuk akun atau kelompok aktif Anda."
                          data-confirm-title="Klaim proyek ini?"
                          data-confirm-ok="Ya, klaim proyek"
                          data-confirm-detail="<?= e($p['title']) ?>">
                        <input type="hidden" name="_token" value="<?= e($opts['csrf'] ?? \App\Core\Session::getCsrfToken()) ?>">
                        <button type="submit" class="btn btn-primary btn-sm btn-block">Klaim Proyek</button>
                    </form>
                <?php else: ?>
                    <button type="button" class="btn btn-outline btn-sm btn-block" disabled>Periode klaim ditutup</button>
                <?php endif; ?>
            <?php endif; ?>
            <?php if (!empty($opts['show_wishlist'])): ?>
                <?php if (!empty($opts['wishlisted'])): ?>
                    <form method="POST" action="/wishlists/<?= (int) $p['id'] ?>/remove" class="pc-wish-form"
                          data-confirm="Proyek ini akan dihapus dari daftar wishlist kamu."
                          data-confirm-title="Hapus dari wishlist?"
                          data-confirm-ok="Ya, hapus"
                          data-confirm-variant="danger"
                          data-confirm-detail="<?= e($p['title']) ?>">
                        <input type="hidden" name="_token" value="<?= e($opts['csrf'] ?? \App\Core\Session::getCsrfToken()) ?>">
                        <?php if (!empty($opts['back'])): ?><input type="hidden" name="_back" value="<?= e($opts['back']) ?>"><?php endif; ?>
                        <button type="submit" class="btn btn-outline btn-sm btn-block pc-wish-btn is-on">
                            <span class="pc-star" aria-hidden="true"><?= icon('bookmark-check') ?></span> Sudah di Wishlist
                        </button>
                    </form>
                <?php else: ?>
                    <form method="POST" action="/wishlists/<?= (int) $p['id'] ?>/add" class="pc-wish-form">
                        <input type="hidden" name="_token" value="<?= e($opts['csrf'] ?? \App\Core\Session::getCsrfToken()) ?>">
                        <?php if (!empty($opts['back'])): ?><input type="hidden" name="_back" value="<?= e($opts['back']) ?>"><?php endif; ?>
                        <button type="submit" class="btn btn-outline btn-sm btn-block pc-wish-btn">
                            <span class="pc-star" aria-hidden="true"><?= icon('bookmark') ?></span> Tambah ke Wishlist
                        </button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</article>
