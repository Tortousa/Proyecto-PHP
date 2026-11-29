<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #333; padding: 24px;">

    <h2>Gracias por alquilar con nosotros</h2>

    <p>Hola, {{ $rental->customer->name }}:</p>

    <p>Hemos registrado la devolución del <strong>{{ $rental->car->maker->name }} {{ $rental->car->model->name }}</strong>.
    Te adjuntamos la factura <strong>{{ $invoice->number }}</strong> en PDF.</p>

    <table style="margin-top: 16px; border-collapse: collapse; width: 100%; max-width: 420px;">
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">Periodo</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $rental->start_date->format('d/m/Y') }} → {{ $rental->end_date->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">Total (IVA incluido)</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ number_format($invoice->total, 2, ',', '.') }} €</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #f9f9f9;">Fianza</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $rental->deposit_status === 'returned' ? 'Devuelta' : 'Pendiente' }} ({{ number_format($rental->deposit_amount, 2, ',', '.') }} €)</td>
        </tr>
    </table>

    <p style="margin-top: 32px; color: #888; font-size: 13px;">
        Segunda Marcha · {{ $rental->returnBranch?->name }}
    </p>

</body>
</html>
