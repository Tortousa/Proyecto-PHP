<div class="space-y-4 pb-5">

    {{-- Parte superior con margen interior (la tabla de abajo va de borde a borde del recuadro) --}}
    <div class="px-5 pt-5 space-y-4">

    {{-- Mensajes propios del componente (claves users_*: no repite los avisos generales de la página).
         wire:key distinto en cada mensaje para que Alpine reinicie el temporizador. --}}
    @if(session('users_success'))
        <div wire:key="users-ok-{{ md5(session('users_success') . microtime()) }}"
             x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 4000)"
             class="p-3 rounded-xl bg-green-50 border border-green-200 text-green-800 text-sm">{{ session('users_success') }}</div>
    @endif
    @if(session('users_error'))
        <div wire:key="users-err-{{ md5(session('users_error') . microtime()) }}"
             x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 6000)"
             class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm">{{ session('users_error') }}</div>
    @endif

    {{-- Buscador y alta --}}
    <div class="flex flex-col sm:flex-row gap-3 sm:items-end">
        <div class="flex-1">
            <x-form-input name="search" id="user_search" :label="__('Search')" :placeholder="__('Search by name or email...')"
                          wire:model.live.debounce.300ms="search" />
        </div>
        @can('create', \App\Models\User::class)
            <button type="button" wire:click="create" class="btn-primary px-4 py-2 text-sm font-bold">{{ __('+ New staff member') }}</button>
        @endcan
    </div>

    {{-- Formulario de alta / edición --}}
    @if($editingId !== null)
        @php
            $isSelf = $form->user && $form->user->is(auth()->user());
            $roleOptions = collect(\App\Models\User::ROLES)
                ->only($form->user ? array_keys(\App\Models\User::ROLES) : \App\Models\User::STAFF_ROLES)
                ->map(fn ($label) => __($label))->all();
        @endphp
        <form wire:submit="save" class="bg-gray-50 rounded-xl p-5 space-y-4">
            <h2 class="font-bold text-gray-900">{{ $editingId ? __('Edit user') : __('New staff member') }}</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-input name="form.name" id="user_name" :label="__('Name')" :required="true" wire:model.blur="form.name" />
                <x-form-input name="form.email" id="user_email" :label="__('Email')" type="email" :required="true" wire:model.blur="form.email" />

                @if($isSelf)
                    <p class="text-sm text-gray-500 self-end">{{ __('Role') }}: <strong>{{ $form->user->roleLabel() }}</strong> — {{ __('you cannot change your own role.') }}</p>
                @else
                    <x-form-select name="form.rol" id="user_rol" :label="__('Role')" :required="true"
                                   :options="$roleOptions" wire:model.live="form.rol" />
                @endif

                @if(in_array($form->rol, \App\Models\User::BRANCH_ROLES, true))
                    <x-form-select name="form.branch_id" id="user_branch" :label="__('Branch')" :required="true"
                                   :placeholder="__('Select a branch')"
                                   :options="$branches->pluck('name', 'id')->all()" wire:model="form.branch_id" />
                @endif
            </div>

            @unless($editingId)
                <p class="text-xs text-gray-500">{{ __('No password needed: the new staff member will receive an email to choose it.') }}</p>
            @endunless

            <div class="flex gap-2">
                <button type="submit" class="btn-primary px-4 py-2 text-sm font-bold">{{ __('Save') }}</button>
                <button type="button" wire:click="cancel" class="px-4 py-2 text-sm font-semibold rounded-lg bg-gray-100 hover:bg-gray-200">{{ __('Cancel') }}</button>
                <span wire:loading wire:target="save" class="text-sm text-gray-400 self-center">{{ __('Saving…') }}</span>
            </div>
        </form>
    @endif

    </div>

    {{-- Tabla --}}
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold text-gray-600">{{ __('Name') }}</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-600">{{ __('Email') }}</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-600">{{ __('Role') }}</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-600">{{ __('Rentals') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @foreach($users as $user)
                    @if($user->isAnonymized())
                        <tr class="bg-gray-50 text-gray-400">
                            <td class="px-4 py-3 italic">{{ __('Deleted user') }} #{{ $user->id }}</td>
                            <td class="px-4 py-3">—</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-200 text-gray-600">{{ __('Closed account') }}</span>
                            </td>
                            <td class="px-4 py-3">{{ $user->rentals_count }}</td>
                            <td class="px-4 py-3 text-xs">{{ $user->anonymized_at->format('d/m/Y') }}</td>
                        </tr>
                    @else
                        <tr class="hover:bg-gray-50 {{ $editingId === $user->id ? 'bg-yellow-50' : '' }}">
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $user->name }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ $user->email }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $user->rol === 'admin' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                                    {{ $user->roleLabel() }}@if($user->branch) <span class="text-gray-400 font-normal">· {{ $user->branch->code }}</span>@endif
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-500">{{ $user->rentals_count }}</td>
                            <td class="px-4 py-3 flex gap-2">
                                @can('update', $user)
                                    <button wire:click="edit({{ $user->id }})" class="px-3 py-1 bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-semibold hover:bg-indigo-100">{{ __('Edit') }}</button>
                                @endcan
                                @can('remove', $user)
                                    <button wire:click="delete({{ $user->id }})"
                                            wire:confirm="{{ $user->rentals_count ? __('This user has rentals: their personal data will be removed and the history kept. Continue?') : __('Delete this user?') }}"
                                            class="px-3 py-1 bg-red-50 text-red-700 border border-red-200 rounded-lg text-xs font-semibold hover:bg-red-100">{{ __('Delete') }}</button>
                                @endcan
                            </td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="px-5">{{ $users->links() }}</div>

</div>
