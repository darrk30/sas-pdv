@props(['producto'])

@php
    // ── Colores ──────────────────────────────────────────────────
    $colores = $producto->atributos
        ->filter(fn($pa) => strtolower($pa->atributo?->tipo ?? '') === 'color')
        ->flatMap(fn($pa) => $pa->valores)
        ->filter(fn($v) => !empty($v->valor))
        ->unique('id')
        ->values();

    $tieneExtraColor = $colores->some(fn($v) => (float)($v->pivot->precio_adicional ?? 0) > 0);

    // "desde" si cualquier atributo (no solo color) tiene precio adicional
    $tieneExtra = $producto->atributos
        ->flatMap(fn($pa) => $pa->valores)
        ->some(fn($v) => (float)($v->pivot->precio_adicional ?? 0) > 0);

    // ── Descuento ─────────────────────────────────────────────────
    $tieneDescuento = ($producto->porcentaje_descuento ?? 0) > 0 && $producto->precio_con_descuento;
    $precioFinal    = $tieneDescuento ? (float)$producto->precio_con_descuento : (float)$producto->precio_venta;
    $pct            = (float)($producto->porcentaje_descuento ?? 0);
    $pctFormateado  = rtrim(rtrim(number_format($pct, 2), '0'), '.');

    // ── Imágenes swiper: logo + galería ───────────────────────────
    $imagenes = collect();
    if ($producto->logo) {
        $imagenes->push(Storage::url($producto->logo));
    }
    $galeria = $producto->galeriaProductos ?? collect();
    foreach ($galeria as $g) {
        if ($g->imagen_path) {
            $imagenes->push(Storage::url($g->imagen_path));
        }
    }

    // Fallback: si no hay logo ni galería, usar imagen de la primera variante que tenga
    $variantesParaImg = $producto->variantes ?? collect();
    if ($imagenes->isEmpty()) {
        foreach ($variantesParaImg as $var) {
            if ($var->imagen) { $imagenes->push(Storage::url($var->imagen)); break; }
        }
    }

    // Índice en $imagenes donde empieza la galería (para el hover).
    // Solo útil si hay logo Y al menos una imagen de galería.
    $indiceGaleria = ($producto->logo && $galeria->isNotEmpty()) ? 1 : null;

    // ── Mapa valor_id → imagen (desde ProductoAtributoValor.imagen) ──
    $colorImagenMap = [];
    foreach ($producto->atributos as $pa) {
        foreach ($pa->valores as $valor) {
            $img = $valor->pivot->imagen ?? null;
            if ($img && ! isset($colorImagenMap[$valor->id])) {
                $colorImagenMap[$valor->id] = Storage::url($img);
            }
        }
    }

    // ── Datos para modal de variantes ─────────────────────────────
    $variantesActivas = $producto->variantes ?? collect();
    $tieneVariantes   = $variantesActivas->isNotEmpty();

    // ── Disponibilidad / stock ─────────────────────────────────────
    $productoAgotado = false;
    $stockDisp = null;
    if ($producto->control_de_stock && ! $producto->venta_sin_stock) {
        if ($tieneVariantes) {
            if ($producto->comparte_stock) {
                $stockDisp = max(0, (float) ($producto->inventario?->stock_reserva ?? 0));
                $productoAgotado = $stockDisp <= 0;
            } else {
                $stockDisp = $variantesActivas->sum(fn($v) => max(0, (float)($v->inventario?->stock_reserva ?? 0)));
                $productoAgotado = $variantesActivas->every(fn($v) => (float)($v->inventario?->stock_reserva ?? 0) <= 0);
            }
        } else {
            $stockDisp = max(0, (float)($producto->inventario?->stock_reserva ?? 0));
            $productoAgotado = $stockDisp <= 0;
        }
    }

    $atributosModal = $producto->atributos->map(fn($pa) => [
        'id'     => $pa->atributo_id,
        'nombre' => $pa->atributo?->nombre ?? '',
        'tipo'   => strtolower($pa->atributo?->tipo ?? ''),
        'valores' => $pa->valores->map(fn($v) => [
            'id'               => $v->id,
            'label'            => $v->nombre ?? $v->valor ?? '',
            'valor'            => $v->valor ?? '',
            'precio_adicional' => (float)($v->pivot->precio_adicional ?? 0),
            'imagen'           => ($v->pivot->imagen ?? null) ? Storage::url($v->pivot->imagen) : null,
        ])->values()->all(),
    ])->filter(fn($a) => $a['id'] && !empty($a['valores']))->values()->all();

    $poolStock = $producto->comparte_stock ? (float) ($producto->inventario?->stock_reserva ?? 0) : null;
    $variantesModal = $variantesActivas->map(function($var) use ($producto, $poolStock) {
        if ($producto->control_de_stock && ! $producto->venta_sin_stock) {
            $stockVar = $producto->comparte_stock
                ? ($var->factor() > 0 ? (int) floor($poolStock / $var->factor()) : 0)
                : (float)($var->inventario?->stock_reserva ?? 0);
        } else {
            $stockVar = null;
        }
        return [
            'id'            => $var->id,
            'codigo'        => $var->codigo ?? null,
            'imagen'        => $var->imagen ? Storage::url($var->imagen) : null,
            'valores_ids'   => $var->valores->pluck('valor_id')->sort()->values()->all(),
            'sin_stock'     => $producto->control_de_stock && ! $producto->venta_sin_stock && ($stockVar ?? 0) <= 0,
            'stock_reserva' => $stockVar,
            'precio_final'  => (float) $var->precio_final,
        ];
    })->values()->all();
