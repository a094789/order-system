<?php
$file = '/var/www/order-system/resources/views/menu/show.blade.php';
$c = file_get_contents($file);

// 1. 移除 inline style（用 qty-input class 取代）
$c = str_replace(
    'style="-webkit-appearance:none;-moz-appearance:textfield;appearance:textfield;" class="w-16',
    'class="qty-input w-16',
    $c
);

// 2. 在 </x-app-layout> 前加入 <style> 區塊
$c = str_replace(
    '</x-app-layout>',
    '<style>
input[type=number].qty-input::-webkit-outer-spin-button,
input[type=number].qty-input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
input[type=number].qty-input { -moz-appearance: textfield; }
</style>
</x-app-layout>',
    $c
);

file_put_contents($file, $c);
echo "[OK] spinner hidden via <style> block\n";