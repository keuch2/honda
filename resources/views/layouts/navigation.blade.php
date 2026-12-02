@php
    try {
        $mensajesSinLeer = \App\Models\MensajeFormulario::whereNull('leido_at')->count();
    } catch (\Throwable $e) {
        $mensajesSinLeer = 0;
    }
@endphp
<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-2 sm:-my-px sm:ms-10 sm:flex sm:items-center">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        Dashboard
                    </x-nav-link>

                    {{-- Catálogo --}}
                    <x-dropdown align="left" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center gap-1 px-3 py-2 text-sm font-medium rounded-md {{ request()->is('admin/modelos*','admin/noticias*','admin/usados*') ? 'text-gray-900 border-b-2 border-indigo-500' : 'text-gray-500 hover:text-gray-700' }} transition">
                                Catálogo
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <x-dropdown-link :href="url('admin/modelos')" :active="request()->is('admin/modelos*')">Modelos</x-dropdown-link>
                            <x-dropdown-link :href="url('admin/noticias')" :active="request()->is('admin/noticias*')">Noticias</x-dropdown-link>
                            <x-dropdown-link :href="url('admin/usados')" :active="request()->is('admin/usados*')">Usados</x-dropdown-link>
                        </x-slot>
                    </x-dropdown>

                    {{-- Marketing --}}
                    <x-dropdown align="left" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center gap-1 px-3 py-2 text-sm font-medium rounded-md {{ request()->is('admin/landing-pages*','admin/leads*','admin/ofertas*','admin/planify-logs*') ? 'text-gray-900 border-b-2 border-indigo-500' : 'text-gray-500 hover:text-gray-700' }} transition">
                                Marketing
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <x-dropdown-link :href="url('admin/landing-pages')" :active="request()->is('admin/landing-pages*')">Landing Pages</x-dropdown-link>
                            <x-dropdown-link :href="url('admin/leads')" :active="request()->is('admin/leads*')">Leads</x-dropdown-link>
                            <x-dropdown-link :href="url('admin/ofertas')" :active="request()->is('admin/ofertas*')">Ofertas</x-dropdown-link>
                            <x-dropdown-link :href="url('admin/planify-logs')" :active="request()->is('admin/planify-logs*')">Planify Logs</x-dropdown-link>
                        </x-slot>
                    </x-dropdown>

                    {{-- Mensajes de formularios --}}
                    <x-nav-link :href="route('admin.mensajes.index')" :active="request()->is('admin/mensajes*')">
                        Mensajes formularios
                        @if($mensajesSinLeer > 0)
                            <span class="ml-1 inline-flex items-center justify-center rounded-full bg-red-600 px-1.5 text-xs font-bold text-white">{{ $mensajesSinLeer > 99 ? '99+' : $mensajesSinLeer }}</span>
                        @endif
                    </x-nav-link>

                    {{-- Formularios (acceso directo) --}}
                    <x-nav-link :href="url('admin/settings?tab=forms')" :active="request()->is('admin/settings*') && request('tab') === 'forms'">
                        Formularios
                    </x-nav-link>

                    {{-- Sitio --}}
                    <x-dropdown align="left" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center gap-1 px-3 py-2 text-sm font-medium rounded-md {{ request()->is('admin/homepage*','admin/paginas*','admin/ubicaciones*','admin/users*','admin/settings*') ? 'text-gray-900 border-b-2 border-indigo-500' : 'text-gray-500 hover:text-gray-700' }} transition">
                                Sitio
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <x-dropdown-link :href="url('admin/homepage')" :active="request()->is('admin/homepage*')">Homepage</x-dropdown-link>
                            <x-dropdown-link :href="url('admin/paginas')" :active="request()->is('admin/paginas*')">Páginas</x-dropdown-link>
                            <x-dropdown-link :href="url('admin/ubicaciones')" :active="request()->is('admin/ubicaciones*')">Ubicaciones</x-dropdown-link>
                            <x-dropdown-link :href="url('admin/users')" :active="request()->is('admin/users*')">Usuarios</x-dropdown-link>
                            <x-dropdown-link :href="url('admin/settings')" :active="request()->is('admin/settings*')">Configuración</x-dropdown-link>
                        </x-slot>
                    </x-dropdown>
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                Dashboard
            </x-responsive-nav-link>

            <div class="px-4 pt-2 pb-1 text-xs font-semibold text-gray-400 uppercase tracking-wider">Catálogo</div>
            <x-responsive-nav-link :href="url('admin/modelos')" :active="request()->is('admin/modelos*')">
                Modelos
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="url('admin/noticias')" :active="request()->is('admin/noticias*')">
                Noticias
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="url('admin/usados')" :active="request()->is('admin/usados*')">
                Usados
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('admin.mensajes.index')" :active="request()->is('admin/mensajes*')">
                Mensajes formularios @if($mensajesSinLeer > 0)({{ $mensajesSinLeer }})@endif
            </x-responsive-nav-link>

            <div class="px-4 pt-2 pb-1 text-xs font-semibold text-gray-400 uppercase tracking-wider">Marketing</div>
            <x-responsive-nav-link :href="url('admin/landing-pages')" :active="request()->is('admin/landing-pages*')">
                Landing Pages
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="url('admin/leads')" :active="request()->is('admin/leads*')">
                Leads
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="url('admin/ofertas')" :active="request()->is('admin/ofertas*')">
                Ofertas
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="url('admin/planify-logs')" :active="request()->is('admin/planify-logs*')">
                Planify Logs
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="url('admin/settings?tab=forms')" :active="request()->is('admin/settings*') && request('tab') === 'forms'">
                Formularios
            </x-responsive-nav-link>

            <div class="px-4 pt-2 pb-1 text-xs font-semibold text-gray-400 uppercase tracking-wider">Sitio</div>
            <x-responsive-nav-link :href="url('admin/homepage')" :active="request()->is('admin/homepage*')">
                Homepage
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="url('admin/paginas')" :active="request()->is('admin/paginas*')">
                Páginas
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="url('admin/ubicaciones')" :active="request()->is('admin/ubicaciones*')">
                Ubicaciones
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="url('admin/users')" :active="request()->is('admin/users*')">
                Usuarios
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="url('admin/settings')" :active="request()->is('admin/settings*')">
                Configuración
            </x-responsive-nav-link>
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
