@extends('layouts.app')

@section('title', 'Editar usuario — ' . $user->name)

@section('header')
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white">Editar usuario</h1>
            <p class="text-gray-400 text-sm mt-0.5">{{ $user->name }}</p>
        </div>
        <a href="{{ route('admin.users.show', $user) }}"
           class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white text-sm font-semibold rounded-lg transition">
            ← {{ __('Back') }}
        </a>
    </div>
@endsection

@section('content')

    <div class="max-w-2xl mx-auto">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">

            <form action="{{ route('admin.users.update', $user) }}" method="POST" class="space-y-5">
                @csrf @method('PATCH')

                <x-form-input name="name" label="Nombre" :value="$user->name" :required="true" />
                <x-form-input name="email" label="Email" type="email" :value="$user->email" :required="true" />
                <x-form-input name="phone" label="Teléfono" :value="$user->phone" />

                <x-form-select name="rol" label="Rol" :placeholder="false" :selected="$user->rol"
                    :options="collect(\App\Models\User::ROLES)->map(fn ($label) => __($label))" />

                <x-form-select name="branch_id" label="Sucursal (obligatoria para el personal)" placeholder="Sin sucursal"
                    :options="$branches" :selected="$user->branch_id" />

                <div class="border-t border-gray-100 pt-5">
                    <p class="text-xs text-gray-400 mb-4">Deja en blanco para mantener la contraseña actual.</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-form-input name="password" label="Nueva contraseña" type="password" autocomplete="new-password" />
                        <x-form-input name="password_confirmation" label="Confirmar contraseña" type="password" autocomplete="new-password" />
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit"
                            class="w-full py-3 bg-yellow-400 hover:bg-yellow-300 text-gray-900 font-black rounded-xl transition">
                        Guardar cambios
                    </button>
                </div>

            </form>
        </div>
    </div>

@endsection
