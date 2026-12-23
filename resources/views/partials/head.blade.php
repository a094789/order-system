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
{{-- 中文字體與短網址系統相同；載入失敗時退回系統中文字體 --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+TC:wght@400;500;600;700&display=swap" rel="stylesheet">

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

    // 側欄收合：畫面出現前先套用，避免閃動；換頁（wire:navigate）後再套一次
    (function () {
        // 沿用上一版（Flux 側欄）記住的收合狀態
        const old = localStorage.getItem('flux-sidebar-collapsed-desktop');
        if (old !== null) {
            if (localStorage.getItem('nav-collapsed') === null) localStorage.setItem('nav-collapsed', old === 'true' ? '1' : '0');
            localStorage.removeItem('flux-sidebar-collapsed-desktop');
        }
        const apply = () => document.documentElement.classList.toggle('nav-collapsed', localStorage.getItem('nav-collapsed') === '1');
        apply();
        document.addEventListener('livewire:navigated', apply);
    })();

    function openLightbox(src, alt) {
        window.dispatchEvent(new CustomEvent('open-lightbox', {
            detail: { src: src, alt: alt || '' }
        }));
    }
</script>

@fluxAppearance
