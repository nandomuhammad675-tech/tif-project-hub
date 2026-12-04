<?php
/**
 * @var array $user
 * @var array $notifications
 * @var int   $page
 * @var int   $totalPages
 * @var int   $total
 * @var string $csrf
 */
$notifMeta = static function (string $type): array {
    return match ($type) {
        'war_started'                                     => ['zap', 'war'],
        'war_scheduled'                                   => ['calendar', 'info'],
        'war_closed'                                      => ['lock', 'warn'],
        'project_published'                               => ['box', 'info'],
        'wishlist_project_claimed'                        => ['bookmark', 'warn'],
        'integrity_published'                             => ['shield', 'info'],
        'violation_approved'                              => ['alert', 'danger'],
        'violation_rejected'                              => ['shield', 'success'],
        'claim_success', 'group_member_added'             => ['check-circle', 'success'],
        'group_invite'                                    => ['users', 'info'],
        'group_invite_rejected', 'group_invite_cancelled' => ['alert', 'warn'],
        'group_member_removed'                            => ['alert', 'danger'],
        default                                           => ['bell', 'info'],
    };
};
$unreadOnPage = 0;
foreach ($notifications as $n) {
    if (empty($n['is_read'])) { $unreadOnPage++; }
}
?>
<style>
    .nl-wrap { max-width: 820px; margin: 0 auto; }
    .nl-list { display: grid; gap: .65rem; }
    .nl-list form { margin: 0; }
    .nl-item {
        position: relative; width: 100%; display: flex; align-items: flex-start; gap: .9rem;
        text-align: left; font: inherit; color: inherit; cursor: pointer;
        padding: .95rem 1.05rem; background: #fff; border: 1px solid var(--border); border-radius: 16px;
        transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
    }
    .nl-item:hover { border-color: rgba(3,121,146,.35); box-shadow: 0 8px 22px rgba(3,121,146,.09); }
    .nl-item:focus-visible { outline: 3px solid rgba(3,121,146,.35); outline-offset: 2px; }
    .nl-item.is-unread { background: linear-gradient(135deg, #eef9fc, #ffffff); border-color: rgba(3,121,146,.28); }
    .nl-ico {
        flex: none; width: 42px; height: 42px; border-radius: 14px; display: grid; place-items: center;
        background: var(--primary-light); color: var(--primary-dark);
    }
    .nl-ico .ico { width: 20px; height: 20px; }
    .nl-ico.tone-success { background: #dcfce7; color: #15803d; }
    .nl-ico.tone-warn    { background: #fef3c7; color: #b45309; }
    .nl-ico.tone-danger  { background: #fee2e2; color: #b91c1c; }
    .nl-ico.tone-war     { background: linear-gradient(135deg, #fef08a, #facc15); color: #713f12; box-shadow: 0 4px 12px rgba(234, 179, 8, .32); }
    .nl-body { flex: 1; min-width: 0; }
    .nl-top { display: flex; align-items: baseline; justify-content: space-between; gap: .3rem 1rem; flex-wrap: wrap; }
    .nl-title { font-size: .95rem; font-weight: 700; overflow-wrap: anywhere; }
    .is-unread .nl-title { font-weight: 800; }
    .nl-time { font-size: .76rem; color: var(--muted); white-space: nowrap; }
    .nl-msg { margin-top: .25rem; font-size: .88rem; line-height: 1.55; color: var(--text); overflow-wrap: anywhere; }
    .nl-new {
        display: inline-block; margin-left: .45rem; padding: .08rem .5rem; border-radius: 999px; vertical-align: middle;
        font-size: .66rem; font-weight: 800; color: #fff; background: var(--primary);
    }
    .nl-summary { margin: 1rem 0 0; text-align: center; font-size: .82rem; color: var(--muted); }
    .nl-pager { display: flex; flex-wrap: wrap; justify-content: center; gap: .4rem; margin-top: .9rem; }
    .nl-pager a, .nl-pager span {
        min-width: 40px; height: 40px; padding: 0 .8rem; display: inline-flex; align-items: center; justify-content: center;
        border: 1px solid var(--border); border-radius: 12px; background: #fff; font-size: .86rem; font-weight: 700; color: var(--text);
    }
    .nl-pager a:hover { border-color: var(--primary); color: var(--primary); }
    .nl-pager .is-active { background: var(--primary); border-color: var(--primary); color: #fff; }
    .nl-pager .is-off { opacity: .45; }
    @media (max-width: 560px) {
        .nl-item { padding: .85rem .85rem; gap: .7rem; }
        .nl-ico { width: 38px; height: 38px; border-radius: 12px; }
        .nl-top { flex-direction: column; align-items: flex-start; gap: .1rem; }
    }
</style>

<div class="nl-wrap">
    <div class="page-head">
        <div>
            <h1>Semua Notifikasi</h1>
            <p>Kabar Project War, proyek baru, wishlist, pelanggaran, dan aktivitas kelompokmu.</p>
        </div>
        <?php if (!empty($notifications)): ?>
        <div>
            <form method="POST" action="/notifications/read-all">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                <button type="submit" class="btn btn-outline btn-sm"><?= icon('check-circle') ?> Tandai semua dibaca</button>
            </form>
        </div>
        <?php endif; ?>
    </div>

    <?php if (empty($notifications)): ?>
    <div class="card">
        <div class="empty-state">
            <div class="icon"><?= icon('bell') ?></div>
            <p><strong>Belum ada notifikasi.</strong></p>
            <p class="text-sm">Kabar jadwal Project War, proyek baru, klaim, dan kelompokmu akan muncul di sini.</p>
            <a href="/projects" class="btn btn-primary btn-sm" style="margin-top:1rem;">Jelajahi Proyek</a>
        </div>
    </div>
    <?php else: ?>
    <div class="nl-list">
        <?php foreach ($notifications as $n):
            [$ico, $tone] = $notifMeta((string) ($n['type'] ?? ''));
            $isUnread = empty($n['is_read']);
        ?>
        <form method="POST" action="/notifications/<?= (int) $n['id'] ?>/read">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
            <button type="submit" class="nl-item<?= $isUnread ? ' is-unread' : '' ?>">
                <span class="nl-ico tone-<?= e($tone) ?>"><?= icon($ico) ?></span>
                <span class="nl-body">
                    <span class="nl-top">
                        <strong class="nl-title"><?= e($n['title']) ?><?php if ($isUnread): ?><span class="nl-new">Baru</span><?php endif; ?></strong>
                        <small class="nl-time"><?= e(format_datetime($n['created_at'])) ?></small>
                    </span>
                    <span class="nl-msg" style="display:block;"><?= e($n['message']) ?></span>
                </span>
            </button>
        </form>
        <?php endforeach; ?>
    </div>

    <p class="nl-summary">Halaman <?= (int) $page ?> dari <?= max(1, (int) $totalPages) ?> &middot; <?= (int) $total ?> notifikasi</p>

    <?php if ($totalPages > 1): ?>
    <nav class="nl-pager" aria-label="Halaman notifikasi">
        <?php if ($page > 1): ?>
        <a href="/notifications?page=<?= (int) $page - 1 ?>" aria-label="Halaman sebelumnya">&larr; Sebelumnya</a>
        <?php else: ?>
        <span class="is-off">&larr; Sebelumnya</span>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $totalPages; $i++):
            if ($totalPages > 7 && $i !== 1 && $i !== $totalPages && abs($i - $page) > 1) {
                if (abs($i - $page) === 2) { echo '<span class="is-off">&hellip;</span>'; }
                continue;
            } ?>
        <a href="/notifications?page=<?= $i ?>" class="<?= $i === $page ? 'is-active' : '' ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
        <a href="/notifications?page=<?= (int) $page + 1 ?>" aria-label="Halaman berikutnya">Berikutnya &rarr;</a>
        <?php else: ?>
        <span class="is-off">Berikutnya &rarr;</span>
        <?php endif; ?>
    </nav>
    <?php endif; ?>
    <?php endif; ?>
</div>
