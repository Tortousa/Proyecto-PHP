<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Catálogos de lo que el cliente contrata con la reserva:
// - extras: GPS, silla infantil, conductor adicional... (precio por día o por alquiler)
// - insurances: coberturas con precio diario y franquicia
// El precio de catálogo puede cambiar; el acordado se congela en la reserva.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extras', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('pricing_type', 20)->default('per_day'); // per_day | per_rental
            $table->decimal('price', 10, 2);
            $table->unsignedTinyInteger('max_quantity')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('insurances', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('daily_price', 10, 2)->default(0);
            $table->decimal('deductible', 10, 2)->default(0); // franquicia a cargo del cliente
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insurances');
        Schema::dropIfExists('extras');
    }
};
