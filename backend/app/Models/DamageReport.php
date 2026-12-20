<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Concerns\BelongsToTenant;

class DamageReport extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'asset_id', 'reported_by', 'complaint', 'photo_path', 'status',
    ];

    protected $casts = [
        'reported_by' => 'integer',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function asset() { return $this->belongsTo(Asset::class); }
    public function reporter() { return $this->belongsTo(User::class, 'reported_by'); }
}