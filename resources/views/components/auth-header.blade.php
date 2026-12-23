@props([
    'title',
    'description',
])

<div class="flex w-full flex-col">
    <h1 class="text-[18px] font-semibold tracking-tight text-ink">{{ $title }}</h1>
    <p class="mt-1 text-[14px] text-ink-2">{{ $description }}</p>
</div>
