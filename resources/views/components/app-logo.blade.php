@props(['hat' => false])
<span {{ $attributes->class('cm-brand') }}>
    <svg viewBox="0 0 38 38" width="35" height="35" aria-hidden="true">
        <path fill="currentColor" fill-rule="evenodd" d="M35 19A16 16 0 1 1 3 19a16 16 0 1 1 32 0ZM16 8a4 4 0 1 0 6 5 4 4 0 1 0-6-5Zm-6 7a4 4 0 1 0 0 8 4 4 0 0 0 0-8Zm9 9a4 4 0 1 0 0 8 4 4 0 0 0 0-8Zm9-9a4 4 0 1 0 0 8 4 4 0 0 0 0-8ZM19 17a2 2 0 1 0 0 4 2 2 0 0 0 0-4Z"/>
        <path fill="currentColor" d="M19 35H37l-4-5h-9z"/>
    </svg>
    @if ($hat)
        <x-christmas.hat/>
    @endif
    <span>Cinemanso</span>
</span>
