<?php

use App\Enums\EstadoGeneral;
use App\Http\Controllers\Pdv\ArqueoCajaController;
use App\Http\Controllers\Pdv\AjusteExcelController;
use App\Http\Controllers\Pdv\ClienteExcelController;
use App\Http\Controllers\Pdv\ProductoExcelController;
use App\Http\Controllers\Pdv\ProveedorExcelController;
use App\Http\Controllers\Pdv\PushSubscriptionController;
use App\Http\Controllers\Pdv\TicketDespachoController;
use App\Http\Controllers\Pdv\TicketMembreteController;
use App\Http\Controllers\Pdv\TicketVentaController;
use App\Http\Controllers\Tienda\CarritoController;
use App\Http\Controllers\Tienda\ComprobanteController;
use App\Http\Middleware\TiendaEmpresa;
use App\Livewire\Tienda\ProductoDetalle;
use App\Livewire\Tienda\PromoDetalle;
use App\Models\Plan;
use App\Models\Nota;
use App\Models\ResumenSunat;
use App\Models\Venta;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// ── Registro público de nuevas empresas ──────────────────────────────────────
Route::livewire('/registrarse', 'registro.registro-publico')
    ->name('registro.publico')
    ->middleware('throttle:20,1');

Route::get('/terminos-y-condiciones', function () {
    $config = [
        'nombre'   => \App\Models\AppSetting::get('nombre',   config('app.name')),
        'telefono' => \App\Models\AppSetting::get('telefono'),
        'logo'     => \App\Models\AppSetting::get('logo'),
    ];
    return view('terminos', compact('config'));
})->name('terminos');

// ── Ticket compartido via WhatsApp (firmado, sin login) ──────────────────────
Route::get('/ticket/venta/{id}/compartir', [TicketVentaController::class, 'compartir'])
    ->name('pdv.ticket.venta.compartir')
    ->middleware('signed')
    ->where('id', '[0-9]+');

