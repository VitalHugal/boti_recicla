<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A product handed out in exchange for a participation's credits.
 */
class Redemption extends Model
{
    protected $table = 'exits';

    protected $fillable = [
        'fk_product_id',
        'fk_participation_id',
        'fk_user_id',
        'qtd',
    ];

    protected function casts(): array
    {
        return [
            'qtd' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'fk_product_id');
    }

    public function participation(): BelongsTo
    {
        return $this->belongsTo(Participation::class, 'fk_participation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fk_user_id');
    }
}
