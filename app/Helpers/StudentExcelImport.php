<?php

namespace App\Helpers;

use App\Models\Semester;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Parser dan validator impor mahasiswa dari file Excel.
 */
class StudentExcelImport
{
    public const HEADERS = [
        // Required columns first, followed by optional class/group details.
        'name' => 'Nama Lengkap',
        'nim' => 'NIM',
        'email' => 'Email',
        'program' => 'Program Studi',
        'admission_year' => 'Angkatan',
        'academic_status' => 'Status Mahasiswa',
        'class' => 'Kelas',
        'golongan' => 'Golongan',
    ];

    private const REQUIRED = ['name', 'nim', 'email', 'program', 'admission_year', 'academic_status'];

    private const STATUS_MAP = [
        'aktif' => 'aktif',
        'active' => 'aktif',
        'tidak aktif' => 'tidak_aktif',
        'tidak_aktif' => 'tidak_aktif',
        'nonaktif' => 'tidak_aktif',
        'non aktif' => 'tidak_aktif',
        'mengundurkan diri' => 'mengundurkan_diri',
        'mengundurkan_diri' => 'mengundurkan_diri',
        'undur diri' => 'mengundurkan_diri',
        'belum membayar ukt' => 'belum_membayar_ukt',
        'belum_membayar_ukt' => 'belum_membayar_ukt',
        'belum bayar ukt' => 'belum_membayar_ukt',
    ];

    public static function template(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Mahasiswa');

        $column = 'A';
        foreach (self::HEADERS as $label) {
            $sheet->setCellValue($column . '1', $label);
            $column++;
        }

        $lastColumn = chr(ord('A') + count(self::HEADERS) - 1);
        $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '015E7A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'B8D9E2']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);
        $sheet->freezePane('A2');

        // NIM selalu diperlakukan sebagai teks agar angka 0 di depan tidak hilang.
        $nimColumn = array_search('nim', array_keys(self::HEADERS), true);
        $sheet->getStyle(chr(ord('A') + (int) $nimColumn) . '2:' . chr(ord('A') + (int) $nimColumn) . '2000')
            ->getNumberFormat()->setFormatCode('@');

        foreach (array_keys(self::HEADERS) as $index => $key) {
            $sheet->getColumnDimension(chr(ord('A') + $index))->setWidth($key === 'name' ? 28 : 20);
        }

        $notes = $spreadsheet->createSheet();
        $notes->setTitle('Petunjuk');
        $lines = [
            'PETUNJUK IMPOR MAHASISWA',
            '',
            '1. Isi data mulai baris 2 pada sheet "Data Mahasiswa". Jangan mengubah nama kolom.',
            '2. Kolom Nama Lengkap, NIM, Email, Program Studi, Angkatan, dan Status Mahasiswa wajib diisi.',
            '3. Kolom Kelas dan Golongan opsional.',
            '4. NIM disimpan sebagai teks. Gunakan format Text pada Excel bila NIM diawali angka 0.',
            '5. Semester awal masuk otomatis Ganjil.',
            '6. Password awal adalah NIM dan mahasiswa wajib mengganti password saat login pertama.',
            '7. Status Mahasiswa: Aktif, Tidak Aktif, Mengundurkan Diri, atau Belum Membayar UKT. Kosong berarti Aktif.',
            '8. NIM dan Email harus unik, baik di dalam file maupun di database.',
            '9. Data akan ditampilkan pada pratinjau sebelum disimpan.',
        ];
        foreach ($lines as $i => $line) {
            $notes->setCellValue('A' . ($i + 1), $line);
        }
        $notes->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $notes->getColumnDimension('A')->setWidth(100);

        $spreadsheet->setActiveSheetIndex(0);
        return $spreadsheet;
    }

    /**
     * @return array{rows: array<int,array<string,mixed>>, fatal: string|null}
     */
    public static function parse(string $path): array
    {
        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(false);
            $spreadsheet = $reader->load($path);
        } catch (\Throwable $e) {
            return ['rows' => [], 'fatal' => 'File tidak dapat dibaca sebagai Excel: ' . $e->getMessage()];
        }

