<?php

namespace App\Livewire\Tienda;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::tienda')]
#[Title('Mi perfil')]
class EditarPerfil extends Component
{
    public int $empresaId = 0;

    // Datos personales
    public string $nombre         = '';
    public string $apellidos      = '';
    public string $email          = '';
    public string $telefono       = '';
    public string $tipoDocumento  = '';
    public string $numeroDocumento= '';
    public string $direccion      = '';

    // Cambio de contraseña
    public string $passwordActual    = '';
    public string $passwordNuevo     = '';
    public string $passwordConfirmar = '';

    public bool $guardado         = false;
    public bool $passwordCambiado = false;

    public function mount(): void
    {
        if (! Auth::guard('cliente')->check()) {
            $this->redirect(route('tienda.login'), navigate: true);
            return;
        }

        $this->empresaId = app('tienda.empresa')->id;
        $cliente = Auth::guard('cliente')->user();

        $this->nombre          = $cliente->nombre          ?? '';
        $this->apellidos       = $cliente->apellidos       ?? '';
        $this->email           = $cliente->email           ?? '';
        $this->telefono        = $cliente->telefono        ?? '';
        $this->tipoDocumento   = $cliente->tipo_documento?->value ?? '';
        $this->numeroDocumento = $cliente->numero_documento ?? '';
        $this->direccion       = $cliente->direccion       ?? '';
    }

    public function guardarDatos(): void
    {
        $cliente = Auth::guard('cliente')->user();

        $this->validate([
            'nombre'    => 'required|string|max:100',
            'apellidos' => 'nullable|string|max:100',
            'email'     => ['required', 'email', Rule::unique('clientes', 'email')
                ->where('empresa_id', $this->empresaId)
                ->ignore($cliente->id)],
            'telefono'       => 'nullable|string|max:20',
            'tipoDocumento'  => 'nullable|in:dni,ruc',
            'numeroDocumento'=> 'nullable|string|max:11',
            'direccion'      => 'nullable|string|max:255',
        ], [
            'nombre.required'  => 'El nombre es obligatorio.',
            'email.required'   => 'El correo es obligatorio.',
            'email.email'      => 'Ingresa un correo válido.',
            'email.unique'     => 'Este correo ya está en uso.',
        ]);

        $cliente->update([
            'nombre'           => $this->nombre,
            'apellidos'        => $this->apellidos,
            'email'            => $this->email,
            'telefono'         => $this->telefono,
            'tipo_documento'   => $this->tipoDocumento   ?: null,
            'numero_documento' => $this->numeroDocumento ?: null,
            'direccion'        => $this->direccion,
        ]);

        $this->guardado = true;
        $this->dispatch('toast', mensaje: 'Datos actualizados correctamente.', tipo: 'success');
    }

    public function cambiarPassword(): void
    {
        $this->validate([
            'passwordActual'    => 'required',
            'passwordNuevo'     => ['required', 'min:8', 'regex:/[A-Z]/', 'regex:/[0-9]/', 'same:passwordConfirmar'],
            'passwordConfirmar' => 'required',
        ], [
            'passwordNuevo.required'  => 'La nueva contraseña es obligatoria.',
            'passwordNuevo.min'       => 'Mínimo 8 caracteres.',
            'passwordNuevo.regex'     => 'La contraseña debe tener al menos una mayúscula y un número.',
            'passwordNuevo.same'      => 'Las contraseñas no coinciden.',
            'passwordConfirmar.required' => 'Confirma tu nueva contraseña.',
        ]);

        $cliente = Auth::guard('cliente')->user();

        if (! Hash::check($this->passwordActual, $cliente->password)) {
            $this->addError('passwordActual', 'La contraseña actual no es correcta.');
            return;
        }

        $cliente->update(['password' => $this->passwordNuevo]);

        $this->passwordActual    = '';
        $this->passwordNuevo     = '';
        $this->passwordConfirmar = '';
        $this->passwordCambiado  = true;

        $this->dispatch('toast', mensaje: 'Contraseña actualizada.', tipo: 'success');
    }

    public function render()
    {
        return view('livewire.tienda.editar-perfil');
    }
}
