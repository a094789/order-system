{{-- 圖片選擇欄位；按鈕樣式見 .ui-file。太大或不是圖片時，選檔當下就提醒（resources/js/app.js） --}}
<input type="file" accept="image/jpeg,image/png,image/webp" data-max-mb="{{ \App\Support\ImageUpload::MAX_MB }}" {{ $attributes->class(['ui-file']) }}>
