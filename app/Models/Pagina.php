<?php

namespace App\Models;

use App\Models\Concerns\ResolvesMediaUrl;
use Illuminate\Database\Eloquent\Model;

/**
 * Editable content for institutional pages. The set of fields per page (and
 * their defaults, which match the original hardcoded content) lives in
 * definiciones(); only edited values are stored in `contenido`.
 */
class Pagina extends Model
{
    use ResolvesMediaUrl;

    protected $fillable = ['slug', 'contenido'];

    protected $casts = ['contenido' => 'array'];

    public static function definiciones(): array
    {
        return [
            'vicar' => [
                'nombre' => 'Vicar',
                'ruta' => 'vicar',
                'secciones' => [
                    'Portada' => [
                        'hero_imagen' => ['label' => 'Imagen de fondo', 'type' => 'image', 'default' => 'assets/images/fondohero-vicar.png'],
                        'hero_titulo' => ['label' => 'Título', 'type' => 'text', 'default' => 'VICAR S.A.'],
                        'hero_subtitulo' => ['label' => 'Subtítulo', 'type' => 'text', 'default' => 'Representante exclusivo de Honda en Paraguay'],
                    ],
                    'Nuestra historia' => [
                        'historia_titulo' => ['label' => 'Título', 'type' => 'text', 'default' => 'Nuestra Historia'],
                        'historia_texto' => ['label' => 'Texto', 'type' => 'textarea', 'rows' => 10, 'help' => 'Separá los párrafos con una línea en blanco.', 'default' => "Somos representantes exclusivos de los automóviles Honda en Paraguay desde el 13 de marzo de 1976. Ese día, tras un riguroso proceso de selección, Honda Motor Co. designó a VICAR S.A. como su representante oficial en el país. Desde entonces, nuestra misión es clara: honrar el espíritu Honda con excelencia, calidad e innovación en cada contacto con nuestros clientes.\n\nDurante estas décadas, invertimos de forma sostenida en tecnología, infraestructura y capacitación técnica para ofrecer un servicio de primer nivel, disponibilidad de repuestos genuinos y una experiencia posventa altamente especializada. Representamos únicamente a Honda, lo que nos permite dedicar toda nuestra energía a una sola marca y a miles de clientes que confían en nosotros año tras año. Como miembros de CADAM, apostamos firmemente por la formalidad, la transparencia y el desarrollo del sector automotriz en Paraguay."],
                    ],
                    'Destacado 1' => [
                        'destacado_1_titulo' => ['label' => 'Título', 'type' => 'text', 'default' => '49 años de historia nos respaldan'],
                        'destacado_1_texto' => ['label' => 'Texto', 'type' => 'textarea', 'default' => 'En 1976 nace VICAR S.A., representante exclusivo de HONDA en Paraguay. Desde nuestros inicios nos enfocamos cada día en la satisfacción y felicidad de nuestros clientes. Hoy, medio siglo despues del comienzo de este gran sueño te agradecemos por acompañarnos en cada uno de nuestros pasos.'],
                    ],
                    'Destacado 2' => [
                        'destacado_2_titulo' => ['label' => 'Título', 'type' => 'text', 'default' => 'Garantía y Calidad'],
                        'destacado_2_texto' => ['label' => 'Texto', 'type' => 'textarea', 'default' => 'Productos de primera calidad, con premios y reconocimientos a nivel internacional, garantizan la calidad de los producto que ofrecemos a nuestros clientes.'],
                    ],
                    'Destacado 3' => [
                        'destacado_3_titulo' => ['label' => 'Título', 'type' => 'text', 'default' => 'Servicio de Posventa'],
                        'destacado_3_texto' => ['label' => 'Texto', 'type' => 'textarea', 'default' => 'Contamos con un taller equipado segun los estandares establecidos por la compañia HONDA, con la tegnologia de punta como asi lo exigen los productos que ofrecemos, garantizando asi la calidad y satisfaccion en los clientes. Contamos con un amplio Stock de repuestos y los profesionales altamente capacitados. Todo esto siempre pensando en usted.'],
                    ],
                ],
            ],
            'contacto' => [
                'nombre' => 'Contacto',
                'ruta' => 'contacto',
                'secciones' => [
                    'Portada' => [
                        'hero_imagen' => ['label' => 'Imagen de fondo', 'type' => 'image', 'default' => null, 'help' => 'Opcional. Sin imagen se muestra el fondo gris oscuro.'],
                        'hero_titulo' => ['label' => 'Título', 'type' => 'text', 'default' => 'Contacto'],
                        'hero_subtitulo' => ['label' => 'Subtítulo', 'type' => 'text', 'default' => 'Estamos para ayudarte. Contactanos por cualquier consulta.'],
                    ],
                    'Casa central' => [
                        'central_titulo' => ['label' => 'Título', 'type' => 'text', 'default' => 'Casa Central'],
                        'direccion' => ['label' => 'Dirección', 'type' => 'textarea', 'rows' => 2, 'default' => "Avda. Eusebio Ayala esq. Camilo Recalde\nAsunción, Paraguay"],
                        'telefono' => ['label' => 'Teléfono', 'type' => 'text', 'help' => 'El botón "Llamar ahora" usa los números de este campo.', 'default' => '(+59521) 728 5717'],
                        'email' => ['label' => 'Email', 'type' => 'text', 'default' => 'contacto@honda.com.py'],
                    ],
                    'Horarios' => [
                        'horario_ventas_titulo' => ['label' => 'Título horario 1', 'type' => 'text', 'default' => 'Horario Ventas'],
                        'horario_ventas' => ['label' => 'Horario 1', 'type' => 'textarea', 'rows' => 3, 'help' => 'Una línea por día. Lo que está antes de ": " se muestra en negrita.', 'default' => "Lunes a Viernes: 8:00 - 18:00\nSábados: 8:00 - 12:00\nDomingos: Cerrado"],
                        'horario_servicios_titulo' => ['label' => 'Título horario 2', 'type' => 'text', 'default' => 'Horario Servicios y Repuestos'],
                        'horario_servicios' => ['label' => 'Horario 2', 'type' => 'textarea', 'rows' => 3, 'help' => 'Una línea por día. Lo que está antes de ": " se muestra en negrita.', 'default' => "Lunes a Viernes: 07:20 – 17:00\nSábado: 07:20 – 12:00"],
                    ],
                    'Formulario' => [
                        'form_titulo' => ['label' => 'Título', 'type' => 'text', 'default' => 'Formulario de Contacto'],
                        'form_subtitulo' => ['label' => 'Subtítulo', 'type' => 'text', 'default' => 'Completá el formulario y te responderemos a la brevedad'],
                    ],
                ],
            ],
        ];
    }

