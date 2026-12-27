{{-- A desk with a lamp that can be switched. Put it right above a sheet: it stands on its edge. --}}
<div {{ $attributes->class('desk') }}>
    <svg viewBox="0 0 480 360" aria-hidden="true" stroke-linecap="round" stroke-linejoin="round">
        <defs>
            <clipPath id="pane"><rect x="44" y="24" width="172" height="184" rx="4"/></clipPath>
        </defs>

        {{-- The window shows the hour. --}}
        <g clip-path="url(#pane)">
            <rect x="44" y="24" width="172" height="184" fill="var(--sky)"/>
            <g class="stars" fill="#eef2e2"><circle cx="70" cy="52" r="2"/><circle cx="104" cy="92" r="1.6"/><circle cx="84" cy="128" r="2"/><circle cx="196" cy="46" r="1.6"/><circle cx="190" cy="118" r="2"/></g>
            <circle class="sun" cx="158" cy="84" r="21" fill="var(--sun)"/>
            <path d="M44 178c30-26 58-24 84-6s56 12 88-14v60H44z" fill="#2f6f5c"/>
            <path d="M44 196c44-18 90-10 172-4v20H44z" fill="#245747"/>
        </g>
        <path d="M44 24h172v184H44zM130 24v184M44 112h172" fill="none" stroke="var(--color-lit)" stroke-width="7"/>
        <path d="M32 212h196" stroke="var(--color-lit)" stroke-width="10"/>

        <path class="cone" d="M283 142 366 181 340 360H70z"/>

        <g>
            <rect x="52" y="328" width="176" height="32" rx="4" fill="#f29c84"/><path d="M70 328v32M210 328v32" stroke="#10281f" stroke-opacity=".25" stroke-width="5" stroke-linecap="butt"/>
            <rect x="70" y="300" width="146" height="28" rx="4" fill="#95c8df"/><path d="M86 300v28M200 300v28" stroke="#10281f" stroke-opacity=".25" stroke-width="5" stroke-linecap="butt"/>
            <rect x="60" y="276" width="136" height="24" rx="4" fill="#c9b8e8"/><path d="M76 276v24M182 276v24" stroke="#10281f" stroke-opacity=".25" stroke-width="5" stroke-linecap="butt"/>
        </g>

        <g fill="none" stroke="var(--color-lit)" stroke-width="4">
            <path class="steam" d="M262 300c-8-9 8-15 0-26"/>
            <path class="steam" d="M278 300c-8-9 8-15 0-26"/>
        </g>
        <path d="M292 322h8a11 11 0 0 1 0 22h-8" fill="none" stroke="var(--color-lit)" stroke-width="7"/>
        <path d="M246 310h48v40a10 10 0 0 1-10 10h-28a10 10 0 0 1-10-10z" fill="var(--color-lit)"/>

        <g>
            <path d="M404 348 436 238 346 128" fill="none" stroke="#d3a035" stroke-width="9"/>
            <circle cx="436" cy="238" r="10" fill="#efc152"/>
            <path d="M356 360a48 18 0 0 1 96 0z" fill="#efc152"/>
            <circle class="bulb" cx="323" cy="163" r="19"/>
            <path d="m322 100 38 18 10 68-92-43z" fill="#efc152" stroke="#efc152" stroke-width="8"/>
            <path d="M362 184v34" stroke="#d3a035" stroke-width="3"/><circle cx="362" cy="223" r="6" fill="#f29c84"/>
        </g>
    </svg>
    <button type="button" data-lamp-switch aria-pressed="true" aria-label="Desk lamp" title="Switch the lamp"
        class="absolute top-[24%] right-[4%] bottom-0 left-[56%] rounded-2xl"></button>
</div>
