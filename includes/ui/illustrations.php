<?php
/**
 * Pantau Api — Illustrations
 *
 * Hand-drawn inline SVG scenes. No external image files: they scale crisply,
 * cost no extra request, and are themeable through CSS custom properties,
 * which matters on the weak rural connections this app targets.
 */

/**
 * Hero landscape: layered ridges, a low sun, and two smoke plumes.
 * Decorative only — always aria-hidden.
 */
function fgHeroScene(): string
{
    return <<<'SVG'
<div class="hero-scene" aria-hidden="true">
<svg viewBox="0 0 1200 620" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMaxYMax slice">
  <defs>
    <radialGradient id="fg-sun" cx="50%" cy="50%" r="50%">
      <stop offset="0%" stop-color="#fdba74" stop-opacity=".95"/>
      <stop offset="55%" stop-color="#f97316" stop-opacity=".5"/>
      <stop offset="100%" stop-color="#c2410c" stop-opacity="0"/>
    </radialGradient>
    <linearGradient id="fg-ridge-far" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0%" stop-color="#5a2d16" stop-opacity=".85"/>
      <stop offset="100%" stop-color="#2b1a10" stop-opacity=".95"/>
    </linearGradient>
    <linearGradient id="fg-ridge-mid" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0%" stop-color="#3a2114"/>
      <stop offset="100%" stop-color="#1d1410"/>
    </linearGradient>
    <linearGradient id="fg-smoke-a" x1="0" y1="1" x2="0" y2="0">
      <stop offset="0%" stop-color="#e7e0d9" stop-opacity=".38"/>
      <stop offset="100%" stop-color="#e7e0d9" stop-opacity="0"/>
    </linearGradient>
    <linearGradient id="fg-smoke-b" x1="0" y1="1" x2="0" y2="0">
      <stop offset="0%" stop-color="#f7f3ee" stop-opacity=".26"/>
      <stop offset="100%" stop-color="#f7f3ee" stop-opacity="0"/>
    </linearGradient>
  </defs>

  <!-- Sun behind the ridge, positioned to clear the floating cards -->
  <circle cx="1040" cy="196" r="250" fill="url(#fg-sun)"/>
  <circle cx="1040" cy="196" r="62" fill="#fed7aa" opacity=".72"/>

  <!-- Distant ridge -->
  <path d="M0 470 L120 430 L230 452 L340 396 L470 442 L590 402 L710 448 L840 404 L960 446
           L1080 410 L1200 452 L1200 620 L0 620 Z"
        fill="url(#fg-ridge-far)"/>

  <!-- Smoke plumes rising off the mid ridge -->
  <g class="smoke">
    <path d="M980 402 C 962 350, 1006 322, 986 272 C 968 226, 1012 196, 996 150 C 984 116, 1010 96, 1004 74
             C 1030 96, 1052 130, 1036 178 C 1018 230, 1062 262, 1044 312 C 1028 356, 1058 382, 1040 402 Z"
          fill="url(#fg-smoke-a)"/>
  </g>
  <g class="smoke" style="animation-delay:-6s">
    <path d="M720 430 C 704 386, 744 358, 726 316 C 710 278, 748 254, 734 214 C 724 186, 746 168, 742 150
             C 766 170, 784 200, 770 240 C 754 284, 792 310, 776 352 C 762 390, 788 412, 772 430 Z"
          fill="url(#fg-smoke-b)"/>
  </g>

  <!-- Mid ridge with tree silhouettes -->
  <path d="M0 540 L110 494 L210 522 L300 480 L400 516 L520 470 L640 512 L760 474
           L880 514 L1000 478 L1110 516 L1200 486 L1200 620 L0 620 Z"
        fill="url(#fg-ridge-mid)"/>

  <!-- Foreground treeline -->
  <g fill="#14100d" opacity=".92">
    <path d="M60 620 L60 556 L44 556 L70 508 L96 556 L80 556 L80 620 Z"/>
    <path d="M148 620 L148 572 L136 572 L156 536 L176 572 L164 572 L164 620 Z"/>
    <path d="M246 620 L246 590 L238 590 L252 564 L266 590 L258 590 L258 620 Z"/>
    <path d="M352 620 L352 566 L340 566 L360 530 L380 566 L368 566 L368 620 Z"/>
    <path d="M470 620 L470 584 L462 584 L476 558 L490 584 L482 584 L482 620 Z"/>
    <path d="M600 620 L600 558 L588 558 L608 522 L628 558 L616 558 L616 620 Z"/>
    <path d="M740 620 L740 586 L732 586 L746 560 L760 586 L752 586 L752 620 Z"/>
    <path d="M880 620 L880 570 L868 570 L888 534 L908 570 L896 570 L896 620 Z"/>
    <path d="M1020 620 L1020 588 L1012 588 L1026 562 L1040 588 L1032 588 L1032 620 Z"/>
    <path d="M1140 620 L1140 560 L1128 560 L1148 524 L1168 560 L1156 560 L1156 620 Z"/>
  </g>

  <!-- Ground band -->
  <rect y="596" width="1200" height="24" fill="#14100d"/>
</svg>
</div>
SVG;
}

