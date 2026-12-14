{{-- Barra de páginas con el mismo aspecto que el botón de idiomas: fondo oscuro, letra clara y página actual en amarillo.
     Compartida por Livewire (live: botones con wire:click) y por las páginas normales (enlaces). --}}
@php
    $pageName = $paginator->getPageName();
    $current  = $paginator->currentPage();
    $scroll   = $scrollTo ? "(\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()" : '';
    $cell     = 'flex items-center justify-center min-w-9 h-9 px-2.5 text-sm font-semibold';
    $idle     = $cell . ' nav-link-idle transition-all duration-150';
    $arrows   = [
        'previous' => [$paginator->onFirstPage() ? null : $current - 1, 'M15 19l-7-7 7-7'],
        'next'     => [$paginator->hasMorePages() ? $current + 1 : null, 'M9 5l7 7-7 7'],
    ];
@endphp

<div>
    @if($paginator->hasPages())
        <nav aria-label="{{ __('Pagination Navigation') }}" class="flex flex-col sm:flex-row items-center justify-between gap-3">
            <p class="text-sm text-gray-600">
                {{ __('Showing') }} <span class="font-semibold text-gray-900">{{ $paginator->firstItem() }}</span>
                {{ __('to') }} <span class="font-semibold text-gray-900">{{ $paginator->lastItem() }}</span>
                {{ __('of') }} <span class="font-semibold text-gray-900">{{ $paginator->total() }}</span>
                {{ __('results') }}
            </p>

            <div class="flex items-center rounded-lg overflow-hidden bg-gray-900 border border-gray-700">
                @foreach($arrows as $name => [$target, $path])
                    @if($name === 'next')
                        {{-- Números; en el móvil solo "2 / 5" para que quepa siempre --}}
                        <span class="{{ $cell }} sm:hidden bg-yellow-400 text-gray-900 tabular-nums">{{ $current }} / {{ $paginator->lastPage() }}</span>
                        @foreach($elements as $element)
                            @if(is_string($element))
                                <span class="{{ $cell }} max-sm:hidden text-gray-400">{{ $element }}</span>
                                @continue
                            @endif
                            @foreach($element as $page => $url)
                                @if($page === $current)
                                    <span aria-current="page" class="{{ $cell }} max-sm:hidden bg-yellow-400 text-gray-900">{{ $page }}</span>
                                @elseif($live)
                                    <button type="button" wire:key="paginator-{{ $pageName }}-{{ $page }}" wire:click="gotoPage({{ $page }}, '{{ $pageName }}')"
                                            x-on:click="{{ $scroll }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}"
                                            class="{{ $idle }} max-sm:hidden">{{ $page }}</button>
                                @else
                                    <a href="{{ $url }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}" class="{{ $idle }} max-sm:hidden">{{ $page }}</a>
                                @endif
                            @endforeach
                        @endforeach
                    @endif

                    @php
                        $label = html_entity_decode(__("pagination.$name"));
                        $icon  = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="' . $path . '"/></svg>';
                    @endphp
                    @if(!$target)
                        <span aria-disabled="true" aria-label="{{ $label }}" class="{{ $cell }} text-gray-300 opacity-40 cursor-default">{!! $icon !!}</span>
                    @elseif($live)
                        <button type="button" wire:click="{{ $name }}Page('{{ $pageName }}')" x-on:click="{{ $scroll }}"
                                aria-label="{{ $label }}" class="{{ $idle }}">{!! $icon !!}</button>
                    @else
                        <a href="{{ $paginator->url($target) }}" rel="{{ $name === 'next' ? 'next' : 'prev' }}" aria-label="{{ $label }}" class="{{ $idle }}">{!! $icon !!}</a>
                    @endif
                @endforeach
            </div>
        </nav>
    @endif
</div>
