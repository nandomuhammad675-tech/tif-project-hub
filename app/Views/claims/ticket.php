<style>
    .ticket-sheet { max-width: 540px; margin-left: auto; margin-right: auto; border: 2px dashed rgba(3,121,146,.35); padding: 1.65rem 1.75rem; }
    .ticket-head { text-align: center; padding-bottom: 1.1rem; margin-bottom: 1rem; border-bottom: 2px dashed var(--border); position: relative; }
    .ticket-head-ico {
        width: 56px; height: 56px; margin: 0 auto .65rem; border-radius: 18px;
        display: grid; place-items: center; background: var(--grad); color: #fff;
        box-shadow: 0 12px 26px rgba(3,121,146,.28);
    }
    .ticket-head-ico svg { width: 26px; height: 26px; }
    .ticket-code-pill {
        display: inline-block; padding: .22rem .65rem; border-radius: 8px;
        background: var(--primary-light); color: var(--primary-dark);
        font-weight: 800; letter-spacing: .04em;
    }
    .ticket-tbl { width: 100%; font-size: .95rem; border-collapse: collapse; }
    .ticket-tbl td { padding: .5rem 0; vertical-align: top; overflow-wrap: anywhere; }
    .ticket-tbl td:first-child { width: 42%; padding-right: .75rem; }
    @media (max-width: 520px) {
        .ticket-sheet { padding: 1.25rem 1.15rem; }
        .ticket-tbl tr { display: grid; gap: .12rem; padding: .5rem 0; border-bottom: 1px dashed var(--border); }
        .ticket-tbl tr:last-child { border-bottom: 0; }
        .ticket-tbl td, .ticket-tbl td:first-child { width: 100%; padding: 0; font-size: .88rem; }
        .ticket-tbl td:first-child { font-size: .78rem; font-weight: 700; }
    }
</style>

<a href="/profile" class="back-link">← Kembali ke Profil</a>

<div class="card mt-2 ticket-sheet">
    <div class="ticket-head">
        <div class="ticket-head-ico"><?= icon('ticket') ?></div>
        <h1 style="font-size:1.3rem;font-weight:800;margin:.2rem 0;">Tiket Digital Proyek</h1>
        <p class="text-muted text-sm" style="margin:0;">TIF Hub &middot; Project War</p>
    </div>

    <table class="ticket-tbl">
        <tr><td class="text-muted">ID Tiket</td>
            <td><code class="ticket-code-pill"><?= e($claim['ticket_code']) ?></code></td></tr>
        <tr><td class="text-muted"><?= !empty($claim['group_id']) ? 'Nama kelompok' : 'Pemilik klaim' ?></td>
            <td><?= e($claim['group_name'] ?? $claim['student_name'] ?? $user['name']) ?><?= empty($claim['group_id']) && !empty($claim['student_nim']) ? ' · NIM ' . e($claim['student_nim']) : '' ?></td></tr>
        <?php if (!empty($claim['group_members'])): ?>
        <tr><td class="text-muted">Anggota</td>
            <td><?= e($claim['group_members']) ?></td></tr>
        <?php endif; ?>
        <tr><td class="text-muted">Semester</td>
            <td><?= e($claim['semester_name'] ?? '-') ?><?= !empty($claim['academic_year']) ? ' · ' . e($claim['academic_year']) : '' ?><?= !empty($claim['claimed_term']) ? ' · ' . e($claim['claimed_term']) : '' ?></td></tr>
        <tr><td class="text-muted">Nama proyek</td>
            <td style="font-weight:600;"><?= e($claim['project_title']) ?></td></tr>
        <?php if (!empty($claim['category_name'])): ?>
        <tr><td class="text-muted">Kategori</td>
            <td><?= e($claim['category_name']) ?></td></tr>
        <?php endif; ?>
        <tr><td class="text-muted">Tanggal & waktu klaim</td>
            <td><?= e(format_datetime($claim['claimed_at'])) ?></td></tr>
        <tr><td class="text-muted">Status</td>
            <td>
                <?php if (($claim['status'] ?? '') === 'claimed'): ?>
                    <span class="badge badge-success">Terklaim</span>
                <?php else: ?>
                    <span class="badge badge-secondary"><?= e($claim['status']) ?></span>
                <?php endif; ?>
            </td></tr>
    </table>
</div>
