<?php

namespace App\Services;

use App\Models\MensajeFormulario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Stores every public form submission in mensajes_formulario and records
 * the outcome of the notification email. Never throws: a logging failure
 * must not break the visitor's submission.
 */
class FormularioRecorder
{
    private const EXCLUIR = ['_token', '_method', 'g-recaptcha-response', 'form_identifier'];

    public static function registrar(string $formulario, Request $request, array $atributos = []): ?MensajeFormulario
    {
        try {
            $datos = collect($request->except(self::EXCLUIR))
                ->reject(fn ($v) => $v === null || $v === '' || is_object($v))
                ->map(fn ($v) => is_array($v) ? $v : Str::limit((string) $v, 5000, ''))
                ->all();

            return MensajeFormulario::create(array_merge([
                'formulario' => $formulario,
                'nombre' => self::limpio(trim(($datos['nombre'] ?? '').' '.($datos['apellido'] ?? ''))),
                'email' => self::limpio($datos['email'] ?? null),
                'telefono' => self::limpio($datos['telefono'] ?? null, 60),
                'modelo' => self::limpio($datos['modelo'] ?? null),
                'mensaje' => $datos['mensaje'] ?? $datos['comentarios'] ?? null,
                'datos' => $datos,
                'origen_url' => Str::limit((string) ($request->headers->get('referer') ?? ''), 500, '') ?: null,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            ], $atributos));
        } catch (\Throwable $e) {
            Log::error('No se pudo registrar el mensaje de formulario', ['formulario' => $formulario, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Send the notification email via $send (a closure doing the Mail:: call)
     * and record the result on the message. Returns true when sent.
     */
    public static function notificar(?MensajeFormulario $mensaje, ?string $destino, callable $send): bool
    {
        if (! $destino) {
            $mensaje?->update(['email_enviado' => null, 'email_destino' => null, 'email_error' => 'Sin email de destino configurado.']);

            return false;
        }

        try {
            $send($destino);
            $mensaje?->update(['email_enviado' => true, 'email_destino' => $destino, 'email_error' => null]);

            return true;
        } catch (\Throwable $e) {
            Log::error('Error enviando email de formulario', ['formulario' => $mensaje?->formulario, 'error' => $e->getMessage()]);
            $mensaje?->update(['email_enviado' => false, 'email_destino' => $destino, 'email_error' => Str::limit($e->getMessage(), 1000)]);

            return false;
        }
    }

    private static function limpio(?string $v, int $max = 255): ?string
    {
        $v = trim((string) $v);

        return $v === '' ? null : Str::limit($v, $max, '');
    }
}
