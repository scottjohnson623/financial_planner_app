<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('source_id');
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('description', 100)->nullable();
            $table->text('notes')->nullable();
            $table->decimal('amount', 20, 2);
            $table->decimal('remaining_balance_after', 20, 2)->nullable();
            $table->string('currency', 5)->default('jpy');
            $table->timestamp('transaction_time');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate()->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
