<div class="space-y-4">

    {{-- Buscador --}}
    <input wire:model.live.debounce.300ms="search"
           type="text" placeholder="{{ __('Search by name or email...') }}"
           class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-yellow-400 outline-none">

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
                    @if($editingId === $user->id)
                        <tr class="bg-yellow-50">
                            <td class="px-4 py-2">
                                <input wire:model="editName" class="w-full border rounded px-2 py-1 text-sm">
                                @error('editName') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </td>
                            <td class="px-4 py-2">
                                <input wire:model="editEmail" class="w-full border rounded px-2 py-1 text-sm">
                                @error('editEmail') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </td>
                            <td class="px-4 py-2">
                                <select wire:model="editRol" class="border rounded px-2 py-1 text-sm">
                                    @foreach(\App\Models\User::ROLES as $role => $label)
                                        <option value="{{ $role }}">{{ __($label) }}</option>
                                    @endforeach
                                </select>
                                                            <select wire:model="editBranchId" class="mt-1 border rounded px-2 py-1 text-sm">
                                                                <option value="">{{ __('No branch') }}</option>
                                                                @foreach($branches as $branch)
                                                                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                                                @endforeach
                                                            </select>
                            </td>
                            <td class="px-4 py-2 text-gray-500">{{ $user->rentals_count }}</td>
                            <td class="px-4 py-2 flex gap-2">
                                <button wire:click="save" class="px-3 py-1 bg-green-600 text-white rounded-lg text-xs font-semibold hover:bg-green-700">{{ __('Save') }}</button>
                                <button wire:click="cancel" class="px-3 py-1 bg-gray-200 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-300">{{ __('Cancel') }}</button>
                            </td>
                        </tr>
                    @else
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $user->name }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ $user->email }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $user->rol === 'admin' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                                    {{ $user->roleLabel() }}@if($user->branch) <span class="text-gray-400 font-normal">· {{ $user->branch->code }}</span>@endif
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-500">{{ $user->rentals_count }}</td>
                            <td class="px-4 py-3 flex gap-2">
                                <button wire:click="edit({{ $user->id }})" class="px-3 py-1 bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-semibold hover:bg-indigo-100">{{ __('Edit') }}</button>
                                <button wire:click="delete({{ $user->id }})" wire:confirm="{{ __('Delete this user?') }}"
                                        class="px-3 py-1 bg-red-50 text-red-700 border border-red-200 rounded-lg text-xs font-semibold hover:bg-red-100">{{ __('Delete') }}</button>
                            </td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>

    <div>{{ $users->links() }}</div>

</div>
