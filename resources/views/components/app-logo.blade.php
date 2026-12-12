@props(['hat' => false])

<div class="relative shrink-0">
    <div class="flex aspect-square size-8 items-center justify-center rounded-md overflow-hidden">
        <x-app-logo-icon class="size-8" />
    </div>
    @if ($hat)
    <x-christmas.hat />
    @endif
</div>
<div class="ms-1 grid flex-1 text-start text-sm">
    <span class="xmas-display mb-0.5 truncate leading-tight font-semibold">Cinemanso</span>
</div>
