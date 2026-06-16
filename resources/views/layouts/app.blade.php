<!DOCTYPE html>
<html lang="zh-Hant" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', '訂餐系統') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        (function() {
            const theme = localStorage.getItem('theme');
            if (theme === 'dark' || (!theme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();

        function openLightbox(src, alt) {
            window.dispatchEvent(new CustomEvent('open-lightbox', {
                detail: {
                    src: src,
                    alt: alt || ''
                }
            }));
        }
    </script>
    <style>
        .dark input[type="date"],
        .dark input[type="time"] { color-scheme: dark; }

        /* Dark mode: replace Tailwind blue-tinted gray with pure neutral gray */
        .dark,
        .dark body { background-color: #111111; }
        .dark .dark\:bg-gray-900 { background-color: #111111; }
        .dark .dark\:bg-gray-800 { background-color: #1e1e1e; }
        .dark .dark\:bg-gray-700 { background-color: #2d2d2d; }
        .dark .dark\:bg-gray-600 { background-color: #404040; }
        .dark .dark\:hover\:bg-gray-700:hover,
        .dark .dark\:hover\:bg-gray-700\/50:hover,
        .dark .dark\:hover\:bg-gray-700\/80:hover { background-color: rgba(54,54,54,0.7); }
        .dark .dark\:hover\:bg-gray-600:hover { background-color: #3d3d3d; }
        .dark .dark\:border-gray-700 { border-color: #3a3a3a; }
        .dark .dark\:border-gray-600 { border-color: #4e4e4e; }
        .dark .dark\:divide-gray-700 > * + * { border-color: #3a3a3a; }
    </style>
</head>

<body class="font-sans antialiased h-full bg-gray-100 dark:bg-gray-900">
    <div class="min-h-screen">
        @include('layouts.navigation')

        @if (session('success'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
            <div class="bg-green-100 dark:bg-green-900 border border-green-400 dark:border-green-600 text-green-800 dark:text-green-200 rounded-lg px-4 py-3">
                {{ session('success') }}
            </div>
        </div>
        @endif

        @if ($errors->any())
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
            <div class="bg-red-100 dark:bg-red-900 border border-red-400 dark:border-red-600 text-red-800 dark:text-red-200 rounded-lg px-4 py-3">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        @endif

        <main>
            {{ $slot }}
        </main>
    </div>

    {{-- 全域 Lightbox（支援縮放、拖曳） --}}
    <script>
        function lightboxApp() {
            return {
                visible: false,
                src: '',
                alt: '',
                scale: 1,
                tx: 0,
                ty: 0,
                dragging: false,
                pinching: false,
                wasDragging: false,
                lastX: 0,
                lastY: 0,
                lastDist: 0,
                lastMidX: 0,
                lastMidY: 0,

                imgStyle() {
                    const cursor = this.dragging ? 'grabbing' : (this.scale > 1 ? 'grab' : 'zoom-in');
                    const tr = (this.dragging || this.pinching) ? 'none' : 'transform 0.07s ease-out';
                    return `max-height:65vh;max-width:70vw;transform:translate(${this.tx}px,${this.ty}px) scale(${this.scale});cursor:${cursor};transition:${tr};`;
                },

                init() {
                    const el = this.$el;

                    // 滾輪縮放（縮放點跟隨游標）
                    el.addEventListener('wheel', (e) => {
                        e.preventDefault();
                        if (!this.visible) return;
                        const f = e.deltaY < 0 ? 1.15 : 1 / 1.15;
                        const ns = Math.max(1, Math.min(8, this.scale * f));
                        if (ns === this.scale) return;
                        const r = ns / this.scale;
                        this.tx = (e.clientX - innerWidth / 2) * (1 - r) + this.tx * r;
                        this.ty = (e.clientY - innerHeight / 2) * (1 - r) + this.ty * r;
                        this.scale = ns;
                        if (this.scale <= 1) {
                            this.scale = 1;
                            this.tx = 0;
                            this.ty = 0;
                        }
                    }, {
                        passive: false
                    });

                    // 滑鼠拖曳
                    el.addEventListener('mousemove', (e) => {
                        if (!this.dragging) return;
                        const dx = e.clientX - this.lastX,
                            dy = e.clientY - this.lastY;
                        if (Math.abs(dx) > 2 || Math.abs(dy) > 2) this.wasDragging = true;
                        this.tx += dx;
                        this.ty += dy;
                        this.lastX = e.clientX;
                        this.lastY = e.clientY;
                    });
                    el.addEventListener('mouseup', () => {
                        this.dragging = false;
                    });
                    el.addEventListener('mouseleave', () => {
                        this.dragging = false;
                    });

                    // 觸控：雙指 pinch 縮放 + 單指拖曳
                    el.addEventListener('touchstart', (e) => {
                        if (!this.visible) return;
                        const t = e.touches;
                        if (t.length === 2) {
                            e.preventDefault();
                            this.pinching = true;
                            this.dragging = false;
                            this.lastDist = Math.hypot(t[1].clientX - t[0].clientX, t[1].clientY - t[0].clientY);
                            this.lastMidX = (t[0].clientX + t[1].clientX) / 2;
                            this.lastMidY = (t[0].clientY + t[1].clientY) / 2;
                        } else if (t.length === 1) {
                            this.dragging = true;
                            this.wasDragging = false;
                            this.lastX = t[0].clientX;
                            this.lastY = t[0].clientY;
                        }
                    }, {
                        passive: false
                    });

                    el.addEventListener('touchmove', (e) => {
                        e.preventDefault();
                        if (!this.visible) return;
                        const t = e.touches;
                        if (t.length === 2 && this.pinching) {
                            const dist = Math.hypot(t[1].clientX - t[0].clientX, t[1].clientY - t[0].clientY);
                            const midX = (t[0].clientX + t[1].clientX) / 2;
                            const midY = (t[0].clientY + t[1].clientY) / 2;
                            const ns = Math.max(1, Math.min(8, this.scale * (dist / this.lastDist)));
                            const r = ns / this.scale;
                            // 縮放（以上一個 mid 為基準）+ 位移（mid 移動）
                            this.tx = (this.lastMidX - innerWidth / 2) * (1 - r) + this.tx * r + (midX - this.lastMidX);
                            this.ty = (this.lastMidY - innerHeight / 2) * (1 - r) + this.ty * r + (midY - this.lastMidY);
                            this.scale = ns;
                            if (this.scale <= 1) {
                                this.scale = 1;
                                this.tx = 0;
                                this.ty = 0;
                            }
                            this.lastDist = dist;
                            this.lastMidX = midX;
                            this.lastMidY = midY;
                        } else if (t.length === 1 && this.dragging) {
                            const dx = t[0].clientX - this.lastX,
                                dy = t[0].clientY - this.lastY;
                            if (Math.abs(dx) > 2 || Math.abs(dy) > 2) this.wasDragging = true;
                            this.tx += dx;
                            this.ty += dy;
                            this.lastX = t[0].clientX;
                            this.lastY = t[0].clientY;
                        }
                    }, {
                        passive: false
                    });

                    el.addEventListener('touchend', (e) => {
                        if (e.touches.length < 2) this.pinching = false;
                        if (e.touches.length === 0) this.dragging = false;
                    });
                },

                openImg(src, alt) {
                    this.src = src;
                    this.alt = alt || '';
                    this.scale = 1;
                    this.tx = 0;
                    this.ty = 0;
                    this.dragging = false;
                    this.wasDragging = false;
                    this.pinching = false;
                    document.body.style.overflow = 'hidden';
                    this.visible = true;
                },

                closeImg() {
                    this.visible = false;
                    this.scale = 1;
                    this.tx = 0;
                    this.ty = 0;
                    document.body.style.overflow = '';
                },

                startDrag(e) {
                    if (e.button !== 0 || e.target.closest('button')) return;
                    e.preventDefault();
                    this.dragging = true;
                    this.wasDragging = false;
                    this.lastX = e.clientX;
                    this.lastY = e.clientY;
                },

                clickOverlay() {
                    if (!this.wasDragging) this.closeImg();
                    this.wasDragging = false;
                },

                toggleZoom(e) {
                    if (this.scale > 1) {
                        this.scale = 1;
                        this.tx = 0;
                        this.ty = 0;
                    } else {
                        const r = 3;
                        this.tx = (e.clientX - innerWidth / 2) * (1 - r);
                        this.ty = (e.clientY - innerHeight / 2) * (1 - r);
                        this.scale = r;
                    }
                }
            };
        }
    </script>

    <div x-data="lightboxApp()"
        x-init="init()"
        @open-lightbox.window="openImg($event.detail.src, $event.detail.alt)"
        @keydown.escape.window="closeImg()"
        x-show="visible"
        x-ref="overlay"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @mousedown="startDrag($event)"
        @click.self="clickOverlay()"
        class="fixed inset-0 bg-black/85 z-50 flex items-center justify-center select-none overflow-hidden"
        style="display:none">

        {{-- 關閉按鈕 --}}
        <button @click.stop="closeImg()"
            class="absolute top-4 right-4 text-white/70 hover:text-white bg-black/40 hover:bg-black/60 rounded-full p-2 transition z-10">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        {{-- 縮放比例標示 --}}
        <span x-show="scale > 1.05"
            x-text="scale.toFixed(1) + '×'"
            class="absolute top-4 left-1/2 -translate-x-1/2 text-white/60 text-xs bg-black/40 px-2 py-1 rounded pointer-events-none">
        </span>

        {{-- 操作提示 --}}
        <p x-show="scale <= 1"
            class="absolute bottom-5 left-1/2 -translate-x-1/2 text-white/30 text-xs pointer-events-none whitespace-nowrap">
            滾輪縮放・雙擊放大・拖曳移動・Esc 關閉
        </p>

        {{-- 圖片 --}}
        <img :src="src" :alt="alt"
            x-ref="img"
            :style="imgStyle()"
            @dblclick.stop="toggleZoom($event)"
            draggable="false"
            class="object-contain rounded-lg shadow-2xl">
    </div>

    {{-- 回到頂部 --}}
    <div x-data="{ show: false }"
        x-init="window.addEventListener('scroll', () => { show = window.scrollY > 300 })"
        class="fixed bottom-6 right-6 z-40">
        <button x-show="show"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-75"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-75"
            @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
            style="display:none"
            title="回到頂部"
            class="p-2.5 rounded-full bg-white dark:bg-gray-700 shadow-lg border border-gray-200 dark:border-gray-600 text-gray-500 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600 hover:scale-110 transition-all duration-200 focus:outline-none">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18" />
            </svg>
        </button>
    </div>
</body>

</html>