<?php

namespace App\Console\Commands;

use App\Models\CarModel;
use App\Models\CarType;
use App\Services\CarImageService;
use App\Services\CarPhotoFetcher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;

// Descarga de Wikimedia Commons una foto por modelo y otra por tipo de vehículo.
// Solo hace falta lanzarlo al añadir modelos: la web usa la copia guardada, sin conectarse a nada.
class FetchCarPhotos extends Command
{
    protected $signature = 'app:fetch-car-photos
                            {--only= : Photo name, e.g. seat-ibiza or type-suv}
                            {--file= : Exact Commons file for that photo, e.g. "File:2021 Seat Ibiza FR.jpg"}
                            {--force : Download again the photos that already exist}';
    protected $description = 'Downloads one photo per car model from Wikimedia Commons';

    // Foto genérica de cada tipo: un modelo corriente que no está en la flota
    private const TYPE_SEARCHES = ['car' => 'Kia Ceed', 'suv' => 'Kia Sportage', 'van' => 'Citroen Jumpy', 'motorbike' => 'Kawasaki Z650'];

    public function handle(CarPhotoFetcher $fetcher): int
    {
        $photos = $this->photos();

        if ($only = $this->option('only')) {
            if (!isset($photos[$only])) {
                $this->error(__('There is no photo called :name.', ['name' => $only]));

                return self::FAILURE;
            }
            $photos = [$only => $photos[$only]];
        } elseif ($this->option('file')) {
            $this->error(__('Use --file together with --only.'));

            return self::FAILURE;
        }

        $missing = 0;

        foreach ($photos as $slug => $search) {
            if (!$only && !$this->option('force') && Storage::disk(CarPhotoFetcher::DISK)->exists("$slug.jpg")) {
                continue;
            }

            Sleep::for(3)->seconds(); // Wikimedia bloquea un rato a quien pregunta demasiado rápido

            // Un fallo de red en una foto no impide descargar las demás
            try {
                $credit = $this->option('file')
                    ? $fetcher->fetchFile($slug, $this->option('file'))
                    : $fetcher->fetch($slug, $search);
            } catch (\Throwable $e) {
                $credit = null;
                $this->warn($e->getMessage());
            }

            if ($credit) {
                $this->info("$slug: {$credit['title']} ({$credit['author']}, {$credit['license']})");
            } else {
                $missing++;
                $this->warn(__('No photo found for :name.', ['name' => $slug]));
            }
        }

        $this->line(__('Photos saved in public/images/cars. Check them and replace any wrong one with --only and --file.'));

        return $missing ? self::FAILURE : self::SUCCESS;
    }

    /** @return array<string, string> nombre de la foto => texto que se busca */
    private function photos(): array
    {
        $models = CarModel::has('cars')->with('maker')->get()
            ->mapWithKeys(fn (CarModel $model) => [CarImageService::modelSlug($model->maker->name, $model->name) => "{$model->maker->name} {$model->name}"]);

        $types = CarType::pluck('name')
            ->filter(fn (string $name) => isset(self::TYPE_SEARCHES[Str::slug($name)]))
            ->mapWithKeys(fn (string $name) => [CarImageService::typeSlug($name) => self::TYPE_SEARCHES[Str::slug($name)]]);

        return $models->merge($types)->sortKeys()->all();
    }
}
