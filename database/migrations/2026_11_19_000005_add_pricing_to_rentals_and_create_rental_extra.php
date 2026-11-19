<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Reserva con precio congelado y dinero separado:
// - Sucursal de recogida y devolución.
// - Tarifa diaria, seguro (precio diario y franquicia) y extras se copian en el momento de reservar.
// - total_price es el ingreso (base + seguro + extras); la fianza va aparte (deposit_*) y no es ingreso.
// - Pivote rental_extra con columnas propias: cantidad, precio unitario acordado, tipo de tarifa y subtotal.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->foreignId('pickup_branch_id')->nullable()->after('managed_by_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('return_branch_id')->nullable()->after('pickup_branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('insurance_id')->nullable()->after('return_branch_id')->constrained('insurances')->nullOnDelete();

            $table->unsignedSmallInteger('days')->default(1)->after('end_date');
            $table->unsignedInteger('mileage_limit')->nullable()->after('days'); // km incluidos; null = ilimitado

            $table->decimal('insurance_daily_rate', 10, 2)->default(0)->after('daily_rate');
            $table->decimal('insurance_deductible', 10, 2)->default(0)->after('insurance_daily_rate');
            $table->decimal('base_amount', 10, 2)->default(0)->after('insurance_deductible');
            $table->decimal('insurance_amount', 10, 2)->default(0)->after('base_amount');
            $table->decimal('extras_amount', 10, 2)->default(0)->after('insurance_amount');

            $table->string('payment_status', 20)->default('unpaid')->after('status'); // unpaid | paid | refunded
            $table->timestamp('paid_at')->nullable()->after('payment_status');
            $table->decimal('deposit_amount', 10, 2)->default(0)->after('total_price');
            $table->string('deposit_status', 20)->default('pending')->after('deposit_amount'); // pending | held | returned | retained
        });

        // Reservas previas: base = total, sucursal = la del coche
        DB::table('rentals')->update(['base_amount' => DB::raw('total_price')]);
        foreach (DB::table('rentals')->get() as $rental) {
            $branchId = DB::table('cars')->where('id', $rental->car_id)->value('branch_id');
            DB::table('rentals')->where('id', $rental->id)->update([
                'pickup_branch_id' => $branchId,
                'return_branch_id' => $branchId,
                'days'             => max(1, (int) round((strtotime($rental->end_date) - strtotime($rental->start_date)) / 86400) + 1),
            ]);
        }

        Schema::create('rental_extra', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->constrained()->cascadeOnDelete();
            $table->foreignId('extra_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('quantity')->default(1);
            $table->string('pricing_type', 20);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('subtotal', 10, 2);
            $table->timestamps();

            $table->unique(['rental_id', 'extra_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_extra');

        Schema::table('rentals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('insurance_id');
            $table->dropConstrainedForeignId('return_branch_id');
            $table->dropConstrainedForeignId('pickup_branch_id');
            $table->dropColumn([
                'days', 'mileage_limit', 'insurance_daily_rate', 'insurance_deductible',
                'base_amount', 'insurance_amount', 'extras_amount',
                'payment_status', 'paid_at', 'deposit_amount', 'deposit_status',
            ]);
        });
    }
};
