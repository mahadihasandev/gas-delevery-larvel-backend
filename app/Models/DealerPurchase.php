<?php

namespace App\Models;

use App\Modules\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DealerPurchase extends Model
{
    protected $table = 'dealer_purchases';

    protected $fillable = [
        'product_id',
        'product_name',
        'product_type',
        'dealer_name',
        'van_number',
        'invoice_no',
        'quantity',
        'empty_returned',
        'unit_buy_price',
        'van_fare',
        'total_cost',
        'payment_method',
        'paid_amount',
        'due_amount',
        'purchased_at',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'empty_returned' => 'integer',
            'unit_buy_price' => 'decimal:2',
            'van_fare' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'due_amount' => 'decimal:2',
            'purchased_at' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
