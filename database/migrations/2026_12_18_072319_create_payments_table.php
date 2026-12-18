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
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_method_id')->constrained()->restrictOnDelete();
            $table->foreignId('cash_session_id')->nullable()
                ->constrained('cash_sessions')->nullOnDelete();
            $table->string('payment_number', 50)->unique();
            $table->unsignedBigInteger('amount');
            $table->dateTime('paid_at');
            $table->string('reference_number', 100)->nullable();
            $table->string('status', 20)->default('success');
            $table->string('idempotency_key', 100)->unique();
            $table->text('notes')->nullable();
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['order_id', 'paid_at']);
            $table->index(['branch_id', 'paid_at']);
            $table->index(['cash_session_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
