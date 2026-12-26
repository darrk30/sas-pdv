<?php

namespace App\Livewire\Tienda\Partials;

use App\Models\Carrito;
use App\Models\CarritoItem;
use App\Models\ListaDeseo;
use App\Models\Promocion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\On;
use Livewire\Component;

class CarritoStore extends Component
{
    public int $empresaId = 0;

    public function mount(): void
    {
        // Solo se ejecuta en la carga inicial (con TiendaEmpresa middleware activo)
        $this->empresaId = app('tienda.empresa')->id;

        if (Auth::guard('cliente')->check()) {
            $userId = Auth::guard('cliente')->id();

            $carrito = Carrito::where('empresa_id', $this->empresaId)
                ->where('user_id', $userId)
                ->first();

            if ($carrito) {
                // Sincroniza localStorage con los ítems reales de DB (para que stockRestante sea correcto)
                $this->dispatch('carrito-actualizar-local', items: $this->getDbItems($carrito));
            }

            // Estado inicial de lista de deseos
            $deseoItems = ListaDeseo::where('empresa_id', $this->empresaId)
                ->where('user_id', $userId)
                ->whereNotNull('producto_id')
                ->with([
                    'producto:id,nombre,logo,precio_venta,precio_con_descuento,porcentaje_descuento',
                    'variante:id,producto_id',
                    'variante.valores.valor:id,nombre,valor',
                ])
                ->latest()
                ->get(['id', 'producto_id', 'variante_id']);

            $deseos = $deseoItems
                ->pluck('producto_id')
                ->unique()
                ->mapWithKeys(fn($id) => [$id => true])
                ->toArray();

            if ($deseos) {
                $this->dispatch('deseos-cargados', deseos: $deseos);
            }

            $this->dispatch('deseo-count-actualizado', count: $deseoItems->count());

            $deseoDetalle = $deseoItems->take(5)->map(fn($d) => [
                'producto_id'    => $d->producto_id,
                'nombre'         => $d->producto?->nombre,
                'imagen'         => $d->producto?->logo ? Storage::url($d->producto->logo) : null,
                'variante_nombre'=> $d->variante?->valores->map(fn($pav) => $pav->valor?->nombre ?? $pav->valor?->valor)->filter()->join(' / ') ?: null,
                'precio'         => ($d->producto?->porcentaje_descuento > 0 && $d->producto?->precio_con_descuento)
                                        ? (float) $d->producto->precio_con_descuento
                                        : (float) ($d->producto?->precio_venta ?? 0),
            ])->values()->toArray();

            $this->dispatch('deseos-items-cargados', items: $deseoDetalle);
        }
    }

    #[On('browser:carrito-agregar')]
    public function agregarItem(array $item): void
    {
        if (! Auth::guard('cliente')->check()) return;

        $carrito = Carrito::firstOrCreate([
            'empresa_id' => $this->empresaId,
            'user_id'    => Auth::guard('cliente')->id(),
        ]);

        $cantidad = (int) ($item['cantidad'] ?? 1);

        if (! empty($item['promocion_id'])) {
            $promo = Promocion::with([
                'detalles.producto.inventario',
                'detalles.variante.producto',
                'detalles.variante.inventario',
            ])->find($item['promocion_id']);

            if (! $promo || ! $promo->estaVigente()) {
                $this->dispatch('toast', mensaje: 'Esta promoción ya no está disponible.', tipo: 'error');
                return;
            }

            $stock         = $promo->stockPredictivo();
            $itemExistente = $this->buscarItem($carrito, $item);
            $totalCantidad = $cantidad + ($itemExistente?->cantidad ?? 0);

            if ($stock !== null && $stock < $totalCantidad) {
                $msg = $stock <= 0
                    ? 'Sin stock disponible para esta promoción.'
                    : "Solo quedan {$stock} unidades disponibles para esta promoción.";
                $this->dispatch('toast', mensaje: $msg, tipo: 'error');
                return;
            }
        }

        $existing = $this->buscarItem($carrito, $item);

        try {
            if ($existing) {
                $existing->increment('cantidad', $cantidad);
            } else {
                $carrito->items()->create([
                    'promocion_id'    => $item['promocion_id']   ?? null,
                    'producto_id'     => $item['producto_id']    ?? null,
                    'variante_id'     => $item['variante_id']    ?? null,
                    'cantidad'        => $cantidad,
                    'precio_unitario' => (float) ($item['precio_unitario'] ?? 0),
                ]);
            }
        } catch (\Exception) {
            // Producto/variante ya no existe — ignorar
        }

        // Repone localStorage con estado actual de DB para mantener stockRestante correcto
        $this->dispatch('carrito-actualizar-local', items: $this->getDbItems($carrito));
    }

    #[On('browser:carrito-sincronizar')]
    public function sincronizarItems(array $items): void
    {
        if (! Auth::guard('cliente')->check()) return;

        $carrito = Carrito::firstOrCreate([
            'empresa_id' => $this->empresaId,
            'user_id'    => Auth::guard('cliente')->id(),
        ]);

        foreach ($items as $item) {
            $existing = $this->buscarItem($carrito, $item);

            try {
                if ($existing) {
                    if (($item['cantidad'] ?? 1) > $existing->cantidad) {
                        $existing->update(['cantidad' => $item['cantidad']]);
                    }
                } else {
                    $carrito->items()->create([
                        'promocion_id'    => $item['promocion_id']   ?? null,
                        'producto_id'     => $item['producto_id']    ?? null,
                        'variante_id'     => $item['variante_id']    ?? null,
                        'cantidad'        => (int) ($item['cantidad'] ?? 1),
                        'precio_unitario' => (float) ($item['precio_unitario'] ?? 0),
                    ]);
                }
            } catch (\Exception) {
                // Producto/promoción ya no existe — omitir este ítem
            }
        }

        // Reemplaza localStorage con el estado exacto de DB (en vez de borrarlo)
        // así stockRestante sigue siendo correcto al navegar entre páginas
        $this->dispatch('carrito-actualizar-local', items: $this->getDbItems($carrito));
    }

