<?php /* Ilustración vectorial por defecto del hero (se reemplaza subiendo una foto en Configuración). */ ?>
<svg class="hero-car" viewBox="0 0 1200 520" role="img" aria-label="Silueta de un auto deportivo con reflejos de luz" preserveAspectRatio="xMidYMid meet">
    <defs>
        <linearGradient id="hc-body" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#2a302c"/>
            <stop offset=".42" stop-color="#151816"/>
            <stop offset=".43" stop-color="#0f1210"/>
            <stop offset="1" stop-color="#050606"/>
        </linearGradient>
        <linearGradient id="hc-glass" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#3b443f"/>
            <stop offset=".55" stop-color="#121513"/>
            <stop offset="1" stop-color="#0b0d0c"/>
        </linearGradient>
        <linearGradient id="hc-line" x1="0" y1="0" x2="1" y2="0">
            <stop offset="0" stop-color="#00CC66" stop-opacity="0"/>
            <stop offset=".35" stop-color="#00CC66" stop-opacity=".9"/>
            <stop offset=".75" stop-color="#7dffbc"/>
            <stop offset="1" stop-color="#00CC66" stop-opacity="0"/>
        </linearGradient>
        <linearGradient id="hc-sheen" x1="0" y1="0" x2="1" y2="0">
            <stop offset="0" stop-color="#fff" stop-opacity="0"/>
            <stop offset=".5" stop-color="#fff" stop-opacity=".22"/>
            <stop offset="1" stop-color="#fff" stop-opacity="0"/>
        </linearGradient>
        <radialGradient id="hc-floor" cx=".5" cy=".5" r=".5">
            <stop offset="0" stop-color="#00CC66" stop-opacity=".28"/>
            <stop offset=".6" stop-color="#00CC66" stop-opacity=".05"/>
            <stop offset="1" stop-color="#00CC66" stop-opacity="0"/>
        </radialGradient>
        <radialGradient id="hc-rim" cx=".5" cy=".5" r=".5">
            <stop offset="0" stop-color="#3a403c"/>
            <stop offset=".7" stop-color="#151816"/>
            <stop offset="1" stop-color="#0b0d0c"/>
        </radialGradient>
        <radialGradient id="hc-lamp" cx=".5" cy=".5" r=".5">
            <stop offset="0" stop-color="#eafff3"/>
            <stop offset=".35" stop-color="#00CC66" stop-opacity=".8"/>
            <stop offset="1" stop-color="#00CC66" stop-opacity="0"/>
        </radialGradient>
        <linearGradient id="hc-fade" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#fff" stop-opacity=".35"/>
            <stop offset=".6" stop-color="#fff" stop-opacity="0"/>
        </linearGradient>
        <mask id="hc-reflect-mask"><rect x="0" y="330" width="1200" height="190" fill="url(#hc-fade)"/></mask>
        <path id="hc-shape" d="M92 330 C82 308 88 284 116 274 L268 248 C340 238 410 230 478 220 C548 172 610 140 690 133 C772 127 850 131 912 152 C972 172 1020 200 1062 222 L1108 232 C1132 238 1142 260 1136 288 L1126 330 L1010 332 A74 74 0 0 0 862 332 L386 332 A74 74 0 0 0 238 332 Z"/>
        <clipPath id="hc-clip"><use href="#hc-shape"/></clipPath>
    </defs>

    <!-- suelo -->
    <ellipse cx="610" cy="352" rx="560" ry="40" fill="url(#hc-floor)"/>
    <g class="hero-car__grid" stroke="#F4F5F2" stroke-opacity=".05">
        <path d="M0 352H1200M60 400H1140M160 460H1040"/>
    </g>

    <!-- reflejo en el piso -->
    <g mask="url(#hc-reflect-mask)" opacity=".5">
        <g transform="translate(0 704) scale(1 -1)">
            <use href="#hc-shape" fill="url(#hc-body)"/>
        </g>
    </g>

    <!-- carrocería -->
    <use href="#hc-shape" fill="url(#hc-body)" stroke="#2f3632" stroke-width="1.2"/>

    <!-- vidrios -->
    <path d="M512 218 C570 176 624 152 692 146 C760 141 826 144 880 162 C916 175 946 192 970 208 Z" fill="url(#hc-glass)" stroke="#3c4540" stroke-width="1"/>
    <path d="M770 143 L756 216" stroke="#0b0d0c" stroke-width="7"/>

    <!-- línea de cintura (luz verde) -->
    <path class="hero-car__line" d="M128 286 C380 258 700 246 1120 262" fill="none" stroke="url(#hc-line)" stroke-width="2.4" stroke-linecap="round"/>
    <path d="M300 300 C520 292 760 290 1000 296" fill="none" stroke="#F4F5F2" stroke-opacity=".08" stroke-width="1.2"/>
    <path d="M700 222 L712 300" stroke="#F4F5F2" stroke-opacity=".08" stroke-width="1"/>

    <!-- brillo que recorre la carrocería -->
    <g clip-path="url(#hc-clip)">
        <rect class="hero-car__sheen" x="-300" y="100" width="220" height="260" fill="url(#hc-sheen)" transform="skewX(-22)"/>
    </g>

    <!-- óptica delantera y trasera -->
    <ellipse class="hero-car__lamp" cx="122" cy="282" rx="46" ry="16" fill="url(#hc-lamp)"/>
    <path d="M104 280 L150 274" stroke="#eafff3" stroke-width="3" stroke-linecap="round"/>
    <path d="M1112 246 L1134 250" stroke="#ff4d4d" stroke-opacity=".7" stroke-width="4" stroke-linecap="round"/>

    <!-- ruedas -->
    <?php foreach ([312, 936] as $cx): ?>
    <g class="hero-car__wheel" transform="translate(<?= $cx ?> 334)">
        <circle r="64" fill="#060707"/>
        <circle r="46" fill="url(#hc-rim)" stroke="#4a524d" stroke-width="1.5"/>
        <circle r="44" fill="none" stroke="#F4F5F2" stroke-opacity=".35" stroke-width="7" stroke-dasharray="3 20.04"/>
        <circle r="13" fill="#0b0d0c" stroke="#00CC66" stroke-width="1.5"/>
        <circle r="58" fill="none" stroke="#F4F5F2" stroke-opacity=".06" stroke-width="1"/>
    </g>
    <?php endforeach; ?>
</svg>
