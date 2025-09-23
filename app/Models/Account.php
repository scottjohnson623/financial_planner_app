<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccountTypeEnum;
use App\Enums\TransactionSourceEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * App\Models\Account
 *
 * @property int $id
 * @property TransactionSourceEnum $provider
 * @property AccountTypeEnum $type
 * @property string $name
 * @property int $user_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Transaction> $transactions
 */
final class Account extends Model
{
    protected $table = 'accounts';

    protected $fillable = [
        'name',
        'type',
        'provider',
        'user_id',
    ];

    protected $casts = [
        'type' => AccountTypeEnum::class,
        'provider' => TransactionSourceEnum::class,
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'source_id');
    }
}
