{{-- The outer register moves independently of the film disc. Eight identical
     settings make the end of a 45° step line up with its resting position. --}}
<svg class="ca-frame" viewBox="0 0 400 400" wire:ignore aria-hidden="true" fill="none">
    <defs>
        <linearGradient id="ca-bronze" x1="0" y1="0" x2=".46" y2="1">
            <stop stop-color="#fff1b5"/><stop offset=".17" stop-color="#be853f"/>
            <stop offset=".34" stop-color="#ffea9f"/><stop offset=".53" stop-color="#8a5b2a"/>
            <stop offset=".68" stop-color="#ffe194"/><stop offset=".81" stop-color="#b37939"/>
            <stop offset="1" stop-color="#ffdf82"/>
        </linearGradient>
        <radialGradient id="ca-bezel" cx=".39" cy=".32" r=".69">
            <stop stop-color="#fff6c3"/><stop offset=".48" stop-color="#f8d67c"/>
            <stop offset=".74" stop-color="#b17229"/><stop offset=".91" stop-color="#60411e"/>
            <stop offset="1" stop-color="#eeb960"/>
        </radialGradient>
        <radialGradient id="ca-jade" cx=".41" cy=".32" r=".7">
            <stop stop-color="#caffed"/><stop offset=".18" stop-color="#78e7d2"/>
            <stop offset=".55" stop-color="#208f87"/><stop offset=".88" stop-color="#073937"/>
            <stop offset="1" stop-color="#68e2c9"/>
        </radialGradient>
        <g id="ca-stone">
            <path d="M174 10Q191 7 194 -2L200 -16 206 -2Q209 7 226 10Q210 15 206 24L200 36 194 24Q190 15 174 10Z"
                  fill="#132222" stroke="#edc279" stroke-width="1.1"/>
            <path d="M200 -14V34L193 15Z" fill="#ffe6a0"/>
            <path d="M200 -14V34L207 15Z" fill="#b77631"/>
            <circle cx="200" cy="10" r="16" fill="#32261c" stroke="#fbdca0"/>
            <circle cx="200" cy="10" r="14.5" fill="url(#ca-bezel)"/>
            <circle cx="200" cy="10" r="10.8" fill="#382c1a" stroke="#ffeba8" stroke-width=".7"/>
            <circle cx="200" cy="10" r="9" fill="url(#ca-jade)"/>
            <path d="M193.5 8Q195 3 201 3.5" stroke="white" stroke-width="1.6" stroke-linecap="round" opacity=".75"/>
            <path d="M200 4L201.5 9 205 10 201 11 200 16 199 11 195 10 198.5 9Z" fill="#fff7c4"/>
        </g>
        <g id="ca-fret">
            <path d="M154 15Q200 1 246 15L217 10 207 14 200 17 193 14 183 10Z" stroke="#c49854" stroke-width=".9"/>
            <path d="M183 10L200 5 217 10 200 14Z" fill="#94703b" stroke="#fbdfa2" stroke-width=".65"/>
            <path d="M192 10L200 6 208 10 200 13Z" fill="#ffefaa"/>
            <circle cx="176" cy="11.5" r="1.7" fill="#f7cb76"/>
            <circle cx="224" cy="11.5" r="1.7" fill="#f7cb76"/>
        </g>
    </defs>
    <circle cx="200" cy="200" r="190" stroke="#0e2426" stroke-width="21"/>
    <circle cx="200" cy="200" r="199" stroke="url(#ca-bronze)" stroke-width="4"/>
    <circle cx="200" cy="200" r="195.5" stroke="#d8b466" stroke-width=".8"/>
    <circle cx="200" cy="200" r="183.5" stroke="#ecc984" stroke-width=".7"/>
    <circle cx="200" cy="200" r="180.5" stroke="url(#ca-bronze)" stroke-width="3.5"/>
    <circle cx="200" cy="200" r="175.5" stroke="#ffda89" stroke-width="3" stroke-dasharray=".8 6.092" opacity=".8"/>
    <g class="ca-step" x-ref="adaptRing">
        @for($i = 0; $i < 8; $i++)
            <g transform="rotate({{ 45*$i }} 200 200)">
                <use href="#ca-fret"/>
                <use href="#ca-stone" transform="rotate(22.5 200 200)"/>
            </g>
        @endfor
    </g>
    <g class="ca-flash" x-ref="adaptLight">
        <circle cx="200" cy="200" r="199" stroke="#fff9d1" stroke-width="2"/>
        <circle cx="200" cy="200" r="181" stroke="#fff3bd" stroke-width="2"/>
    </g>
</svg>
