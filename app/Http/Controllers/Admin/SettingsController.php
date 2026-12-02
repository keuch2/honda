<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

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

    public function testSmtp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'test_email' => ['required', 'email'],
        ]);

        try {
            Mail::raw(
                'Este es un correo de prueba enviado desde el panel de administración de '.config('app.name').'. Si lo recibiste, la configuración SMTP funciona correctamente.',
                fn ($message) => $message->to($data['test_email'])->subject('Prueba de configuración SMTP')
            );
        } catch (\Throwable $e) {
            return redirect()->route('admin.settings.index', ['tab' => 'smtp'])
                ->with('smtp_error', 'No se pudo enviar el correo de prueba: '.$e->getMessage());
        }

        $mailer = config('mail.default');

        return redirect()->route('admin.settings.index', ['tab' => 'smtp'])
            ->with('status', "Correo de prueba enviado a {$data['test_email']} (mailer: {$mailer}).");
    }
}
