<?php
/**
 * @var array $user
 * @var array $notifications
 * @var int   $page
 * @var int   $totalPages
 * @var int   $total
 * @var string $csrf
 */
?>

<div class="page-head">
    <div>
        <h1>Semua Notifikasi</h1>
        <p>Riwayat aktivitas, undangan, dan pembaruan kelompok Anda.</p>
    </div>
    <div>
        <form method="POST" action="/notifications/read-all">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
            <button type="submit" class="btn btn-outline btn-sm"><?= icon('check-circle') ?> Tandai Semua Dibaca</button>
        </form>
    </div>
</div>

<div class="card">
    <?php if (empty($notifications)): ?>
    <div class="empty-state">
        <div class="icon"><?= icon('bell') ?></div>
        <p><strong>Belum ada notifikasi.</strong></p>
        <p class="text-sm">Aktivitas penting terkait klaim proyek dan kelompok akan muncul di sini.</p>
    </div>
    <?php else: ?>
    <div style="display:grid;gap:0.75rem;">
        <?php foreach ($notifications as $n): ?>
        <form method="POST" action="/notifications/<?= (int) $n['id'] ?>/read" style="margin:0;">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
            <button type="submit" class="notif-item<?= !empty($n['is_read']) ? '' : ' unread' ?>" style="width:100%;text-align:left;border:1px solid var(--border);border-radius:12px;background:<?= !empty($n['is_read']) ? '#fff' : '#f0f9ff' ?>;font:inherit;color:inherit;">
                <span style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;">
                    <strong><?= e($n['title']) ?></strong>
                    <small class="text-muted"><?= e(format_datetime($n['created_at'])) ?></small>
                </span>
                <span style="display:block;margin:0.25rem 0 0;font-size:0.9rem;color:var(--text);font-weight:400;"><?= e($n['message']) ?></span>
            </button>
        </form>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="/notifications?page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>
