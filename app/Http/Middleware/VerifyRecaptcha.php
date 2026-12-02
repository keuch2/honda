<?php

namespace App\Http\Middleware;

use App\Services\Recaptcha;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects public form submissions that fail Google reCAPTCHA. No-op while
 * reCAPTCHA is disabled or missing keys. If Google can't be reached the
 * request is let through (and logged) so real leads aren't lost.
 */
class VerifyRecaptcha
{
    public const MENSAJE = 'No pudimos verificar que no sos un robot. Por favor intentá de nuevo.';

    public function handle(Request $request, Closure $next): Response
    {
        if (! Recaptcha::activo()) {
            return $next($request);
        }

        $r = Recaptcha::verificar($request->input('g-recaptcha-response'), $request->ip());

        if ($r['ok']) {
            return $next($request);
        }

        if ($r['red']) {
            Log::warning('reCAPTCHA: Google no disponible, se acepta el envío', ['path' => $request->path(), 'error' => $r['error']]);

            return $next($request);
        }

        Log::info('reCAPTCHA rechazó un envío', ['path' => $request->path(), 'ip' => $request->ip(), 'score' => $r['score'], 'codes' => $r['codes']]);

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => self::MENSAJE, 'errors' => ['recaptcha' => [self::MENSAJE]]], 422);
        }

        return back()->withInput($request->except('g-recaptcha-response'))->withErrors(['recaptcha' => self::MENSAJE]);
    }
}
