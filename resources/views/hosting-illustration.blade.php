<figure class="hosting-art" aria-label="{{ __('De tu idea a internet. Hostino conecta tu nombre con tu sitio en línea.') }}">
    <svg viewBox="0 0 580 420" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">
        <defs>
            <pattern id="rack-dots" width="16" height="16" patternUnits="userSpaceOnUse">
                <circle cx="8" cy="8" r="1" fill="currentColor" stroke="none"/>
            </pattern>
            <pattern id="rack-lines" width="5" height="5" patternUnits="userSpaceOnUse" patternTransform="rotate(26)">
                <path d="M0 0V5" stroke-width="1.4"/>
            </pattern>
            <g id="rack-body" stroke-width="1.6">
                <path fill="var(--rack)" d="M156 141 290 74 424 141V177L290 244 156 177Z"/>
                <path fill="url(#rack-lines)" d="M290 208 424 141V177L290 244Z"/>
                <path d="M156 141 290 208 424 141M290 208V244"/>
                <path stroke-width="3" d="M172 160v8m6-5v8m6-5v8m6-5v8m6-5v8m6-5v8"/>
                <g fill="var(--accent)" stroke="none">
                    <ellipse cx="256" cy="209" rx="3" ry="4"/><ellipse cx="267" cy="214" rx="3" ry="4"/>
                </g>
            </g>
            <path id="rack-route" d="M75 247v-38l81-41M424 168l81 41v39M105 297l95 48 45-23M335 322l45 23 95-48"/>
        </defs>
        <rect width="580" height="420" fill="url(#rack-dots)" stroke="none" opacity=".16"/>
        <g opacity=".33" stroke-dasharray="3 6">
            <path d="M22 215 290 81 558 215 290 349Z M22 144 290 10 558 144M22 286l268 134 268-134M290 6v405"/>
            <path d="M80 43 502 254M500 43 78 254M38 351 539 100M542 351 41 100"/>
        </g>
        <use href="#rack-route" stroke-width="1.6"/>
        <use href="#rack-route" class="rack-signal" stroke="var(--accent)" stroke-width="3.5" stroke-dasharray="14 220"/>
        <path fill="url(#rack-lines)" opacity=".35" d="M156 290 290 223 424 290 290 357Z"/>
        <g class="hero-rack">
            <rect x="150" y="52" width="280" height="295" fill="transparent" stroke="none"/>
            <use href="#rack-body" y="100"/>
            <use href="#rack-body" class="rack-middle" y="50"/>
            <g class="rack-lid" id="rack-cap">
                <use href="#rack-body"/>
                <path fill="var(--accent)" stroke-width="1.6" d="M156 141 290 74 424 141 290 208Z"/>
                <g transform="matrix(1 .5 -1 .5 290 141)" fill="var(--rack)" stroke="none">
                    <path d="M-39 27 -32-2h15l-7 29zm24 0 12-50h15L0 27zm24 0 17-70h15L24 27z"/>
                </g>
            </g>
        </g>
        <g stroke-width="1.7" fill="var(--rack)">
            <path d="M17 268 75 239 133 268v15l-58 29-58-29Z M447 268 505 239 563 268v15l-58 29-58-29Z"/>
            <path d="m17 268 58 29 58-29m-58 29v15m372-44 58 29 58-29m-58 29v15"/>
            <g class="hero-node">
                <rect x="16" y="192" width="118" height="120" fill="transparent" stroke="none"/>
                <g class="node-object">
                    <circle cx="75" cy="241" r="32"/>
                    <ellipse cx="75" cy="241" rx="15" ry="32"/>
                    <path d="M43 241h64m-58-18q26 12 52 0m-52 36q26-12 52 0"/>
                </g>
            </g>
            <g class="hero-node">
                <rect x="446" y="189" width="118" height="123" fill="transparent" stroke="none"/>
                <g class="node-object">
                    <g transform="matrix(1 -.38 0 1 472 227)">
                        <rect width="66" height="54" rx="4"/>
                        <path d="M0 12h66M6 6h1m5 0h1m5 0h1"/>
                        <path fill="var(--accent)" d="M7 19h22v26H7z"/>
                        <path d="M36 21h22M36 28h16M36 35h20"/>
                    </g>
                </g>
            </g>
        </g>
        <g fill="currentColor" stroke="none" font-size="16" text-anchor="middle">
            <text x="75" y="358">{{ __('Tu nombre') }}</text>
            <text x="290" y="384" font-weight="700">Hostino</text>
            <text x="505" y="358">{{ __('Tu sitio en línea') }}</text>
        </g>
    </svg>
</figure>
