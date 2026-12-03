<?php

namespace App\Models;

use App\Enums\StockItemType;
use Database\Factories\StockItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'name',
    'type',
    'base_unit',
    'current_stock',
    'minimum_stock',
    'average_unit_cost',
    'is_active',
])]
class StockItem extends Model
{
    /** @use HasFactory<StockItemFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'current_stock' => 0,
        'minimum_stock' => 0,
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => StockItemType::class,
            'current_stock' => 'decimal:4',
            'minimum_stock' => 'decimal:4',
            'average_unit_cost' => 'decimal:6',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<StockItemUnit, $this>
     */
    public function units(): HasMany
    {
        return $this->hasMany(StockItemUnit::class);
    }

    /**
     * @return HasOne<Product, $this>
     */
    public function product(): HasOne
    {
        return $this->hasOne(Product::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * @return HasMany<PurchaseItem, $this>
     */
    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }
}
