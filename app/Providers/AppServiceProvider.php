<?php

namespace App\Providers;

use App\Models\Modelo;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->applySmtpSettings();

        View::composer(['layouts.public', 'partials.header', 'partials.footer', 'home.index', 'pages.modelos-dynamic', 'pages.modelo-show'], function ($view) {
            if (! Schema::hasTable('modelos') || ! Schema::hasTable('site_settings')) {
                return;
            }

            $activeModelos = Modelo::where('is_active', true)
                ->where('show_in_menu', true)
                ->orderBy('orden')
                ->get(['id', 'nombre', 'slug', 'card_image', 'categoria']);

            $whatsappNumber = SiteSetting::get('whatsapp_number', '595217285717');
            $whatsappMessage = SiteSetting::get('whatsapp_message', '');

            $tracking = SiteSetting::getGroup('tracking');

            $defaultFields = '[{"name":"nombre","label":"Nombre Completo","type":"text","required":true},{"name":"telefono","label":"Teléfono","type":"tel","required":true},{"name":"email","label":"Email","type":"email","required":true},{"name":"ciudad","label":"Ciudad","type":"text","required":true},{"name":"modelo","label":"Modelo","type":"select","required":true},{"name":"comentarios","label":"Comentarios","type":"textarea","required":false}]';
            $formTestdriveFields = json_decode(SiteSetting::get('form_testdrive_fields', $defaultFields), true) ?: [];
            $formCotizarFields = json_decode(SiteSetting::get('form_cotizar_fields', $defaultFields), true) ?: [];
            $formLandingFields = json_decode(SiteSetting::get('form_landing_fields', $defaultFields), true) ?: [];

            $view->with(compact('activeModelos', 'whatsappNumber', 'whatsappMessage', 'tracking', 'formTestdriveFields', 'formCotizarFields', 'formLandingFields'));
        });
    }

    /**
     * Override the mail config with the SMTP account managed from
     * Admin > Configuración > SMTP. Falls back to .env when disabled
     * or when the settings table isn't available yet.
     */
    protected function applySmtpSettings(): void
    {
        try {
            $smtp = SiteSetting::getGroup('smtp');
        } catch (\Throwable $e) {
            return;
        }

        if (($smtp['smtp_enabled'] ?? '0') !== '1' || empty($smtp['smtp_host'])) {
            return;
        }

        $password = null;
        if (! empty($smtp['smtp_password'])) {
            try {
                $password = Crypt::decryptString($smtp['smtp_password']);
            } catch (\Throwable $e) {
                $password = null;
            }
        }

        $encryption = $smtp['smtp_encryption'] ?? 'tls';

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.url' => null,
            'mail.mailers.smtp.host' => $smtp['smtp_host'],
            'mail.mailers.smtp.port' => (int) ($smtp['smtp_port'] ?: 587),
            // ssl = implicit TLS (typically 465); tls = STARTTLS when offered; none = plain.
            'mail.mailers.smtp.scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.auto_tls' => $encryption !== 'none',
            'mail.mailers.smtp.require_tls' => $encryption === 'tls',
            'mail.mailers.smtp.username' => $smtp['smtp_username'] ?: null,
            'mail.mailers.smtp.password' => $password,
            'mail.mailers.smtp.timeout' => 15,
        ]);

        if (! empty($smtp['smtp_from_address'])) {
            config(['mail.from.address' => $smtp['smtp_from_address']]);
        }
        if (! empty($smtp['smtp_from_name'])) {
            config(['mail.from.name' => $smtp['smtp_from_name']]);
        }
    }
}
