<?php

namespace App\Livewire\Tienda;

use App\Enums\EstadoPromocion;
use App\Models\Promocion;
use Illuminate\Support\Carbon;
use Livewire\Component;

class BannerFlayer extends Component
{
    public function render()
    {
        $empresa = app('tienda.empresa');
        $hoy     = Carbon::today()->toDateString();
        $diaSemana = (string) Carbon::now()->dayOfWeekIso; // 1=lun … 7=dom

        $flayers = Promocion::where('empresa_id', $empresa->id)
            ->where('estado', EstadoPromocion::Activo)
            ->whereNotNull('flayer_imagen')
            // filtros de fecha en SQL para rapidez
            ->where(fn($q) => $q->whereNull('fecha_inicio')->orWhere('fecha_inicio', '<=', $hoy))
            ->where(fn($q) => $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $hoy))
            ->get()
            // filtros que requieren PHP: días de semana y límite de usos
            ->filter(function (Promocion $p) use ($diaSemana) {
                if (! empty($p->dias_semana) && ! in_array($diaSemana, array_map('strval', $p->dias_semana))) {
                    return false;
                }
                if ($p->limite_usos !== null && $p->usos_actuales >= $p->limite_usos) {
                    return false;
                }
                return true;
            })
            ->values()
            ->map(fn(Promocion $p) => [
                'imagen' => asset('storage/' . $p->flayer_imagen),
                'link'   => $p->flayer_link,
                'nombre' => $p->nombre,
            ]);

        return view('livewire.tienda.banner-flayer', ['flayers' => $flayers]);
    }
}
