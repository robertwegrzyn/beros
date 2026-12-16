<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import SlideStage from '@shared/slides/SlideStage.vue'

const props = defineProps({
  screenCode: {
    type: String,
    default: '',
  },
})

const screen = ref(null)
const slides = ref([])
const currentVersion = ref('')
const currentSlideIndex = ref(0)
const loading = ref(true)
const errorText = ref('')
const consecutiveFailures = ref(0)

let pollTimer = null
let rotationTimer = null

const cacheKey = computed(() => `beros_tv_cache_${props.screenCode || 'default'}`)
const activeSlide = computed(() => slides.value[currentSlideIndex.value] || null)
const showOfflineIndicator = computed(() => consecutiveFailures.value >= 2)

function loadFromCache() {
  try {
    const raw = localStorage.getItem(cacheKey.value)
    if (!raw) return false
    const parsed = JSON.parse(raw)
    if (parsed && Array.isArray(parsed.slides) && parsed.slides.length > 0) {
      screen.value = parsed.screen || null
      slides.value = parsed.slides
      currentVersion.value = parsed.version || ''
      loading.value = false
      return true
    }
  } catch {
    // ignore corrupted cache
  }
  return false
}

function saveToCache(payload) {
  try {
    localStorage.setItem(cacheKey.value, JSON.stringify({
      screen: payload.screen,
      slides: payload.slides,
      version: payload.version,
      cachedAt: Date.now(),
    }))
  } catch {
    // ignore storage quota errors
  }
}

function scheduleNextSlide() {
  if (rotationTimer) {
    clearTimeout(rotationTimer)
    rotationTimer = null
  }
  if (slides.value.length <= 1) return

  const slide = slides.value[currentSlideIndex.value]
  const durationMs = Math.max(3, Number(slide?.duration_sec || 20)) * 1000

  rotationTimer = window.setTimeout(() => {
    currentSlideIndex.value = (currentSlideIndex.value + 1) % slides.value.length
    scheduleNextSlide()
  }, durationMs)
}

function schedulePoll() {
  if (pollTimer) {
    clearTimeout(pollTimer)
    pollTimer = null
  }
  const intervalSec = Math.max(5, Number(screen.value?.refresh_interval_sec || 15))
  pollTimer = window.setTimeout(async () => {
    await fetchScreen()
    schedulePoll()
  }, intervalSec * 1000)
}

async function fetchScreen() {
  const params = new URLSearchParams()
  if (props.screenCode) params.set('code', props.screenCode)
  if (currentVersion.value) params.set('v', currentVersion.value)

  try {
    const res = await fetch(`/beros/menu/api/tv/screen.php?${params.toString()}`, {
      cache: 'no-store',
    })
    const data = await res.json().catch(() => null)

    if (!res.ok) {
      const msg = data?.error?.message || `Błąd serwera (HTTP ${res.status})`
      if (slides.value.length === 0) {
        errorText.value = msg
      }
      consecutiveFailures.value++
      return
    }

    consecutiveFailures.value = 0
    errorText.value = ''

    if (data.changed === false) {
      loading.value = false
      return
    }

    const prevSlideId = activeSlide.value?.playlist_item_id
    screen.value = data.screen || null
    slides.value = Array.isArray(data.slides) ? data.slides : []
    currentVersion.value = data.version || ''
    loading.value = false

    if (slides.value.length > 0) {
      saveToCache(data)
      const keepIdx = slides.value.findIndex((s) => s.playlist_item_id === prevSlideId)
      currentSlideIndex.value = keepIdx >= 0 ? keepIdx : 0
      scheduleNextSlide()
    } else if (rotationTimer) {
      clearTimeout(rotationTimer)
      rotationTimer = null
    }
  } catch {
    consecutiveFailures.value++
    if (slides.value.length === 0) {
      errorText.value = 'Brak połączenia z serwerem — trwa automatyczne ponawianie...'
    }
  } finally {
    loading.value = false
  }
}

async function initScreen() {
  if (pollTimer) clearTimeout(pollTimer)
  if (rotationTimer) clearTimeout(rotationTimer)
  screen.value = null
  slides.value = []
  currentVersion.value = ''
  currentSlideIndex.value = 0
  errorText.value = ''
  loading.value = true

  const hadCache = loadFromCache()
  if (hadCache) {
    scheduleNextSlide()
  }

  await fetchScreen()
  schedulePoll()
}

watch(() => props.screenCode, () => {
  initScreen()
})

onMounted(() => {
  initScreen()
})

onUnmounted(() => {
  if (pollTimer) clearTimeout(pollTimer)
  if (rotationTimer) clearTimeout(rotationTimer)
})
</script>

<template>
  <div class="tv-screen-root">
    <Transition name="slide-fade" mode="out-in">
      <SlideStage
        v-if="activeSlide"
        :key="`${activeSlide.playlist_item_id}-${activeSlide.id}`"
        :slide="activeSlide"
        :full-viewport="true"
      />

      <div v-else key="empty" class="tv-empty-state">
        <p class="tv-empty-kicker">Po krakosku — System TV</p>
        <h1 class="tv-empty-title">
          {{ loading ? 'Wczytywanie menu...' : (errorText || 'Brak aktywnych slajdów dla tego ekranu') }}
        </h1>
        <p class="tv-empty-sub">
          Monitor: <code>{{ screenCode || 'domyślny' }}</code>
        </p>
      </div>
    </Transition>

    <div v-if="showOfflineIndicator" class="tv-offline-badge">
      <span class="tv-offline-dot" />
      Tryb offline (dane z pamięci)
    </div>
  </div>
</template>

<style scoped>
.tv-screen-root {
  position: fixed;
  top: 0;
  right: 0;
  bottom: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  margin: 0;
  padding: 0;
  border: 0;
  outline: 0;
  overflow: hidden;
  background-color: #120905;
}

.tv-empty-state {
  width: 100%;
  height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 40px;
  text-align: center;
  background: linear-gradient(180deg, #2a180f 0%, #120905 100%);
}

.tv-empty-kicker {
  font-size: 13px;
  text-transform: uppercase;
  letter-spacing: 0.3em;
  color: #e8c67f;
  font-weight: 600;
}

.tv-empty-title {
  margin-top: 16px;
  font-size: 32px;
  font-weight: 700;
  color: #fbf5e8;
}

.tv-empty-sub {
  margin-top: 12px;
  font-size: 16px;
  color: #c99e57;
}

.tv-empty-sub code {
  color: #fbf5e8;
}

.tv-offline-badge {
  position: fixed;
  right: 12px;
  bottom: 12px;
  z-index: 50;
  border-radius: 999px;
  background: rgba(0, 0, 0, 0.72);
  border: 1px solid rgba(251, 191, 36, 0.5);
  padding: 4px 12px;
  font-size: 12px;
  color: #fde68a;
  display: flex;
  align-items: center;
  gap: 8px;
}

.tv-offline-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #fbbf24;
}

.slide-fade-enter-active,
.slide-fade-leave-active {
  transition: opacity 0.6s ease;
}
.slide-fade-enter-from,
.slide-fade-leave-to {
  opacity: 0;
}
</style>
