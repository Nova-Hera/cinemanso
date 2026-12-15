{{-- Original artwork shared by the entry page, profile headers and the local player. --}}
@props(['interactive' => false])
@php($prefix = 'cine-' . \Illuminate\Support\Str::random(8))
<svg class="cm-panorama" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 900 560"
    preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
    <defs>
        <linearGradient id="{{ $prefix }}-sky" x2="0" y2="1">
            <stop stop-color="#18122c"/><stop offset=".38" stop-color="#59274c"/>
            <stop offset=".66" stop-color="#ee604b"/><stop offset="1" stop-color="#ffcf76"/>
        </linearGradient>
        <linearGradient id="{{ $prefix }}-sun" x2="0" y2="1">
            <stop stop-color="#fff6c2"/><stop offset="1" stop-color="#ff9965"/>
        </linearGradient>
        <radialGradient id="{{ $prefix }}-light">
            <stop stop-color="#ffce6c" stop-opacity=".65"/><stop offset="1" stop-color="#ff8653" stop-opacity="0"/>
        </radialGradient>
        <pattern id="{{ $prefix }}-stars" width="281" height="222" patternUnits="userSpaceOnUse">
            <g fill="#ffe2ac">
                <circle cx="12" cy="33" r=".7"/><circle cx="136" cy="97" r="1.4"/>
                <circle cx="59" cy="143" r="1"/><circle cx="199" cy="115" r=".8"/>
                <circle cx="242" cy="199" r="1"/><circle cx="246" cy="44" r=".7"/>
                <path d="M201 64l1 5 4 1-4 1-1 5-1-5-4-1 4-1z"/>
            </g>
        </pattern>
        <path id="{{ $prefix }}-pine" fill="currentColor" d="M0 -117l-11 35 5-1-13 28 7-1-12 25 9-2-14 28 26-3v10h6v-10l25 3-13-27 9 2-13-26 7 1-12-28 5 1z"/>
    </defs>
    <path fill="url(#{{ $prefix }}-sky)" d="M0 0h900v560H0z"/>
    <path fill="url(#{{ $prefix }}-stars)" d="M0 0h900v270H0z"/>
    <g @if($interactive) x-bind:transform="'translate(0 ' + (progress * 1.28 - 40) + ')'" @endif>
        <circle cx="488" cy="311" r="320" fill="url(#{{ $prefix }}-light)"/>
        <circle cx="488" cy="311" r="113" fill="url(#{{ $prefix }}-sun)"/>
    </g>
    <g fill="#ffcab0" opacity=".37" @if($interactive) x-bind:transform="'translate(' + progress * .45 + ' 0)'" @endif>
        <path d="M135 226l222-7 23 4 54 1-38 2zM431 251l140-6 28 2 117 3zM482 262l89-4 73 4zM50 281l211-8 24 4 166 4z"/>
    </g>
    <path fill="#bf4b51" d="M0 245l112 66 125-37 52 27 39-7 52 29 39-7 50 20 80-25 21 6 55-37 28 9 50-34 87 39 110-58v324H0z"/>
    <path fill="#763451" d="M0 280l103 12 114 55 34-7 72 24 64-17 58 20 62-20 50 8 30-18 28 3 49-26 50-14 55-29 131 57v232H0z"/>
    <path fill="#ff9d79" d="M227 385h475v105H227z"/>
    <path fill="#ffd38a" d="M416 386h128l-78 4 55 5-61 2 81 3-111 4 72 4-25 3 33 3-28 2 46 3-73-2 11-3-25-5 18-2-64-4 47-3-18-4 28-2z"/>
    <path fill="#472441" d="M0 319l92 13 156 26 100 26 140 2-147 6 54 5-395 40zM900 300l-136 36-65 32-165 23 116 10 250 15z"/>
    <g color="#472441">
        @foreach ([85,70,52,77,44,34,53,40,50,27,42,26,19,15,22,19,13,18,12,8] as $i => $h)
            <use href="#{{ $prefix }}-pine" transform="translate({{ $i*18 }} {{ 341 + $i*2.5 }}) scale({{ $h/100 }})"/>
            <use href="#{{ $prefix }}-pine" transform="translate({{ 900 - $i*17 }} {{ 332 + $i*3 }}) scale({{ $h/85 }})"/>
        @endforeach
    </g>
    <path fill="#271831" d="M0 354l202 23 121 46 205 16 75-11 91-38 206-47v217H0z"/>
    <g color="#271831">
        @foreach ([145,190,102,91,125,55,77,40,24,44,17,34,26,24,18,6] as $i => $h)
            <use href="#{{ $prefix }}-pine" transform="translate({{ $i*23 }} {{ 366+$i*5 }}) scale({{ $h/100 }})"/>
            <use href="#{{ $prefix }}-pine" transform="translate({{ 900-$i*24 }} {{ 359+$i*5.5 }}) scale({{ $h/95 }})"/>
        @endforeach
    </g>
    <g fill="#171021" color="#171021">
        <path d="M0 407l200 32 181 50 197 5 227-70 95-17v153H0z"/>
        <use href="#{{ $prefix }}-pine" transform="translate(115 468) scale(2.31)"/>
        <use href="#{{ $prefix }}-pine" transform="translate(203 490) scale(1.51)"/>
        <use href="#{{ $prefix }}-pine" transform="translate(778 472) scale(1.88)"/>
        <use href="#{{ $prefix }}-pine" transform="translate(850 456) scale(2.89)"/>
    </g>
    <g fill="none" stroke="#3c2133" stroke-width="3" stroke-linecap="round" @if($interactive) x-bind:transform="'translate(' + progress * 1.2 + ' ' + (-progress * .3) + ')'" @endif>
        <path d="M453 271q8-2 13 5 3-8 13-10M423 281q6 0 8 4 3-6 10-7M403 262q5 0 7 3 1-5 7-5"/>
    </g>
</svg>
