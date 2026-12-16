<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import WeatherWidget from './WeatherWidget.vue'

const props = defineProps({
  kicker: { type: String, default: 'Tradycyjna Kuchnia Krakowska' },
  mainTitle: { type: String, default: 'OBIADY DOMOWE' },
  medallionLabel: { type: String, default: 'Kram Krakowski' },
  medallionSub: { type: String, default: 'Świeżo gotowane' },
  weather: { type: Object, default: null },
})

const now = ref(new Date())
let dateTimer = null

onMounted(() => {
  dateTimer = window.setInterval(() => {
    now.value = new Date()
  }, 60000)
})

onUnmounted(() => {
  if (dateTimer) clearInterval(dateTimer)
})

const todayLabel = computed(() => {
  try {
    return new Intl.DateTimeFormat('pl-PL', {
      weekday: 'long',
      day: 'numeric',
      month: 'long',
    }).format(now.value)
  } catch {
    return 'Menu dnia'
  }
})

const isCompactTitle = computed(() => (props.mainTitle || '').length > 16)
</script>

<template>
  <header class="header-bar">
    <div class="logo-wrap">
      <svg viewBox="0 0 280 96" class="logo-svg" aria-label="Logo Po krakosku">
        <defs>
          <linearGradient id="pkFeatherStem" x1="0%" y1="50%" x2="100%" y2="50%">
            <stop offset="0%" stop-color="#3a6ea5" />
            <stop offset="55%" stop-color="#2c8c7c" />
            <stop offset="100%" stop-color="#e8c67f" />
          </linearGradient>
          <linearGradient id="pkCapRed" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#dc283a" />
            <stop offset="100%" stop-color="#87111e" />
          </linearGradient>
        </defs>

        <path d="M90,56 C132,16 198,8 258,42" fill="none" stroke="url(#pkFeatherStem)" stroke-width="4.2" stroke-linecap="round" />
        <g stroke="#5b9bd5" stroke-width="1.8" stroke-linecap="round" opacity="0.92">
          <path d="M108,42 L99,22" />
          <path d="M120,35 L115,13" />
          <path d="M133,29 L132,8" />
          <path d="M147,25 L150,6" />
          <path d="M162,23 L169,6" />
          <path d="M177,22 L188,8" />
          <path d="M193,24 L206,12" />
          <path d="M115,44 L108,61" />
          <path d="M128,40 L125,58" />
          <path d="M142,37 L144,56" />
          <path d="M157,36 L162,55" />
          <path d="M172,37 L180,56" />
          <path d="M188,40 L199,57" />
        </g>
        <g stroke="#36b59f" stroke-width="1.4" stroke-linecap="round" opacity="0.88">
          <path d="M126,32 L123,11" />
          <path d="M154,24 L159,6" />
          <path d="M185,23 L197,10" />
          <path d="M149,36 L153,55" />
        </g>
        <g transform="translate(228, 41) rotate(13)">
          <ellipse cx="0" cy="0" rx="31" ry="18" fill="#183059" stroke="#e8c67f" stroke-width="1" />
          <ellipse cx="-1" cy="0" rx="23" ry="13" fill="#218c74" />
          <ellipse cx="-1" cy="0" rx="15.5" ry="9" fill="#e8c67f" />
          <ellipse cx="1" cy="0" rx="9.5" ry="5.5" fill="#162447" />
          <ellipse cx="4" cy="-1.2" rx="3.5" ry="2.2" fill="#faf3e3" />
        </g>

        <g transform="translate(14, 18) rotate(-8)">
          <path d="M16,24 L50,4 L84,40 L50,59 Z" fill="url(#pkCapRed)" stroke="#e8c67f" stroke-width="1.1" />
          <path d="M50,5 L83,40" stroke="#f2d79b" stroke-width="1.6" stroke-dasharray="3 2.5" />
          <path d="M12,28 Q38,37 54,61 L44,69 Q28,45 4,37 Z" fill="#162447" stroke="#c99e57" stroke-width="0.9" />
          <path d="M14,26 Q40,35 56,59" fill="none" stroke="#e8c67f" stroke-width="2.2" />
        </g>
      </svg>
      <div class="logo-script">Po krakosku</div>
    </div>

    <div class="title-center">
      <div class="title-kicker">
        <span class="title-kicker-line"></span>
        <span class="title-kicker-text">{{ kicker || 'Tradycyjna Kuchnia Krakowska' }}</span>
        <span class="title-kicker-line right"></span>
      </div>
      <h1 class="main-title" :class="{ 'is-compact': isCompactTitle }">
        {{ mainTitle || 'OBIADY DOMOWE' }}
      </h1>
      <div class="brass-divider"></div>
    </div>

    <div class="medallion-box" :class="{ 'has-weather': Boolean(weather) }">
      <svg viewBox="0 0 110 110" class="medallion-svg" aria-label="Medalion Sukiennic">
        <defs>
          <radialGradient id="pkLanternGlow" cx="50%" cy="54%" r="44%">
            <stop offset="0%" stop-color="#FFF4B8" stop-opacity="0.96" />
            <stop offset="45%" stop-color="#E5A93B" stop-opacity="0.48" />
            <stop offset="100%" stop-color="#E5A93B" stop-opacity="0" />
          </radialGradient>
          <linearGradient id="pkBrassStroke" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#F5DC9F" />
            <stop offset="50%" stop-color="#C99E57" />
            <stop offset="100%" stop-color="#8C672A" />
          </linearGradient>
        </defs>

        <circle cx="55" cy="55" r="50" fill="#1A100B" stroke="url(#pkBrassStroke)" stroke-width="2.6" />
        <circle cx="55" cy="55" r="44" fill="none" stroke="#C99E57" stroke-width="1" stroke-dasharray="3 2.5" opacity="0.72" />
        <circle cx="55" cy="58" r="33" fill="url(#pkLanternGlow)" />

        <g stroke="url(#pkBrassStroke)" stroke-width="1.9" fill="none" stroke-linecap="round" stroke-linejoin="round">
          <path d="M22,42 L88,42" />
          <path d="M26,42 L26,35 Q31,31 36,35 L36,42 M40,42 L40,35 Q45,31 50,35 L50,42 M54,42 L54,35 Q59,31 64,35 L64,42 M68,42 L68,35 Q73,31 78,35 L78,42" stroke-width="1.4" />
          <path d="M20,46 L90,46" />
          <path d="M24,78 L24,58 A10,10 0 0,1 44,58 L44,78" />
          <path d="M44,78 L44,56 A11,11 0 0,1 66,56 L66,78" stroke-width="2.2" />
          <path d="M66,78 L66,58 A10,10 0 0,1 86,58 L86,78" />
          <path d="M18,78 L92,78" stroke-width="2.1" />
        </g>

        <line x1="55" y1="46" x2="55" y2="54" stroke="#E8C67F" stroke-width="1.6" />
        <polygon points="51,54 59,54 57.5,64 52.5,64" fill="#FFE79A" stroke="#8C672A" stroke-width="1.2" />
        <circle cx="55" cy="59" r="2.3" fill="#FFFFFF" />
      </svg>

      <div class="medallion-meta">
        <div class="medallion-label">{{ medallionLabel || 'Kram Krakowski' }}</div>
        <div class="medallion-date">{{ todayLabel }}</div>
        <div class="medallion-sub">{{ medallionSub || 'Świeżo gotowane' }}</div>
      </div>

      <template v-if="weather">
        <div class="medallion-weather-divider" aria-hidden="true"></div>
        <WeatherWidget :weather="weather" />
      </template>
    </div>
  </header>
</template>
