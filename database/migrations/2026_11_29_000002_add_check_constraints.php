<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Restricciones CHECK: la base de datos rechaza datos incoherentes aunque fallen las validaciones
// de la aplicación (fechas invertidas, importes negativos, cantidades a cero...).
// SQL estándar compatible con MariaDB 10.2+, MySQL 8.0.16+ y PostgreSQL.
return new class extends Migration
{
    private const CHECKS = [
        'cars' => [
            'chk_cars_daily_rate' => 'daily_rate > 0',
            'chk_cars_deposit'    => 'deposit >= 0',
            'chk_cars_mileage'    => 'mileage >= 0',
        ],
        'rentals' => [
            'chk_rentals_dates'   => 'end_date >= start_date',
            'chk_rentals_days'    => 'days >= 1',
            'chk_rentals_amounts' => 'daily_rate >= 0 AND base_amount >= 0 AND insurance_amount >= 0 AND extras_amount >= 0 AND total_price >= 0',
            'chk_rentals_deposit' => 'deposit_amount >= 0',
            'chk_rentals_mileage' => 'end_mileage IS NULL OR start_mileage IS NULL OR end_mileage >= start_mileage',
        ],
        'rental_extra' => [
            'chk_rental_extra_quantity' => 'quantity >= 1',
            'chk_rental_extra_amounts'  => 'unit_price >= 0 AND subtotal >= 0',
        ],
        'extras' => [
            'chk_extras_price'        => 'price >= 0',
            'chk_extras_max_quantity' => 'max_quantity >= 1',
        ],
        'insurances' => [
            'chk_insurances_amounts' => 'daily_price >= 0 AND deductible >= 0',
        ],
        'work_orders' => [
            'chk_work_orders_dates' => 'end_date IS NULL OR start_date IS NULL OR end_date >= start_date',
            'chk_work_orders_cost'  => 'cost IS NULL OR cost >= 0',
        ],
        'invoices' => [
            'chk_invoices_amounts' => 'base_amount >= 0 AND tax_amount >= 0 AND total >= 0 AND tax_rate >= 0',
        ],
    ];

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return; // SQLite no permite añadir CHECK a tablas existentes
        }

        foreach (self::CHECKS as $table => $checks) {
            foreach ($checks as $name => $expression) {
                DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$expression})");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        foreach (self::CHECKS as $table => $checks) {
            foreach (array_keys($checks) as $name) {
                DB::statement("ALTER TABLE {$table} DROP CONSTRAINT {$name}");
            }
        }
    }
};
