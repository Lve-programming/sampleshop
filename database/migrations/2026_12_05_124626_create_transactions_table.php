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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();

            $table->string('transaction_code')->unique();

            $table->unsignedBigInteger('amount');

            $table->enum('type', ['payment', 'refund']);

            $table->enum('status', [
                'pending',
                'success',
                'failed'
            ])->default('pending');

            $table->string('gateway')->nullable();

            $table->string('gateway_reference')->nullable();

            $table->text('description')->nullable();

            $table->timestamps();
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