        $sheet = $spreadsheet->getActiveSheet();
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(
            $sheet->getHighestDataColumn()
        );
        $highestRow = (int) $sheet->getHighestDataRow();
        if ($highestRow > 5001) {
            $spreadsheet->disconnectWorksheets();
            return ['rows' => [], 'fatal' => 'File berisi terlalu banyak baris. Maksimal 5.000 data mahasiswa per proses impor.'];
        }

        $headerMap = [];
        for ($col = 1; $col <= $highestColumnIndex; $col++) {
            $letter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            $canonical = self::matchHeader(self::readCell($sheet, $letter, 1));
            if ($canonical !== null && !isset($headerMap[$canonical])) {
                $headerMap[$canonical] = $letter;
            }
        }

        $missing = array_diff(self::REQUIRED, array_keys($headerMap));
        if ($missing) {
            $labels = array_map(static fn(string $key): string => self::HEADERS[$key], $missing);
            return [
                'rows' => [],
                'fatal' => 'Kolom wajib tidak ditemukan: ' . implode(', ', $labels) . '. Gunakan template impor yang disediakan.',
            ];
        }

        $rows = [];
        for ($rowNumber = 2; $rowNumber <= $highestRow; $rowNumber++) {
            $values = [];
            $isEmpty = true;
            foreach (self::HEADERS as $key => $label) {
                $letter = $headerMap[$key] ?? null;
                $value = $letter ? self::readCell($sheet, $letter, $rowNumber) : '';
                $values[$key] = $value;
                if ($value !== '') {
                    $isEmpty = false;
                }
            }
            if ($isEmpty) {
                continue;
            }
            $values['row'] = $rowNumber;
            $rows[] = $values;
        }

