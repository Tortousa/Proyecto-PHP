@extends('layouts.app')

@section('title', __('Photo credits') . ' — Segunda Marcha')

@section('header')
    <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">{{ __('Photo credits') }}</h1>
    <p class="text-gray-400 text-sm mt-0.5">{{ __('Reference photos of the models, from Wikimedia Commons. They may be shown cropped.') }}</p>
@endsection

@section('content')
    {{-- Autor, licencia y origen de cada foto: lo exigen las licencias Creative Commons --}}
    <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($credits as $slug => $credit)
            <li class="card overflow-hidden flex">
                <img src="{{ asset("images/cars/$slug.jpg") }}" alt="" loading="lazy" class="w-28 object-cover shrink-0">
                <div class="p-3 min-w-0 text-xs text-gray-600 space-y-1">
                    <a href="{{ $credit['source'] }}" target="_blank" rel="noopener"
                       class="block font-semibold text-sm text-gray-900 hover:underline line-clamp-2">{{ $credit['title'] }}</a>
                    <p class="truncate">{{ __('Author') }}: {{ $credit['author'] }}</p>
                    <p>{{ __('License') }}:
                        @if($credit['license_url'])
                            <a href="{{ $credit['license_url'] }}" target="_blank" rel="noopener" class="underline hover:text-gray-900">{{ $credit['license'] }}</a>
                        @else
                            {{ $credit['license'] }}
                        @endif
                    </p>
                </div>
            </li>
        @endforeach
    </ul>
@endsection
