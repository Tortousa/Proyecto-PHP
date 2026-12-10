@extends('layouts.app')

@section('title', 'Contrato ' . $rental->contract_number)

@section('header')
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Contrato de alquiler</h1>
            <p class="text-gray-400 text-sm mt-1">{{ $rental->contract_number }}</p>
        </div>
        <div class="flex gap-2"><a href="{{ route('rentals.contract.pdf', $rental) }}" class="rounded-lg bg-yellow-400 px-4 py-2 text-sm font-bold text-gray-900">{{ __('Download PDF') }}</a><button type="button" onclick="window.print()" class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-bold text-white">Imprimir</button></div>
    </div>
@endsection

@section('content')
    <article class="max-w-3xl mx-auto bg-white border border-gray-200 rounded-lg p-6 sm:p-10 space-y-8 print:border-0 print:p-0">
        <section class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div>
                <h2 class="text-xs uppercase font-bold text-gray-500 mb-2">Vehículo</h2>
                <p class="font-semibold text-gray-900">{{ $rental->car->maker->name }} {{ $rental->car->model->name }}</p>
                <p class="text-sm text-gray-600">VIN: {{ $rental->car->vin }}</p>
                <p class="text-sm text-gray-600">Kilometraje de entrega: {{ number_format($rental->start_mileage) }} km</p>
            </div>
            <div>
                <h2 class="text-xs uppercase font-bold text-gray-500 mb-2">Cliente</h2>
                <p class="font-semibold text-gray-900">{{ $rental->customer->name }}</p>
                <p class="text-sm text-gray-600">{{ $rental->customer->email }}</p>
            </div>
        </section>

        <section class="border-y border-gray-200 py-5 grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div><p class="text-xs text-gray-500">Periodo</p><p class="font-semibold">{{ $rental->start_date->format('d/m/Y') }} - {{ $rental->end_date->format('d/m/Y') }}</p></div>
            <div><p class="text-xs text-gray-500">Tarifa diaria</p><p class="font-semibold">{{ number_format($rental->daily_rate, 2, ',', '.') }} €</p></div>
            <div><p class="text-xs text-gray-500">Total</p><p class="font-semibold">{{ number_format($rental->total_price, 2, ',', '.') }} €</p></div>
        </section>

        <section>
            <h2 class="text-xs uppercase font-bold text-gray-500 mb-3">Aceptación de entrega</h2>
            <p class="text-sm text-gray-700">Cliente: <span class="font-semibold">{{ $rental->customer_signature }}</span></p>
            <p class="text-sm text-gray-700">Agente de entrega: <span class="font-semibold">{{ $rental->staff_signature }}</span></p>
            <p class="text-sm text-gray-700">Entregado: {{ $rental->handed_over_at?->format('d/m/Y H:i') }}</p>
        </section>

        @if($rental->returned_at)
            <section class="border-t border-gray-200 pt-5">
                <h2 class="text-xs uppercase font-bold text-gray-500 mb-3">Devolución</h2>
                <p class="text-sm text-gray-700">Kilometraje: {{ number_format($rental->end_mileage) }} km</p>
                <p class="text-sm text-gray-700">Cliente: <span class="font-semibold">{{ $rental->return_customer_signature }}</span></p>
                <p class="text-sm text-gray-700">Agente de devolución: <span class="font-semibold">{{ $rental->return_staff_signature }}</span></p>
                <p class="text-sm text-gray-700">Devuelto: {{ $rental->returned_at->format('d/m/Y H:i') }}</p>
            </section>
        @endif

        <p class="text-xs text-gray-500">Registro interno del alquiler. Las firmas se guardan como nombres escritos y no constituyen firma electrónica certificada.</p>
    </article>
@endsection