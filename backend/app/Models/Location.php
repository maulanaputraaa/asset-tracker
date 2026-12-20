<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Concerns\BelongsToTenant;

class Location extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'site_id', 'name', 'code', 'description', 'parent_id'];

    public function site(): BelongsTo { return $this->belongsTo(Site::class); }
    public function parent(): BelongsTo { return $this->belongsTo(self::class, 'parent_id'); }
    public function children(): HasMany { return $this->hasMany(self::class, 'parent_id'); }
    public function assets(): HasMany { return $this->hasMany(Asset::class); }
}
