{{-- pisca-pisca pendurado na borda de baixo do header; o header precisa ser relative --}}
@christmas
<div class="xmas-lights" aria-hidden="true">
    @for ($i = 0; $i < 90; ++$i)
    <span class="xmas-bulb xmas-bulb-{{ $i % 4 }}" style="animation-delay: {{ number_format(fmod($i * 0.37, 2.4), 2) }}s"></span>
    @endfor
</div>
@endchristmas
