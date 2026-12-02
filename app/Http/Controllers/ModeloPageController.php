<?php

namespace App\Http\Controllers;

use App\Models\LandingPage;
use App\Models\Lead;
use App\Models\Modelo;
use App\Models\SiteSetting;
use App\Services\FormularioRecorder;
use App\Services\PlanifyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ModeloPageController extends Controller
{
    public function index()
    {
        $modelos = Modelo::where('is_active', true)
            ->orderBy('orden')
            ->get();

        return view('pages.modelos-dynamic', compact('modelos'));
    }

    public function show(Modelo $modelo)
    {
        if (! $modelo->is_active) {
            abort(404);
        }

        $modelo->load(['secciones' => function ($q) {
            $q->where('is_active', true)->orderBy('orden');
        }, 'secciones.slides', 'versiones.colores']);

        return view('pages.modelo-show', [
            'modelo' => $modelo,
            'currentModelo' => $modelo,
            'isLanding' => false,
        ]);
    }

    public function landing(LandingPage $landingPage)
    {
        if (! $landingPage->is_active) {
            abort(404);
        }

        $modelo = $landingPage->modelo;

        if (! $modelo) {
            abort(404);
        }

        $modelo->load(['secciones' => function ($q) {
            $q->where('is_active', true)->orderBy('orden');
        }, 'secciones.slides', 'versiones.colores']);

        return view('pages.modelo-show', [
            'modelo' => $modelo,
            'currentModelo' => $modelo,
            'isLanding' => true,
            'landingPage' => $landingPage,
        ]);
    }

    public function submitLanding(Request $request, LandingPage $landingPage)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'telefono' => 'required|string|max:50',
            'ciudad' => 'nullable|string|max:100',
        ]);

        $lead = Lead::create([
            'landing_page_id' => $landingPage->id,
            'modelo_id' => $landingPage->modelo_id,
            'nombre' => $data['nombre'],
            'email' => $data['email'],
            'telefono' => $data['telefono'],
            'ciudad' => $data['ciudad'] ?? null,
            'modelo_consultado' => $landingPage->modelo?->nombre,
            'fuente' => 'landing',
            'utm_source' => $request->input('utm_source'),
            'utm_medium' => $request->input('utm_medium'),
            'utm_campaign' => $request->input('utm_campaign'),
            'utm_content' => $request->input('utm_content'),
            'ip_address' => $request->ip(),
        ]);

        $mensaje = FormularioRecorder::registrar('landing', $request, [
            'modelo' => $lead->modelo_consultado,
            'landing_page_id' => $landingPage->id,
            'lead_id' => $lead->id,
        ]);

        FormularioRecorder::notificar($mensaje, SiteSetting::get('email_landing'), function ($emailDestino) use ($lead, $landingPage) {
            Mail::raw(
                "Nuevo lead desde Landing Page: {$landingPage->titulo}\n\n".
                "Nombre: {$lead->nombre}\n".
                "Email: {$lead->email}\n".
                "Teléfono: {$lead->telefono}\n".
                "Ciudad: {$lead->ciudad}\n".
                "Modelo: {$lead->modelo_consultado}\n".
                "Fuente: Landing Page\n".
                "UTM Source: {$lead->utm_source}\n".
                "UTM Campaign: {$lead->utm_campaign}\n",
                function ($message) use ($emailDestino, $landingPage, $lead) {
                    $message->to($emailDestino)
                        ->replyTo($lead->email, $lead->nombre)
                        ->subject("Nuevo lead - {$landingPage->titulo}");
                }
            );
        });

        PlanifyService::sendLead($lead, 'landing', $request->all());

        return back()->with('success', '¡Gracias! Un asesor se pondrá en contacto contigo a la brevedad.');
    }

    public function submitTestDrive(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'telefono' => 'required|string|max:50',
            'ciudad' => 'required|string|max:100',
            'modelo' => 'required|string|max:100',
            'comentarios' => 'nullable|string|max:1000',
        ]);

        $data['modelo'] = strtoupper($data['modelo']);
        $modelo = Modelo::where('nombre', $data['modelo'])->first();

        $lead = Lead::create([
            'landing_page_id' => $request->input('landing_page_id'),
            'modelo_id' => $modelo?->id,
            'nombre' => $data['nombre'],
            'email' => $data['email'],
            'telefono' => $data['telefono'],
            'ciudad' => $data['ciudad'],
            'modelo_consultado' => $data['modelo'],
            'fuente' => $request->input('landing_page_id') ? 'landing-testdrive' : 'testdrive',
            'comentarios' => $data['comentarios'] ?? null,
            'ip_address' => $request->ip(),
        ]);

        $mensaje = FormularioRecorder::registrar($lead->fuente, $request, [
            'modelo' => $data['modelo'],
            'landing_page_id' => $lead->landing_page_id,
            'lead_id' => $lead->id,
        ]);

        FormularioRecorder::notificar($mensaje, SiteSetting::get('email_testdrive'), function ($emailDestino) use ($data) {
            Mail::raw(
                "Nueva solicitud de Test Drive\n\n".
                "Nombre: {$data['nombre']}\nEmail: {$data['email']}\n".
                "Teléfono: {$data['telefono']}\nCiudad: {$data['ciudad']}\n".
                "Modelo: {$data['modelo']}\nComentarios: ".($data['comentarios'] ?? 'N/A'),
                function ($message) use ($emailDestino, $data) {
                    $message->to($emailDestino)->replyTo($data['email'], $data['nombre'])->subject('Nueva solicitud de Test Drive');
                }
            );
        });

        $fuente = $request->input('landing_page_id') ? 'landing-testdrive' : 'testdrive';
        PlanifyService::sendLead($lead, $fuente, $request->all());

        return response()->json(['success' => true, 'message' => '¡Solicitud enviada! Te contactaremos pronto.']);
    }

    public function submitCotizar(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'telefono' => 'required|string|max:50',
            'ciudad' => 'required|string|max:100',
            'modelo' => 'required|string|max:100',
            'comentarios' => 'nullable|string|max:1000',
        ]);

        $data['modelo'] = strtoupper($data['modelo']);
        $modelo = Modelo::where('nombre', $data['modelo'])->first();

        $lead = Lead::create([
            'landing_page_id' => $request->input('landing_page_id'),
            'modelo_id' => $modelo?->id,
            'nombre' => $data['nombre'],
            'email' => $data['email'],
            'telefono' => $data['telefono'],
            'ciudad' => $data['ciudad'],
            'modelo_consultado' => $data['modelo'],
            'fuente' => $request->input('landing_page_id') ? 'landing-cotizar' : 'cotizar',
            'comentarios' => $data['comentarios'] ?? null,
            'ip_address' => $request->ip(),
        ]);

        $mensaje = FormularioRecorder::registrar($lead->fuente, $request, [
            'modelo' => $data['modelo'],
            'landing_page_id' => $lead->landing_page_id,
            'lead_id' => $lead->id,
        ]);

        FormularioRecorder::notificar($mensaje, SiteSetting::get('email_cotizar'), function ($emailDestino) use ($data) {
            Mail::raw(
                "Nueva solicitud de Cotización\n\n".
                "Nombre: {$data['nombre']}\nEmail: {$data['email']}\n".
                "Teléfono: {$data['telefono']}\nCiudad: {$data['ciudad']}\n".
                "Modelo: {$data['modelo']}\nComentarios: ".($data['comentarios'] ?? 'N/A'),
                function ($message) use ($emailDestino, $data) {
                    $message->to($emailDestino)->replyTo($data['email'], $data['nombre'])->subject('Nueva solicitud de Cotización');
                }
            );
        });

        $fuente = $request->input('landing_page_id') ? 'landing-cotizar' : 'cotizar';
        PlanifyService::sendLead($lead, $fuente, $request->all());

        return response()->json(['success' => true, 'message' => '¡Solicitud enviada! Te contactaremos pronto.']);
    }
}
