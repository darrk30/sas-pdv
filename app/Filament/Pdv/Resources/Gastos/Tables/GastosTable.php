<?php

namespace App\Filament\Pdv\Resources\Gastos\Tables;

use App\Enums\CategoriaGasto;
use App\Enums\EstadoGasto;
use App\Models\Gasto;
use Filament\Notifications\Notification;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GastosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo')
                    ->label('Código')
                    ->getStateUsing(fn ($record) => $record->serie . '-' . str_pad((string) $record->correlativo, 6, '0', STR_PAD_LEFT))
                    ->searchable(query: fn ($query, $search) => $query->whereRaw("CONCAT(serie, '-', LPAD(correlativo, 6, '0')) LIKE ?", ["%{$search}%"]))
                    ->sortable(['correlativo'])
                    ->copyable()
                    ->weight('bold')
                    ->color('primary'),

                TextColumn::make('fecha')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('categoria')
                    ->label('Categoría')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state instanceof CategoriaGasto ? $state->getLabel() : ucfirst(str_replace('_', ' ', $state ?? '')))
                    ->color(fn ($state) => $state instanceof CategoriaGasto ? $state->getColor() : 'gray')
                    ->icon(fn ($state) => $state instanceof CategoriaGasto ? $state->getIcon() : null)
                    ->sortable(),

                TextColumn::make('descripcion')
                    ->label('Descripción')
                    ->limit(40)
                    ->tooltip(fn ($record) => $record->descripcion),

                TextColumn::make('empleado.name')
                    ->label('Empleado')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('metodos_label')
                    ->label('Método(s)')
                    ->getStateUsing(function (Gasto $record): string {
                        if ($record->relationLoaded('pagos') && $record->pagos->isNotEmpty()) {
                            return $record->pagos
                                ->map(fn ($p) => $p->metodoPago?->nombre)
                                ->filter()
                                ->unique()
                                ->join(', ');
                        }
                        return $record->metodoPago?->nombre ?? '—';
                    })
                    ->badge()
                    ->placeholder('—'),

                TextColumn::make('monto')
                    ->label('Monto')
                    ->formatStateUsing(fn ($state) => $state !== null ? 'S/ ' . fmt_precio((float) $state) : null)
                    ->sortable()
                    ->alignEnd(),

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->sortable(),

                TextColumn::make('registradoPor.name')
                    ->label('Registrado por')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('categoria')
                    ->label('Categoría')
                    ->options(CategoriaGasto::class)
                    ->native(false),

                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(EstadoGasto::class)
                    ->native(false),
            ])
            ->recordActions([
                ActionGroup::make([
                    // Siempre visible
                    ViewAction::make()->label('Ver'),

                    Action::make('ticket')
                        ->label('Imprimir ticket')
                        ->icon('heroicon-o-printer')
                        ->color('gray')
                        ->action(fn (Gasto $record, $livewire) => $livewire->imprimirTicket($record->id)),

                    // Solo cuando NO está anulado (pendiente o aprobado)
                    EditAction::make()
                        ->label('Editar')
                        ->visible(fn (Gasto $record) => ! $record->estaAnulado()),

                    // Solo cuando está pendiente
                    Action::make('aprobar')
                        ->label('Aprobar')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('¿Aprobar este gasto?')
                        ->modalSubmitActionLabel('Sí, aprobar')
                        ->visible(fn (Gasto $record) => $record->estado === EstadoGasto::Pendiente
                            && (auth()->user()?->can('gastos.crear') ?? false))
                        ->action(function (Gasto $record) {
                            $record->update(['estado' => EstadoGasto::Aprobado]);
                            Notification::make()->title('Gasto aprobado')->success()->send();
                        }),

                    // Solo cuando está aprobado
                    Action::make('anular')
                        ->label('Anular')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('¿Anular este gasto?')
                        ->modalDescription('Esta acción no se puede deshacer.')
                        ->modalSubmitActionLabel('Sí, anular')
                        ->visible(fn (Gasto $record) => $record->estado === EstadoGasto::Aprobado
                            && (auth()->user()?->can('gastos.anular') ?? false))
                        ->action(function (Gasto $record) {
                            $record->update(['estado' => EstadoGasto::Anulado]);
                            Notification::make()->title('Gasto anulado')->success()->send();
                        }),

                    // Solo cuando está anulado
                    DeleteAction::make()
                        ->label('Eliminar')
                        ->visible(fn (Gasto $record) => $record->estaAnulado()),
                ]),
            ])
            ->defaultSort('fecha', 'desc')
            ->striped();
    }
}
