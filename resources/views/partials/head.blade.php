<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', '訂餐系統') : config('app.name', '訂餐系統') }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])

<script>
    // 沿用舊版「主題切換」存在 localStorage 的設定
    (function () {
        const legacy = localStorage.getItem('theme');
        if (legacy && ! localStorage.getItem('flux.appearance')) {
            localStorage.setItem('flux.appearance', legacy);
        }
        localStorage.removeItem('theme');
    })();

    function openLightbox(src, alt) {
        window.dispatchEvent(new CustomEvent('open-lightbox', {
            detail: { src: src, alt: alt || '' }
        }));
    }
</script>

@fluxAppearance
