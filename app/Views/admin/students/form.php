<?php
$isEdit = is_array($student ?? null);
$values = array_merge($student ?? [], $old ?? []);
$action = $isEdit ? '/admin/students/' . (int) $student['id'] : '/admin/students';
$academicStatuses = [
    'aktif' => 'Aktif',
    'tidak_aktif' => 'Tidak Aktif',
    'mengundurkan_diri' => 'Mengundurkan Diri',
    'belum_membayar_ukt' => 'Belum Membayar UKT',
];
$fieldError = static fn(string $name): string => (string) (($errors[$name] ?? ''));
?>
<style>
    .student-form { padding: clamp(1.1rem, 3vw, 1.6rem); }
    .student-form .form-grid { align-items: start; column-gap: 1.35rem; }
    .student-form .form-group { min-width: 0; }
    .student-form .form-control { min-height: 44px; background-color: var(--surface); }
    .student-form .form-control:focus { background-color: #fff; }
    .student-form #semester-preview {
        display: flex;
        align-items: center;
        min-height: 54px;
        border: 1px dashed #b5dce6;
        border-radius: 14px;
        background: linear-gradient(135deg, #f3fbfd, #f9fcfd);
        color: var(--ink);
    }
    .student-form-actions { display: flex; align-items: center; gap: .75rem; flex-wrap: wrap; }
    @media (max-width: 600px) {
        .student-form { border-radius: 16px; }
        .student-form-actions .btn { width: 100%; justify-content: center; min-height: 44px; }
    }
</style>

<a href="<?= $isEdit ? '/admin/students/' . (int) $student['id'] : '/admin/students' ?>" class="back-link">
    <?= icon('arrow-left') ?> Kembali
</a>

<div class="adm-head adm-spot mt-2">
    <div class="adm-head-main">
        <div class="adm-head-ico"><?= icon('users') ?></div>
        <div>
            <h1><?= $isEdit ? 'Edit Mahasiswa' : 'Tambah Mahasiswa' ?></h1>
            <p>Akun login dibuat dan dikelola oleh Admin. Password awal menggunakan NIM; mahasiswa dapat menggantinya melalui Profil → Keamanan.</p>
        </div>
    </div>
</div>

<?php if (!empty($errors['_'])): ?>
    <div class="alert alert-error"><?= e($errors['_']) ?></div>
<?php endif; ?>

<form method="POST" action="<?= e($action) ?>" class="adm-table-card student-form"
      <?= $isEdit ? 'data-confirm="Perubahan data akan diterapkan ke profil mahasiswa. Riwayat yang sudah tercatat tetap dipertahankan." data-confirm-title="Simpan perubahan mahasiswa?" data-confirm-ok="Simpan"' : '' ?>>
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <div class="form-grid">
        <div class="form-group">
            <label for="name">Nama lengkap *</label>
            <input id="name" name="name" class="form-control" required maxlength="100" autocomplete="name" value="<?= e($values['name'] ?? '') ?>">
            <?php if ($fieldError('name')): ?><small class="text-danger"><?= e($fieldError('name')) ?></small><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="nim">NIM *</label>
            <input id="nim" name="nim" class="form-control" required maxlength="20" autocomplete="off" value="<?= e($values['nim'] ?? '') ?>">
            <?php if ($fieldError('nim')): ?><small class="text-danger"><?= e($fieldError('nim')) ?></small><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="email">Email *</label>
            <input id="email" name="email" class="form-control" type="email" required maxlength="150" autocomplete="email" value="<?= e($values['email'] ?? '') ?>">
            <?php if ($fieldError('email')): ?><small class="text-danger"><?= e($fieldError('email')) ?></small><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="program">Program studi *</label>
            <input id="program" name="program" class="form-control" required maxlength="150" value="<?= e($values['program'] ?? '') ?>">
            <?php if ($fieldError('program')): ?><small class="text-danger"><?= e($fieldError('program')) ?></small><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="class">Kelas (opsional)</label>
            <input id="class" name="class" class="form-control" maxlength="20" value="<?= e($values['class'] ?? '') ?>">
            <?php if ($fieldError('class')): ?><small class="text-danger"><?= e($fieldError('class')) ?></small><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="golongan">Golongan (opsional)</label>
            <input id="golongan" name="golongan" class="form-control" maxlength="20" value="<?= e($values['golongan'] ?? '') ?>">
            <?php if ($fieldError('golongan')): ?><small class="text-danger"><?= e($fieldError('golongan')) ?></small><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="admission_year">Tahun angkatan *</label>
            <input id="admission_year" name="admission_year" class="form-control" type="number" min="2000" max="<?= (int) date('Y') + 1 ?>"
                   required value="<?= e($values['admission_year'] ?? '') ?>">
            <?php if ($fieldError('admission_year')): ?><small class="text-danger"><?= e($fieldError('admission_year')) ?></small><?php endif; ?>
        </div>
        <?php if ($isEdit): ?>
            <div class="form-group">
                <label for="entry_term">Semester awal masuk</label>
                <select id="entry_term" name="entry_term" class="form-control">
                    <?php foreach (['Ganjil', 'Genap'] as $term): ?>
                        <option value="<?= e($term) ?>" <?= ($values['entry_term'] ?? 'Ganjil') === $term ? 'selected' : '' ?>><?= e($term) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted">Default mahasiswa adalah Ganjil. Ubah ke Genap hanya jika mahasiswa memang mulai kuliah pada semester Genap.</small>
                <?php if ($fieldError('entry_term')): ?><small class="text-danger"><?= e($fieldError('entry_term')) ?></small><?php endif; ?>
            </div>
        <?php else: ?>
            <input type="hidden" name="entry_term" value="Ganjil">
        <?php endif; ?>
        <div class="form-group">
            <label for="academic_status">Status mahasiswa *</label>
            <select id="academic_status" name="academic_status" class="form-control" required>
                <?php foreach ($academicStatuses as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= ($values['academic_status'] ?? 'aktif') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($fieldError('academic_status')): ?><small class="text-danger"><?= e($fieldError('academic_status')) ?></small><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="status">Status akun login *</label>
            <select id="status" name="status" class="form-control" required>
                <option value="active" <?= ($values['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Aktif</option>
                <option value="inactive" <?= ($values['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
            <?php if ($fieldError('status')): ?><small class="text-danger"><?= e($fieldError('status')) ?></small><?php endif; ?>
        </div>
        <div class="form-group" style="grid-column:1/-1">
            <span id="semester-preview-label" style="display:block;font-weight:700;margin-bottom:.45rem">Semester</span>
            <div id="semester-preview" class="adm-empty" role="status" aria-labelledby="semester-preview-label"
                 data-active-year="<?= e($academicPeriod['academic_year'] ?? '') ?>"
                 data-active-term="<?= e($academicPeriod['term'] ?? '') ?>"
                 style="padding:.9rem 1rem;text-align:left">
                Masukkan tahun angkatan untuk melihat hasil perhitungan.
            </div>
        </div>
    </div>
    <p class="text-muted mt-2">
        Semester dihitung otomatis berdasarkan angkatan dan kalender akademik resmi yang telah dikonfigurasi Admin.
        Mahasiswa baru secara default dianggap mulai pada semester Ganjil.
    </p>
    <div class="student-form-actions mt-3">
        <button type="submit" class="btn btn-primary">
            <?= $isEdit ? 'Simpan Perubahan' : 'Buat Akun Mahasiswa' ?>
        </button>
    </div>
</form>

<script nonce="<?= e(csp_nonce()) ?>">
(function () {
    var admissionYear = document.getElementById('admission_year');
    var entryTerm = document.getElementById('entry_term');
    var preview = document.getElementById('semester-preview');
    if (!admissionYear || !preview) return;

    function updateSemesterPreview() {
        var activeYear = preview.dataset.activeYear || '';
        var activeTerm = preview.dataset.activeTerm || '';
        var match = /^(\d{4})\/(\d{4})$/.exec(activeYear);
        var intakeYear = Number(admissionYear.value);
        var intakeTerm = entryTerm ? entryTerm.value : 'Ganjil';

        if (!match || Number(match[2]) !== Number(match[1]) + 1
            || !/^\d{4}$/.test(admissionYear.value)
            || !['Ganjil', 'Genap'].includes(intakeTerm)) {
            preview.textContent = 'Masukkan tahun angkatan untuk melihat hasil perhitungan.';
            return;
        }

        var entryIndex = intakeYear * 2 + (intakeTerm === 'Genap' ? 1 : 0);
        var activeIndex = Number(match[1]) * 2 + (activeTerm === 'Genap' ? 1 : 0);
        var semester = activeIndex - entryIndex + 1;
        if (semester < 1) {
            preview.textContent = 'Belum Memulai pada periode akademik aktif.';
        } else if (semester > 8) {
            preview.textContent = 'Semester ' + semester + ' (di luar rentang semester program S1).';
        } else {
            preview.textContent = 'Semester ' + semester;
        }
    }

    admissionYear.addEventListener('input', updateSemesterPreview);
    if (entryTerm) entryTerm.addEventListener('change', updateSemesterPreview);
    updateSemesterPreview();
})();
</script>
