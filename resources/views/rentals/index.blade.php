@extends('layouts.app')

@section('title', __('Rentals'))

@section('header')
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">{{ auth()->user()->hasAnyRole('admin', 'gerente_sucursal', 'agente_entrega') ? __('Rental management') : __('My rentals') }}</h1>
            <p class="text-gray-400 text-sm mt-1">{{ __('Requests, contracts, handovers and returns') }}</p>
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-4">
        @forelse($rentals as $rental)
            <article class="bg-white border border-gray-200 rounded-lg p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-gray-900">{{ $rental->car->maker->name }} {{ $rental->car->model->name }}</h2>
                        <p class="text-sm text-gray-500 mt-1">
                            {{ $rental->start_date->format('d/m/Y') }} – {{ $rental->end_date->format('d/m/Y') }}
                            · {{ number_format($rental->total_price, 2, ',', '.') }} €
                        </p>
                        @if(auth()->user()->hasAnyRole('admin', 'gerente_sucursal', 'agente_entrega'))
                            <p class="text-xs text-gray-500 mt-1">{{ __('Customer') }}: {{ $rental->customer->name }}</p>
                        @endif
                        @if($rental->contract_number)
                            <div class="flex flex-wrap gap-x-3 mt-1 text-xs font-semibold">
                                <a href="{{ route('rentals.contract', $rental) }}" class="text-yellow-700 hover:text-yellow-900">{{ __('Contract') }} {{ $rental->contract_number }}</a>
                                <a href="{{ route('rentals.contract.pdf', $rental) }}" class="text-yellow-700 hover:text-yellow-900">{{ __('Contract (PDF)') }}</a>
                                @if($rental->invoice)
                                    <a href="{{ route('rentals.invoice.pdf', $rental) }}" class="text-yellow-700 hover:text-yellow-900">{{ __('Invoice') }} {{ $rental->invoice->number }} (PDF)</a>
                                @endif
                            </div>
                        @endif
                    </div>
                    <span class="inline-flex w-fit px-2.5 py-1 rounded-full bg-gray-100 text-gray-700 text-xs font-semibold">
                        {{ __(\App\Models\Rental::STATUSES[$rental->status] ?? $rental->status) }}
                    </span>
                </div>

                {{-- Los botones salen según RentalPolicy (rol + sucursal) y el estado de la reserva --}}
                @php($canManage = auth()->user()->can('manage', $rental))
                @if($canManage && $rental->status === 'requested')
                    <div class="flex gap-2 border-t border-gray-100 pt-4">
                        @foreach(['confirmed' => __('Confirm'), 'rejected' => __('Reject')] as $status => $label)
                            <form action="{{ route('rentals.decision', $rental) }}" method="POST">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $status }}">
                                <button class="{{ $status === 'confirmed' ? 'btn-primary' : 'btn-danger' }} px-4 py-2 text-sm font-semibold">{{ $label }}</button>
                            </form>
                        @endforeach
                    </div>
                @elseif($canManage && $rental->status === 'confirmed')
                    {{-- Entrega: ids con el número de reserva porque hay un formulario por cada una --}}
                    <form action="{{ route('rentals.handover', $rental) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end border-t border-gray-100 pt-4">
                        @csrf @method('PATCH')
                        <x-form-input name="customer_signature" :id="'handover_customer_' . $rental->id" :label="__('Customer signature')" :required="true" maxlength="255" :placeholder="__('Customer name and signature')" />
                        <x-form-input name="staff_signature" :id="'handover_staff_' . $rental->id" :label="__('Staff signature')" :required="true" maxlength="255" :placeholder="__('Agent name and signature')" />
                        <x-form-input name="start_mileage" :id="'handover_km_' . $rental->id" :label="__('Handover km')" type="number" :required="true" min="0" :value="$rental->car->mileage" />
                        <button class="btn-primary px-4 py-2 text-sm font-semibold">{{ __('Hand over') }}</button>
                    </form>
                @elseif($canManage && $rental->status === 'active')
                    <form action="{{ route('rentals.return', $rental) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end border-t border-gray-100 pt-4">
                        @csrf @method('PATCH')
                        <x-form-input name="customer_signature" :id="'return_customer_' . $rental->id" :label="__('Customer signature')" :required="true" maxlength="255" :placeholder="__('Customer name and signature')" />
                        <x-form-input name="staff_signature" :id="'return_staff_' . $rental->id" :label="__('Staff signature')" :required="true" maxlength="255" :placeholder="__('Agent name and signature')" />
                        <x-form-input name="end_mileage" :id="'return_km_' . $rental->id" :label="__('Return km')" type="number" :required="true" :min="$rental->start_mileage" />
                        <button class="btn-primary px-4 py-2 text-sm font-semibold">{{ __('Register return') }}</button>
                    </form>
                @elseif(auth()->user()->can('cancel', $rental) && $rental->status === 'requested')
                    <form action="{{ route('rentals.cancel', $rental) }}" method="POST" class="border-t border-gray-100 pt-4">
                        @csrf @method('PATCH')
                        <button class="text-sm font-semibold text-red-700 hover:text-red-900">{{ __('Cancel request') }}</button>
                    </form>
                @endif
            </article>
        @empty
            <div class="bg-white border border-gray-200 rounded-lg p-8 text-center text-sm text-gray-500">{{ __('There are no rentals yet.') }}</div>
        @endforelse

        {{ $rentals->links() }}
    </div>
@endsection