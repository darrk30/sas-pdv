<?php

namespace App\Models;

use App\Traits\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;

class Categoria extends Model
{
    use BelongsToEmpresa;

    protected $fillable = ['nombre', 'imagen_url', 'estado', 'activo_en_pdv', 'activo_en_catalogo', 'empresa_id', 'orden', 'parent_id'];

    protected $casts = [
        'estado'            => 'boolean',
        'activo_en_pdv'     => 'boolean',
        'activo_en_catalogo'=> 'boolean',
    ];

    /** Visible en PDV: el estado general manda; luego activo_en_pdv */
    public function getActivaEnPdvAttribute(): bool
    {
        return (bool) $this->estado && (bool) $this->activo_en_pdv;
    }

    /** Visible en catálogo: el estado general manda; luego activo_en_catalogo */
    public function getActivaEnCatalogoAttribute(): bool
    {
        return (bool) $this->estado && (bool) $this->activo_en_catalogo;
    }

    public function padre()
    {
        return $this->belongsTo(Categoria::class, 'parent_id');
    }

    public function hijos()
    {
        return $this->hasMany(Categoria::class, 'parent_id')->orderBy('orden')->orderBy('nombre');
    }

    public function hijosActivos()
    {
        return $this->hasMany(Categoria::class, 'parent_id')
            ->where('estado', true)
            ->orderBy('orden')->orderBy('nombre');
    }

    /** Retorna IDs propios + todos los descendientes (hasta N niveles) */
    public function descendantIds(): array
    {
        $ids = [$this->id];
        foreach ($this->hijos as $hijo) {
            $ids = array_merge($ids, $hijo->descendantIds());
        }
        return $ids;
    }

    public function productos()
    {
        return $this->hasMany(Producto::class);
    }
}
