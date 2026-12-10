<div class="space-y-6">
    @php($eur = fn ($v) => number_format((float) $v, 2, ',', '.') . ' €')

    {{-- Filtros: al cambiar cualquiera se recalcula el informe --}}
    <div class="card p-5">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
            @if($branches->isNotEmpty())
                <x-form-select name="branchId" id="report_branch" :label="__('Branch')" :placeholder="__('All branches')"
                               :options="$branches->mapWithKeys(fn ($b) => [$b->id => $b->code . ' · ' . $b->name])"
                               wire:model.live="branchId" />
            @else
                <div>
                    <x-form-label :value="__('Branch')" />
                    <p class="mt-2 text-sm font-semibold text-gray-900">{{ auth()->user()->branch?->name }}</p>
                </div>
            @endif
            <x-form-date name="from" id="report_from" :label="__('From')" :selected="$from" wire:model.live="from" />
            <x-form-date name="to" id="report_to" :label="__('To')" :selected="$to" wire:model.live="to" />
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="period('month')" class="btn-secondary-sm text-xs">{{ __('This month') }}</button>
                <button type="button" wire:click="period('last_month')" class="btn-secondary-sm text-xs">{{ __('Last month') }}</button>
                <button type="button" wire:click="period('year')" class="btn-secondary-sm text-xs">{{ __('This year') }}</button>
            </div>
        </div>
    </div>

    <div wire:loading.delay class="text-sm text-gray-400">{{ __('Updating…') }}</div>

    @if($report)
        <div wire:loading.remove.delay class="space-y-6">

            {{-- Cabecera del informe + PDF --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <p class="text-sm text-gray-600">
                    <strong>{{ $report['branch']?->name ?? __('All branches') }}</strong> ·
                    {{ $report['from']->format('d/m/Y') }} – {{ $report['to']->format('d/m/Y') }}
                    ({{ $report['days'] }} {{ __('days') }})
                </p>
                <a href="{{ $pdfUrl }}" class="btn-primary-sm font-bold text-xs" target="_blank">{{ __('Download PDF report') }}</a>
            </div>

            {{-- Cifras clave --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="stat-card">
                    <p class="stat-label">{{ __('Rentals') }}</p>
                    <p class="stat-value tabular-nums">{{ $report['rentals']['total'] }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ __('Average') }}: {{ $report['rentals']['avg_days'] }} {{ __('days') }}</p>
                </div>
                <div class="stat-card">
                    <p class="stat-label">{{ __('Invoiced revenue') }}</p>
                    <p class="stat-value tabular-nums">{{ $eur($report['revenue']['total']) }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ $report['revenue']['invoices'] }} {{ __('invoices') }}</p>
                </div>
                <div class="stat-card">
                    <p class="stat-label">{{ __('Fleet occupancy') }}</p>
                    <p class="stat-value tabular-nums">{{ number_format($report['occupancy']['percent'], 1, ',', '.') }} %</p>
                    <p class="text-xs text-gray-500 mt-1">{{ $report['occupancy']['rented_days'] }} / {{ $report['occupancy']['capacity'] }} {{ __('car-days') }}</p>
                </div>
                <div class="stat-card">
                    <p class="stat-label">{{ __('Average ticket') }}</p>
                    <p class="stat-value tabular-nums">{{ $eur($report['revenue']['avg_ticket']) }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ __('Fleet') }}: {{ $report['occupancy']['fleet'] }} {{ __('vehicles') }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Reservas por estado --}}
                <div class="card p-5">
                    <h3 class="font-bold text-gray-900 mb-3">{{ __('Rentals by status') }}</h3>
                    <table class="w-full text-sm">
                        @foreach($report['rentals']['by_status'] as $row)
                            <tr class="border-b border-gray-100 last:border-0">
                                <td class="py-1.5 text-gray-600">{{ __($row['label']) }}</td>
                                <td class="py-1.5 text-right font-semibold tabular-nums">{{ $row['count'] }}</td>
                            </tr>
                        @endforeach
                    </table>
                </div>

                {{-- Coches más alquilados --}}
                <div class="card p-5">
                    <h3 class="font-bold text-gray-900 mb-3">{{ __('Most rented vehicles') }}</h3>
                    @forelse($report['top_cars'] as $row)
                        <div class="flex justify-between py-1.5 border-b border-gray-100 last:border-0 text-sm">
                            <span>{{ $row['car']->maker->name }} {{ $row['car']->model->name }} <span class="text-gray-400">· {{ $row['car']->plate }}</span></span>
                            <span class="font-semibold tabular-nums">{{ $row['rentals'] }} · {{ $eur($row['amount']) }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">{{ __('No rentals in this period.') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Facturación --}}
                <div class="card p-5">
                    <h3 class="font-bold text-gray-900 mb-3">{{ __('Invoicing') }}</h3>
                    <dl class="text-sm space-y-1.5">
                        <div class="flex justify-between"><dt class="text-gray-600">{{ __('Taxable base') }}</dt><dd class="tabular-nums">{{ $eur($report['revenue']['base']) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-gray-600">{{ __('VAT') }}</dt><dd class="tabular-nums">{{ $eur($report['revenue']['tax']) }}</dd></div>
                        <div class="flex justify-between font-semibold"><dt>{{ __('Total') }}</dt><dd class="tabular-nums">{{ $eur($report['revenue']['total']) }}</dd></div>
                        <div class="flex justify-between text-gray-500"><dt>{{ __('Booked in the period (not yet invoiced included)') }}</dt><dd class="tabular-nums">{{ $eur($report['rentals']['booked']) }}</dd></div>
                    </dl>
                </div>

                {{-- Taller --}}
                <div class="card p-5">
                    <h3 class="font-bold text-gray-900 mb-3">{{ __('Workshop') }}</h3>
                    <dl class="text-sm space-y-1.5">
                        <div class="flex justify-between"><dt class="text-gray-600">{{ __('Work orders opened') }}</dt><dd class="tabular-nums">{{ $report['workshop']['opened'] }}</dd></div>
                        <div class="flex justify-between"><dt class="text-gray-600">{{ __('Completed orders') }}</dt><dd class="tabular-nums">{{ $report['workshop']['completed'] }}</dd></div>
                        <div class="flex justify-between"><dt class="text-gray-600">{{ __('Cost') }}</dt><dd class="tabular-nums">{{ $eur($report['workshop']['cost']) }}</dd></div>
                    </dl>
                </div>
            </div>

            {{-- Comparativa por sucursal (informe global del admin) --}}
            @if($report['branches']->isNotEmpty())
                <div class="card p-5 overflow-x-auto">
                    <h3 class="font-bold text-gray-900 mb-3">{{ __('By branch') }}</h3>
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 border-b border-gray-200">
                                <th class="py-2">{{ __('Branch') }}</th>
                                <th class="py-2 text-right">{{ __('Rentals') }}</th>
                                <th class="py-2 text-right">{{ __('Revenue') }}</th>
                                <th class="py-2 text-right">{{ __('Fleet') }}</th>
                                <th class="py-2 text-right">{{ __('Occupancy') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($report['branches'] as $row)
                                <tr class="border-b border-gray-100 last:border-0">
                                    <td class="py-1.5">{{ $row['branch']->code }} · {{ $row['branch']->name }}</td>
                                    <td class="py-1.5 text-right tabular-nums">{{ $row['rentals'] }}</td>
                                    <td class="py-1.5 text-right tabular-nums">{{ $eur($row['revenue']) }}</td>
                                    <td class="py-1.5 text-right tabular-nums">{{ $row['fleet'] }}</td>
                                    <td class="py-1.5 text-right tabular-nums">{{ number_format($row['occupancy'], 1, ',', '.') }} %</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @else
        <p class="text-sm text-gray-500">{{ __('Fix the filters to see the report.') }}</p>
    @endif
</div>
