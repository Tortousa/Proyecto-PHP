@extends('layouts.app')

@section('title', __('Branches') . ' — Segunda Marcha')

@section('header')
    <div>
        <h1 class="text-2xl font-bold text-white">{{ __('Branches') }}</h1>
        <p class="text-gray-400 text-sm mt-1">{{ __('Location, opening hours and status of each branch') }}</p>
    </div>
@endsection

@section('content')
    <livewire:branch-manager />
@endsection
