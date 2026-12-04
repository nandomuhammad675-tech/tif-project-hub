<style>
    .ticket-sheet { max-width: 520px; margin-left: auto; margin-right: auto; border: 2px dashed rgba(3,121,146,.35); }
    .ticket-tbl { width: 100%; font-size: .95rem; border-collapse: collapse; }
    .ticket-tbl td { padding: .45rem 0; vertical-align: top; overflow-wrap: anywhere; }
    .ticket-tbl td:first-child { width: 42%; padding-right: .75rem; }
    @media (max-width: 520px) {
        .ticket-tbl tr { display: grid; gap: .12rem; padding: .5rem 0; border-bottom: 1px dashed var(--border); }
        .ticket-tbl tr:last-child { border-bottom: 0; }
        .ticket-tbl td, .ticket-tbl td:first-child { width: 100%; padding: 0; font-size: .88rem; }
        .ticket-tbl td:first-child { font-size: .78rem; font-weight: 700; }
    }
</style>

<a href="/profile" class="back-link">← Kembali ke Profil</a>

<div class="card mt-2 ticket-sheet">
    <div style="text-align:center;margin-bottom:1rem;">
        <div style="font-size:2rem;">🎫</div>
        <h1 style="font-size:1.25rem;font-weight:800;margin:.25rem 0;">Tiket Digital Proyek</h1>
        <p class="text-muted text-sm">TIF Hub · Project War</p>
    </div>

    <table class="ticket-tbl">
        <tr><td class="text-muted">ID Tiket</td>
            <td><code style="font-weight:700;"><?= e($claim['ticket_code']) ?></code></td></tr>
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
