<nav class="navbar">

<div class="navbar__backdrop"
     x-data="{ activo: false }"
     @nav-dd-abierto.window="activo = true"
     @cerrar-nav-dd.window="activo = false"
     @click="activo = false; window.dispatchEvent(new CustomEvent('cerrar-nav-dd'))"
     x-show="activo"
     x-transition.opacity
     x-cloak></div>

<div class="navbar__contenido">

    {{-- ── Logo / Nombre ──────────────────────────────────────── --}}
    <a href="/" wire:navigate class="navbar__marca">
        @if ($empresaLogo)
            <img src="{{ $empresaLogo }}" alt="{{ $empresaNombre }}" class="navbar__logo">
        @else
            {{ $empresaNombre }}
        @endif
    </a>

    {{-- ── Buscador centrado ───────────────────────────────────── --}}
    <div class="navbar__busqueda" x-data="{
        q: new URLSearchParams(window.location.search).get('q') ?? '',
        _t: null,
        _tapHandler: null,
        _popHandler: null,
        _lastQ: new URLSearchParams(window.location.search).get('q') ?? '',
        lanzar() {
            const q = this.q.trim();
            if (q === this._lastQ) return;
            this._lastQ = q;
            const ev = new CustomEvent('tienda-buscar', { detail: { q }, cancelable: true });
            window.dispatchEvent(ev);
            if (!ev.defaultPrevented) {
                Livewire.navigate(q ? '/?q=' + encodeURIComponent(q) : '/');
            }
        },
        abrirTeclado(input) {
            this._tapHandler = (e) => {
                if (!e.target.closest('.navbar__busqueda')) {
                    e.preventDefault();
                    input.blur();
                }
            };
            document.addEventListener('touchstart', this._tapHandler, { passive: false });
            history.pushState({ teclado: true }, '');
            this._popHandler = () => {
                input.blur();
                window.removeEventListener('popstate', this._popHandler);
                this._popHandler = null;
            };
            window.addEventListener('popstate', this._popHandler);
        },
        cerrarTeclado() {
            if (this._tapHandler) {
                document.removeEventListener('touchstart', this._tapHandler);
                this._tapHandler = null;
            }
            if (this._popHandler) {
                window.removeEventListener('popstate', this._popHandler);
                this._popHandler = null;
            }
            if (history.state?.teclado) history.replaceState(null, '');
        }
    }">
        <div class="navbar__busqueda-campo">
            <svg class="navbar__busqueda-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
            </svg>
            <input
                x-model="q"
                @input="clearTimeout(_t); _t = setTimeout(() => lanzar(), 600)"
                @keydown.enter.prevent="clearTimeout(_t); lanzar()"
                @focus="abrirTeclado($el)"
                @blur="cerrarTeclado()"
                type="search"
                class="navbar__busqueda-input"
                placeholder="Buscar en {{ $empresaNombre }}"
            >
        </div>
    </div>

    {{-- ── Acciones derecha ────────────────────────────────────── --}}
    <div class="navbar__acciones">

        {{-- ── Corazón / Favoritos (solo si hay sesión) ──────── --}}
        @if ($cliente)
        <x-tienda.navbar-dd dd-nombre="corazon"
            x-data="{
                abierto: false,
                get count() { return $store.carrito.deseoCount; },
                abrir() { this.abierto = true; window.dispatchEvent(new CustomEvent('nav-dd-abierto', { detail: 'corazon' })); },
            }">
            <x-slot:boton>
                <button type="button" class="navbar__icono navbar__icono--deseo" title="Lista de deseos"
                        @click.stop="abierto ? abierto = false : abrir()"
                        :style="count > 0 ? 'color:#ef4444' : ''">
                    <svg viewBox="0 0 24 24"
                         :fill="count > 0 ? 'currentColor' : 'none'"
                         stroke="currentColor" stroke-width="2" class="navbar__icono-svg">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                    </svg>
                    <span class="navbar__badge navbar__badge--deseo"
                          x-show="count > 0" x-text="count"></span>
                </button>
            </x-slot:boton>

            <div class="navbar__mini-header">
                <span class="navbar__mini-title">Favoritos (<span x-text="count"></span>)</span>
            </div>
            <div class="navbar__mini-vacio" x-show="count === 0">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="28" height="28" style="color:#d1d5db"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                <span>Aún no tienes favoritos</span>
            </div>
            <div class="navbar__mini-lista" x-show="count > 0"
                 x-data="{ fmt(v) { return window.fmtPrecio ? window.fmtPrecio(v) : parseFloat(v).toFixed(2); } }">
                <template x-for="item in $store.carrito.deseoItems.slice(0, 3)" :key="item.producto_id">
                    <div class="navbar__mini-item">
                        <div class="navbar__mini-thumb">
                            <img :src="item.imagen" :alt="item.nombre" x-show="item.imagen"
                                 style="width:100%;height:100%;object-fit:contain;border-radius:8px;">
                            <svg x-show="!item.imagen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                                 width="20" height="20" style="color:#d1d5db">
                                <rect x="3" y="3" width="18" height="18" rx="1.5"/>
                                <circle cx="8.5" cy="8.5" r="1.5"/>
                                <path d="m21 15-5-5L5 21"/>
                            </svg>
                        </div>
                        <div class="navbar__mini-info">
                            <p class="navbar__mini-nombre" x-text="item.nombre"></p>
                            <p class="navbar__mini-meta" x-show="item.variante_nombre" x-text="item.variante_nombre"></p>
                        </div>
                        <div class="navbar__mini-right">
                            <span class="navbar__mini-precio" x-text="'S/ ' + fmt(item.precio ?? 0)"></span>
                        </div>
                    </div>
                </template>
            </div>
            <div class="navbar__mini-footer">
                <a href="/lista-deseos" wire:navigate class="navbar__mini-goto">
                    Ver lista de deseos →
                </a>
            </div>
        </x-tienda.navbar-dd>
        @endif

        {{-- ── Carrito ─────────────────────────────────────────── --}}
        <x-tienda.navbar-dd dd-nombre="carrito"
            x-data="{
                abierto: false,
                get items() {
                    const _ = $store.carrito.count;
                    return $store.carrito._leerLocal().slice(-3).reverse();
                },
                get total() {
                    const _ = $store.carrito.count;
                    return $store.carrito._leerLocal()
                        .reduce((s, i) => s + parseFloat(i.precio_unitario||0) * (parseInt(i.cantidad)||1), 0);
                },
                get count() { return $store.carrito.count; },
                vaciar() {
                    window.dispatchEvent(new Event('carrito-limpiar-local'));
                    window.dispatchEvent(new CustomEvent('browser:carrito-vaciar'));
                    this.abierto = false;
                },
                fmt(v) { return window.fmtPrecio ? window.fmtPrecio(v) : parseFloat(v).toFixed(2); },
                abrir() { this.abierto = true; window.dispatchEvent(new CustomEvent('nav-dd-abierto', { detail: 'carrito' })); },
            }">
            <x-slot:boton>
                <button type="button" id="navbar-carrito" class="navbar__icono navbar__icono--carrito"
                        title="Mi carrito"
                        @click.stop="abierto ? abierto = false : abrir()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="navbar__icono-svg">
                        <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                    </svg>
                    <span class="navbar__badge" x-show="count > 0" x-text="count"></span>
                </button>
            </x-slot:boton>

            <div class="navbar__mini-header">
                <span class="navbar__mini-title">Carrito (<span x-text="count"></span>)</span>
                <button type="button" class="navbar__mini-clear" @click="vaciar()">Vaciar</button>
            </div>

            <div class="navbar__mini-lista" x-show="items.length > 0">
                <template x-for="item in items" :key="(item.producto_id ?? '') + '-' + (item.variante_id ?? '') + '-' + (item.promocion_id ?? '')">
                    <div class="navbar__mini-item">
                        <div class="navbar__mini-thumb">
                            <img :src="item.imagen" :alt="item.nombre" x-show="item.imagen"
                                 style="width:100%;height:100%;object-fit:contain;border-radius:8px;">
                            <svg x-show="!item.imagen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                                 width="20" height="20" style="color:#d1d5db">
                                <rect x="3" y="3" width="18" height="18" rx="1.5"/>
                                <circle cx="8.5" cy="8.5" r="1.5"/>
                                <path d="m21 15-5-5L5 21"/>
                            </svg>
                        </div>
                        <div class="navbar__mini-info">
                            <p class="navbar__mini-nombre" x-text="item.nombre"></p>
                            <p class="navbar__mini-meta"
                               x-text="(item.variante_nombre ? item.variante_nombre + ' · ' : '') + 'x' + item.cantidad"></p>
                        </div>
                        <div class="navbar__mini-right">
                            <span class="navbar__mini-precio"
                                  x-text="'S/ ' + fmt(parseFloat(item.precio_unitario||0) * (parseInt(item.cantidad)||1))"></span>
                        </div>
                    </div>
                </template>
            </div>

            <div class="navbar__mini-vacio" x-show="count === 0">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="28" height="28" style="color:#d1d5db">
                    <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                </svg>
                <span>Tu carrito está vacío</span>
            </div>

            <div class="navbar__mini-footer" x-show="count > 0">
                <div class="navbar__mini-total">
                    <span>Subtotal (<span x-text="count"></span> prod.)</span>
                    <strong class="navbar__mini-total-precio" x-text="'S/ ' + fmt(total)"></strong>
                </div>
                <a href="/carrito" wire:navigate class="navbar__mini-goto">Ir al carrito →</a>
            </div>
        </x-tienda.navbar-dd>

        {{-- ── Usuario ──────────────────────────────────────────── --}}
        <x-tienda.navbar-dd dd-nombre="usuario" panel-clase="navbar__mini-dd--usuario"
            class="navbar__usuario-menu"
            x-data="{
                abierto: false,
                abrir() { this.abierto = true; window.dispatchEvent(new CustomEvent('nav-dd-abierto', { detail: 'usuario' })); },
            }">
            <x-slot:boton>
                <button class="navbar__icono navbar__icono--usuario" type="button"
                        aria-haspopup="true" :aria-expanded="abierto"
                        @click.stop="abierto ? abierto = false : abrir()">
                    @if ($cliente)
                        <span class="navbar__usuario-letra">{{ strtoupper(substr($cliente->nombre, 0, 1)) }}</span>
                    @else
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="navbar__icono-svg">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                    @endif
                </button>
            </x-slot:boton>

            @if ($cliente)
                <div class="ud-avatar ud-avatar--letra">
                    {{ strtoupper(substr($cliente->nombre, 0, 1)) }}
                </div>
                <p class="ud-titulo">{{ $cliente->nombre }}</p>
                @if ($cliente->email)
                    <p class="ud-sub">{{ $cliente->email }}</p>
                @endif
                <hr class="ud-sep">
                <div class="ud-links">
                    <a href="/mi-perfil" wire:navigate class="ud-link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                        </svg>
                        Mi perfil
                    </a>
                    <a href="/mis-ordenes" wire:navigate class="ud-link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                            <path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                        </svg>
                        Mis órdenes
                    </a>
                    <a href="/lista-deseos" wire:navigate class="ud-link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                        </svg>
                        Lista de deseos
                    </a>
                </div>
                <hr class="ud-sep">
                <button wire:click="logout" class="ud-link ud-link--danger">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    Cerrar sesión
                </button>
            @else
                <div class="ud-avatar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="26" height="26" style="color:#9CA3AF">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                </div>
                <p class="ud-titulo">¡Bienvenido!</p>
                <p class="ud-sub">Inicia sesión para ver tus pedidos,<br>favoritos y mucho más.</p>
                <a href="/login" wire:navigate class="ud-btn ud-btn--primario">Iniciar sesión</a>
                <a href="/registro" wire:navigate class="ud-btn ud-btn--outline">Crear cuenta gratis</a>
            @endif
        </x-tienda.navbar-dd>

    </div>

</div>
</nav>
