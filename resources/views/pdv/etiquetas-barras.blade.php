<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etiquetas — Códigos de Barras</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f0f2f5;
            color: #111;
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }

        /* ── Barra de herramientas ─────────────────────────────────── */
        .toolbar {
            background: #1e3a5f;
            color: #fff;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            position: sticky;
            top: 0;
            z-index: 10;
            box-shadow: 0 2px 6px rgba(0,0,0,.3);
        }
        .toolbar-title { font-size: 15px; font-weight: bold; }
        .toolbar-count { font-size: 12px; opacity: .7; }
        .toolbar-spacer { flex: 1; }
        .btn {
            padding: 7px 18px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            border: none;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-back {
            background: rgba(255,255,255,.12);
            color: #fff;
            border: 1px solid rgba(255,255,255,.25);
        }
        .btn-back:hover { background: rgba(255,255,255,.2); }
        .btn-print { background: #22c55e; color: #fff; }
        .btn-print:hover { background: #16a34a; }

        /* ── Grid ──────────────────────────────────────────────────── */
        .container {
            padding: 16px;
            max-width: 230mm;
            margin: 0 auto;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }

        /* ── Etiqueta ───────────────────────────────────────────────── */
        .label {
            background: #fff;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            padding: 7px 8px 6px;
            display: flex;
            flex-direction: column;
            gap: 0;
            min-height: 36mm;
        }
        .label-header { margin-bottom: 5px; }
        .label-cutline { margin-bottom: 5px; }

        /* Fila superior: nombre+variante izquierda, precio derecha */
        .label-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 6px;
        }
        .label-info { flex: 1; min-width: 0; }
        .label-nombre {
            font-size: 10px;
            font-weight: bold;
            line-height: 1.25;
            text-align: left;
            word-break: break-word;
        }
        .label-variante {
            font-size: 8.5px;
            color: #6b7280;
            text-align: left;
            margin-top: 1px;
            line-height: 1.2;
        }
        .label-precio {
            font-size: 14px;
            font-weight: bold;
            color: #1e3a5f;
            white-space: nowrap;
            flex-shrink: 0;
            line-height: 1;
        }

        /* Línea de corte entre datos y barcode */
        .label-cutline {
            width: calc(100% + 16px);
            margin-left: -8px;
            border-top: 1.5px dashed #9ca3af;
            position: relative;
            flex-shrink: 0;
        }
        .label-cutline::before {
            content: '✂';
            position: absolute;
            left: 2px;
            top: -7px;
            font-size: 9px;
            color: #9ca3af;
            line-height: 1;
        }

        /* Código de barras: sin márgenes para que el SVG ocupe exactamente el ancho */
        .label-barcode { width: 100%; display: block; }

        /* Dígitos centrados bajo el código de barras */
        .label-codigo {
            width: 100%;
            text-align: center;
            font-family: 'Courier New', monospace;
            font-size: 8.5px;
            letter-spacing: 1.5px;
            color: #374151;
            margin-top: 1px;
        }

        .label-sin-codigo {
            font-size: 9px;
            color: #ef4444;
            text-align: center;
            padding: 10px 0;
        }

        /* ── Impresión ─────────────────────────────────────────────── */
        @media print {
            .toolbar { display: none !important; }
            body { background: #fff; }
            .container { padding: 6mm; max-width: 100%; }
            .grid { grid-template-columns: repeat(3, 1fr); gap: 3mm; }
            .label {
                border: 1px solid #aaa;
                border-radius: 3mm;
                padding: 3mm;
                page-break-inside: avoid;
                break-inside: avoid;
                min-height: 32mm;
            }
            .label-cutline {
                width: calc(100% + 6mm);
                margin-left: -3mm;
            }
            .label-precio { font-size: 13px; }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <span class="toolbar-title">Etiquetas de Códigos de Barras</span>
    <span class="toolbar-count">{{ count($etiquetas) }} etiqueta(s)</span>
    <span class="toolbar-spacer"></span>
    <a href="javascript:history.back()" class="btn btn-back">&#8592; Volver</a>
    <button onclick="window.print()" class="btn btn-print">&#128438; Imprimir</button>
</div>

<div class="container">
    <div class="grid">
        @foreach($etiquetas as $etiqueta)
        <div class="label">

            {{-- Fila superior: info a la izquierda, precio a la derecha --}}
            <div class="label-header">
                <div class="label-info">
                    <div class="label-nombre">{{ Str::limit($etiqueta['nombre'], 50) }}</div>
                    @if(!empty($etiqueta['variante']))
                    <div class="label-variante">{{ $etiqueta['variante'] }}</div>
                    @endif
                </div>
                <div class="label-precio">S/ {{ number_format($etiqueta['precio'], 2) }}</div>
            </div>

            {{-- Línea de corte: separa datos del producto del código de barras --}}
            <div class="label-cutline"></div>

            {{-- Código de barras --}}
            @if(!empty($etiqueta['codigo_barras']))
            <svg class="label-barcode" data-codigo="{{ $etiqueta['codigo_barras'] }}"></svg>

            <div class="label-codigo">{{ $etiqueta['codigo_barras'] }}</div>
            @else
            <div class="label-sin-codigo">
                &#9888; Sin código de barras<br>
                <small style="font-size:8px">Generar primero desde la lista</small>
            </div>
            @endif

        </div>
        @endforeach
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
document.querySelectorAll('.label-barcode').forEach(function (el) {
    var codigo = el.dataset.codigo;
    if (!codigo) return;
    try {
        JsBarcode(el, codigo, {
            format:       'CODE128',
            width:        1.3,
            height:       42,
            displayValue: false,
            lineColor:    '#000000',
            background:   '#ffffff',
            margin:       0,
        });
    } catch (e) {
        var msg = document.createElement('div');
        msg.style.cssText = 'font-size:8px;color:#ef4444;text-align:center;';
        msg.textContent   = 'Código inválido';
        el.replaceWith(msg);
    }
});
</script>
</body>
</html>
