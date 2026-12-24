{{-- 線條圖示，畫法與尺寸（16px、線寬 1.8）和短網址系統相同；大小由 .ui-icon 決定 --}}
@props(['name'])
@php
$paths = [
    // 與短網址系統共用
    'home' => '<path d="M4 11l8-7 8 7v9h-5v-6H9v6H4z"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 20c1-4 4-6 8-6s7 2 8 6"/>',
    'log' => '<path d="M6 3h9l4 4v14H6zM9 12h7M9 16h7"/>',
    'calendar' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>',
    'bars' => '<path d="M5 20v-7M12 20V5M19 20v-10"/>',
    'sidebar' => '<rect x="4" y="5" width="16" height="14" rx="2"/><path d="M9.5 5v14"/>',
    'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6 7 7M17 17l1.4 1.4M5.6 18.4 7 17M17 7l1.4-1.4"/>',
    'moon' => '<path d="M20 14.5A8 8 0 0 1 9.500 4 8 8 0 1 0 20 14.500z"/>',
    'screen' => '<rect x="4" y="5" width="16" height="11" rx="2"/><path d="M9 20h6"/>',
    'edit' => '<path d="M4 20h4L19 9l-4-4L4 16zM13 7l4 4"/>',
    'logout' => '<path d="M10 4H5v16h5M14 8l4 4-4 4M9 12h9"/>',
    // 訂餐系統專用，依同樣畫法補上
    'print' => '<path d="M7 9V4h10v5M7 17H4V9h16v8h-3M7 14h10v6H7z"/>',
    'download' => '<path d="M12 3v12M8 11l4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>',
    'bag' => '<path d="M5 8h14l1 12H4zM9 11V7a3 3 0 0 1 6 0v4"/>',
    'orders' => '<rect x="5" y="5" width="14" height="16" rx="2"/><path d="M9 3h6v4H9zM9 12h6M9 16h6"/>',
    'wallet' => '<path d="M18 8V5H6a2 2 0 0 0 0 4h14v11H6a2 2 0 0 1-2-2V7M16 14.500h.01"/>',
    'store' => '<path d="M5 11v9h14v-9M4 9l2-5h12l2 5a2.700 2.700 0 0 1-5.300 0 2.700 2.700 0 0 1-5.400 0A2.700 2.700 0 0 1 4 9zM10 20v-5h4v5"/>',
    'money' => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.500"/><path d="M6.500 12h.01M17.500 12h.01"/>',
    'settings' => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
    'shield' => '<path d="M12 3l7 3v5c0 5-3 8-7 10-4-2-7-5-7-10V6zM9 12l2 2 4-4"/>',
    'ban' => '<circle cx="12" cy="12" r="8"/><path d="M6.500 6.500l11 11"/>',
    'check' => '<circle cx="12" cy="12" r="8"/><path d="M8.500 12l2.500 2.500 4.500-5"/>',
];
@endphp
<svg {{ $attributes->class('ui-icon') }} viewBox="0 0 24 24" aria-hidden="true">{!! $paths[$name] ?? '' !!}</svg>
