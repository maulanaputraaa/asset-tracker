<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

// AC13: restore menimpa seluruh database. Wajib --force di production atau konfirmasi interaktif.
class RestoreDatabaseCommand extends Command
{
    protected $signature = 'backup:restore {file? : File .sql.gz (default backup terbaru)} {--path= : Folder backup} {--force : Lewati konfirmasi}';

    protected $description = 'Restore database dari file backup';

    public function handle(): int
    {
        $dir = $this->option('path') ?: storage_path('app/backups');
        $file = $this->argument('file');
        if (! $file) {
            $files = glob(rtrim($dir, '/\\').DIRECTORY_SEPARATOR.'backup-*.sql.gz') ?: [];
            sort($files);
            $file = end($files) ?: null;
        }
        if (! $file || ! is_file($file)) {
            $this->error('File backup tidak ditemukan.');
            return self::FAILURE;
        }

        $db = config('database.connections.mysql');
        if (! $this->option('force') && ! $this->confirm("Timpa database {$db['database']} dengan {$file}?")) {
            return self::FAILURE;
        }

        $sql = gzdecode(file_get_contents($file));
        if ($sql === false) {
            $this->error('File bukan gzip valid.');
            return self::FAILURE;
        }

        $result = Process::env(['MYSQL_PWD' => $db['password']])
            ->input($sql)
            ->timeout(600)
            ->run([
                'mysql', '-h', $db['host'], '-P', (string) $db['port'],
                '-u', $db['username'], $db['database'],
            ]);

        if ($result->failed()) {
            $this->error('mysql gagal: '.trim($result->errorOutput()));
            return self::FAILURE;
        }

        $this->info("Restore dari {$file} selesai.");
        return self::SUCCESS;
    }
}
