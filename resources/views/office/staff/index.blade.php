@extends('layouts.app')

@section('title', 'Personal de oficina')

@section('header')
    <div>
        <h1 class="text-2xl font-bold text-white">Personal de oficina</h1>
        <p class="text-gray-400 text-sm mt-1">{{ auth()->user()->branchCity->name ?? 'Oficina' }}</p>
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
                    <span class="text-sm text-gray-600">{{ \App\Models\User::ROLES[$user->rol] }}</span>
                @else
                    <form action="{{ route('office.staff.role', $user) }}" method="POST" class="flex gap-2">
                        @csrf @method('PATCH')
                        <select name="rol" class="rounded-lg border-gray-300 text-sm">
                            @foreach(['user' => 'Usuario', 'agente_entrega' => 'Agente de Entrega', 'mecanico_taller' => 'Mecánico / Taller'] as $role => $label)
                                <option value="{{ $role }}" {{ $user->rol === $role ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button class="btn-primary px-3 py-2 text-sm font-semibold">Guardar</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="p-8 text-center text-sm text-gray-500">No hay personal asignado a esta oficina.</p>
        @endforelse
    </div>
    {{ $users->links() }}
@endsection