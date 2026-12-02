@extends('layouts.app')

@section('content')
    @php
        $f = fn ($extra = []) => array_filter(array_merge($filtros, $extra), fn ($v) => $v !== null && $v !== '');
        $totalGeneral = $conteos->sum('total');
    @endphp
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Mensajes formularios</h1>
                    <p class="text-sm text-gray-500">Todos los mensajes enviados desde los formularios del sitio.</p>
                </div>
                <div class="flex items-center gap-2">
                    <form method="POST" action="{{ route('admin.mensajes.marcar-leidos', $f()) }}">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50">Marcar como leídos</button>
                    </form>
                    <a href="{{ route('admin.mensajes.export', $f()) }}" class="inline-flex items-center px-4 py-2 bg-green-600 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700">Exportar CSV</a>
                </div>
            </div>

            @if(session('status'))
                <div class="mb-6 rounded-md bg-green-50 p-4">
                    <p class="text-sm text-green-700">{{ session('status') }}</p>
                </div>
            @endif

            <!-- Pestañas por formulario -->
            <div class="mb-4 flex flex-wrap gap-2">
                <a href="{{ route('admin.mensajes.index', $f(['formulario' => null])) }}"
                   class="px-3 py-1.5 rounded-full text-sm font-medium {{ empty($filtros['formulario']) ? 'bg-red-600 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                    Todos <span class="opacity-75">({{ $totalGeneral }})</span>
                </a>
                @foreach($formularios as $key => $label)
                    @php $c = $conteos[$key] ?? null; @endphp
                    <a href="{{ route('admin.mensajes.index', $f(['formulario' => $key])) }}"
                       class="px-3 py-1.5 rounded-full text-sm font-medium {{ ($filtros['formulario'] ?? null) === $key ? 'bg-red-600 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                        {{ $label }} <span class="opacity-75">({{ $c->total ?? 0 }})</span>
                        @if(($c->sin_leer ?? 0) > 0)
                            <span class="ml-1 inline-flex items-center justify-center rounded-full bg-yellow-400 px-1.5 text-xs font-bold text-gray-900">{{ $c->sin_leer }}</span>
                        @endif
                    </a>
                @endforeach
            </div>

            <!-- Filtros -->
            <div class="bg-white shadow-sm sm:rounded-lg p-4 mb-6">
                <form method="GET" class="flex flex-wrap items-end gap-4">
                    @if(!empty($filtros['formulario']))
                        <input type="hidden" name="formulario" value="{{ $filtros['formulario'] }}">
                    @endif
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Buscar</label>
                        <input type="text" name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Nombre, email, teléfono, texto..." class="mt-1 block w-60 rounded-md border-gray-300 shadow-sm sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Modelo / vehículo</label>
                        <input type="text" name="modelo" value="{{ $filtros['modelo'] ?? '' }}" class="mt-1 block w-36 rounded-md border-gray-300 shadow-sm sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Estado</label>
                        <select name="estado" class="mt-1 block w-40 rounded-md border-gray-300 shadow-sm sm:text-sm">
                            <option value="">Todos</option>
                            <option value="no_leidos" @selected(($filtros['estado'] ?? '') === 'no_leidos')>No leídos</option>
                            <option value="leidos" @selected(($filtros['estado'] ?? '') === 'leidos')>Leídos</option>
                            <option value="email_fallido" @selected(($filtros['estado'] ?? '') === 'email_fallido')>Email no enviado (error)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Desde</label>
                        <input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}" class="mt-1 block rounded-md border-gray-300 shadow-sm sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Hasta</label>
                        <input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}" class="mt-1 block rounded-md border-gray-300 shadow-sm sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Por página</label>
                        <select name="por_pagina" class="mt-1 block w-20 rounded-md border-gray-300 shadow-sm sm:text-sm">
                            @foreach([25, 50, 100, 200] as $n)
                                <option value="{{ $n }}" @selected((int) ($filtros['por_pagina'] ?? 25) === $n)>{{ $n }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="px-4 py-2 bg-gray-600 text-white text-sm rounded hover:bg-gray-700">Filtrar</button>
                        <a href="{{ route('admin.mensajes.index') }}" class="ml-2 text-sm text-gray-500 hover:text-gray-700">Limpiar</a>
                    </div>
                </form>
            </div>

            <form method="POST" action="{{ route('admin.mensajes.bulk-destroy') }}"
                  x-data="{ seleccion: [], ids: @js($mensajes->pluck('id')), get todos() { return this.ids.length > 0 && this.seleccion.length === this.ids.length } }">
                @csrf
                @foreach($f() as $k => $v)
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endforeach

                <!-- Acciones en bloque -->
                <div class="mb-3 flex flex-wrap items-center gap-3 rounded-lg bg-white p-3 shadow-sm">
                    <span class="text-sm text-gray-700"><span x-text="seleccion.length"></span> seleccionado(s)</span>
                    <button type="submit" name="modo" value="seleccionados" :disabled="seleccion.length === 0"
                            onclick="return confirm('¿Eliminar los mensajes seleccionados? No se puede deshacer.')"
                            class="px-3 py-1.5 bg-red-600 text-white text-xs font-semibold uppercase tracking-widest rounded hover:bg-red-700 disabled:opacity-40 disabled:cursor-not-allowed">
                        Eliminar seleccionados
                    </button>
                    <button type="submit" name="modo" value="filtrados" @disabled($mensajes->total() === 0)
                            onclick="return confirm('¿Eliminar los {{ $mensajes->total() }} mensajes que coinciden con {{ $f(['por_pagina' => null]) ? 'los filtros actuales' : 'la lista (TODOS los mensajes)' }}? No se puede deshacer.')"
                            class="px-3 py-1.5 bg-white border border-red-300 text-red-700 text-xs font-semibold uppercase tracking-widest rounded hover:bg-red-50 disabled:opacity-40">
                        Eliminar los {{ $mensajes->total() }} {{ $f(['por_pagina' => null]) ? 'filtrados' : 'mensajes (todos)' }}
                    </button>
                    <label class="flex items-center gap-2 text-xs text-gray-600">
                        <input type="checkbox" name="incluir_relacionados" value="1" class="rounded border-gray-300 text-red-600">
                        Eliminar también el lead / consulta de usado asociado (sección Leads)
                    </label>
                </div>

            <div class="bg-white overflow-x-auto shadow-sm sm:rounded-lg">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 w-8">
                                <input type="checkbox" title="Seleccionar todos los de esta página" class="rounded border-gray-300 text-red-600"
                                       :checked="todos" @change="seleccion = $event.target.checked ? [...ids] : []">
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Formulario</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nombre</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Contacto</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Modelo</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mensaje</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($mensajes as $m)
                            <tr class="hover:bg-gray-50 cursor-pointer {{ $m->leido_at ? '' : 'bg-yellow-50 font-semibold' }}" onclick="window.location='{{ route('admin.mensajes.show', $m) }}'"
                                :class="seleccion.includes({{ $m->id }}) ? '!bg-red-50' : ''">
                                <td class="px-4 py-3" onclick="event.stopPropagation()">
                                    <input type="checkbox" name="ids[]" value="{{ $m->id }}" x-model.number="seleccion" class="rounded border-gray-300 text-red-600">
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">{{ $m->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 text-sm whitespace-nowrap"><span class="inline-flex rounded bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">{{ $m->etiquetaFormulario() }}</span></td>
                                <td class="px-4 py-3 text-sm text-gray-900">
                                    <a href="{{ route('admin.mensajes.show', $m) }}" class="hover:underline">{{ $m->nombre ?: '—' }}</a>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">
                                    <div>{{ $m->email }}</div>
                                    <div class="text-gray-500">{{ $m->telefono }}</div>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $m->modelo }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600 font-normal max-w-xs truncate">{{ \Illuminate\Support\Str::limit($m->mensaje, 80) }}</td>
                                <td class="px-4 py-3 text-xs whitespace-nowrap">
                                    @if($m->email_enviado === true)
                                        <span class="text-green-700">Enviado</span>
                                    @elseif($m->email_enviado === false)
                                        <span class="text-red-700 font-semibold">Falló</span>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-sm text-gray-500">No hay mensajes con estos filtros.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            </form>

            <div class="mt-4">
                {{ $mensajes->links() }}
            </div>
        </div>
    </div>
@endsection
