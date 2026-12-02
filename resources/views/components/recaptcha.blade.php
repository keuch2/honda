@props(['action' => 'formulario'])
{{-- Google reCAPTCHA for public forms (Admin > Configuración > Anti-spam). Renders nothing while disabled. --}}
@php($rc = \App\Services\Recaptcha::activo() ? \App\Services\Recaptcha::config() : null)
@if($rc)
    @if($rc['version'] === 'v2')
        <div class="g-recaptcha" data-sitekey="{{ $rc['site_key'] }}" style="margin: 0 0 16px;"></div>
    @else
        <input type="hidden" name="g-recaptcha-response" value="" data-recaptcha-v3="{{ preg_replace('/[^A-Za-z_\/]/', '_', $action) }}">
    @endif
@endif
