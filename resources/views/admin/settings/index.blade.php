@extends('layouts.app')

@section('content')
    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="mb-6">
                <h1 class="text-2xl font-semibold text-gray-900">Configuración del Sitio</h1>
                <p class="text-sm text-gray-500">SEO, códigos de seguimiento, emails, SMTP, formularios y WhatsApp.</p>
            </div>

            @if(session('status'))
                <div class="mb-6 rounded-md bg-green-50 p-4">
                    <p class="text-sm text-green-700">{{ session('status') }}</p>
                </div>
            @endif

            @php
                $allSettings = \App\Models\SiteSetting::all()->keyBy('key');
                $s = fn($key, $default = '') => old($key, $allSettings[$key]->value ?? $default);
            @endphp

            <div x-data="{ tab: '{{ request('tab', 'tracking') }}' }" class="space-y-6">
                <div class="border-b border-gray-200">
                    <nav class="-mb-px flex space-x-8">
                        <button @click="tab = 'tracking'" :class="tab === 'tracking' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">Códigos de Seguimiento</button>
                        <button @click="tab = 'seo'" :class="tab === 'seo' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">SEO</button>
                        <button @click="tab = 'emails'" :class="tab === 'emails' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">Emails</button>
                        <button @click="tab = 'forms'" :class="tab === 'forms' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">Formularios</button>
                        <button @click="tab = 'whatsapp'" :class="tab === 'whatsapp' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">WhatsApp</button>
                        <button @click="tab = 'smtp'" :class="tab === 'smtp' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">SMTP</button>
                        <button @click="tab = 'recaptcha'" :class="tab === 'recaptcha' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">Anti-spam</button>
                        <button @click="tab = 'integrations'" :class="tab === 'integrations' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">Integraciones</button>
                    </nav>
                </div>

                <!-- Tracking -->
                <div x-show="tab === 'tracking'">
                    <form action="{{ route('admin.settings.tracking') }}" method="POST">
                        @csrf
                        <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-6">
                            <h3 class="text-lg font-medium text-gray-900">Códigos de Seguimiento</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Google Ads ID</label>
                                    <input type="text" name="google_ads_id" value="{{ $s('google_ads_id') }}" placeholder="AW-XXXXXXXXXXX" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Google Analytics ID</label>
                                    <input type="text" name="google_analytics_id" value="{{ $s('google_analytics_id') }}" placeholder="G-XXXXXXXXXX" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Google Tag Manager ID</label>
                                    <input type="text" name="gtm_id" value="{{ $s('gtm_id') }}" placeholder="GTM-XXXXXXX" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Meta Pixel ID</label>
                                    <input type="text" name="meta_pixel_id" value="{{ $s('meta_pixel_id') }}" placeholder="XXXXXXXXXXXXXXX" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Twitter Pixel ID</label>
                                    <input type="text" name="twitter_pixel_id" value="{{ $s('twitter_pixel_id') }}" placeholder="xxxxx" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Scripts personalizados (HEAD)</label>
                                <textarea name="custom_head_scripts" rows="4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm font-mono text-xs" placeholder="<script>...</script>">{{ $s('custom_head_scripts') }}</textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Scripts personalizados (BODY)</label>
                                <textarea name="custom_body_scripts" rows="4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm font-mono text-xs" placeholder="<script>...</script>">{{ $s('custom_body_scripts') }}</textarea>
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="px-4 py-2 bg-red-600 text-white text-sm rounded hover:bg-red-700 font-semibold uppercase tracking-widest">Guardar</button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- SEO -->
                <div x-show="tab === 'seo'">
                    <form action="{{ route('admin.settings.seo') }}" method="POST">
                        @csrf
                        <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-6">
                            <h3 class="text-lg font-medium text-gray-900">Programación SEO</h3>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Título por defecto</label>
                                <input type="text" name="seo_default_title" value="{{ $s('seo_default_title', 'Honda Paraguay - The Power of Dreams') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Descripción por defecto</label>
                                <textarea name="seo_default_description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">{{ $s('seo_default_description') }}</textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Keywords por defecto</label>
                                <input type="text" name="seo_default_keywords" value="{{ $s('seo_default_keywords') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Imagen OG por defecto (URL)</label>
                                <input type="text" name="seo_og_image" value="{{ $s('seo_og_image') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Directiva robots</label>
                                <input type="text" name="seo_robots" value="{{ $s('seo_robots', 'index, follow') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm" placeholder="index, follow">
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="px-4 py-2 bg-red-600 text-white text-sm rounded hover:bg-red-700 font-semibold uppercase tracking-widest">Guardar</button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Emails -->
                <div x-show="tab === 'emails'">
                    <form action="{{ route('admin.settings.emails') }}" method="POST">
                        @csrf
                        <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-6">
                            <h3 class="text-lg font-medium text-gray-900">Emails de Destino</h3>
                            <p class="text-sm text-gray-500">Configurá los emails donde llegarán los formularios del sitio.</p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Email formulario Test Drive</label>
                                    <input type="email" name="email_testdrive" value="{{ $s('email_testdrive') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm" placeholder="ventas@honda.com.py">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Email formulario Cotizar</label>
                                    <input type="email" name="email_cotizar" value="{{ $s('email_cotizar') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm" placeholder="ventas@honda.com.py">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Email formulario Contacto</label>
                                    <input type="email" name="email_contacto" value="{{ $s('email_contacto') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm" placeholder="info@honda.com.py">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Email formulario Landing Pages</label>
                                    <input type="email" name="email_landing" value="{{ $s('email_landing') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm" placeholder="marketing@honda.com.py">
                                </div>
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="px-4 py-2 bg-red-600 text-white text-sm rounded hover:bg-red-700 font-semibold uppercase tracking-widest">Guardar</button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- SMTP -->
                <div x-show="tab === 'smtp'" class="space-y-6">
                    @if($errors->any())
                        <div class="rounded-md bg-red-50 p-4">
                            <ul class="text-sm text-red-700 list-disc pl-5">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('admin.settings.smtp') }}" method="POST" x-data="smtpTester('{{ route('admin.settings.smtp.test') }}')">
                        @csrf
                        <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-6">
                            <h3 class="text-lg font-medium text-gray-900">Cuenta de envío (SMTP)</h3>
                            <p class="text-sm text-gray-500">Cuenta con la que el sitio envía los correos de los formularios. Si está desactivado, se usa la configuración del servidor (.env).</p>

                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="smtp_enabled" value="1" class="rounded border-gray-300" {{ $s('smtp_enabled') === '1' ? 'checked' : '' }}>
                                <span class="text-sm font-medium text-gray-700">Usar esta cuenta SMTP para enviar los correos del sitio</span>
                            </label>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Servidor SMTP</label>
                                    <input type="text" name="smtp_host" value="{{ $s('smtp_host') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm" placeholder="smtp.gmail.com">
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Puerto</label>
                                        <input type="number" name="smtp_port" value="{{ $s('smtp_port', '587') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm" placeholder="587">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Encriptación</label>
                                        @php $enc = $s('smtp_encryption', 'tls'); @endphp
                                        <select name="smtp_encryption" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                                            <option value="tls" @selected($enc === 'tls')>TLS / STARTTLS (587)</option>
                                            <option value="ssl" @selected($enc === 'ssl')>SSL (465)</option>
                                            <option value="none" @selected($enc === 'none')>Ninguna</option>
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Usuario</label>
                                    <input type="text" name="smtp_username" value="{{ $s('smtp_username') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm" autocomplete="off" placeholder="web@honda.com.py">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Contraseña</label>
                                    <input type="password" name="smtp_password" value="" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm" autocomplete="new-password" placeholder="{{ ($allSettings['smtp_password']->value ?? '') !== '' ? '•••••••• (guardada — dejar vacío para mantener)' : '' }}">
                                    @if(($allSettings['smtp_password']->value ?? '') !== '')
                                        <label class="mt-2 flex items-center gap-2">
                                            <input type="checkbox" name="smtp_password_clear" value="1" class="rounded border-gray-300">
                                            <span class="text-xs text-gray-500">Borrar contraseña guardada</span>
                                        </label>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Email remitente (From)</label>
                                    <input type="email" name="smtp_from_address" value="{{ $s('smtp_from_address') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm" placeholder="web@honda.com.py">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Nombre remitente</label>
                                    <input type="text" name="smtp_from_name" value="{{ $s('smtp_from_name') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm" placeholder="Honda Paraguay">
                                </div>
                            </div>

                            <!-- Prueba -->
                            <div class="rounded-md border border-gray-200 bg-gray-50 p-4 space-y-4">
                                <div>
                                    <h4 class="text-sm font-semibold text-gray-900">Probar la configuración</h4>
                                    <p class="text-xs text-gray-500">Usa los datos escritos arriba, aunque todavía no estén guardados. Si dejás la contraseña vacía, se usa la guardada.</p>
                                </div>
                                <div class="flex flex-col md:flex-row md:items-end gap-3">
                                    <button type="button" @click="run('verify')" :disabled="loading" class="px-4 py-2 bg-white border border-gray-300 text-gray-800 text-sm rounded hover:bg-gray-100 font-semibold disabled:opacity-50">
                                        Probar conexión y credenciales
                                    </button>
                                    <div class="md:flex-1">
                                        <label class="block text-xs font-medium text-gray-700">Enviar correo de prueba a</label>
                                        <input type="email" x-model="testEmail" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm" placeholder="destino@ejemplo.com">
                                    </div>
                                    <button type="button" @click="run('send')" :disabled="loading" class="px-4 py-2 bg-gray-800 text-white text-sm rounded hover:bg-gray-700 font-semibold disabled:opacity-50">
                                        Enviar correo de prueba
                                    </button>
                                </div>

                                <p x-show="loading" x-cloak class="text-sm text-gray-600">Probando… (puede tardar hasta 15 segundos)</p>

                                <div x-show="result" x-cloak class="rounded-md p-4 text-sm" :class="result && result.ok ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800'">
                                    <p class="font-semibold" x-text="result && result.ok ? (lastAction === 'send' ? 'Correo de prueba enviado correctamente.' : 'La conexión y las credenciales funcionan.') : 'La prueba falló.'"></p>
                                    <ul class="mt-2 space-y-2">
                                        <template x-for="step in (result ? result.steps : [])">
                                            <li>
                                                <span x-text="step.ok ? '✓' : '✗'" class="font-bold"></span>
                                                <span class="font-medium" x-text="step.label"></span>:
                                                <span x-text="step.detail"></span>
                                                <template x-if="step.raw">
                                                    <details class="mt-1 text-xs opacity-80">
                                                        <summary class="cursor-pointer">Detalle técnico</summary>
                                                        <pre class="whitespace-pre-wrap break-all" x-text="step.raw"></pre>
                                                    </details>
                                                </template>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="px-4 py-2 bg-red-600 text-white text-sm rounded hover:bg-red-700 font-semibold uppercase tracking-widest">Guardar</button>
                            </div>
                        </div>
                    </form>
                    <script>
                        function smtpTester(url) {
                            return {
                                url,
                                testEmail: @js(auth()->user()->email ?? ''),
                                loading: false,
                                result: null,
                                lastAction: null,
                                async run(action) {
                                    this.loading = true;
                                    this.result = null;
                                    this.lastAction = action;
                                    const data = new FormData(this.$root);
                                    data.set('action', action);
                                    data.set('test_email', this.testEmail || '');
                                    try {
                                        const res = await fetch(this.url, {
                                            method: 'POST',
                                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                            body: data,
                                        });
                                        const json = await res.json().catch(() => null);
                                        if (res.status === 422 && json && json.errors) {
                                            this.result = { ok: false, steps: Object.values(json.errors).flat().map(m => ({ ok: false, label: 'Datos', detail: m })) };
                                        } else if (!res.ok || !json) {
                                            this.result = { ok: false, steps: [{ ok: false, label: 'Error', detail: 'El servidor respondió ' + res.status + '. Recargá la página e intentá de nuevo.' }] };
                                        } else {
                                            this.result = json;
                                        }
                                    } catch (e) {
                                        this.result = { ok: false, steps: [{ ok: false, label: 'Error', detail: 'No se pudo contactar al servidor: ' + e.message }] };
                                    } finally {
                                        this.loading = false;
                                    }
                                },
                            };
                        }
                    </script>
                </div>

                <!-- Anti-spam (Google reCAPTCHA) -->
                @php
                    $rcSecretGuardada = ($allSettings['recaptcha_secret_key']->value ?? '') !== '';
                @endphp
                <div x-show="tab === 'recaptcha'">
                    <form action="{{ route('admin.settings.recaptcha') }}" method="POST"
                          x-data="recaptchaTester('{{ route('admin.settings.recaptcha.test') }}', @js($s('recaptcha_version', 'v3')))">
                        @csrf
                        <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-6">
                            <div>
                                <h3 class="text-lg font-medium text-gray-900">Google reCAPTCHA</h3>
                                <p class="text-sm text-gray-500">Protege los formularios del sitio (Contacto, Test Drive, Cotización y Landing pages) contra envíos automáticos de spam.
                                    Las claves se crean en <a href="https://www.google.com/recaptcha/admin/create" target="_blank" class="text-indigo-600 hover:underline">google.com/recaptcha/admin</a>, agregando el dominio <strong>{{ parse_url(config('app.url'), PHP_URL_HOST) }}</strong>. El tipo de clave debe coincidir con la versión elegida.</p>
                            </div>

                            @if($errors->has('recaptcha_site_key') || $errors->has('recaptcha_secret_key') || $errors->has('recaptcha_min_score'))
                                <div class="rounded-md bg-red-50 p-4 text-sm text-red-700">
                                    @foreach(['recaptcha_site_key', 'recaptcha_secret_key', 'recaptcha_min_score'] as $k)
                                        @error($k)<p>{{ $message }}</p>@enderror
                                    @endforeach
                                </div>
                            @endif

                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="recaptcha_enabled" value="1" class="rounded border-gray-300" {{ $s('recaptcha_enabled') === '1' ? 'checked' : '' }}>
                                <span class="text-sm font-medium text-gray-700">Proteger los formularios con reCAPTCHA</span>
                            </label>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Versión</label>
                                    <select name="recaptcha_version" x-model="version" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                                        <option value="v3">v3 — invisible, por puntaje (recomendado)</option>
                                        <option value="v2">v2 — casilla "No soy un robot"</option>
                                    </select>
                                </div>
                                <div x-show="version === 'v3'">
                                    <label class="block text-sm font-medium text-gray-700">Puntaje mínimo (0 a 1)</label>
                                    <input type="number" step="0.1" min="0" max="1" name="recaptcha_min_score" value="{{ $s('recaptcha_min_score', '0.5') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                                    <p class="mt-1 text-xs text-gray-500">Google puntúa cada envío de 0 (bot) a 1 (persona). Se rechaza lo que esté por debajo. 0.5 es el valor recomendado.</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Clave del sitio (site key)</label>
                                    <input type="text" name="recaptcha_site_key" x-ref="siteKey" value="{{ $s('recaptcha_site_key') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm font-mono" autocomplete="off">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Clave secreta (secret key)</label>
                                    <input type="password" name="recaptcha_secret_key" x-ref="secretKey" value="" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm font-mono" autocomplete="new-password"
                                           placeholder="{{ $rcSecretGuardada ? '•••••••• (guardada — dejar vacío para mantener)' : '' }}">
                                </div>
                            </div>

                            <!-- Prueba -->
                            <div class="rounded-md border border-gray-200 bg-gray-50 p-4 space-y-3">
                                <div>
                                    <h4 class="text-sm font-semibold text-gray-900">Probar las claves</h4>
                                    <p class="text-xs text-gray-500">Pide un token a Google con la clave del sitio y lo verifica con la clave secreta (la escrita, o la guardada si está vacía). No hace falta guardar antes.</p>
                                </div>
                                <div x-ref="widget" x-show="version === 'v2'"></div>
                                <button type="button" @click="probar()" :disabled="cargando" class="px-4 py-2 bg-white border border-gray-300 text-gray-800 text-sm rounded hover:bg-gray-100 font-semibold disabled:opacity-50">
                                    Probar claves
                                </button>
                                <p x-show="cargando" x-cloak class="text-sm text-gray-600">Verificando…</p>
                                <div x-show="resultado" x-cloak class="rounded-md p-3 text-sm" :class="resultado && resultado.ok ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800'">
                                    <p class="font-semibold" x-text="resultado ? resultado.mensaje : ''"></p>
                                    <p class="text-xs mt-1" x-show="resultado && resultado.detalle" x-text="resultado ? resultado.detalle : ''"></p>
                                </div>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="px-4 py-2 bg-red-600 text-white text-sm rounded hover:bg-red-700 font-semibold uppercase tracking-widest">Guardar</button>
                            </div>
                        </div>
                    </form>
                    <script>
                        function recaptchaTester(url, version) {
                            return {
                                url, version, cargando: false, resultado: null, cargadoCon: null, widgetId: null,
                                cargarScript(key) {
                                    // Google's script binds to one key/mode per page load.
                                    const modo = this.version + ':' + key;
                                    if (this.cargadoCon && this.cargadoCon !== modo) {
                                        return Promise.reject(new Error('Cambiaste la clave o la versión: guardá y recargá la página para volver a probar.'));
                                    }
                                    if (this.cargadoCon) return Promise.resolve();
                                    this.cargadoCon = modo;
                                    return new Promise((resolve, reject) => {
                                        window.__rcOnload = () => resolve();
                                        const s = document.createElement('script');
                                        s.src = 'https://www.google.com/recaptcha/api.js?onload=__rcOnload&hl=es&render=' + (this.version === 'v3' ? encodeURIComponent(key) : 'explicit');
                                        s.onerror = () => reject(new Error('No se pudo cargar el script de Google.'));
                                        document.head.appendChild(s);
                                    });
                                },
                                async token(key) {
                                    await this.cargarScript(key);
                                    if (this.version === 'v3') {
                                        const limite = new Promise((_, reject) => setTimeout(() => reject(new Error('Google no respondió. Revisá que la clave del sitio sea de tipo v3 y que el dominio esté autorizado en la consola de reCAPTCHA.')), 10000));
                                        return await Promise.race([new Promise((ok, err) => grecaptcha.ready(() => grecaptcha.execute(key, { action: 'admin_prueba' }).then(ok, err))), limite]);
                                    }
                                    if (this.widgetId === null) {
                                        this.widgetId = grecaptcha.render(this.$refs.widget, { sitekey: key });
                                        throw new Error('Marcá la casilla "No soy un robot" y volvé a presionar "Probar claves".');
                                    }
                                    const t = grecaptcha.getResponse(this.widgetId);
                                    if (!t) throw new Error('Marcá la casilla "No soy un robot" y volvé a presionar "Probar claves".');
                                    return t;
                                },
                                async probar() {
                                    const key = this.$refs.siteKey.value.trim();
                                    this.resultado = null;
                                    if (!key) { this.resultado = { ok: false, mensaje: 'Cargá la clave del sitio.' }; return; }
                                    this.cargando = true;
                                    try {
                                        let t;
                                        try {
                                            t = await this.token(key);
                                        } catch (e) {
                                            this.resultado = { ok: false, mensaje: e.message || 'Google rechazó la clave del sitio (¿dominio no autorizado o tipo de clave distinto a la versión?).' };
                                            return;
                                        }
                                        const data = new FormData(this.$root);
                                        data.set('token', t);
                                        const res = await fetch(this.url, { method: 'POST', headers: { 'Accept': 'application/json' }, body: data });
                                        const json = await res.json().catch(() => null);
                                        if (res.status === 422 && json && json.errors) {
                                            this.resultado = { ok: false, mensaje: Object.values(json.errors).flat().join(' ') };
                                        } else {
                                            this.resultado = json || { ok: false, mensaje: 'Error del servidor (' + res.status + ').' };
                                        }
                                        if (this.version === 'v2' && this.widgetId !== null) grecaptcha.reset(this.widgetId);
                                    } finally {
                                        this.cargando = false;
                                    }
                                },
                            };
                        }
                    </script>
                </div>

                @php
                    $defaultTestdrive = '[{"name":"nombre","label":"Nombre Completo","type":"text","required":true},{"name":"telefono","label":"Teléfono","type":"tel","required":true},{"name":"email","label":"Email","type":"email","required":true},{"name":"ciudad","label":"Ciudad","type":"text","required":true},{"name":"modelo","label":"Modelo","type":"select","required":true},{"name":"comentarios","label":"Comentarios","type":"textarea","required":false}]';
                    $defaultCotizar = '[{"name":"nombre","label":"Nombre Completo","type":"text","required":true},{"name":"telefono","label":"Teléfono","type":"tel","required":true},{"name":"email","label":"Email","type":"email","required":true},{"name":"ciudad","label":"Ciudad","type":"text","required":true},{"name":"modelo","label":"Modelo","type":"select","required":true},{"name":"comentarios","label":"Comentarios","type":"textarea","required":false}]';
                    $defaultLanding = '[{"name":"nombre","label":"Nombre","type":"text","required":true},{"name":"apellido","label":"Apellido","type":"text","required":true},{"name":"telefono","label":"Teléfono","type":"tel","required":true},{"name":"email","label":"Email","type":"email","required":true},{"name":"ciudad","label":"Ciudad","type":"text","required":true},{"name":"modelo","label":"Modelo","type":"select","required":true},{"name":"comentarios","label":"Comentarios","type":"textarea","required":false}]';

                    $formTestdrive = $s('form_testdrive_fields', $defaultTestdrive);
                    $formCotizar = $s('form_cotizar_fields', $defaultCotizar);
                    $formLanding = $s('form_landing_fields', $defaultLanding);
                @endphp

                <!-- Formularios -->
                <div x-show="tab === 'forms'" x-data="formFieldsManager()" x-init="initData(window.__formFieldsData)">
                    <form action="{{ route('admin.settings.forms') }}" method="POST" @submit="serializeAll()">
                        @csrf
                        <input type="hidden" name="form_testdrive_fields" :value="serialized.testdrive">
                        <input type="hidden" name="form_cotizar_fields" :value="serialized.cotizar">
                        <input type="hidden" name="form_landing_fields" :value="serialized.landing">

                        <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-8">
                            <div>
                                <h3 class="text-lg font-medium text-gray-900">Configuración de Formularios</h3>
                                <p class="text-sm text-gray-500">Agregá, editá o eliminá los campos de cada formulario. Los campos de tipo <strong>Select (Modelos)</strong> se completan automáticamente con los modelos cargados en el sitio.</p>
                            </div>

                            <template x-for="section in sections" :key="section.key">
                                <div class="space-y-3">
                                    <h4 class="text-md font-semibold text-gray-800 border-b pb-2" x-text="section.title"></h4>

                                    <div class="overflow-x-auto">
                                        <table class="min-w-full text-sm">
                                            <thead>
                                                <tr class="text-left text-xs text-gray-500 uppercase tracking-wider">
                                                    <th class="px-2 py-1 w-8">#</th>
                                                    <th class="px-2 py-1">Nombre campo</th>
                                                    <th class="px-2 py-1">Etiqueta</th>
                                                    <th class="px-2 py-1">Tipo</th>
                                                    <th class="px-2 py-1 w-20 text-center">Oculto</th>
                                                    <th class="px-2 py-1">Valor fijo</th>
                                                    <th class="px-2 py-1 w-20 text-center">Requerido</th>
                                                    <th class="px-2 py-1 w-24 text-center">Orden</th>
                                                    <th class="px-2 py-1 w-10"></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <template x-for="(field, idx) in forms[section.key]" :key="field._uid">
                                                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                                                        <td class="px-2 py-2 text-gray-400" x-text="idx + 1"></td>
                                                        <td class="px-2 py-2">
                                                            <input type="text" x-model="field.name" class="block w-full rounded border-gray-300 shadow-sm sm:text-sm" placeholder="nombre_campo">
                                                        </td>
                                                        <td class="px-2 py-2" :class="field.type === 'hidden' ? 'opacity-40' : ''">
                                                            <input type="text" x-model="field.label" :disabled="field.type === 'hidden'" class="block w-full rounded border-gray-300 shadow-sm sm:text-sm" placeholder="Etiqueta visible">
                                                        </td>
                                                        <td class="px-2 py-2" :class="field.type === 'hidden' ? 'opacity-40' : ''">
                                                            <select x-model="field.type" x-show="field.type !== 'hidden'" class="block w-full rounded border-gray-300 shadow-sm sm:text-sm">
                                                                <option value="text">Texto</option>
                                                                <option value="email">Email</option>
                                                                <option value="tel">Teléfono</option>
                                                                <option value="number">Número</option>
                                                                <option value="textarea">Área de texto</option>
                                                                <option value="select">Select (Modelos)</option>
                                                            </select>
                                                            <span x-show="field.type === 'hidden'" class="text-xs text-gray-400 italic">oculto</span>
                                                        </td>
                                                        <td class="px-2 py-2 text-center">
                                                            <input type="checkbox"
                                                                :checked="field.type === 'hidden'"
                                                                @change="field.type = $event.target.checked ? 'hidden' : 'text'"
                                                                class="h-4 w-4 rounded border-gray-300 text-indigo-600">
                                                        </td>
                                                        <td class="px-2 py-2">
                                                            <template x-if="field.type === 'hidden'">
                                                                <input type="text" x-model="field.value" class="block w-full rounded border-gray-300 shadow-sm sm:text-sm" placeholder="Valor fijo">
                                                            </template>
                                                            <template x-if="field.type !== 'hidden'">
                                                                <span class="text-xs text-gray-400">-</span>
                                                            </template>
                                                        </td>
                                                        <td class="px-2 py-2 text-center">
                                                            <input type="checkbox" x-model="field.required" class="h-4 w-4 rounded border-gray-300 text-indigo-600">
                                                        </td>
                                                        <td class="px-2 py-2 text-center">
                                                            <div class="inline-flex items-center gap-1">
                                                                <button type="button" @click="moveUp(section.key, idx)" :disabled="idx === 0" class="p-0.5 rounded hover:bg-gray-200 disabled:opacity-25 disabled:cursor-default" title="Subir">
                                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
                                                                </button>
                                                                <button type="button" @click="moveDown(section.key, idx)" :disabled="idx === forms[section.key].length - 1" class="p-0.5 rounded hover:bg-gray-200 disabled:opacity-25 disabled:cursor-default" title="Bajar">
                                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                                                </button>
                                                            </div>
                                                        </td>
                                                        <td class="px-2 py-2 text-center">
                                                            <button type="button" @click="removeField(section.key, idx)" class="text-red-500 hover:text-red-700" title="Eliminar campo">
                                                                <svg class="w-4 h-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>

                                    <button type="button" @click="addField(section.key)" class="inline-flex items-center gap-1 text-sm text-indigo-600 hover:text-indigo-800 font-medium">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                        Agregar campo
                                    </button>
                                </div>
                            </template>

                            <div class="flex justify-end pt-4 border-t">
                                <button type="submit" class="px-4 py-2 bg-red-600 text-white text-sm rounded hover:bg-red-700 font-semibold uppercase tracking-widest">Guardar</button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- WhatsApp -->
                <div x-show="tab === 'whatsapp'">
                    <form action="{{ route('admin.settings.whatsapp') }}" method="POST">
                        @csrf
                        <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-6">
                            <h3 class="text-lg font-medium text-gray-900">Configuración de WhatsApp</h3>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Número de WhatsApp</label>
                                <input type="text" name="whatsapp_number" value="{{ $s('whatsapp_number', '595217285717') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm" placeholder="595217285717">
                                <p class="mt-1 text-xs text-gray-500">Formato internacional sin + ni espacios. Ej: 595217285717</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Mensaje predeterminado</label>
                                <input type="text" name="whatsapp_message" value="{{ $s('whatsapp_message') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm" placeholder="Hola, me gustaría obtener más información...">
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="px-4 py-2 bg-red-600 text-white text-sm rounded hover:bg-red-700 font-semibold uppercase tracking-widest">Guardar</button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Integraciones -->
                @php
                    $defaultMapping = '{"name":"nombre","surname":"apellido","phone":"telefono","model_name":"modelo","branch_name":""}';
                    $planifyMappingTestdrive = json_decode($s('planify_mapping_testdrive', $defaultMapping), true) ?: [];
                    $planifyMappingCotizar = json_decode($s('planify_mapping_cotizar', $defaultMapping), true) ?: [];
                    $planifyMappingLanding = json_decode($s('planify_mapping_landing', $defaultMapping), true) ?: [];

                    $hardcodedFields = ['modelo'];
                    $formFieldsByType = [];
                    foreach (['testdrive' => $formTestdrive, 'cotizar' => $formCotizar, 'landing' => $formLanding] as $fKey => $fJson) {
                        $fields = is_string($fJson) ? json_decode($fJson, true) : $fJson;
                        $names = [];
                        if (is_array($fields)) {
                            foreach ($fields as $f) {
                                if (!empty($f['name'])) {
                                    $names[] = $f['name'];
                                }
                            }
                        }
                        foreach ($hardcodedFields as $hf) {
                            if (!in_array($hf, $names)) $names[] = $hf;
                        }
                        sort($names);
                        $formFieldsByType[$fKey] = $names;
                    }

                    $planifyFields = [
                        'name' => 'Nombre del contacto',
                        'surname' => 'Apellido del contacto',
                        'phone' => 'Teléfono del contacto',
                        'model_name' => 'Modelo de vehículo consultado',
                        'branch_name' => 'Sucursal / punto de venta',
                    ];

                    $planifySections = [
                        'testdrive' => ['title' => 'Formulario Test Drive', 'mapping' => $planifyMappingTestdrive],
                        'cotizar' => ['title' => 'Formulario Cotizar', 'mapping' => $planifyMappingCotizar],
                        'landing' => ['title' => 'Formulario Landing Pages', 'mapping' => $planifyMappingLanding],
                    ];
                @endphp
                <div x-show="tab === 'integrations'">
                    <form action="{{ route('admin.settings.integrations') }}" method="POST">
                        @csrf

                        <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-6">
                            <div>
                                <h3 class="text-lg font-medium text-gray-900">Integración Planify</h3>
                                <p class="text-sm text-gray-500">Configurá el envío automático de leads a la API de Planify. Cada formulario tiene su propio mapeo de campos. El campo <strong>source</strong> se asigna automáticamente: <em>"Web Form"</em> para Test Drive/Cotizar, <em>"Google Ads"</em> para Landing Pages.</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">URL de la API</label>
                                <input type="text" name="planify_api_url" value="{{ $s('planify_api_url', 'https://planifypy.herokuapp.com/callbacks/create') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm font-mono text-xs" placeholder="https://planifypy.herokuapp.com/callbacks/create">
                            </div>

                            @foreach ($planifySections as $sKey => $sData)
                                <div class="space-y-3 border rounded-lg p-4">
                                    <div class="flex items-center justify-between">
                                        <h4 class="text-sm font-semibold text-gray-800">{{ $sData['title'] }}</h4>
                                        <label class="inline-flex items-center gap-2">
                                            <input type="checkbox" name="planify_enabled_{{ $sKey }}" value="1" {{ $s('planify_enabled_' . $sKey) == '1' ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-300 text-indigo-600">
                                            <span class="text-sm text-gray-700">Activar envío a Planify</span>
                                        </label>
                                    </div>

                                    <div class="overflow-x-auto">
                                        <table class="min-w-full text-sm">
                                            <thead>
                                                <tr class="text-left text-xs text-gray-500 uppercase tracking-wider">
                                                    <th class="px-3 py-2 w-36">Campo Planify</th>
                                                    <th class="px-3 py-2">Descripción</th>
                                                    <th class="px-3 py-2 w-48">Campo del formulario</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($planifyFields as $pKey => $pDesc)
                                                    <tr class="border-b border-gray-100">
                                                        <td class="px-3 py-2 font-mono text-xs font-semibold text-gray-800">{{ $pKey }}</td>
                                                        <td class="px-3 py-2 text-gray-500 text-xs">{{ $pDesc }}</td>
                                                        <td class="px-3 py-2">
                                                            <select name="planify_map_{{ $sKey }}[{{ $pKey }}]" class="block w-full rounded border-gray-300 shadow-sm sm:text-sm">
                                                                <option value="">-- No mapear --</option>
                                                                @foreach ($formFieldsByType[$sKey] as $opt)
                                                                    <option value="{{ $opt }}" {{ ($sData['mapping'][$pKey] ?? '') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach

                            <div class="flex items-center justify-between pt-4 border-t">
                                <a href="{{ route('admin.planify-logs.index') }}" class="text-sm text-indigo-600 hover:text-indigo-800">Ver historial de envíos</a>
                                <button type="submit" class="px-4 py-2 bg-red-600 text-white text-sm rounded hover:bg-red-700 font-semibold uppercase tracking-widest">Guardar</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    window.__formFieldsData = {
        testdrive: {!! $formTestdrive !!},
        cotizar: {!! $formCotizar !!},
        landing: {!! $formLanding !!}
    };
</script>
<script>
let _uidCounter = 0;
function assignUids(arr) {
    return arr.map(f => ({ value: '', ...f, _uid: ++_uidCounter }));
}
document.addEventListener('alpine:init', () => {
    Alpine.data('formFieldsManager', () => ({
        forms: { testdrive: [], cotizar: [], landing: [] },
        serialized: { testdrive: '', cotizar: '', landing: '' },
        sections: [
            { key: 'testdrive', title: 'Formulario Test Drive' },
            { key: 'cotizar', title: 'Formulario Cotizar' },
            { key: 'landing', title: 'Formulario Landing Pages' },
        ],
        initData(data) {
            this.forms.testdrive = assignUids(JSON.parse(JSON.stringify(data.testdrive || [])));
            this.forms.cotizar = assignUids(JSON.parse(JSON.stringify(data.cotizar || [])));
            this.forms.landing = assignUids(JSON.parse(JSON.stringify(data.landing || [])));
        },
        moveUp(key, idx) {
            if (idx <= 0) return;
            const arr = this.forms[key];
            [arr[idx - 1], arr[idx]] = [arr[idx], arr[idx - 1]];
        },
        moveDown(key, idx) {
            const arr = this.forms[key];
            if (idx >= arr.length - 1) return;
            [arr[idx], arr[idx + 1]] = [arr[idx + 1], arr[idx]];
        },
        addField(key) {
            this.forms[key].push({ name: '', label: '', type: 'text', required: false, value: '', _uid: ++_uidCounter });
        },
        removeField(key, idx) {
            if (confirm('¿Eliminar este campo?')) {
                this.forms[key].splice(idx, 1);
            }
        },
        serializeAll() {
            const clean = arr => arr.map(({_uid, ...rest}) => rest);
            this.serialized.testdrive = JSON.stringify(clean(this.forms.testdrive));
            this.serialized.cotizar = JSON.stringify(clean(this.forms.cotizar));
            this.serialized.landing = JSON.stringify(clean(this.forms.landing));
        }
    }));
});
</script>
@endpush
