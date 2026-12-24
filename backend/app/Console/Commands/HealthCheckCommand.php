<?php

namespace App\Console\Commands;

use App\Support\HealthCheck;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class HealthCheckCommand extends Command
{
    protected $signature = 'health:check';

    protected $description = 'Cek status aplikasi, database, queue, Reverb; log error + exit 1 kalau ada yang gagal';

    public function handle(): int
    {
        $checks = HealthCheck::run();
        $failed = array_keys(array_filter($checks, fn (bool $ok) => ! $ok));

        $this->line(json_encode($checks, JSON_PRETTY_PRINT));

        if ($failed !== []) {
            // Alert lokal: scheduler jalan tiap menit, log error ini yang ditangkap monitoring log terpusat.
            Log::error('Health check gagal: '.implode(', ', $failed));
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
