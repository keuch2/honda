<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MensajeFormulario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MensajeFormularioController extends Controller
{
    private const FILTROS = ['formulario', 'estado', 'modelo', 'desde', 'hasta', 'q'];

    public function index(Request $request)
    {
        $filtros = $request->only(self::FILTROS);

        $mensajes = MensajeFormulario::filtrar($filtros)
            ->latest()
            ->paginate(25)
            ->withQueryString();

        // Counts per form (ignoring the form filter itself) for the tabs.
        $conteos = MensajeFormulario::filtrar(array_merge($filtros, ['formulario' => null]))
            ->selectRaw('formulario, count(*) as total, sum(case when leido_at is null then 1 else 0 end) as sin_leer')
            ->groupBy('formulario')
            ->get()
            ->keyBy('formulario');

        $formularios = collect(MensajeFormulario::FORMULARIOS)
            ->union($conteos->keys()->mapWithKeys(fn ($k) => [$k => ucfirst(str_replace('-', ' ', $k))]));

        return view('admin.mensajes.index', compact('mensajes', 'filtros', 'conteos', 'formularios'));
    }

    public function show(MensajeFormulario $mensaje)
    {
        if (! $mensaje->leido_at) {
            $mensaje->forceFill(['leido_at' => now()])->save();
        }

        $mensaje->load(['landingPage', 'usadoInquiry.usado']);

        return view('admin.mensajes.show', compact('mensaje'));
    }

    public function marcarNoLeido(MensajeFormulario $mensaje): RedirectResponse
    {
        $mensaje->forceFill(['leido_at' => null])->save();

        return redirect()->route('admin.mensajes.index')->with('status', 'Mensaje marcado como no leído.');
    }

    public function marcarTodosLeidos(Request $request): RedirectResponse
    {
        $n = MensajeFormulario::filtrar($request->only(self::FILTROS))->whereNull('leido_at')->update(['leido_at' => now()]);

        return back()->with('status', "{$n} mensaje(s) marcados como leídos.");
    }

    public function destroy(MensajeFormulario $mensaje): RedirectResponse
    {
        $mensaje->delete();

        return redirect()->route('admin.mensajes.index')->with('status', 'Mensaje eliminado.');
    }

    public function export(Request $request): StreamedResponse
    {
        $query = MensajeFormulario::filtrar($request->only(self::FILTROS))->latest();
        $nombre = 'mensajes-formularios-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel opens UTF-8 correctly
            fputcsv($out, ['ID', 'Fecha', 'Formulario', 'Nombre', 'Email', 'Teléfono', 'Modelo', 'Mensaje', 'Otros campos', 'Email enviado', 'Leído', 'Página de origen']);

            $query->chunk(500, function ($mensajes) use ($out) {
                foreach ($mensajes as $m) {
                    $otros = collect($m->datos ?? [])
                        ->except(['nombre', 'email', 'telefono', 'modelo', 'mensaje', 'comentarios'])
                        ->map(fn ($v, $k) => $k.': '.(is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v))
                        ->implode(' | ');

                    fputcsv($out, array_map([self::class, 'csvSeguro'], [
                        $m->id,
                        $m->created_at?->format('Y-m-d H:i'),
                        $m->etiquetaFormulario(),
                        $m->nombre,
                        $m->email,
                        $m->telefono,
                        $m->modelo,
                        $m->mensaje,
                        $otros,
                        match ($m->email_enviado) {
                            true => 'Sí', false => 'Falló', default => '-'
                        },
                        $m->leido_at ? 'Sí' : 'No',
                        $m->origen_url,
                    ]));
                }
            });

            fclose($out);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutralize spreadsheet formula injection from visitor-supplied values. */
    private static function csvSeguro(mixed $v): mixed
    {
        return is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$v : $v;
    }
}
