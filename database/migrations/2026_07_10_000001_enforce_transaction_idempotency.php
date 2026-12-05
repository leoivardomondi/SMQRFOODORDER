<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('transactions')) {
            return;
        }

        $existingIndexes = collect(Schema::getIndexes('transactions'))
            ->pluck('name')
            ->map(fn ($name) => strtolower((string) $name))
            ->all();

        if (!in_array('transactions_order_type_unique', $existingIndexes, true)) {
            try {
                Schema::table('transactions', function (Blueprint $table) {
                    $table->unique(['order_id', 'type'], 'transactions_order_type_unique');
                });
            } catch (\Throwable $e) {
                Log::warning('Skipping transactions_order_type_unique index: ' . $e->getMessage());
            }
        }

        if (!in_array('transactions_gateway_number_unique', $existingIndexes, true)) {
            try {
                Schema::table('transactions', function (Blueprint $table) {
                    $table->unique(['payment_method', 'transaction_no'], 'transactions_gateway_number_unique');
                });
            } catch (\Throwable $e) {
                Log::warning('Skipping transactions_gateway_number_unique index: ' . $e->getMessage());
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('transactions')) {
            return;
        }

        $existingIndexes = collect(Schema::getIndexes('transactions'))
            ->pluck('name')
            ->map(fn ($name) => strtolower((string) $name))
            ->all();

        Schema::table('transactions', function (Blueprint $table) use ($existingIndexes) {
            if (in_array('transactions_order_type_unique', $existingIndexes, true)) {
                $table->dropUnique('transactions_order_type_unique');
            }
            if (in_array('transactions_gateway_number_unique', $existingIndexes, true)) {
                $table->dropUnique('transactions_gateway_number_unique');
            }
        });
    }
};
