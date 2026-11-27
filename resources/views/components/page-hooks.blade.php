{{--
    Standalone pages without the app bundle (print views): the strict script policy blocks inline handlers, so this
    one nonce'd script wires up the same data hooks the bundle provides (see resources/js/dom-hooks.js):
    [data-print] opens the print dialog; <select data-auto-submit> submits its form on change.
--}}
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    document.querySelectorAll('[data-print]').forEach((button) => button.addEventListener('click', () => window.print()));
    document.querySelectorAll('[data-auto-submit]').forEach((control) => control.addEventListener('change', () => control.form?.submit()));
</script>
