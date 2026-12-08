<?php

namespace App\Filament\Pdv\Pages;

use App\Enums\EstadoVenta;
use App\Models\User;
use App\Models\Venta;
use App\Jobs\GenerarReporteJob;
use App\Models\ReporteDescarga;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use App\Filament\Pdv\Concerns\HasFullWidthPage;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class ReporteGananciasPage extends Page implements HasTable
{
    use InteractsWithTable;
    use HasFullWidthPage;

    protected string $view = 'filament.pdv.pages.reporte-ganancias';
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-trending-up';
    protected static ?string $navigationLabel = 'Ganancias por Venta';
    protected static string|UnitEnum|null $navigationGroup = 'Reportes';
    protected static ?int $navigationSort = 3;
    protected static ?string $title = 'Ganancias por Venta';

    public function getHeading(): string { return static::$title ?? ''; }

    protected function getHeaderWidgets(): array
    {
        return [\App\Filament\Pdv\Widgets\ReporteGananciasStatsWidget::class];
    }

    public function getWidgetData(): array
    {
        return [
            'statsData'  => $this->getResumen(),
            'sparksData' => $this->getSparklines(),
        ];
    }

    public static function canAccess(): bool { return Filament::getTenant()->tieneModulo('reporte_ganancias') && (auth()->user()?->can('caja.reporte_ganancias') ?? false); }

    // ── Query base ────────────────────────────────────────────────────────────

    private function baseQuery(): Builder
    {
        $desde    = $this->tableFilters['desde']['desde'] ?? null;
        $hasta    = $this->tableFilters['hasta']['hasta'] ?? null;
        $vendedor = $this->tableFilters['vendedor']['vendedor'] ?? null;

        $q = Venta::where('empresa_id', Filament::getTenant()->id)
            ->where('estado', EstadoVenta::Completada->value);

        if (! empty($desde))    { $q->where('created_at', '>=', $desde); }
        if (! empty($hasta))    { $q->where('created_at', '<=', $hasta); }
        if (! empty($vendedor)) { $q->where('vendedor_id', $vendedor); }

        return $q;
    }

    // ── KPIs del encabezado ───────────────────────────────────────────────────

    public function getResumen(): array
    {
        $row = (clone $this->baseQuery())
            ->selectRaw("
                COUNT(*)                                                                                                                                          AS cantidad,
                COALESCE(SUM(total), 0)                                                                                                                           AS ingresos_brutos,
                COALESCE(SUM(total - igv), 0)                                                                                                                     AS ventas_netas,
                COALESCE(SUM(costo_total), 0)                                                                                                                     AS costo_total,
                COALESCE(SUM(CASE WHEN estado_pago IN ('pendiente','parcial') THEN saldo_pendiente ELSE 0 END), 0)                                                AS credito_pendiente,
                COALESCE(SUM(CASE WHEN estado_pago IN ('pendiente','parcial') THEN (total - igv - costo_total) * saldo_pendiente / NULLIF(total,0) ELSE 0 END), 0) AS utilidad_en_riesgo
            ")
            ->first();

        $cantidad          = (int)   $row->cantidad;
        $ingresosBrutos    = (float) $row->ingresos_brutos;
        $ventasNetas       = (float) $row->ventas_netas;
        $costoTotal        = (float) $row->costo_total;
        $creditoPendiente  = (float) $row->credito_pendiente;
        $utilidadEnRiesgo  = (float) $row->utilidad_en_riesgo;
        $utilidadBruta     = $ventasNetas - $costoTotal;
        $utilidadRealizada = $utilidadBruta - $utilidadEnRiesgo;
        $margenPct         = $ventasNetas > 0
            ? round($utilidadRealizada / $ventasNetas * 100, 1)
            : 0.0;

        return compact(
            'cantidad', 'ingresosBrutos', 'ventasNetas', 'costoTotal',
            'utilidadBruta', 'utilidadRealizada', 'creditoPendiente', 'utilidadEnRiesgo',
            'margenPct'
        );
    }

    public function getSparklines(): array
    {
        $q = DB::table('ventas as v')
            ->where('v.empresa_id', Filament::getTenant()->id)
            ->where('v.estado', EstadoVenta::Completada->value)
            ->whereDate('v.created_at', '>=', today()->subDays(6)->toDateString());
        $vendedor = $this->tableFilters['vendedor']['vendedor'] ?? null;
        if (!empty($vendedor)) {
            $q->where('v.vendedor_id', $vendedor);
        }
        $rows = $q->selectRaw("DATE(v.created_at) as dia, COALESCE(SUM(v.total),0) as ingresos, COALESCE(SUM(v.total-v.igv-v.costo_total),0) as utilidad")
            ->groupBy('dia')->orderBy('dia')->get()->keyBy('dia');
        $ing = []; $utl = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = today()->subDays($i)->toDateString(); $r = $rows->get($d);
            $ing[] = (float) ($r?->ingresos  ?? 0);
            $utl[] = (float) ($r?->utilidad  ?? 0);
        }
        return ['ingresos' => $ing, 'utilidad' => $utl];
    }

    // ── Helpers de utilidad por fila ──────────────────────────────────────────

    private static function calcularUtilidad(Venta $v): array
    {
        $ventaNeta     = (float) $v->total - (float) $v->igv;  // descuenta IGV si aplica
        $costo         = (float) $v->costo_total;
        $utilidadTotal = $ventaNeta - $costo;
        $total         = (float) $v->total;
        $estadoPago    = $v->estado_pago ?? 'pagado';

        if ($estadoPago === 'pagado' || $total <= 0) {
            return [
                'cobrada' => $utilidadTotal,
                'riesgo'  => 0.0,
                'total'   => $utilidadTotal,
                'neta'    => $ventaNeta,
            ];
        }

        // Proporcional: sólo la parte cobrada genera utilidad realizada
        $pctCobrado      = (float) $v->monto_pagado / $total;
        $utilidadCobrada = $utilidadTotal * $pctCobrado;
        $utilidadRiesgo  = $utilidadTotal - $utilidadCobrada;

        return [
            'cobrada' => $utilidadCobrada,
            'riesgo'  => $utilidadRiesgo,
            'total'   => $utilidadTotal,
            'neta'    => $ventaNeta,
        ];
    }

    // ── Exportación ───────────────────────────────────────────────────────────

    private function accionesExportacion(): array
    {
        return [
            Action::make('descargarExcel')
                ->label('Excel')
                ->icon('heroicon-o-table-cells')
                ->color('success')
                ->action(fn() => $this->despacharReporte('excel')),
            Action::make('descargarPdf')
                ->label('PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('danger')
                ->action(fn() => $this->despacharReporte('pdf')),
        ];
    }

    private const UMBRAL_COLA_EXCEL = 1000;
    private const UMBRAL_COLA_PDF   = 1000;

    private function despacharReporte(string $tipo): mixed
    {
        $umbral = $tipo === 'pdf' ? self::UMBRAL_COLA_PDF : self::UMBRAL_COLA_EXCEL;
        $count  = $this->baseQuery()->count();

        if ($count <= $umbral) {
            $ventas = $this->baseQuery()
                ->with(['serie', 'vendedor:id,name'])
                ->get();

            $service = app(\App\Services\ReporteGananciasExportService::class);

            return $tipo === 'pdf'
                ? $service->generarPdf($ventas, $this->getFiltrosInfo(), $this->getColumnasVisibles(), $this->getResumen(), Filament::getTenant())
                : $service->generarExcel($ventas, $this->getFiltrosInfo(), $this->getColumnasVisibles(), $this->getResumen(), Filament::getTenant());
        }

        $reporte = ReporteDescarga::create([
            'empresa_id' => Filament::getTenant()->id,
            'user_id'    => auth()->id(),
            'tipo'       => $tipo,
            'reporte'    => 'ganancias',
            'estado'     => 'pendiente',
            'filtros'    => [
                'desde'            => $this->tableFilters['desde']['desde'] ?? null,
                'hasta'            => $this->tableFilters['hasta']['hasta'] ?? null,
                'vendedor'         => $this->tableFilters['vendedor']['vendedor'] ?? null,
                'filtrosInfo'      => $this->getFiltrosInfo(),
                'columnasVisibles' => $this->getColumnasVisibles(),
                'resumen'          => $this->getResumen(),
            ],
        ]);

        GenerarReporteJob::dispatch($reporte->id);

        \Filament\Notifications\Notification::make()
            ->title('Reporte en proceso')
            ->body("Son {$count} registros, se genera en segundo plano. Recibirás una notificación cuando esté listo.")
            ->info()
            ->actions([
                Action::make('ver_descargas')
                    ->label('Ver descargas')
                    ->url(ReporteDescargasPage::getUrl(panel: 'pdv', tenant: Filament::getTenant()))
                    ->button(),
            ])
            ->send();

        return null;
    }

    private function getFiltrosInfo(): array
    {
        $info = [];
        $desde    = $this->tableFilters['desde']['desde'] ?? null;
        $hasta    = $this->tableFilters['hasta']['hasta'] ?? null;
        $vendedor = $this->tableFilters['vendedor']['vendedor'] ?? null;
        if (! empty($desde))    { $info['Desde']   = \Illuminate\Support\Carbon::parse($desde)->format('d/m/Y H:i'); }
        if (! empty($hasta))    { $info['Hasta']   = \Illuminate\Support\Carbon::parse($hasta)->format('d/m/Y H:i'); }
        if (! empty($vendedor)) { $info['Vendedor'] = User::find($vendedor)?->name ?? $vendedor; }
        return $info;
    }

    private function getColumnasVisibles(): array
    {
        if (! property_exists($this, 'tableColumns')) {
            return [];
        }
        $visible = [];
        foreach ($this->tableColumns as $item) {
            if (($item['type'] ?? '') === 'column' && ($item['isToggled'] ?? false)) {
                $visible[] = $item['name'];
            }
            if (($item['type'] ?? '') === 'group') {
                foreach ($item['columns'] ?? [] as $col) {
                    if ($col['isToggled'] ?? false) {
                        $visible[] = $col['name'];
                    }
                }
            }
        }
        return $visible;
    }

    // ── Tabla Filament ────────────────────────────────────────────────────────

    public function table(Table $table): Table
    {
        return $table
            ->query(fn(): Builder => (clone $this->baseQuery())
                ->with(['serie', 'vendedor:id,name', 'pagos.metodoPago'])
                ->selectRaw('ventas.*')
            )
            ->defaultSort('created_at', 'desc')
            ->toolbarActions($this->accionesExportacion())
            ->filters([
                Filter::make('desde')
                    ->form([
                        DateTimePicker::make('desde')
                            ->label('Desde')
                            ->displayFormat('d/m/Y H:i')
                            ->format('Y-m-d H:i:s')
                            ->seconds(false),
                    ])
                    ->indicateUsing(fn (array $data): ?string =>
                        ($data['desde'] ?? null) ? 'Desde: ' . \Carbon\Carbon::parse($data['desde'])->format('d/m/Y H:i') : null
                    ),

                Filter::make('hasta')
                    ->form([
                        DateTimePicker::make('hasta')
                            ->label('Hasta')
                            ->displayFormat('d/m/Y H:i')
                            ->format('Y-m-d H:i:s')
                            ->seconds(false),
                    ])
                    ->indicateUsing(fn (array $data): ?string =>
                        ($data['hasta'] ?? null) ? 'Hasta: ' . \Carbon\Carbon::parse($data['hasta'])->format('d/m/Y H:i') : null
                    ),

                Filter::make('vendedor')
                    ->form([
                        Select::make('vendedor')
                            ->label('Vendedor')
                            ->placeholder('Todos los vendedores')
                            ->options(fn() => User::whereHas('empresas', fn($q) => $q->where('empresa_id', Filament::getTenant()->id))
                                ->orderBy('name')->pluck('name', 'id')->toArray())
                            ->native(false)
                            ->searchable(),
                    ])
                    ->indicateUsing(fn (array $data): ?string =>
                        ($data['vendedor'] ?? null) ? 'Vendedor: ' . (User::find($data['vendedor'])?->name ?? $data['vendedor']) : null
                    ),
            ])
            ->columns([

                TextColumn::make('comprobante')
                    ->label('Comprobante')
                    ->state(fn (Venta $r): string => ($r->serie?->serie ?? '---') . '-' . str_pad((string) $r->correlativo, 8, '0', STR_PAD_LEFT))
                    ->description(fn (Venta $r): ?string => (float) $r->saldo_pendiente > 0
                        ? '⚠ Saldo: S/ ' . fmt_precio((float) $r->saldo_pendiente)
                        : null)
                    ->weight('medium')
                    ->searchable(false)
                    ->sortable(false)
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('cliente_nombre')
                    ->label('Cliente')
                    ->description(fn (Venta $r): string => $r->vendedor?->name ?? '—')
                    ->searchable(false)
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('estado_pago')
                    ->label('Pago')
                    ->state(fn (Venta $r): string => match ($r->estado_pago ?? 'pagado') {
                        'pendiente' => 'Crédito',
                        'parcial'   => 'Parcial · S/ ' . fmt_precio((float) $r->monto_pagado) . ' pag.',
                        default     => 'Contado',
                    })
                    ->badge()
                    ->color(fn (Venta $r): string => match ($r->estado_pago ?? 'pagado') {
                        'pendiente' => 'warning',
                        'parcial'   => 'info',
                        default     => 'success',
                    })
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('total')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => $state !== null ? 'S/ ' . fmt_precio((float) $state) : null)
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('venta_neta')
                    ->label('Venta neta')
                    ->state(fn (Venta $r): string => 'S/ ' . fmt_precio((float) $r->total - (float) $r->igv))
                    ->description(fn (Venta $r): ?string => (float) $r->igv > 0
                        ? 'IGV: S/ ' . fmt_precio((float) $r->igv)
                        : null)
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('costo_total')
                    ->label('Costo')
                    ->formatStateUsing(fn ($state) => $state !== null ? 'S/ ' . fmt_precio((float) $state) : null)
                    ->alignEnd()
                    ->color('danger')
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('utilidad')
                    ->label('Utilidad')
                    ->state(function (Venta $r): string {
                        $u = self::calcularUtilidad($r);
                        return ($u['cobrada'] >= 0 ? '' : '- ') . 'S/ ' . fmt_precio(abs($u['cobrada']));
                    })
                    ->description(function (Venta $r): ?string {
                        $u = self::calcularUtilidad($r);
                        return $u['riesgo'] > 0
                            ? 'riesgo: S/ ' . fmt_precio($u['riesgo'])
                            : null;
                    })
                    ->color(fn (Venta $r): string => self::calcularUtilidad($r)['cobrada'] >= 0 ? 'success' : 'danger')
                    ->alignEnd()
                    ->weight('semibold')
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('saldo_pendiente')
                    ->label('Saldo pendiente')
                    ->formatStateUsing(fn ($state) => $state !== null ? 'S/ ' . fmt_precio((float) $state) : null)
                    ->alignEnd()
                    ->color('warning')
                    ->formatStateUsing(fn ($state): string => (float) $state > 0 ? 'S/ ' . fmt_precio((float) $state) : '—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('margen')
                    ->label('Margen')
                    ->state(function (Venta $r): string {
                        $u = self::calcularUtilidad($r);
                        if ($u['neta'] <= 0) return '—';
                        // Solo mostrar margen cuando hay algo cobrado
                        if ($r->estado_pago === 'pendiente') return '—';
                        $margen = round($u['cobrada'] / $u['neta'] * 100, 1);
                        return number_format($margen, 1) . '%';
                    })
                    ->badge()
                    ->color(function (Venta $r): string {
                        $u = self::calcularUtilidad($r);
                        if ($u['neta'] <= 0 || $r->estado_pago === 'pendiente') return 'gray';
                        $m = $u['cobrada'] / $u['neta'] * 100;
                        return match(true) {
                            $m >= 30 => 'success',
                            $m >= 10 => 'info',
                            $m > 0   => 'warning',
                            default  => 'danger',
                        };
                    })
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: false),

            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('ver')
                        ->label('Ver detalle')
                        ->icon('heroicon-o-eye')
                        ->modalHeading(fn (Venta $record): string =>
                            ($record->serie?->serie ?? '—') . '-' . str_pad((string) $record->correlativo, 8, '0', STR_PAD_LEFT)
                        )
                        ->modalContent(fn (Venta $record) => view(
                            'filament.pdv.components.venta-detalle-modal',
                            [
                                'venta'         => $record->load(['serie', 'detalles.producto:id,codigo_interno', 'pagos.metodoPago']),
                                'mostrarCostos' => true,
                            ]
                        ))
                        ->modalFooterActions([]),
                ]),
            ])
            ->recordClasses(fn (Venta $r): string => (float) $r->saldo_pendiente > 0 ? 'bg-red-50 dark:bg-red-950/20' : '')
            ->paginated([25, 50, 100])
            ->emptyStateHeading('Sin ventas')
            ->emptyStateIcon('heroicon-o-arrow-trending-up');
    }
}
