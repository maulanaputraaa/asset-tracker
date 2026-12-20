<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Concerns\BelongsToTenant;

class Site extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = ['tenant_id', 'name', 'code', 'address', 'manager_id'];

    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function locations(): HasMany { return $this->hasMany(Location::class); }
    public function assets(): HasMany { return $this->hasMany(Asset::class); }
    public function users(): HasMany { return $this->hasMany(User::class); }
    public function manager(): BelongsTo { return $this->belongsTo(User::class, 'manager_id'); }
}
