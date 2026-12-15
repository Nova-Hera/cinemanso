<div class="cw-scenery" wire:ignore aria-hidden="true">
    <div class="cw-winter">
        <svg viewBox="0 0 900 320" preserveAspectRatio="none" class="cw-hills">
            <defs>
                <g id="fir">
                    <path fill="#0d4244" d="M0 0l-20 50 9-3-21 39 13-5-23 43 84 0-23-43 13 5-21-39 9 3Z"/>
                    <path fill="#93bfba" d="M0 0l-19 48 19-15 18 14ZM-14 54l-18 32 24-21 9 5L20 62 0 53Z"/>
                </g>
            </defs>
            <path fill="#42928e" d="M0 82Q178 29 430 194Q682 139 900 31V320H0Z"/>
            <path fill="#a5d6cb" d="M0 70Q178 26 432 194Q705 108 900 60V320H0Z"/>
            <path fill="#2b666d" d="M0 122Q146 77 305 169Q603 228 900 73V320H0Z"/>
            @for ($i=0; $i<27; $i++)
                <use href="#fir" transform="translate({{ 35*$i }} {{ 34+ ($i*19)%42 + (13-abs(13-$i))*8 }}) scale({{ .4+($i%5)*.07 }})"/>
            @endfor
            <path fill="#19464b" d="M0 100Q330 260 590 202T900 114V320H0Z"/>
            <g fill="#071f2a">
                <use href="#fir" transform="translate(51 15) scale(1.7)"/>
                <use href="#fir" transform="translate(124 94) scale(1.2)"/>
                <use href="#fir" transform="translate(780 95) scale(1.15)"/>
                <use href="#fir" transform="translate(859 5) scale(1.85)"/>
            </g>
            <path fill="#0c2c34" d="M0 165Q280 261 541 242T900 166V320H0Z"/>
        </svg>
        @foreach(['left','right'] as $side)
            <svg class="cw-baubles cw-{{ $side }}" viewBox="0 0 155 205">
                @foreach([[28,144,21,'#b82e35'],[81,89,17,'#e7b451'],[131,41,11,'#ae3545']] as [$x,$y,$r,$c])
                    <path d="M{{ $x }} 0V{{ $y }}" stroke="#f0be7a" stroke-width="1.5"/>
                    <g transform="translate({{ $x }} {{ $y }}) scale({{ $r/20 }})">
                        <path fill="#ffd68c" d="M-6-24h12v9h-12z"/>
                        <circle r="20" fill="{{ $c }}" stroke="#ffd899" stroke-width="1.5"/>
                        <path d="M-19-3l6 6 6-6 7 6 7-6 6 6 6-6M-16 10H16M-16-10H16" stroke="#ffe2ae" stroke-width="2" fill="none"/>
                        <circle cx="-8" cy="-13" r="3" fill="#fff" opacity=".7"/>
                    </g>
                @endforeach
            </svg>
        @endforeach
        @for($i=0;$i<46;$i++)
            <i style="left:{{ ($i*41)%100 }}%;--d:{{ 8+$i%6 }}s;--lag:-{{ ($i*11)%17 }}s;--s:{{ 2+$i%3 }}px"></i>
        @endfor
    </div>
    <div class="cw-space">
        <i></i><i></i><i></i>
        <b></b><b></b>
    </div>
</div>
