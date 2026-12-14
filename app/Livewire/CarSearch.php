<?php

namespace App\Livewire;

use App\Livewire\Forms\CarFilters;
use App\Models\Branch;
use App\Models\Car;
use App\Models\CarModel;
use App\Models\CarType;
use App\Models\Feature;
use App\Models\FuelType;
use App\Models\Maker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

// Buscador de coches en tiempo real. Es el mismo en tres páginas:
// - home y dashboard: coches del catálogo (publicados y de una sucursal activa).
// - fleet: coches que gestiona el personal (CarPolicy::viewAny), con sus botones de editar y retirar;
//   el admin ve todas las sucursales y el resto solo la suya.
class CarSearch extends Component
{
    use WithPagination;

    public const HOME = 'home';
    public const DASHBOARD = 'dashboard';
    public const FLEET = 'fleet';

    private const PER_PAGE = 12;

    // Locked: el navegador no puede cambiar de catálogo a flota
    #[Locked]
    public string $context = self::HOME;

    public CarFilters $filters;

    public function mount(string $context = self::HOME): void
    {
        $this->context = $context;
    }

    // Al cambiar cualquier filtro se vuelve a la primera página
    public function updated(string $property): void
    {
        if (str_starts_with($property, 'filters.')) {
            $this->backToStart();
        }
        if ($property === 'filters.make') {
            $this->filters->reset('model');
        }
    }

    public function removeFilter(string $key): void
    {
        $this->filters->remove($key);
        $this->backToStart();
    }

    public function clearFilters(): void
    {
        $this->filters->reset();
        $this->backToStart();
    }

    private function backToStart(): void
    {
        $this->resetPage();
        $this->dispatch('cars-filtered')->self(); // la vista sube al principio de la lista si hace falta
    }

    public function toggleFavourite(int $carId): void
    {
        if (!auth()->check()) {
            $this->redirectRoute('login');

            return;
        }

        // El estado real sale de la BD y el coche se revalida: si no existe o no se puede ver, no se hace nada
        if (auth()->user()->toggleFavourite($carId) !== null) {
            $this->dispatch('favouriteToggled');
        }
    }

    // La lista de favoritos del dashboard ha cambiado: se repintan los corazones
    #[On('favouritesChanged')]
    public function refreshFavourites(): void {}

    public function render()
    {
        $options = $this->options();

        return view('livewire.car-search', [
            'cars' => $this->filters->apply($this->baseQuery())
                ->with(['maker', 'model', 'primaryImage', 'city', 'fuelType'])
                ->paginate(self::PER_PAGE),
            'options'      => $options,
            'chips'        => $this->chips($options),
            'favouriteIds' => auth()->user()?->favouriteCars()->pluck('cars.id')->all() ?? [],
        ]);
    }

    private function baseQuery(): Builder
    {
        if ($this->context !== self::FLEET) {
            return Car::published();
        }

        $this->authorize('viewAny', Car::class);
        $user = auth()->user();

        return Car::query()
            ->when(!$user->isAdmin(), fn (Builder $q) => $q->atBranch($user->branch_id))
            ->when($this->filters->status === 'published', fn (Builder $q) => $q->whereNotNull('cars.published_at'))
            ->when($this->filters->status === 'unpublished', fn (Builder $q) => $q->whereNull('cars.published_at'));
    }

    // Opciones de los desplegables. Solo marcas y modelos que tienen algún coche.
    private function options(): array
    {
        return [
            'makers'   => Maker::has('cars')->orderBy('name')->get(),
            'models'   => $this->filters->make === '' ? collect()
                : CarModel::has('cars')->where('maker_id', (int) $this->filters->make)->orderBy('name')->get(),
            'types'    => CarType::orderBy('id')->get(),
            'fuels'    => FuelType::orderBy('id')->get(),
            'features' => Feature::orderBy('name')->get()->groupBy('category'),
            'branches' => $this->branchOptions(),
        ];
    }

    private function branchOptions(): Collection
    {
        if ($this->context !== self::FLEET) {
            return Branch::active()->orderBy('name')->get();
        }

        // Quien solo ve su sucursal no tiene nada que elegir
        return auth()->user()?->isAdmin() ? Branch::orderBy('name')->get() : collect();
    }

    // Etiquetas de los filtros aplicados: clave (para removeFilter) => texto
    private function chips(array $options): array
    {
        $f      = $this->filters;
        $name   = fn (string $list, string $id) => $options[$list]->firstWhere('id', (int) $id)?->name;
        // number_format y no Number::format: este necesita la extensión intl, que no está en el servidor (Dockerfile)
        [$decimal, $thousands] = app()->getLocale() === 'es' ? [',', '.'] : ['.', ','];
        $number = fn (string $value) => ($n = $f->number($value)) === null ? null
            : number_format($n, floor($n) === $n ? 0 : 2, $decimal, $thousands);
        $text   = fn (string $key, string $param, ?string $value) => $value === null ? null : __($key, [$param => $value]);
        $date   = fn (string $value) => Carbon::parse($value)->format('d/m/Y');
        $dates  = $f->dates();

        $chips = [
            'search'     => trim($f->search) !== '' ? '"' . trim($f->search) . '"' : null,
            'dates'      => $dates ? $date($dates[0]) . ' – ' . $date($dates[1]) : null,
            'make'       => $name('makers', $f->make),
            'model'      => $name('models', $f->model),
            'type'       => ($v = $name('types', $f->type)) ? __($v) : null,
            'fuel'       => ($v = $name('fuels', $f->fuel)) ? __($v) : null,
            'minYear'    => $f->number($f->minYear) === null ? null : __('From :year', ['year' => (int) $f->minYear]),
            'maxMileage' => $text('Up to :km km', 'km', $number($f->maxMileage)),
        ];

        foreach ($f->featureIds() as $id) {
            $chips["features.$id"] = ($v = $options['features']->flatten()->firstWhere('id', $id)?->name) ? __($v) : null;
        }

        $chips += [
            'branch'   => $name('branches', $f->branch),
            'minPrice' => $text('From :price €/day', 'price', $number($f->minPrice)),
            'maxPrice' => $text('Up to :price €/day', 'price', $number($f->maxPrice)),
            'status'   => $this->context !== self::FLEET ? null : match ($f->status) {
                'published' => __('Published'), 'unpublished' => __('Unpublished'), default => null,
            },
            'sort'     => match ($f->sort) {
                'price_asc' => __('Price: low to high'), 'price_desc' => __('Price: high to low'), default => null,
            },
        ];

        return array_filter($chips);
    }
}
