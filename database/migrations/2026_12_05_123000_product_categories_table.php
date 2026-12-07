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
        Schema::create(
            'products_categories',
            function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')
                    ->on('categories')
                    ->constrained()
                    ->cascadeOnDelete()
                    ->onUpdate('cascade');

                $table->foreignId('product_id')
                    ->on('products')
                    ->constrained()
                    ->cascadeOnDelete()
                    ->onUpdate('cascade');
            }
        );
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
