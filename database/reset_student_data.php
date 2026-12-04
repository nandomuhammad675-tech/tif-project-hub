<?php
/**
 * Reset data mahasiswa TIF Hub secara terkontrol.
 *
 * Default (dry run):
 *   php database/reset_student_data.php
 *
 * Eksekusi setelah backup dan ringkasan ditinjau:
 *   php database/reset_student_data.php --execute --confirm=RESET_MAHASISWA
 *
 * Script ini mempertahankan Admin, proyek, kategori, foto proyek, semester,
 * kalender akademik, pengaturan, dan dokumen integritas. Tiket bantuan milik
 * Admin dipertahankan; hanya tiket yang dibuat mahasiswa beserta balasan/
 * lampiran terkait mahasiswa yang dihapus.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Script ini hanya boleh dijalankan dari CLI.\n";
    exit(1);
}

$root = dirname(__DIR__);
$envFile = $root . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        putenv(trim($key) . '=' . trim($value, " \t\n\r\0\x0B\"'"));
    }
}

$config = require $root . '/config/database.php';
$options = getopt('', ['execute', 'confirm::', 'backup::', 'help']);
if (isset($options['help'])) {
    echo "Gunakan: php database/reset_student_data.php [--execute --confirm=RESET_MAHASISWA] [--backup=path]\n";
    exit(0);
}

$execute = isset($options['execute']);
$confirmation = (string) ($options['confirm'] ?? '');
$expectedDatabase = 'tif_hub';

$dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['dbname']};charset={$config['charset']}";

try {
    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
} catch (Throwable $e) {
    fwrite(STDERR, "DIBATALKAN: koneksi database gagal: {$e->getMessage()}\n");
    exit(1);
}

$tableExists = static function (PDO $pdo, string $database, string $table): bool {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ? AND table_name = ?'
    );
    $stmt->execute([$database, $table]);
    return (int) $stmt->fetchColumn() === 1;
};
$count = static function (PDO $pdo, string $sql): int {
    return (int) $pdo->query($sql)->fetchColumn();
};

$requiredTables = [
    'users', 'projects', 'categories', 'project_groups', 'project_group_members',
    'group_invitations', 'project_claims', 'project_members', 'wishlists',
    'claim_violations', 'tickets', 'ticket_replies', 'ticket_attachments',
];
foreach ($requiredTables as $table) {
    if (!$tableExists($pdo, (string) $config['dbname'], $table)) {
        fwrite(STDERR, "DIBATALKAN: tabel wajib '{$table}' tidak ditemukan. Skema database belum lengkap.\n");
        exit(1);
    }
}

$optionalTables = [
    'notifications', 'academic_period_calendar', 'academic_period_settings',
    'active_academic_period_state', 'integrity_documents', 'war_settings', 'project_images', 'semesters',
];
$available = array_fill_keys($requiredTables, true);
foreach ($optionalTables as $table) {
    $available[$table] = $tableExists($pdo, (string) $config['dbname'], $table);
}

$studentFilter = "role = 'mahasiswa'";
$studentIds = 'SELECT id FROM users WHERE role = \'mahasiswa\'';
$studentTickets = "SELECT t.id FROM tickets t JOIN users owner ON owner.id = t.user_id WHERE owner.role = 'mahasiswa'";
$studentReplies = "SELECT r.id FROM ticket_replies r JOIN users author ON author.id = r.user_id WHERE author.role = 'mahasiswa'";

$targets = [
    'Akun mahasiswa' => "SELECT COUNT(*) FROM users WHERE {$studentFilter}",
    'Kelompok proyek' => 'SELECT COUNT(*) FROM project_groups',
    'Anggota kelompok' => 'SELECT COUNT(*) FROM project_group_members',
    'Undangan kelompok' => 'SELECT COUNT(*) FROM group_invitations',
    'Klaim proyek' => 'SELECT COUNT(*) FROM project_claims',
    'Anggota proyek' => 'SELECT COUNT(*) FROM project_members',
    'Wishlist mahasiswa' => 'SELECT COUNT(*) FROM wishlists',
    'Pelanggaran klaim mahasiswa' => "SELECT COUNT(*) FROM claim_violations WHERE user_id IN ({$studentIds})",
    'Tiket bantuan milik mahasiswa' => "SELECT COUNT(*) FROM tickets t JOIN users owner ON owner.id = t.user_id WHERE owner.role = 'mahasiswa'",
    'Balasan terkait mahasiswa' => "SELECT COUNT(*) FROM ticket_replies r LEFT JOIN users author ON author.id = r.user_id LEFT JOIN tickets t ON t.id = r.ticket_id LEFT JOIN users owner ON owner.id = t.user_id WHERE author.role = 'mahasiswa' OR owner.role = 'mahasiswa'",
    'Lampiran terkait mahasiswa' => "SELECT COUNT(*) FROM ticket_attachments a LEFT JOIN users uploader ON uploader.id = a.uploaded_by LEFT JOIN tickets t ON t.id = a.ticket_id LEFT JOIN users owner ON owner.id = t.user_id LEFT JOIN ticket_replies r ON r.id = a.reply_id LEFT JOIN users replier ON replier.id = r.user_id WHERE uploader.role = 'mahasiswa' OR owner.role = 'mahasiswa' OR replier.role = 'mahasiswa'",
];
if ($available['notifications']) {
    $targets['Notifikasi mahasiswa'] = "SELECT COUNT(*) FROM notifications WHERE user_id IN ({$studentIds})";
}

$preserve = [
    'Akun admin' => "SELECT COUNT(*) FROM users WHERE role = 'admin'",
    'Proyek' => 'SELECT COUNT(*) FROM projects',
    'Kategori' => 'SELECT COUNT(*) FROM categories',
];
foreach ([
    'Foto proyek' => 'project_images',
    'Semester' => 'semesters',
    'Kalender akademik' => 'academic_period_calendar',
    'Pengaturan periode akademik' => 'academic_period_settings',
    'Status periode akademik' => 'active_academic_period_state',
    'Dokumen integritas' => 'integrity_documents',
    'Pengaturan war' => 'war_settings',
] as $label => $table) {
    if ($available[$table] ?? false) {
        $preserve[$label] = "SELECT COUNT(*) FROM `{$table}`";
    }
}

if (!in_array(strtolower((string) (getenv('APP_ENV') ?: '')), ['local', 'development', 'testing'], true)) {
    fwrite(STDERR, "DIBATALKAN: APP_ENV harus local, development, atau testing. Jangan jalankan reset pada environment yang tidak teridentifikasi sebagai pengembangan.\n");
    exit(1);
}
if ((string) $config['dbname'] !== $expectedDatabase) {
    fwrite(STDERR, "DIBATALKAN: database '{$config['dbname']}' bukan '{$expectedDatabase}'. Periksa konfigurasi.\n");
    exit(1);
}
if ($execute && $confirmation !== 'RESET_MAHASISWA') {
    fwrite(STDERR, "DIBATALKAN: sertakan --confirm=RESET_MAHASISWA untuk mengeksekusi.\n");
    exit(1);
}

$adminCount = $count($pdo, $preserve['Akun admin']);
if ($adminCount <= 0) {
    fwrite(STDERR, "DIBATALKAN: tidak ada akun Admin yang akan dipertahankan.\n");
    exit(1);
}

$beforePreserve = [];
echo "=== PREFLIGHT RESET DATA MAHASISWA ===\n";
echo "Database : {$config['dbname']} @ {$config['host']}:{$config['port']}\n";
echo 'Mode     : ' . ($execute ? "EKSEKUSI\n" : "DRY RUN (tidak mengubah data)\n");
echo "\nTarget pembersihan:\n";
foreach ($targets as $label => $sql) {
    echo sprintf("  - %-34s : %d\n", $label, $count($pdo, $sql));
}
echo "\nData yang dipertahankan:\n";
foreach ($preserve as $label => $sql) {
    $beforePreserve[$label] = $count($pdo, $sql);
    echo sprintf("  - %-34s : %d\n", $label, $beforePreserve[$label]);
}
echo "\nCatatan: tiket bantuan yang dibuat Admin dipertahankan. Balasan/lampiran Admin pada tiket mahasiswa ikut hilang bersama tiket mahasiswa tersebut.\n";

if (!$execute) {
    echo "\nDRY RUN selesai. Tidak ada data yang diubah.\n";
    echo "Setelah ringkasan ini ditinjau, gunakan: php database/reset_student_data.php --execute --confirm=RESET_MAHASISWA\n";
    exit(0);
}

// Full backup sebelum reset. Backup berada di database/backups dan tidak boleh dipublikasikan.
$backupPath = (string) ($options['backup'] ?? '');
if ($backupPath === '') {
    $backupPath = $root . '/database/backups/tif_hub_before_student_reset_' . date('Ymd_His') . '.sql';
}
$backupDir = dirname($backupPath);
if (!is_dir($backupDir) && !mkdir($backupDir, 0775, true) && !is_dir($backupDir)) {
    fwrite(STDERR, "DIBATALKAN: folder backup tidak dapat dibuat: {$backupDir}\n");
    exit(1);
}

$handle = fopen($backupPath, 'wb');
if ($handle === false) {
    fwrite(STDERR, "DIBATALKAN: backup tidak dapat dibuat.\n");
    exit(1);
}
try {
    fwrite($handle, "-- TIF Hub full backup before student reset\n-- Generated: " . date('c') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
    $tableStmt = $pdo->prepare(
        "SELECT TABLE_NAME FROM information_schema.tables
         WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'
         ORDER BY TABLE_NAME"
    );
    $tableStmt->execute([(string) $config['dbname']]);
    $tables = $tableStmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $quotedTable = '`' . str_replace('`', '``', (string) $table) . '`';
        $createRow = $pdo->query("SHOW CREATE TABLE {$quotedTable}")->fetch(PDO::FETCH_NUM);
        $createSql = (string) ($createRow[1] ?? '');
        if ($createSql === '') {
            throw new RuntimeException("SHOW CREATE TABLE gagal untuk {$table}");
        }
        fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable};\n{$createSql};\n\n");
        $rows = $pdo->query("SELECT * FROM {$quotedTable}")->fetchAll(PDO::FETCH_NUM);
        foreach ($rows as $row) {
            $values = array_map(static fn(mixed $value): string => $value === null ? 'NULL' : $pdo->quote((string) $value), $row);
            fwrite($handle, "INSERT INTO {$quotedTable} VALUES (" . implode(',', $values) . ");\n");
        }
        fwrite($handle, "\n");
    }

    // Back up views after base tables. SHOW TABLES includes views on MySQL/MariaDB;
    // treating a view as a table would make the backup unrestorable.
    $viewStmt = $pdo->prepare(
        'SELECT TABLE_NAME FROM information_schema.VIEWS WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME'
    );
    $viewStmt->execute([(string) $config['dbname']]);
    foreach ($viewStmt->fetchAll(PDO::FETCH_COLUMN) as $view) {
        $quotedView = '`' . str_replace('`', '``', (string) $view) . '`';
        $createRow = $pdo->query("SHOW CREATE VIEW {$quotedView}")->fetch(PDO::FETCH_ASSOC);
        $createSql = (string) ($createRow['Create View'] ?? $createRow['Create View'] ?? '');
        if ($createSql === '') {
            throw new RuntimeException("SHOW CREATE VIEW gagal untuk {$view}");
        }
        fwrite($handle, "DROP VIEW IF EXISTS {$quotedView};\n{$createSql};\n\n");
    }
    fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
} catch (Throwable $e) {
    fclose($handle);
    @unlink($backupPath);
    fwrite(STDERR, "DIBATALKAN: pembuatan backup gagal: {$e->getMessage()}\n");
    exit(1);
}
fclose($handle);

$backupSize = is_file($backupPath) ? filesize($backupPath) : 0;
$backupHead = is_file($backupPath) ? (string) file_get_contents($backupPath, false, null, 0, 262144) : '';
if ($backupSize <= 1024 || !str_contains($backupHead, 'CREATE TABLE') || !str_contains($backupHead, '`users`')) {
    fwrite(STDERR, "DIBATALKAN: backup gagal diverifikasi. File backup dipertahankan untuk pemeriksaan: {$backupPath}\n");
    exit(1);
}
echo "\nBackup terverifikasi: {$backupPath} (" . number_format($backupSize) . " bytes).\n";

$deleteStatements = [
    'ticket_attachments' => "DELETE a FROM ticket_attachments a LEFT JOIN users uploader ON uploader.id = a.uploaded_by LEFT JOIN tickets t ON t.id = a.ticket_id LEFT JOIN users owner ON owner.id = t.user_id LEFT JOIN ticket_replies r ON r.id = a.reply_id LEFT JOIN users replier ON replier.id = r.user_id WHERE uploader.role = 'mahasiswa' OR owner.role = 'mahasiswa' OR replier.role = 'mahasiswa'",
    'ticket_replies' => "DELETE r FROM ticket_replies r LEFT JOIN users author ON author.id = r.user_id LEFT JOIN tickets t ON t.id = r.ticket_id LEFT JOIN users owner ON owner.id = t.user_id WHERE author.role = 'mahasiswa' OR owner.role = 'mahasiswa'",
    'tickets' => "DELETE t FROM tickets t JOIN users owner ON owner.id = t.user_id WHERE owner.role = 'mahasiswa'",
    'claim_violations' => "DELETE FROM claim_violations WHERE user_id IN ({$studentIds})",
    'notifications' => "DELETE FROM notifications WHERE user_id IN ({$studentIds})",
    // Semua project_members di database ini merupakan roster mahasiswa/kelompok.
    'project_members' => 'DELETE FROM project_members',
    'wishlists' => 'DELETE FROM wishlists',
    'project_claims' => 'DELETE FROM project_claims',
    'group_invitations' => 'DELETE FROM group_invitations',
    'project_group_members' => 'DELETE FROM project_group_members',
    'project_groups' => 'DELETE FROM project_groups',
];
if (!$available['notifications']) {
    unset($deleteStatements['notifications']);
}

try {
    $pdo->beginTransaction();
    foreach ($deleteStatements as $table => $sql) {
        $deleted = $pdo->exec($sql);
        echo sprintf("  - %-34s : %d baris\n", $table, (int) $deleted);
    }
    $studentsDeleted = $pdo->exec("DELETE FROM users WHERE role = 'mahasiswa'");
    echo sprintf("  - %-34s : %d baris\n", 'users (mahasiswa)', (int) $studentsDeleted);

    $failures = [];
    foreach ($targets as $label => $sql) {
        $remaining = $count($pdo, $sql);
        if ($remaining !== 0) {
            $failures[] = "{$label} masih tersisa {$remaining} baris";
        }
    }
    foreach ($preserve as $label => $sql) {
        $after = $count($pdo, $sql);
        if ($after !== $beforePreserve[$label]) {
            $failures[] = "{$label} berubah dari {$beforePreserve[$label]} menjadi {$after}";
        }
    }
    $totalUsers = $count($pdo, 'SELECT COUNT(*) FROM users');
    $adminAfter = $count($pdo, "SELECT COUNT(*) FROM users WHERE role = 'admin'");
    if ($adminAfter !== $adminCount || $totalUsers !== $adminCount) {
        $failures[] = "Jumlah akun user/Admin tidak sesuai setelah reset (user={$totalUsers}, admin={$adminAfter}, expected admin={$adminCount})";
    }

    $orphanChecks = [
        'projects.semester_id' => 'SELECT COUNT(*) FROM projects p LEFT JOIN semesters s ON s.id = p.semester_id WHERE p.semester_id IS NOT NULL AND s.id IS NULL',
    ];
    foreach ($orphanChecks as $label => $sql) {
        if ($count($pdo, $sql) !== 0) {
            $failures[] = "Relasi yatim terdeteksi pada {$label}";
        }
    }
    if ($failures) {
        $pdo->rollBack();
        fwrite(STDERR, "\nRESET DIBATALKAN, transaksi di-rollback:\n");
        foreach ($failures as $failure) {
            fwrite(STDERR, "  - {$failure}\n");
        }
        exit(1);
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "\nRESET GAGAL dan transaksi di-rollback: {$e->getMessage()}\n");
    exit(1);
}

echo "\n=== VERIFIKASI AKHIR ===\n";
foreach ($targets as $label => $sql) {
    echo sprintf("  - %-34s : %d\n", $label, $count($pdo, $sql));
}
echo "\nData dipertahankan:\n";
foreach ($preserve as $label => $sql) {
    echo sprintf("  - %-34s : %d\n", $label, $count($pdo, $sql));
}
echo "\nRESET MAHASISWA BERHASIL. Backup: {$backupPath}\n";
