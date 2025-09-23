<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('currency_exchange_rates', function (Blueprint $table) {
            $table->id();

            $table->char('from_currency', 3);
            $table->char('to_currency', 3);

            $table->date('rate_date');

            $table->decimal('rate', 15, 2);

            $table->timestamps();

            $table->unique(['from_currency', 'to_currency', 'rate_date'], 'exchange_unique_idx');
            $table->index(['to_currency', 'from_currency'], 'exchange_pair_idx');
            $table->index('rate_date', 'exchange_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('currency_exchange_rates');
    }
};
