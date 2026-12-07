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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')
            ->references('id')
                ->on('customers')
                ->constrained()
                ->cascadeOnDelete()
                ->onUpdate('cascade');
            $table->bigInteger('total_price');
            $table->enum('status',['pending','paid','processing'
            ,'shipped','delivered','cancelled','refunded']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
