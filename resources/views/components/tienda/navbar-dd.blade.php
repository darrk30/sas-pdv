@props(['ddNombre', 'panelClase' => ''])

<div {{ $attributes->merge(['class' => 'navbar__dd-wrap']) }}
     @click.outside="abierto = false"
     @nav-dd-abierto.window="if ($event.detail !== '{{ $ddNombre }}') abierto = false"
     @cerrar-nav-dd.window="abierto = false">

    {{ $boton }}

    <div class="navbar__mini-dd {{ $panelClase }}" x-show="abierto" x-cloak @click.stop>
        <div class="navbar__mini-dd-inner">
            {{ $slot }}
        </div>
    </div>
</div>
