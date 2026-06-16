<?php
$file = '/var/www/order-system/resources/views/menu/show.blade.php';
$c = file_get_contents($file);
$c = str_replace(
    'class="w-12 text-center border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm py-1" readonly',
    'class="w-14 text-center border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm py-1" readonly',
    $c
);
file_put_contents($file, $c);
echo "[OK] w-12 -> w-14\n";