@push('styles')
<link rel="stylesheet" href="{{ asset('tienda/css/auth.css') }}?v=3">
<link rel="stylesheet" href="{{ asset('tienda/css/editar-perfil.css') }}?v=1">
@endpush

<div class="ep-page">

    <div class="ep-header">
        <a href="/mis-ordenes" wire:navigate class="ep-volver">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15">
                <path d="M19 12H5M12 19l-7-7 7-7"/>
            </svg>
            Mis órdenes
        </a>
        <h1 class="ep-titulo">Mi perfil</h1>
        <p class="ep-sub">Administra tu información personal</p>
    </div>

    <div class="ep-layout">

        {{-- ── Datos personales ──────────────────────────────────── --}}
        <section class="ep-seccion">
            <div class="ep-seccion__head">
                <div class="ep-seccion__icono">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                    </svg>
                </div>
                <div>
                    <h2 class="ep-seccion__titulo">Datos personales</h2>
                    <p class="ep-seccion__sub">Nombre, contacto e identificación</p>
                </div>
            </div>

            <form wire:submit="guardarDatos" class="ep-form">

                <div class="ep-form__fila">
                    <div class="ep-form__grupo">
                        <label class="ep-form__label" for="nombre">Nombre(s) <span class="ep-req">*</span></label>
                        <input wire:model="nombre" id="nombre" type="text"
                               class="ep-form__input @error('nombre') ep-form__input--error @enderror"
                               autocomplete="given-name" placeholder="Ej. Juan">
                        @error('nombre')<span class="ep-form__error">{{ $message }}</span>@enderror
                    </div>
                    <div class="ep-form__grupo">
                        <label class="ep-form__label" for="apellidos">Apellidos</label>
                        <input wire:model="apellidos" id="apellidos" type="text"
                               class="ep-form__input @error('apellidos') ep-form__input--error @enderror"
                               autocomplete="family-name" placeholder="Ej. Pérez García">
                        @error('apellidos')<span class="ep-form__error">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="ep-form__grupo">
                    <label class="ep-form__label" for="email">Correo electrónico <span class="ep-req">*</span></label>
                    <input wire:model="email" id="email" type="email"
                           class="ep-form__input @error('email') ep-form__input--error @enderror"
                           autocomplete="email" placeholder="correo@ejemplo.com">
                    @error('email')<span class="ep-form__error">{{ $message }}</span>@enderror
                </div>

                <div class="ep-form__grupo">
                    <label class="ep-form__label" for="telefono">Teléfono</label>
                    <input wire:model="telefono" id="telefono" type="tel"
                           class="ep-form__input @error('telefono') ep-form__input--error @enderror"
                           autocomplete="tel" placeholder="Ej. 987654321">
                    @error('telefono')<span class="ep-form__error">{{ $message }}</span>@enderror
                </div>

                <div class="ep-form__fila">
                    <div class="ep-form__grupo">
                        <label class="ep-form__label" for="tipoDocumento">Tipo de documento</label>
                        <select wire:model.live="tipoDocumento" id="tipoDocumento"
                                class="ep-form__input ep-form__select">
                            <option value="">— Sin especificar —</option>
                            <option value="dni">DNI</option>
                            <option value="ruc">RUC</option>
                        </select>
                    </div>
                    <div class="ep-form__grupo">
                        <label class="ep-form__label" for="numeroDocumento">Número de documento</label>
                        <input wire:model="numeroDocumento" id="numeroDocumento" type="text"
                               inputmode="numeric"
                               maxlength="{{ $tipoDocumento === 'ruc' ? 11 : 8 }}"
                               class="ep-form__input @error('numeroDocumento') ep-form__input--error @enderror"
                               placeholder="{{ $tipoDocumento === 'ruc' ? '20XXXXXXXXX' : '12345678' }}">
                        @error('numeroDocumento')<span class="ep-form__error">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="ep-form__grupo">
                    <label class="ep-form__label" for="direccion">Dirección</label>
                    <input wire:model="direccion" id="direccion" type="text"
                           class="ep-form__input @error('direccion') ep-form__input--error @enderror"
                           autocomplete="street-address" placeholder="Av. Ejemplo 123, Piso 2">
                    @error('direccion')<span class="ep-form__error">{{ $message }}</span>@enderror
                </div>

                <div class="ep-form__pie">
                    <button type="submit" class="ep-btn ep-btn--primario" wire:loading.attr="disabled" wire:target="guardarDatos">
                        <span wire:loading.remove wire:target="guardarDatos">Guardar cambios</span>
                        <span wire:loading wire:target="guardarDatos">Guardando...</span>
                    </button>
                    @if ($guardado)
                        <span class="ep-ok">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            Guardado
                        </span>
                    @endif
                </div>

            </form>
        </section>

        {{-- ── Cambiar contraseña ────────────────────────────────── --}}
        <section class="ep-seccion">
            <div class="ep-seccion__head">
                <div class="ep-seccion__icono">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                        <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                </div>
                <div>
                    <h2 class="ep-seccion__titulo">Contraseña</h2>
                    <p class="ep-seccion__sub">Cambia tu contraseña de acceso</p>
                </div>
            </div>

            <form wire:submit="cambiarPassword" class="ep-form">

                <div class="ep-form__grupo">
                    <label class="ep-form__label" for="passwordActual">Contraseña actual <span class="ep-req">*</span></label>
                    <div class="ep-form__pass-wrap" x-data="{ show: false }">
                        <input wire:model="passwordActual" id="passwordActual"
                               :type="show ? 'text' : 'password'"
                               class="ep-form__input @error('passwordActual') ep-form__input--error @enderror"
                               autocomplete="current-password" placeholder="Tu contraseña actual">
                        <button type="button" class="ep-form__pass-toggle" @click="show = !show" tabindex="-1">
                            <svg x-show="!show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" width="18" height="18">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg x-show="show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" width="18" height="18">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                                <line x1="1" y1="1" x2="23" y2="23"/>
                            </svg>
                        </button>
                    </div>
                    @error('passwordActual')<span class="ep-form__error">{{ $message }}</span>@enderror
                </div>

                <div class="ep-form__fila">
                    <div class="ep-form__grupo">
                        <label class="ep-form__label" for="passwordNuevo">Nueva contraseña <span class="ep-req">*</span></label>
                        <div class="ep-form__pass-wrap" x-data="{ show: false }">
                            <input wire:model="passwordNuevo" id="passwordNuevo"
                                   :type="show ? 'text' : 'password'"
                                   class="ep-form__input @error('passwordNuevo') ep-form__input--error @enderror"
                                   autocomplete="new-password" placeholder="Mín. 8 caracteres">
                            <button type="button" class="ep-form__pass-toggle" @click="show = !show" tabindex="-1">
                                <svg x-show="!show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" width="18" height="18">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg x-show="show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" width="18" height="18">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                                    <line x1="1" y1="1" x2="23" y2="23"/>
                                </svg>
                            </button>
                        </div>
                        @error('passwordNuevo')
                            <span class="ep-form__error">{{ $message }}</span>
                        @else
                            <span class="ep-form__hint">Mín. 8 caracteres, una mayúscula y un número.</span>
                        @enderror
                    </div>
                    <div class="ep-form__grupo">
                        <label class="ep-form__label" for="passwordConfirmar">Confirmar contraseña <span class="ep-req">*</span></label>
                        <div class="ep-form__pass-wrap" x-data="{ show: false }">
                            <input wire:model="passwordConfirmar" id="passwordConfirmar"
                                   :type="show ? 'text' : 'password'"
                                   class="ep-form__input"
                                   autocomplete="new-password" placeholder="Repite la contraseña">
                            <button type="button" class="ep-form__pass-toggle" @click="show = !show" tabindex="-1">
                                <svg x-show="!show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" width="18" height="18">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg x-show="show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" width="18" height="18">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                                    <line x1="1" y1="1" x2="23" y2="23"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="ep-form__pie">
                    <button type="submit" class="ep-btn ep-btn--outline" wire:loading.attr="disabled" wire:target="cambiarPassword">
                        <span wire:loading.remove wire:target="cambiarPassword">Cambiar contraseña</span>
                        <span wire:loading wire:target="cambiarPassword">Actualizando...</span>
                    </button>
                    @if ($passwordCambiado)
                        <span class="ep-ok">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            Contraseña actualizada
                        </span>
                    @endif
                </div>

            </form>
        </section>

    </div>

</div>