@endphp

<div {{ $attributes->merge(['class' => 'tarjeta']) }}
     @click="if (!girado && !$event.target.closest('button,.tarjeta__color,.tarjeta__imagen')) Livewire.navigate('/producto/{{ $producto->id }}')"
     @click.outside="girado = false"
     @cerrar-flip-tarjeta.window="girado = false"
     :class="{ 'tarjeta--girada': girado }"
     x-data="{
         imagenes:      @js($imagenes->values()->all()),
         indiceGaleria: @js($indiceGaleria),
         colorImagenes: @js($colorImagenMap),
         indice:   0,
         colorSel: null,
         imgColor: null,
         hovering: false,
         girado: false,
         tieneVariantes: @js($tieneVariantes),
         agotado: @js($productoAgotado),
         stockInicial: @js($stockDisp),
         get stockRestante() {
             if (this.stockInicial === null) return null;
             const _ = Alpine.store('carrito').count;
             const items = Alpine.store('carrito')._leerLocal();
             const pid = this.modalProducto.id;
             const esVariante = this.tieneVariantes;
             const enCarrito = items
                 .filter(i => i.producto_id == pid && !i.promocion_id)
                 .reduce((s, i) => s + (parseInt(i.cantidad) || 1), 0);
             const enPromos = items
                 .filter(i => i.promocion_id && Array.isArray(i.componentes))
                 .reduce((s, i) => {
                     const promoQty = parseInt(i.cantidad) || 1;
                     const consumed = i.componentes
                         .filter(c => c.producto_id == pid && (esVariante || !c.variante_id))
                         .reduce((cs, c) => cs + (parseFloat(c.cantidad) || 1), 0);
                     return s + promoQty * consumed;
                 }, 0);
             return Math.max(0, this.stockInicial - enCarrito - enPromos);
         },
         modalProducto: @js([
             'id'             => $producto->id,
             'nombre'         => $producto->nombre,
             'descripcion'    => $producto->descripcion ?: null,
             'imagen'         => $imagenes->first(),
             'precioBase'     => $precioFinal,
             'comparteStock'  => (bool) $producto->comparte_stock,
             'codigo_interno' => $producto->codigo_interno,
             'atributos'      => $atributosModal,
             'variantes'      => $variantesModal,
             'stock_reserva'  => !$tieneVariantes && $producto->control_de_stock && !$producto->venta_sin_stock
                                 ? (float)($producto->inventario?->stock_reserva ?? 0)
                                 : null,
         ]),
         get imgActual() {
             return this.imgColor ?? this.imagenes[this.indice] ?? null;
         },
         entrar() {
             this.hovering = true;
             if (!this.imgColor && this.indiceGaleria !== null) {
                 this.indice = this.indiceGaleria;
             }
         },
         salir() {
             this.hovering = false;
             if (!this.imgColor) this.indice = 0;
         },
         clickColor(id) {
             if (this.colorSel === id) {
                 this.colorSel = null;
                 this.imgColor = null;
             } else {
                 this.colorSel = id;
                 this.imgColor = this.colorImagenes[id] ?? null;
             }
         },
         siguiente() {
             if (this.indice < this.imagenes.length - 1) this.indice++;
         },
         anterior() {
             if (this.indice > 0) this.indice--;
         },
         touchX: 0,
         touchY: 0,
         touchDx: 0,
         arrastrandoImg: false,
         _dirGesto: null,
         tocarInicio(e) {
             if (this.imgColor || this.imagenes.length <= 1) return;
             this.touchX = e.touches[0].clientX;
             this.touchY = e.touches[0].clientY;
             this.touchDx = 0;
             this.arrastrandoImg = false;
             this._dirGesto = null;
         },
         tocarMover(e) {
             if (this._dirGesto === 'v') return;
             const dx = e.touches[0].clientX - this.touchX;
             const dy = e.touches[0].clientY - this.touchY;
             if (this._dirGesto === null) {
                 if (Math.abs(dx) < 6 && Math.abs(dy) < 6) return;
                 this._dirGesto = Math.abs(dy) > Math.abs(dx) ? 'v' : 'h';
                 if (this._dirGesto === 'h') this.arrastrandoImg = true;
                 else return;
             }
             if (dx > 0 && this.indice === 0) { this.touchDx = 0; return; }
             if (dx < 0 && this.indice === this.imagenes.length - 1) { this.touchDx = 0; return; }
             this.touchDx = dx;
         },
         tocarFin(e) {
             if (this._dirGesto !== 'h') {
                 this._dirGesto = null; this.touchDx = 0; this.arrastrandoImg = false; return;
             }
             const dx = e.changedTouches[0].clientX - this.touchX;
             this.arrastrandoImg = false;
             this.touchDx = 0;
             this._dirGesto = null;
             if (Math.abs(dx) > 40) { if (dx < 0) this.siguiente(); else this.anterior(); }
         },
         agregarOModal(el) {
             if (this.tieneVariantes) {
                 window.dispatchEvent(new CustomEvent('abrir-modal-variante', { detail: this.modalProducto }));
             } else {
                 const sr = this.modalProducto.stock_reserva;
                 if (sr !== null && sr !== undefined) {
                     const items = Alpine.store('carrito')._leerLocal();
                     const pid = this.modalProducto.id;
                     const enCarrito = items
                         .filter(i => i.producto_id == pid && !i.variante_id && !i.promocion_id)
                         .reduce((s, i) => s + (parseInt(i.cantidad) || 1), 0);
                     const enPromos = items
                         .filter(i => i.promocion_id && Array.isArray(i.componentes))
                         .reduce((s, i) => {
                             const promoQty = parseInt(i.cantidad) || 1;
                             const comp = i.componentes.find(c => c.producto_id == pid && !c.variante_id);
                             return s + (comp ? promoQty * (parseFloat(comp.cantidad) || 1) : 0);
                         }, 0);
                     if (enCarrito + enPromos >= sr) {
                         window.dispatchEvent(new CustomEvent('toast', {
                             detail: { mensaje: 'No hay más unidades disponibles.', tipo: 'error' }
                         }));
                         return;
                     }
                 }
                 flyAlCarrito(el);
                 Alpine.store('carrito').agregar({
                     promocion_id:    null,
                     producto_id:     this.modalProducto.id,
                     variante_id:     null,
                     variante_nombre: null,
                     nombre:          this.modalProducto.nombre,
                     imagen:          this.modalProducto.imagen,
                     precio_unitario: this.modalProducto.precioBase,
                     cantidad:        1,
                     codigo_interno:  this.modalProducto.codigo_interno ?? null,
                 });
             }
         },
         agregarODeseo(el) {
             window.dispatchEvent(new CustomEvent('abrir-modal-variante', { detail: this.modalProducto }));
         }
     }"
     @mouseenter="if (!girado) entrar()"
     @mouseleave="salir()">

    <div class="tarjeta__inner">
    <div class="tarjeta__frente">

    {{-- Etiqueta ribbon (posición absoluta en esquina superior izq) --}}
    <x-tienda.etiqueta-producto :etiqueta="$producto->etiqueta" />

    {{-- ── Imagen ──────────────────────────────────────────────── --}}
    <div class="tarjeta__imagen"
         @touchstart.passive="tocarInicio($event)"
         @touchmove.passive="tocarMover($event)"
         @touchend.passive="tocarFin($event)"
         @click.stop="if (!$event.target.closest('button')) { window.dispatchEvent(new CustomEvent('cerrar-flip-tarjeta')); girado = true; }">

        @if ($imagenes->isNotEmpty())
            {{-- Tira deslizable --}}
            <div class="tarjeta__tira"
                 x-show="!imgColor"
                 :style="`transform:translateX(calc(-${indice*100}% + ${touchDx}px));transition:${arrastrandoImg?'none':'transform .3s cubic-bezier(.25,1,.5,1)'}`">
                <template x-for="img in imagenes" :key="img">
                    <img :src="img"
                         class="tarjeta__img"
                         :class="{ 'tarjeta__img--agotado': agotado || stockRestante === 0 }"
                         alt="{{ $producto->nombre }}"
                         loading="lazy">
                </template>
            </div>
            {{-- Overlay imagen de color --}}
            <img x-show="imgColor"
                 :src="imgColor || ''"
                 class="tarjeta__img tarjeta__img--color"
                 :class="{ 'tarjeta__img--agotado': agotado || stockRestante === 0 }"
                 alt="{{ $producto->nombre }}"
                 loading="lazy">
        @else
            <div class="tarjeta__sin-imagen">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" class="tarjeta__sin-imagen-svg">
                    <rect x="3" y="3" width="18" height="18" rx="1.5"/>
                    <circle cx="8.5" cy="8.5" r="1.5"/>
                    <path d="m21 15-5-5L5 21"/>
                </svg>
            </div>
        @endif

        {{-- Flechas swiper --}}
        <div class="tarjeta__nav" x-show="hovering && !girado && imagenes.length > 1 && !imgColor">
            <button type="button" class="tarjeta__nav-btn" @click.prevent.stop="anterior()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13">
                    <path d="M15 18l-6-6 6-6"/>
                </svg>
            </button>
            <button type="button" class="tarjeta__nav-btn" @click.prevent.stop="siguiente()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13">
                    <path d="M9 18l6-6-6-6"/>
                </svg>
            </button>
        </div>

        {{-- Puntos --}}
        <div class="tarjeta__dots" x-show="hovering && !girado && imagenes.length > 1 && !imgColor">
            <template x-for="(_, i) in imagenes" :key="i">
                <button
                    type="button"
                    class="tarjeta__dot"
                    :class="{ 'tarjeta__dot--activo': i === indice }"
                    @click.prevent.stop="indice = i"
                ></button>
            </template>
        </div>

        {{-- ── Botones de acción ──────────────────────────────── --}}
        <div class="tarjeta__acciones">

            <button
                type="button"
                class="tarjeta__btn-carrito"
                :class="{ 'tarjeta__btn-carrito--agotado': agotado || stockRestante === 0 }"
                :disabled="agotado || stockRestante === 0"
                :title="(agotado || stockRestante === 0) ? 'Sin stock' : (tieneVariantes ? 'Seleccionar opciones' : 'Agregar al carrito')"
                @click.prevent.stop="if (!agotado && stockRestante !== 0) agregarOModal($el)"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                    <circle cx="9"  cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                </svg>
                <span x-text="(agotado || stockRestante === 0) ? 'Sin stock' : (tieneVariantes ? 'Ver opciones' : 'Agregar')"></span>
            </button>

            @auth('cliente')
            <button
                type="button"
                class="tarjeta__btn-deseo"
                :disabled="agotado"
                title="Agregar a lista de deseos"
                :class="{ 'tarjeta__btn-deseo--activo': !agotado && $store.carrito.enDeseos({{ $producto->id }}) }"
                @click.prevent.stop="if (!agotado) agregarODeseo($el)"
            >
                <svg viewBox="0 0 24 24"
                     :fill="!agotado && $store.carrito.enDeseos({{ $producto->id }}) ? 'currentColor' : 'none'"
                     stroke="currentColor" stroke-width="2" width="16" height="16">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                </svg>
            </button>
            @endauth

        </div>
    </div>

    {{-- ── Info ────────────────────────────────────────────────── --}}
    <div class="tarjeta__cuerpo">

        @if ($producto->marca)
            <span class="tarjeta__marca">{{ $producto->marca->nombre }}</span>
        @endif

        <h3 class="tarjeta__nombre">{{ $producto->nombre }}</h3>

        @if (!empty($producto->descripcion))
            <p class="tarjeta__desc">{{ strip_tags($producto->descripcion) }}</p>
        @endif

        @if ($colores->isNotEmpty())
        <div class="tarjeta__colores">
            @foreach ($colores->take(7) as $color)
                <span
                    class="tarjeta__color"
                    :class="{ 'tarjeta__color--sel': colorSel === {{ $color->id }} }"
                    style="background-color: {{ $color->valor }}"
                    title="{{ $color->nombre }}"
                    @click.prevent.stop="clickColor({{ $color->id }})"
                ></span>
            @endforeach
            @if ($colores->count() > 7)
                <span class="tarjeta__color-mas">+{{ $colores->count() - 7 }}</span>
            @endif
        </div>
        @endif

        {{-- Precios --}}
        <div class="tarjeta__precio-wrap">
            <div class="tarjeta__precio-fila">
                <span class="tarjeta__precio">
                    @if ($tieneExtra)desde @endif
                    S/ {{ fmt_precio($precioFinal) }}
                </span>
                @if ($tieneDescuento && $pct > 0)
                    <span class="tarjeta__badge-oferta">-{{ $pctFormateado }}%</span>
                @endif
            </div>
            @if ($tieneDescuento)
                <span class="tarjeta__precio-original">S/ {{ fmt_precio($producto->precio_venta) }}</span>
            @endif
        </div>

        {{-- Stock disponible --}}
        <div class="tarjeta__stock"
             :class="{
                 'tarjeta__stock--agotado': @js($producto->control_de_stock && !$producto->venta_sin_stock) && (agotado || stockRestante === 0),
                 'tarjeta__stock--bajo':   @js($producto->control_de_stock && !$producto->venta_sin_stock) && !agotado && stockRestante !== null && stockRestante > 0 && stockRestante <= 5
             }">
            @if ($producto->control_de_stock && !$producto->venta_sin_stock)
            <span x-text="(agotado || stockRestante === 0)
                ? 'Sin stock'
                : (stockRestante <= 5
                    ? 'Últimas ' + stockRestante + ' unidades'
                    : stockRestante + ' disponibles')"></span>
            @endif
            <span class="tarjeta__flip-icono" title="Ver descripción"
                  @click.stop="window.dispatchEvent(new CustomEvent('cerrar-flip-tarjeta')); girado = true">↻</span>
        </div>

        {{-- Botón móvil (sin hover no se ve el overlay) --}}
        <button
            type="button"
            class="tarjeta__btn-carrito tarjeta__btn-carrito--movil"
            :class="{ 'tarjeta__btn-carrito--agotado': agotado || stockRestante === 0 }"
            :disabled="agotado || stockRestante === 0"
            @click.prevent.stop="if (!agotado && stockRestante !== 0) agregarOModal($el)"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15" style="flex-shrink:0">
                <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
            </svg>
            <span x-text="(agotado || stockRestante === 0) ? 'Sin stock' : (tieneVariantes ? 'Ver opciones' : 'Agregar')"></span>
        </button>

    </div>{{-- /.tarjeta__cuerpo --}}
    </div>{{-- /.tarjeta__frente --}}

    {{-- ── Reverso (descripción + acción) ────────────────────── --}}
    <div class="tarjeta__reverso" @click.stop>
        <div class="tarjeta__reverso-cuerpo">
            @if ($producto->marca)
                <span class="tarjeta__marca">{{ $producto->marca->nombre }}</span>
            @endif
            <h3 class="tarjeta__reverso-nombre">{{ $producto->nombre }}</h3>
            <p class="tarjeta__reverso-desc">
                @if (!empty($producto->descripcion))
                    {{ strip_tags($producto->descripcion) }}
                @else
                    Sin descripción disponible.
                @endif
            </p>
            <div class="tarjeta__reverso-precio">
                @if ($tieneExtra)desde @endif
                S/&nbsp;{{ fmt_precio($precioFinal) }}
                @if ($tieneDescuento && $pct > 0)
                    <span class="tarjeta__badge-oferta">-{{ $pctFormateado }}%</span>
                @endif
            </div>
        </div>
        <div class="tarjeta__reverso-acciones">
            <button type="button" class="tarjeta__reverso-cerrar"
                    @click.stop="girado = false" title="Cerrar">✕</button>
            <button type="button"
                class="tarjeta__reverso-agregar"
                :class="{ 'tarjeta__btn-carrito--agotado': agotado || stockRestante === 0 }"
                :disabled="agotado || stockRestante === 0"
                @click.stop="if (!agotado && stockRestante !== 0) { agregarOModal($el); girado = false; }">
                <span x-text="(agotado || stockRestante === 0) ? 'Sin stock' : (tieneVariantes ? 'Ver opciones' : 'Agregar al carrito')"></span>
            </button>
        </div>
    </div>{{-- /.tarjeta__reverso --}}

    </div>{{-- /.tarjeta__inner --}}
</div>
