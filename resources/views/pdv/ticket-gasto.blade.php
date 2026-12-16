<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>{{ $gasto->codigo }}</title>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

html, body {
    width: 80mm;
    font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
    font-size: 10px;
    color: #000;
    background: #fff;
    line-height: 1.35;
}

.tk { width: 80mm; padding: 4mm 3mm 6mm; }

/* ── Empresa ──────────────────────────────────────── */
.tk-logo {
    display: block;
    max-width: 50mm;
    max-height: 20mm;
    object-fit: contain;
    margin: 0 auto 2mm;
}
.tk-empresa { text-align: center; margin-bottom: 2mm; }
.tk-empresa-nombre { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; }
.tk-empresa-info { font-size: 9.5px; margin-top: 1mm; line-height: 1.5; }

/* ── Cabecera doc ─────────────────────────────────── */
.tk-comp { text-align: center; margin: 1.5mm 0; }
.tk-comp-tipo { font-size: 11.5px; font-weight: 700; text-transform: uppercase; }
.tk-comp-num  { font-size: 11px; font-weight: 700; }

/* ── Separador ────────────────────────────────────── */
.sep { border: none; border-top: 0.5px dashed #888; margin: 1mm 0; }

/* ── Datos ────────────────────────────────────────── */
.tk-datos { font-size: 9.5px; margin: 1mm 0; }
.tk-datos-fila { display: flex; gap: 1mm; margin-bottom: .5mm; }
.tk-datos-label { font-weight: 700; white-space: nowrap; }

/* ── Descripción ──────────────────────────────────── */
.tk-desc { font-size: 9.5px; margin: 1.5mm 0; padding: 1.5mm; border: 0.5px dashed #bbb; border-radius: 1mm; }

/* ── Pagos ────────────────────────────────────────── */
.tk-pago-bloque { font-size: 9.5px; margin: 1mm 0; }
.tk-pago-titulo { font-size: 8px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #555; margin-bottom: 1mm; }
.tk-pago-fila { display: flex; justify-content: space-between; padding: .4mm 0; }
.tk-pago-label { font-weight: 700; }

/* ── Total ────────────────────────────────────────── */
.tk-total-fila {
    display: flex; justify-content: space-between;
    font-size: 13px; font-weight: 700;
    border-top: 0.5px dashed #888;
    padding-top: 1.5mm; margin-top: .5mm;
}

/* ── Estado ───────────────────────────────────────── */
.tk-estado {
    display: inline-block; padding: .5mm 2mm;
    border-radius: 1mm; font-size: 8.5px; font-weight: 700;
    text-transform: uppercase; letter-spacing: .04em;
}
.tk-estado--aprobado  { background: #dcfce7; color: #166534; }
.tk-estado--anulado   { background: #fee2e2; color: #991b1b; }
.tk-estado--pendiente { background: #fef9c3; color: #854d0e; }

/* ── Pie ──────────────────────────────────────────── */
.tk-footer { text-align: center; margin-top: 2mm; font-size: 9px; line-height: 1.6; }

/* ── Botón ────────────────────────────────────────── */
.btn-print {
    display: block; width: 100%; padding: 7px; margin-top: 5mm;
    background: #1e293b; color: #fff; border: none;
    border-radius: 4px; font-size: 12px; cursor: pointer;
    font-family: sans-serif;
}
@media print {
    @page { size: 80mm auto; margin: 3mm 0; }
    html, body { width: 80mm; }
    .no-print { display: none !important; }
}
</style>
</head>
<body>
@php
    $pagos = $gasto->pagos->filter(fn ($p) => $p->monto > 0);
    $estadoLabel = match ($gasto->estado?->value ?? $gasto->estado) {
        'aprobado'  => 'APROBADO',
        'anulado'   => 'ANULADO',
        'pendiente' => 'PENDIENTE',
        default     => strtoupper((string) $gasto->estado),
    };
    $estadoClass = match ($gasto->estado?->value ?? $gasto->estado) {
        'aprobado'  => 'tk-estado--aprobado',
        'anulado'   => 'tk-estado--anulado',
        default     => 'tk-estado--pendiente',
    };
    $esFijo = str_starts_with($gasto->serie, 'GF');
@endphp

<div class="tk">

    {{-- ══ CABECERA EMPRESA ══ --}}
    <div class="tk-empresa">
        @if($empresa->logo)
            <img src="{{ asset('storage/'.$empresa->logo) }}" class="tk-logo" alt="Logo">
        @endif
        <div class="tk-empresa-nombre">{{ $empresa->name }}</div>
        <div class="tk-empresa-info">
            @if($empresa->ruc) RUC: {{ $empresa->ruc }}<br>@endif
            @if($empresa->direccion) {{ $empresa->direccion }}<br>@endif
            @if($empresa->telefono) TELF: {{ $empresa->telefono }}@endif
        </div>
    </div>

    <div class="sep"></div>

    {{-- ══ TIPO COMPROBANTE ══ --}}
    <div class="tk-comp">
        <div class="tk-comp-tipo">{{ $esFijo ? 'COMPROBANTE DE GASTO FIJO' : 'COMPROBANTE DE GASTO' }}</div>
        <div class="tk-comp-num">{{ $gasto->codigo }}</div>
        <div style="margin-top:1mm">
            <span class="tk-estado {{ $estadoClass }}">{{ $estadoLabel }}</span>
        </div>
    </div>

    <div class="sep"></div>

    {{-- ══ DATOS ══ --}}
    <div class="tk-datos">
        <div class="tk-datos-fila">
            <span class="tk-datos-label">FECHA:</span>
            <span>{{ $gasto->fecha?->format('d/m/Y') }}</span>
        </div>
        <div class="tk-datos-fila">
            <span class="tk-datos-label">CATEGORÍA:</span>
            <span>{{ $gasto->categoria?->getLabel() ?? ucfirst((string)$gasto->categoria) }}</span>
        </div>
        @if($gasto->gastoFijo)
        <div class="tk-datos-fila">
            <span class="tk-datos-label">GASTO FIJO:</span>
            <span>{{ $gasto->gastoFijo->nombre }}</span>
        </div>
        @endif
        @if($gasto->empleado)
        <div class="tk-datos-fila">
            <span class="tk-datos-label">EMPLEADO:</span>
            <span>{{ $gasto->empleado->name }}</span>
        </div>
        @endif
        <div class="tk-datos-fila">
            <span class="tk-datos-label">REGISTRADO POR:</span>
            <span>{{ $gasto->registradoPor?->name ?? '—' }}</span>
        </div>
        <div class="tk-datos-fila">
            <span class="tk-datos-label">REGISTRO:</span>
            <span>{{ $gasto->created_at->format('d/m/Y H:i') }}</span>
        </div>
    </div>

    <div class="sep"></div>

    {{-- ══ DESCRIPCIÓN ══ --}}
    @if($gasto->descripcion)
    <div class="tk-desc">{{ $gasto->descripcion }}</div>
    @endif

    <div class="sep"></div>

    {{-- ══ PAGOS ══ --}}
    <div class="tk-pago-bloque">
        <div class="tk-pago-titulo">Formas de pago</div>
        @foreach($pagos as $pago)
        <div class="tk-pago-fila">
            <span>{{ strtoupper($pago->metodoPago?->nombre ?? '—') }}</span>
            <span>S/ {{ fmt_precio((float) $pago->monto) }}</span>
        </div>
        @endforeach
    </div>

    <div class="tk-total-fila">
        <span>TOTAL</span>
        <span>S/ {{ fmt_precio((float) $gasto->monto) }}</span>
    </div>

    <div class="sep"></div>

    {{-- ══ PIE ══ --}}
    <div class="tk-footer">
        <div style="margin-top:4mm;padding-top:2mm;border-top:0.5px dashed #ccc;display:flex;flex-direction:column;align-items:center;gap:.8mm;">
            <img src="{{ asset('img/logotukipu.webp') }}" alt="Tukipu" style="height:5mm;object-fit:contain;opacity:.7;" onerror="this.style.display='none'">
            <span style="font-size:7px;color:#888;letter-spacing:.03em;">© {{ date('Y') }}. Tukipu — Sistema de Gestión</span>
        </div>
    </div>

    <button class="btn-print no-print" onclick="window.print()">🖨 Imprimir / Guardar PDF</button>

</div>
<script>
if (new URLSearchParams(window.location.search).get('print') === '1') {
    window.addEventListener('load', () => setTimeout(() => window.print(), 300));
}
</script>
</body>
</html>
