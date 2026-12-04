<script setup>
defineProps({
  badge: {
    type: Boolean,
    default: false
  }
});
</script>

<template>
  <svg
    viewBox="0 0 512 512"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    class="shrink-0"
  >
    <defs>
      <!-- Brilliant Gold Gradient -->
      <linearGradient id="masjidLogoGold" x1="0%" y1="0%" x2="100%" y2="100%">
        <stop offset="0%" stop-color="#fde68a" />
        <stop offset="30%" stop-color="#fbbf24" />
        <stop offset="70%" stop-color="#f59e0b" />
        <stop offset="100%" stop-color="#b45309" />
      </linearGradient>

      <!-- Emerald-Teal Background Badge Gradient (used when badge=true) -->
      <linearGradient id="masjidLogoBg" x1="0%" y1="0%" x2="100%" y2="100%">
        <stop offset="0%" stop-color="#059669" />
        <stop offset="40%" stop-color="#0d9488" />
        <stop offset="100%" stop-color="#022c22" />
      </linearGradient>

      <!-- Soft ambient upper glow for badge -->
      <radialGradient id="masjidTopGlow" cx="50%" cy="25%" r="55%">
        <stop offset="0%" stop-color="#34d399" stop-opacity="0.35" />
        <stop offset="100%" stop-color="#059669" stop-opacity="0" />
      </radialGradient>

      <!-- Shadow filter for depth -->
      <filter id="masjidCrispShadow" x="-15%" y="-15%" width="130%" height="130%">
        <feDropShadow dx="0" dy="8" stdDeviation="10" flood-color="#011b15" flood-opacity="0.35" />
      </filter>
    </defs>

    <!-- Optional Squircle Badge Wrapper -->
    <template v-if="badge">
      <rect x="24" y="24" width="464" height="464" rx="112" fill="url(#masjidLogoBg)" />
      <rect x="24" y="24" width="464" height="464" rx="112" fill="url(#masjidTopGlow)" />
      <rect x="24" y="24" width="464" height="464" rx="112" fill="none" stroke="#ffffff" stroke-opacity="0.18" stroke-width="2.5" />
      
      <!-- Subtle Islamic Star Accent in Background -->
      <g opacity="0.08" stroke="#ffffff" stroke-width="2" fill="none">
        <circle cx="256" cy="256" r="140" stroke-dasharray="6 6" />
        <polygon points="256,126 292,220 386,256 292,292 256,386 220,292 126,256 220,220" />
        <polygon points="256,126 292,220 386,256 292,292 256,386 220,292 126,256 220,220" transform="rotate(45 256 256)" />
      </g>
    </template>

    <!-- Architectural Structure Group -->
    <g :filter="badge ? 'url(#masjidCrispShadow)' : undefined">
      <!-- Stepped Podium / Foundation -->
      <rect x="76" y="420" width="360" height="18" rx="9" fill="currentColor" />
      <rect x="96" y="404" width="320" height="16" rx="8" fill="currentColor" fill-opacity="0.85" />

      <!-- Left Minaret -->
      <path d="M106 404 V210 H130 V404 Z" fill="currentColor" />
      <line x1="118" y1="210" x2="118" y2="404" stroke="#059669" stroke-width="2.5" opacity="0.35" />
      <rect x="100" y="202" width="36" height="9" rx="3.5" fill="url(#masjidLogoGold)" />
      <path d="M108 202 V162 H128 V202 Z" fill="currentColor" />
      <path d="M108 162 C108 144 118 120 118 120 C118 120 128 144 128 162 Z" fill="url(#masjidLogoGold)" />
      <circle cx="118" cy="114" r="4.5" fill="url(#masjidLogoGold)" />

      <!-- Right Minaret -->
      <path d="M382 404 V210 H406 V404 Z" fill="currentColor" />
      <line x1="394" y1="210" x2="394" y2="404" stroke="#059669" stroke-width="2.5" opacity="0.35" />
      <rect x="376" y="202" width="36" height="9" rx="3.5" fill="url(#masjidLogoGold)" />
      <path d="M384 202 V162 H404 V202 Z" fill="currentColor" />
      <path d="M384 162 C384 144 394 120 394 120 C394 120 404 144 404 162 Z" fill="url(#masjidLogoGold)" />
      <circle cx="394" cy="114" r="4.5" fill="url(#masjidLogoGold)" />

      <!-- Connecting Walls / Side Arches -->
      <path d="M130 404 V276 C130 260 142 252 156 252 H172 V404 Z" fill="currentColor" />
      <path d="M340 404 V252 H356 C370 252 382 260 382 276 V404 Z" fill="currentColor" />
      <!-- Side Arch Openings -->
      <path d="M140 404 V316 C140 296 148 284 160 284 C170 284 172 296 172 316 V404" fill="currentColor" fill-opacity="0.22" />
      <path d="M340 404 V316 C340 296 342 284 352 284 C364 284 372 296 372 316 V404" fill="currentColor" fill-opacity="0.22" />

      <!-- Grand Central Dome (Soaring Ogee / Parabolic Arch) -->
      <path d="M172 404 V250 
               C172 212 188 152 256 100 
               C324 152 340 212 340 250 
               V404 Z" 
            fill="currentColor" />

      <!-- Dome Gold Belt / Muqarnas Trim -->
      <rect x="172" y="244" width="168" height="7" fill="url(#masjidLogoGold)" />

      <!-- Outer Mihrab Archway (Recessed Portal) -->
      <path d="M198 404 V284 
               C198 238 222 212 256 182 
               C290 212 314 238 314 284 
               V404 Z" 
            fill="currentColor" 
            fill-opacity="0.25" />

      <!-- Mihrab Golden Perimeter Accent -->
      <path d="M198 404 V284 
               C198 238 222 212 256 182 
               C290 212 314 238 314 284 
               V404" 
            fill="none" 
            stroke="url(#masjidLogoGold)" 
            stroke-width="5" 
            stroke-linecap="round" />

      <!-- Inner Mihrab Gateway (Deeper Sanctuary) -->
      <path d="M220 404 V316 
               C220 282 234 264 256 244 
               C278 264 292 282 292 316 
               V404 Z" 
            fill="currentColor" 
            fill-opacity="0.38" />

      <!-- Inner Mihrab Gold Rim -->
      <path d="M220 404 V316 
               C220 282 234 264 256 244 
               C278 264 292 282 292 316 
               V404" 
            fill="none" 
            stroke="url(#masjidLogoGold)" 
            stroke-width="2.5" 
            stroke-linecap="round" 
            opacity="0.85" />

      <!-- Golden Rub el Hizb 8-Point Star in Mihrab Aperture -->
      <g transform="translate(256, 310) scale(1.3)">
        <polygon points="0,-14 10,-10 14,0 10,10 0,14 -10,10 -14,0 -10,-10" fill="url(#masjidLogoGold)" />
        <polygon points="0,-14 10,-10 14,0 10,10 0,14 -10,10 -14,0 -10,-10" fill="url(#masjidLogoGold)" transform="rotate(45)" />
        <circle cx="0" cy="0" r="4" fill="currentColor" />
      </g>

      <!-- Finial Jamur Spheres (Graduated Classical Architecture) -->
      <circle cx="256" cy="94" r="8" fill="url(#masjidLogoGold)" />
      <circle cx="256" cy="80" r="6.2" fill="url(#masjidLogoGold)" />
      <circle cx="256" cy="68" r="4.6" fill="url(#masjidLogoGold)" />

      <!-- Golden Crescent Moon (Hilal) -->
      <path d="M 226 26
               A 32 32 0 1 0 286 26
               A 25 25 0 1 1 226 26 Z" 
            fill="url(#masjidLogoGold)" />

      <!-- Radiant Celestial Five-Point Star -->
      <polygon points="256,6 259,14 267,14 261,19 263,27 256,22 249,27 251,19 245,14 253,14" 
               fill="url(#masjidLogoGold)" />
    </g>
  </svg>
</template>
