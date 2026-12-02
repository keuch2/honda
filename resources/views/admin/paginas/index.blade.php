@extends('layouts.app')

@section('content')
    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="mb-6">
                <h1 class="text-2xl font-semibold text-gray-900">Páginas</h1>
                <p class="text-sm text-gray-500">Editá los textos e imágenes de las páginas institucionales del sitio.</p>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg divide-y">
                @foreach($paginas as $slug => $pagina)
                    <div class="flex items-center justify-between p-6">
                        <div>
                            <h2 class="text-lg font-medium text-gray-900">{{ $pagina['nombre'] }}</h2>
                            <a href="{{ route($pagina['ruta']) }}" target="_blank" class="text-sm text-gray-500 hover:text-gray-700">{{ route($pagina['ruta']) }} ↗</a>
                        </div>
                        <a href="{{ route('admin.paginas.edit', $slug) }}" class="inline-flex items-center px-4 py-2 bg-red-600 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700">Editar</a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
