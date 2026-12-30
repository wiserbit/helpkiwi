@php
    $gaId = trim((string) config('helpkiwi.analytics.ga_measurement_id', ''));
    $validGaId = $gaId !== '' && preg_match('/^G-[A-Z0-9]+$/i', $gaId) === 1;
@endphp
@if ($validGaId)
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '{{ $gaId }}', { anonymize_ip: true });
    </script>
@endif
