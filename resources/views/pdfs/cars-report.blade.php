<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <style>
        body  { font-family: DejaVu Sans, sans-serif; color: #333; font-size: 12px; }
        h1    { font-size: 22px; color: #4f46e5; margin-bottom: 2px; }
        h2    { font-size: 14px; color: #4f46e5; margin-top: 24px; border-bottom: 2px solid #4f46e5; padding-bottom: 4px; }
        .subtitle { color: #888; font-size: 12px; margin-bottom: 20px; }

        /* Tarjetas de estadísticas */
        .stats { width: 100%; margin-bottom: 20px; }
        .stats td { width: 25%; text-align: center; background: #f0f4ff; border: 1px solid #c7d2fe; padding: 12px; }
        .stats .num  { font-size: 22px; font-weight: bold; color: #4f46e5; }
        .stats .label { font-size: 10px; color: #666; margin-top: 2px; }

        /* Tabla de coches */
        .cars-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .cars-table th { background: #4f46e5; color: white; padding: 8px; text-align: left; font-size: 11px; }
        .cars-table td { padding: 7px 8px; border-bottom: 1px solid #e5e7eb; font-size: 11px; }
        .cars-table tr:nth-child(even) td { background: #f9fafb; }

        /* Tabla de marcas más vendidas */
        .makers-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .makers-table th { background: #6366f1; color: white; padding: 7px; font-size: 11px; }
        .makers-table td { padding: 6px 8px; border-bottom: 1px solid #e5e7eb; font-size: 11px; text-align: center; }

        .footer { margin-top: 40px; font-size: 10px; color: #aaa; text-align: center; border-top: 1px solid #eee; padding-top: 10px; }
    </style>
</head>
<body>

    <h1>{{ __('Fleet report') }}</h1>
    <p class="subtitle">{{ __('Generated on') }} {{ now()->format('d/m/Y H:i') }}</p>

    {{-- Estadísticas generales --}}
    <h2>{{ __('Overview') }}</h2>
    <table class="stats">
        <tr>
            <td>
                <div class="num">{{ $totalCoches }}</div>
                <div class="label">{{ __('Vehicles in the catalogue') }}</div>
            </td>
            <td>
                <div class="num">{{ number_format($precioMedio, 0, ',', '.') }} €</div>
                <div class="label">{{ __('Average rate') }}</div>
            </td>
            <td>
                <div class="num">{{ number_format($precioMin, 0, ',', '.') }} €</div>
                <div class="label">{{ __('Minimum rate') }}</div>
            </td>
            <td>
                <div class="num">{{ number_format($precioMax, 0, ',', '.') }} €</div>
                <div class="label">{{ __('Maximum rate') }}</div>
            </td>
        </tr>
    </table>

    {{-- Marcas más publicadas --}}
    <h2>{{ __('Makes with most vehicles') }}</h2>
    <table class="makers-table">
        <thead>
            <tr>
                <th>{{ __('Make') }}</th>
                <th>{{ __('Vehicles') }}</th>
                <th>{{ __('Average rate') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($porMarca as $fila)
            <tr>
                <td>{{ $fila->maker }}</td>
                <td>{{ $fila->total }}</td>
                <td>{{ number_format($fila->precio_medio, 0, ',', '.') }} €</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Listado completo --}}
    <h2>{{ __('Vehicle list') }}</h2>
    <table class="cars-table">
        <thead>
            <tr>
                <th>#</th>
                <th>{{ __('Vehicle') }}</th>
                <th>{{ __('Year') }}</th>
                <th>Km</th>
                <th>{{ __('Fuel') }}</th>
                <th>{{ __('Branch') }}</th>
                <th>{{ __('Rate') }}</th>
                <th>{{ __('Plate') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($cars as $i => $car)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $car->maker->name }} {{ $car->model->name }}</td>
                <td>{{ $car->year }}</td>
                <td>{{ number_format($car->mileage, 0, ',', '.') }}</td>
                <td>{{ __($car->fuelType->name) }}</td>
                <td>{{ $car->branch->name }}</td>
                <td>{{ number_format($car->daily_rate, 0, ',', '.') }} €/{{ __('day') }}</td>
                <td>{{ $car->plate }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        {{ config('app.name') }} — {{ __('Report generated automatically') }}
    </div>

</body>
</html>
