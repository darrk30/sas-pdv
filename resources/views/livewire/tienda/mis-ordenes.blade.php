@push('styles')
<link rel="stylesheet" href="{{ asset('tienda/css/mis-ordenes.css') }}?v=4">
@endpush

<div class="mo-page">

    {{-- ── Cabecera ──────────────────────────────────────────────────── --}}
    <div class="mo-header">
        <div>
            <h1 class="mo-titulo">Mis órdenes</h1>
            <p class="mo-sub">Historial de pedidos realizados</p>
        </div>
    </div>

    {{-- ── Sin órdenes ───────────────────────────────────────────────── --}}
    @if ($ordenes->isEmpty())
        <div class="mo-vacio">
            <div class="mo-vacio__icono-wrap">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="32" height="32">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z"/>
                </svg>
            </div>
            <p class="mo-vacio__titulo">Aún no tienes órdenes</p>
            <p class="mo-vacio__sub">Cuando realices un pedido aparecerá aquí</p>
            <a href="{{ route('tienda.catalogo') }}" wire:navigate class="mo-btn-primario">
                Ir al catálogo
            </a>
        </div>

    {{-- ── Lista de órdenes ──────────────────────────────────────────── --}}
    @else
        <div class="mo-lista">
            @foreach ($ordenes as $orden)
                @php
                    $estado   = $orden->estado;
                    $badgeCss = match ($estado->value) {
                        'pendiente_pago'  => 'mo-badge--warning',
                        'pago_confirmado' => 'mo-badge--success',
                        'cancelada'       => 'mo-badge--danger',
                        default           => 'mo-badge--gray',
                    };
                    $accentCss = match ($estado->value) {
                        'pendiente_pago'  => 'mo-orden--warning',
                        'pago_confirmado' => 'mo-orden--success',
                        'cancelada'       => 'mo-orden--danger',
                        default           => '',
                    };
                @endphp
                <div class="mo-orden {{ $accentCss }}"
                     wire:click="abrirDetalle({{ $orden->id }})"
                     wire:key="orden-{{ $orden->id }}"
                     role="button" tabindex="0">

                    {{-- Fila principal: info + badge/total/ver --}}
                    <div class="mo-orden__fila">
                        <div class="mo-orden__left">
                            <span class="mo-orden__codigo">{{ $orden->codigo }}</span>
                            <div class="mo-orden__meta">
                                <span>{{ $orden->fecha_orden->format('d/m/Y') }}</span>
                                <span class="mo-dot"></span>
                                <span>{{ $orden->fecha_orden->format('H:i') }}</span>
                                <span class="mo-dot"></span>
                                <span>{{ $orden->detalles_count }} prod.</span>
                                @if ($orden->metodoPago)
                                    <span class="mo-dot"></span>
                                    <span>{{ $orden->metodoPago->nombre }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="mo-orden__right">
                            <span class="mo-badge {{ $badgeCss }}">{{ $estado->getLabel() }}</span>
                            <span class="mo-orden__total">S/ {{ number_format($orden->total, 2) }}</span>
                            <span class="mo-orden__ver">
                                Ver detalle
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13">
                                    <path d="M9 18l6-6-6-6"/>
                                </svg>
                            </span>
                        </div>
                    </div>

                    {{-- Fila comprobante (solo si tiene venta) --}}
                    @if ($orden->venta_id)
                        <div class="mo-orden__comprobante" @click.stop>
                            <span class="mo-orden__comprobante-num">
                                @if ($orden->venta?->serie)
                                    {{ $orden->venta->serie->serie }}-{{ str_pad($orden->venta->correlativo, 8, '0', STR_PAD_LEFT) }}
                                @endif
                            </span>
                            <a href="{{ route('tienda.comprobante', $orden->id) }}"
                               target="_blank"
                               class="mo-orden__comprobante-btn">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                    <polyline points="7 10 12 15 17 10"/>
                                    <line x1="12" y1="15" x2="12" y2="3"/>
                                </svg>
                                Descargar comprobante
                            </a>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($ordenes->hasPages())
            <div class="mo-paginacion">
                {{ $ordenes->links() }}
            </div>
        @endif
    @endif

    {{-- ── Modal detalle ─────────────────────────────────────────────── --}}
    @if ($ordenDetalle)
        @php
            $od       = $ordenDetalle;
            $estadoOd = $od->estado;
            $badgeOd  = match ($estadoOd->value) {
                'pendiente_pago'  => 'mo-badge--warning',
                'pago_confirmado' => 'mo-badge--success',
                'cancelada'       => 'mo-badge--danger',
                default           => 'mo-badge--gray',
            };
            $accentOd = match ($estadoOd->value) {
                'pendiente_pago'  => '#d97706',
                'pago_confirmado' => '#16a34a',
                'cancelada'       => '#dc2626',
                default           => 'var(--color-borde)',
            };
        @endphp
        <div class="mo-overlay" wire:click.self="cerrarDetalle">
            <div class="mo-modal">

                {{-- Franja de color superior --}}
                <div class="mo-modal__stripe" style="background: {{ $accentOd }}"></div>

                {{-- Cabecera --}}
                <div class="mo-modal__head">
                    <div class="mo-modal__head-info">
                        <span class="mo-modal__codigo">{{ $od->codigo }}</span>
                        <span class="mo-badge {{ $badgeOd }}">{{ $estadoOd->getLabel() }}</span>
                    </div>
                    <button wire:click="cerrarDetalle" class="mo-modal__cerrar" title="Cerrar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Meta chips --}}
                <div class="mo-modal__meta">
                    <div class="mo-modal__chip">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13">
                            <rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>
                        </svg>
                        <span>{{ $od->fecha_orden->format('d/m/Y H:i') }}</span>
                    </div>
                    @if ($od->metodoPago)
                        <div class="mo-modal__chip">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13">
                                <rect x="1" y="4" width="22" height="16" rx="2"/><path d="M1 10h22"/>
                            </svg>
                            <span>{{ $od->metodoPago->nombre }}</span>
                        </div>
                    @endif
                    @if ($od->tipo_entrega === 'envio' && $od->metodoEnvio)
                        <div class="mo-modal__chip">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13">
                                <path d="M5 17H3a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11a2 2 0 0 1 2 2v3"/><rect x="9" y="11" width="14" height="10" rx="1"/><circle cx="12" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                            </svg>
                            <span>{{ $od->metodoEnvio->nombre }}</span>
                        </div>
                    @elseif ($od->tipo_entrega === 'recojo')
                        <div class="mo-modal__chip">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>
                            </svg>
                            <span>Recojo en tienda</span>
                        </div>
                    @endif
                    @if ($od->direccion_agencia)
                        <div class="mo-modal__chip mo-modal__chip--wide">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
                            </svg>
                            <span>{{ $od->direccion_agencia }}</span>
                        </div>
                    @endif
                </div>

                {{-- Productos --}}
                <div class="mo-modal__body">
                    <p class="mo-modal__section-label">Productos</p>
                    <ul class="mo-modal__items">
                        @foreach ($od->detalles as $d)
                            <li class="mo-modal__item">
                                <div class="mo-modal__item-cant-wrap">
                                    <span class="mo-modal__item-cant">×{{ rtrim(rtrim(number_format((float)$d->cantidad, 2, '.', ''), '0'), '.') }}</span>
                                </div>
                                <span class="mo-modal__item-desc">{{ $d->descripcion }}</span>
                                <span class="mo-modal__item-total">S/ {{ number_format($d->total, 2) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Totales --}}
                <div class="mo-modal__totales">
                    @if ((float)$od->costo_envio > 0)
                        <div class="mo-modal__total-fila">
                            <span>Subtotal</span>
                            <span>S/ {{ number_format($od->subtotal - (float)$od->costo_envio, 2) }}</span>
                        </div>
                        <div class="mo-modal__total-fila">
                            <span>Envío</span>
                            <span>S/ {{ number_format($od->costo_envio, 2) }}</span>
                        </div>
                    @endif
                    <div class="mo-modal__total-fila mo-modal__total-fila--grande">
                        <span>Total</span>
                        <span>S/ {{ number_format($od->total, 2) }}</span>
                    </div>
                </div>

                {{-- Nota del cliente --}}
                @if ($od->notas)
                    <div class="mo-modal__nota">
                        <p class="mo-modal__section-label">Nota</p>
                        <p class="mo-modal__nota-txt">{{ $od->notas }}</p>
                    </div>
                @endif

                {{-- Botón descargar comprobante --}}
                @if ($od->venta_id)
                    <div class="mo-modal__footer">
                        <a href="{{ route('tienda.comprobante', $od->id) }}"
                           target="_blank"
                           class="mo-modal__btn-comprobante">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="7 10 12 15 17 10"/>
                                <line x1="12" y1="15" x2="12" y2="3"/>
                            </svg>
                            Descargar comprobante
                            @if ($od->venta?->serie)
                                <span class="mo-modal__btn-serie">{{ $od->venta->serie->serie }}-{{ str_pad($od->venta->correlativo, 8, '0', STR_PAD_LEFT) }}</span>
                            @endif
                        </a>
                    </div>
                @endif


            </div>
        </div>
    @endif

</div>
