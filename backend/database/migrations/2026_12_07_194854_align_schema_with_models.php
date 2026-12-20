<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. SITES: manager + kode unik per tenant
        Schema::table('sites', function (Blueprint $table) {
            $table->foreignId('manager_id')->nullable()->after('address')->constrained('users')->nullOnDelete();
        });
        Schema::table('sites', function (Blueprint $table) {
            $table->dropUnique('sites_code_unique');
            $table->unique(['tenant_id', 'code']);
        });

        // 2. LOCATIONS: code + hierarki parent
        Schema::table('locations', function (Blueprint $table) {
            $table->string('code', 50)->nullable()->after('name');
            $table->foreignId('parent_id')->nullable()->after('description')->constrained('locations')->nullOnDelete();
            $table->unique(['tenant_id', 'code']);
        });

        // 3. COST ENTRIES: tenant + currency + relasi transfer/vendor/budget
        Schema::table('cost_entries', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id');
            $table->char('currency', 3)->default('IDR')->after('amount');
            $table->foreignId('transfer_id')->nullable()->after('work_order_id')->constrained('transfers')->nullOnDelete();
            $table->foreignId('vendor_id')->nullable()->after('transfer_id')->constrained('vendors')->nullOnDelete();
            $table->foreignId('budget_id')->nullable()->after('vendor_id')->constrained('budgets')->nullOnDelete();
        });
        DB::statement("UPDATE cost_entries ce JOIN assets a ON a.id = ce.asset_id SET ce.tenant_id = a.tenant_id WHERE ce.tenant_id IS NULL");
        Schema::table('cost_entries', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable(false)->change();
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });
        DB::statement("ALTER TABLE cost_entries MODIFY category ENUM('Acquisition','Maintenance','Repair','Sparepart','Logistics','Operational','Disposal') NOT NULL");

        // 4. MAINTENANCE SCHEDULES: tenant + is_active + template per kategori
        Schema::table('maintenance_schedules', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id');
            $table->boolean('is_active')->default(true)->after('interval_days');
        });
        DB::statement("UPDATE maintenance_schedules ms JOIN assets a ON a.id = ms.asset_id SET ms.tenant_id = a.tenant_id WHERE ms.tenant_id IS NULL");
        Schema::table('maintenance_schedules', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable(false)->change();
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('asset_id')->nullable()->change();
        });

        Schema::create('maintenance_schedule_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_category_id')->constrained()->cascadeOnDelete();
            $table->unique(['maintenance_schedule_id', 'asset_category_id'], 'msc_schedule_category_unique');
        });

        // 5. STOCK OPNAME: diskrepansi header + item qty/uuid/status
        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->integer('discrepancy_expected')->default(0)->after('completed_at');
            $table->integer('discrepancy_actual')->default(0)->after('discrepancy_expected');
        });

        Schema::table('budgets', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
        });

        Schema::table('stock_opname_items', function (Blueprint $table) {
            $table->integer('expected_count')->default(1)->after('asset_id');
            $table->integer('actual_count')->default(0)->after('expected_count');
            $table->uuid('external_uuid')->nullable()->after('actual_count');
            $table->timestamp('scanned_at')->nullable()->after('scanned_location_id');
            $table->unsignedBigInteger('asset_id')->nullable()->change();
            $table->unique(['stock_opname_id', 'asset_id', 'external_uuid'], 'opname_item_asset_uuid_unique');
        });
        DB::statement("ALTER TABLE stock_opname_items MODIFY status ENUM('Not Scanned','Found','Partial','Missing','Wrong Location','Unregistered') NOT NULL DEFAULT 'Not Scanned'");

        // 6. WORK ORDERS: kolom yang dipakai controller + status Waiting Approval
        Schema::table('work_orders', function (Blueprint $table) {
            $table->foreignId('maintenance_schedule_id')->nullable()->after('asset_id')->constrained('maintenance_schedules')->nullOnDelete();
            $table->string('priority', 20)->default('medium')->after('status');
            $table->json('checklist')->nullable()->after('description');
            $table->unsignedInteger('actual_hours')->default(0)->after('estimated_hours');
            $table->timestamp('started_at')->nullable()->after('due_date');
            $table->text('notes')->nullable()->after('completed_at');
            $table->text('description')->nullable()->change();
            $table->date('due_date')->nullable()->change();
        });
        DB::statement("ALTER TABLE work_orders MODIFY status ENUM('Open','Assigned','In Progress','Waiting Parts','Waiting Approval','Completed','Closed') NOT NULL DEFAULT 'Open'");

        // 7. TRANSFERS: nomor, tujuan lokasi, tanggal rencana, status Cancelled
        Schema::table('transfers', function (Blueprint $table) {
            $table->string('transfer_number', 50)->nullable()->after('id');
            $table->foreignId('to_location_id')->nullable()->after('to_site_id')->constrained('locations')->nullOnDelete();
            $table->date('planned_date')->nullable()->after('reason');
            $table->unique('transfer_number');
        });
        DB::statement("ALTER TABLE transfers MODIFY status ENUM('Draft','Pending','Approved','In Transit','Received','Rejected','Cancelled') NOT NULL DEFAULT 'Draft'");

        // 8. APPROVAL WORKFLOW STEPS (tabel belum pernah ada)
        Schema::create('approval_workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained('approval_workflows')->cascadeOnDelete();
            $table->unsignedInteger('step_order');
            $table->string('approver_type', 50)->default('role');
            $table->string('approver_value', 100)->nullable();
            $table->decimal('min_amount', 15, 2)->nullable();
            $table->decimal('max_amount', 15, 2)->nullable();
            $table->unsignedInteger('sla_hours')->default(24);
            $table->timestamps();
            $table->unique(['workflow_id', 'step_order']);
        });

        // 9. APPROVAL REQUESTS + ACTIONS
        Schema::table('approval_requests', function (Blueprint $table) {
            $table->foreignId('workflow_id')->nullable()->after('tenant_id')->constrained('approval_workflows')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('status');
        });

        Schema::table('approval_actions', function (Blueprint $table) {
            $table->foreignId('approval_request_id')->after('id')->constrained('approval_requests')->cascadeOnDelete();
            $table->foreignId('approver_id')->after('approval_request_id')->constrained('users')->cascadeOnDelete();
            $table->string('action', 30)->after('approver_id');
            $table->text('comment')->nullable()->after('action');
        });

        // 10. UNIQUE KOMPOSIT PER TENANT
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_email_unique');
            $table->unique(['tenant_id', 'email']);
        });
        Schema::table('assets', function (Blueprint $table) {
            $table->dropUnique('assets_asset_code_unique');
            $table->unique(['tenant_id', 'asset_code']);
        });
        Schema::table('departments', function (Blueprint $table) {
            $table->dropUnique('departments_code_unique');
            $table->unique(['tenant_id', 'code']);
        });
        Schema::table('asset_categories', function (Blueprint $table) {
            $table->unique(['tenant_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::table('asset_categories', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'name']);
        });
        Schema::table('departments', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'code']);
            $table->unique('code');
        });
        Schema::table('assets', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'asset_code']);
            $table->unique('asset_code');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'email']);
            $table->unique('email');
        });

        Schema::table('approval_actions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approval_request_id');
            $table->dropConstrainedForeignId('approver_id');
            $table->dropColumn(['action', 'comment']);
        });
        Schema::table('approval_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('workflow_id');
            $table->dropColumn('approved_at');
        });
        Schema::dropIfExists('approval_workflow_steps');

        DB::statement("UPDATE transfers SET status = 'Draft' WHERE status = 'Cancelled'");
        DB::statement("ALTER TABLE transfers MODIFY status ENUM('Draft','Pending','Approved','In Transit','Received','Rejected') NOT NULL DEFAULT 'Draft'");
        Schema::table('transfers', function (Blueprint $table) {
            $table->dropUnique(['transfer_number']);
            $table->dropConstrainedForeignId('to_location_id');
            $table->dropColumn(['transfer_number', 'planned_date']);
        });

        DB::statement("UPDATE work_orders SET status = 'Waiting Parts' WHERE status = 'Waiting Approval'");
        DB::statement("ALTER TABLE work_orders MODIFY status ENUM('Open','Assigned','In Progress','Waiting Parts','Completed','Closed') NOT NULL DEFAULT 'Open'");
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('maintenance_schedule_id');
            $table->dropColumn(['priority', 'checklist', 'actual_hours', 'started_at', 'notes']);
        });

        DB::statement("UPDATE stock_opname_items SET status = 'Missing' WHERE status IN ('Not Scanned','Partial')");
        DB::statement("ALTER TABLE stock_opname_items MODIFY status ENUM('Found','Missing','Wrong Location','Unregistered') NOT NULL DEFAULT 'Missing'");
        Schema::table('stock_opname_items', function (Blueprint $table) {
            $table->dropUnique('opname_item_asset_uuid_unique');
            $table->dropColumn(['expected_count', 'actual_count', 'external_uuid', 'scanned_at']);
        });
        Schema::table('budgets', function (Blueprint $table) {
            $table->dropColumn('description');
        });
        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->dropColumn(['discrepancy_expected', 'discrepancy_actual']);
        });

        Schema::dropIfExists('maintenance_schedule_category');
        Schema::table('maintenance_schedules', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropColumn('is_active');
        });

        DB::statement("UPDATE cost_entries SET category = 'Maintenance' WHERE category = 'Operational'");
        DB::statement("ALTER TABLE cost_entries MODIFY category ENUM('Acquisition','Maintenance','Repair','Sparepart','Logistics','Disposal') NOT NULL");
        Schema::table('cost_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropConstrainedForeignId('transfer_id');
            $table->dropConstrainedForeignId('vendor_id');
            $table->dropConstrainedForeignId('budget_id');
            $table->dropColumn('currency');
        });

        Schema::table('locations', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'code']);
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn('code');
        });

        Schema::table('sites', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'code']);
            $table->dropConstrainedForeignId('manager_id');
            $table->unique('code');
        });
    }
};