{{-- Campos de flota compartidos por el alta y la edición de vehículos.
     $car es null en el alta. --}}
@php($car = $car ?? null)

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
    <h2 class="text-base font-bold text-gray-900 mb-4">{{ __('Rate and branch') }}</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-form-select name="branch_id" :label="__('Branch')" :options="$branches"
                       :selected="old('branch_id', $car?->branch_id ?? ($branches->count() === 1 ? $branches->first()->id : null))"
                       :required="true" />
        <x-form-input name="plate" :label="__('Plate')" :value="old('plate', $car?->plate)" placeholder="1234KLM" :required="true" />
        <x-form-input name="daily_rate" :label="__('Daily rate (€)')" type="number" step="0.01"
                      :value="old('daily_rate', $car?->daily_rate)" placeholder="45" :required="true" />
        <x-form-input name="deposit" :label="__('Deposit (€)')" type="number" step="0.01"
                      :value="old('deposit', $car?->deposit ?? 300)" :required="true" />
        <div class="sm:col-span-2 border-t border-gray-100 pt-4">
            <input type="hidden" name="published" value="0">
            <x-form-checkbox name="published" :label="__('Visible in the public catalogue')"
                             :checked="old('published', $car ? $car->published_at !== null : true)" />
        </div>
    </div>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
    <h2 class="text-base font-bold text-gray-900 mb-4">{{ __('Equipment') }}</h2>
    @php($selectedFeatures = collect(old('features', $car?->features->pluck('id')->all() ?? []))->map(fn ($id) => (int) $id))
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
        @foreach($features as $feature)
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="features[]" value="{{ $feature->id }}"
                       @checked($selectedFeatures->contains($feature->id))
                       class="rounded border-gray-300 text-yellow-500 focus:ring-yellow-400">
                {{ $feature->name }}
            </label>
        @endforeach
    </div>
    @error('features') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>

{{-- Select dependiente: el selector de modelo solo muestra los de la marca elegida --}}
@once
<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('select[data-depends-on]').forEach((child) => {
            const parent = document.getElementById(child.dataset.dependsOn);
            if (!parent) return;

            const filter = () => {
                child.disabled = parent.value === '';
                child.querySelectorAll('option[data-parent]').forEach((option) => {
                    const visible = option.dataset.parent === parent.value;
                    option.hidden = !visible;
                    option.disabled = !visible;
                });
                const selected = child.selectedOptions[0];
                if (selected && selected.disabled) child.value = '';
            };

            parent.addEventListener('change', filter);
            filter();
        });
    });
</script>
@endonce
