<div class="space-y-5">

    @if(session('success'))
        <div class="p-3 rounded-xl bg-green-50 border border-green-200 text-green-800 text-sm">{{ session('success') }}</div>
    @endif

    {{-- Buscador, filtro y alta --}}
    <div class="flex flex-col sm:flex-row gap-3 sm:items-end">
        <div class="flex-1">
            <x-form-input name="search" id="branch_search" label="Buscar" placeholder="Nombre, código o ciudad"
                          wire:model.live.debounce.300ms="search" />
        </div>
        <div class="sm:w-48">
            <x-form-select name="status" id="branch_status" label="Estado" placeholder="Todas"
                           :options="['active' => 'Activas', 'inactive' => 'Inactivas']" wire:model.live="status" />
        </div>
        @can('create', \App\Models\Branch::class)
            <button type="button" wire:click="create" class="btn-primary px-4 py-2 text-sm font-bold">+ Nueva sucursal</button>
        @endcan
    </div>

    {{-- Formulario de alta / edición --}}
    @if($editingId !== null)
        <form wire:submit="save" class="bg-white border border-yellow-200 rounded-2xl p-5 space-y-4">
            <h2 class="font-bold text-gray-900">{{ $editingId ? 'Editar sucursal' : 'Nueva sucursal' }}</h2>

            @unless($form->coreLocked)
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <x-form-input name="form.code" id="branch_code" label="Código" :required="true" maxlength="10"
                                  placeholder="VLC03" wire:model.blur="form.code" />
                    <div class="sm:col-span-2">
                        <x-form-input name="form.name" id="branch_name" label="Nombre" :required="true"
                                      wire:model.blur="form.name" />
                    </div>
                    <x-form-select name="form.state_id" id="branch_state" label="Provincia" :required="true"
                                   :options="$states" wire:model.live="form.state_id" />
                    <x-form-select name="form.city_id" id="branch_city" label="Ciudad" :required="true"
                                   :placeholder="$form->state_id ? 'Selecciona una ciudad' : 'Elige antes la provincia'"
                                   :options="$cities" wire:model.live="form.city_id" />
                    <div class="flex items-end">
                        <x-form-checkbox name="form.is_active" id="branch_active" label="Activa (sus coches salen en el catálogo)"
                                         wire:model="form.is_active" />
                    </div>
                </div>
            @else
                <p class="text-sm text-gray-500">
                    {{ $form->code }} · {{ $form->name }} — como gerente puedes cambiar el contacto y el horario.
                </p>
            @endunless

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-3">
                    <x-form-input name="form.address" id="branch_address" label="Dirección" :required="true"
                                  wire:model.blur="form.address" />
                </div>
                <x-form-input name="form.phone" id="branch_phone" label="Teléfono" type="tel" :required="true"
                              wire:model.blur="form.phone" />
                <x-form-input name="form.email" id="branch_email" label="Email" type="email" wire:model.blur="form.email" />
                <div class="grid grid-cols-2 gap-3">
                    <x-form-input name="form.opens_at" id="branch_opens" label="Abre" type="time" :required="true"
                                  wire:model.blur="form.opens_at" />
                    <x-form-input name="form.closes_at" id="branch_closes" label="Cierra" type="time" :required="true"
                                  wire:model.blur="form.closes_at" />
                </div>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn-primary px-4 py-2 text-sm font-bold">Guardar</button>
                <button type="button" wire:click="cancel" class="px-4 py-2 text-sm font-semibold rounded-lg bg-gray-100 hover:bg-gray-200">Cancelar</button>
                <span wire:loading wire:target="save" class="text-sm text-gray-400 self-center">Guardando…</span>
            </div>
        </form>
    @endif

    {{-- Listado --}}
    <div class="overflow-x-auto bg-white rounded-2xl border border-gray-100">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold text-gray-600">Sucursal</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-600">Ciudad</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-600">Horario · contacto</th>
                    <th class="px-4 py-3 text-center font-semibold text-gray-600">Coches</th>
                    <th class="px-4 py-3 text-center font-semibold text-gray-600">Personal</th>
                    <th class="px-4 py-3 text-center font-semibold text-gray-600">Reservas abiertas</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-600">Estado</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($branches as $branch)
                    <tr wire:key="branch-{{ $branch->id }}" class="{{ $branch->is_active ? '' : 'bg-gray-50 text-gray-400' }}">
                        <td class="px-4 py-3">
                            <p class="font-semibold text-gray-900">{{ $branch->name }}</p>
                            <p class="text-xs text-gray-400">{{ $branch->code }} · {{ $branch->address }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $branch->city?->name }} <span class="text-xs text-gray-400">({{ $branch->city?->state?->name }})</span></td>
                        <td class="px-4 py-3 text-xs">
                            {{ substr($branch->opens_at, 0, 5) }}–{{ substr($branch->closes_at, 0, 5) }}<br>
                            {{ $branch->phone }}@if($branch->email) · {{ $branch->email }}@endif
                        </td>
                        <td class="px-4 py-3 text-center">{{ $branch->cars_count }}</td>
                        <td class="px-4 py-3 text-center">{{ $branch->staff_count }}</td>
                        <td class="px-4 py-3 text-center">{{ $branch->open_rentals_count }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $branch->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600' }}">
                                {{ $branch->is_active ? 'Activa' : 'Inactiva' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-right space-x-2">
                            @can('update', $branch)
                                <button type="button" wire:click="edit({{ $branch->id }})" class="text-xs font-semibold text-yellow-700 hover:text-yellow-900">Editar</button>
                            @endcan
                            @can('updateCore', $branch)
                                <button type="button" wire:click="toggleActive({{ $branch->id }})"
                                        wire:confirm="{{ $branch->is_active ? '¿Desactivar? Sus coches saldrán del catálogo y no se podrán reservar.' : '¿Activar la sucursal?' }}"
                                        class="text-xs font-semibold text-gray-600 hover:text-gray-900">
                                    {{ $branch->is_active ? 'Desactivar' : 'Activar' }}
                                </button>
                            @endcan
                            @can('delete', $branch)
                                <button type="button" wire:click="delete({{ $branch->id }})" wire:confirm="¿Eliminar la sucursal {{ $branch->code }}?"
                                        class="text-xs font-semibold text-red-600 hover:text-red-800">Eliminar</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-400">No hay sucursales con esos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $branches->links() }}
</div>
