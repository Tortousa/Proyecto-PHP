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
            <div>
                <label for="car_id" class="block text-sm font-semibold text-gray-700 mb-1">Vehículo</label>
                <select id="car_id" name="car_id" required class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="">Seleccionar coche</option>
                    @foreach($cars as $car)
                        <option value="{{ $car->id }}">{{ $car->maker->name }} {{ $car->model->name }} · {{ $car->id }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="type" class="block text-sm font-semibold text-gray-700 mb-1">Tipo de registro</label>
                <select id="type" name="type" required class="w-full rounded-lg border-gray-300 text-sm">
                    @foreach(\App\Models\WorkOrder::TYPES as $type => $label)
                        <option value="{{ $type }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label for="description" class="block text-sm font-semibold text-gray-700 mb-1">Descripción</label>
                <textarea id="description" name="description" required maxlength="5000" rows="3" class="w-full rounded-lg border-gray-300 text-sm">{{ old('description') }}</textarea>
            </div>
            <div>
                <label for="odometer" class="block text-sm font-semibold text-gray-700 mb-1">Kilometraje</label>
                <input id="odometer" name="odometer" type="number" min="0" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <div>
                <label for="start_date" class="block text-sm font-semibold text-gray-700 mb-1">En taller desde</label>
                <input id="start_date" name="start_date" type="date" value="{{ old('start_date', now()->toDateString()) }}" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <div>
                <label for="end_date" class="block text-sm font-semibold text-gray-700 mb-1">Hasta (previsto)</label>
                <input id="end_date" name="end_date" type="date" value="{{ old('end_date') }}" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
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
                        <form action="{{ route('work-orders.update', $order) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-3 border-t border-gray-100 pt-3">
                            @csrf @method('PATCH')
                            <select name="status" class="rounded-lg border-gray-300 text-sm">
                                <option value="in_progress">En curso</option>
                                <option value="completed">Completada</option>
                            </select>
                            <input name="findings" maxlength="5000" placeholder="Hallazgos / trabajo realizado" class="rounded-lg border-gray-300 text-sm">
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