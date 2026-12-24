<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

// AC13: backup harian + retensi 7 hari. Dump ditampung di memori (DB demo kecil); pindah ke stream kalau DB > 1 GB.
class BackupDatabaseCommand extends Command
{
    protected $signature = 'backup:run {--path= : Folder output (default storage/app/backups)}';

    protected $description = 'Backup database (mysqldump + gzip), hapus file lebih tua dari BACKUP_RETENTION_DAYS (default 7)';

    public function handle(): int
    {
        $dir = $this->option('path') ?: storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $db = config('database.connections.mysql');
        $result = Process::env(['MYSQL_PWD' => $db['password']])
            ->timeout(600)
            ->run([
                'mysqldump', '--single-transaction', '--routines', '--no-tablespaces',
                '--add-drop-table', '-h', $db['host'], '-P', (string) $db['port'],
                '-u', $db['username'], $db['database'],
            ]);

        if ($result->failed()) {
            $this->error('mysqldump gagal: '.trim($result->errorOutput()));
            return self::FAILURE;
        }

        $file = rtrim($dir, '/\\').DIRECTORY_SEPARATOR.'backup-'.date('Ymd-His').'.sql.gz';
        file_put_contents($file, gzencode($result->output(), 9));

        $days = (int) env('BACKUP_RETENTION_DAYS', 7);
        $pruned = 0;
        foreach (glob(rtrim($dir, '/\\').DIRECTORY_SEPARATOR.'backup-*.sql.gz') as $old) {
            if (filemtime($old) < now()->subDays($days)->getTimestamp()) {
                unlink($old);
                $pruned++;
            }
        }

        $this->info("Backup tersimpan: {$file} (".filesize($file).' bytes), dihapus '.$pruned.' file lama.');
        return self::SUCCESS;
    }
}
