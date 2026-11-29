<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;

// Servicio centralizado para generar PDFs.
// Los controladores no saben nada de dompdf — solo llaman a este servicio
// pasándole la vista y los datos. Si algún día cambiamos la librería de PDFs,
// solo hay que tocar aquí.
class PdfService
{
    // Genera el PDF y lo devuelve listo para descargar.
    // $view  → nombre de la vista blade que usaremos como plantilla
    // $data  → variables que necesita esa vista
    // $name  → nombre del archivo que descargará el usuario
    public function download(string $view, array $data, string $name): \Symfony\Component\HttpFoundation\Response
    {
        $pdf = Pdf::loadView($view, $data)->setPaper('a4', 'portrait');

        return $pdf->download($name);
    }

    // Igual que download() pero muestra el PDF en el navegador en vez de descargarlo
    public function stream(string $view, array $data, string $name): \Symfony\Component\HttpFoundation\Response
    {
        $pdf = Pdf::loadView($view, $data)->setPaper('a4', 'portrait');

        return $pdf->stream($name);
    }

    // Devuelve el contenido binario del PDF (para adjuntarlo a un email o guardarlo)
    public function output(string $view, array $data): string
    {
        return Pdf::loadView($view, $data)->setPaper('a4', 'portrait')->output();
    }

    // Logo de la empresa en base64 para el membrete (dompdf no carga bien rutas locales)
    public function logo(): ?string
    {
        $path = public_path('images/logo.png');

        return file_exists($path) ? 'data:image/png;base64,' . base64_encode(file_get_contents($path)) : null;
    }

    // Factura de una reserva: se usa al descargarla y al adjuntarla al email de devolución
    public function invoice(\App\Models\Invoice $invoice): string
    {
        $invoice->loadMissing(['rental.car.maker', 'rental.car.model', 'rental.customer', 'rental.pickupBranch.city', 'rental.returnBranch', 'rental.insurance', 'rental.extras']);

        return $this->output('pdfs.invoice', ['invoice' => $invoice, 'rental' => $invoice->rental, 'logoBase64' => $this->logo()]);
    }
}
