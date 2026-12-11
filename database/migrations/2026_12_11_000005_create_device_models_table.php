<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('name'); // de exemplu „iPhone 15”
            $table->timestamps();
        });

        // pivot: ce accesorii sunt compatibile cu ce modele de telefon
        Schema::create('device_model_product', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_model_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'device_model_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_model_product');
        Schema::dropIfExists('device_models');
    }
};
