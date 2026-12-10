<?php

namespace App\Services;

use App\Models\Car;
use Illuminate\Http\UploadedFile;

// Servicio centralizado para todo lo relacionado con imágenes de vehículos.
// Cualquier parte del proyecto que necesite guardar o generar imágenes pasa por aquí.
class CarImageService
{
    // Valor de image_path para los vehículos sin foto: la imagen se genera al vuelo (ver render()).
    public const PLACEHOLDER = 'placeholder';

    // Color de fondo según el tipo de vehículo [R, G, B]
    private const TYPE_COLORS = [
        'car'       => [30, 58, 95],
        'suv'       => [22, 78, 60],
        'van'       => [120, 63, 18],
        'motorbike' => [110, 26, 36],
    ];

    // Guarda cada archivo subido en storage y crea su registro en la BD.
    // Usado por Web\CarController y Api\CarController.
    public function save(Car $car, array $files): void
    {
        foreach ($files as $file) {
            if (!$file instanceof UploadedFile) {
                continue;
            }

            $path = $file->store('cars', 'public');

            $car->images()->create([
                'image_path' => $path,
                'position'   => $car->images()->count() + 1,
            ]);
        }
    }

    // Ruta que se guarda para un vehículo sin foto propia.
    // Antes era una URL de LoremFlickr; ahora se genera en local para no depender de un servicio externo.
    public function placeholder(Car $_car): string
    {
        return self::PLACEHOLDER;
    }

    // Genera un JPEG 800×600 con la marca, el modelo y el tipo del vehículo.
    public function render(Car $car): string
    {
        $car->loadMissing(['maker', 'model', 'carType']);

        $width  = 800;
        $height = 600;
        $image  = imagecreatetruecolor($width, $height);

        [$r, $g, $b] = self::TYPE_COLORS[mb_strtolower($car->carType->name ?? '')] ?? [31, 41, 55];
        imagefill($image, 0, 0, imagecolorallocate($image, $r, $g, $b));

        $yellow = imagecolorallocate($image, 250, 204, 21);
        $white  = imagecolorallocate($image, 255, 255, 255);
        $muted  = imagecolorallocate($image, 209, 213, 219);

        // Franja inferior con la marca de la empresa
        imagefilledrectangle($image, 0, $height - 70, $width, $height, $yellow);
        $this->drawText($image, 'Segunda Marcha', $height - 55, 3, imagecolorallocate($image, 17, 24, 39));

        $title = strtoupper($this->ascii(trim(($car->maker->name ?? '') . ' ' . ($car->model->name ?? ''))));
        $this->drawText($image, $title, 220, $this->fitScale($title, $width - 80, 6), $white);
        $this->drawText($image, strtoupper($this->ascii($car->carType->name ?? '')), 330, 3, $muted);
        $this->drawText($image, (string) $car->year, 390, 2, $muted);

        ob_start();
        imagejpeg($image, null, 85);

        return (string) ob_get_clean();
    }

    // Escribe un texto centrado ampliando la fuente interna de GD (9×15 px) por un factor entero
    private function drawText(\GdImage $image, string $text, int $y, int $scale, int $color): void
    {
        if ($text === '') {
            return;
        }

        $font  = 5;
        $textW = imagefontwidth($font) * strlen($text);
        $textH = imagefontheight($font);

        $small = imagecreatetruecolor($textW, $textH);
        $bg    = imagecolorallocate($small, 255, 0, 255);
        imagefill($small, 0, 0, $bg);
        imagecolortransparent($small, $bg);
        imagestring($small, $font, 0, 0, $text, $this->copyColor($image, $small, $color));

        $destW = $textW * $scale;
        $x     = (int) ((imagesx($image) - $destW) / 2);
        imagecopyresized($image, $small, $x, $y, 0, 0, $destW, $textH * $scale, $textW, $textH);
    }

    private function copyColor(\GdImage $from, \GdImage $to, int $color): int
    {
        $rgb = imagecolorsforindex($from, $color);

        return imagecolorallocate($to, $rgb['red'], $rgb['green'], $rgb['blue']);
    }

    private function fitScale(string $text, int $maxWidth, int $maxScale): int
    {
        $charWidth = imagefontwidth(5);

        return max(1, min($maxScale, intdiv($maxWidth, max(1, strlen($text) * $charWidth))));
    }

    // La fuente interna de GD solo tiene ASCII: León → Leon
    private function ascii(string $text): string
    {
        return \Illuminate\Support\Str::ascii($text);
    }
}
