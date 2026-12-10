@extends('layouts.app')

@section('title', __('Office staff'))

@section('header')
    <div>
        <h1 class="text-2xl font-bold text-white">{{ __('Office staff') }}</h1>
        <p class="text-gray-400 text-sm mt-1">{{ $manager->branch->name ?? __('Branch') }}</p>
    </div>
@endsection

@section('content')
    <div class="divide-y divide-gray-200 border-y border-gray-200 bg-white">
        @forelse($users as $user)
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4">
                <div>
                    <p class="font-semibold text-gray-900">{{ $user->name }}</p>
                    <p class="text-sm text-gray-500">{{ $user->email }}</p>
                </div>
                @if(in_array($user->rol, ['gerente_sucursal', 'admin'], true))
                    <span class="text-sm text-gray-600">{{ $user->roleLabel() }}</span>
                @else
                    <form action="{{ route('office.staff.role', $user) }}" method="POST" class="flex items-end gap-2">
                        @csrf @method('PATCH')
                        <x-form-select name="rol" :id="'rol_' . $user->id" :label="__('Role')" :placeholder="false" :selected="$user->rol"
                            :options="['user' => __('Customer (remove from branch)'), 'agente_entrega' => __('Delivery agent'), 'mecanico_taller' => __('Mechanic / Workshop')]" />
                        <button class="btn-primary px-3 py-2 text-sm font-semibold">{{ __('Save') }}</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="p-8 text-center text-sm text-gray-500">{{ __('There is no staff assigned to this branch.') }}</p>
        @endforelse
    </div>
    {{ $users->links() }}
@endsection