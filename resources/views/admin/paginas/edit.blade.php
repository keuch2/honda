@extends('layouts.app')

@section('content')
    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="mb-6 flex items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Editar página: {{ $definicion['nombre'] }}</h1>
                    <p class="text-sm text-gray-500">Si dejás un texto vacío, se restaura el texto original.</p>
                </div>
                <a href="{{ route($definicion['ruta']) }}" target="_blank" class="shrink-0 text-sm text-gray-600 hover:text-gray-900">Ver página ↗</a>
            </div>

            @if(session('status'))
                <div class="mb-6 rounded-md bg-green-50 p-4">
                    <p class="text-sm text-green-700">{{ session('status') }}</p>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 rounded-md bg-red-50 p-4">
                    <ul class="text-sm text-red-700 list-disc pl-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.paginas.update', $slug) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                @foreach($definicion['secciones'] as $seccion => $campos)
                    <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-5">
                        <h2 class="text-lg font-medium text-gray-900">{{ $seccion }}</h2>

                        @foreach($campos as $key => $campo)
                            <div>
                                <label for="{{ $key }}" class="block text-sm font-medium text-gray-700">{{ $campo['label'] }}</label>

                                @if($campo['type'] === 'image')
                                    @if($url = $pagina->imagenUrl($key))
                                        <div class="mt-2 mb-3">
                                            <img src="{{ $url }}" alt="" class="h-40 w-auto rounded border object-cover">
                                        </div>
                                    @else
                                        <p class="mt-1 mb-2 text-sm text-gray-500">Sin imagen.</p>
                                    @endif
                                    <input type="file" name="{{ $key }}" id="{{ $key }}" accept="image/*"
                                           class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-red-50 file:text-red-700 hover:file:bg-red-100">
                                    <p class="mt-1 text-xs text-gray-500">Dejá en blanco para mantener la imagen actual. JPG, PNG, WEBP. Máximo 5MB.</p>
                                    @if($pagina->esPersonalizado($key))
                                        <label class="mt-2 flex items-center gap-2">
                                            <input type="checkbox" name="{{ $key }}_restablecer" value="1" class="rounded border-gray-300 text-red-600">
                                            <span class="text-xs text-gray-600">{{ $campo['default'] ? 'Volver a la imagen original' : 'Quitar imagen' }}</span>
                                        </label>
                                    @endif
                                @elseif($campo['type'] === 'textarea')
                                    <textarea name="{{ $key }}" id="{{ $key }}" rows="{{ $campo['rows'] ?? 4 }}"
                                              class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 sm:text-sm">{{ old($key, $pagina->valor($key)) }}</textarea>
                                @else
                                    <input type="text" name="{{ $key }}" id="{{ $key }}" value="{{ old($key, $pagina->valor($key)) }}"
                                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 sm:text-sm">
                                @endif

                                @if(!empty($campo['help']))
                                    <p class="mt-1 text-xs text-gray-500">{{ $campo['help'] }}</p>
                                @endif
                                @error($key)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                @endforeach

                <div class="flex items-center justify-between">
                    <a href="{{ route('admin.paginas.index') }}" class="text-sm text-gray-600 hover:text-gray-900">← Volver a Páginas</a>
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-red-600 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
@endsection
