<aside class="catalogo__sidebar" x-data="{ drawerAbierto: false }"
      @abrir-sidebar-filtros.window="drawerAbierto = true">

    {{-- Fondo oscuro en móvil --}}
    <div class="sidebar__backdrop"
         :class="drawerAbierto ? 'sidebar__backdrop--visible' : ''"
         @click="drawerAbierto = false"></div>

    {{-- Panel de categorías --}}
    <div class="sidebar__panel" :class="drawerAbierto ? 'sidebar__panel--abierto' : ''">

        {{-- Cabecera móvil --}}
        <div class="sidebar__mhead">
            <span>Categorías</span>
            <button type="button" class="sidebar__cerrar" @click="drawerAbierto = false">✕</button>
        </div>

        @if ($categorias->isNotEmpty())
        <nav class="sidebar__nav"
             x-data="{ pendiente: {{ $categoriaId }} }">

            <p class="sidebar__titulo">Categorías</p>

            @if ($tieneAnidadas)
            {{-- ═══════════════════════════════════════════════════
                 MODO ANIDADO — hojas aplican directo, padres usan
                 pendiente + botón "Aplicar filtros"
                 ═══════════════════════════════════════════════════ --}}

                {{-- Todas (hoja → directo) --}}
                <button type="button"
                    wire:click="seleccionar(0)"
                    class="sg-btn {{ $categoriaId === 0 ? 'sg-btn--activo' : '' }}">
                    <span>Todas</span>
                </button>

                @foreach ($categorias as $cat)
                @php
                    $catActiva   = $categoriaId === $cat->id;
                    $descActivo  = $categoriaId !== 0 && in_array($categoriaId, $cat->descendantIds());
                    $inicialOpen = $catActiva || $descActivo;
                @endphp

                @if ($cat->hijosActivos->isNotEmpty())
                    {{-- Categoría con hijos → solo chevron despliega, nombre pone pendiente --}}
                    <div class="sg-group" x-data="{ open: {{ $inicialOpen ? 'true' : 'false' }} }">
                        <div :class="pendiente === {{ $cat->id }} ? 'sg-btn--activo-padre' : ''" class="sg-btn">
                            <button type="button"
                                @click="pendiente = {{ $cat->id }}; open = !open"
                                class="sg-btn__nombre">
                                <span>{{ $cat->nombre }}</span>
                            </button>
                            <button type="button"
                                @click.stop="open = !open"
                                class="sg-btn__chevron">
                                <svg class="sg-chevron" :class="{ 'sg-chevron--open': open }"
                                     viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                                     width="14" height="14"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                        </div>

                        <div class="sg-children" :class="{ 'sg-children--open': open }">
                            <div class="sg-children-inner">

                                @foreach ($cat->hijosActivos as $hijo)
                                @php
                                    $hijoActivo      = $categoriaId === $hijo->id;
                                    $hijoDesc        = $categoriaId !== 0 && in_array($categoriaId, $hijo->descendantIds());
                                    $hijoInicialOpen = $hijoActivo || $hijoDesc;
                                @endphp

                                @if ($hijo->hijosActivos->isNotEmpty())
                                    {{-- Hijo con nietos → pendiente, chevron despliega --}}
                                    <div class="sg-child-wrap" x-data="{ openSub: {{ $hijoInicialOpen ? 'true' : 'false' }} }">
                                        <div :class="pendiente === {{ $hijo->id }} ? 'sg-child-btn--activo' : ''" class="sg-child-btn">
                                            <button type="button"
                                                @click="pendiente = {{ $hijo->id }}; openSub = !openSub"
                                                class="sg-btn__nombre sg-btn__nombre--child">
                                                <span>{{ $hijo->nombre }}</span>
                                            </button>
                                            <button type="button"
                                                @click.stop="openSub = !openSub"
                                                class="sg-btn__chevron">
                                                <svg class="sg-child-chevron" :class="{ 'sg-child-chevron--open': openSub }"
                                                     viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                                                     width="12" height="12"><path d="m6 9 6 6 6-6"/></svg>
                                            </button>
                                        </div>
                                        <div class="sg-grandchildren" :class="{ 'sg-grandchildren--open': openSub }">
                                            <div class="sg-grandchildren-inner">
                                                @foreach ($hijo->hijosActivos as $nieto)
                                                    {{-- Nieto es hoja → directo --}}
                                                    <button type="button"
                                                        wire:click="seleccionar({{ $nieto->id }})"
                                                        class="sg-grandchild {{ $categoriaId === $nieto->id ? 'sg-grandchild--activo' : '' }}">
                                                        {{ $nieto->nombre }}
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    {{-- Hijo sin nietos → hoja, directo --}}
                                    <button type="button"
                                        wire:click="seleccionar({{ $hijo->id }})"
                                        class="sg-child {{ $categoriaId === $hijo->id ? 'sg-child--activo' : '' }}">
                                        {{ $hijo->nombre }}
                                    </button>
                                @endif
                                @endforeach

                            </div>
                        </div>
                    </div>

                @else
                    {{-- Categoría raíz sin hijos → hoja, directo --}}
                    <button type="button"
                        wire:click="seleccionar({{ $cat->id }})"
                        class="sg-btn {{ $catActiva ? 'sg-btn--activo' : '' }}">
                        <span>{{ $cat->nombre }}</span>
                    </button>
                @endif
                @endforeach

                {{-- Botón Aplicar: solo visible cuando hay pendiente diferente al actual --}}
                <button type="button"
                    class="sidebar__aplicar sidebar__aplicar--activo"
                    x-show="pendiente !== {{ $categoriaId }}"
                    x-cloak
                    @click="$wire.seleccionar(pendiente)">
                    Aplicar filtros
                </button>

            @else
            {{-- ═══════════════════════════════════════════════════
                 MODO PLANO — clic directo, sin botón Aplicar
                 ═══════════════════════════════════════════════════ --}}

                <button type="button" wire:click="seleccionar(0)"
                    class="sg-btn {{ $categoriaId === 0 ? 'sg-btn--activo' : '' }}">
                    <span>Todas</span>
                </button>

                @foreach ($categorias as $cat)
                    <button type="button" wire:click="seleccionar({{ $cat->id }})"
                        class="sg-btn {{ $categoriaId === $cat->id ? 'sg-btn--activo' : '' }}">
                        <span>{{ $cat->nombre }}</span>
                    </button>
                @endforeach

            @endif

        </nav>
        @endif

    </div>


</aside>
