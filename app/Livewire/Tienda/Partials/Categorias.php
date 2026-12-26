<?php

namespace App\Livewire\Tienda\Partials;

use App\Models\Categoria;
use Livewire\Attributes\Url;
use Livewire\Component;

class Categorias extends Component
{
    public int $empresaId = 0;

    #[Url(as: 'cat')]
    public int $categoriaId = 0;

    public function mount(): void
    {
        $this->empresaId = app('tienda.empresa')->id;
    }

    public function seleccionar(int $id): void
    {
        $nuevo = $this->categoriaId === $id ? 0 : $id;

        $this->redirect($nuevo ? '/?cat=' . $nuevo : '/', navigate: true);
    }

    public function render()
    {
        $categorias = Categoria::where('empresa_id', $this->empresaId)
            ->where('estado', true)
            ->where('activo_en_catalogo', true)
            ->whereNull('parent_id')
            ->with(['hijosActivos' => fn($q) => $q->where('activo_en_catalogo', true)
                ->withCount(['productos' => fn($q) => $q->where('estado', 'activo')->where('visible_en_carta', true)])
                ->with(['hijosActivos' => fn($q) => $q->where('activo_en_catalogo', true)
                    ->withCount(['productos' => fn($q) => $q->where('estado', 'activo')->where('visible_en_carta', true)])])])
            ->withCount(['productos' => fn($q) => $q->where('estado', 'activo')->where('visible_en_carta', true)])
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'imagen_url', 'orden']);

        $tieneAnidadas = $categorias->contains(fn($c) => $c->hijosActivos->isNotEmpty());

        return view('livewire.tienda.partials.categorias', compact('categorias', 'tieneAnidadas'));
    }
}
