<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

// Satu sumber status kesehatan untuk endpoint /api/health dan command health:check.
class HealthCheck
{
    /**
     * @return array<string, bool>
     */
    public static function run(): array
    {
        $reverb = config('broadcasting.connections.reverb.options', []);

        return [
            'app' => true,
            'database' => self::database(),
            'queue' => self::queue(),
            'reverb' => self::port((string) ($reverb['host'] ?? '127.0.0.1'), (int) ($reverb['port'] ?? 8080)),
        ];
    }

    private static function database(): bool
    {
        try {
            DB::select('select 1');
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private static function queue(): bool
    {
        // Heartbeat diisi Queue::looping (AppServiceProvider), jadi false = worker mati/macet.
        $beat = Cache::get('queue:heartbeat');
        return is_int($beat) && time() - $beat < 120;
    }

    private static function port(string $host, int $port): bool
    {
        $socket = @fsockopen($host, $port, $errno, $errstr, 1);
        if ($socket === false) {
            return false;
        }
        fclose($socket);
        return true;
    }
}
