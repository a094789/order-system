@props([
    'title',
    'description',
])

<div class="flex w-full flex-col text-center">
    <h1 class="text-[22px] font-bold tracking-tight text-ink">{{ $title }}</h1>
    <p class="mt-1 text-[15px] text-ink-2">{{ $description }}</p>
</div>
