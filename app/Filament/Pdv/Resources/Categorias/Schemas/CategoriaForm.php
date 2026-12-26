<?php

namespace App\Filament\Pdv\Resources\Categorias\Schemas;

use App\Models\Categoria;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CategoriaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            // 1. Configuramos las 3 columnas en el nivel raíz del esquema
            ->columns([
                'default' => 1,
                'lg' => 3, // Usamos 'lg' para que en tablets grandes y PC se vea de lado
            ])
            ->components([
                
                // --- BLOQUE IZQUIERDA: INFORMACIÓN GENERAL (Toma 2 columnas) ---
                Group::make()
                    ->schema([
                        Section::make('Información general')
                            ->description('Datos principales de la categoría')
                            ->icon('heroicon-o-tag')
                            ->schema([
                                TextInput::make('nombre')
                                    ->label('Nombre de la Categoría')
                                    ->required()
                                    ->maxLength(255),

                                Select::make('parent_id')
                                    ->label('Categoría padre')
                                    ->placeholder('— Ninguna (categoría raíz) —')
                                    ->options(function (?Categoria $record) {
                                        $empresaId = Filament::getTenant()->id;

                                        // IDs a excluir: la propia categoría y sus descendientes
                                        $excluir = $record?->id
                                            ? Categoria::with('hijos.hijos.hijos')->find($record->id)?->descendantIds() ?? []
                                            : [];

                                        $todas = Categoria::where('empresa_id', $empresaId)
                                            ->when($excluir, fn($q) => $q->whereNotIn('id', $excluir))
                                            ->with('padre.padre')
                                            ->orderBy('nombre')
                                            ->get(['id', 'nombre', 'parent_id']);

                                        // Mostrar ruta completa: Ropa > Polo
                                        return $todas->mapWithKeys(function ($cat) {
                                            $partes = [$cat->nombre];
                                            $p = $cat->padre;
                                            while ($p) {
                                                array_unshift($partes, $p->nombre);
                                                $p = $p->padre;
                                            }
                                            return [$cat->id => implode(' › ', $partes)];
                                        })->sort()->all();
                                    })
                                    ->searchable()
                                    ->nullable()
                                    ->helperText('Deja vacío para crear una categoría de primer nivel.'),

                                FileUpload::make('imagen_url')
                                    ->label('Imagen de la Categoría')
                                    ->image()
                                    ->disk('public')
                                    ->directory('categorias')
                                    ->optimize('webp', 88)
                                    ->maxImageWidth(600)
                                    ->imageEditor(),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]), // Esto empuja a la derecha al siguiente componente

                // --- BLOQUE DERECHA: VISIBILIDAD (Toma 1 columna) ---
                Group::make()
                    ->schema([
                        Section::make('Visibilidad')
                            ->description('El estado general tiene prioridad sobre los demás')
                            ->icon('heroicon-o-eye')
                            ->schema([
                                Toggle::make('estado')
                                    ->label('Categoría activa')
                                    ->helperText('Si se desactiva, se oculta en PDV y catálogo independientemente de los otros controles.')
                                    ->default(true),

                                Toggle::make('activo_en_pdv')
                                    ->label('Visible en PDV')
                                    ->helperText('Si se desactiva, la categoría y sus productos no aparecen en el PDV.')
                                    ->default(true),

                                Toggle::make('activo_en_catalogo')
                                    ->label('Visible en catálogo')
                                    ->helperText('Si se desactiva, la categoría y sus productos no aparecen en la tienda online.')
                                    ->default(true),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ]);
    }
}