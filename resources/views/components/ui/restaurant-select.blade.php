{{-- 餐廳篩選：下拉選單，一律可以搜尋。$restaurants：要列出的餐廳；$value：目前選的 id --}}
@props(['restaurants', 'value' => null])

<x-ui.select name="restaurant_id" :searchable="true" {{ $attributes }}>
    <option value="">全部餐廳</option>
    @foreach($restaurants as $r)
        <option value="{{ $r->id }}" @selected((int) $value === $r->id)>{{ $r->name }}{{ $r->trashed() ? '（已刪除）' : '' }}</option>
    @endforeach
</x-ui.select>
