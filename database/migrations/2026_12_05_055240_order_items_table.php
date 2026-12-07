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
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->references('id')
                ->on('orders')
                ->constrained()
                ->cascadeOnDelete()
                ->onUpdate('cascade');
            $table->foreignId('product_id')
                ->references('id')
                ->on('products')
                ->constrained()
                ->cascadeOnDelete()
                ->onUpdate('cascade');

            $table->string('pro_name');

            $table->smallInteger('quantity');
            $table->bigInteger('price');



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
