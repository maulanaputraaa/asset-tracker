<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Concerns\BelongsToTenant;

class MaintenanceSchedule extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = ['tenant_id', 'asset_id', 'name', 'interval_days', 'is_active', 'last_run_date', 'next_due_date'];

    protected $casts = [
        'is_active' => 'boolean',
        'last_run_date' => 'date',
        'next_due_date' => 'date',
    ];

    public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(AssetCategory::class, 'maintenance_schedule_category', 'maintenance_schedule_id', 'asset_category_id');
    }
    public function workOrders(): HasMany { return $this->hasMany(WorkOrder::class); }
}
