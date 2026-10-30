{{-- Put just before </body> --}}
<script src="{{ asset('fun/fun.js') }}?v={{ filemtime(public_path('fun/fun.js')) }}" defer></script>
{{-- Capri, my AI, shows up now and then (add ?capri to the URL to call her) --}}
<script>window.CAPRI_MODEL = @json(asset('models/capri.glb'));</script>
@vite('resources/js/capri/cameo.js')
