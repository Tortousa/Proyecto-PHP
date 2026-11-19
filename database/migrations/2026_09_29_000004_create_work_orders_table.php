<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained()->restrictOnDelete();
            $table->foreignId('reported_by_id')->constrained('users')->restrictOnDelete();
            $table->string('type', 20);
            $table->text('description');
            $table->string('status', 20)->default('open');
            $table->unsignedInteger('odometer')->nullable();
            $table->text('findings')->nullable();
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['car_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_orders');
    }
};