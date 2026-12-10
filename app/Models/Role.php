<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const ADMINISTRATOR = 'administrator';

    public const SPATIAL_ANALYST = 'spatial_analyst';

    public const DESTINATION_MANAGER = 'destination_manager';

    public const DECISION_MAKER = 'decision_maker';

    public const ALL = [
        self::ADMINISTRATOR,
        self::SPATIAL_ANALYST,
        self::DESTINATION_MANAGER,
        self::DECISION_MAKER,
    ];

    protected $fillable = [
        'name',
        'display_name',
        'description',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
