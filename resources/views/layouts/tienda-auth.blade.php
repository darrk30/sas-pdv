<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? config('app.name') }}</title>
    <meta name="robots" content="noindex, nofollow">
    @php $empresa = app('tienda.empresa'); @endphp
    @if($empresa->icono)
    <link rel="icon" href="{{ asset('storage/' . $empresa->icono) }}">
    @endif

    {{-- CSS crítico inline: evita FOUC — debe coincidir con base.css y auth.css --}}
    <style>
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
        html{-webkit-text-size-adjust:100%}
        body{margin:0;font-family:'Nunito',system-ui,-apple-system,sans-serif;color:#0F172A;background:#F8FAFC;-webkit-font-smoothing:antialiased}
        .auth-body{min-height:100vh;display:flex;flex-direction:column;background:#F8FAFC}
        .auth-main{flex:1;display:flex;flex-direction:column}
        .auth-pagina{flex:1;display:flex;align-items:center;justify-content:center;padding:2rem 1rem 3rem}
        .auth-card{width:100%;max-width:24rem;background:#fff;border:1px solid #E2E8F0;border-radius:16px;box-shadow:0 4px 24px rgba(15,23,42,.07),0 1px 4px rgba(15,23,42,.04);padding:2.25rem 2rem;position:relative;overflow:hidden}
        .auth-card--wide{max-width:30rem}
        .auth-encabezado{display:flex;justify-content:center;align-items:center;background:#1E293B;height:60px;padding:0 1.5rem}
        [x-cloak]{display:none!important}
    </style>

    @livewireStyles
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Nunito:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('tienda/css/base.css') }}?v=25">
    <link rel="stylesheet" href="{{ asset('tienda/css/auth.css') }}?v=4">
</head>
<body class="auth-body">

    <header class="auth-encabezado">
        <a href="/" wire:navigate class="auth-encabezado__logo">
            @if ($empresa->logo)
                <img src="{{ Storage::url($empresa->logo) }}"
                     alt="{{ $empresa->name }}"
                     class="auth-encabezado__img">
            @else
                <span class="auth-encabezado__nombre">{{ $empresa->name }}</span>
            @endif
        </a>
    </header>

    <main class="auth-main">
        {{ $slot }}
    </main>

    @livewireScripts
    <script>
        document.addEventListener('livewire:navigated', () => window.scrollTo(0, 0));
    </script>

</body>
</html>
