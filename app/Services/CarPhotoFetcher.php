<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// Busca fotos en Wikimedia Commons y guarda una copia en el disco car_photos (public/images/cars).
// Commons solo admite licencias libres, pero casi todas obligan a citar al autor:
// cada foto se apunta en credits.json, que es lo que enseña la página de créditos.
class CarPhotoFetcher
{
    public const DISK = 'car_photos';
    public const CREDITS = 'credits.json';

    // Palabras del título que delatan una foto que no sirve para el catálogo
    private const UNWANTED = ['interior', 'rear', 'back', 'heck', 'engine', 'motor show', 'dashboard', 'cockpit', 'wheel', 'logo', 'badge',
        'police', 'polic', 'taxi', 'ambulance', 'crash', 'rally', 'race', 'racing', 'wrc', 'cup', 'concept', 'seats', 'detail', 'polizei', 'camper'];

    // Busca la mejor foto para el texto y la guarda como {slug}.jpg. Devuelve su ficha o null si no hay ninguna.
    public function fetch(string $slug, string $search): ?array
    {
        $files = $this->query([
            'generator'    => 'search',
            'gsrnamespace' => 6, // espacio de nombres "File"
            'gsrlimit'     => 30,
            'gsrsearch'    => $search . ' filetype:bitmap',
        ]);

        $best = collect($files)
            ->filter(fn (array $file) => $this->isUsable($file, $search))
            ->sortByDesc(fn (array $file) => $this->score($file))
            ->first();

        return $best ? $this->store($slug, $best) : null;
    }

    // Guarda un archivo concreto de Commons ("File:Seat Ibiza.jpg"), para corregir a mano una mala elección
    public function fetchFile(string $slug, string $title): ?array
    {
        $file = $this->query(['titles' => Str::start($title, 'File:')])[0] ?? null;

        return $file && isset($file['imageinfo']) ? $this->store($slug, $file) : null;
    }

    /** @return array<string, array> slug => ficha de la foto */
    public function credits(): array
    {
        return json_decode(Storage::disk(self::DISK)->get(self::CREDITS) ?? '', true) ?? [];
    }

    private function query(array $params): array
    {
        $response = $this->http()->get(config('services.wikimedia.endpoint'), $params + [
            'action'     => 'query',
            'format'     => 'json',
            'prop'       => 'imageinfo',
            'iiprop'     => 'url|size|mime|extmetadata',
            'iiurlwidth' => 960,
        ])->throw();

        return array_values($response->json('query.pages') ?? []);
    }

    // Foto JPEG apaisada, de buena resolución y con todas las palabras buscadas en el título
    private function isUsable(array $file, string $search): bool
    {
        $info  = $file['imageinfo'][0] ?? null;
        $title = $this->normalize($file['title']);

        if (!$info || $info['mime'] !== 'image/jpeg' || $info['width'] < 1200) {
            return false;
        }

        $ratio = $info['width'] / $info['height'];

        return $ratio >= 1.2 && $ratio <= 2
            && !Str::contains($title, self::UNWANTED)
            && collect(explode(' ', $this->normalize($search)))->every(fn (string $word) => str_contains($title, $word));
    }

    // Mejor cuanto más arriba en la búsqueda, más reciente y si se anuncia como vista delantera
    private function score(array $file): int
    {
        $title = $this->normalize($file['title']);
        $year  = preg_match('/\b(20[12]\d)\b/', $title, $m) ? (int) $m[1] : 2005;

        return ($year - 2005) * 2
            + (Str::contains($title, ['front', 'frontansicht']) ? 15 : 0)
            - ($file['index'] ?? 0);
    }

    private function store(string $slug, array $file): array
    {
        $info = $file['imageinfo'][0];
        $meta = $info['extmetadata'] ?? [];
        $text = fn (string $key) => trim(html_entity_decode(strip_tags($meta[$key]['value'] ?? ''), ENT_QUOTES));

        $photo = $this->http()->get($info['thumburl'] ?? $info['url'])->throw()->body();
        $credit = [
            'title'       => Str::of($file['title'])->after('File:')->beforeLast('.')->toString(),
            'author'      => Str::limit($text('Artist') ?: 'Wikimedia Commons', 100),
            'license'     => $text('LicenseShortName'),
            'license_url' => $text('LicenseUrl'),
            'source'      => $info['descriptionurl'],
        ];

        $credits = [$slug => $credit] + $this->credits();
        ksort($credits);

        $disk = Storage::disk(self::DISK);
        $disk->put("$slug.jpg", $photo);
        $disk->put(self::CREDITS, json_encode($credits, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $credit;
    }

    // Wikimedia pide identificar al programa que consulta su API
    private function http()
    {
        return Http::withUserAgent(config('services.wikimedia.user_agent'))->timeout(20)->retry(3, 2000);
    }

    private function normalize(string $text): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($text))));
    }
}
