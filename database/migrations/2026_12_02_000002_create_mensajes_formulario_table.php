<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Registro unificado de TODOS los envíos de formularios del sitio
        // (contacto, test drive, cotizar, landing, usados). `datos` guarda
        // todos los campos tal como se enviaron (los formularios son configurables).
        // hasTable: a first production run created the table but failed on the import.
        if (! Schema::hasTable('mensajes_formulario')) {
            Schema::create('mensajes_formulario', function (Blueprint $table) {
                $table->id();
                $table->string('formulario', 50)->index();
                $table->string('nombre')->nullable();
                $table->string('email')->nullable();
                $table->string('telefono', 60)->nullable();
                $table->string('modelo')->nullable();
                $table->text('mensaje')->nullable();
                $table->json('datos')->nullable();
                $table->string('origen_url', 500)->nullable();
                $table->foreignId('landing_page_id')->nullable()->index();
                $table->foreignId('lead_id')->nullable()->index();
                $table->foreignId('usado_inquiry_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent')->nullable();
                // null = no se intentó (sin destinatario / importado); true = enviado; false = falló
                $table->boolean('email_enviado')->nullable();
                $table->string('email_destino')->nullable();
                $table->text('email_error')->nullable();
                $table->timestamp('leido_at')->nullable()->index();
                $table->timestamps();
                $table->index('created_at');
            });
        }

        $this->importarHistorial();
    }

    private function importarHistorial(): void
    {
        if (Schema::hasTable('leads')) {
            $yaRegistrados = DB::table('mensajes_formulario')->whereNotNull('lead_id')->pluck('lead_id')->flip();

            DB::table('leads')->orderBy('id')->chunk(500, function ($leads) use ($yaRegistrados) {
                $filas = $leads->reject(fn ($l) => isset($yaRegistrados[$l->id]))->map(fn ($l) => [
                    'formulario' => $l->fuente ?: 'landing',
                    'nombre' => $l->nombre,
                    'email' => $l->email,
                    'telefono' => $l->telefono,
                    'modelo' => $l->modelo_consultado,
                    'mensaje' => $l->comentarios,
                    'datos' => json_encode(array_filter([
                        'nombre' => $l->nombre,
                        'email' => $l->email,
                        'telefono' => $l->telefono,
                        'ciudad' => $l->ciudad,
                        'modelo' => $l->modelo_consultado,
                        'comentarios' => $l->comentarios,
                        'utm_source' => $l->utm_source,
                        'utm_medium' => $l->utm_medium,
                        'utm_campaign' => $l->utm_campaign,
                        'utm_content' => $l->utm_content,
                    ], fn ($v) => $v !== null && $v !== ''), JSON_UNESCAPED_UNICODE),
                    'landing_page_id' => $l->landing_page_id,
                    'lead_id' => $l->id,
                    'ip_address' => $l->ip_address,
                    // Historial importado: se marca como leído para no inflar "sin leer".
                    'leido_at' => $l->created_at,
                    'created_at' => $l->created_at,
                    'updated_at' => $l->updated_at,
                ]);

                $this->insertar($filas->all());
            });
        }

        if (Schema::hasTable('usado_inquiries')) {
            $yaRegistrados = DB::table('mensajes_formulario')->whereNotNull('usado_inquiry_id')->pluck('usado_inquiry_id')->flip();

            DB::table('usado_inquiries')->orderBy('id')->chunk(500, function ($rows) use ($yaRegistrados) {
                $rows = $rows->reject(fn ($r) => isset($yaRegistrados[$r->id]));
                $usados = DB::table('usados')->whereIn('id', $rows->pluck('usado_id')->filter())->get()->keyBy('id');

                $this->insertar($rows->map(function ($r) use ($usados) {
                    $u = $usados[$r->usado_id] ?? null;
                    $vehiculo = $u ? trim(implode(' ', array_filter([$u->marca ?? null, $u->modelo ?? null, $u->anio ?? null]))) : null;

                    return [
                        'formulario' => 'usado',
                        'nombre' => $r->nombre,
                        'email' => $r->email,
                        'telefono' => trim(($r->telefono_pais ? $r->telefono_pais.' ' : '').$r->telefono),
                        'modelo' => $vehiculo ?: null,
                        'mensaje' => $r->mensaje,
                        'datos' => json_encode(array_filter([
                            'nombre' => $r->nombre,
                            'email' => $r->email,
                            'telefono_pais' => $r->telefono_pais,
                            'telefono' => $r->telefono,
                            'mensaje' => $r->mensaje,
                            'usado' => $vehiculo,
                        ], fn ($v) => $v !== null && $v !== ''), JSON_UNESCAPED_UNICODE),
                        'origen_url' => $r->source_url,
                        'usado_inquiry_id' => $r->id,
                        'ip_address' => $r->ip_address,
                        'user_agent' => $r->user_agent,
                        'leido_at' => $r->created_at,
                        'created_at' => $r->created_at,
                        'updated_at' => $r->updated_at,
                    ];
                })->all());
            });
        }
    }

    /** Insert in batches small enough for SQLite's 999 bound-variable limit. */
    private function insertar(array $filas): void
    {
        foreach (array_chunk(array_values($filas), 40) as $lote) {
            // Same column set in every row so each batch is a single valid INSERT.
            $columnas = array_unique(array_merge(...array_map('array_keys', $lote)));
            $lote = array_map(fn ($f) => array_merge(array_fill_keys($columnas, null), $f), $lote);
            DB::table('mensajes_formulario')->insert($lote);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mensajes_formulario');
    }
};
