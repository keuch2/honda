<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class SmtpSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function applySmtp(): void
    {
        $provider = new AppServiceProvider($this->app);
        (fn () => $this->applySmtpSettings())->call($provider);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'smtp_enabled' => '1',
            'smtp_host' => 'smtp.example.com',
            'smtp_port' => '465',
            'smtp_encryption' => 'ssl',
            'smtp_username' => 'web@example.com',
            'smtp_password' => 's3cret',
            'smtp_from_address' => 'web@example.com',
            'smtp_from_name' => 'Honda Web',
        ], $overrides);
    }

    public function test_admin_can_save_smtp_settings_and_password_is_encrypted(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.settings.smtp'), $this->validPayload())
            ->assertRedirect(route('admin.settings.index', ['tab' => 'smtp']));

        $stored = SiteSetting::where('key', 'smtp_password')->value('value');
        $this->assertNotSame('s3cret', $stored);
        $this->assertSame('s3cret', Crypt::decryptString($stored));
        $this->assertSame('smtp.example.com', SiteSetting::where('key', 'smtp_host')->value('value'));
    }

    public function test_blank_password_keeps_existing_one(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('admin.settings.smtp'), $this->validPayload());

        $this->actingAs($user)->post(route('admin.settings.smtp'), $this->validPayload(['smtp_password' => '']));

        $stored = SiteSetting::where('key', 'smtp_password')->value('value');
        $this->assertSame('s3cret', Crypt::decryptString($stored));
    }

    public function test_enabled_requires_host_and_from_address(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.settings.smtp'), $this->validPayload(['smtp_host' => '', 'smtp_from_address' => '']))
            ->assertSessionHasErrors(['smtp_host', 'smtp_from_address']);
    }

    public function test_saved_settings_override_mail_config(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('admin.settings.smtp'), $this->validPayload());

        $this->applySmtp();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.example.com', config('mail.mailers.smtp.host'));
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('s3cret', config('mail.mailers.smtp.password'));
        $this->assertSame('web@example.com', config('mail.from.address'));
        $this->assertSame('Honda Web', config('mail.from.name'));
    }

    public function test_disabled_settings_leave_env_config_untouched(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('admin.settings.smtp'), $this->validPayload(['smtp_enabled' => null]));

        $default = config('mail.default');
        $this->applySmtp();

        $this->assertSame($default, config('mail.default'));
        $this->assertNotSame('smtp.example.com', config('mail.mailers.smtp.host'));
    }

    public function test_smtp_test_validates_required_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('admin.settings.smtp.test'), ['action' => 'send'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['smtp_host', 'smtp_port', 'smtp_from_address', 'test_email']);
    }

    public function test_smtp_test_reports_unreachable_server_with_friendly_message(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('admin.settings.smtp.test'), [
                'action' => 'verify',
                'smtp_host' => '127.0.0.1',
                'smtp_port' => 1,
                'smtp_encryption' => 'tls',
            ])
            ->assertOk()
            ->assertJson(['ok' => false])
            ->assertJsonPath('steps.0.ok', false)
            ->assertJsonPath('steps.0.detail', 'El servidor rechazó la conexión en ese puerto. Revisá el puerto y el tipo de encriptación.');
    }

    public function test_settings_page_renders_smtp_tab(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.settings.index', ['tab' => 'smtp']))
            ->assertOk()
            ->assertSee('Cuenta de envío (SMTP)');
    }
}
