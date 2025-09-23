<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\CurrencyEnum;
use App\Models\CurrencyExchangeRate;
use App\Models\Transaction;
use Carbon\Carbon;
use Exception;
use Illuminate\Console\Command;

final class ConvertTransactionAmountsToJpy extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'transactions:convert-to-jpy
                            {--force : Force update even if amount_jpy already exists}
                            {--dry-run : Show what would be updated without making changes}
                            {--currency= : Only convert transactions with specific currency (e.g., USD)}
                            {--date-after= : Only convert transactions after this date (Y-m-d)}
                            {--date-before= : Only convert transactions before this date (Y-m-d)}';

    /**
     * The console command description.
     */
    protected $description = 'Convert transaction amounts to JPY using exchange rates from currency_exchange_rates table';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting JPY conversion for transactions...');

        // Build query based on options
        $query = Transaction::query()
            ->with('account')
            ->whereNull('amount_jpy');

        if (! $this->option('force')) {
            $query->whereNull('amount_jpy');
        }

        if ($currency = $this->option('currency')) {
            $query->where('currency', mb_strtolower($currency));
        }

        if ($dateAfter = $this->option('date-after')) {
            $query->where('transaction_time', '>=', $dateAfter);
        }

        if ($dateBefore = $this->option('date-before')) {
            $query->where('transaction_time', '<=', $dateBefore);
        }

        $transactions = $query->get();

        if ($transactions->isEmpty()) {
            $this->info('No transactions found matching the criteria.');

            return self::SUCCESS;
        }

        $this->info("Found {$transactions->count()} transactions to process.");

        $progressBar = $this->output->createProgressBar($transactions->count());
        $progressBar->start();

        $updated = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($transactions as $transaction) {
            $result = $this->processTransaction($transaction);

            match ($result['status']) {
                'updated' => $updated++,
                'skipped' => $skipped++,
                'error' => $errors++,
            };

            if ($result['status'] === 'error') {
                $this->newLine();
                $this->error("Error processing transaction {$transaction->id}: {$result['message']}");
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        // Summary
        $this->info('Conversion Summary:');
        $this->table(
            ['Status', 'Count'],
            [
                ['Updated', $updated],
                ['Skipped', $skipped],
                ['Errors', $errors],
                ['Total', $transactions->count()],
            ]
        );

        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Process a single transaction for JPY conversion.
     */
    private function processTransaction(Transaction $transaction): array
    {
        try {
            // Skip if already JPY
            if ($transaction->currency === CurrencyEnum::JPY) {
                if ($this->option('dry-run')) {
                    $this->line("Transaction {$transaction->id}: Already JPY, would set amount_jpy = amount");
                } else {
                    $transaction->update(['amount_jpy' => $transaction->amount]);
                }

                return ['status' => 'updated', 'message' => 'Set JPY amount for JPY transaction'];
            }

            // Find exchange rate for the transaction date
            $transactionDate = Carbon::parse($transaction->transaction_time)->format('Y-m-d');
            $currency = mb_strtoupper($transaction->currency->value);

            $exchangeRate = CurrencyExchangeRate::forDate($currency, 'JPY', $transactionDate);

            if (! $exchangeRate) {
                // Try to find the closest available rate (within 7 days)
                $exchangeRate = $this->findClosestExchangeRate($currency, $transactionDate);
            }

            if (! $exchangeRate) {
                return [
                    'status' => 'error',
                    'message' => "No exchange rate found for {$currency} to JPY around {$transactionDate}",
                ];
            }

            $jpyAmount = $transaction->amount * $exchangeRate->rate;

            if ($this->option('dry-run')) {
                $this->line("Transaction {$transaction->id}: {$transaction->amount} {$currency} * {$exchangeRate->rate} = {$jpyAmount} JPY (rate from {$exchangeRate->rate_date})");

                return ['status' => 'updated', 'message' => 'Dry run'];
            }

            $transaction->update(['amount_jpy' => $jpyAmount]);

            return ['status' => 'updated', 'message' => "Converted using rate from {$exchangeRate->rate_date}"];
        } catch (Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Find the closest available exchange rate within 7 days.
     */
    private function findClosestExchangeRate(string $currency, string $date): ?CurrencyExchangeRate
    {
        $targetDate = Carbon::parse($date);

        // Check 7 days before and after
        for ($i = 1; $i <= 7; $i++) {
            // Check before
            $beforeDate = $targetDate->copy()->subDays($i)->format('Y-m-d');
            $rate = CurrencyExchangeRate::forDate($currency, 'JPY', $beforeDate);
            if ($rate) {
                return $rate;
            }

            // Check after
            $afterDate = $targetDate->copy()->addDays($i)->format('Y-m-d');
            $rate = CurrencyExchangeRate::forDate($currency, 'JPY', $afterDate);
            if ($rate) {
                return $rate;
            }
        }

        // If no rate found within 7 days, try the latest available rate
        return CurrencyExchangeRate::latestRate($currency, 'JPY');
    }
}
