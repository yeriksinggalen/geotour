<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'name',
        'email',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function hasRole(string|array $roles): bool
    {
        $roleName = $this->role?->name;

        if (! $roleName) {
            return false;
        }

        return in_array($roleName, (array) $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMINISTRATOR);
    }

    public function isSpatialAnalyst(): bool
    {
        return $this->hasRole(Role::SPATIAL_ANALYST);
    }

    public function isDestinationManager(): bool
    {
        return $this->hasRole(Role::DESTINATION_MANAGER);
    }

    public function isDecisionMaker(): bool
    {
        return $this->hasRole(Role::DECISION_MAKER);
    }

    public function destinations(): HasMany
    {
        return $this->hasMany(Destination::class, 'created_by');
    }

    public function analysisRuns(): HasMany
    {
        return $this->hasMany(AnalysisRun::class, 'created_by');
    }

    public function spatialPlans(): HasMany
    {
        return $this->hasMany(SpatialPlan::class, 'created_by');
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(Decision::class, 'decided_by');
    }

    public function monitoringRecords(): HasMany
    {
        return $this->hasMany(MonitoringRecord::class, 'recorded_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
