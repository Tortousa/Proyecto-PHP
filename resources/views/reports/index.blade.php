@extends('layouts.app')

@section('title', __('Reports') . ' — Segunda Marcha')

@section('header')
    <div>
        <h1 class="text-2xl font-bold text-white">{{ __('Reports') }}</h1>
        <p class="text-gray-400 text-sm mt-1">{{ __('Rentals, revenue and fleet occupancy by branch and period') }}</p>
    </div>
@endsection

@section('content')
    <livewire:reports-panel />
@endsection