    #[On('browser:carrito-vaciar')]
    public function vaciar(): void
    {
        if (! Auth::guard('cliente')->check()) return;

        $carrito = Carrito::where('empresa_id', $this->empresaId)
            ->where('user_id', Auth::guard('cliente')->id())
            ->first();

        $carrito?->items()->delete();
    }

    #[On('browser:carrito-recargar')]
    public function recargar(): void
    {
        if (! Auth::guard('cliente')->check()) return;

        $userId  = Auth::guard('cliente')->id();
        $carrito = Carrito::where('empresa_id', $this->empresaId)
            ->where('user_id', $userId)->first();

        if ($carrito) {
            $this->dispatch('carrito-actualizar-local', items: $this->getDbItems($carrito));
        }
    }

    #[On('browser:lista-deseos-agregar')]
    public function agregarDeseo(int $productoId, ?int $varianteId = null, int $cantidad = 1): void
    {
        if (! Auth::guard('cliente')->check()) return;

        $userId = Auth::guard('cliente')->id();

        $item = ListaDeseo::where('empresa_id', $this->empresaId)
            ->where('user_id', $userId)
            ->where('producto_id', $productoId)
            ->where(fn($q) => is_null($varianteId) ? $q->whereNull('variante_id') : $q->where('variante_id', $varianteId))
            ->first();

        if ($item) {
            $item->increment('cantidad', $cantidad);
        } else {
            ListaDeseo::create([
                'empresa_id'  => $this->empresaId,
                'user_id'     => $userId,
                'producto_id' => $productoId,
                'variante_id' => $varianteId,
                'cantidad'    => $cantidad,
            ]);
        }

        $count = ListaDeseo::where('empresa_id', $this->empresaId)
            ->where('user_id', $userId)
            ->whereNotNull('producto_id')
            ->count();

        $producto = \App\Models\Producto::select('id', 'nombre', 'logo', 'precio_venta', 'precio_con_descuento', 'porcentaje_descuento')->find($productoId);
        $varianteNombre = null;
        if ($varianteId) {
            $variante = \App\Models\Variante::with('valores.valor:id,nombre,valor')->find($varianteId);
            $varianteNombre = $variante?->valores->map(fn($pav) => $pav->valor?->nombre ?? $pav->valor?->valor)->filter()->join(' / ') ?: null;
        }
        $this->dispatch('lista-deseos-actualizada', productoId: $productoId, enDeseos: true);
        $this->dispatch('deseo-count-actualizado', count: $count);
        $this->dispatch('deseo-item-agregado', item: [
            'producto_id'    => $productoId,
            'nombre'         => $producto?->nombre,
            'imagen'         => $producto?->logo ? Storage::url($producto->logo) : null,
            'variante_nombre'=> $varianteNombre,
            'precio'         => ($producto?->porcentaje_descuento > 0 && $producto?->precio_con_descuento)
                                    ? (float) $producto->precio_con_descuento
                                    : (float) ($producto?->precio_venta ?? 0),
        ]);
        $this->dispatch('toast', mensaje: 'Agregado a tu lista de deseos', tipo: 'success');
    }

    private function buscarItem(Carrito $carrito, array $item): ?CarritoItem
    {
        $q = $carrito->items();

        if (! empty($item['promocion_id'])) {
            return $q->where('promocion_id', $item['promocion_id'])->first();
        }

        $q->whereNull('promocion_id')->where('producto_id', $item['producto_id'] ?? null);

        empty($item['variante_id'])
            ? $q->whereNull('variante_id')
            : $q->where('variante_id', $item['variante_id']);

        return $q->first();
    }

    /** Devuelve los ítems de DB en el formato que usa localStorage / stockRestante. */
    private function getDbItems(Carrito $carrito): array
    {
        return $carrito->items()
            ->with([
                'promocion:id,nombre,imagen',
                'producto:id,nombre,logo',
                'variante:id,imagen,producto_id',
                'variante.producto:id,nombre,logo',
                'variante.valores.valor:id,nombre,valor',
            ])
            ->get(['id', 'producto_id', 'variante_id', 'promocion_id', 'cantidad', 'precio_unitario'])
            ->map(fn(CarritoItem $i) => [
                'producto_id'    => $i->producto_id,
                'variante_id'    => $i->variante_id,
                'promocion_id'   => $i->promocion_id,
                'cantidad'       => (int) $i->cantidad,
                'precio_unitario'=> (float) $i->precio_unitario,
                'nombre'         => $i->promocion?->nombre
                                    ?? $i->producto?->nombre
                                    ?? $i->variante?->producto?->nombre,
                'variante_nombre'=> $i->variante?->valores->map(fn($pav) => $pav->valor?->nombre ?? $pav->valor?->valor)->filter()->join(' / ') ?: null,
                'imagen'         => $i->promocion?->imagen
                                    ? Storage::url($i->promocion->imagen)
                                    : ($i->producto?->logo
                                        ? Storage::url($i->producto->logo)
                                        : ($i->variante?->imagen
                                            ? Storage::url($i->variante->imagen)
                                            : ($i->variante?->producto?->logo
                                                ? Storage::url($i->variante->producto->logo)
                                                : null))),
            ])
            ->values()
            ->toArray();
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.tienda.partials.carrito-store');
    }
}
