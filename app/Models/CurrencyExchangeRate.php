<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Class CurrencyExchangeRate
 *
 * Represents a daily exchange rate between two currencies.
 *
 * @property int $id
 * @property string $from_currency ISO 4217 currency code (e.g., USD)
 * @property string $to_currency ISO 4217 currency code (e.g., JPY)
 * @property Carbon $rate_date Date of the exchange rate
 * @property string $rate Exchange rate value (decimal, 6 places)
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder|CurrencyExchangeRate pair(string $from, string $to)
 * @method static Builder|CurrencyExchangeRate betweenDates(string $start, string $end)
 * @method static CurrencyExchangeRate|null latestRate(string $from, string $to)
 * @method static CurrencyExchangeRate|null forDate(string $from, string $to, string $date)
 *
 * @mixin Builder
 */
final class CurrencyExchangeRate extends Model
{
    use HasFactory;

    protected $table = 'currency_exchange_rates';

    protected $fillable = [
        'from_currency',
        'to_currency',
        'rate_date',
        'rate',
    ];

    /**
     * Get the most recent exchange rate for a currency pair.
     *
     * @param  string  $from  ISO 4217 currency code
     * @param  string  $to  ISO 4217 currency code
     */
    public static function latestRate(string $from, string $to): ?self
    {
        return self::pair($from, $to)
            ->orderByDesc('rate_date')
            ->first();
    }

    /**
     * Get the exchange rate for a specific date and pair.
     *
     * @param  string  $from  ISO 4217 currency code
     * @param  string  $to  ISO 4217 currency code
     * @param  string  $date  Date (Y-m-d)
     */
    public static function forDate(string $from, string $to, string $date): ?self
    {
        return self::pair($from, $to)
            ->whereDate('rate_date', $date)
            ->first();
    }

    /**
     * Scope a query to filter by a specific currency pair.
     *
     * @param  string  $from  ISO 4217 currency code
     * @param  string  $to  ISO 4217 currency code
     */
    public function scopePair(Builder $query, string $from, string $to): Builder
    {
        return $query->where('from_currency', mb_strtoupper($from))
            ->where('to_currency', mb_strtoupper($to));
    }

    /**
     * Scope a query to filter by a date range.
     *
     * @param  string  $start  Start date (Y-m-d)
     * @param  string  $end  End date (Y-m-d)
     */
    public function scopeBetweenDates(Builder $query, string $start, string $end): Builder
    {
        return $query->whereBetween('rate_date', [$start, $end]);
    }
}
