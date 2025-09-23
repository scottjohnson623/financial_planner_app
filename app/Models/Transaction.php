<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CurrencyEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * App\Models\Transaction
 *
 * @property int $id
 * @property int $source_id
 * @property int|null $category_id
 * @property string|null $description
 * @property string|null $notes
 * @property float $amount
 * @property float|null $amount_jpy
 * @property float|null $remaining_balance_after
 * @property CurrencyEnum $currency
 * @property \Illuminate\Support\Carbon $transaction_time
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read Account $account
 */
final class Transaction extends Model
{
    protected $table = 'transactions';

    protected $fillable = [
        'source_id',
        'category_id',
        'description',
        'notes',
        'amount',
        'amount_jpy',
        'remaining_balance_after',
        'currency',
        'transaction_time',
    ];

    protected $casts = [
        'amount' => 'float',
        'amount_jpy' => 'float',
        'currency' => CurrencyEnum::class,
        'remaining_balance_after' => 'float',
        'transaction_time' => 'datetime',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'source_id');
    }
}
