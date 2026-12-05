<?php

namespace App\Models;

use Database\Factories\ProductionConsumptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'production_batch_id',
    'ingredient_stock_item_id',
    'input_quantity',
    'input_unit_code',
    'conversion_factor_to_base',
    'base_quantity',
    'unit_cost_snapshot',
    'line_cost',
])]
class ProductionConsumption extends Model
{
    /** @use HasFactory<ProductionConsumptionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'input_quantity' => 'decimal:4',
            'conversion_factor_to_base' => 'decimal:4',
            'base_quantity' => 'decimal:4',
            'unit_cost_snapshot' => 'decimal:6',
            'line_cost' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<ProductionBatch, $this>
     */
    public function productionBatch(): BelongsTo
    {
        return $this->belongsTo(ProductionBatch::class);
    }

    /**
     * @return BelongsTo<StockItem, $this>
     */
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'ingredient_stock_item_id');
    }
}
