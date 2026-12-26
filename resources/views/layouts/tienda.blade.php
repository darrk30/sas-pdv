<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="cliente-logueado" content="{{ Auth::guard('cliente')->check() ? '1' : '0' }}">
    <meta name="empresa-id" content="{{ app('tienda.empresa')->id }}">
    @php
        $empresa    = app('tienda.empresa');
        $ubicacion  = collect([$empresa->distrito, $empresa->departamento])->filter()->implode(', ');
        $seoDesc    = 'Tienda online de ' . $empresa->name . '. Compra nuestros productos fácil y rápido.' . ($ubicacion ? ' ' . $ubicacion . '.' : '');
        $seoTitle   = $title ?? ($empresa->name . ' | Tienda Online');
        $seoImage   = $empresa->logo ? asset('storage/' . $empresa->logo) : asset('favicon.ico');
        $empresaIcono = $empresa->icono;
    @endphp
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url()->current() }}">

    <meta property="og:type"        content="website">
    <meta property="og:url"         content="{{ url()->current() }}">
    <meta property="og:title"       content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:image"       content="{{ $seoImage }}">
    <meta property="og:locale"      content="es_PE">
    <meta property="og:site_name"   content="{{ $empresa->name }}">

    @if($empresaIcono)
    <link rel="icon" href="{{ asset('storage/' . $empresaIcono) }}">
    @else
    <link rel="icon" type="image/x-icon" href="{{ asset('img/iconotukipu.ico') }}">
    @endif

    {{-- ── CSS crítico inline: evita flash de contenido sin estilos ────────── --}}
    <style>
        *,*::before,*::after{box-sizing:border-box}
        html{-webkit-text-size-adjust:100%}
        body{margin:0;font-family:'Nunito','Outfit',system-ui,-apple-system,sans-serif;background:#F8FAFC;color:#0F172A;-webkit-font-smoothing:antialiased}
        .pagina{min-height:80vh}
        [x-cloak]{display:none!important}
    </style>

    {{-- ── Fuentes: preload + carga no bloqueante ─────────────────────────── --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Nunito:wght@400;500;600&display=swap">

    {{-- ── CSS global (se necesita en todas las páginas) ─────────────────── --}}
    @livewireStyles
    <link rel="stylesheet" href="{{ asset('tienda/css/base.css') }}?v=28">
    <link rel="stylesheet" href="{{ asset('tienda/css/footer.css') }}?v=9">
    <link rel="stylesheet" href="{{ asset('tienda/css/navbar.css') }}?v=19">
    <link rel="stylesheet" href="{{ asset('tienda/css/spinner.css') }}">
    <link rel="stylesheet" href="{{ asset('tienda/css/toast.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('tienda/css/carrito.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('tienda/css/modal-variante.css') }}?v=9">
    <link rel="stylesheet" href="{{ asset('tienda/css/flayer.css') }}?v=2">

    {{-- ── CSS específico de cada página (via @push desde las vistas) ─────── --}}
    @stack('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
</head>

<body>

    @if ($esModoPreview ?? false)
        <div style="
            background:#92400e;
            color:#fef3c7;
            text-align:center;
            padding:.55rem 1rem;
            font-size:.8125rem;
            font-weight:600;
            letter-spacing:.01em;
            display:flex;
            align-items:center;
            justify-content:center;
            gap:.5rem;
            position:sticky;
            top:0;
            z-index:9999;
        ">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 width="15" height="15" style="flex-shrink:0">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>
            Vista previa — el catálogo está desactivado para los clientes
        </div>
    @endif

    <livewire:tienda.partials.navbar />

    <main class="pagina">
        {{ $slot }}
    </main>

    <x-tienda.footer />

    <x-tienda.modal-variante />
    <x-tienda.toast />
    {{-- Sincroniza carrito/deseos entre Alpine (localStorage) y DB (Livewire) --}}
    <livewire:tienda.partials.carrito-store />

    @livewireScripts

    {{-- ── JS global: carrito store, fly-to-cart ──────────────────────────── --}}
    <script src="{{ asset('tienda/js/app.js') }}?v=3" data-navigate-once></script>
    {{-- Modal de variantes (necesario en cualquier página con tarjetas de producto) --}}
    <script src="{{ asset('tienda/js/modal-variante.js') }}?v=5" data-navigate-once></script>
    {{-- Componentes Alpine cargados globalmente para que estén en el registry antes de wire:navigate --}}
    <script src="{{ asset('tienda/js/producto-detalle.js') }}?v=8" data-navigate-once></script>
    <script src="{{ asset('tienda/js/lista-deseos.js') }}?v=3" data-navigate-once></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js" data-navigate-once></script>

    {{-- ── JS específico de cada página ───────────────────────────────────── --}}
    @stack('scripts')

    <script data-navigate-once>
        window.fmtPrecio = function(v) {
            var s = parseFloat(v).toFixed(4).replace(/0+$/, '');
            var dot = s.indexOf('.');
            if (dot === -1) { s += '.00'; }
            else if (s.length - dot - 1 < 2) { s = s.padEnd(dot + 3, '0'); }
            return s;
        };
        document.addEventListener('livewire:navigated', () => window.scrollTo(0, 0));
        window.addEventListener('scroll-top', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    </script>

</body>

</html>
