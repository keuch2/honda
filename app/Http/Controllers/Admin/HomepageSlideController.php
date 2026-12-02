<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomepageSlide;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomepageSlideController extends Controller
{
    public function index()
    {
        $slides = HomepageSlide::ordenados()->get();

        return view('admin.homepage.index', compact('slides'));
    }

    public function create()
    {
        return view('admin.homepage.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'imagen' => 'required|image|max:5120',
            'imagen_mobile' => 'nullable|image|max:5120',
            'imagen_alt' => 'nullable|string|max:255',
            'orden' => 'nullable|integer',
            'is_active' => 'nullable',
        ]);

        HomepageSlide::create([
            'imagen' => $request->file('imagen')->store('homepage', 'public'),
            'imagen_mobile' => $request->hasFile('imagen_mobile')
                ? $request->file('imagen_mobile')->store('homepage', 'public')
                : null,
            'imagen_alt' => $request->input('imagen_alt'),
            'orden' => $request->input('orden', 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.homepage.index')
            ->with('status', 'Slide creado correctamente.');
    }

    public function edit(HomepageSlide $slide)
    {
        return view('admin.homepage.edit', compact('slide'));
    }

    public function update(Request $request, HomepageSlide $slide): RedirectResponse
    {
        $request->validate([
            'imagen' => 'nullable|image|max:5120',
            'imagen_mobile' => 'nullable|image|max:5120',
            'quitar_imagen_mobile' => 'nullable',
            'imagen_alt' => 'nullable|string|max:255',
            'orden' => 'nullable|integer',
            'is_active' => 'nullable',
        ]);

        if ($request->hasFile('imagen')) {
            $this->deleteUploadedImage($slide->imagen);
            $slide->imagen = $request->file('imagen')->store('homepage', 'public');
        }

        if ($request->hasFile('imagen_mobile')) {
            $this->deleteUploadedImage($slide->imagen_mobile);
            $slide->imagen_mobile = $request->file('imagen_mobile')->store('homepage', 'public');
        } elseif ($request->boolean('quitar_imagen_mobile')) {
            $this->deleteUploadedImage($slide->imagen_mobile);
            $slide->imagen_mobile = null;
        }

        $slide->imagen_alt = $request->input('imagen_alt');
        $slide->orden = $request->input('orden', 0);
        $slide->is_active = $request->boolean('is_active', true);
        $slide->save();

        return redirect()->route('admin.homepage.index')
            ->with('status', 'Slide actualizado correctamente.');
    }

    public function destroy(HomepageSlide $slide): RedirectResponse
    {
        $this->deleteUploadedImage($slide->imagen);
        $this->deleteUploadedImage($slide->imagen_mobile);
        $slide->delete();

        return redirect()->route('admin.homepage.index')
            ->with('status', 'Slide eliminado correctamente.');
    }

    /**
     * Only remove files uploaded to the public disk; legacy slides point
     * at shared assets under public/ that other pages may still use.
     */
    private function deleteUploadedImage(?string $imagen): void
    {
        if (! $imagen || str_starts_with($imagen, 'assets/')) {
            return;
        }

        $path = storage_path('app/public/'.$imagen);

        if (file_exists($path)) {
            unlink($path);
        }
    }
}