// ── Rutas PDV autenticadas (descargas, tickets) ───────────────────────────────
Route::middleware(['auth'])->group(function () {
    Route::get('/plantillas/productos/{tipo}', [ProductoExcelController::class, 'descargar'])
        ->name('productos.plantilla')
        ->where('tipo', 'nuevos|actualizar|precios');

    Route::get('/plantillas/clientes', [ClienteExcelController::class, 'descargar'])
        ->name('clientes.plantilla');

    Route::get('/plantillas/proveedores', [ProveedorExcelController::class, 'descargar'])
        ->name('proveedores.plantilla');

    Route::get('/plantillas/ajuste-stock', [AjusteExcelController::class, 'descargar'])
        ->name('ajustes.plantilla');

    Route::get('/ticket/venta/{id}', [TicketVentaController::class, 'show'])
        ->name('pdv.ticket.venta')
        ->where('id', '[0-9]+');

    Route::get('/ticket/venta/{id}/pdf', [TicketVentaController::class, 'pdf'])
        ->name('pdv.ticket.venta.pdf')
        ->where('id', '[0-9]+');

    Route::get('/ticket/gasto/{id}', function (int $id) {
        $slug    = explode('.', request()->getHost())[0];
        $empresa = \App\Models\Empresa::where('slug', $slug)->firstOrFail();
        $gasto   = \App\Models\Gasto::where('empresa_id', $empresa->id)
            ->where('id', $id)
            ->with(['pagos.metodoPago', 'registradoPor', 'empleado', 'gastoFijo'])
            ->firstOrFail();
        return view('pdv.ticket-gasto', compact('gasto', 'empresa'));
    })->name('pdv.ticket.gasto')->where('id', '[0-9]+');

    Route::get('/ticket/despacho/{id}', [TicketDespachoController::class, 'show'])
        ->name('pdv.ticket.despacho')
        ->where('id', '[0-9]+');

    Route::get('/ticket/membrete/{id}', [TicketMembreteController::class, 'show'])
        ->name('pdv.ticket.membrete')
        ->where('id', '[0-9]+');

    Route::get('/ticket/comanda/{ordenId}', function (int $ordenId) {
        $user  = auth()->user();
        $orden = \App\Models\Orden::with(['detalles', 'mesa.piso'])->find($ordenId);
        abort_unless($orden && $user && $user->empresas()->where('empresas.id', $orden->empresa_id)->exists(), 403);

        $areaNombre     = request('area_nombre', 'COCINA');
        $nuevosJson     = request('nuevos');
        $canceladosJson = request('cancelados');
        $notasJson      = request('notas');
        $esParcial      = (bool) request('parcial', false);
        $mesa           = request('mesa') ?? ($orden->mesa?->nombre ?? '—');
        $cajero         = request('cajero') ?? $user->name;
        $rol            = request('rol', '');
        $numero         = request('numero', '');
        $descripcion    = request('descripcion', '');

        if ($nuevosJson !== null || $canceladosJson !== null || $notasJson !== null) {
            $nuevos    = $nuevosJson     ? json_decode($nuevosJson,     true) ?? [] : [];
            $cancelados = $canceladosJson ? json_decode($canceladosJson, true) ?? [] : [];
            $notas     = $notasJson      ? json_decode($notasJson,      true) ?? [] : [];
        } else {
            $nuevos = $orden->detalles->map(fn ($d) => [
                'cant'   => (int) $d->cantidad,
                'nombre' => $d->descripcion ?? '—',
                'nota'   => $d->notas_item ?? '',
            ])->toArray();
            $cancelados = [];
            $notas      = [];
        }

        return view('pdv.ticket-comanda-pdf', [
            'itemsParaImprimir' => ['nuevos' => $nuevos, 'cancelados' => $cancelados, 'notas' => $notas],
            'esParcial'         => $esParcial,
            'areaNombre'        => $areaNombre,
            'cajeroNombre'      => $cajero,
            'rolCajero'         => $rol,
            'numeroPedido'      => $numero,
            'mesaNombre'        => $mesa,
            'pisoNombre'        => $orden->mesa?->piso?->nombre ?? '',
            'descripcion'       => $descripcion,
        ]);
    })->name('pdv.ticket.comanda')->where('ordenId', '[0-9]+');

    Route::get('/ticket/precuenta/{ordenId}', function (int $ordenId) {
        $user  = auth()->user();
        $orden = \App\Models\Orden::with(['detalles.producto', 'mesa.piso', 'empresa'])->find($ordenId);
        abort_unless($orden && $user && $user->empresas()->where('empresas.id', $orden->empresa_id)->exists(), 403);

        return view('pdv.ticket-precuenta-pdf', [
            'orden'        => $orden,
            'cajeroNombre' => $user->name,
            'empresa'      => $orden->empresa,
        ]);
    })->name('pdv.ticket.precuenta')->where('ordenId', '[0-9]+');

    Route::get('/arqueo-caja/{id}', [ArqueoCajaController::class, 'pdf'])
        ->name('pdv.arqueo-caja.pdf')
        ->where('id', '[0-9]+');

    Route::post('/push/subscribe',   [PushSubscriptionController::class, 'subscribe'])->name('push.subscribe');
    Route::post('/push/unsubscribe', [PushSubscriptionController::class, 'unsubscribe'])->name('push.unsubscribe');

    Route::get('/etiquetas-barras', function () {
        $user      = auth()->user();
        $empresaId = (int) request('empresa_id');
        $rawIds    = request('ids', '');
        $ids       = array_values(array_filter(array_map('intval', explode(',', $rawIds))));

        abort_unless($user && $user->empresas()->where('empresas.id', $empresaId)->exists(), 403);
        abort_unless(! empty($ids), 400);

        $productos = \App\Models\Producto::with(['variantesActivas.valores.valor'])
            ->where('empresa_id', $empresaId)
            ->whereIn('id', $ids)
            ->orderBy('nombre')
            ->get();

        $etiquetas = [];
        foreach ($productos as $producto) {
            $variantes = $producto->variantesActivas;
            if ($variantes->isNotEmpty()) {
                foreach ($variantes as $variante) {
                    $etiquetas[] = [
                        'nombre'        => $producto->nombre,
                        'variante'      => $variante->valores->map(fn ($pav) => $pav->valor?->nombre)->filter()->implode(' - '),
                        'precio'        => (float) $variante->precio_final,
                        'codigo_barras' => $variante->codigo_barras ?? '',
                    ];
                }
            } else {
                $precio = $producto->es_oferta && (float) $producto->precio_con_descuento > 0
                    ? (float) $producto->precio_con_descuento
                    : (float) $producto->precio_venta;
                $etiquetas[] = [
                    'nombre'        => $producto->nombre,
                    'variante'      => null,
                    'precio'        => $precio,
                    'codigo_barras' => $producto->codigo_barras ?? '',
                ];
            }
        }

        return view('pdv.etiquetas-barras', compact('etiquetas'));
    })->name('pdv.etiquetas.barras');

    Route::get('/fe/comprobante/{venta}/{tipo}', function (Venta $venta, string $tipo) {
        $user = auth()->user();
        abort_unless($user && $user->empresas()->where('empresas.id', $venta->empresa_id)->exists(), 403);

        $venta->loadMissing('serie');
        $serie = $venta->serie?->serie ?? 'DOC';
        $num   = str_pad((string) $venta->correlativo, 8, '0', STR_PAD_LEFT);

        if ($tipo === 'xml' && $venta->path_xml && Storage::disk('local')->exists($venta->path_xml)) {
            return Storage::disk('local')->download($venta->path_xml, "{$serie}-{$num}.xml", ['Content-Type' => 'application/xml']);
        }
        if ($tipo === 'cdr' && $venta->path_cdr_zip && Storage::disk('local')->exists($venta->path_cdr_zip)) {
            return Storage::disk('local')->download($venta->path_cdr_zip, "{$serie}-{$num}-CDR.zip", ['Content-Type' => 'application/zip']);
        }

        abort(404, 'Archivo no disponible.');
    })->name('fe.comprobante.download')->where('tipo', 'xml|cdr');

    Route::get('/fe/nota/{nota}/{tipo}', function (Nota $nota, string $tipo) {
        $user = auth()->user();
        abort_unless($user && $user->empresas()->where('empresas.id', $nota->empresa_id)->exists(), 403);

        $nota->loadMissing('serie');
        $num = ($nota->serie?->serie ?? 'NC') . '-' . str_pad((string) $nota->correlativo, 8, '0', STR_PAD_LEFT);

        if ($tipo === 'xml' && $nota->path_xml && Storage::disk('local')->exists($nota->path_xml)) {
            return Storage::disk('local')->download($nota->path_xml, "{$num}.xml", ['Content-Type' => 'application/xml']);
        }
        if ($tipo === 'cdr' && $nota->path_cdr_zip && Storage::disk('local')->exists($nota->path_cdr_zip)) {
            return Storage::disk('local')->download($nota->path_cdr_zip, "{$num}-CDR.zip", ['Content-Type' => 'application/zip']);
        }

        abort(404, 'Archivo no disponible.');
    })->name('fe.nota.download')->where('tipo', 'xml|cdr');

    Route::get('/fe/resumen/{resumen}/{tipo}', function (ResumenSunat $resumen, string $tipo) {
        $user = auth()->user();
        abort_unless($user && $user->empresas()->where('empresas.id', $resumen->empresa_id)->exists(), 403);

        if ($tipo === 'xml' && $resumen->path_xml && Storage::disk('local')->exists($resumen->path_xml)) {
            return Storage::disk('local')->download($resumen->path_xml, $resumen->correlativo . '.xml', ['Content-Type' => 'application/xml']);
        }
        if ($tipo === 'cdr' && $resumen->path_cdr_zip && Storage::disk('local')->exists($resumen->path_cdr_zip)) {
            return Storage::disk('local')->download($resumen->path_cdr_zip, $resumen->correlativo . '-CDR.zip', ['Content-Type' => 'application/zip']);
        }

        abort(404, 'Archivo no disponible.');
    })->name('fe.resumen.download')->where('tipo', 'xml|cdr');
});

