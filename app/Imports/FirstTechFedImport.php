<?php

declare(strict_types=1);

namespace App\Imports;

use App\Enums\CurrencyEnum;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Row;
use Throwable;

final class FirstTechFedImport implements OnEachRow, SkipsOnError, WithHeadingRow
{
    public function onRow(Row $row): void
    {
        Transaction::create([
            'source_id' => 3,
            'amount' => (float) $row['amount'],
            'remaining_balance_after' => (float) $row['balance'],
            'transaction_time' => Carbon::parse($row['posting_date']),
            'description' => $row['extended_description'],
            'currency' => CurrencyEnum::USD,
            'notes' => $row['memo'],
        ]);
    }

    public function onError(Throwable $e)
    {
        var_dump($e->getMessage());
    }
}
