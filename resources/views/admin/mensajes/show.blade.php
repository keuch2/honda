@extends('layouts.app')

@section('content')
    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="mb-6">
                <a href="{{ url()->previous() !== url()->current() && str_contains(url()->previous(), '/admin/mensajes') ? url()->previous() : route('admin.mensajes.index') }}" class="text-sm text-gray-600 hover:text-gray-900">← Volver a Mensajes formularios</a>
                <h1 class="mt-2 text-2xl font-semibold text-gray-900">{{ $mensaje->nombre ?: 'Mensaje sin nombre' }}</h1>
                <p class="text-sm text-gray-500">
                    <span class="inline-flex rounded bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">{{ $mensaje->etiquetaFormulario() }}</span>
                    · {{ $mensaje->created_at->format('d/m/Y H:i') }}
                </p>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-6">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @if($mensaje->email)
                        <div>
                            <dt class="text-xs font-medium text-gray-500 uppercase">Email</dt>
                            <dd class="mt-1 text-sm"><a href="mailto:{{ $mensaje->email }}" class="text-red-700 hover:underline">{{ $mensaje->email }}</a></dd>
                        </div>
                    @endif
                    @if($mensaje->telefono)
                        <div>
                            <dt class="text-xs font-medium text-gray-500 uppercase">Teléfono</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ $mensaje->telefono }}
                                @php $wa = preg_replace('/\D/', '', $mensaje->telefono); @endphp
                                @if(strlen($wa) >= 8)
                                    · <a href="https://wa.me/{{ $wa }}" target="_blank" class="text-green-700 hover:underline">WhatsApp</a>
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>

                <div>
                    <h2 class="text-sm font-semibold text-gray-900 mb-2">Datos enviados</h2>
                    <dl class="divide-y divide-gray-100 border border-gray-100 rounded">
                        @foreach($mensaje->datos ?? [] as $campo => $valor)
                            <div class="grid grid-cols-3 gap-4 px-4 py-2">
                                <dt class="text-sm font-medium text-gray-500">{{ \App\Models\MensajeFormulario::ETIQUETAS_CAMPOS[$campo] ?? ucfirst(str_replace('_', ' ', $campo)) }}</dt>
                                <dd class="col-span-2 text-sm text-gray-900 whitespace-pre-line break-words">{{ is_array($valor) ? json_encode($valor, JSON_UNESCAPED_UNICODE) : $valor }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>

                <div class="text-sm text-gray-600 space-y-1 border-t pt-4">
                    <p><span class="font-medium">Email de notificación:</span>
                        @if($mensaje->email_enviado === true)
                            <span class="text-green-700">enviado a {{ $mensaje->email_destino }}</span>
                        @elseif($mensaje->email_enviado === false)
                            <span class="text-red-700">falló al enviar a {{ $mensaje->email_destino }}</span>
                        @else
                            <span class="text-gray-500">{{ $mensaje->email_error ?: 'no registrado (mensaje importado del historial)' }}</span>
                        @endif
                    </p>
                    @if($mensaje->email_enviado === false && $mensaje->email_error)
                        <p class="text-xs text-red-700 break-words">{{ $mensaje->email_error }}</p>
                    @endif
                    @if($mensaje->landingPage)
                        <p><span class="font-medium">Landing page:</span> {{ $mensaje->landingPage->titulo }}</p>
                    @endif
                    @if($mensaje->usadoInquiry?->usado)
                        <p><span class="font-medium">Usado:</span> <a href="{{ route('admin.usados.edit', $mensaje->usadoInquiry->usado) }}" class="text-red-700 hover:underline">{{ $mensaje->usadoInquiry->usado->displayName() }}</a></p>
                    @endif
                    @if($mensaje->lead_id)
                        <p><span class="font-medium">Lead:</span> <a href="{{ route('admin.leads.show', $mensaje->lead_id) }}" class="text-red-700 hover:underline">#{{ $mensaje->lead_id }}</a></p>
                    @endif
                    @if($mensaje->origen_url)
                        <p class="break-all"><span class="font-medium">Página de origen:</span> {{ $mensaje->origen_url }}</p>
                    @endif
                    @if($mensaje->ip_address)
                        <p><span class="font-medium">IP:</span> {{ $mensaje->ip_address }}</p>
                    @endif
                </div>

                <div class="flex items-center justify-between border-t pt-4">
                    <form method="POST" action="{{ route('admin.mensajes.no-leido', $mensaje) }}">
                        @csrf
                        <button type="submit" class="text-sm text-gray-600 hover:text-gray-900">Marcar como no leído</button>
                    </form>
                    <form method="POST" action="{{ route('admin.mensajes.destroy', $mensaje) }}" onsubmit="return confirm('¿Eliminar este mensaje? No se puede deshacer.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-sm text-red-600 hover:text-red-800">Eliminar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
