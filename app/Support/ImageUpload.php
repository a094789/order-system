<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * 圖片上傳：檢查後一律重新產生成 WebP 再存檔。
 * 重新產生也會去掉照片的拍攝資訊（GPS 等）和夾帶在圖檔裡的其他內容。
 */
class ImageUpload
{
    /** 單張上限（MB）；畫面上的說明與瀏覽器端檢查（resources/js/app.js）都用這個值 */
    public const MAX_MB = 8;

    /** 長邊上限，超過就縮小；菜單上的小字放大後仍看得清楚 */
    private const MAX_SIDE = 2400;

    /** 解開後太大的圖會耗盡記憶體 */
    private const MAX_PIXELS = 50_000_000;

    private const QUALITY = 85;

    /** 驗證規則：內容（不是只看檔名）和副檔名都要是圖片 */
    public static function rules(): array
    {
        return ['file', 'mimetypes:image/jpeg,image/png,image/webp', 'extensions:jpg,jpeg,jfif,png,webp', 'max:'.self::MAX_MB * 1024];
    }

    /** 轉成 WebP 的內容；打不開的檔案丟出 $field 的驗證錯誤 */
    public static function toWebp(UploadedFile $file, string $field): string
    {
        $path = $file->getRealPath();
        $size = @getimagesize($path);
        if (! $size) {
            self::fail($field, '這個檔案不是正常的圖片，請換一張。');
        }
        [$width, $height, $type] = $size;
        if ($width * $height > self::MAX_PIXELS) {
            self::fail($field, '圖片尺寸太大，請先縮小再上傳。');
        }

        ini_set('memory_limit', '512M'); // 只影響這次請求，大張照片解開要用較多記憶體
        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };
        if (! $image) {
            self::fail($field, '這張圖片無法讀取，可能已損壞或是動畫圖檔，請換一張。');
        }

        imagepalettetotruecolor($image);
        if (max($width, $height) > self::MAX_SIDE) {
            $scale = self::MAX_SIDE / max($width, $height);
            $image = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)), IMG_BICUBIC);
        }
        $image = $type === IMAGETYPE_JPEG ? self::upright($image, $path) : $image;
        imagesavealpha($image, true);

        ob_start();
        $ok = imagewebp($image, null, self::QUALITY);
        $bytes = ob_get_clean();
        if (! $ok || ! $bytes) {
            self::fail($field, '圖片轉檔失敗，請換一張或稍後再試。');
        }

        return $bytes;
    }

    /** 存到 public 磁碟，傳回路徑 */
    public static function put(string $webp, string $directory): string
    {
        $path = $directory.'/'.Str::random(40).'.webp';
        Storage::disk('public')->put($path, $webp);

        return $path;
    }

    /** 手機直拍的照片靠拍攝資訊轉正；轉檔後資訊會不見，要先真的轉好 */
    private static function upright(\GdImage $image, string $path): \GdImage
    {
        $orientation = (int) ((@exif_read_data($path) ?: [])['Orientation'] ?? 1);
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }
        $degrees = [3 => 180, 5 => 90, 6 => 270, 7 => 270, 8 => 90][$orientation] ?? 0;

        return $degrees ? imagerotate($image, $degrees, 0) : $image;
    }

    private static function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
