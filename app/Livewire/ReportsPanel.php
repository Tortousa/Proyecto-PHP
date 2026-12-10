<?php

namespace App\Livewire;

use App\Models\Branch;
use App\Services\ReportService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Carbon;
use Livewire\Component;

// Panel de informes en tiempo real: al cambiar la sucursal o las fechas se recalculan las cifras
// (reservas por estado, ingresos facturados, ocupación de la flota, coches más alquilados y taller)
// y se ofrece el mismo informe en PDF. Las cifras salen de ReportService.
// Permisos (BranchPolicy): el admin elige cualquier sucursal o "todas"; el gerente solo ve la suya.
class ReportsPanel extends Component
{
    use AuthorizesRequests;

    public ?int $branchId = null;   // null = todas las sucursales (solo admin)
    public string $from = '';
    public string $to = '';

    public function mount(): void
    {
        $this->authorize('viewAnyReports', Branch::class);

        $user = auth()->user();
        $this->branchId = $user->isAdmin() ? null : $user->branch_id;
        $this->from = now()->startOfMonth()->toDateString();
        $this->to   = now()->toDateString();
    }

    protected function rules(): array
    {
        return [
            'branchId' => ['nullable', 'integer', 'exists:branches,id'],
            'from'     => ['required', 'date'],
            'to'       => ['required', 'date', 'after_or_equal:from', 'before_or_equal:' . ReportService::maxEndDate($this->from)],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['branchId' => __('branch'), 'from' => __('from'), 'to' => __('to')];
    }

    // Accesos rápidos a periodos habituales
    public function period(string $range): void
    {
        [$this->from, $this->to] = match ($range) {
            'month'      => [now()->startOfMonth()->toDateString(), now()->toDateString()],
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            'year'       => [now()->startOfYear()->toDateString(), now()->toDateString()],
            default      => [$this->from, $this->to],
        };
        $this->resetValidation();
    }

    public function render(ReportService $reports)
    {
        $user = auth()->user();

        // El gerente no puede cambiar de sucursal aunque manipule branchId desde el navegador
        if (!$user->isAdmin()) {
            $this->branchId = $user->branch_id;
        }

        $branch = $this->branchId ? Branch::find($this->branchId) : null;
        $this->authorize('viewReports', [Branch::class, $branch]);

        $valid = $this->getErrorBag()->isEmpty() && validator(
            ['branchId' => $this->branchId, 'from' => $this->from, 'to' => $this->to],
            $this->rules()
        )->passes();

        return view('livewire.reports-panel', [
            'report'   => $valid ? $reports->branchActivity($branch, Carbon::parse($this->from), Carbon::parse($this->to)) : null,
            'branches' => $user->isAdmin() ? Branch::orderBy('code')->get() : collect(),
            'pdfUrl'   => $valid ? route('reports.branch.pdf', array_filter([
                'branch' => $this->branchId, 'from' => $this->from, 'to' => $this->to,
            ])) : null,
        ]);
    }

    // Valida al cambiar cualquier filtro para mostrar el error junto al campo
    public function updated(string $property): void
    {
        $this->validateOnly($property);
        if ($property === 'from') {
            $this->validateOnly('to');
        }
    }
}