    public static function definicion(string $slug): ?array
    {
        return static::definiciones()[$slug] ?? null;
    }

    /** Flat [key => field definition] for a page. */
    public static function campos(string $slug): array
    {
        return array_merge(...array_values(static::definicion($slug)['secciones'] ?? [[]]));
    }

    public static function para(string $slug): self
    {
        try {
            return static::firstOrNew(['slug' => $slug]);
        } catch (\Throwable) {
            // Table not migrated yet: fall back to defaults.
            return new static(['slug' => $slug]);
        }
    }

    public function valor(string $key): ?string
    {
        $contenido = $this->contenido ?? [];
        if (array_key_exists($key, $contenido) && $contenido[$key] !== null && $contenido[$key] !== '') {
            return $contenido[$key];
        }

        return static::campos($this->slug)[$key]['default'] ?? null;
    }

    public function esPersonalizado(string $key): bool
    {
        return filled($this->contenido[$key] ?? null);
    }

    public function imagenUrl(string $key): ?string
    {
        return $this->resolveMediaUrl($this->valor($key));
    }

    /** Text split into paragraphs by blank lines. */
    public function parrafos(string $key): array
    {
        return array_values(array_filter(array_map('trim', preg_split("/\R\s*\R/", (string) $this->valor($key)))));
    }

    /** Lines as [label, value] pairs, split on the first ": ". */
    public function lineas(string $key): array
    {
        $lineas = array_filter(array_map('trim', preg_split("/\R/", (string) $this->valor($key))));

        return array_values(array_map(function ($linea) {
            $partes = explode(': ', $linea, 2);

            return count($partes) === 2 ? $partes : [null, $linea];
        }, $lineas));
    }
}