/**
 * Small scene used in the "why this helps" area: satellite vs ground report.
 */
function fgSatelliteScene(): string
{
    return <<<'SVG'
<svg viewBox="0 0 420 300" fill="none" xmlns="http://www.w3.org/2000/svg" role="img"
     aria-label="Illustration: a satellite above cloud, and a person on the ground reporting a fire">
  <defs>
    <linearGradient id="fg-sky" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0%" stop-color="#f7f3ee"/>
      <stop offset="100%" stop-color="#efe9e2"/>
    </linearGradient>
  </defs>
  <rect width="420" height="300" rx="18" fill="url(#fg-sky)"/>

  <!-- Satellite -->
  <g stroke="#6b5b4e" stroke-width="2.5" stroke-linecap="round">
    <rect x="86" y="46" width="26" height="20" rx="3" fill="#fff"/>
    <path d="M76 56h10M112 56h10M99 40v-8"/>
    <path d="M60 44h16v24H60zM104 44h16v24h-16z" fill="#dbeafe" stroke="#2f6fd0"/>
  </g>
  <!-- Satellite cone -->
  <path d="M99 70 L64 138 L134 138 Z" fill="#2f6fd0" opacity=".13"/>
  <path d="M99 70 L64 138 L134 138 Z" stroke="#2f6fd0" stroke-width="1.5" stroke-dasharray="4 4" opacity=".5"/>

  <!-- Clouds (the obstruction) -->
  <g fill="#ffffff" stroke="#e7e0d9" stroke-width="2">
    <path d="M46 150c0-10 8-18 18-18 4-9 13-15 23-15 12 0 22 8 24 19 9 1 16 9 16 18 0 10-8 18-18 18H64c-10 0-18-8-18-18Z"/>
    <path d="M180 128c0-8 7-15 15-15 3-7 11-12 19-12 10 0 19 7 20 16 8 1 14 7 14 15 0 8-7 15-15 15h-38c-8 0-15-7-15-15Z" opacity=".85"/>
  </g>

  <!-- Ground -->
  <path d="M0 232c40-8 66 6 104-2 40-9 62 8 104-1 42-9 66 7 108-1 34-6 74 6 104-1v73H0Z" fill="#d6f0e0"/>
  <path d="M0 232c40-8 66 6 104-2 40-9 62 8 104-1 42-9 66 7 108-1 34-6 74 6 104-1" stroke="#1a8a55" stroke-width="2" opacity=".4"/>

  <!-- Fire + smoke on the ground -->
  <g>
    <path d="M300 244c0-9 5-14 9-20 2 5 6 7 6 12 3-3 4-8 3-12 7 6 9 13 9 20a13.5 13.5 0 0 1-27 0Z" fill="#f97316"/>
    <path d="M306 250c0-5 3-8 5-11 1 3 4 4 4 7 2-2 2-5 2-7 3 3 4 7 4 11a7.5 7.5 0 0 1-15 0Z" fill="#fdba74"/>
    <path d="M306 236c-2-12 6-18 3-28-5 6-12 12-9 21-4-2-6-6-6-10-3 6-4 12-4 17"
          stroke="#b3a396" stroke-width="2" stroke-linecap="round" fill="none" opacity=".7"/>
  </g>

  <!-- Person reporting -->
  <g stroke="#3a2f27" stroke-width="2.5" stroke-linecap="round" fill="none">
    <circle cx="88" cy="212" r="9" fill="#fdba74"/>
    <path d="M88 221v20M88 227l-11 8M88 227l11 8M88 241l-8 14M88 241l8 14"/>
    <rect x="99" y="222" width="11" height="17" rx="2.5" fill="#fff"/>
    <path d="M102 229h5M102 233h5"/>
  </g>
  <path d="M110 216c0-4 3-7 7-7s7 3 7 7" stroke="#1a8a55" stroke-width="2" stroke-linecap="round" opacity=".6"/>
</svg>
SVG;
}

/**
 * Empty-scene illustration for a report with no photo.
 */
function fgNoPhotoScene(): string
{
    return <<<'SVG'
<svg viewBox="0 0 200 140" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
  <rect x="26" y="34" width="148" height="92" rx="12" fill="#f7f3ee" stroke="#e7e0d9" stroke-width="2"/>
  <circle cx="76" cy="66" r="11" fill="#efe9e2" stroke="#d3c8bd" stroke-width="2"/>
  <path d="M40 112l34-34 24 24 18-18 44 44H40Z" fill="#efe9e2" stroke="#d3c8bd" stroke-width="2" stroke-linejoin="round"/>
  <path d="M26 34l10-12h30l10 12" stroke="#e7e0d9" stroke-width="2" stroke-linecap="round"/>
</svg>
SVG;
}
