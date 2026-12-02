<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class SettingsController extends Controller
{
    public function index()
    {
        $settings = SiteSetting::all()->groupBy('group');

        return view('admin.settings.index', compact('settings'));
    }

    public function updateTracking(Request $request): RedirectResponse
    {
        $fields = [
            'google_ads_id' => ['group' => 'tracking', 'label' => 'Google Ads ID', 'type' => 'text'],
            'google_analytics_id' => ['group' => 'tracking', 'label' => 'Google Analytics ID', 'type' => 'text'],
            'gtm_id' => ['group' => 'tracking', 'label' => 'Google Tag Manager ID', 'type' => 'text'],
            'meta_pixel_id' => ['group' => 'tracking', 'label' => 'Meta Pixel ID', 'type' => 'text'],
            'twitter_pixel_id' => ['group' => 'tracking', 'label' => 'Twitter Pixel ID', 'type' => 'text'],
            'custom_head_scripts' => ['group' => 'tracking', 'label' => 'Scripts personalizados (HEAD)', 'type' => 'textarea'],
            'custom_body_scripts' => ['group' => 'tracking', 'label' => 'Scripts personalizados (BODY)', 'type' => 'textarea'],
        ];

        foreach ($fields as $key => $meta) {
            SiteSetting::updateOrCreate(
                ['key' => $key],
                [
                    'group' => $meta['group'],
                    'value' => $request->input($key, ''),
                    'type' => $meta['type'],
                    'label' => $meta['label'],
                ]
            );
        }

        SiteSetting::clearGroupCache('tracking');

        return redirect()->route('admin.settings.index', ['tab' => 'tracking'])
            ->with('status', 'Códigos de seguimiento actualizados.');
    }

    public function updateSeo(Request $request): RedirectResponse
    {
        $fields = [
            'seo_default_title' => ['label' => 'Título por defecto', 'type' => 'text'],
            'seo_default_description' => ['label' => 'Descripción por defecto', 'type' => 'textarea'],
            'seo_default_keywords' => ['label' => 'Keywords por defecto', 'type' => 'text'],
            'seo_og_image' => ['label' => 'Imagen OG por defecto', 'type' => 'text'],
            'seo_robots' => ['label' => 'Directiva robots', 'type' => 'text'],
        ];

        foreach ($fields as $key => $meta) {
            SiteSetting::updateOrCreate(
                ['key' => $key],
                [
                    'group' => 'seo',
                    'value' => $request->input($key, ''),
                    'type' => $meta['type'],
                    'label' => $meta['label'],
                ]
            );
        }

        SiteSetting::clearGroupCache('seo');

        return redirect()->route('admin.settings.index', ['tab' => 'seo'])
            ->with('status', 'Configuración SEO actualizada.');
    }

    public function updateEmails(Request $request): RedirectResponse
    {
        $fields = [
            'email_testdrive' => ['label' => 'Email destino Test Drive', 'type' => 'text'],
            'email_cotizar' => ['label' => 'Email destino Cotizar', 'type' => 'text'],
            'email_contacto' => ['label' => 'Email destino Contacto', 'type' => 'text'],
            'email_landing' => ['label' => 'Email destino Landing Pages', 'type' => 'text'],
        ];

        foreach ($fields as $key => $meta) {
            SiteSetting::updateOrCreate(
                ['key' => $key],
                [
                    'group' => 'emails',
                    'value' => $request->input($key, ''),
                    'type' => $meta['type'],
                    'label' => $meta['label'],
                ]
            );
        }

        SiteSetting::clearGroupCache('emails');

        return redirect()->route('admin.settings.index', ['tab' => 'emails'])
            ->with('status', 'Emails de destino actualizados.');
    }

    public function updateForms(Request $request): RedirectResponse
    {
        $fields = [
            'form_testdrive_fields' => ['label' => 'Campos formulario Test Drive', 'type' => 'json'],
            'form_cotizar_fields' => ['label' => 'Campos formulario Cotizar', 'type' => 'json'],
            'form_landing_fields' => ['label' => 'Campos formulario Landing Pages', 'type' => 'json'],
        ];

        foreach ($fields as $key => $meta) {
            SiteSetting::updateOrCreate(
                ['key' => $key],
                [
                    'group' => 'forms',
                    'value' => $request->input($key, ''),
                    'type' => $meta['type'],
                    'label' => $meta['label'],
                ]
            );
        }

        SiteSetting::clearGroupCache('forms');

        return redirect()->route('admin.settings.index', ['tab' => 'forms'])
            ->with('status', 'Configuración de formularios actualizada.');
    }

    public function updateIntegrations(Request $request): RedirectResponse
    {
        $toggles = [
            'planify_enabled_testdrive' => ['label' => 'Planify activo para Test Drive', 'type' => 'boolean'],
            'planify_enabled_cotizar' => ['label' => 'Planify activo para Cotizar', 'type' => 'boolean'],
            'planify_enabled_landing' => ['label' => 'Planify activo para Landing Pages', 'type' => 'boolean'],
        ];

        foreach ($toggles as $key => $meta) {
            SiteSetting::updateOrCreate(
                ['key' => $key],
                [
                    'group' => 'integrations',
                    'value' => $request->has($key) ? '1' : '0',
                    'type' => $meta['type'],
                    'label' => $meta['label'],
                ]
            );
        }

        SiteSetting::updateOrCreate(
            ['key' => 'planify_api_url'],
            [
                'group' => 'integrations',
                'value' => $request->input('planify_api_url', 'https://planifypy.herokuapp.com/callbacks/create'),
                'type' => 'text',
                'label' => 'Planify API URL',
            ]
        );

        $mappings = [
            'testdrive' => 'Planify Mapping Test Drive',
            'cotizar' => 'Planify Mapping Cotizar',
            'landing' => 'Planify Mapping Landing',
        ];

        foreach ($mappings as $type => $label) {
            $mapData = $request->input("planify_map_{$type}", []);
            SiteSetting::updateOrCreate(
                ['key' => "planify_mapping_{$type}"],
                [
                    'group' => 'integrations',
                    'value' => json_encode(is_array($mapData) ? $mapData : []),
                    'type' => 'json',
                    'label' => $label,
                ]
            );
        }

        SiteSetting::clearGroupCache('integrations');

        return redirect()->route('admin.settings.index', ['tab' => 'integrations'])
            ->with('status', 'Configuración de integraciones actualizada.');
    }

    public function updateWhatsapp(Request $request): RedirectResponse
    {
        SiteSetting::updateOrCreate(
            ['key' => 'whatsapp_number'],
            [
                'group' => 'general',
                'value' => $request->input('whatsapp_number', ''),
                'type' => 'text',
                'label' => 'Número de WhatsApp',
            ]
        );

        SiteSetting::updateOrCreate(
            ['key' => 'whatsapp_message'],
            [
                'group' => 'general',
                'value' => $request->input('whatsapp_message', ''),
                'type' => 'text',
                'label' => 'Mensaje predeterminado WhatsApp',
            ]
        );

        SiteSetting::clearGroupCache('general');

        return redirect()->route('admin.settings.index', ['tab' => 'whatsapp'])
            ->with('status', 'Configuración de WhatsApp actualizada.');
    }

    public function updateSmtp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'smtp_host' => ['nullable', 'string', 'max:255', 'required_if:smtp_enabled,1'],
            'smtp_port' => ['nullable', 'integer', 'between:1,65535', 'required_if:smtp_enabled,1'],
            'smtp_encryption' => ['nullable', 'in:tls,ssl,none'],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'smtp_from_address' => ['nullable', 'email', 'max:255', 'required_if:smtp_enabled,1'],
            'smtp_from_name' => ['nullable', 'string', 'max:255'],
        ]);

        $fields = [
            'smtp_enabled' => ['label' => 'Usar SMTP personalizado', 'type' => 'boolean', 'value' => $request->boolean('smtp_enabled') ? '1' : '0'],
            'smtp_host' => ['label' => 'Servidor SMTP', 'type' => 'text', 'value' => $data['smtp_host'] ?? ''],
            'smtp_port' => ['label' => 'Puerto SMTP', 'type' => 'text', 'value' => (string) ($data['smtp_port'] ?? '')],
            'smtp_encryption' => ['label' => 'Encriptación SMTP', 'type' => 'text', 'value' => $data['smtp_encryption'] ?? 'tls'],
            'smtp_username' => ['label' => 'Usuario SMTP', 'type' => 'text', 'value' => $data['smtp_username'] ?? ''],
            'smtp_from_address' => ['label' => 'Email remitente', 'type' => 'text', 'value' => $data['smtp_from_address'] ?? ''],
            'smtp_from_name' => ['label' => 'Nombre remitente', 'type' => 'text', 'value' => $data['smtp_from_name'] ?? ''],
        ];

        // Password: blank keeps the stored one; "clear" checkbox removes it.
        if ($request->boolean('smtp_password_clear')) {
            $fields['smtp_password'] = ['label' => 'Contraseña SMTP', 'type' => 'password', 'value' => ''];
        } elseif (filled($data['smtp_password'] ?? null)) {
            $fields['smtp_password'] = ['label' => 'Contraseña SMTP', 'type' => 'password', 'value' => Crypt::encryptString($data['smtp_password'])];
        }

        foreach ($fields as $key => $meta) {
            SiteSetting::updateOrCreate(
                ['key' => $key],
                [
                    'group' => 'smtp',
                    'value' => $meta['value'],
                    'type' => $meta['type'],
                    'label' => $meta['label'],
                ]
            );
        }

        SiteSetting::clearGroupCache('smtp');

        return redirect()->route('admin.settings.index', ['tab' => 'smtp'])
            ->with('status', 'Configuración SMTP actualizada.');
    }

    public function updateRecaptcha(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'recaptcha_version' => ['required', 'in:v2,v3'],
            'recaptcha_site_key' => ['nullable', 'string', 'max:255', 'required_if:recaptcha_enabled,1'],
            'recaptcha_secret_key' => ['nullable', 'string', 'max:255'],
            'recaptcha_min_score' => ['nullable', 'numeric', 'between:0,1'],
        ], [
            'recaptcha_site_key.required_if' => 'Para activar reCAPTCHA cargá la clave del sitio.',
        ]);

        $secretGuardada = SiteSetting::where('key', 'recaptcha_secret_key')->value('value');
        if ($request->boolean('recaptcha_enabled') && blank($data['recaptcha_secret_key'] ?? null) && blank($secretGuardada)) {
            return back()->withInput()->withErrors(['recaptcha_secret_key' => 'Para activar reCAPTCHA cargá la clave secreta.']);
        }

        $fields = [
            'recaptcha_enabled' => ['Proteger formularios con reCAPTCHA', 'boolean', $request->boolean('recaptcha_enabled') ? '1' : '0'],
            'recaptcha_version' => ['Versión de reCAPTCHA', 'text', $data['recaptcha_version']],
            'recaptcha_site_key' => ['Clave del sitio reCAPTCHA', 'text', trim($data['recaptcha_site_key'] ?? '')],
            'recaptcha_min_score' => ['Puntaje mínimo reCAPTCHA v3', 'text', (string) ($data['recaptcha_min_score'] ?? '0.5')],
        ];
        if (filled($data['recaptcha_secret_key'] ?? null)) {
            $fields['recaptcha_secret_key'] = ['Clave secreta reCAPTCHA', 'password', Crypt::encryptString(trim($data['recaptcha_secret_key']))];
        }

        foreach ($fields as $key => [$label, $type, $value]) {
            SiteSetting::updateOrCreate(['key' => $key], ['group' => 'recaptcha', 'value' => $value, 'type' => $type, 'label' => $label]);
        }

        SiteSetting::clearGroupCache('recaptcha');

        return redirect()->route('admin.settings.index', ['tab' => 'recaptcha'])
            ->with('status', 'Configuración anti-spam actualizada.');
    }

    /** Verify a token obtained in the admin page with the typed (or saved) keys. */
    public function testRecaptcha(Request $request): JsonResponse
    {
        $data = $request->validate([
            'recaptcha_version' => ['required', 'in:v2,v3'],
            'recaptcha_site_key' => ['required', 'string'],
            'recaptcha_secret_key' => ['nullable', 'string'],
            'recaptcha_min_score' => ['nullable', 'numeric', 'between:0,1'],
            'token' => ['required', 'string'],
        ], ['token.required' => 'No se obtuvo respuesta de Google con esa clave del sitio.']);

        $secret = filled($data['recaptcha_secret_key'] ?? null)
            ? trim($data['recaptcha_secret_key'])
            : \App\Services\Recaptcha::config()['secret_key'];

        if ($secret === '') {
            return response()->json(['ok' => false, 'mensaje' => 'Falta la clave secreta.']);
        }

        $r = \App\Services\Recaptcha::verificar($data['token'], $request->ip(), [
            'version' => $data['recaptcha_version'],
            'secret_key' => $secret,
            'min_score' => (float) ($data['recaptcha_min_score'] ?? 0.5),
        ]);

        $detalle = array_filter([
            $r['hostname'] ? "Dominio: {$r['hostname']}" : null,
            $r['score'] !== null ? "Puntaje: {$r['score']}" : null,
        ]);

        return response()->json([
            'ok' => $r['ok'],
            'mensaje' => $r['ok'] ? 'Las claves funcionan correctamente.' : $r['error'],
            'detalle' => implode(' · ', $detalle),
        ]);
    }

    /**
     * Test the SMTP values currently typed in the form (not necessarily saved):
     * action=verify connects, negotiates TLS and authenticates without sending;
     * action=send additionally delivers a test message to test_email.
     */
    public function testSmtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:verify,send'],
            'smtp_host' => ['required', 'string', 'max:255'],
            'smtp_port' => ['required', 'integer', 'between:1,65535'],
            'smtp_encryption' => ['nullable', 'in:tls,ssl,none'],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'smtp_from_address' => ['required_if:action,send', 'nullable', 'email', 'max:255'],
            'smtp_from_name' => ['nullable', 'string', 'max:255'],
            'test_email' => ['required_if:action,send', 'nullable', 'email', 'max:255'],
        ], [
            'smtp_host.required' => 'Indicá el servidor SMTP.',
            'smtp_port.required' => 'Indicá el puerto.',
            'smtp_from_address.required_if' => 'Indicá el email remitente para enviar la prueba.',
            'test_email.required_if' => 'Indicá a qué email enviar la prueba.',
        ]);

        $encryption = $data['smtp_encryption'] ?? 'tls';
        $username = $data['smtp_username'] ?? null;
        $password = $this->resolveSmtpPassword($request, $data['smtp_password'] ?? null);

        $transport = new EsmtpTransport($data['smtp_host'], (int) $data['smtp_port'], $encryption === 'ssl');
        $transport->setAutoTls($encryption !== 'none');
        // With "TLS" selected, fail instead of silently sending credentials in clear text.
        $transport->setRequireTls($encryption === 'tls');
        if ($localDomain = parse_url((string) config('app.url'), PHP_URL_HOST)) {
            $transport->setLocalDomain($localDomain);
        }
        if ($username) {
            $transport->setUsername($username);
            $transport->setPassword($password ?? '');
        }
        $stream = $transport->getStream();
        if ($stream instanceof SocketStream) {
            $stream->setTimeout(15);
        }

        $steps = [];
        $target = "{$data['smtp_host']}:{$data['smtp_port']}";

        try {
            $transport->start();
        } catch (\Throwable $e) {
            $steps[] = ['ok' => false, 'label' => "Conexión y autenticación con {$target}", 'detail' => $this->explainSmtpError($e->getMessage()), 'raw' => $e->getMessage()];

            return response()->json(['ok' => false, 'steps' => $steps]);
        }

        $steps[] = ['ok' => true, 'label' => "Conexión con {$target}", 'detail' => match ($encryption) {
            'ssl' => 'Conectado con SSL.',
            'none' => 'Conectado sin encriptación.',
            default => 'Conectado y canal cifrado con STARTTLS.',
        }];

        if (! $username) {
            $steps[] = ['ok' => true, 'label' => 'Autenticación', 'detail' => 'No se indicó usuario: no se probó autenticación.'];
        } elseif (! $this->serverOffersAuth($transport)) {
            $steps[] = ['ok' => false, 'label' => 'Autenticación', 'detail' => 'El servidor no ofrece autenticación en esta conexión, así que el usuario y la contraseña no se pudieron verificar. Revisá el tipo de encriptación o el servidor.'];

            return response()->json(['ok' => false, 'steps' => $steps]);
        } else {
            $steps[] = ['ok' => true, 'label' => 'Autenticación', 'detail' => "Usuario y contraseña aceptados para {$username}."];
        }

        if ($data['action'] === 'send') {
            try {
                $email = (new Email)
                    ->from(new Address($data['smtp_from_address'], $data['smtp_from_name'] ?? ''))
                    ->to($data['test_email'])
                    ->subject('Prueba de configuración SMTP - '.config('app.name'))
                    ->text('Este es un correo de prueba enviado desde el panel de administración de '.config('app.name').".\n\nServidor: {$target}\nUsuario: ".($username ?: '(sin autenticación)')."\n\nSi lo recibiste, la configuración SMTP funciona correctamente.");

                $transport->send($email);
                $steps[] = ['ok' => true, 'label' => 'Envío', 'detail' => "Mensaje aceptado por el servidor para {$data['test_email']}. Revisá la bandeja de entrada (y spam)."];
            } catch (\Throwable $e) {
                $steps[] = ['ok' => false, 'label' => 'Envío', 'detail' => $this->explainSmtpError($e->getMessage()), 'raw' => $e->getMessage()];
            }
        }

        try {
            $transport->stop();
        } catch (\Throwable) {
            // ignore
        }

        return response()->json([
            'ok' => collect($steps)->every('ok'),
            'steps' => $steps,
        ]);
    }

    private function serverOffersAuth(EsmtpTransport $transport): bool
    {
        // Symfony skips AUTH silently when the server doesn't advertise it; read the
        // EHLO capabilities it parsed so we don't report unverified credentials as OK.
        try {
            $capabilities = (new \ReflectionProperty(EsmtpTransport::class, 'capabilities'))->getValue($transport);
        } catch (\Throwable) {
            return true;
        }

        return is_array($capabilities) && array_key_exists('AUTH', $capabilities);
    }

    private function resolveSmtpPassword(Request $request, ?string $typed): ?string
    {
        if (filled($typed)) {
            return $typed;
        }
        if ($request->boolean('smtp_password_clear')) {
            return null;
        }

        $stored = SiteSetting::where('key', 'smtp_password')->value('value');
        if (! $stored) {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (\Throwable) {
            return null;
        }
    }

    private function explainSmtpError(string $message): string
    {
        $m = strtolower($message);

        return match (true) {
            str_contains($m, 'getaddrinfo') || str_contains($m, 'name or service not known') || str_contains($m, 'no such host') => 'No se encontró el servidor. Revisá que el nombre del servidor SMTP esté bien escrito.',
            str_contains($m, 'timed out') || str_contains($m, 'timeout') => 'El servidor no respondió a tiempo. Puede que el puerto esté bloqueado o que el servidor/puerto no sean correctos.',
            str_contains($m, 'connection refused') => 'El servidor rechazó la conexión en ese puerto. Revisá el puerto y el tipo de encriptación.',
            str_contains($m, 'certificate') || str_contains($m, 'ssl') && str_contains($m, 'crypto') => 'Falló el cifrado TLS/SSL (certificado inválido o encriptación incorrecta). Probá con la otra opción de encriptación o usá el nombre exacto del servidor.',
            str_contains($m, 'smtpclientauthentication is disabled') || str_contains($m, 'smtp auth') && str_contains($m, 'disabled') => 'Microsoft 365 tiene deshabilitado "SMTP AUTH" para esta cuenta. Un administrador de Microsoft 365 debe habilitarlo.',
            str_contains($m, '535') || str_contains($m, 'authentication failed') || str_contains($m, 'authentication unsuccessful') || str_contains($m, 'invalid credentials') || str_contains($m, 'username and password not accepted') => 'Usuario o contraseña incorrectos (o la cuenta requiere contraseña de aplicación / tiene doble factor).',
            str_contains($m, 'not support') && str_contains($m, 'auth') => 'El servidor no ofrece autenticación en esta conexión. Probá activando TLS/SSL.',
            str_contains($m, 'sendasdenied') || str_contains($m, 'not allowed to send') || str_contains($m, 'sender address rejected') || str_contains($m, '550 5.7') => 'El servidor no permite enviar como ese remitente. El "Email remitente" debe ser la misma cuenta del usuario (o una autorizada).',
            str_contains($m, 'relay') => 'El servidor no permite reenviar correo sin autenticación. Indicá usuario y contraseña.',
            default => 'Error del servidor SMTP. Ver detalle técnico.',
        };
    }
}
