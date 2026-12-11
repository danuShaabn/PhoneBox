<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description');
            $table->unsignedInteger('price'); // în lei
            $table->unsignedInteger('old_price')->nullable(); // prețul de dinainte de reducere
            $table->unsignedInteger('stock')->default(0);
            $table->string('color')->nullable();
            $table->unsignedSmallInteger('storage_gb')->nullable(); // doar la telefoane
            $table->text('specs')->nullable(); // JSON păstrat ca text, ca să rămână ordinea cheilor; de exemplu {"Ecran": "6.1\"", "Baterie": "3349 mAh"}
            $table->string('image')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
