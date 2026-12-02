<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Google reCAPTCHA (v2 checkbox or v3 score), configured from
 * Admin > Configuración > Anti-spam (SiteSetting group "recaptcha").
 */
class Recaptcha
{
    public const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    public static function config(): array
    {
        try {
            $s = SiteSetting::getGroup('recaptcha');
        } catch (\Throwable) {
            $s = [];
        }

        return [
            'enabled' => ($s['recaptcha_enabled'] ?? '0') === '1',
            'version' => ($s['recaptcha_version'] ?? 'v3') === 'v2' ? 'v2' : 'v3',
            'site_key' => (string) ($s['recaptcha_site_key'] ?? ''),
            'secret_key' => self::decrypt($s['recaptcha_secret_key'] ?? null),
            'min_score' => is_numeric($s['recaptcha_min_score'] ?? null) ? (float) $s['recaptcha_min_score'] : 0.5,
        ];
    }

    /** Active only when switched on AND both keys are present. */
    public static function activo(): bool
    {
        $c = self::config();

        return $c['enabled'] && $c['site_key'] !== '' && $c['secret_key'] !== '';
    }

    /**
     * Verify a token with Google.
     *
     * @return array{ok: bool, error: ?string, score: ?float, hostname: ?string, action: ?string, codes: array, red: bool}
     *                                                                                                                     `red` = true when Google couldn't be reached (callers may fail open).
     */
    public static function verificar(?string $token, ?string $ip, ?array $config = null): array
    {
        $c = $config ?? self::config();
        $base = ['ok' => false, 'error' => null, 'score' => null, 'hostname' => null, 'action' => null, 'codes' => [], 'red' => false];

        if (! $token) {
            return array_merge($base, ['error' => 'Falta la verificación anti-spam.', 'codes' => ['missing-input-response']]);
        }

        try {
            $r = Http::asForm()->timeout(8)->post(self::VERIFY_URL, array_filter([
                'secret' => $c['secret_key'],
                'response' => $token,
                'remoteip' => $ip,
            ]))->json();
        } catch (\Throwable $e) {
            return array_merge($base, ['error' => 'No se pudo contactar a Google: '.$e->getMessage(), 'red' => true]);
        }

        if (! is_array($r)) {
            return array_merge($base, ['error' => 'Respuesta inválida de Google.', 'red' => true]);
        }

        $res = array_merge($base, [
            'score' => isset($r['score']) ? (float) $r['score'] : null,
            'hostname' => $r['hostname'] ?? null,
            'action' => $r['action'] ?? null,
            'codes' => $r['error-codes'] ?? [],
        ]);

        if (empty($r['success'])) {
            return array_merge($res, ['error' => self::explicar($res['codes'])]);
        }

        if ($c['version'] === 'v3' && $res['score'] !== null && $res['score'] < $c['min_score']) {
            return array_merge($res, ['error' => "Puntaje {$res['score']} menor al mínimo {$c['min_score']} (probable bot)."]);
        }

        return array_merge($res, ['ok' => true]);
    }

    public static function explicar(array $codes): string
    {
        $map = [
            'missing-input-secret' => 'Falta la clave secreta.',
            'invalid-input-secret' => 'La clave secreta es incorrecta.',
            'missing-input-response' => 'Falta la verificación anti-spam.',
            'invalid-input-response' => 'La verificación no es válida (clave del sitio y clave secreta de proyectos distintos, o token inválido).',
            'timeout-or-duplicate' => 'La verificación expiró o ya fue usada. Volvé a intentar.',
            'bad-request' => 'Solicitud inválida a Google.',
            'browser-error' => 'Error del navegador al verificar.',
        ];

        return implode(' ', array_map(fn ($c) => $map[$c] ?? $c, $codes)) ?: 'Verificación rechazada por Google.';
    }

    private static function decrypt(?string $v): string
    {
        if (! $v) {
            return '';
        }

        try {
            return Crypt::decryptString($v);
        } catch (\Throwable) {
            return '';
        }
    }
}
