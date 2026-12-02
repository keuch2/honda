<?php

namespace Tests\Feature;

use App\Models\Pagina;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaginaAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_show_default_content_without_edits(): void
    {
        $this->get(route('vicar'))->assertOk()->assertSee('Nuestra Historia')->assertSee('Garantía y Calidad');
        $this->get(route('contacto'))->assertOk()->assertSee('Casa Central')->assertSee('tel:+595217285717', false);
    }

    public function test_admin_pages_render(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.paginas.index'))->assertOk()->assertSee('Vicar')->assertSee('Contacto');
        $this->actingAs($user)->get(route('admin.paginas.edit', 'vicar'))->assertOk()->assertSee('Nuestra Historia');
        $this->actingAs($user)->get(route('admin.paginas.edit', 'contacto'))->assertOk()->assertSee('Horario Ventas');
        $this->actingAs($user)->get(route('admin.paginas.edit', 'no-existe'))->assertNotFound();
    }

    public function test_admin_can_edit_texts_and_they_appear_on_the_site(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('admin.paginas.update', 'contacto'), [
            'central_titulo' => 'Sucursal Principal',
            'telefono' => '(+595 21) 123 456',
            'email' => 'ventas@honda.com.py',
            'horario_ventas' => "Lunes: 9:00 - 17:00\nDomingos: Cerrado",
        ])->assertRedirect(route('admin.paginas.edit', 'contacto'));

        $this->get(route('contacto'))
            ->assertSee('Sucursal Principal')
            ->assertSee('tel:+59521123456', false)
            ->assertSee('mailto:ventas@honda.com.py', false)
            ->assertSee('<strong>Lunes:</strong> 9:00 - 17:00', false)
            ->assertSee('Formulario de Contacto'); // untouched field keeps default
    }

    public function test_texts_are_escaped(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('admin.paginas.update', 'vicar'), [
            'historia_texto' => "Primer párrafo <script>alert(1)</script>\n\nSegundo párrafo",
        ]);

        $this->get(route('vicar'))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Segundo párrafo');
    }

    public function test_empty_text_restores_default(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->put(route('admin.paginas.update', 'vicar'), ['hero_titulo' => 'Otro título']);
        $this->actingAs($user)->put(route('admin.paginas.update', 'vicar'), ['hero_titulo' => '']);

        $this->assertSame('VICAR S.A.', Pagina::para('vicar')->valor('hero_titulo'));
    }

    public function test_admin_can_upload_and_reset_hero_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('admin.paginas.update', 'vicar'), [
            'hero_imagen' => UploadedFile::fake()->image('hero.jpg', 1600, 600),
        ])->assertSessionHasNoErrors();

        $path = Pagina::para('vicar')->contenido['hero_imagen'];
        Storage::disk('public')->assertExists($path);
        $this->get(route('vicar'))->assertSee('storage/'.$path, false);

        $this->actingAs($user)->put(route('admin.paginas.update', 'vicar'), ['hero_imagen_restablecer' => '1']);

        Storage::disk('public')->assertMissing($path);
        $this->assertSame('assets/images/fondohero-vicar.png', Pagina::para('vicar')->valor('hero_imagen'));
    }

    public function test_non_image_upload_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('admin.paginas.update', 'vicar'), [
            'hero_imagen' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('hero_imagen');
    }
}
