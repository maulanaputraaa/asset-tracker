<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use App\Concerns\BelongsToTenant;

class ApprovalRequest extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'workflow_id', 'approvable_type', 'approvable_id',
        'requester_id', 'current_step', 'status', 'approved_at',
    ];

    protected $casts = ['approved_at' => 'datetime'];

    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function workflow(): BelongsTo { return $this->belongsTo(ApprovalWorkflow::class, 'workflow_id'); }
    public function approvable(): MorphTo { return $this->morphTo(); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requester_id'); }
    public function actions(): HasMany { return $this->hasMany(ApprovalAction::class); }

    public static function openFor(Model $approvable, ApprovalWorkflow $workflow, User $requester): self
    {
        return static::create([
            'tenant_id' => $requester->tenant_id,
            'workflow_id' => $workflow->id,
            'approvable_type' => $approvable::class,
            'approvable_id' => $approvable->id,
            'requester_id' => $requester->id,
            'current_step' => 1,
            'status' => 'Pending',
        ]);
    }
}
