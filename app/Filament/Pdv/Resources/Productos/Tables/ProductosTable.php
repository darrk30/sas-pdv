<?php

namespace App\Filament\Pdv\Resources\Productos\Tables;

use App\Enums\EstadoGeneral;
use App\Services\CodigoBarrasService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class ProductosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('logo')
                    ->label('')
                    ->disk('public')
                    ->defaultImageUrl(asset('img/placeholder-producto.svg'))
                    ->imageSize(40)
                    ->square()
                    ->checkFileExistence(false)
                    ->extraImgAttributes(['class' => 'rounded object-cover']),

                TextColumn::make('nombre')
                    ->label('Producto')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('codigo_interno')
                    ->label('Cód. Interno')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('codigo_barras')
                    ->label('Cód. Barras')
                    ->searchable()
                    ->copyable()
                    ->fontFamily('mono')
                    ->color('gray')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->icon('heroicon-o-qr-code'),

                TextColumn::make('categoria.nombre')
                    ->label('Categoría')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('marca.nombre')
                    ->label('Marca')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('unidadMedida.nombre')
                    ->label('Unidad')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('precio_costo')
                    ->label('Costo')
                    ->formatStateUsing(fn ($state) => $state !== null ? 'S/ ' . fmt_precio((float) $state) : null)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('precio_venta')
                    ->label('Precio base')
                    ->formatStateUsing(fn ($state) => $state !== null ? 'S/ ' . fmt_precio((float) $state) : null)
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('porcentaje_descuento')
                    ->label('Descuento')
                    ->suffix('%')
                    ->sortable()
                    ->color('warning')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('precio_con_descuento')
                    ->label('Precio final')
                    ->formatStateUsing(fn ($state) => $state !== null ? 'S/ ' . fmt_precio((float) $state) : null)
                    ->sortable(),

                TextColumn::make('produccion.nombre')
                    ->label('Área Prod.')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),

                // Toggle para Control de Stock
                ToggleColumn::make('control_de_stock')
                    ->label('¿Controla Stock?')
                    ->onColor('success')
                    ->offColor('gray')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->disabled(fn() => ! auth()->user()?->can('productos.editar')),

                TextColumn::make('etiqueta')
                    ->label('Etiqueta')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn(EstadoGeneral $state): string => match ($state) {
                        EstadoGeneral::Activo    => 'success', // Verde
                        EstadoGeneral::Inactivo  => 'warning', // Amarillo
                        EstadoGeneral::Archivado => 'danger',  // Rojo
                    })
                    ->sortable(),
            ])
            ->filters([
                Filter::make('solo_activos')
                    ->query(fn($query) => $query->where('estado', 'activo')),
            ])
            ->recordActions([

                ActionGroup::make([
                    EditAction::make(),
                    Action::make('activar')
                        ->label('Activar')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->authorize(fn() => auth()->user()?->can('productos.activar'))
                        ->hidden(fn($record) => $record->estado === EstadoGeneral::Activo)
                        ->action(fn($record) => $record->update(['estado' => EstadoGeneral::Activo])),

                    Action::make('desactivar')
                        ->label('Desactivar')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->authorize(fn() => auth()->user()?->can('productos.activar'))
                        ->hidden(fn($record) => $record->estado === EstadoGeneral::Inactivo)
                        ->action(fn($record) => $record->update(['estado' => EstadoGeneral::Inactivo])),

                    Action::make('archivar')
                        ->label('Archivar')
                        ->icon('heroicon-o-archive-box')
                        ->color('gray')
                        ->authorize(fn() => auth()->user()?->can('productos.activar'))
                        ->hidden(fn($record) => $record->estado === EstadoGeneral::Archivado)
                        ->action(fn($record) => $record->update(['estado' => EstadoGeneral::Archivado])),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('generar_codigos_barras')
                        ->label('Generar códigos de barras')
                        ->icon('heroicon-o-qr-code')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Generar códigos de barras')
                        ->modalDescription('Se asignarán códigos EAN-13 únicos a los productos seleccionados (y sus variantes) que aún no tienen uno. Los que ya tienen código no se modificarán.')
                        ->modalSubmitActionLabel('Generar')
                        ->action(function (Collection $records) {
                            $service   = app(CodigoBarrasService::class);
                            $generados = 0;

                            $records->load('variantesActivas');

                            foreach ($records as $producto) {
                                if (empty($producto->codigo_barras)) {
                                    $producto->update(['codigo_barras' => $service->generarUnico()]);
                                    $generados++;
                                }
                                foreach ($producto->variantesActivas as $variante) {
                                    if (empty($variante->codigo_barras)) {
                                        $variante->update(['codigo_barras' => $service->generarUnico()]);
                                        $generados++;
                                    }
                                }
                            }

                            Notification::make()
                                ->title($generados > 0
                                    ? "Se generaron {$generados} código(s) de barras"
                                    : 'Todos los productos ya tenían código de barras')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('imprimir_etiquetas')
                        ->label('Imprimir etiquetas')
                        ->icon('heroicon-o-printer')
                        ->color('info')
                        ->action(function (Collection $records, $livewire) {
                            $empresaId = Filament::getTenant()->id;
                            $ids       = $records->pluck('id')->implode(',');
                            $url       = route('pdv.etiquetas.barras', ['empresa_id' => $empresaId, 'ids' => $ids]);
                            $livewire->js("window.open('" . addslashes($url) . "', '_blank')");
                        }),
                ]),

                Action::make('escanear_barcode')
                    ->label('')
                    ->icon('heroicon-o-camera')
                    ->color('gray')
                    ->action(fn ($livewire) => $livewire->js(
                        "window.dispatchEvent(new CustomEvent('open-barcode-scanner', { detail: { path: 'productos_barcode_filter' } }))"
                    )),
            ])
            ->defaultSort('id', 'desc');
    }
}
