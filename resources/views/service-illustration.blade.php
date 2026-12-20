<svg class="service-art" viewBox="0 0 460 240" aria-hidden="true" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-linecap="round" stroke-width="1.8">
    <g opacity=".28" stroke-width="1" stroke-dasharray="3 6">
        <path d="M20 125 230 20 440 125 230 230Z M20 75 330 230M130 230 440 75M20 175 330 20M130 20 440 175"/>
    </g>
    @if ($service === 'hosting')
        <path id="service-cable" d="m60 160 58 29 47-24M295 165l48 24 58-29M60 160V81l53-26 43 22M400 160V81l-53-26-43 22"/>
        <use class="service-data" href="#service-cable" stroke="var(--accent)" stroke-width="4" stroke-dasharray="13 150"/>
        <g fill="var(--rack)">
            <path d="m35 151 25-13 25 13v12l-25 13-25-13zM375 151l25-13 25 13v12l-25 13-25-13z"/>
            <path d="m35 151 25 13 25-13m-25 13v12M375 151l25 13 25-13m-25 13v12"/>
            <path fill="var(--accent)" d="m49 151 11-6 11 6-11 6zm340 0 11-6 11 6-11 6z"/>
        </g>
        <g transform="translate(44 2) scale(.64)">
            <use href="#rack-body" y="100"/>
            <use href="#rack-body" y="50" class="service-middle"/>
            <use href="#rack-cap" class="service-top"/>
        </g>
    @elseif ($service === 'domains')
        <path id="dns-route" d="m88 155 96 48 87-44 48 24 63-32"/>
        <use href="#dns-route" class="service-data" stroke="var(--accent)" stroke-width="5" stroke-dasharray="16 240"/>
        <g fill="var(--rack)">
            <path d="M45 140 139 93 233 140v20l-94 47-94-47Z"/>
            <path d="m45 140 94 47 94-47m-94 47v20"/>
            <path fill="url(#rack-lines)" d="m139 187 94-47v20l-94 47Z"/>
            <g class="dns-world">
                <circle cx="139" cy="92" r="63"/>
                <ellipse cx="139" cy="92" rx="30" ry="63"/>
                <path d="M76 92h126M87 57q52 21 104 0M87 127q52-21 104 0M139 29v126"/>
                <circle cx="168" cy="92" r="6" fill="var(--accent)"/>
            </g>
            <g transform="matrix(1 -.4 0 1 241 115)">
                <g class="dns-name">
                    <rect x="6" y="7" width="161" height="61" rx="9" fill="var(--accent)"/>
                    <rect width="161" height="61" rx="9"/>
                    <text x="15" y="39" font-size="24" stroke="none" fill="currentColor">{{ __('ejemplo.com') }}</text>
                    <path class="dns-cursor" d="M147 17v27" stroke="var(--accent)" stroke-width="3"/>
                </g>
            </g>
        </g>
    @else
        <g transform="matrix(1 -.28 0 1 78 98)" fill="var(--rack)">
            <rect x="28" y="17" width="220" height="128" rx="8" fill="url(#rack-lines)"/>
            <rect x="14" y="9" width="220" height="128" rx="8"/>
            <g class="publish-window">
                <rect width="220" height="128" rx="8"/>
                <path d="M0 24h220M12 12h2m8 0h2m8 0h2" stroke-width="2.5"/>
                <path fill="var(--accent)" d="M15 40h83v72H15z"/>
                <path d="m15 95 29-30 20 20 12-11 22 22M115 47h78m-78 13h62m-62 13h70"/>
                <circle cx="74" cy="56" r="7" fill="var(--rack)"/>
                <rect x="115" y="92" width="43" height="17" rx="3" fill="currentColor"/>
            </g>
        </g>
        <g class="publish-arrow">
            <path d="M321 179v-55h-26l48-53 48 53h-26v55l-22 11Z" fill="var(--accent)"/>
            <path d="m343 190v-77m-17 18 17-18 17 18" stroke="var(--rack)" stroke-width="3"/>
            <path d="M343 53V34m-29 29-12-14m70 14 12-14" stroke="var(--accent)" stroke-width="3"/>
        </g>
    @endif
</svg>
