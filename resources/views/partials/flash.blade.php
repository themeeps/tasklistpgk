{{-- Flash messages, shown as SweetAlert2 popups by resources/js/flash.js --}}
@php($flash = collect(['success', 'error'])->mapWithKeys(fn ($key) => [$key => session($key)])->filter())
@if($flash->isNotEmpty())
    <script type="application/json" id="flash-messages">@json($flash)</script>
@endif
