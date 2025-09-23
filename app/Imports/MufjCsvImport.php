<?php

declare(strict_types=1);

namespace App\Imports;

use App\Enums\CurrencyEnum;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Maatwebsite\Excel\Row;
use Throwable;

final class MufjCsvImport implements OnEachRow, SkipsOnError, WithCustomCsvSettings, WithStartRow
{
    public function getCsvSettings(): array
    {
        return [
            'input_encoding' => 'SJIS-win',
        ];
    }

    public function onRow(Row $row): void
    {
        Transaction::create([
            'source_id' => 1,
            'amount' => ! empty($row[3]) ? (-1 * (int) Str::remove(',', $row[3])) : (int) Str::remove(',', $row[4]),
            'remaining_balance_after' => (int) Str::remove(',', $row[5]),
            'transaction_time' => Carbon::parse($row[0]),
            'description' => mb_convert_kana($row[2] ?? $row[1], 'ask', 'UTF-8'),
            'currency' => CurrencyEnum::JPY,
        ]);
    }

    public function onError(Throwable $e)
    {
        var_dump($e->getMessage());
    }

    public function startRow(): int
    {
        return 2;
    }
}
