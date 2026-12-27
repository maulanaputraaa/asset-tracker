<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

class PerformanceMetricsTest extends AetsTestCase
{
    /** PRD: daftar aset tidak boleh N+1. */
    public function test_asset_list_no_n_plus_one(): void
    {
        foreach (range(1, 6) as $i) {
            $this->asset($this->a, "AST-EXTRA-$i");
        }

        Sanctum::actingAs($this->adminA);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/assets?per_page=50')->assertOk();
        $q1 = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->getJson('/api/assets?per_page=50')->assertOk();
        $q2 = count(DB::getQueryLog());

        $this->assertSame($q1, $q2, "Query count berubah ($q1 vs $q2) — N+1");
        $this->assertLessThan(15, $q1, "Query count $q1 terlalu tinggi");
    }

    /** PRD: resolve QR < 2 detik. */
    public function test_qr_resolve_under_two_seconds(): void
    {
        Sanctum::actingAs($this->adminA);

        $qr = $this->postJson("/api/assets/{$this->assetA->id}/qr-generate")
            ->assertOk()->json('signed_payload');

        // Warmup
        $this->postJson('/api/qr/resolve', ['payload' => $qr])->assertOk();

        $durations = [];
        for ($i = 0; $i < 20; $i++) {
            $start = microtime(true);
            $this->postJson('/api/qr/resolve', ['payload' => $qr])->assertOk();
            $durations[] = microtime(true) - $start;
        }

        $avg = array_sum($durations) / count($durations);
        $max = max($durations);

        $this->assertLessThan(2.0, $avg, "Rata-rata $avg s");
        $this->assertLessThan(2.0, $max, "Maks $max s");
    }
}