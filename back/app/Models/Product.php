<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read int|null $redeemed_quantity Loaded by scopeWithStock().
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $table = 'products';

    protected $fillable = [
        'name',
        'credit',
        'qtd',
    ];

    protected function casts(): array
    {
        return [
            'credit' => 'integer',
            'qtd' => 'integer',
        ];
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(Redemption::class, 'fk_product_id');
    }

    public function scopeWithStock(Builder $query): void
    {
        $query->withSum('redemptions as redeemed_quantity', 'qtd');
    }

    public function availableQuantity(): int
    {
        $redeemed = array_key_exists('redeemed_quantity', $this->attributes)
            ? $this->redeemed_quantity
            : $this->redemptions()->sum('qtd');

        return max(0, $this->qtd - (int) $redeemed);
    }
}
