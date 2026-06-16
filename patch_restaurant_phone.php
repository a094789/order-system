<?php
$base = '/var/www/order-system';

// 1. Migration
$migrationContent = <<<'PHP'
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('description');
        });
    }
    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropColumn('phone');
        });
    }
};
PHP;
file_put_contents($base . '/database/migrations/2026_06_16_000001_add_phone_to_restaurants_table.php', $migrationContent);
echo "[OK] migration created\n";

// 2. Model - add phone to fillable
$modelPath = $base . '/app/Models/Restaurant.php';
$model = file_get_contents($modelPath);
$model = str_replace(
    "protected \$fillable = ['name', 'description', 'image_path', 'is_active', 'closed_days'];",
    "protected \$fillable = ['name', 'description', 'phone', 'image_path', 'is_active', 'closed_days'];",
    $model
);
file_put_contents($modelPath, $model);
echo "[OK] model updated\n";

// 3. Controller store - add phone validation
$ctrlPath = $base . '/app/Http/Controllers/Admin/RestaurantController.php';
$ctrl = file_get_contents($ctrlPath);
$ctrl = str_replace(
    "'name'         => 'required|string|max:20',
            'description'  => 'nullable|string|max:20',
            'image'        => 'nullable|file|mimetypes:image/jpeg,image/jpg,image/png,image/x-png,image/webp|max:20480',
            'menu_images'  => 'nullable|array|max:3',",
    "'name'         => 'required|string|max:20',
            'description'  => 'nullable|string|max:20',
            'phone'        => 'nullable|string|max:20',
            'image'        => 'nullable|file|mimetypes:image/jpeg,image/jpg,image/png,image/x-png,image/webp|max:20480',
            'menu_images'  => 'nullable|array|max:3',",
    $ctrl
);
// 4. Controller update - add phone validation
$ctrl = str_replace(
    "'name'         => 'required|string|max:20',
            'description'  => 'nullable|string|max:20',
            'image'        => 'nullable|file|mimetypes:image/jpeg,image/jpg,image/png,image/x-png,image/webp|max:20480',
            'is_active'     => 'boolean',",
    "'name'         => 'required|string|max:20',
            'description'  => 'nullable|string|max:20',
            'phone'        => 'nullable|string|max:20',
            'image'        => 'nullable|file|mimetypes:image/jpeg,image/jpg,image/png,image/x-png,image/webp|max:20480',
            'is_active'     => 'boolean',",
    $ctrl
);
file_put_contents($ctrlPath, $ctrl);
echo "[OK] controller updated\n";

// 5. create.blade.php - add phone field after name
$createPath = $base . '/resources/views/admin/restaurants/create.blade.php';
$create = file_get_contents($createPath);
$create = str_replace(
    '<input type="text" name="name" value="{{ old(\'name\') }}" required maxlength="20" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">
            </div>
            <div x-data="{ left: {{ 20 - mb_strlen(old(\'description\', \'\'), \'UTF-8\') }} }">',
    '<input type="text" name="name" value="{{ old(\'name\') }}" required maxlength="20" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">店家電話</label>
                <input type="tel" name="phone" value="{{ old(\'phone\') }}" maxlength="20" placeholder="例：02-12345678" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">
            </div>
            <div x-data="{ left: {{ 20 - mb_strlen(old(\'description\', \'\'), \'UTF-8\') }} }">',
    $create
);
file_put_contents($createPath, $create);
echo "[OK] create.blade.php updated\n";

// 6. edit.blade.php - add phone field after name
$editPath = $base . '/resources/views/admin/restaurants/edit.blade.php';
$edit = file_get_contents($editPath);
$edit = str_replace(
    '<input type="text" name="name" value="{{ old(\'name\', $restaurant->name) }}" required maxlength="20" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">
            </div>
            <div x-data="{ left: {{ 20 - mb_strlen(old(\'description\', $restaurant->description ?? \'\'), \'UTF-8\') }} }">',
    '<input type="text" name="name" value="{{ old(\'name\', $restaurant->name) }}" required maxlength="20" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">店家電話</label>
                <input type="tel" name="phone" value="{{ old(\'phone\', $restaurant->phone) }}" maxlength="20" placeholder="例：02-12345678" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">
            </div>
            <div x-data="{ left: {{ 20 - mb_strlen(old(\'description\', $restaurant->description ?? \'\'), \'UTF-8\') }} }">',
    $edit
);
file_put_contents($editPath, $edit);
echo "[OK] edit.blade.php updated\n";

echo "All done.\n";