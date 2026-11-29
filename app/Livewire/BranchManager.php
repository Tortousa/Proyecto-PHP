<?php

namespace App\Livewire;

use App\Livewire\Forms\BranchForm;
use App\Models\Branch;
use App\Models\City;
use App\Models\Rental;
use App\Models\State;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Livewire\WithPagination;

// CRUD de sucursales en tiempo real (listado con buscador y filtro, alta, edición, activar/desactivar y baja).
// Permisos en BranchPolicy: el admin gestiona todas; el gerente ve la suya y edita contacto y horario.
// Cada acción se autoriza en el servidor: los botones ocultos no bastan (una llamada Livewire se puede forjar).
class BranchManager extends Component
{
    use AuthorizesRequests, WithPagination;

    public BranchForm $form;

    public string $search = '';
    public string $status = '';        // '' | active | inactive
    public ?int $editingId = null;     // id en edición; 0 = alta nueva; null = formulario cerrado

    public function mount(): void
    {
        $this->authorize('viewAny', Branch::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    // Al cambiar de provincia se vacía la ciudad (el select de ciudades depende de ella)
    public function updatedFormStateId(): void
    {
        $this->form->city_id = null;
    }

    public function create(): void
    {
        $this->authorize('create', Branch::class);

        $this->form->reset();
        $this->resetValidation();
        $this->editingId = 0;
    }

    public function edit(int $branchId): void
    {
        $branch = Branch::with('city')->findOrFail($branchId);
        $this->authorize('update', $branch);

        $this->resetValidation();
        $this->form->load($branch, coreLocked: auth()->user()->cannot('updateCore', $branch));
        $this->editingId = $branch->id;
    }

    public function save(): void
    {
        if ($this->editingId) {
            $this->authorize('update', Branch::findOrFail($this->editingId));
        } else {
            $this->authorize('create', Branch::class);
        }

        $branch = $this->form->save();

        session()->flash('success', __('Branch saved: :name', ['name' => $branch->name]));
        $this->cancel();
    }

    public function cancel(): void
    {
        $this->form->reset();
        $this->resetValidation();
        $this->editingId = null;
    }

    public function toggleActive(int $branchId): void
    {
        $branch = Branch::findOrFail($branchId);
        $this->authorize('updateCore', $branch);

        $branch->update(['is_active' => !$branch->is_active]);
    }

    public function delete(int $branchId): void
    {
        $branch = Branch::findOrFail($branchId);
        $this->authorize('delete', $branch);

        $branch->delete();
        session()->flash('success', __('Branch deleted.'));
    }

    public function render()
    {
        $user = auth()->user();

        $branches = Branch::query()
            ->with('city.state')
            ->withCount([
                'cars',
                'staff',
                'pickups as open_rentals_count' => fn ($q) => $q->whereIn('status', Rental::BLOCKING_STATUSES),
            ])
            ->when(!$user->isAdmin(), fn ($q) => $q->whereKey($user->branch_id))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('code', 'like', "%{$this->search}%")
                ->orWhereHas('city', fn ($c) => $c->where('name', 'like', "%{$this->search}%"))))
            ->when($this->status !== '', fn ($q) => $q->where('is_active', $this->status === 'active'))
            ->orderBy('code')
            ->paginate(10);

        return view('livewire.branch-manager', [
            'branches' => $branches,
            'states'   => State::orderBy('name')->get(),
            'cities'   => $this->form->state_id ? City::where('state_id', $this->form->state_id)->orderBy('name')->get() : collect(),
        ]);
    }
}
