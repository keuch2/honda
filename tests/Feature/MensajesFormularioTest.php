<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\MensajeFormulario;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MensajesFormularioTest extends TestCase
{
    use RefreshDatabase;

    private function contacto(array $overrides = []): array
    {
        return array_merge([
            'nombre' => 'Ana Pérez',
            'telefono' => '0981 123 456',
            'email' => 'ana@example.com',
            'division' => 'ventas',
            'mensaje' => 'Quiero información del HR-V.',
        ], $overrides);
    }

    public function test_contact_form_saves_message_and_emails_configured_recipient(): void
    {
        Mail::fake();
        SiteSetting::updateOrCreate(['key' => 'email_contacto'], ['group' => 'emails', 'value' => 'contacto@honda.com.py', 'type' => 'text', 'label' => 'Email destino Contacto']);

        $this->post(route('contacto.submit'), $this->contacto())
            ->assertRedirect()
            ->assertSessionHas('success');

        $m = MensajeFormulario::sole();
        $this->assertSame('contacto', $m->formulario);
        $this->assertSame('Ana Pérez', $m->nombre);
        $this->assertSame('Quiero información del HR-V.', $m->mensaje);
        $this->assertSame('ventas', $m->datos['division']);
        $this->assertArrayNotHasKey('_token', $m->datos);
        $this->assertTrue($m->email_enviado);
        $this->assertSame('contacto@honda.com.py', $m->email_destino);
        $this->assertNull($m->leido_at);
    }

    public function test_contact_form_is_saved_even_without_recipient(): void
    {
        $this->post(route('contacto.submit'), $this->contacto())->assertSessionHas('success');

        $m = MensajeFormulario::sole();
        $this->assertNull($m->email_enviado);
        $this->assertSame('Sin email de destino configurado.', $m->email_error);
    }

    public function test_email_failure_is_recorded_and_message_kept(): void
    {
        SiteSetting::updateOrCreate(['key' => 'email_contacto'], ['group' => 'emails', 'value' => 'contacto@honda.com.py', 'type' => 'text', 'label' => 'Email destino Contacto']);
        Mail::shouldReceive('raw')->andThrow(new \RuntimeException('Expected response code 250 but got 550'));

        $this->post(route('contacto.submit'), $this->contacto())->assertSessionHas('success');

        $m = MensajeFormulario::sole();
        $this->assertFalse($m->email_enviado);
        $this->assertStringContainsString('550', $m->email_error);
    }

    public function test_contact_form_validates(): void
    {
        $this->post(route('contacto.submit'), $this->contacto(['email' => 'no-es-email', 'division' => 'otra']))
            ->assertSessionHasErrors(['email', 'division']);

        $this->assertSame(0, MensajeFormulario::count());
    }

    public function test_testdrive_and_cotizar_are_recorded_with_all_fields(): void
    {
        Mail::fake();
        $base = ['nombre' => 'Juan', 'apellido' => 'Gómez', 'email' => 'juan@example.com', 'telefono' => '0981', 'ciudad' => 'Luque', 'modelo' => 'civic', 'comentarios' => 'Hola'];

        $this->postJson(route('testdrive.submit'), $base)->assertOk();
        $this->postJson(route('cotizar.submit'), $base)->assertOk();

        $td = MensajeFormulario::where('formulario', 'testdrive')->sole();
        $this->assertSame('Juan Gómez', $td->nombre);
        $this->assertSame('CIVIC', $td->modelo);
        $this->assertSame('Luque', $td->datos['ciudad']);
        $this->assertSame('Gómez', $td->datos['apellido']); // field not stored in leads
        $this->assertNotNull($td->lead_id);
        $this->assertSame(1, MensajeFormulario::where('formulario', 'cotizar')->count());
    }

    public function test_admin_list_filters_and_counts(): void
    {
        $user = User::factory()->create();
        MensajeFormulario::create(['formulario' => 'contacto', 'nombre' => 'Ana', 'email' => 'ana@x.com', 'mensaje' => 'repuestos']);
        MensajeFormulario::create(['formulario' => 'testdrive', 'nombre' => 'Beto', 'modelo' => 'CIVIC', 'leido_at' => now()]);
        MensajeFormulario::create(['formulario' => 'usado', 'nombre' => 'Carla', 'email_enviado' => false]);

        $this->actingAs($user)->get(route('admin.mensajes.index'))
            ->assertOk()->assertSee('Ana')->assertSee('Beto')->assertSee('Carla');

        $this->actingAs($user)->get(route('admin.mensajes.index', ['formulario' => 'testdrive']))
            ->assertSee('Beto')->assertDontSee('Carla');

        $this->actingAs($user)->get(route('admin.mensajes.index', ['q' => 'repuestos']))
            ->assertSee('Ana')->assertDontSee('Beto');

        $this->actingAs($user)->get(route('admin.mensajes.index', ['estado' => 'no_leidos']))
            ->assertSee('Ana')->assertDontSee('Beto');

        $this->actingAs($user)->get(route('admin.mensajes.index', ['estado' => 'email_fallido']))
            ->assertSee('Carla')->assertDontSee('Ana');
    }

    public function test_show_marks_as_read_and_can_be_unmarked(): void
    {
        $user = User::factory()->create();
        $m = MensajeFormulario::create(['formulario' => 'contacto', 'nombre' => 'Ana', 'datos' => ['division' => 'ventas', 'mensaje' => '<b>hola</b>']]);

        $this->actingAs($user)->get(route('admin.mensajes.show', $m))
            ->assertOk()->assertSee('División')->assertSee('&lt;b&gt;hola&lt;/b&gt;', false);
        $this->assertNotNull($m->fresh()->leido_at);

        $this->actingAs($user)->post(route('admin.mensajes.no-leido', $m));
        $this->assertNull($m->fresh()->leido_at);
    }

    public function test_export_csv_respects_filters_and_neutralizes_formulas(): void
    {
        $user = User::factory()->create();
        MensajeFormulario::create(['formulario' => 'contacto', 'nombre' => '=HYPERLINK("x")']);
        MensajeFormulario::create(['formulario' => 'testdrive', 'nombre' => 'Beto']);

        $csv = $this->actingAs($user)->get(route('admin.mensajes.export', ['formulario' => 'contacto']))
            ->assertOk()->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('Beto', $csv);
    }

    public function test_guests_cannot_see_messages(): void
    {
        $this->get(route('admin.mensajes.index'))->assertRedirect(route('login'));
    }

    public function test_migration_imports_existing_leads_and_used_car_inquiries(): void
    {
        Lead::create(['nombre' => 'Lead viejo', 'email' => 'l@x.com', 'telefono' => '1', 'fuente' => 'cotizar', 'modelo_consultado' => 'HR-V', 'ciudad' => 'Asunción']);
        $usadoId = DB::table('usados')->insertGetId(['legacy_id' => 'U1', 'marca' => 'Honda', 'modelo' => 'Fit', 'anio' => 2018, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('usado_inquiries')->insert(['usado_id' => $usadoId, 'nombre' => 'Consulta vieja', 'email' => 'u@x.com', 'telefono' => '2', 'created_at' => now(), 'updated_at' => now()]);

        $migration = require database_path('migrations/2026_12_02_000002_create_mensajes_formulario_table.php');
        $migration->down();
        $migration->up();

        $lead = MensajeFormulario::where('formulario', 'cotizar')->sole();
        $this->assertSame('Lead viejo', $lead->nombre);
        $this->assertSame('Asunción', $lead->datos['ciudad']);
        $this->assertNotNull($lead->leido_at);

        $usado = MensajeFormulario::where('formulario', 'usado')->sole();
        $this->assertSame('Honda Fit 2018', $usado->modelo);
    }

    public function test_migration_rerun_on_existing_table_imports_in_batches_without_duplicates(): void
    {
        $now = now();
        foreach (array_chunk(range(1, 1009), 40) as $ids) {
            DB::table('leads')->insert(array_map(fn ($i) => ['nombre' => "Lead {$i}", 'email' => "l{$i}@x.com", 'telefono' => '1', 'fuente' => 'cotizar', 'created_at' => $now, 'updated_at' => $now], $ids));
        }
        // Like production: table exists and a new submission was already recorded for lead 1009.
        MensajeFormulario::create(['formulario' => 'cotizar', 'nombre' => 'Lead 1009', 'lead_id' => 1009]);

        $migration = require database_path('migrations/2026_12_02_000002_create_mensajes_formulario_table.php');
        $migration->up();

        $this->assertSame(1009, MensajeFormulario::count());
        $this->assertSame(1, MensajeFormulario::where('lead_id', 1009)->count());
    }

    public function test_bulk_delete_selected_messages(): void
    {
        $user = User::factory()->create();
        $a = MensajeFormulario::create(['formulario' => 'contacto', 'nombre' => 'Spam 1']);
        $b = MensajeFormulario::create(['formulario' => 'contacto', 'nombre' => 'Spam 2']);
        $c = MensajeFormulario::create(['formulario' => 'contacto', 'nombre' => 'Real']);

        $this->actingAs($user)->post(route('admin.mensajes.bulk-destroy'), ['modo' => 'seleccionados', 'ids' => [$a->id, $b->id]])
            ->assertRedirect()->assertSessionHas('status', '2 mensaje(s) eliminados.');

        $this->assertSame([$c->id], MensajeFormulario::pluck('id')->all());
    }

    public function test_bulk_delete_requires_a_selection(): void
    {
        $user = User::factory()->create();
        MensajeFormulario::create(['formulario' => 'contacto', 'nombre' => 'Real']);

        $this->actingAs($user)->post(route('admin.mensajes.bulk-destroy'), ['modo' => 'seleccionados'])
            ->assertSessionHasErrors('ids');
        $this->assertSame(1, MensajeFormulario::count());
    }

    public function test_bulk_delete_all_filtered_only_touches_matching_messages(): void
    {
        $user = User::factory()->create();
        MensajeFormulario::create(['formulario' => 'cotizar', 'nombre' => 'Bot', 'email' => 'x@spam.ru']);
        MensajeFormulario::create(['formulario' => 'cotizar', 'nombre' => 'Bot 2', 'email' => 'y@spam.ru']);
        MensajeFormulario::create(['formulario' => 'cotizar', 'nombre' => 'Cliente', 'email' => 'c@gmail.com']);
        MensajeFormulario::create(['formulario' => 'contacto', 'nombre' => 'Otro', 'email' => 'z@spam.ru']);

        $this->actingAs($user)->post(route('admin.mensajes.bulk-destroy'), ['modo' => 'filtrados', 'formulario' => 'cotizar', 'q' => 'spam.ru'])
            ->assertRedirect(route('admin.mensajes.index', ['formulario' => 'cotizar', 'q' => 'spam.ru']));

        $this->assertEqualsCanonicalizing(['Cliente', 'Otro'], MensajeFormulario::pluck('nombre')->all());
    }

    public function test_bulk_delete_can_also_remove_linked_leads(): void
    {
        $user = User::factory()->create();
        $lead1 = Lead::create(['nombre' => 'Spam', 'email' => 's@x.com', 'telefono' => '1', 'fuente' => 'cotizar']);
        $lead2 = Lead::create(['nombre' => 'Spam B', 'email' => 's2@x.com', 'telefono' => '1', 'fuente' => 'cotizar']);
        $m1 = MensajeFormulario::create(['formulario' => 'cotizar', 'lead_id' => $lead1->id]);
        $m2 = MensajeFormulario::create(['formulario' => 'cotizar', 'lead_id' => $lead2->id]);

        // Without the option the lead is kept.
        $this->actingAs($user)->post(route('admin.mensajes.bulk-destroy'), ['modo' => 'seleccionados', 'ids' => [$m1->id]]);
        $this->assertNotNull(Lead::find($lead1->id));

        $this->actingAs($user)->post(route('admin.mensajes.bulk-destroy'), ['modo' => 'seleccionados', 'ids' => [$m2->id], 'incluir_relacionados' => '1']);
        $this->assertNull(Lead::find($lead2->id));
        $this->assertSame(0, MensajeFormulario::count());
    }

    public function test_list_shows_bulk_controls_and_per_page(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 30) as $i) {
            MensajeFormulario::create(['formulario' => 'contacto', 'nombre' => "Persona {$i}"]);
        }

        $this->actingAs($user)->get(route('admin.mensajes.index'))
            ->assertSee('Eliminar seleccionados')->assertSee('Eliminar los 30 mensajes (todos)')->assertDontSee('Persona 1<', false);

        $this->actingAs($user)->get(route('admin.mensajes.index', ['por_pagina' => 50]))
            ->assertSee('Persona 1<', false);
    }
}
