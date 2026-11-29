<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// LoremFlickr dejó de responder: las imágenes de relleno de los vehículos pasan a
// generarse en local (CarImageService::render), identificadas con image_path = 'placeholder'.
// Se deja una sola imagen de relleno por vehículo (las demás eran fotos aleatorias repetidas).
return new class extends Migration
{
    public function up(): void
    {
        $external = DB::table('car_images')->where('image_path', 'like', 'https://loremflickr.com/%');

        // Vehículos sin ninguna foto subida: su primera imagen externa pasa a ser el placeholder
        $withUploads = DB::table('car_images')->where('image_path', 'not like', 'http%')->distinct()->pluck('car_id');
        $firstIds = (clone $external)->whereNotIn('car_id', $withUploads)
            ->selectRaw('MIN(id) as id')->groupBy('car_id')->pluck('id');

        DB::table('car_images')->whereIn('id', $firstIds)->update(['image_path' => 'placeholder', 'position' => 1]);
        (clone $external)->delete();
    }

    public function down(): void
    {
        // Las URLs externas ya no funcionan: no se restauran.
    }
};
