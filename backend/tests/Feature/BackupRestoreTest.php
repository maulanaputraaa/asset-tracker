<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

// AC13: bukti backup + restore berhasil, dijalankan pada database uji sekali pakai.
class BackupRestoreTest extends TestCase
{
    private string $scratch;
    private string $dir;
    private array $mysql;
    private string $originalDb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalDb = config('database.connections.mysql.database');
        $this->scratch = 'aets_restore_test_'.getmypid();
        $this->mysql = config('database.connections.mysql');
        $this->mysql['database'] = $this->scratch;
        $this->dir = sys_get_temp_dir().'/aets-backup-'.getmypid();
        File::ensureDirectoryExists($this->dir);

        DB::statement("CREATE DATABASE `{$this->scratch}`");
        config(['database.connections.mysql.database' => $this->scratch]);
        DB::purge('mysql');
        Artisan::call('migrate', ['--force' => true]);
    }

    protected function tearDown(): void
    {
        config(['database.connections.mysql.database' => $this->originalDb]);
        DB::purge('mysql');
        DB::statement("DROP DATABASE IF EXISTS `{$this->scratch}`");
        File::deleteDirectory($this->dir);

        parent::tearDown();
    }

    public function test_backup_runs_and_restore_recovers_data(): void
    {
        Tenant::create(['name' => 'Tenant Restore', 'slug' => 'tenant-restore', 'status' => 'active']);

        $this->artisan('backup:run', ['--path' => $this->dir])->assertSuccessful();
        $files = glob($this->dir.'/backup-*.sql.gz');
        $this->assertCount(1, $files);

        // Retensi: file lebih tua dari BACKUP_RETENTION_DAYS dihapus.
        $old = $this->dir.'/backup-20000101-000000.sql.gz';
        file_put_contents($old, 'x');
        touch($old, now()->subDays(9)->getTimestamp());
        $this->artisan('backup:run', ['--path' => $this->dir])->assertSuccessful();
        $this->assertFileDoesNotExist($old);

        Tenant::query()->delete();
        $this->assertSame(0, Tenant::count());

        $this->artisan('backup:restore', ['--path' => $this->dir, '--force' => true])->assertSuccessful();
        $this->assertDatabaseHas('tenants', ['slug' => 'tenant-restore']);
    }
}
