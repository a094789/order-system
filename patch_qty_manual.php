<?php
$file = '/var/www/order-system/resources/views/menu/show.blade.php';
$c = file_get_contents($file);

// 1. 可輸入數字 input：移除 readonly，加 max="999"、x-on:change clamp，寬度 w-16
$c = str_replace(
    '<input type="number" x-model.number="quantities[{{ $item->id }}]" name="items[{{ $item->id }}]" min="0" class="w-14 text-center border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm py-1" readonly>',
    '<input type="number" x-model.number="quantities[{{ $item->id }}]" min="0" max="999"
                                               x-on:change="quantities[{{ $item->id }}] = Math.min(999, Math.max(0, parseInt($el.value) || 0))"
                                               class="w-16 text-center border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm py-1">',
    $c
);

// 2. increment 加上 999 上限
$c = str_replace(
    'increment(id) { this.quantities[id] = (this.quantities[id] || 0) + 1; },',
    'increment(id) { this.quantities[id] = Math.min(999, (this.quantities[id] || 0) + 1); },',
    $c
);

file_put_contents($file, $c);
echo "[OK] quantity input: manual editable, max 999, w-16\n";