<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Órdenes de trabajo con intervalo [start_date, end_date] en el que el vehículo está en taller
// (bloquea reservas incompatibles), mecánico asignado y coste.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->foreignId('assigned_to_id')->nullable()->after('reported_by_id')->constrained('users')->nullOnDelete();
            $table->date('start_date')->nullable()->after('odometer');
            $table->renameColumn('due_date', 'end_date');
            $table->decimal('cost', 10, 2)->nullable()->after('findings');
            $table->index(['car_id', 'start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropIndex(['car_id', 'start_date', 'end_date']);
            $table->dropConstrainedForeignId('assigned_to_id');
            $table->dropColumn(['start_date', 'cost']);
            $table->renameColumn('end_date', 'due_date');
        });
    }
};
