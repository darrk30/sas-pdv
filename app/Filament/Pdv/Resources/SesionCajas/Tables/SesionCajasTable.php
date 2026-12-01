<?php

namespace App\Filament\Pdv\Resources\SesionCajas\Tables;

use App\Enums\EstadoSesion;
use App\Filament\Pdv\Resources\SesionCajas\SesionCajaResource;
use App\Models\SesionCaja;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SesionCajasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('caja.nombre')
                    ->label('Caja')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('cajero.name')
                    ->label('Cajero')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('fecha_apertura')
                    ->label('Apertura')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('fecha_cierre')
                    ->label('Cierre')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->sortable(),

                TextColumn::make('total_sistema')
                    ->label('Total sistema')
                    ->formatStateUsing(fn($state) => $state !== null ? 'S/ ' . fmt_precio((float) $state) : null)
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('total_cajero')
                    ->label('Total cajero')
                    ->formatStateUsing(fn($state) => $state !== null ? 'S/ ' . fmt_precio((float) $state) : null)
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('diferencia_total')
                    ->label('Diferencia')
                    ->formatStateUsing(fn($state) => $state !== null ? 'S/ ' . fmt_precio((float) $state) : null)
                    ->placeholder('—')
                    ->color(fn($state) => match (true) {
                        $state === null  => 'gray',
                        $state < 0       => 'danger',
                        $state > 0       => 'warning',
                        default          => 'success',
                    })
                    ->toggleable(),
            ])
            ->defaultSort('fecha_apertura', 'desc')
            ->filters([
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(EstadoSesion::class),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Cerrar')
                    ->hidden(fn(SesionCaja $record) => ! $record->estaAbierta()),

                ActionGroup::make([
                    Action::make('arqueo_a4')
                        ->label('Reporte A4')
                        ->icon('heroicon-o-document-arrow-down')
                        ->color('indigo')
                        ->url(fn(SesionCaja $record) => route('pdv.arqueo-caja.pdf', $record->id) . '?formato=a4')
                        ->openUrlInNewTab(),

                    Action::make('arqueo_ticket')
                        ->label('Reporte Ticket')
                        ->icon('heroicon-o-printer')
                        ->color('gray')
                        ->url(fn(SesionCaja $record) => route('pdv.arqueo-caja.pdf', $record->id) . '?formato=ticket')
                        ->openUrlInNewTab(),

                    Action::make('editar_sesion')
                        ->label('Editar sesión')
                        ->icon('heroicon-o-pencil-square')
                        ->color('warning')
                        ->url(fn(SesionCaja $record) => SesionCajaResource::getUrl('edit', ['record' => $record]))
                        ->visible(fn(SesionCaja $record) => auth()->user()?->can('sesiones.editar_cerradas') ?? false),
                ])->hidden(fn(SesionCaja $record) => $record->estaAbierta()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    //DeleteBulkAction::make(),
                ]),
            ])
            ->striped()
            ->paginated([10, 25, 50]);
    }
}
