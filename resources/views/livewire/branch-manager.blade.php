<div class="space-y-5">

    @if(session('success'))
        <div class="p-3 rounded-xl bg-green-50 border border-green-200 text-green-800 text-sm">{{ session('success') }}</div>
    @endif

    {{-- Buscador, filtro y alta --}}
    <div class="flex flex-col sm:flex-row gap-3 sm:items-end">
        <div class="flex-1">
            <x-form-input name="search" id="branch_search" :label="__('Search')" :placeholder="__('Name, code or city')"
                          wire:model.live.debounce.300ms="search" />
        </div>
        <div class="sm:w-48">
            <x-form-select name="status" id="branch_status" :label="__('Status')" :placeholder="__('All')"
                           :options="['active' => __('Active'), 'inactive' => __('Inactive')]" wire:model.live="status" />
        </div>
        @can('create', \App\Models\Branch::class)
            <button type="button" wire:click="create" class="btn-primary px-4 py-2 text-sm font-bold">{{ __('+ New branch') }}</button>
        @endcan
    </div>

    {{-- Formulario de alta / edición --}}
    @if($editingId !== null)
        <form wire:submit="save" class="bg-white border border-gray-200 rounded-2xl p-5 space-y-4">
            <h2 class="font-bold text-gray-900">{{ $editingId ? __('Edit branch') : __('New branch') }}</h2>

            @unless($form->coreLocked)
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <x-form-input name="form.code" id="branch_code" :label="__('Code')" :required="true" maxlength="10"
                                  placeholder="VLC03" wire:model.blur="form.code" />
                    <div class="sm:col-span-2">
                        <x-form-input name="form.name" id="branch_name" :label="__('Name')" :required="true"
                                      wire:model.blur="form.name" />
                    </div>
                    <x-form-select name="form.state_id" id="branch_state" :label="__('Province')" :required="true"
                                   :options="$states" wire:model.live="form.state_id" />
                    <x-form-select name="form.city_id" id="branch_city" :label="__('City')" :required="true"
                                   :placeholder="$form->state_id ? __('Select a city') : __('Choose the province first')"
                                   :options="$cities" wire:model.live="form.city_id" />
                    <div class="flex items-end">
                        <x-form-checkbox name="form.is_active" id="branch_active" :label="__('Active (its vehicles appear in the catalogue)')"
                                         wire:model="form.is_active" />
                    </div>
                </div>
            @else
                <p class="text-sm text-gray-500">
                    {{ $form->code }} · {{ $form->name }} — {{ __('as a manager you can change the contact details and opening hours.') }}
                </p>
            @endunless

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-3">
                    <x-form-input name="form.address" id="branch_address" :label="__('Address')" :required="true"
                                  wire:model.blur="form.address" />
                </div>
                <x-form-input name="form.phone" id="branch_phone" :label="__('Phone')" type="tel" :required="true"
                              wire:model.blur="form.phone" />
                <x-form-input name="form.email" id="branch_email" label="Email" type="email" wire:model.blur="form.email" />
                <div class="grid grid-cols-2 gap-3">
                    <x-form-input name="form.opens_at" id="branch_opens" :label="__('Opens')" type="time" :required="true"
                                  wire:model.blur="form.opens_at" />
                    <x-form-input name="form.closes_at" id="branch_closes" :label="__('Closes')" type="time" :required="true"
                                  wire:model.blur="form.closes_at" />
                </div>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn-primary px-4 py-2 text-sm font-bold">{{ __('Save') }}</button>
                <button type="button" wire:click="cancel" class="px-4 py-2 text-sm font-semibold rounded-lg bg-gray-100 hover:bg-gray-200">{{ __('Cancel') }}</button>
                <span wire:loading wire:target="save" class="text-sm text-gray-400 self-center">{{ __('Saving…') }}</span>
            </div>
        </form>
    @endif

    {{-- Listado --}}
    <div class="overflow-x-auto bg-white rounded-2xl border border-gray-100">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold text-gray-600">{{ __('Branch') }}</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-600">{{ __('City') }}</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-600">{{ __('Hours · contact') }}</th>
                    <th class="px-4 py-3 text-center font-semibold text-gray-600">{{ __('Vehicles') }}</th>
                    <th class="px-4 py-3 text-center font-semibold text-gray-600">{{ __('Staff') }}</th>
                    <th class="px-4 py-3 text-center font-semibold text-gray-600">{{ __('Open rentals') }}</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-600">{{ __('Status') }}</th>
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
                                {{ $branch->is_active ? __('Active') : __('Inactive') }}
                            </span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-right space-x-2">
                            @can('update', $branch)
                                <button type="button" wire:click="edit({{ $branch->id }})" class="text-xs font-semibold text-yellow-700 hover:text-yellow-900">{{ __('Edit') }}</button>
                            @endcan
                            @can('updateCore', $branch)
                                <button type="button" wire:click="toggleActive({{ $branch->id }})"
                                        @if(!$branch->is_active) data-confirm-safe @endif
                                        data-confirm="{{ $branch->is_active ? __('Deactivate? Its vehicles will leave the catalogue and cannot be booked.') : __('Activate the branch?') }}"
                                        class="text-xs font-semibold text-gray-600 hover:text-gray-900">
                                    {{ $branch->is_active ? __('Deactivate') : __('Activate') }}
                                </button>
                            @endcan
                            @can('delete', $branch)
                                <button type="button" wire:click="delete({{ $branch->id }})" data-confirm="{{ __('Delete branch :code?', ['code' => $branch->code]) }}"
                                        class="text-xs font-semibold text-red-600 hover:text-red-800">{{ __('Delete') }}</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-400">{{ __('No branches match these filters.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $branches->links() }}
</div>
