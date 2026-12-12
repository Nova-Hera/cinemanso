{{-- neve caindo atrás do conteúdo; posições fixas pra não mudar a cada request --}}
@christmas
<div class="xmas-snow" aria-hidden="true">
    @for ($i = 0; $i < 36; ++$i)
    @php
        $size = 2 + ($i * 7) % 4;
    @endphp
    <span style="left: {{ ($i * 37) % 100 }}%; width: {{ $size }}px; height: {{ $size }}px; opacity: {{ 0.35 + (($i * 13) % 45) / 100 }}; animation-duration: {{ 12 + ($i * 5) % 12 }}s; animation-delay: -{{ number_format(fmod($i * 1.7, 20), 1) }}s"></span>
    @endfor
</div>
@endchristmas
