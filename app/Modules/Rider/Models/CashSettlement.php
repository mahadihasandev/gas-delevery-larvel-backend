<?php

namespace App\Modules\Rider\Models;

use App\Models\User;
use App\Modules\Payment\Models\Payment;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['rider_id', 'settled_by', 'amount', 'payments_count', 'notes', 'settled_at'])]
class CashSettlement extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payments_count' => 'integer',
            'settled_at' => 'datetime',
        ];
    }

    public function rider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rider_id');
    }

    public function settler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'settled_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
