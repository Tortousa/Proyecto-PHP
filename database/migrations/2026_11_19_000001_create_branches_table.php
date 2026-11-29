<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Sucursales de Segunda Marcha: punto físico de recogida/devolución con horario y personal propio.
// Sustituye al uso de City como "sucursal": una ciudad puede tener varias sucursales.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name');
            $table->foreignId('city_id')->constrained('cities')->restrictOnDelete();
            $table->string('address');
            $table->string('phone', 45);
            $table->string('email')->nullable();
            $table->time('opens_at')->default('09:00:00');
            $table->time('closes_at')->default('20:00:00');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
