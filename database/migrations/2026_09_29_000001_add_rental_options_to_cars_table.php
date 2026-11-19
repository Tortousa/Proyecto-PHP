<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->boolean('is_rentable')->default(false)->after('price');
            $table->decimal('daily_rental_price', 10, 2)->nullable()->after('is_rentable');
        });
    }

    public function down(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->dropColumn(['is_rentable', 'daily_rental_price']);
        });
    }
};