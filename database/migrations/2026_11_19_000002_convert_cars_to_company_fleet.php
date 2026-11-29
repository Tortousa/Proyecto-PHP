<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// La flota pasa a ser de la empresa: el coche pertenece a una sucursal, no a un usuario.
// - Se crea una sucursal por cada ciudad que ya tenía coches o personal (se conservan los datos).
// - cars: fuera user_id, city_id, address, phone, price e is_rentable;
//   daily_rental_price pasa a daily_rate y se añaden matrícula y fianza.
// - users: branch_city_id se sustituye por branch_id.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('id')->constrained('branches')->restrictOnDelete();
            $table->string('plate', 10)->nullable()->unique()->after('vin');
            $table->decimal('deposit', 10, 2)->default(300)->after('daily_rental_price');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('rol')->constrained('branches')->nullOnDelete();
        });

        $this->createBranchesFromExistingCities();

        Schema::table('cars', function (Blueprint $table) {
            $table->dropIndex(['price']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('city_id');
            $table->dropColumn(['address', 'phone', 'price', 'is_rentable']);
            $table->renameColumn('daily_rental_price', 'daily_rate');
        });

        DB::table('cars')->whereNull('daily_rate')->update(['daily_rate' => 45]);

        Schema::table('cars', function (Blueprint $table) {
            $table->decimal('daily_rate', 10, 2)->default(45)->nullable(false)->change();
            $table->unsignedBigInteger('branch_id')->nullable(false)->change();
            $table->index('daily_rate');
            $table->index(['branch_id', 'car_type_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_city_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('branch_city_id')->nullable()->after('rol')->constrained('cities')->nullOnDelete();
        });

        foreach (DB::table('users')->whereNotNull('branch_id')->get() as $user) {
            DB::table('users')->where('id', $user->id)->update([
                'branch_city_id' => DB::table('branches')->where('id', $user->branch_id)->value('city_id'),
            ]);
        }

        Schema::table('cars', function (Blueprint $table) {
            $table->dropIndex(['daily_rate']);
            $table->renameColumn('daily_rate', 'daily_rental_price');
        });

        Schema::table('cars', function (Blueprint $table) {
            $table->decimal('daily_rental_price', 10, 2)->nullable()->default(null)->change();
            $table->integer('price')->default(0)->index();
            $table->boolean('is_rentable')->default(true);
            $table->string('address')->default('');
            $table->string('phone', 45)->default('');
            $table->foreignId('city_id')->nullable()->constrained('cities');
            $table->foreignId('user_id')->nullable()->constrained('users');
        });

        foreach (DB::table('cars')->get() as $car) {
            $branch = DB::table('branches')->find($car->branch_id);
            DB::table('cars')->where('id', $car->id)->update([
                'city_id' => $branch?->city_id,
                'address' => $branch?->address ?? '',
                'phone'   => $branch?->phone ?? '',
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
        });

        Schema::table('cars', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropIndex(['branch_id', 'car_type_id']);
            $table->dropColumn('branch_id');
            $table->dropUnique(['plate']);
            $table->dropColumn(['plate', 'deposit']);
        });
    }

    // Una sucursal por ciudad con coches o personal; reutiliza la dirección/teléfono del primer coche.
    private function createBranchesFromExistingCities(): void
    {
        $cityIds = DB::table('cars')->pluck('city_id')
            ->merge(DB::table('users')->whereNotNull('branch_city_id')->pluck('branch_city_id'))
            ->filter()
            ->unique();

        foreach ($cityIds as $cityId) {
            $sample = DB::table('cars')->where('city_id', $cityId)->orderBy('id')->first();
            $city   = DB::table('cities')->find($cityId);

            $branchId = DB::table('branches')->insertGetId([
                'code'       => 'SUC' . str_pad((string) $cityId, 3, '0', STR_PAD_LEFT),
                'name'       => 'Segunda Marcha ' . ($city->name ?? $cityId),
                'city_id'    => $cityId,
                'address'    => $sample->address ?? 'Sin dirección',
                'phone'      => $sample->phone ?? '000000000',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('cars')->where('city_id', $cityId)->update(['branch_id' => $branchId]);
            DB::table('users')->where('branch_city_id', $cityId)->update(['branch_id' => $branchId]);
        }
    }
};
