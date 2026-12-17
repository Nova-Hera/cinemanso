{{-- A rigid outer setting keeps the needle and sector bounds independent of the chain. --}}
<svg class="ci-frame" viewBox="0 0 400 400" wire:ignore aria-hidden="true" fill="none">
    <defs>
        <linearGradient id="ci-gilt" x1="0" y1="0" x2=".84" y2="1">
            <stop stop-color="#f2d694"/><stop offset=".18" stop-color="#b09353"/>
            <stop offset=".32" stop-color="#ffe8a9"/><stop offset=".59" stop-color="#927441"/>
            <stop offset=".79" stop-color="#e3bf73"/><stop offset="1" stop-color="#917343"/>
        </linearGradient>
        <linearGradient id="ci-brass" x2=".18" y2="1">
            <stop stop-color="#ffe6a8"/><stop offset=".35" stop-color="#ad8a49"/>
            <stop offset=".69" stop-color="#e4c27c"/><stop offset="1" stop-color="#957235"/>
        </linearGradient>
        <g id="ci-link" stroke-linecap="round">
            <rect x="190.8" y="7.6" width="18.4" height="8.8" rx="4.4" stroke="#050904" stroke-width="4"/>
            <rect x="190.8" y="7.6" width="18.4" height="8.8" rx="4.4" stroke="url(#ci-brass)" stroke-width="2.4"/>
            <path d="M191 12Q191 8 195 8H201" stroke="#f8e5ad" stroke-width=".9"/>
            <path d="M206 12.1 218.6 12.9" stroke="#080c06" stroke-width="4.7"/>
            <path d="M206 12.1 218.6 12.9" stroke="#b99152" stroke-width="3"/>
            <path d="M206.3 11.5 218.3 12.3" stroke="#ffe5a3" stroke-width=".95"/>
        </g>
        <g id="ci-leaves">
            <path d="M1 0Q-3-14 -21-19Q-18-4 1 0" fill="url(#ci-gilt)"/>
            <path d="M1 0 -18-16Q-11-5 1 0" fill="#493813" opacity=".65"/>
            <path d="M0-5Q-4-17 4-31Q11-17 0-5" fill="url(#ci-gilt)"/>
            <path d="M0-5 4-28Q6-17 0-5" fill="#54441b" opacity=".64"/>
        </g>
        <g id="ci-laurel">
            <path d="M79 373A211 211 0 0 1 19 91" stroke="url(#ci-gilt)" stroke-width="1.5"/>
            @for ($i=0; $i<12; ++$i)
                <g transform="rotate({{ -53 + $i * 7.5 }} 200 200)">
                    <use href="#ci-leaves" transform="translate(-11 200) scale({{ .62 + (.36 * sin($i * M_PI / 11)) }})"/>
                </g>
            @endfor
        </g>
    </defs>
    <g class="ci-sprigs">
        <use href="#ci-laurel"/>
        <use href="#ci-laurel" transform="translate(400 0) scale(-1 1)"/>
    </g>
    <circle cx="200" cy="200" r="189" stroke="#081812" stroke-width="20"/>
    <circle cx="200" cy="200" r="198.5" stroke="url(#ci-gilt)" stroke-width="3.8"/>
    <circle cx="200" cy="200" r="195.5" stroke="#8c7440"/>
    <circle cx="200" cy="200" r="180.3" stroke="url(#ci-gilt)" stroke-width="2.8"/>
    <circle cx="200" cy="200" r="175.5" stroke="#ffdc94" stroke-width="3" stroke-dasharray=".85 6.04" opacity=".65"/>
    <g class="ci-chain" x-ref="imperialChain">
        @for ($link=0; $link<48; ++$link)
            <use href="#ci-link" transform="rotate({{ $link*7.5 }} 200 200)"/>
        @endfor
    </g>
    <g x-ref="imperialGlow" class="ci-glow" stroke="#ffedbb">
        <circle cx="200" cy="200" r="198.5" stroke-width="2.4"/>
        <circle cx="200" cy="200" r="180" stroke-width="1.6"/>
    </g>
</svg>
