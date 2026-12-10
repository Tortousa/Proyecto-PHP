@extends('layouts.app')

@section('title', 'Admin — ' . __('User management'))

@section('header')
<div class="flex items-center justify-between gap-4 flex-wrap">
    <div>
        <div class="flex items-center gap-2 mb-1">
            <span class="badge-yellow text-xs">Admin</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">{{ __('User management') }}</h1>
        <p class="text-gray-400 text-sm mt-0.5">
            <span class="tabular-nums font-semibold text-gray-300">{{ $users->total() }}</span>
            {{ __('users registered on the platform') }}
        </p>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.cars.report.pdf') }}" target="_blank"
           class="flex items-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500
                  text-white text-sm font-bold rounded-xl transition-all duration-200 shadow-sm">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h4a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
            </svg>
            {{ __('Fleet PDF report') }}
        </a>
    </div>
</div>
@endsection

@section('content')

{{-- Stats row --}}
<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-7">
    <div class="stat-card">
        <p class="stat-label">{{ __('Total users') }}</p>
        <p class="stat-value tabular-nums">{{ $users->total() }}</p>
    </div>
    <div class="stat-card">
        <p class="stat-label">{{ __('Administrators') }}</p>
        <p class="stat-value tabular-nums text-yellow-500">
            {{ $users->getCollection()->filter(fn($u) => $u->hasRole('admin'))->count() }}
        </p>
    </div>
    <div class="stat-card">
        <p class="stat-label">{{ __('This page') }}</p>
        <p class="stat-value tabular-nums">{{ $users->count() }}</p>
    </div>
    <div class="stat-card">
        <p class="stat-label">{{ __('Pages') }}</p>
        <p class="stat-value tabular-nums">{{ $users->lastPage() }}</p>
    </div>
</div>

{{-- Tareas automáticas: se ejecutan solas cada día y aquí se pueden lanzar al momento --}}
<div class="card p-5 mb-7">
    <h2 class="font-bold text-gray-900">{{ __('Automated tasks') }}</h2>
    <p class="text-xs text-gray-500 mt-0.5">{{ __('They run on their own every day; you can launch them now if you need to.') }}</p>
    <div class="flex flex-wrap gap-2 mt-4">
        @foreach(\App\Http\Controllers\Web\AdminToolsController::TOOLS as $key => $tool)
            <form action="{{ route('admin.tools.run', $key) }}" method="POST">
                @csrf
                <button class="btn-secondary-sm font-semibold text-xs">{{ __($tool['label']) }}</button>
            </form>
        @endforeach
    </div>
    @if(session('tool_output'))
        <pre class="mt-4 p-3 bg-gray-900 text-gray-100 text-xs rounded-lg overflow-x-auto">{{ session('tool_output') }}</pre>
    @endif
</div>

{{-- Envíos en cola que agotaron sus reintentos (tabla failed_jobs) --}}
<div class="card p-5 mb-7">
    <div class="flex items-center justify-between">
        <h2 class="font-bold text-gray-900">{{ __('Failed deliveries') }}</h2>
        <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $failedJobs->isEmpty() ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
            {{ $failedJobs->count() }}
        </span>
    </div>
    @if($failedJobs->isEmpty())
        <p class="text-sm text-gray-500 mt-2">{{ __('There are no failed deliveries.') }}</p>
    @else
        <p class="text-xs text-gray-500 mt-0.5">{{ __('Emails that could not be sent after 3 attempts. Retry when email is working again.') }}</p>
        <div class="mt-4 divide-y divide-gray-100">
            @foreach($failedJobs as $failed)
                <div class="py-3 flex flex-col sm:flex-row sm:items-center gap-3 justify-between">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-gray-900">{{ $failed->job }}</p>
                        <p class="text-xs text-red-700 truncate" title="{{ $failed->error }}">{{ $failed->error }}</p>
                        <p class="text-xs text-gray-400">{{ $failed->failed_at->format('d/m/Y H:i') }}</p>
                    </div>
                    <div class="flex gap-2 shrink-0">
                        <form action="{{ route('admin.failed-jobs.retry', $failed->uuid) }}" method="POST">
                            @csrf
                            <button class="btn-secondary-sm font-semibold text-xs">{{ __('Retry') }}</button>
                        </form>
                        <form action="{{ route('admin.failed-jobs.forget', $failed->uuid) }}" method="POST"
                              onsubmit="return confirm(@js(__('Discard this delivery? It will not be retried.')))">
                            @csrf @method('DELETE')
                            <button class="text-xs font-semibold text-red-600 hover:text-red-800 px-2">{{ __('Discard') }}</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- Users table --}}
<div class="card overflow-hidden">
    <livewire:admin-users />
</div>

@endsection
