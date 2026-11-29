@extends('layouts.app')

@section('title', 'Sucursales — Segunda Marcha')

@section('header')
    <div>
        <h1 class="text-2xl font-bold text-white">Sucursales</h1>
        <p class="text-gray-400 text-sm mt-1">Ubicación, horario y estado de cada sucursal</p>
    </div>
@endsection

@section('content')
    <livewire:branch-manager />
@endsection
