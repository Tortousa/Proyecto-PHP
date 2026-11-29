<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Factura de un alquiler (1:1 con rentals). Se emite al cerrar el alquiler y desglosa
// el ingreso (total_price de la reserva, IVA incluido) en base imponible + IVA.
// La fianza no se factura: no es ingreso, se devuelve al cliente.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->unique()->constrained()->restrictOnDelete();
            $table->string('number', 20)->unique();          // FAC-2026-000001
            $table->date('issued_at');
            $table->decimal('base_amount', 10, 2);
            $table->decimal('tax_rate', 5, 2)->default(21);  // % de IVA aplicado
            $table->decimal('tax_amount', 10, 2);
            $table->decimal('total', 10, 2);
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index('issued_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
