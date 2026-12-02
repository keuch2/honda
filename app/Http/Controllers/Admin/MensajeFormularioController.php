<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\MensajeFormulario;
use App\Models\UsadoInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MensajeFormularioController extends Controller
{
    private const FILTROS = ['formulario', 'estado', 'modelo', 'desde', 'hasta', 'q'];

    public function index(Request $request)
    {
        $filtros = $request->only(self::FILTROS);
        $porPagina = in_array((int) $request->input('por_pagina'), [25, 50, 100, 200], true) ? (int) $request->input('por_pagina') : 25;
        if ($porPagina !== 25) {
            $filtros['por_pagina'] = $porPagina;
        }

        $mensajes = MensajeFormulario::filtrar($filtros)
            ->latest()
            ->paginate($porPagina)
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

    /**
     * Bulk delete: either the checked ids, or every message matching the
     * current filters (modo=filtrados). Optionally also deletes the linked
     * Lead / UsadoInquiry records so spam disappears from those sections too.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $request->validate([
            'modo' => ['required', 'in:seleccionados,filtrados'],
            'ids' => ['required_if:modo,seleccionados', 'array'],
            'ids.*' => ['integer'],
        ], ['ids.required_if' => 'No seleccionaste ningún mensaje.']);

        $filtros = $request->only(self::FILTROS);

        $query = $request->input('modo') === 'filtrados'
            ? MensajeFormulario::filtrar($filtros)
            : MensajeFormulario::whereIn('id', $request->input('ids', []));

        $conRelacionados = $request->boolean('incluir_relacionados');
        $eliminados = 0;
        $relacionados = 0;

        DB::transaction(function () use ($query, $conRelacionados, &$eliminados, &$relacionados) {
            $query->select(['id', 'lead_id', 'usado_inquiry_id'])->chunkById(200, function ($lote) use ($conRelacionados, &$eliminados, &$relacionados) {
                if ($conRelacionados) {
                    $relacionados += Lead::whereIn('id', $lote->pluck('lead_id')->filter())->delete();
                    $relacionados += UsadoInquiry::whereIn('id', $lote->pluck('usado_inquiry_id')->filter())->delete();
                }
                $eliminados += MensajeFormulario::whereIn('id', $lote->pluck('id'))->delete();
            });
        });

        $texto = "{$eliminados} mensaje(s) eliminados.";
        if ($conRelacionados) {
            $texto .= " También se eliminaron {$relacionados} lead(s)/consulta(s) asociados.";
        }

        return redirect()->route('admin.mensajes.index', array_filter($filtros, fn ($v) => $v !== null && $v !== ''))
            ->with('status', $texto);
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
