<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Laravel\Sanctum\Sanctum;

class ReportExportTest extends AetsTestCase
{
    public function test_asset_report_exports_pdf_and_excel(): void
    {
        Sanctum::actingAs($this->adminA);

        foreach (['pdf' => 'application/pdf', 'excel' => 'spreadsheetml'] as $fmt => $mime) {
            $queued = $this->postJson("/api/reports/assets/{$fmt}");
            $queued->assertStatus(202);
            $id = $queued->json('id');

            $status = $this->getJson("/api/reports/exports/{$id}");
            $status->assertOk()->assertJsonPath('status', 'done');

            $file = $this->get("/api/reports/exports/{$id}/download");
            $file->assertOk();
            $this->assertStringContainsString($mime, $file->headers->get('content-type'));
        }

        // Tenant lain tidak boleh melihat status/laporan milik tenant A.
        Sanctum::actingAs($this->adminB);
        $this->getJson("/api/reports/exports/{$id}")->assertNotFound();

        // Laporan biaya & work order tersedia.
        Sanctum::actingAs($this->adminA);
        $this->postJson('/api/reports/costs/pdf')->assertStatus(202);
        $this->postJson('/api/reports/workorders/excel')->assertStatus(202);
        $this->postJson('/api/reports/unknown/pdf')->assertNotFound();
    }
}
