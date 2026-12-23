{{--
    列印單共用版面（A4 直式，黑白）。獨立頁面，不套用網站版面與深色模式，開啟後自動跳出列印視窗。
--}}
@props(['title', 'close'])
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        @page { size: A4 portrait; margin: 14mm 13mm; }
        * { box-sizing: border-box; }
        html { background: #e9e9ec; }
        body { margin: 0; color: #111; font: 11pt/1.5 Inter, "Noto Sans TC", "Microsoft JhengHei", "PingFang TC", "Noto Sans CJK TC", sans-serif; }
        .bar { position: sticky; top: 0; display: flex; justify-content: center; gap: 8px; padding: 10px; background: #fff; border-bottom: 1px solid #ddd; }
        .bar button { height: 36px; padding: 0 16px; border: 1px solid #ccc; border-radius: 8px; background: #fff; color: #111; font: inherit; font-size: 14px; font-weight: 500; cursor: pointer; }
        .bar .primary { background: #004098; border-color: #004098; color: #fff; }
        .sheet { max-width: 210mm; margin: 16px auto; padding: 14mm 13mm; background: #fff; }
        header { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; padding-bottom: 8px; border-bottom: 2px solid #111; }
        h1 { margin: 0; font-size: 18pt; line-height: 1.3; }
        header p { margin: 2px 0 0; }
        .right { text-align: right; white-space: nowrap; }
        .totals { display: flex; flex-wrap: wrap; gap: 4px 28px; margin: 10px 0 0; }
        .totals b { font-size: 13pt; }
        .note { margin: 10px 0 0; padding: 5px 10px; border: 1px solid #111; font-weight: 600; }
        h2 { margin: 18px 0 6px; font-size: 12.5pt; break-after: avoid; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 5px 8px; border: 1px solid #999; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
        th { background: #eee; font-size: 10pt; white-space: nowrap; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        tr { break-inside: avoid; }
        thead { display: table-header-group; }
        .n { width: 1%; text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .c { width: 1%; text-align: center; white-space: nowrap; }
        .name { width: 22%; font-weight: 600; }
        .qty { font-size: 13pt; font-weight: 700; line-height: 1.3; }
        .sum td { font-weight: 700; border-top: 2px solid #111; }
        .memo { font-weight: 600; }
        .neg { color: #b00020; font-weight: 700; }
        .dense td, .dense th { padding: 1.5px 8px; font-size: 10pt; line-height: 1.35; }
        .box { display: inline-block; width: 13px; height: 13px; border: 1.5px solid #111; vertical-align: -1px; }
        footer { margin-top: 12px; color: #555; font-size: 9pt; }
        @media print {
            html { background: none; }
            .bar { display: none; }
            .sheet { max-width: none; margin: 0; padding: 0; }
        }
        @media screen and (max-width: 640px) {
            .sheet { margin: 0; padding: 16px 12px; }
            header { flex-direction: column; align-items: flex-start; }
            .right { text-align: left; }
        }
    </style>
</head>
<body>
    <div class="bar">
        <button type="button" class="primary" onclick="window.print()">列印</button>
        <button type="button" onclick="window.close(); location.href = @js($close)">關閉</button>
    </div>

    <div class="sheet">
        {{ $slot }}

        <footer>列印時間 {{ now()->format('Y/n/j H:i') }}</footer>
    </div>

    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
