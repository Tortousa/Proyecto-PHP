<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Equipamiento del vehículo como catálogo (features) + relación n:n con cars (car_feature).
// Antes era una tabla 1:1 con una columna booleana por característica (car_features);
// los datos existentes se trasladan a la nueva relación y la tabla antigua se elimina.
return new class extends Migration
{
    // columna antigua => [nombre visible, categoría]
    private const LEGACY = [
        'abs'                    => ['ABS', 'seguridad'],
        'air_conditioning'       => ['Air conditioning', 'confort'],
        'power_windows'          => ['Power windows', 'confort'],
        'power_door_locks'       => ['Central locking', 'seguridad'],
        'cruise_control'         => ['Cruise control', 'conduccion'],
        'bluetooth_connectivity' => ['Bluetooth', 'multimedia'],
        'remote_start'           => ['Remote start', 'confort'],
        'gps_navigation'         => ['Built-in GPS navigation', 'multimedia'],
        'heated_seats'           => ['Heated seats', 'confort'],
        'climate_control'        => ['Climate control', 'confort'],
        'rear_parking_sensors'   => ['Parking sensors', 'seguridad'],
        'leather_seats'          => ['Leather seats', 'confort'],
    ];

    public function up(): void
    {
        Schema::create('features', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique();
            $table->string('name');
            $table->string('category', 30)->default('confort');
        });

        Schema::create('car_feature', function (Blueprint $table) {
            $table->foreignId('car_id')->constrained()->cascadeOnDelete();
            $table->foreignId('feature_id')->constrained()->cascadeOnDelete();
            $table->primary(['car_id', 'feature_id']);
        });

        $ids = [];
        foreach (self::LEGACY as $column => [$name, $category]) {
            $ids[$column] = DB::table('features')->insertGetId([
                'slug' => $column, 'name' => $name, 'category' => $category,
            ]);
        }

        if (Schema::hasTable('car_features')) {
            foreach (DB::table('car_features')->get() as $row) {
                foreach ($ids as $column => $featureId) {
                    if (!empty($row->{$column})) {
                        DB::table('car_feature')->insertOrIgnore(['car_id' => $row->car_id, 'feature_id' => $featureId]);
                    }
                }
            }
            Schema::drop('car_features');
        }
    }

    public function down(): void
    {
        Schema::create('car_features', function (Blueprint $table) {
            $table->unsignedBigInteger('car_id')->primary();
            foreach (array_keys(self::LEGACY) as $column) {
                $table->boolean($column)->default(0);
            }
        });

        Schema::dropIfExists('car_feature');
        Schema::dropIfExists('features');
    }
};
