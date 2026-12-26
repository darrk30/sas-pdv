// ── Alpine store: carrito ─────────────────────────────────────────────────────
document.addEventListener('alpine:init', () => {
    Alpine.store('carrito', {
        count: 0,
        deseoCount: 0,
        empresaId: parseInt(document.querySelector('meta[name="empresa-id"]')?.content ?? 0),
        deseos: {},
        deseoItems: [],

        _estaLogueado() {
            return document.querySelector('meta[name="cliente-logueado"]')?.content === '1';
        },

        init() {
            this._cargarLocal();

            if (this._estaLogueado()) {
                const items = this._leerLocal();
                if (items.length) {
                    window.dispatchEvent(new CustomEvent('browser:carrito-sincronizar', { detail: { items } }));
                }
            }

            window.addEventListener('carrito-count-actualizado', (e) => { this.count = e.detail.count; });
            window.addEventListener('carrito-limpiar-local', () => { localStorage.removeItem(this._clave()); this.count = 0; });
            window.addEventListener('carrito-actualizar-local', (e) => { this._guardarLocal(e.detail.items ?? []); });
            window.addEventListener('carrito-guest-actualizado', (e) => { this._guardarLocal(e.detail.items ?? []); });
            window.addEventListener('deseos-cargados', (e) => { this.deseos = { ...this.deseos, ...e.detail.deseos }; });
            window.addEventListener('lista-deseos-actualizada', (e) => { this.deseos[e.detail.productoId] = e.detail.enDeseos; });
            window.addEventListener('deseo-count-actualizado', (e) => { this.deseoCount = e.detail.count; });
            window.addEventListener('deseos-items-cargados', (e) => { this.deseoItems = e.detail.items ?? []; });
            window.addEventListener('deseo-item-agregado', (e) => {
                const item = e.detail.item;
                this.deseoItems = [item, ...this.deseoItems.filter(i => i.producto_id !== item.producto_id)].slice(0, 5);
            });
        },

        _clave()      { return `carrito_${this.empresaId}`; },
        _leerLocal()  { return JSON.parse(localStorage.getItem(this._clave()) || '[]'); },

        _guardarLocal(items) {
            localStorage.setItem(this._clave(), JSON.stringify(items));
            this.count = items.reduce((s, i) => s + (parseInt(i.cantidad) || 1), 0);
        },

        _cargarLocal() {
            const items = this._leerLocal();
            this.count = items.reduce((s, i) => s + (parseInt(i.cantidad) || 1), 0);
        },

        agregar(item) {
            const items     = this._leerLocal();
            const promoId   = item.promocion_id ?? null;
            const productoId= item.producto_id ?? null;
            const varianteId= item.variante_id ?? null;

            const idx = items.findIndex(i => {
                if (promoId !== null) return (i.promocion_id ?? null) === promoId;
                return (i.promocion_id ?? null) === null &&
                    (i.producto_id ?? null) === productoId &&
                    (i.variante_id ?? null) === varianteId;
            });

            const qty = parseInt(item.cantidad) || 1;
            if (idx !== -1) { items[idx].cantidad = (items[idx].cantidad || 1) + qty; }
            else            { items.push({ ...item, cantidad: qty }); }
            this._guardarLocal(items);

            if (this._estaLogueado()) {
                window.dispatchEvent(new CustomEvent('browser:carrito-agregar', { detail: { item } }));
            }

            window.dispatchEvent(new CustomEvent('toast', {
                detail: { mensaje: `"${item.nombre ?? 'Producto'}" agregado al carrito`, tipo: 'success' }
            }));
        },

        agregarDeseo(productoId, varianteId = null, cantidad = 1) {
            if (!this._estaLogueado()) { window.location.href = '/login'; return; }
            window.dispatchEvent(new CustomEvent('browser:lista-deseos-agregar', { detail: { productoId, varianteId, cantidad } }));
        },

        enDeseos(productoId) { return this.deseos[productoId] ?? false; },
    });
});

// Re-sincronizar localStorage → DB tras navegación SPA (wire:navigate)
document.addEventListener('livewire:navigated', () => {
    const store = Alpine.store('carrito');
    if (store && store._estaLogueado()) {
        const items = store._leerLocal();
        if (items.length) {
            // Hay ítems en localStorage → sincronizar con DB
            window.dispatchEvent(new CustomEvent('browser:carrito-sincronizar', { detail: { items } }));
        } else {
            // localStorage vacío pero cliente logueado (ej: recién hizo login) → recargar desde DB
            window.dispatchEvent(new CustomEvent('browser:carrito-recargar'));
        }
    }
});

// ── Animación fly-to-cart ─────────────────────────────────────────────────────
(function() {
    if (document.getElementById('fly-cart-styles')) return;
    const s = document.createElement('style');
    s.id = 'fly-cart-styles';
    s.textContent = '@keyframes badgeBump{0%,100%{transform:scale(1)}40%{transform:scale(1.9)}70%{transform:scale(.8)}}';
    document.head.appendChild(s);
})();

window.flyAlCarrito = function(origen) {
    const destino = document.getElementById('navbar-carrito');
    if (!origen || !destino) return;

    // Buscar la imagen real: si es img usarla, sino buscar img dentro de la tarjeta
    let imgEl = origen;
    if (imgEl.tagName !== 'IMG') {
        const tarjeta = imgEl.closest('.tarjeta, .tarjeta-promo');
        imgEl = tarjeta ? tarjeta.querySelector('.tarjeta__imagen img, .tarjeta-promo__imagen img') : null;
    }

    const o = imgEl ? imgEl.getBoundingClientRect() : origen.getBoundingClientRect();
    const d = destino.getBoundingClientRect();

    const dot = document.createElement('div');
    Object.assign(dot.style, {
        position: 'fixed',
        zIndex: '9999',
        top:  (o.top  + o.height / 2 - 24) + 'px',
        left: (o.left + o.width  / 2 - 24) + 'px',
        width: '48px', height: '48px',
        borderRadius: '12px',
        pointerEvents: 'none',
        overflow: 'hidden',
        boxShadow: '0 6px 20px rgba(0,0,0,.22)',
        border: '2px solid rgba(255,255,255,.6)',
        background: '#E8E6E1',
        transition: 'none',
    });

    if (imgEl && imgEl.src) {
        const img = document.createElement('img');
        img.src = imgEl.src;
        Object.assign(img.style, { width: '100%', height: '100%', objectFit: 'cover' });
        dot.appendChild(img);
    }
    document.body.appendChild(dot);

    const tx = (d.left + d.width  / 2) - (o.left + o.width  / 2);
    const ty = (d.top  + d.height / 2) - (o.top  + o.height / 2);

    requestAnimationFrame(() => requestAnimationFrame(() => {
        dot.style.transition = 'transform .6s cubic-bezier(.4,0,.6,1), opacity .6s cubic-bezier(.4,0,.6,1), width .6s, height .6s, border-radius .6s';
        dot.style.transform = `translate(${tx}px, ${ty}px) scale(.2)`;
        dot.style.opacity = '0';
    }));

    setTimeout(() => {
        dot.remove();
        // Bump del badge del carrito
        const badge = destino.querySelector('.navbar__badge');
        if (badge) {
            badge.style.animation = 'none';
            void badge.offsetWidth;
            badge.style.animation = 'badgeBump .4s cubic-bezier(.2,1,.3,1)';
        }
    }, 580);
};
