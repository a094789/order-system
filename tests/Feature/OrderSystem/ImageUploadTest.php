<?php

namespace Tests\Feature\OrderSystem;

use App\Models\Restaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\OrderSystem\Concerns\CreatesOrderSystemData;
use Tests\TestCase;

class ImageUploadTest extends TestCase
{
    use CreatesOrderSystemData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs($this->admin());
    }

    /** 左半紅、右半藍的 JPEG；$orientation 寫進 EXIF */
    private function jpeg(int $w = 40, int $h = 20, ?int $orientation = null): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefilledrectangle($im, 0, 0, intdiv($w, 2) - 1, $h, 0xFF0000);
        imagefilledrectangle($im, intdiv($w, 2), 0, $w, $h, 0x0000FF);
        ob_start();
        imagejpeg($im, null, 95);
        $bytes = ob_get_clean();
        if ($orientation) {
            $tiff = "II*\0".pack('V', 8).pack('v', 1).pack('vvVvv', 0x0112, 3, 1, $orientation, 0).pack('V', 0);
            $app1 = "Exif\0\0".$tiff;
            $bytes = substr($bytes, 0, 2)."\xFF\xE1".pack('n', strlen($app1) + 2).$app1.substr($bytes, 2);
        }

        return $bytes;
    }

    private function file(string $name, string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    private function restaurant(): Restaurant
    {
        return Restaurant::create(['name' => '測試', 'is_active' => true]);
    }

    private function upload(Restaurant $r, UploadedFile $file)
    {
        return $this->from(route('admin.restaurants.edit', $r))->post(route('admin.restaurants.menu-images.store', $r), ['menu_image' => $file]);
    }

    public function test_all_uploads_become_webp(): void
    {
        $png = imagecreatetruecolor(3000, 1000);
        ob_start();
        imagepng($png);
        $png = ob_get_clean();

        $this->post(route('admin.restaurants.store'), [
            'name' => '新餐廳', 'image' => $this->file('a.jpg', $this->jpeg()),
            'menu_images' => [$this->file('b.png', $png), $this->file('c.jpeg', $this->jpeg())],
        ])->assertSessionHasNoErrors();

        $r = Restaurant::firstWhere('name', '新餐廳');
        $paths = [$r->image_path, ...$r->menuImages->pluck('image_path')];
        $this->assertCount(3, $paths);
        foreach ($paths as $path) {
            $this->assertStringEndsWith('.webp', $path);
            $this->assertSame(IMAGETYPE_WEBP, getimagesizefromstring(Storage::disk('public')->get($path))[2]);
        }
        // 太大張的縮到長邊 2400，比例不變
        $this->assertSame([2400, 800], array_slice(getimagesizefromstring(Storage::disk('public')->get($paths[1])), 0, 2));
    }

    public function test_rotated_phone_photo_is_turned_upright_and_extra_content_removed(): void
    {
        $r = $this->restaurant();
        $this->upload($r, $this->file('phone.jpg', $this->jpeg(40, 20, 6).'<?php echo "hacked"; ?>'))->assertSessionHasNoErrors();

        $bytes = Storage::disk('public')->get($r->menuImages()->first()->image_path);
        $this->assertStringNotContainsString('hacked', $bytes);
        $im = imagecreatefromstring($bytes);
        $this->assertSame([20, 40], [imagesx($im), imagesy($im)]);
        // 順時針轉 90 度：原本左邊的紅色在上面
        $this->assertGreaterThan(200, imagecolorat($im, 10, 5) >> 16 & 0xFF);
        $this->assertGreaterThan(200, imagecolorat($im, 10, 35) & 0xFF);
    }

    public function test_non_images_are_rejected(): void
    {
        $r = $this->restaurant();
        foreach ([
            $this->file('fake.jpg', '<?php echo 1; ?>'),              // 改副檔名的程式
            $this->file('photo.php', $this->jpeg()),                  // 圖片內容但副檔名是程式
            $this->file('a.pdf', "%PDF-1.4\n%âãÏÓ\n"),
            $this->file('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>'),
            $this->file('cut.jpg', substr($this->jpeg(), 0, 12)),     // 只有檔頭
            UploadedFile::fake()->create('big.jpg', 9000, 'image/jpeg'),
        ] as $file) {
            $this->upload($r, $file)->assertSessionHasErrors('menu_image');
        }
        $this->assertSame(0, $r->menuImages()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_failed_cover_keeps_the_old_one(): void
    {
        $r = $this->restaurant();
        Storage::disk('public')->put('restaurants/old.jpg', $this->jpeg());
        $r->update(['image_path' => 'restaurants/old.jpg']);

        $this->put(route('admin.restaurants.update', $r), ['name' => '測試', 'image' => $this->file('bad.jpg', substr($this->jpeg(), 0, 12))])->assertSessionHasErrors('image');
        Storage::disk('public')->assertExists('restaurants/old.jpg');

        $this->put(route('admin.restaurants.update', $r), ['name' => '測試', 'image' => $this->file('ok.jpg', $this->jpeg())])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing('restaurants/old.jpg');
        $this->assertStringEndsWith('.webp', $r->fresh()->image_path);
    }
}
