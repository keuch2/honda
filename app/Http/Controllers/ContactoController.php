<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use App\Services\FormularioRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactoController extends Controller
{
    public const DIVISIONES = [
        'ventas' => 'Ventas',
        'postventa' => 'Servicios',
        'repuestos' => 'Repuestos',
        'rrhh' => 'Recursos Humanos',
    ];

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'telefono' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
            'division' => ['required', 'in:'.implode(',', array_keys(self::DIVISIONES))],
            'mensaje' => ['required', 'string', 'max:5000'],
        ], [], [
            'nombre' => 'nombre', 'telefono' => 'teléfono', 'email' => 'email', 'division' => 'división', 'mensaje' => 'mensaje',
        ]);

        $division = self::DIVISIONES[$data['division']];

        $mensaje = FormularioRecorder::registrar('contacto', $request);

        if (! $mensaje) {
            return back()->withInput()->with('error', 'No pudimos enviar tu mensaje. Por favor intentá de nuevo o llamanos.');
        }

        FormularioRecorder::notificar($mensaje, SiteSetting::get('email_contacto'), function ($destino) use ($data, $division) {
            Mail::raw(
                "Nuevo mensaje desde el formulario de Contacto\n\n".
                "Nombre: {$data['nombre']}\n".
                "Email: {$data['email']}\n".
                "Teléfono: {$data['telefono']}\n".
                "División: {$division}\n\n".
                "Mensaje:\n{$data['mensaje']}\n",
                function ($message) use ($destino, $data, $division) {
                    $message->to($destino)
                        ->replyTo($data['email'], $data['nombre'])
                        ->subject("Contacto web - {$division} - {$data['nombre']}");
                }
            );
        });

        return back()->with('success', 'Mensaje enviado correctamente. Te responderemos a la brevedad.');
    }
}
