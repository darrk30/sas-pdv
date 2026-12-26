@if ($flayers->isNotEmpty())
<div wire:ignore
    x-data="{
        items: {{ $flayers->toJson() }},
        idx: 0,
        visible: false,
        get actual() { return this.items[this.idx] ?? null; },
        init() {
            if (!this.actual) return;
            if (sessionStorage.getItem('flayer_visto')) return;
            sessionStorage.setItem('flayer_visto', '1');
            setTimeout(() => { this.visible = true }, 1000);
        },
        cerrar() {
            this.visible = false;
            setTimeout(() => {
                this.idx++;
                if (this.actual) this.visible = true;
            }, 320);
        }
    }"
    x-show="visible && actual"
    x-transition:enter="flayer-t"
    x-transition:enter-start="flayer-t--oculto"
    x-transition:enter-end="flayer-t--visible"
    x-transition:leave="flayer-t"
    x-transition:leave-start="flayer-t--visible"
    x-transition:leave-end="flayer-t--oculto"
    class="flayer-overlay"
    @click.self="cerrar()"
    x-cloak>

    <div class="flayer-panel">

        <button class="flayer-cerrar" @click="cerrar()" aria-label="Cerrar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="18" height="18">
                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
        </button>

        @if ($flayers->count() > 1)
        <div class="flayer-puntos">
            @for ($i = 0; $i < $flayers->count(); $i++)
                <span class="flayer-punto" :class="{ 'flayer-punto--activo': idx === {{ $i }} }"></span>
            @endfor
        </div>
        @endif

        <template x-if="actual && actual.link">
            <a :href="actual.link" class="flayer-link" @click="cerrar()">
                <img :src="actual.imagen" :alt="actual.nombre" class="flayer-imagen">
            </a>
        </template>
        <template x-if="actual && !actual.link">
            <img :src="actual.imagen" :alt="actual.nombre" class="flayer-imagen">
        </template>

    </div>
</div>
@endif
