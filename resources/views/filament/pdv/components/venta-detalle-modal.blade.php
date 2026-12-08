<div class="vd-root">

    {{-- Estado + fecha --}}
    <div class="vd-meta">
        @if($venta->estado === \App\Enums\EstadoVenta::Anulada)
            <span class="vd-badge vd-badge--anulada">Anulada</span>
        @else
            <span class="vd-badge vd-badge--ok">Completada</span>
        @endif
        @if($venta->estado_despacho === \App\Enums\EstadoVenta::PendienteEnvio)
            <span class="vd-badge vd-badge--despacho">Pendiente de envío</span>
        @endif
        @if($venta->notas && str_starts_with($venta->notas, 'Delivery'))
            <span class="vd-badge vd-badge--despacho">Delivery</span>
        @endif
        <span class="vd-fecha">{{ $venta->created_at->format('d/m/Y H:i') }}</span>
    </div>

    {{-- Cliente --}}
    <div class="vd-cliente">
        <strong>{{ $venta->cliente_nombre }}</strong>
        <span>{{ strtoupper($venta->cliente_tipo_doc ?? '') }} {{ $venta->cliente_num_doc }}</span>
    </div>

    @if($venta->despacho_direccion || $venta->despacho_departamento || $venta->despacho_provincia || $venta->despacho_distrito)
    <p class="vd-section-label">Datos de despacho</p>
    <div class="vd-delivery-datos">
        @if($venta->despacho_departamento || $venta->despacho_provincia || $venta->despacho_distrito)
        <span><strong>Ubicación:</strong>
            {{ implode(' / ', array_filter([
                $venta->despacho_departamento,
                $venta->despacho_provincia,
                $venta->despacho_distrito,
            ])) }}
        </span>
        @endif
        @if($venta->despacho_direccion)
        <span><strong>Dirección:</strong> {{ $venta->despacho_direccion }}</span>
        @endif
    </div>
    @endif

    {{-- Datos delivery --}}
    @if($venta->notas && str_starts_with($venta->notas, 'Delivery'))
    @php
        $vdDp = [];
        foreach (explode(' | ', $venta->notas) as $p) {
            if (str_contains($p, ': ')) { [$k,$v] = explode(': ', $p, 2); $vdDp[trim($k)] = trim($v); }
        }
    @endphp
    <p class="vd-section-label">Datos delivery</p>
    <div class="vd-delivery-datos">
        @if(isset($vdDp['Cliente']))    <span><strong>Cliente:</strong> {{ $vdDp['Cliente'] }}</span>         @endif
        @if(isset($vdDp['Tel']))        <span><strong>Tel:</strong> {{ $vdDp['Tel'] }}</span>                 @endif
        @if(isset($vdDp['Dir']))        <span><strong>Dir:</strong> {{ $vdDp['Dir'] }}</span>                 @endif
        @if(isset($vdDp['Repartidor']))<span><strong>Repartidor:</strong> {{ $vdDp['Repartidor'] }}</span>   @endif
    </div>
    @endif

    {{-- Ítems --}}
    @php
        $esTicket      = in_array($venta->serie?->tipo?->value ?? '', ['ticket', 'sin_comprobante']);
        $mostrarCostos = $mostrarCostos ?? false;
        $costoTotalItems  = 0;
        $precioTotalItems = 0;
    @endphp

    <p class="vd-section-label">Ítems</p>
    <div class="vd-table-wrap">
        <table class="vd-table">
            <thead>
                <tr>
                    <th>Descripción</th>
                    <th class="vd-ta-c">Cant.</th>
                    @if($mostrarCostos)
                    <th class="vd-ta-c" style="color:#ef4444">C. Unit.</th>
                    @endif
                    <th class="vd-ta-c">P. Unit.</th>
                    @if($mostrarCostos)
                    <th class="vd-ta-c" style="color:#ef4444">C. Total</th>
                    @endif
                    <th class="vd-ta-c">{{ $mostrarCostos ? 'P. Total' : 'Total' }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($venta->detalles as $d)
                @php
                    $costoUnit  = (float) ($d->costo_unitario ?? 0);
                    $costoTotal = (float) ($d->costo_total ?? $costoUnit * (float) $d->cantidad);
                    $cant       = (float) $d->cantidad;
                    $cantStr    = rtrim(rtrim(number_format($cant, 3), '0'), '.');
                    $unidad     = $d->unidad ?? '';
                    $costoTotalItems  += $costoTotal;
                    $precioTotalItems += (float) $d->total;
                @endphp
                <tr class="{{ $d->precio_unitario == 0 ? 'vd-cortesia' : '' }}">
                    <td>
                        {{ $d->descripcion }}
                        @if($d->precio_unitario == 0)
                            <span class="vd-cortesia-tag">cortesía</span>
                        @endif
                        @if($d->producto?->codigo_interno)
                            <div style="font-size:.72rem;color:#9ca3af;margin-top:.1rem">{{ $d->producto->codigo_interno }}</div>
                        @endif
                    </td>
                    <td class="vd-ta-c" style="white-space:nowrap">
                        {{ $cantStr }}
                        @if($unidad)<span style="font-size:.72rem;color:#9ca3af;margin-left:.2rem">{{ $unidad }}</span>@endif
                    </td>
                    @if($mostrarCostos)
                    <td class="vd-ta-c" style="color:#ef4444">S/ {{ fmt_precio($costoUnit) }}</td>
                    @endif
                    <td class="vd-ta-c">S/ {{ fmt_precio($d->precio_unitario) }}</td>
                    @if($mostrarCostos)
                    <td class="vd-ta-c" style="color:#ef4444;font-weight:600">S/ {{ fmt_precio($costoTotal) }}</td>
                    @endif
                    <td class="vd-ta-c vd-bold">S/ {{ fmt_precio($d->total) }}</td>
                </tr>
                @endforeach
            </tbody>
            @if($mostrarCostos)
            <tfoot>
                <tr style="border-top:2px solid #e5e7eb">
                    <td colspan="2" style="padding-top:.5rem;color:#6b7280;font-size:.8rem;font-weight:600">Totales</td>
                    <td class="vd-ta-c" style="color:#ef4444;font-weight:600;padding-top:.5rem"></td>
                    <td style="padding-top:.5rem"></td>
                    <td class="vd-ta-c" style="color:#ef4444;font-weight:700;padding-top:.5rem">S/ {{ fmt_precio($costoTotalItems) }}</td>
                    <td class="vd-ta-c vd-bold" style="padding-top:.5rem">S/ {{ fmt_precio($precioTotalItems) }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>

    {{-- Totales --}}
    <div class="vd-totales">
        @if($venta->descuento_total > 0)
        <div class="vd-total-fila vd-total-fila--desc">
            <span>Descuento</span>
            <span>- S/ {{ fmt_precio($venta->descuento_total) }}</span>
        </div>
        @endif
        @if(!$esTicket && $venta->op_gravadas > 0)
        <div class="vd-total-fila">
            <span>Op. Gravada</span>
            <span>S/ {{ fmt_precio($venta->op_gravadas) }}</span>
        </div>
        @endif
        @if(!$esTicket && $venta->igv > 0)
        <div class="vd-total-fila">
            <span>IGV (18%)</span>
            <span>S/ {{ fmt_precio($venta->igv) }}</span>
        </div>
        @endif
        <div class="vd-total-fila vd-total-fila--grande">
            <span>Total</span>
            <span>S/ {{ fmt_precio($venta->total) }}</span>
        </div>
    </div>

    {{-- Pagos --}}
    <p class="vd-section-label">Pagos</p>
    <div class="vd-pagos">
        @foreach($venta->pagos as $pago)
        <div class="vd-pago-item">
            <div class="vd-pago-info">
                <span class="vd-pago-metodo">{{ $pago->metodoPago?->nombre ?? '—' }}</span>
                @if($pago->referencia)
                    <span class="vd-pago-ref">{{ $pago->referencia }}</span>
                @endif
            </div>
            <span class="vd-pago-monto">S/ {{ fmt_precio($pago->monto) }}</span>
        </div>
        @endforeach
        @if($venta->saldo_pendiente > 0)
        <div class="vd-pago-item vd-pago-item--saldo">
            <span>Saldo pendiente</span>
            <span>S/ {{ fmt_precio($venta->saldo_pendiente) }}</span>
        </div>
        @endif
    </div>

</div>
