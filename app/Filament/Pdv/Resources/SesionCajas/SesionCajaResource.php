<?php

namespace App\Filament\Pdv\Resources\SesionCajas;

use App\Filament\Pdv\Resources\SesionCajas\Pages\CreateSesionCaja;
use App\Filament\Pdv\Resources\SesionCajas\Pages\EditSesionCaja;
use App\Filament\Pdv\Resources\SesionCajas\Pages\ListSesionCajas;
use App\Filament\Pdv\Resources\SesionCajas\Schemas\SesionCajaForm;
use App\Filament\Pdv\Resources\SesionCajas\Tables\SesionCajasTable;
use App\Helpers\OwnerScope;
use App\Models\SesionCaja;
use BackedEnum;
use UnitEnum;
use Filament\Resources\Resource;
use Filament\Facades\Filament;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SesionCajaResource extends Resource
{
    protected static ?string $model = SesionCaja::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationLabel = 'Sesiones de Caja';

    protected static string|UnitEnum|null $navigationGroup = 'Punto de Venta';
    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Sesión de Caja';

    protected static ?string $pluralModelLabel = 'Sesiones de Caja';

    protected static ?string $recordTitleAttribute = 'fecha_apertura';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->forCurrentUser();
    }

    public static function canAccess(): bool              { return Filament::getTenant()->tieneModulo('sesion_cajas') && (auth()->user()?->can('sesiones.ver') ?? false); }
    public static function canCreate(): bool              { return auth()->user()?->can('sesiones.ver') ?? false; }
    public static function canEdit(Model $record): bool {
        /** @var \App\Models\SesionCaja $record */
        if ($record->estaAbierta()) {
            return auth()->user()?->can('sesiones.ver') ?? false;
        }
        return auth()->user()?->can('sesiones.editar_cerradas') ?? false;
    }
    public static function canDelete(Model $record): bool { return auth()->user()?->can('sesiones.eliminar') ?? false; }

    public static function form(Schema $schema): Schema
    {
        return SesionCajaForm::configureApertura($schema);
    }

    public static function table(Table $table): Table
    {
        return SesionCajasTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListSesionCajas::route('/'),
            'create' => CreateSesionCaja::route('/create'),
            'edit'   => EditSesionCaja::route('/{record}/edit'),
        ];
    }
}
