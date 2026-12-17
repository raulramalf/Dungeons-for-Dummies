{{-- Paginación sencilla (Anterior / Siguiente) con los botones de la web. --}}
@if ($paginator->hasPages())
    <nav class="paginacion" role="navigation" aria-label="Paginación">
        @if ($paginator->onFirstPage())
            <span class="btn btn-secundario btn-sm paginacion-btn" aria-disabled="true">
                @include('partials.icon', ['name' => 'arrow-left', 'class' => 'icon-sm']) Anterior
            </span>
        @else
            <a class="btn btn-secundario btn-sm paginacion-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">
                @include('partials.icon', ['name' => 'arrow-left', 'class' => 'icon-sm']) Anterior
            </a>
        @endif

        <span class="paginacion-pagina">Página {{ $paginator->currentPage() }}</span>

        @if ($paginator->hasMorePages())
            <a class="btn btn-secundario btn-sm paginacion-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">
                Siguiente @include('partials.icon', ['name' => 'arrow-right', 'class' => 'icon-sm'])
            </a>
        @else
            <span class="btn btn-secundario btn-sm paginacion-btn" aria-disabled="true">
                Siguiente @include('partials.icon', ['name' => 'arrow-right', 'class' => 'icon-sm'])
            </span>
        @endif
    </nav>
@endif
