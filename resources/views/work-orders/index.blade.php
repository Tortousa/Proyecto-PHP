@extends('layouts.app')

@section('title', __('Workshop'))

@section('header')
    <div>
        <h1 class="text-2xl font-bold text-white">{{ __('Workshop and maintenance') }}</h1>
        <p class="text-gray-400 text-sm mt-1">{{ __('Breakdowns, services and inspections of the local fleet') }}</p>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        <form action="{{ route('work-orders.store') }}" method="POST" class="bg-white border border-gray-200 rounded-lg p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
            @csrf
            <x-form-select name="car_id" :label="__('Vehicle')" :required="true" :placeholder="__('Select vehicle')"
                :options="$cars->mapWithKeys(fn ($car) => [$car->id => $car->maker->name . ' ' . $car->model->name . ' · ' . ($car->plate ?? $car->id)])" />
            <x-form-select name="type" :label="__('Record type')" :required="true" :placeholder="false" :options="collect(\App\Models\WorkOrder::TYPES)->map(fn ($label) => __($label))" />
            <div class="md:col-span-2">
                <x-form-textarea name="description" :label="__('Description')" :required="true" maxlength="5000" :rows="3" />
            </div>
            <x-form-input name="odometer" :label="__('Mileage')" type="number" min="0" />
            <x-form-date name="start_date" :label="__('In the workshop from')" :selected="now()" />
            <x-form-date name="end_date" :label="__('Until (expected)')" />
            <div class="md:col-span-2">
                <button class="btn-primary px-4 py-2 text-sm font-semibold">{{ __('Register in workshop') }}</button>
            </div>
        </form>

        <div class="divide-y divide-gray-200 border-y border-gray-200 bg-white">
            @forelse($orders as $order)
                <article class="p-5 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                        <div>
                            <h2 class="font-bold text-gray-900">{{ $order->car->maker->name }} {{ $order->car->model->name }} · {{ __(\App\Models\WorkOrder::TYPES[$order->type]) }}</h2>
                            <p class="text-sm text-gray-500 mt-1">{{ $order->description }}</p>
                            <p class="text-xs text-gray-500 mt-1">{{ __('Reported by') }} {{ $order->reporter->name }}@if($order->mechanic) · {{ __('Mechanic') }}: {{ $order->mechanic->name }}@endif @if($order->start_date) · {{ $order->start_date->format('d/m/Y') }}{{ $order->end_date ? ' → ' . $order->end_date->format('d/m/Y') : '' }}@endif · {{ $order->odometer ? number_format($order->odometer) . ' km' : __('Mileage not recorded') }}</p>
                            @if($order->findings)
                                <p class="text-sm text-gray-700 mt-2"><strong>{{ __('Findings') }}:</strong> {{ $order->findings }}</p>
                            @endif
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-gray-100 text-gray-700 text-xs font-semibold w-fit">{{ __(\App\Models\WorkOrder::STATUSES[$order->status]) }}</span>
                    </div>
                    @if($order->status !== 'completed')
                        <form action="{{ route('work-orders.update', $order) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end border-t border-gray-100 pt-3">
                            @csrf @method('PATCH')
                            <x-form-select name="status" :id="'status_' . $order->id" :label="__('Status')" :placeholder="false"
                                :options="['in_progress' => __('In progress'), 'completed' => __('Completed')]" :selected="$order->status === 'open' ? 'in_progress' : $order->status" />
                            <x-form-input name="findings" :id="'findings_' . $order->id" :label="__('Findings')" maxlength="5000" :placeholder="__('Work done')" :value="$order->findings" />
                            <x-form-input name="cost" :id="'cost_' . $order->id" :label="__('Cost (€)')" type="number" min="0" step="0.01" :value="$order->cost" />
                            <button class="btn-primary px-4 py-2 text-sm font-semibold">{{ __('Update record') }}</button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="p-8 text-center text-sm text-gray-500">{{ __('There are no workshop records for this branch.') }}</p>
            @endforelse
        </div>

        {{ $orders->links() }}
    </div>
@endsection