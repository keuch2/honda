<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pagina;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaginaController extends Controller
{
    public function index()
    {
        $paginas = Pagina::definiciones();

        return view('admin.paginas.index', compact('paginas'));
    }

    public function edit(string $slug)
    {
        $definicion = Pagina::definicion($slug) ?? abort(404);
        $pagina = Pagina::para($slug);

        return view('admin.paginas.edit', compact('slug', 'definicion', 'pagina'));
    }

    public function update(Request $request, string $slug): RedirectResponse
    {
        Pagina::definicion($slug) ?? abort(404);
        $campos = Pagina::campos($slug);

        $rules = [];
        foreach ($campos as $key => $campo) {
            $rules[$key] = $campo['type'] === 'image'
                ? ['nullable', 'image', 'max:5120']
                : ['nullable', 'string', $campo['type'] === 'textarea' ? 'max:10000' : 'max:500'];
        }
        $request->validate($rules, [], collect($campos)->map(fn ($c) => $c['label'])->all());

        $pagina = Pagina::firstOrNew(['slug' => $slug]);
        $contenido = $pagina->contenido ?? [];

        foreach ($campos as $key => $campo) {
            if ($campo['type'] === 'image') {
                if ($request->hasFile($key)) {
                    $this->deleteUploaded($contenido[$key] ?? null);
                    $contenido[$key] = $request->file($key)->store('paginas', 'public');
                } elseif ($request->boolean("{$key}_restablecer")) {
                    $this->deleteUploaded($contenido[$key] ?? null);
                    unset($contenido[$key]);
                }

                continue;
            }

            $valor = trim((string) $request->input($key, ''));
            // Store only values that differ from the default, so defaults can evolve in code.
            if ($valor === '' || $valor === str_replace("\r\n", "\n", (string) $campo['default'])) {
                unset($contenido[$key]);
            } else {
                $contenido[$key] = str_replace("\r\n", "\n", $valor);
            }
        }

        $pagina->contenido = $contenido;
        $pagina->save();

        return redirect()->route('admin.paginas.edit', $slug)
            ->with('status', 'Página actualizada correctamente.');
    }

    private function deleteUploaded(?string $path): void
    {
        if ($path && str_starts_with($path, 'paginas/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
