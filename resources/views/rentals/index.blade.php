@extends('layouts.app')

@section('title', 'Alquileres')

@section('header')
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">{{ auth()->user()->hasAnyRole('admin', 'gerente_sucursal', 'agente_entrega') ? 'Gestión de alquileres' : 'Mis alquileres' }}</h1>
            <p class="text-gray-400 text-sm mt-1">Solicitudes, contratos, entregas y devoluciones</p>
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
                            {{ $rental->start_date->format('d/m/Y') }} al {{ $rental->end_date->format('d/m/Y') }}
                            · {{ number_format($rental->total_price, 2, ',', '.') }} €
                        </p>
                        @if(auth()->user()->hasAnyRole('admin', 'gerente_sucursal', 'agente_entrega'))
                            <p class="text-xs text-gray-500 mt-1">Cliente: {{ $rental->customer->name }}</p>
                        @endif
                        @if($rental->contract_number)
                            <a href="{{ route('rentals.contract', $rental) }}" class="text-xs text-yellow-700 hover:text-yellow-900 font-semibold mt-1 inline-block">Contrato {{ $rental->contract_number }}</a>
                        @endif
                    </div>
                    <span class="inline-flex w-fit px-2.5 py-1 rounded-full bg-gray-100 text-gray-700 text-xs font-semibold">
                        {{ \App\Models\Rental::STATUSES[$rental->status] ?? $rental->status }}
                    </span>
                </div>

                @if(auth()->user()->hasAnyRole('admin', 'gerente_sucursal', 'agente_entrega') && $rental->status === 'requested')
                    <div class="flex gap-2 border-t border-gray-100 pt-4">
                        @foreach(['confirmed' => 'Confirmar', 'rejected' => 'Rechazar'] as $status => $label)
                            <form action="{{ route('rentals.decision', $rental) }}" method="POST">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $status }}">
                                <button class="{{ $status === 'confirmed' ? 'btn-primary' : 'btn-danger' }} px-4 py-2 text-sm font-semibold">{{ $label }}</button>
                            </form>
                        @endforeach
                    </div>
                @elseif(auth()->user()->hasAnyRole('admin', 'gerente_sucursal', 'agente_entrega') && $rental->status === 'confirmed')
                    <form action="{{ route('rentals.handover', $rental) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-3 border-t border-gray-100 pt-4">
                        @csrf @method('PATCH')
                        <input name="customer_signature" required maxlength="255" placeholder="Nombre y firma del cliente" class="rounded-lg border-gray-300 text-sm">
                        <input name="customer_signature" required maxlength="255" placeholder="Nombre y firma del cliente" class="rounded-lg border-gray-300 text-sm">
                        <input name="staff_signature" required maxlength="255" placeholder="Nombre y firma del agente" class="rounded-lg border-gray-300 text-sm">
                        <div class="flex gap-2">
                            <input name="start_mileage" required type="number" min="0" placeholder="Km de entrega" class="min-w-0 flex-1 rounded-lg border-gray-300 text-sm">
                            <button class="btn-primary px-4 py-2 text-sm font-semibold">Entregar</button>
                        </div>
                    </form>
                @elseif(auth()->user()->hasAnyRole('admin', 'gerente_sucursal', 'agente_entrega') && $rental->status === 'active')
                    <form action="{{ route('rentals.return', $rental) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-3 border-t border-gray-100 pt-4">
                        @csrf @method('PATCH')
                        <input name="staff_signature" required maxlength="255" placeholder="Nombre y firma del agente" class="rounded-lg border-gray-300 text-sm">
                        <div class="flex gap-2">
                            <input name="end_mileage" required type="number" min="{{ $rental->start_mileage }}" placeholder="Km de devolución" class="min-w-0 flex-1 rounded-lg border-gray-300 text-sm">
                            <button class="btn-primary px-4 py-2 text-sm font-semibold">Registrar devolución</button>
                        </div>
                    </form>
                @elseif($rental->customer_id === auth()->id() && $rental->status === 'requested')
                    <form action="{{ route('rentals.cancel', $rental) }}" method="POST" class="border-t border-gray-100 pt-4">
                        @csrf @method('PATCH')
                        <button class="text-sm font-semibold text-red-700 hover:text-red-900">Cancelar solicitud</button>
                    </form>
                @endif
            </article>
        @empty
            <div class="bg-white border border-gray-200 rounded-lg p-8 text-center text-sm text-gray-500">Todavía no hay alquileres.</div>
        @endforelse

        {{ $rentals->links() }}
    </div>
@endsection