<?php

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
        Schema::table('orders', function (Blueprint $table): void {
            $table->index(['branch_id', 'received_at', 'status'], 'idx_orders_report');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->index(['branch_id', 'paid_at', 'status'], 'idx_payments_report');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex('idx_payments_report');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex('idx_orders_report');
        });
    }
};
