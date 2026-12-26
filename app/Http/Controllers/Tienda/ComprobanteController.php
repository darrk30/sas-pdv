<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\Orden;
use App\Services\PdfVentaService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class ComprobanteController extends Controller
{
    public function download(int $ordenId): Response
    {
        $slug    = explode('.', request()->getHost())[0];
        $empresa = Empresa::where('slug', $slug)->firstOrFail();

        $clienteId = Auth::guard('cliente')->id();

        $orden = Orden::where('empresa_id', $empresa->id)
            ->where('cliente_id', $clienteId)
            ->where('id', $ordenId)
            ->whereNotNull('venta_id')
            ->with([
                'venta.serie',
                'venta.detalles.producto.unidadMedida',
                'venta.detalles.variante.producto.unidadMedida',
                'venta.pagos.metodoPago',
                'venta.cliente',
                'venta.sesionCaja.cajero',
                'venta.orden.vendedor.roles',
            ])
            ->firstOrFail();

        $venta   = $orden->venta;
        $service = app(PdfVentaService::class);
        $pdf     = $service->generar($venta, $empresa);
        $nombre  = $service->nombreArchivo($venta);

        return $pdf->download($nombre);
    }
}
