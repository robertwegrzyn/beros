<script setup>
import { computed } from 'vue'

const props = defineProps({
  weather: {
    type: Object,
    default: null,
  },
})

const condition = computed(() => props.weather?.condition || 'cloudy')
const tempText = computed(() => {
  if (props.weather?.temp === null || props.weather?.temp === undefined) return '--°'
  return `${props.weather.temp}°C`
})
const labelText = computed(() => props.weather?.label || '')
</script>

<template>
  <div v-if="weather" class="pk-weather-panel" aria-label="Aktualna pogoda">
    <div class="pk-weather-icon-wrap">
      <!-- SŁONECZNIE -->
      <svg v-if="condition === 'sunny'" viewBox="0 0 100 100" class="pk-weather-svg">
        <defs>
          <radialGradient id="pkSunGlow" cx="50%" cy="50%" r="50%">
            <stop offset="0%" stop-color="#FFF5C0" />
            <stop offset="60%" stop-color="#F2B84B" />
            <stop offset="100%" stop-color="#C9822B" />
          </radialGradient>
        </defs>
        <g class="pk-anim-sun-rays" stroke="#F5D076" stroke-width="5" stroke-linecap="round">
          <line x1="50" y1="8" x2="50" y2="20" />
          <line x1="50" y1="80" x2="50" y2="92" />
          <line x1="8" y1="50" x2="20" y2="50" />
          <line x1="80" y1="50" x2="92" y2="50" />
          <line x1="20" y1="20" x2="29" y2="29" />
          <line x1="71" y1="71" x2="80" y2="80" />
          <line x1="80" y1="20" x2="71" y2="29" />
          <line x1="29" y1="71" x2="20" y2="80" />
        </g>
        <circle cx="50" cy="50" r="22" fill="url(#pkSunGlow)" class="pk-anim-pulse" />
      </svg>

      <!-- BEZCHMURNA NOC -->
      <svg v-else-if="condition === 'night'" viewBox="0 0 100 100" class="pk-weather-svg">
        <path
          d="M64 20 A28 28 0 1 0 82 66 A22 22 0 1 1 64 20 Z"
          fill="#F5D78E"
          stroke="#C99E57"
          stroke-width="2"
          class="pk-anim-pulse"
        />
        <circle cx="72" cy="28" r="3" fill="#FFF4C8" class="pk-anim-twinkle-1" />
        <circle cx="82" cy="42" r="2.2" fill="#FFF4C8" class="pk-anim-twinkle-2" />
        <circle cx="56" cy="18" r="2" fill="#FFF4C8" class="pk-anim-twinkle-2" />
      </svg>

      <!-- CZĘŚCIOWE ZACHMURZENIE (DZIEŃ / NOC) -->
      <svg v-else-if="condition === 'partly_cloudy' || condition === 'partly_cloudy_night'" viewBox="0 0 100 100" class="pk-weather-svg">
        <g v-if="condition === 'partly_cloudy'" class="pk-anim-sun-rays-small">
          <circle cx="64" cy="34" r="16" fill="#F2BE54" />
          <g stroke="#F5D076" stroke-width="3.5" stroke-linecap="round">
            <line x1="64" y1="10" x2="64" y2="16" />
            <line x1="82" y1="18" x2="77" y2="23" />
            <line x1="88" y1="34" x2="82" y2="34" />
            <line x1="46" y1="18" x2="51" y2="23" />
          </g>
        </g>
        <path
          v-else
          d="M69 17 A18 18 0 1 0 82 47 A14 14 0 1 1 69 17 Z"
          fill="#F5D78E"
          class="pk-anim-pulse"
        />
        <path
          class="pk-anim-cloud"
          d="M26 74 H72 A15 15 0 0 0 71 45 A21 21 0 0 0 32 41 A16 16 0 0 0 26 74 Z"
          fill="#F5EBD8"
          stroke="#C99E57"
          stroke-width="2.5"
        />
      </svg>

      <!-- POCHMURNO -->
      <svg v-else-if="condition === 'cloudy'" viewBox="0 0 100 100" class="pk-weather-svg">
        <path
          class="pk-anim-cloud-slow"
          d="M36 58 H78 A12 12 0 0 0 77 35 A17 17 0 0 0 45 32 A13 13 0 0 0 36 58 Z"
          fill="#CBBAA0"
          opacity="0.72"
        />
        <path
          class="pk-anim-cloud"
          d="M22 76 H70 A15 15 0 0 0 69 47 A21 21 0 0 0 30 43 A16 16 0 0 0 22 76 Z"
          fill="#F5EBD8"
          stroke="#C99E57"
          stroke-width="2.5"
        />
      </svg>

      <!-- MGŁA -->
      <svg v-else-if="condition === 'fog'" viewBox="0 0 100 100" class="pk-weather-svg">
        <path
          d="M24 56 H74 A13 13 0 0 0 73 32 A19 19 0 0 0 37 28 A14 14 0 0 0 24 56 Z"
          fill="#E8DEC8"
          stroke="#C99E57"
          stroke-width="2"
        />
        <g stroke="#E8C67F" stroke-width="4.5" stroke-linecap="round">
          <line x1="18" y1="67" x2="78" y2="67" class="pk-anim-fog-1" />
          <line x1="26" y1="78" x2="84" y2="78" class="pk-anim-fog-2" />
          <line x1="16" y1="89" x2="70" y2="89" class="pk-anim-fog-1" />
        </g>
      </svg>

      <!-- DESZCZ / MŻAWKA (ANIMOWANE KROPLE) -->
      <svg v-else-if="condition === 'rain' || condition === 'drizzle'" viewBox="0 0 100 100" class="pk-weather-svg">
        <g stroke="#7CC6FE" stroke-width="4.2" stroke-linecap="round">
          <line x1="33" y1="62" x2="27" y2="78" class="pk-rain-drop pk-drop-1" />
          <line x1="50" y1="62" x2="44" y2="78" class="pk-rain-drop pk-drop-2" />
          <line x1="67" y1="62" x2="61" y2="78" class="pk-rain-drop pk-drop-3" />
          <line v-if="condition === 'rain'" x1="41" y1="64" x2="35" y2="80" class="pk-rain-drop pk-drop-4" />
          <line v-if="condition === 'rain'" x1="58" y1="64" x2="52" y2="80" class="pk-rain-drop pk-drop-5" />
        </g>
        <path
          class="pk-anim-cloud"
          d="M22 60 H74 A14 14 0 0 0 73 33 A20 20 0 0 0 35 29 A15 15 0 0 0 22 60 Z"
          fill="#EDE2CC"
          stroke="#C99E57"
          stroke-width="2.5"
        />
      </svg>

      <!-- ŚNIEG (ANIMOWANE PŁATKI) -->
      <svg v-else-if="condition === 'snow'" viewBox="0 0 100 100" class="pk-weather-svg">
        <g fill="#FFFFFF">
          <circle cx="32" cy="68" r="4" class="pk-snow-flake pk-flake-1" />
          <circle cx="50" cy="66" r="4.5" class="pk-snow-flake pk-flake-2" />
          <circle cx="68" cy="68" r="4" class="pk-snow-flake pk-flake-3" />
          <circle cx="41" cy="70" r="3.2" class="pk-snow-flake pk-flake-4" />
          <circle cx="59" cy="70" r="3.2" class="pk-snow-flake pk-flake-5" />
        </g>
        <path
          class="pk-anim-cloud"
          d="M22 60 H74 A14 14 0 0 0 73 33 A20 20 0 0 0 35 29 A15 15 0 0 0 22 60 Z"
          fill="#F5EBD8"
          stroke="#C99E57"
          stroke-width="2.5"
        />
      </svg>

      <!-- BURZA (ANIMOWANY DESZCZ + PIORUN) -->
      <svg v-else viewBox="0 0 100 100" class="pk-weather-svg">
        <g stroke="#7CC6FE" stroke-width="3.8" stroke-linecap="round">
          <line x1="30" y1="62" x2="25" y2="76" class="pk-rain-drop pk-drop-1" />
          <line x1="70" y1="62" x2="65" y2="76" class="pk-rain-drop pk-drop-3" />
        </g>
        <polygon
          points="54,54 41,74 51,74 45,92 64,68 53,68"
          fill="#FFD452"
          stroke="#FFF5C0"
          stroke-width="1.5"
          class="pk-anim-lightning"
        />
        <path
          d="M22 58 H74 A14 14 0 0 0 73 31 A20 20 0 0 0 35 27 A15 15 0 0 0 22 58 Z"
          fill="#BFB19C"
          stroke="#E8C67F"
          stroke-width="2.5"
        />
      </svg>
    </div>

    <div class="pk-weather-meta">
      <div class="pk-weather-temp">{{ tempText }}</div>
      <div v-if="labelText" class="pk-weather-label">{{ labelText }}</div>
    </div>
  </div>
</template>
