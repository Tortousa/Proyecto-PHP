<?php

namespace App\Http\Requests\Report;

use App\Services\ReportService;
use Illuminate\Foundation\Http\FormRequest;

// Parámetros del informe PDF de actividad: sucursal (vacía = todas) y periodo.
// El periodo tiene un máximo (ReportService::maxEndDate) para que el informe no sea enorme.
// Quién puede ver qué sucursal lo decide BranchPolicy::viewReports en el controlador.
class BranchReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch' => ['nullable', 'integer', 'exists:branches,id'],
            'from'   => ['required', 'date'],
            'to'     => ['required', 'date', 'after_or_equal:from', 'before_or_equal:' . ReportService::maxEndDate($this->input('from'))],
        ];
    }

    public function attributes(): array
    {
        return ['branch' => __('branch'), 'from' => __('from'), 'to' => __('to')];
    }
}
