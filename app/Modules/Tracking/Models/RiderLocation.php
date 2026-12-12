<?php

namespace App\Modules\Tracking\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['rider_id', 'lat', 'lng', 'accuracy', 'speed', 'heading', 'recorded_at'])]
class RiderLocation extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'accuracy' => 'float',
            'speed' => 'float',
            'heading' => 'float',
            'recorded_at' => 'datetime',
        ];
    }

    public function rider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rider_id');
    }

    /** Old GPS trail is removed daily by `model:prune` to keep the table small and fast. */
    public function prunable(): Builder
    {
        return static::where('recorded_at', '<', now()->subDays(config('gasdelivery.tracking.retention_days')));
    }
}
