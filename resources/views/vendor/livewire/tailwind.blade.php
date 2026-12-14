{{-- Paginación de los componentes Livewire (sustituye a la vista del paquete). scrollTo: adónde subir al cambiar; false = no moverse --}}
@include('layouts.partials.pagination', ['live' => true, 'scrollTo' => $scrollTo ?? 'body'])
