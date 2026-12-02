{{-- Loads Google reCAPTCHA once per page when enabled. See components/recaptcha.blade.php. --}}
@php($rc = \App\Services\Recaptcha::activo() ? \App\Services\Recaptcha::config() : null)
@if($rc)
    @if($rc['version'] === 'v2')
        <script src="https://www.google.com/recaptcha/api.js?hl=es" async defer></script>
        <script>
            // Reset v2 widgets after AJAX submissions (modals) so they can be solved again.
            document.addEventListener('honda:form-sent', function (e) {
                if (window.grecaptcha && e.target.querySelector('.g-recaptcha')) {
                    try { grecaptcha.reset(); } catch (err) {}
                }
            });
        </script>
    @else
        <script src="https://www.google.com/recaptcha/api.js?render={{ $rc['site_key'] }}&hl=es"></script>
        <script>
            // v3: right before any form with a [data-recaptcha-v3] input is submitted, fetch a
            // fresh token (they expire after 2 minutes), then re-submit so the form's own
            // handlers (e.g. the AJAX modals in script.js) run with the token in place.
            document.addEventListener('submit', function (e) {
                var form = e.target;
                var input = form.querySelector && form.querySelector('input[data-recaptcha-v3]');
                if (!input) return;
                if (form.dataset.recaptchaListo === '1') { form.dataset.recaptchaListo = ''; return; }

                e.preventDefault();
                e.stopImmediatePropagation();

                // Deferred: browsers ignore a submit requested while the previous submit event is still being dispatched.
                var reenviar = function () {
                    setTimeout(function () {
                        form.dataset.recaptchaListo = '1';
                        if (typeof form.requestSubmit === 'function') { form.requestSubmit(); } else { form.submit(); }
                    }, 0);
                };

                if (!window.grecaptcha) { reenviar(); return; }
                grecaptcha.ready(function () {
                    grecaptcha.execute(@js($rc['site_key']), { action: input.dataset.recaptchaV3 })
                        .then(function (token) { input.value = token; reenviar(); })
                        .catch(reenviar);
                });
            }, true);
        </script>
    @endif
@endif
