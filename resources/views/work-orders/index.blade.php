@extends('layouts.app')

@section('title', 'Taller')

@section('header')
    <div>
        <h1 class="text-2xl font-bold text-white">Taller y mantenimiento</h1>
        <p class="text-gray-400 text-sm mt-1">Averías, revisiones e inspecciones de la flota local</p>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        <form action="{{ route('work-orders.store') }}" method="POST" class="bg-white border border-gray-200 rounded-lg p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
            @csrf
            <x-form-select name="car_id" label="Vehículo" :required="true" placeholder="Seleccionar coche"
                :options="$cars->mapWithKeys(fn ($car) => [$car->id => $car->maker->name . ' ' . $car->model->name . ' · ' . ($car->plate ?? $car->id)])" />
            <x-form-select name="type" label="Tipo de registro" :required="true" :placeholder="false" :options="\App\Models\WorkOrder::TYPES" />
            <div class="md:col-span-2">
                <x-form-textarea name="description" label="Descripción" :required="true" maxlength="5000" :rows="3" />
            </div>
            <x-form-input name="odometer" label="Kilometraje" type="number" min="0" />
            <x-form-date name="start_date" label="En taller desde" :selected="now()" />
            <x-form-date name="end_date" label="Hasta (previsto)" />
            <div class="md:col-span-2">
                <button class="btn-primary px-4 py-2 text-sm font-semibold">Registrar en taller</button>
            </div>
        </form>

        <div class="divide-y divide-gray-200 border-y border-gray-200 bg-white">
            @forelse($orders as $order)
                <article class="p-5 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                        <div>
                            <h2 class="font-bold text-gray-900">{{ $order->car->maker->name }} {{ $order->car->model->name }} · {{ \App\Models\WorkOrder::TYPES[$order->type] }}</h2>
                            <p class="text-sm text-gray-500 mt-1">{{ $order->description }}</p>
                            <p class="text-xs text-gray-500 mt-1">Registrado por {{ $order->reporter->name }}@if($order->mechanic) · Mecánico: {{ $order->mechanic->name }}@endif @if($order->start_date) · {{ $order->start_date->format('d/m/Y') }}{{ $order->end_date ? ' → ' . $order->end_date->format('d/m/Y') : '' }}@endif · {{ $order->odometer ? number_format($order->odometer) . ' km' : 'Km sin registrar' }}</p>
                            @if($order->findings)
                                <p class="text-sm text-gray-700 mt-2"><strong>Hallazgos:</strong> {{ $order->findings }}</p>
                            @endif
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-gray-100 text-gray-700 text-xs font-semibold w-fit">{{ \App\Models\WorkOrder::STATUSES[$order->status] }}</span>
                    </div>
                    @if($order->status !== 'completed')
                        <form action="{{ route('work-orders.update', $order) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end border-t border-gray-100 pt-3">
                            @csrf @method('PATCH')
                            <x-form-select name="status" :id="'status_' . $order->id" label="Estado" :placeholder="false"
                                :options="['in_progress' => 'En curso', 'completed' => 'Completada']" :selected="$order->status === 'open' ? 'in_progress' : $order->status" />
                            <x-form-input name="findings" :id="'findings_' . $order->id" label="Hallazgos" maxlength="5000" placeholder="Trabajo realizado" :value="$order->findings" />
                            <x-form-input name="cost" :id="'cost_' . $order->id" label="Coste (€)" type="number" min="0" step="0.01" :value="$order->cost" />
                            <button class="btn-primary px-4 py-2 text-sm font-semibold">Actualizar registro</button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="p-8 text-center text-sm text-gray-500">No hay registros de taller para esta oficina.</p>
            @endforelse
        </div>

        {{ $orders->links() }}
    </div>
@endsection