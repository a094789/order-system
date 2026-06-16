<?php
$base = '/var/www/order-system';

// ===== 1. MenuItemController – name/description/category max:20 =====
$file = "$base/app/Http/Controllers/Admin/MenuItemController.php";
$c = file_get_contents($file);
$c = str_replace("'name'        => 'required|string|max:255',",
                 "'name'        => 'required|string|max:20',", $c);
$c = str_replace("'description' => 'nullable|string',",
                 "'description' => 'nullable|string|max:20',", $c);
$c = str_replace("'category'    => 'nullable|string|max:100',",
                 "'category'    => 'nullable|string|max:20',", $c);
file_put_contents($file, $c);
echo "[1] Updated MenuItemController.php\n";

// ===== 2. OrderController – note max:20 =====
$file = "$base/app/Http/Controllers/OrderController.php";
$c = file_get_contents($file);
$c = str_replace("'note' => 'nullable|string|max:500',",
                 "'note' => 'nullable|string|max:20',", $c);
file_put_contents($file, $c);
echo "[2] Updated OrderController.php\n";

// ===== 3. admin/menus/create.blade.php =====
$file = "$base/resources/views/admin/menus/create.blade.php";
$c = file_get_contents($file);

// name
$c = str_replace(
    '<input type="text" name="name" value="{{ old(\'name\') }}" required class=',
    '<input type="text" name="name" value="{{ old(\'name\') }}" required maxlength="20" class=',
    $c
);
// description counter
$c = str_replace(
<<<'SRCH'
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">描述</label>
                <textarea name="description" rows="2" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">{{ old('description') }}</textarea>
            </div>
SRCH,
<<<'REPL'
            <div x-data="{ left: {{ 20 - mb_strlen(old('description', ''), 'UTF-8') }} }">
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">描述</label>
                    <span class="text-xs tabular-nums" :class="left <= 5 ? 'text-red-500' : 'text-gray-400 dark:text-gray-500'" x-text="'剩 ' + left + ' 字'"></span>
                </div>
                <textarea name="description" rows="2" maxlength="20"
                          x-on:input="left = 20 - $el.value.length"
                          class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">{{ old('description') }}</textarea>
            </div>
REPL,
    $c
);
// category
$c = str_replace(
    '<input type="text" name="category" value="{{ old(\'category\') }}" class=',
    '<input type="text" name="category" value="{{ old(\'category\') }}" maxlength="20" class=',
    $c
);
file_put_contents($file, $c);
echo "[3] Updated admin/menus/create.blade.php\n";

// ===== 4. admin/menus/edit.blade.php =====
$file = "$base/resources/views/admin/menus/edit.blade.php";
$c = file_get_contents($file);

// name
$c = str_replace(
    "<input type=\"text\" name=\"name\" value=\"{{ old('name', \$menu->name) }}\" required class=",
    "<input type=\"text\" name=\"name\" value=\"{{ old('name', \$menu->name) }}\" required maxlength=\"20\" class=",
    $c
);
// description counter
$c = str_replace(
<<<'SRCH'
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">描述</label>
                <textarea name="description" rows="2" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">{{ old('description', $menu->description) }}</textarea>
            </div>
SRCH,
<<<'REPL'
            <div x-data="{ left: {{ 20 - mb_strlen(old('description', $menu->description ?? ''), 'UTF-8') }} }">
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">描述</label>
                    <span class="text-xs tabular-nums" :class="left <= 5 ? 'text-red-500' : 'text-gray-400 dark:text-gray-500'" x-text="'剩 ' + left + ' 字'"></span>
                </div>
                <textarea name="description" rows="2" maxlength="20"
                          x-on:input="left = 20 - $el.value.length"
                          class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">{{ old('description', $menu->description) }}</textarea>
            </div>
REPL,
    $c
);
// category
$c = str_replace(
    "<input type=\"text\" name=\"category\" value=\"{{ old('category', \$menu->category) }}\" class=",
    "<input type=\"text\" name=\"category\" value=\"{{ old('category', \$menu->category) }}\" maxlength=\"20\" class=",
    $c
);
file_put_contents($file, $c);
echo "[4] Updated admin/menus/edit.blade.php\n";

// ===== 5. menu/show.blade.php – note field =====
$file = "$base/resources/views/menu/show.blade.php";
$c = file_get_contents($file);
$c = str_replace(
<<<'SRCH'
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">備註</label>
                        <input type="text" name="note" placeholder="特殊需求..." class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                    </div>
SRCH,
<<<'REPL'
                    <div x-data="{ noteLeft: 20 }">
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">備註</label>
                            <span class="text-xs tabular-nums" :class="noteLeft <= 5 ? 'text-red-500' : 'text-gray-400 dark:text-gray-500'" x-text="'剩 ' + noteLeft + ' 字'"></span>
                        </div>
                        <input type="text" name="note" placeholder="特殊需求..." maxlength="20"
                               x-on:input="noteLeft = 20 - $el.value.length"
                               class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                    </div>
REPL,
    $c
);
file_put_contents($file, $c);
echo "[5] Updated menu/show.blade.php\n";

echo "Done.\n";