<?php

namespace Tests\Feature;

use App\Models\MensajeFormulario;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Recaptcha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RecaptchaTest extends TestCase
{
    use RefreshDatabase;

    private function activar(string $version = 'v3', string $minScore = '0.5'): void
    {
        foreach ([
            'recaptcha_enabled' => '1',
            'recaptcha_version' => $version,
            'recaptcha_site_key' => 'site-key-123',
            'recaptcha_secret_key' => Crypt::encryptString('secret-456'),
            'recaptcha_min_score' => $minScore,
        ] as $k => $v) {
            SiteSetting::updateOrCreate(['key' => $k], ['group' => 'recaptcha', 'value' => $v, 'type' => 'text', 'label' => $k]);
        }
        SiteSetting::clearGroupCache('recaptcha');
    }

    private function contacto(array $extra = []): array
    {
        return array_merge(['nombre' => 'Ana', 'telefono' => '0981', 'email' => 'ana@example.com', 'division' => 'ventas', 'mensaje' => 'Hola'], $extra);
    }

    public function test_forms_work_without_recaptcha_when_disabled(): void
    {
        Http::fake();

        $this->post(route('contacto.submit'), $this->contacto())->assertSessionHas('success');

        $this->assertSame(1, MensajeFormulario::count());
        Http::assertNothingSent();
    }

    public function test_submission_without_token_is_rejected_and_not_saved(): void
    {
        $this->activar();
        Http::fake();

        $this->post(route('contacto.submit'), $this->contacto())->assertSessionHasErrors('recaptcha');

        $this->assertSame(0, MensajeFormulario::count());
    }

    public function test_valid_token_is_accepted(): void
    {
        $this->activar();
        Http::fake([Recaptcha::VERIFY_URL => Http::response(['success' => true, 'score' => 0.9, 'hostname' => 'honda.com.py'])]);

        $this->post(route('contacto.submit'), $this->contacto(['g-recaptcha-response' => 'tok']))->assertSessionHas('success');

        $this->assertSame(1, MensajeFormulario::count());
        $this->assertArrayNotHasKey('g-recaptcha-response', MensajeFormulario::sole()->datos);
        Http::assertSent(fn ($r) => $r['secret'] === 'secret-456' && $r['response'] === 'tok');
    }

    public function test_low_v3_score_is_rejected(): void
    {
        $this->activar('v3', '0.5');
        Http::fake([Recaptcha::VERIFY_URL => Http::response(['success' => true, 'score' => 0.1])]);

        $this->post(route('contacto.submit'), $this->contacto(['g-recaptcha-response' => 'tok']))->assertSessionHasErrors('recaptcha');
        $this->assertSame(0, MensajeFormulario::count());
    }

    public function test_ajax_modal_gets_json_422(): void
    {
        $this->activar();
        Http::fake([Recaptcha::VERIFY_URL => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']])]);

        $this->postJson(route('testdrive.submit'), ['nombre' => 'X', 'email' => 'x@x.com', 'telefono' => '1', 'ciudad' => 'A', 'modelo' => 'civic', 'g-recaptcha-response' => 'bad'])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['recaptcha']]);

        $this->assertSame(0, MensajeFormulario::count());
    }

    public function test_google_unreachable_lets_submission_through(): void
    {
        $this->activar();
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->post(route('contacto.submit'), $this->contacto(['g-recaptcha-response' => 'tok']))->assertSessionHas('success');
        $this->assertSame(1, MensajeFormulario::count());
    }

    public function test_public_pages_render_recaptcha_when_enabled(): void
    {
        $this->get(route('contacto'))->assertDontSee('recaptcha/api.js', false);

        $this->activar('v3');
        $this->get(route('contacto'))
            ->assertSee('recaptcha/api.js?render=site-key-123', false)
            ->assertSee('data-recaptcha-v3="contacto"', false);

        $this->activar('v2');
        $this->get(route('contacto'))
            ->assertSee('class="g-recaptcha" data-sitekey="site-key-123"', false);
    }

    public function test_admin_saves_settings_with_encrypted_secret(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.settings.recaptcha'), [
            'recaptcha_enabled' => '1', 'recaptcha_version' => 'v3', 'recaptcha_site_key' => 'abc', 'recaptcha_secret_key' => 'shh', 'recaptcha_min_score' => '0.7',
        ])->assertRedirect(route('admin.settings.index', ['tab' => 'recaptcha']));

        $c = Recaptcha::config();
        $this->assertTrue($c['enabled']);
        $this->assertSame('shh', $c['secret_key']);
        $this->assertSame(0.7, $c['min_score']);
        $this->assertNotSame('shh', SiteSetting::where('key', 'recaptcha_secret_key')->value('value'));

        // Blank secret keeps the stored one.
        $this->actingAs($user)->post(route('admin.settings.recaptcha'), ['recaptcha_enabled' => '1', 'recaptcha_version' => 'v3', 'recaptcha_site_key' => 'abc']);
        $this->assertSame('shh', Recaptcha::config()['secret_key']);
    }

    public function test_cannot_enable_without_keys(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.settings.recaptcha'), ['recaptcha_enabled' => '1', 'recaptcha_version' => 'v3', 'recaptcha_site_key' => 'abc'])
            ->assertSessionHasErrors('recaptcha_secret_key');
        $this->assertFalse(Recaptcha::activo());
    }

    public function test_admin_key_test_endpoint_reports_result(): void
    {
        $user = User::factory()->create();
        Http::fake([Recaptcha::VERIFY_URL => Http::sequence()
            ->push(['success' => true, 'score' => 0.9, 'hostname' => 'honda.com.py'])
            ->push(['success' => false, 'error-codes' => ['invalid-input-secret']])]);

        $payload = ['recaptcha_version' => 'v3', 'recaptcha_site_key' => 'abc', 'recaptcha_secret_key' => 'shh', 'token' => 'tok'];

        $this->actingAs($user)->postJson(route('admin.settings.recaptcha.test'), $payload)
            ->assertJson(['ok' => true, 'detalle' => 'Dominio: honda.com.py · Puntaje: 0.9']);

        $this->actingAs($user)->postJson(route('admin.settings.recaptcha.test'), $payload)
            ->assertJson(['ok' => false, 'mensaje' => 'La clave secreta es incorrecta.']);
    }
}
