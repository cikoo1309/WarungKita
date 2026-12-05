<?php

namespace App\Models;

use App\Enums\CostStatus;
use App\Enums\ProductionStatus;
use Database\Factories\ProductionBatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'product_id',
    'output_stock_item_id',
    'user_id',
    'quantity_produced',
    'status',
    'produced_at',
    'total_material_cost',
    'estimated_unit_cost',
    'cost_status',
    'notes',
    'reversed_at',
    'reversed_by',
    'reversal_reason',
])]
class ProductionBatch extends Model
{
    /** @use HasFactory<ProductionBatchFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'posted',
        'cost_status' => 'unknown',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProductionStatus::class,
            'cost_status' => CostStatus::class,
            'quantity_produced' => 'decimal:4',
            'produced_at' => 'datetime',
            'total_material_cost' => 'decimal:2',
            'estimated_unit_cost' => 'decimal:6',
            'reversed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<StockItem, $this>
     */
    public function outputStockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'output_stock_item_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reversedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

    /**
     * @return HasMany<ProductionConsumption, $this>
     */
    public function consumptions(): HasMany
    {
        return $this->hasMany(ProductionConsumption::class);
    }
}
