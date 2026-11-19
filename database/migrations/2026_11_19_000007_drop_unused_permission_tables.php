<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

// Los roles se gestionan con la columna users.rol + RoleMiddleware + Policies.
// Se eliminan las tablas que dejó una instalación previa de spatie/laravel-permission (nunca usadas).
return new class extends Migration
{
    private const TABLES = ['role_has_permissions', 'model_has_roles', 'model_has_permissions', 'roles', 'permissions'];

    public function up(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // Sin vuelta atrás: el proyecto no usa esas tablas.
    }
};
