<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

// AC13: backup harian + retensi 7 hari. Dump dialirkan langsung ke gzip (aman untuk DB besar).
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
        $file = rtrim($dir, '/\\').DIRECTORY_SEPARATOR.'backup-'.date('Ymd-His').'.sql.gz';

        $proc = proc_open([
            'mysqldump', '--single-transaction', '--routines', '--no-tablespaces',
            '--add-drop-table', '-h', $db['host'], '-P', (string) $db['port'],
            '-u', $db['username'], $db['database'],
        ], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, ['MYSQL_PWD' => $db['password']] + getenv());

        if (! is_resource($proc)) {
            $this->error('mysqldump tidak bisa dijalankan.');
            return self::FAILURE;
        }

        $gz = gzopen($file, 'wb9');
        while (! feof($pipes[1])) {
            gzwrite($gz, (string) fread($pipes[1], 65536));
        }
        gzclose($gz);
        $err = trim((string) stream_get_contents($pipes[2]));
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($proc);

        if ($code !== 0) {
            @unlink($file);
            $this->error('mysqldump gagal: '.$err);
            return self::FAILURE;
        }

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
