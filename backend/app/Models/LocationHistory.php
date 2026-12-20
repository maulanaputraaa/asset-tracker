<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Concerns\BelongsToTenant;

class LocationHistory extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'asset_id', 'from_site_id', 'to_site_id',
        'from_location_id', 'to_location_id', 'changed_at', 'changed_by', 'reason',
    ];

    protected $casts = [
        'changed_at' => 'datetime',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function asset() { return $this->belongsTo(Asset::class); }
    public function changedBy() { return $this->belongsTo(User::class, 'changed_by'); }
}