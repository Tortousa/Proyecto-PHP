<?php

namespace App\Livewire\Forms;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Form;

// Filtros del buscador de coches (CarSearch): portada, dashboard y flota.
// Cada filtro se guarda en la URL (#[Url]): se conserva al recargar, al volver atrás y al compartir el enlace.
// Como la URL la puede escribir cualquiera, los valores que no valen se ignoran en vez de dar error.
class CarFilters extends Form
{
    // Siempre a la vista
    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    // Datos del coche
    #[Url(except: '')]
    public string $make = '';

    #[Url(except: '')]
    public string $model = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $fuel = '';

    #[Url(as: 'year', except: '')]
    public string $minYear = '';

    #[Url(as: 'km', except: '')]
    public string $maxMileage = '';

    // Equipamiento: ids de Feature; el coche debe tenerlos todos
    #[Url(except: [])]
    public array $features = [];

    // Alquiler
    #[Url(except: '')]
    public string $branch = '';

    #[Url(as: 'min', except: '')]
    public string $minPrice = '';

    #[Url(as: 'max', except: '')]
    public string $maxPrice = '';

    // Solo en la flota: published | unpublished
    #[Url(except: '')]
    public string $status = '';

    #[Url(except: 'latest')]
    public string $sort = 'latest';

    public function apply(Builder $query): Builder
    {
        // Cada palabra debe estar en la marca o en el modelo: "seat ibiza" encuentra el Seat Ibiza
        foreach (array_slice(preg_split('/\s+/', trim($this->search), -1, PREG_SPLIT_NO_EMPTY), 0, 5) as $word) {
            $term = '%' . addcslashes($word, '%_\\') . '%';
            $query->where(fn (Builder $q) => $q
                ->whereHas('maker', fn (Builder $m) => $m->where('name', 'like', $term))
                ->orWhereHas('model', fn (Builder $m) => $m->where('name', 'like', $term)));
        }

        $query
            ->when($this->make !== '', fn (Builder $q) => $q->where('cars.maker_id', (int) $this->make))
            ->when($this->model !== '', fn (Builder $q) => $q->where('cars.model_id', (int) $this->model))
            ->when($this->type !== '', fn (Builder $q) => $q->where('cars.car_type_id', (int) $this->type))
            ->when($this->fuel !== '', fn (Builder $q) => $q->ofFuelType((int) $this->fuel))
            ->when($this->branch !== '', fn (Builder $q) => $q->atBranch((int) $this->branch))
            ->when($this->number($this->minYear) !== null, fn (Builder $q) => $q->where('cars.year', '>=', $this->number($this->minYear)))
            ->when($this->number($this->maxMileage) !== null, fn (Builder $q) => $q->where('cars.mileage', '<=', $this->number($this->maxMileage)))
            ->priceBetween($this->number($this->minPrice), $this->number($this->maxPrice))
            ->withFeatures($this->featureIds());

        if ($dates = $this->dates()) {
            $query->availableBetween(...$dates);
        }

        match ($this->sort) {
            'price_asc'  => $query->orderBy('cars.daily_rate'),
            'price_desc' => $query->orderByDesc('cars.daily_rate'),
            default      => $query->orderByDesc('cars.created_at'),
        };

        return $query->orderByDesc('cars.id'); // desempate: ningún coche se repite ni se pierde entre páginas
    }

    // Fechas de recogida y devolución solo si están las dos y forman un periodo válido
    public function dates(): ?array
    {
        $from = $this->date($this->from);
        $to   = $this->date($this->to);

        return $from && $to && $from->gte(today()) && $to->gte($from)
            ? [$from->toDateString(), $to->toDateString()]
            : null;
    }

    // Aviso para quien ha rellenado fechas que todavía no filtran
    public function datesHint(): ?string
    {
        return match (true) {
            $this->dates() !== null || ($this->from === '' && $this->to === '') => null,
            $this->from === '' || $this->to === '' => __('Choose both dates to see which vehicles are free.'),
            default => __('The return date must be on or after the pickup date, and neither can be in the past.'),
        };
    }

    // ¿Hay algún filtro puesto? (el orden no oculta coches, así que no cuenta)
    public function isFiltering(): bool
    {
        return array_filter($this->except('sort')) !== [];
    }

    /** @return int[] */
    public function featureIds(): array
    {
        return array_values(array_unique(array_map('intval', array_filter($this->features, 'is_numeric'))));
    }

    // Número positivo, o null si está vacío o no es un número
    public function number(string $value): ?float
    {
        return is_numeric($value) && $value >= 0 && is_finite((float) $value) ? (float) $value : null;
    }

    // Quita un filtro desde su etiqueta ("make", "dates", "features.3"...)
    public function remove(string $key): void
    {
        if (str_starts_with($key, 'features.')) {
            $this->features = array_values(array_diff($this->featureIds(), [(int) substr($key, 9)]));

            return;
        }

        match ($key) {
            'dates' => $this->reset('from', 'to'),
            'make'  => $this->reset('make', 'model'), // el modelo depende de la marca
            'search', 'model', 'type', 'fuel', 'minYear', 'maxMileage', 'branch', 'minPrice', 'maxPrice', 'status', 'sort' => $this->reset($key),
            default => null,
        };
    }

    private function date(string $value): ?Carbon
    {
        return Carbon::hasFormat($value, 'Y-m-d') ? Carbon::createFromFormat('!Y-m-d', $value) : null;
    }
}
