<?php
$file = '/var/www/order-system/resources/views/menu/show.blade.php';
$c = file_get_contents($file);

// 在 number input 的 class 前插入 style 屬性去掉 spinner
$c = str_replace(
    'class="w-16 text-center border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm py-1"',
    'style="-webkit-appearance:none;-moz-appearance:textfield;appearance:textfield;" class="w-16 text-center border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm py-1"',
    $c
);

file_put_contents($file, $c);
echo "[OK] spinner removed\n";