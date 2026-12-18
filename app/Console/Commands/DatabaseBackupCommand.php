<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use ZipArchive;

class DatabaseBackupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:backup {--keep=14 : Jumlah file backup terakhir yang dipertahankan} {--with-files : Sertakan backup berkas fisik storage (gambar kuis & file tugas lab)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Membuat backup database MySQL (.sql.gz) dan arsip storage opsional (.zip)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Memulai proses backup database...');

        $connection = config('database.default');
        if ($connection !== 'mysql') {
            $this->error("Backup command saat ini hanya mendukung koneksi MySQL. Koneksi saat ini: {$connection}");
            return Command::FAILURE;
        }

        $config = config("database.connections.{$connection}");
        $database = $config['database'] ?? '';
        $username = $config['username'] ?? '';
        $password = $config['password'] ?? '';
        $host = $config['host'] ?? '127.0.0.1';
        $port = $config['port'] ?? '3306';

        if (empty($database)) {
            $this->error('Nama database belum dikonfigurasi di file .env');
            return Command::FAILURE;
        }

        // Tentukan direktori penyimpanan
        $backupDir = storage_path('app/backups');
        if (!File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true, true);
        }

        $timestamp = date('Y_m_d_His');
        $sqlFilename = "backup_{$database}_{$timestamp}.sql";
        $sqlPath = $backupDir . DIRECTORY_SEPARATOR . $sqlFilename;
        $gzPath = $sqlPath . '.gz';

        // 1. Eksekusi mysqldump
        $dumpCmd = [
            'mysqldump',
            "--host={$host}",
            "--port={$port}",
            "--user={$username}",
        ];
        if ($password !== '') {
            $dumpCmd[] = "--password={$password}";
        }
        $dumpCmd = array_merge($dumpCmd, [
            '--single-transaction',
            '--quick',
            '--skip-lock-tables',
            $database,
        ]);

        $processResult = Process::timeout(300)->run($dumpCmd);

        if (!$processResult->successful()) {
            $err = $processResult->errorOutput();
            $this->error("mysqldump gagal: {$err}");
            $this->error("Pastikan binary 'mysqldump' terinstall di server/container dan kredensial database valid.");
            return Command::FAILURE;
        }

        File::put($sqlPath, $processResult->output());

        if (!File::exists($sqlPath) || File::size($sqlPath) === 0) {
            $this->error("File backup kosong atau gagal dibuat.");
            return Command::FAILURE;
        }

        $uncompressedSize = File::size($sqlPath);
        $this->info("File SQL berhasil dibuat: {$sqlFilename} (" . $this->formatBytes($uncompressedSize) . ")");

        // 2. Kompresi ke .gz secara streaming agar hemat memori (hemat ruang hingga 80-90%)
        $this->info("Mengompresi file backup ke format .gz...");
        $compressedOk = false;
        $inHandle = @fopen($sqlPath, 'rb');
        $gzHandle = @gzopen($gzPath, 'wb9');

        if ($inHandle && $gzHandle) {
            while (!feof($inHandle)) {
                $chunk = fread($inHandle, 524288);
                if ($chunk !== false && $chunk !== '') {
                    gzwrite($gzHandle, $chunk);
                }
            }
            $compressedOk = true;
        }
        if ($inHandle) {
            fclose($inHandle);
        }
        if ($gzHandle) {
            gzclose($gzHandle);
        }

        if ($compressedOk && File::exists($gzPath) && File::size($gzPath) > 0) {
            File::delete($sqlPath); // Hapus file .sql mentah setelah dikompresi
            $finalPath = $gzPath;
            $finalFilename = $sqlFilename . '.gz';
            $finalSize = File::size($gzPath);
            $this->info("Kompresi berhasil! File tersimpan: {$finalFilename} (" . $this->formatBytes($finalSize) . ")");
        } else {
            if (File::exists($gzPath)) {
                File::delete($gzPath);
            }
            $finalPath = $sqlPath;
            $finalFilename = $sqlFilename;
            $finalSize = $uncompressedSize;
            $this->warn("Kompresi gzip gagal, menyimpan file mentah .sql: {$finalFilename}");
        }

        // 3. Backup Berkas Fisik Storage (Jika diminta opsi --with-files)
        if ($this->option('with-files')) {
            $this->backupStorageFiles($backupDir, $timestamp);
        }

        // 4. Rotasi Backup: Hapus file backup lama melebihi limit
        $keepLimit = (int) $this->option('keep');
        $this->rotateBackups($backupDir, $keepLimit);

        $this->newLine();
        $this->info("=== BACKUP DATABASE SUKSES ===");
        $this->line("Lokasi: {$finalPath}");
        $this->line("Ukuran: " . $this->formatBytes($finalSize));

        return Command::SUCCESS;
    }

    /**
     * Backup direktori penting storage/app ke file .zip
     */
    protected function backupStorageFiles(string $backupDir, string $timestamp): void
    {
        if (!class_exists(ZipArchive::class)) {
            $this->warn("Ekstensi ZipArchive tidak tersedia di PHP. Melewatkan backup berkas fisik.");
            return;
        }

        $this->newLine();
        $this->info("Membuat arsip backup berkas fisik storage (gambar kuis & file tugas lab)...");

        $zipFilename = "backup_storage_{$timestamp}.zip";
        $zipPath = $backupDir . DIRECTORY_SEPARATOR . $zipFilename;

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->warn("Gagal membuka file ZIP: {$zipPath}");
            return;
        }

        $dirsToBackup = [
            'quiz_images' => storage_path('app/public/quiz_images'),
            'submissions' => storage_path('app/private/submissions'),
            'soals'       => storage_path('app/private/soals'),
        ];

        $addedCount = 0;
        foreach ($dirsToBackup as $prefix => $fullPath) {
            if (File::isDirectory($fullPath)) {
                $files = File::allFiles($fullPath);
                foreach ($files as $f) {
                    $relativePath = $prefix . '/' . $f->getRelativePathname();
                    $zip->addFile($f->getPathname(), $relativePath);
                    $addedCount++;
                }
            }
        }

        $zip->close();

        if (File::exists($zipPath)) {
            $zipSize = File::size($zipPath);
            $this->info("✅ Berhasil mengarsipkan {$addedCount} berkas fisik: {$zipFilename} (" . $this->formatBytes($zipSize) . ")");
        }
    }

    /**
     * Hapus backup tertua jika jumlah file melebihi limit.
     */
    protected function rotateBackups(string $dir, int $limit): void
    {
        $files = File::files($dir);
        $sqlBackups = [];
        $zipBackups = [];

        foreach ($files as $file) {
            $filename = $file->getFilename();
            if (str_starts_with($filename, 'backup_') && (str_ends_with($filename, '.sql') || str_ends_with($filename, '.sql.gz'))) {
                $sqlBackups[$file->getPathname()] = $file->getMTime();
            } elseif (str_starts_with($filename, 'backup_storage_') && str_ends_with($filename, '.zip')) {
                $zipBackups[$file->getPathname()] = $file->getMTime();
            }
        }

        $this->cleanExcessFiles($sqlBackups, $limit);
        $this->cleanExcessFiles($zipBackups, $limit);
    }

    protected function cleanExcessFiles(array $files, int $limit): void
    {
        if (count($files) > $limit) {
            asort($files); // Urutkan dari yang tertua
            $toDeleteCount = count($files) - $limit;
            $deleted = 0;

            foreach ($files as $path => $mtime) {
                if ($deleted >= $toDeleteCount) {
                    break;
                }
                File::delete($path);
                $this->line("Menghapus backup lama: " . basename($path));
                $deleted++;
            }
        }
    }

    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
