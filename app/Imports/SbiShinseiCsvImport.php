<?php

declare(strict_types=1);

namespace App\Imports;

use App\Enums\CurrencyEnum;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Row;
use Throwable;

final class SbiShinseiCsvImport implements OnEachRow, SkipsOnError, WithCustomCsvSettings, WithHeadingRow
{
    public function getCsvSettings(): array
    {
        return [
            'input_encoding' => 'SJIS-win',
            'delimiter' => ',',         // force comma
            'enclosure' => '"',         // force quote
            'escape_character' => '\\',
        ];
    }

    public function onRow(Row $row): void
    {
        Transaction::create([
            'source_id' => 2,
            'amount' => ! empty($row['debit']) ? (-1 * (int) $row['debit']) : (int) $row['credit'],
            'remaining_balance_after' => (int) $row['balance'],
            'transaction_time' => Carbon::parse($row['value_date']),
            'description' => $row['description'],
            'currency' => CurrencyEnum::JPY,
        ]);
    }

    public function onError(Throwable $e)
    {
        var_dump($e->getMessage());
    }
}
