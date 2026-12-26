@push('styles')
<link rel="stylesheet" href="{{ asset('tienda/css/catalogo.css') }}?v=11">
<link rel="stylesheet" href="{{ asset('tienda/css/categorias.css') }}?v=12">
<link rel="stylesheet" href="{{ asset('tienda/css/tarjeta.css') }}?v=30">
<link rel="stylesheet" href="{{ asset('tienda/css/paginacion.css') }}?v=3">
@endpush

<div class="catalogo__layout catalogo__layout--host"
     x-data="{ cargando: false }"
     :class="{ 'catalogo--cargando': cargando }"
     @tienda-buscar.window.prevent="cargando = true; $wire.recibirBusqueda($event.detail.q).finally(() => cargando = false)">

    @include('livewire.tienda.banner-flayer', ['flayers' => collect($flayers)])

    {{-- ── Sidebar de categorías ───────────────────────────────── --}}
    @if ($tieneCategorias)
        <livewire:tienda.partials.categorias />
    @endif

    {{-- ── Contenido principal ────────────────────────────────── --}}
    <div class="catalogo__contenido">

        {{-- Header de sección --}}
        <div class="catalogo__seccion-header">
            <div class="catalogo__seccion-titulo">
                @if ($buscar)
                    <span class="catalogo__seccion-label">Resultados para</span>
                    <span class="catalogo__seccion-nombre">"{{ $buscar }}"</span>
                @elseif (!empty($categoriaBreadcrumb))
                    <span class="catalogo__seccion-breadcrumb">
                        @foreach ($categoriaBreadcrumb as $i => $nombre)
                            @if ($i > 0)
                                <span class="catalogo__seccion-sep">›</span>
                            @endif
                            <span class="{{ $i === count($categoriaBreadcrumb) - 1 ? 'catalogo__seccion-nombre' : 'catalogo__seccion-antecesor' }}">{{ $nombre }}</span>
                        @endforeach
                    </span>
                @elseif ($marcaActiva)
                    <span class="catalogo__seccion-nombre">{{ $marcaActiva }}</span>
                @else
                    <span class="catalogo__seccion-nombre">Todos los productos</span>
                @endif
            </div>
            <div class="catalogo__seccion-acciones">
                @if (!$productos->isEmpty())
                    <span class="catalogo__seccion-count">{{ $productos->total() }} {{ $productos->total() === 1 ? 'producto' : 'productos' }}</span>
                @endif
                <div class="sort-wrap" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" class="sort-btn" @click="open = !open">
                        <span class="sort-btn__label">
                            @if ($ordenar === 'asc') ↑ Menor a mayor
                            @elseif ($ordenar === 'desc') ↓ Mayor a menor
                            @else Ordenar
                            @endif
                        </span>
                        <svg :class="{ 'sort-btn__chevron--open': open }"
                             class="sort-btn__chevron"
                             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </button>
                    <div class="sort-dropdown" x-show="open" x-cloak>
                        <button type="button" class="sort-opt {{ !$ordenar ? 'sort-opt--activo' : '' }}"
                                wire:click="$set('ordenar', '')" @click="open = false">
                            Predeterminado
                        </button>
                        <button type="button" class="sort-opt {{ $ordenar === 'asc' ? 'sort-opt--activo' : '' }}"
                                wire:click="$set('ordenar', 'asc')" @click="open = false">
                            ↑ Menor a mayor
                        </button>
                        <button type="button" class="sort-opt {{ $ordenar === 'desc' ? 'sort-opt--activo' : '' }}"
                                wire:click="$set('ordenar', 'desc')" @click="open = false">
                            ↓ Mayor a menor
                        </button>
                    </div>
                </div>
                @if ($tieneCategorias)
                <button type="button" class="catalogo__filtro-btn"
                        @click="window.dispatchEvent(new Event('abrir-sidebar-filtros'))"
                        title="Filtros">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                        <path d="M22 3H2l8 9.46V19l4 2v-8.54z"/>
                    </svg>
                </button>
                @endif
            </div>
        </div>

        {{-- Skeleton: visible cuando el layout padre tiene .catalogo--cargando --}}
        <div class="catalogo__grid--skeleton catalogo__sk" aria-hidden="true">
            @for ($i = 0; $i < 8; $i++)
            <div class="sk-card">
                <div class="sk-img"></div>
                <div class="sk-body">
                    <div class="sk-line sk-line--short"></div>
                    <div class="sk-line"></div>
                    <div class="sk-line sk-line--med"></div>
                    <div class="sk-line sk-line--precio"></div>
                    <div class="sk-line sk-line--stock"></div>
                </div>
            </div>
            @endfor
        </div>

        {{-- Grid real: se oculta cuando el layout padre tiene .catalogo--cargando --}}
        <div class="catalogo__real">
            @if ($productos->isEmpty() && $promociones->isEmpty())
                <div class="catalogo__estado">
                    <span class="catalogo__estado-emoji">🔍</span>
                    <span class="catalogo__estado-titulo">Sin resultados</span>
                    <span>No se encontraron productos para tu búsqueda.</span>
                </div>
            @else
                <div class="catalogo__grid">
                    @foreach ($promociones as $promo)
                        <x-tienda.tarjeta-promo :promo="$promo" wire:key="promo-{{ $promo->id }}" />
                    @endforeach
                    @foreach ($productos as $producto)
                        <x-tienda.tarjeta :producto="$producto" wire:key="producto-{{ $producto->id }}" />
                    @endforeach
                </div>
            @endif
            {{ $productos->links('livewire.tienda.paginacion') }}
        </div>

    </div>
</div>
