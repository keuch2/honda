<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Unified log of every public form submission. Written by
 * App\Services\FormularioRecorder; listed at /admin/mensajes.
 */
class MensajeFormulario extends Model
{
    protected $table = 'mensajes_formulario';

    protected $fillable = [
        'formulario', 'nombre', 'email', 'telefono', 'modelo', 'mensaje', 'datos',
        'origen_url', 'landing_page_id', 'lead_id', 'usado_inquiry_id',
        'ip_address', 'user_agent', 'email_enviado', 'email_destino', 'email_error', 'leido_at',
    ];

    protected $casts = [
        'datos' => 'array',
        'email_enviado' => 'boolean',
        'leido_at' => 'datetime',
    ];

    public const FORMULARIOS = [
        'contacto' => 'Contacto',
        'testdrive' => 'Test Drive',
        'landing-testdrive' => 'Test Drive (landing)',
        'cotizar' => 'Cotización',
        'landing-cotizar' => 'Cotización (landing)',
        'landing' => 'Landing page',
        'usado' => 'Consulta de usado',
    ];

    /** Human labels for known keys inside `datos`. */
    public const ETIQUETAS_CAMPOS = [
        'nombre' => 'Nombre', 'apellido' => 'Apellido', 'email' => 'Email', 'telefono' => 'Teléfono',
        'telefono_pais' => 'Código de país', 'ciudad' => 'Ciudad', 'modelo' => 'Modelo',
        'comentarios' => 'Comentarios', 'mensaje' => 'Mensaje', 'division' => 'División',
        'usado' => 'Vehículo', 'sucursal' => 'Sucursal',
    ];

    public function etiquetaFormulario(): string
    {
        return self::FORMULARIOS[$this->formulario] ?? ucfirst(str_replace('-', ' ', $this->formulario));
    }

    public function landingPage(): BelongsTo
    {
        return $this->belongsTo(LandingPage::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function usadoInquiry(): BelongsTo
    {
        return $this->belongsTo(UsadoInquiry::class);
    }

    /** Apply the admin list filters from request input. */
    public function scopeFiltrar(Builder $q, array $f): Builder
    {
        return $q
            ->when($f['formulario'] ?? null, fn ($q, $v) => $q->where('formulario', $v))
            ->when($f['estado'] ?? null, fn ($q, $v) => match ($v) {
                'no_leidos' => $q->whereNull('leido_at'),
                'leidos' => $q->whereNotNull('leido_at'),
                'email_fallido' => $q->where('email_enviado', false),
                default => $q,
            })
            ->when($f['modelo'] ?? null, fn ($q, $v) => $q->where('modelo', 'like', "%{$v}%"))
            ->when($f['desde'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($f['hasta'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($f['q'] ?? null, function ($q, $v) {
                $q->where(function ($q) use ($v) {
                    foreach (['nombre', 'email', 'telefono', 'mensaje', 'modelo', 'datos'] as $col) {
                        $q->orWhere($col, 'like', "%{$v}%");
                    }
                });
            });
    }
}
