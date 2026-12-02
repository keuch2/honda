@extends('layouts.public')

@section('title', 'VICAR S.A. - Honda Paraguay')

@section('content')
    {{-- Contenido editable desde Admin > Sitio > Páginas > Vicar (App\Models\Pagina) --}}
    <!-- Hero VICAR -->
    <section class="vicar-hero" @if($heroImg = $pagina->imagenUrl('hero_imagen')) style="background-image: url('{{ $heroImg }}');" @endif>
        <div class="container">
            <div class="vicar-hero-content">
                <h1 class="vicar-hero-title">{{ $pagina->valor('hero_titulo') }}</h1>
                <p class="vicar-hero-text">
                    {{ $pagina->valor('hero_subtitulo') }}
                </p>
            </div>
        </div>
    </section>

    <!-- Historia VICAR -->
    <section class="historia-vicar">
        <div class="container">
            <div class="historia-grid">
                <!-- Columna Izquierda: Nuestra Historia -->
                <div class="historia-contenido">
                    <h2 class="historia-titulo">{{ $pagina->valor('historia_titulo') }}</h2>

                    @foreach($pagina->parrafos('historia_texto') as $parrafo)
                        <p class="historia-texto">{!! nl2br(e($parrafo)) !!}</p>
                    @endforeach
                </div>

                <!-- Columna Derecha: Info Boxes -->
                <div class="historia-destacados">
                    @foreach([1, 2, 3] as $n)
                        <div class="destacado-box">
                            <h3 class="destacado-titulo">{{ $pagina->valor("destacado_{$n}_titulo") }}</h3>
                            <p class="destacado-texto">{!! nl2br(e($pagina->valor("destacado_{$n}_texto"))) !!}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endsection