        $spreadsheet->disconnectWorksheets();
        return ['rows' => $rows, 'fatal' => null];
    }

    /**
     * @param array<int,array<string,mixed>> $rawRows
     * @return array<int,array<string,mixed>>
     */
    public static function validate(array $rawRows): array
    {
        $userModel = new User();
        $existing = $userModel->identitySets();
        $period = Semester::currentPeriod();
        $seenNim = [];
        $seenEmail = [];
        $valid = [];
        $result = [];

        foreach ($rawRows as $raw) {
            $errors = [];
            $nim = trim((string) ($raw['nim'] ?? ''));
            $email = strtolower(trim((string) ($raw['email'] ?? '')));
            $name = trim((string) ($raw['name'] ?? ''));
            $program = trim((string) ($raw['program'] ?? ''));
            $class = trim((string) ($raw['class'] ?? ''));
            $golongan = trim((string) ($raw['golongan'] ?? ''));
            $admissionYear = trim((string) ($raw['admission_year'] ?? ''));
            $statusRaw = strtolower(trim((string) ($raw['academic_status'] ?? '')));
            $academicStatus = $statusRaw === '' ? 'aktif' : (self::STATUS_MAP[$statusRaw] ?? '');

            if ($name === '' || mb_strlen($name) < 3 || mb_strlen($name) > 100) {
                $errors[] = 'Nama wajib diisi (3-100 karakter).';
            }
            $nimKey = strtoupper($nim);
            if (!preg_match('/^[A-Za-z0-9-]{3,20}$/', $nim)) {
                $errors[] = 'NIM wajib diisi, hanya boleh berisi huruf, angka, atau tanda minus (3-20 karakter).';
            } elseif (isset($existing['nim'][$nimKey])) {
                $errors[] = 'NIM sudah terdaftar di database.';
            } elseif (isset($seenNim[$nimKey])) {
                $errors[] = 'NIM duplikat di dalam file.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
                $errors[] = 'Email tidak valid atau melebihi 150 karakter.';
            } elseif (isset($existing['email'][$email])) {
                $errors[] = 'Email sudah terdaftar di database.';
            } elseif (isset($seenEmail[$email])) {
                $errors[] = 'Email duplikat di dalam file.';
            }
            if ($program === '' || mb_strlen($program) > 150) {
                $errors[] = 'Program studi wajib diisi (maksimal 150 karakter).';
            }
            if (mb_strlen($class) > 20) {
                $errors[] = 'Kelas maksimal 20 karakter.';
            }
            if (mb_strlen($golongan) > 20) {
                $errors[] = 'Golongan maksimal 20 karakter.';
            }
            if (!preg_match('/^\d{4}$/', $admissionYear)
                || (int) $admissionYear < 2000
                || (int) $admissionYear > (int) date('Y') + 1) {
                $errors[] = 'Angkatan harus 4 digit dan valid.';
            }
            if ($academicStatus === '') {
                $errors[] = 'Status mahasiswa tidak dikenal.';
            }

            if ($nim !== '' && !isset($seenNim[$nimKey])) {
                $seenNim[$nimKey] = true;
            }
            if ($email !== '' && !isset($seenEmail[$email])) {
                $seenEmail[$email] = true;
            }

            $number = null;
            if ($period && $admissionYear !== '' && preg_match('/^\d{4}$/', $admissionYear)) {
                $number = Semester::numberForAdmission(
                    (int) $admissionYear,
                    'Ganjil',
                    (string) $period['academic_year'],
                    (string) $period['term']
                );
                if ($number !== null && $number > 8) {
                    $number = null;
                }
            }

            $row = [
                'row' => (int) ($raw['row'] ?? 0),
                'name' => $name,
                'nim' => $nim,
                'email' => $email,
                'program' => $program,
                'class' => $class !== '' ? $class : null,
                'golongan' => $golongan !== '' ? $golongan : null,
                'admission_year' => $admissionYear,
                'entry_term' => 'Ganjil',
                'academic_status' => $academicStatus,
                'status' => 'active',
                'semester' => $number,
                'errors' => $errors,
                'is_valid' => $errors === [],
            ];
            $result[] = $row;
            if ($errors === []) {
                $valid[] = $row;
            }
        }

        return $result;
    }

    public static function csv(array $report): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['Baris', 'NIM', 'Nama', 'Email', 'Status Impor', 'Keterangan']);
        $safeCsvValue = static function (mixed $value): string {
            $text = (string) ($value ?? '');
            // Prevent spreadsheet formula execution when an admin opens the CSV report.
            if (preg_match('/^[\s\x00-\x1F]*[=+@-]/u', $text)) {
                return "'" . $text;
            }
            return $text;
        };
        foreach ($report as $row) {
            fputcsv($handle, [
                $safeCsvValue($row['row'] ?? ''),
                $safeCsvValue($row['nim'] ?? ''),
                $safeCsvValue($row['name'] ?? ''),
                $safeCsvValue($row['email'] ?? ''),
                $safeCsvValue($row['import_status'] ?? ''),
                $safeCsvValue($row['message'] ?? ''),
            ]);
        }
        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);
        return $csv;
    }

    private static function matchHeader(string $header): ?string
    {
        $normalized = strtolower(trim(preg_replace('/\s+/', ' ', $header) ?? ''));
        $normalized = str_replace(['_', '-'], ' ', $normalized);
        $aliases = [
            'name' => ['nama lengkap', 'nama', 'name', 'full name'],
            'nim' => ['nim', 'nomor induk mahasiswa', 'nomor induk'],
            'email' => ['email', 'e-mail', 'alamat email'],
            'program' => ['program studi', 'prodi', 'program'],
            'class' => ['kelas', 'class'],
            'golongan' => ['golongan', 'group', 'golongan kelas'],
            'admission_year' => ['angkatan', 'tahun angkatan', 'tahun masuk', 'admission year'],
            'academic_status' => ['status mahasiswa', 'status akademik', 'academic status'],
        ];
        foreach ($aliases as $key => $list) {
            if (in_array($normalized, $list, true)) {
                return $key;
            }
        }
        return null;
    }

    private static function readCell(Worksheet $sheet, string $letter, int $row): string
    {
        $cell = $sheet->getCell($letter . $row);
        $value = $cell->getValue();
        if ($value instanceof RichText) {
            $value = $value->getPlainText();
        }
        if ($value === null) {
            return '';
        }
        if (is_float($value) && floor($value) === $value) {
            // Hindari notasi ilmiah untuk NIM/angkatan yang tersimpan sebagai angka.
            return sprintf('%.0f', $value);
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        return trim((string) $value);
    }
}
