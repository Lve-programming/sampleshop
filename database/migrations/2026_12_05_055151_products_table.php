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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('pro_name');
            // $table->foreignId('category_id')
            //     ->references('id')
            //     ->on('categories')
            //     ->constrained()
            //     ->cascadeOnDelete()
            //     ->onUpdate('cascade');
            $table->text('description');
            $table->bigInteger('price');
            $table->smallInteger('count');
            $table->boolean('is_active');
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
