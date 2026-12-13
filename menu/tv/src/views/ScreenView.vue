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
  <div class="w-screen h-screen overflow-hidden relative bg-[#120905]">
    <Transition name="slide-fade" mode="out-in">
      <SlideStage
        v-if="activeSlide"
        :key="`${activeSlide.playlist_item_id}-${activeSlide.id}`"
        :slide="activeSlide"
      />

      <div
        v-else
        key="empty"
        class="w-full h-full flex flex-col items-center justify-center p-10 text-center bg-gradient-to-b from-[#2a180f] to-[#120905]"
      >
        <p class="text-xs uppercase tracking-[0.3em] text-[#e8c67f] font-semibold">
          Po krakosku — System TV
        </p>
        <h1 class="mt-4 text-3xl sm:text-4xl font-bold text-[#fbf5e8]">
          {{ loading ? 'Wczytywanie menu...' : (errorText || 'Brak aktywnych slajdów dla tego ekranu') }}
        </h1>
        <p class="mt-3 text-base text-[#c99e57]">
          Monitor: <code class="text-[#fbf5e8]">{{ screenCode || 'domyślny' }}</code>
        </p>
      </div>
    </Transition>

    <div
      v-if="showOfflineIndicator"
      class="fixed bottom-3 right-3 z-50 rounded-full bg-black/70 border border-amber-400/50 px-3 py-1 text-xs text-amber-200 flex items-center gap-2"
    >
      <span class="h-2 w-2 rounded-full bg-amber-400 animate-pulse" />
      Tryb offline (dane z pamięci)
    </div>
  </div>
</template>

<style scoped>
.slide-fade-enter-active,
.slide-fade-leave-active {
  transition: opacity 0.6s ease;
}
.slide-fade-enter-from,
.slide-fade-leave-to {
  opacity: 0;
}
</style>