Route::get('/cuenta-suspendida', fn() => view('suspendido'))->name('suspendido');

// ── Dominio principal (sas-pdv.test) ─────────────────────────────────────────
Route::domain(config('app.domain'))->group(function () {
    Route::get('/', function () {
        $planes = Plan::where('estado', EstadoGeneral::Activo)->orderBy('precio')->get();
        return view('landing', compact('planes'));
    })->name('landing');

    Route::get('/sitemap.xml', function () {
        return response()->view('sitemap', [], 200)
            ->header('Content-Type', 'application/xml; charset=utf-8');
    })->name('sitemap');

    Route::get('/robots.txt', function () {
        return response()->view('robots', [], 200)
            ->header('Content-Type', 'text/plain');
    })->name('robots');
});

// ── Tienda web — empresa resuelta desde el subdominio ──────────────────────
Route::middleware([TiendaEmpresa::class])->group(function () {
    Route::livewire('/',         'tienda.catalogo')->name('tienda.catalogo');
    Route::livewire('/login',    'tienda.auth.login')->name('tienda.login');
    Route::livewire('/registro', 'tienda.auth.registro')->name('tienda.registro');
    Route::livewire('/carrito',  'tienda.carrito')->name('tienda.carrito');

    Route::livewire('/lista-deseos', 'tienda.lista-deseos')->name('tienda.deseos');

    // ── Carrito y lista de deseos (requieren login) ───────────────
    Route::middleware('auth:cliente')->group(function () {
        Route::post('/carrito/agregar',      [CarritoController::class, 'agregar']);
        Route::post('/carrito/sincronizar',  [CarritoController::class, 'sincronizar']);
        Route::post('/lista-deseos/toggle',  [CarritoController::class, 'toggleDeseo']);
    });

    Route::livewire('/mis-ordenes', 'tienda.mis-ordenes')->name('tienda.ordenes')->middleware('auth:cliente');
    Route::get('/mis-ordenes/{orden}/comprobante', [ComprobanteController::class, 'download'])
        ->name('tienda.comprobante')
        ->middleware('auth:cliente');
    Route::livewire('/mi-perfil', 'tienda.editar-perfil')->name('tienda.perfil')->middleware('auth:cliente');

    Route::get('/producto/{id}', ProductoDetalle::class)->name('tienda.producto');
    Route::get('/promo/{id}',    PromoDetalle::class)->name('tienda.promo');
    // Route::livewire('/checkout',      'tienda.checkout')->name('tienda.checkout')->middleware('auth:cliente');
});
