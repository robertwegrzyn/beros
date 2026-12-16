<script setup>
import { computed, onMounted, ref } from 'vue'
import { apiFetch } from '../api/client'
import { useAuth } from '../stores/auth'

const auth = useAuth()
const canEdit = computed(() => auth.canEdit.value)

const screens = ref([])
const slides = ref([])
const weatherSupported = ref(true)
const loading = ref(true)
const error = ref('')
const toast = ref('')

const selectedScreenId = ref(null)
const savingPlaylist = ref(false)
const slideToAdd = ref('')

// Formularz dodawania / edycji monitora + OSM
const showScreenModal = ref(false)
const screenForm = ref({
  id: null,
  code: '',
  name: '',
  description: '',
  location_name: '',
  latitude: null,
  longitude: null,
  weather_enabled: true,
  is_default: false,
  is_active: true,
  refresh_interval_sec: 15,
})
const savingScreen = ref(false)

// Wyszukiwarka OpenStreetMap
const osmQuery = ref('')
const osmResults = ref([])
const osmSearching = ref(false)
const osmError = ref('')
const weatherPreview = ref(null)

const selectedScreen = computed(() =>
  screens.value.find((s) => s.id === selectedScreenId.value) || null
)

const osmEmbedUrl = computed(() => {
  const lat = Number(screenForm.value.latitude)
  const lon = Number(screenForm.value.longitude)
  if (!Number.isFinite(lat) || !Number.isFinite(lon) || screenForm.value.latitude === null || screenForm.value.longitude === null) {
    return ''
  }
  const dLat = 0.006
  const dLon = 0.012
  const bbox = `${(lon - dLon).toFixed(6)},${(lat - dLat).toFixed(6)},${(lon + dLon).toFixed(6)},${(lat + dLat).toFixed(6)}`
  return `https://www.openstreetmap.org/export/embed.html?bbox=${encodeURIComponent(bbox)}&layer=mapnik&marker=${lat.toFixed(6)},${lon.toFixed(6)}`
})

function showToast(msg) {
  toast.value = msg
  window.setTimeout(() => {
    if (toast.value === msg) toast.value = ''
  }, 3000)
}

function slideTypeLabel(type) {
  switch (type) {
    case 'obiady_domowe': return 'Obiady domowe'
    case 'promocja': return 'Promocja'
    case 'plakat': return 'Plakat'
    default: return type
  }
}

function screenUrl(code) {
  return `${window.location.origin}/beros/menu/tv/${code}`
}

async function copyUrl(code) {
  try {
    await navigator.clipboard.writeText(screenUrl(code))
    showToast('Skopiowano adres ekranu TV')
  } catch {
    showToast(screenUrl(code))
  }
}

async function loadData() {
  loading.value = true
  error.value = ''
  try {
    const [scData, slData] = await Promise.all([
      apiFetch('/screens/index.php'),
      apiFetch('/slides/index.php'),
    ])
    screens.value = scData.screens || []
    weatherSupported.value = scData.weather_supported !== false
    slides.value = slData.slides || []
    if (screens.value.length > 0) {
      const stillExists = screens.value.some((s) => s.id === selectedScreenId.value)
      if (!stillExists) {
        selectedScreenId.value = screens.value[0].id
      }
    } else {
      selectedScreenId.value = null
    }
  } catch (err) {
    error.value = err.message || 'Nie udało się pobrać listy monitorów.'
  } finally {
    loading.value = false
  }
}

function openCreateScreen() {
  screenForm.value = {
    id: null,
    code: `ekran-${screens.value.length + 1}`,
    name: `Telewizor ${screens.value.length + 1}`,
    description: '',
    location_name: 'Rynek Główny, Kraków',
    latitude: 50.061947,
    longitude: 19.936856,
    weather_enabled: true,
    is_default: screens.value.length === 0,
    is_active: true,
    refresh_interval_sec: 15,
  }
  osmQuery.value = screenForm.value.location_name
  osmResults.value = []
  osmError.value = ''
  weatherPreview.value = null
  showScreenModal.value = true
  loadWeatherPreview(screenForm.value.latitude, screenForm.value.longitude)
}

function openEditScreen(sc) {
  screenForm.value = {
    id: sc.id,
    code: sc.code,
    name: sc.name,
    description: sc.description || '',
    location_name: sc.location_name || '',
    latitude: sc.latitude ?? null,
    longitude: sc.longitude ?? null,
    weather_enabled: sc.weather_enabled !== false,
    is_default: sc.is_default,
    is_active: sc.is_active,
    refresh_interval_sec: sc.refresh_interval_sec || 15,
  }
  osmQuery.value = sc.location_name || ''
  osmResults.value = []
  osmError.value = ''
  weatherPreview.value = null
  showScreenModal.value = true
  if (sc.latitude !== null && sc.longitude !== null) {
    loadWeatherPreview(sc.latitude, sc.longitude)
  }
}

async function searchOsm() {
  const q = osmQuery.value.trim()
  if (q.length < 2) {
    osmError.value = 'Wpisz co najmniej 2 znaki adresu (np. „Rynek Główny, Kraków”).'
    return
  }
  osmSearching.value = true
  osmError.value = ''
  osmResults.value = []
  try {
    const data = await apiFetch(`/geo/search.php?q=${encodeURIComponent(q)}`)
    osmResults.value = data.results || []
    if (osmResults.value.length === 0) {
      osmError.value = 'Nie znaleziono takiego adresu w OpenStreetMap.'
    }
  } catch (err) {
    osmError.value = err.message || 'Błąd wyszukiwania w OpenStreetMap.'
  } finally {
    osmSearching.value = false
  }
}

async function loadWeatherPreview(lat, lon) {
  if (lat === null || lon === null) {
    weatherPreview.value = null
    return
  }
  try {
    const data = await apiFetch(`/tv/weather.php?lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lon)}`)
    weatherPreview.value = data?.weather || null
  } catch {
    weatherPreview.value = null
  }
}

function selectOsmResult(item) {
  screenForm.value.location_name = item.short_name || item.display_name
  screenForm.value.latitude = item.lat
  screenForm.value.longitude = item.lon
  osmQuery.value = screenForm.value.location_name
  osmResults.value = []
  osmError.value = ''
  loadWeatherPreview(item.lat, item.lon)
}

function clearLocation() {
  screenForm.value.location_name = ''
  screenForm.value.latitude = null
  screenForm.value.longitude = null
  osmQuery.value = ''
  osmResults.value = []
  weatherPreview.value = null
}

async function submitScreenForm() {
  savingScreen.value = true
  error.value = ''
  try {
    const isEdit = screenForm.value.id !== null
    const res = await apiFetch('/screens/index.php', {
      method: isEdit ? 'PUT' : 'POST',
      body: JSON.stringify(screenForm.value),
    })
    showScreenModal.value = false
    await loadData()
    if (!isEdit && res?.id) {
      selectedScreenId.value = res.id
    }
    showToast(isEdit ? 'Zapisano ustawienia monitora' : 'Dodano nowy monitor TV')
  } catch (err) {
    error.value = err.message || 'Nie udało się zapisać monitora.'
  } finally {
    savingScreen.value = false
  }
}

async function deleteScreen(sc) {
  if (!window.confirm(`Usunąć monitor „${sc.name}” (${sc.code})?`)) return
  try {
    await apiFetch(`/screens/index.php?id=${sc.id}`, { method: 'DELETE' })
    await loadData()
    showToast('Usunięto monitor')
  } catch (err) {
    error.value = err.message || 'Nie udało się usunąć monitora.'
  }
}

function addSlideToPlaylist() {
  if (!selectedScreen.value || !slideToAdd.value) return
  const sl = slides.value.find((s) => s.id === Number(slideToAdd.value))
  if (!sl) return
  selectedScreen.value.playlist.push({
    id: null,
    slide_id: sl.id,
    slide_title: sl.title,
    slide_type: sl.type,
    slide_active: sl.is_active,
    duration_sec: sl.type === 'obiady_domowe' ? 25 : 12,
    is_enabled: true,
  })
  slideToAdd.value = ''
}

function movePlaylistItem(index, delta) {
  if (!selectedScreen.value) return
  const list = selectedScreen.value.playlist
  const target = index + delta
  if (target < 0 || target >= list.length) return
  const [item] = list.splice(index, 1)
  list.splice(target, 0, item)
}

function removePlaylistItem(index) {
  if (!selectedScreen.value) return
  selectedScreen.value.playlist.splice(index, 1)
}

async function savePlaylist() {
  if (!selectedScreen.value) return
  savingPlaylist.value = true
  error.value = ''
  try {
    await apiFetch('/screens/index.php', {
      method: 'PUT',
      body: JSON.stringify({
        id: selectedScreen.value.id,
        playlist: selectedScreen.value.playlist.map((item) => ({
          slide_id: item.slide_id,
          duration_sec: Number(item.duration_sec) || 20,
          is_enabled: Boolean(item.is_enabled),
        })),
      }),
    })
    await loadData()
    showToast('Zapisano playlistę — TV zaktualizuje się automatycznie')
  } catch (err) {
    error.value = err.message || 'Nie udało się zapisać playlisty.'
  } finally {
    savingPlaylist.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Ekrany TV i rotacja slajdów</h1>
        <p class="text-sm text-slate-500 mt-0.5">
          Zarządzaj monitorami w restauracji, ich lokalizacją pogodową (OSM) oraz playlistami slajdów.
        </p>
      </div>
      <button
        v-if="canEdit"
        type="button"
        class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition cursor-pointer"
        @click="openCreateScreen"
      >
        + Dodaj monitor TV
      </button>
    </div>

    <div
      v-if="!weatherSupported"
      class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-900"
    >
      Aby włączyć pogodę i lokalizację OSM dla monitorów, uruchom migrację SQL <code>database/003_screen_weather.sql</code> w phpMyAdmin.
    </div>

    <div v-if="toast" class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-900">
      {{ toast }}
    </div>
    <div v-if="error" class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
      {{ error }}
    </div>

    <div v-if="loading" class="py-12 text-center text-sm text-slate-500">
      Wczytywanie monitorów...
    </div>

    <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- Lista monitorów -->
      <div class="lg:col-span-5 space-y-3">
        <div
          v-for="sc in screens"
          :key="sc.id"
          class="rounded-2xl border p-4 transition cursor-pointer"
          :class="selectedScreenId === sc.id
            ? 'bg-white border-slate-900 shadow-sm ring-1 ring-slate-900'
            : 'bg-white border-slate-200 hover:border-slate-300'"
          @click="selectedScreenId = sc.id"
        >
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="flex items-center gap-2 flex-wrap">
                <h2 class="font-bold text-slate-900 truncate">{{ sc.name }}</h2>
                <span
                  v-if="sc.is_default"
                  class="rounded-full bg-amber-100 text-amber-900 px-2 py-0.5 text-[11px] font-semibold"
                >
                  Domyślny
                </span>
                <span
                  v-if="!sc.is_active"
                  class="rounded-full bg-red-100 text-red-800 px-2 py-0.5 text-[11px] font-semibold"
                >
                  Wyłączony
                </span>
              </div>
              <p class="text-xs font-mono text-slate-500 mt-1">/beros/menu/tv/{{ sc.code }}</p>
              <p v-if="sc.description" class="text-xs text-slate-600 mt-1">{{ sc.description }}</p>
              <p v-if="sc.weather_enabled && sc.location_name" class="text-xs text-sky-700 mt-1.5 flex items-center gap-1">
                <span>☀</span>
                <span class="truncate">Pogoda: {{ sc.location_name }}</span>
              </p>
            </div>
            <span class="shrink-0 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
              {{ sc.playlist.filter((p) => p.is_enabled).length }} aktyw.
            </span>
          </div>

          <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2" @click.stop>
            <a
              :href="`/beros/menu/tv/${sc.code}`"
              target="_blank"
              rel="noopener"
              class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800"
            >
              Otwórz TV ↗
            </a>
            <button
              type="button"
              class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
              @click="copyUrl(sc.code)"
            >
              Kopiuj link
            </button>
            <button
              v-if="canEdit"
              type="button"
              class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
              @click="openEditScreen(sc)"
            >
              Ustawienia / OSM
            </button>
            <button
              v-if="canEdit && screens.length > 1"
              type="button"
              class="ml-auto rounded-lg px-2.5 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50 cursor-pointer"
              @click="deleteScreen(sc)"
            >
              Usuń
            </button>
          </div>
        </div>

        <div v-if="screens.length === 0" class="rounded-2xl bg-white border border-slate-200 p-8 text-center text-sm text-slate-500">
          Brak monitorów. Dodaj pierwszy ekran TV.
        </div>
      </div>

      <!-- Playlista wybranego monitora -->
      <section v-if="selectedScreen" class="lg:col-span-7 rounded-2xl bg-white border border-slate-200 p-5 sm:p-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
          <div>
            <h2 class="text-lg font-bold text-slate-900">
              Playlista: {{ selectedScreen.name }}
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
              Odświeżanie konfiguracji na TV co {{ selectedScreen.refresh_interval_sec }} s.
              Gdy aktywny jest 1 slajd, wyświetla się stale bez przejść.
            </p>
          </div>
          <button
            v-if="canEdit"
            type="button"
            class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50 transition cursor-pointer"
            :disabled="savingPlaylist"
            @click="savePlaylist"
          >
            {{ savingPlaylist ? 'Zapisywanie...' : 'Zapisz playlistę' }}
          </button>
        </div>

        <div class="space-y-3">
          <div
            v-for="(item, idx) in selectedScreen.playlist"
            :key="`${item.slide_id}-${idx}`"
            class="rounded-xl border p-3.5 flex flex-col sm:flex-row sm:items-center gap-3 justify-between"
            :class="item.is_enabled ? 'border-slate-200 bg-slate-50/60' : 'border-slate-200 bg-slate-100/60 opacity-65'"
          >
            <div class="flex items-center gap-3 min-w-0">
              <div v-if="canEdit" class="flex flex-col gap-1">
                <button
                  type="button"
                  class="rounded border border-slate-300 bg-white px-2 py-0.5 text-xs hover:bg-slate-100 disabled:opacity-30 cursor-pointer"
                  :disabled="idx === 0"
                  @click="movePlaylistItem(idx, -1)"
                >
                  ↑
                </button>
                <button
                  type="button"
                  class="rounded border border-slate-300 bg-white px-2 py-0.5 text-xs hover:bg-slate-100 disabled:opacity-30 cursor-pointer"
                  :disabled="idx === selectedScreen.playlist.length - 1"
                  @click="movePlaylistItem(idx, 1)"
                >
                  ↓
                </button>
              </div>

              <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                  <span class="font-semibold text-sm text-slate-900 truncate">{{ item.slide_title }}</span>
                  <span class="rounded-full bg-amber-100/80 text-amber-900 px-2 py-0.5 text-[11px] font-medium">
                    {{ slideTypeLabel(item.slide_type) }}
                  </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                  Pozycja #{{ idx + 1 }} w rotacji
                </p>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
              <label class="flex items-center gap-1.5 text-xs text-slate-700">
                <span>Czas:</span>
                <input
                  v-model.number="item.duration_sec"
                  type="number"
                  min="3"
                  max="600"
                  :disabled="!canEdit"
                  class="w-16 rounded-lg border border-slate-300 bg-white px-2 py-1 text-sm font-semibold text-center"
                />
                <span>s</span>
              </label>

              <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 cursor-pointer">
                <input
                  v-model="item.is_enabled"
                  type="checkbox"
                  :disabled="!canEdit"
                  class="h-4 w-4 rounded accent-emerald-600"
                />
                <span>Aktywny</span>
              </label>

              <button
                v-if="canEdit"
                type="button"
                class="rounded-lg px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50 cursor-pointer"
                @click="removePlaylistItem(idx)"
              >
                Usuń
              </button>
            </div>
          </div>

          <div
            v-if="selectedScreen.playlist.length === 0"
            class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500"
          >
            Brak slajdów w playliście tego monitora. Dodaj slajd poniżej.
          </div>
        </div>

        <div v-if="canEdit" class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row gap-2.5">
          <select
            v-model="slideToAdd"
            class="flex-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm"
          >
            <option value="">Wybierz slajd do dodania...</option>
            <option v-for="sl in slides" :key="sl.id" :value="sl.id">
              {{ sl.title }} ({{ slideTypeLabel(sl.type) }})
            </option>
          </select>
          <button
            type="button"
            class="rounded-xl border border-slate-900 bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-40 cursor-pointer"
            :disabled="!slideToAdd"
            @click="addSlideToPlaylist"
          >
            + Dodaj do rotacji
          </button>
        </div>
      </section>
    </div>

    <!-- Modal dodawania/edycji monitora + OpenStreetMap -->
    <div
      v-if="showScreenModal"
      class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
      @click.self="showScreenModal = false"
    >
      <form
        class="w-full sm:max-w-lg max-h-[90vh] overflow-y-auto bg-white rounded-t-2xl sm:rounded-2xl shadow-2xl p-6 space-y-4"
        @submit.prevent="submitScreenForm"
      >
        <h3 class="text-lg font-bold text-slate-900">
          {{ screenForm.id ? 'Ustawienia monitora' : 'Nowy monitor TV' }}
        </h3>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Nazwa monitora</label>
            <input
              v-model="screenForm.name"
              type="text"
              required
              placeholder="np. Sala główna — TV 2"
              class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm"
            />
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Kod w adresie URL</label>
            <input
              v-model="screenForm.code"
              type="text"
              required
              placeholder="np. ekran-2"
              class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono"
            />
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Opis (opcjonalny)</label>
            <input
              v-model="screenForm.description"
              type="text"
              placeholder="np. Telewizor przy wejściu"
              class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm"
            />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Polling (sek.)</label>
            <input
              v-model.number="screenForm.refresh_interval_sec"
              type="number"
              min="5"
              max="300"
              class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
        </div>

        <!-- Sekcja lokalizacji OSM i pogody -->
        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
          <div class="flex items-center justify-between gap-2">
            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">
              Pogoda i lokalizacja (OpenStreetMap)
            </h4>
            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-800 cursor-pointer">
              <input v-model="screenForm.weather_enabled" type="checkbox" class="h-4 w-4 accent-emerald-600" />
              <span>Pokazuj pogodę</span>
            </label>
          </div>

          <div class="flex gap-2">
            <input
              v-model="osmQuery"
              type="text"
              placeholder="Wpisz adres lub miasto, np. Floriańska 10, Kraków"
              class="flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"
              @keydown.enter.prevent="searchOsm"
            />
            <button
              type="button"
              class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-50 shrink-0 cursor-pointer"
              :disabled="osmSearching"
              @click="searchOsm"
            >
              {{ osmSearching ? 'Szukam...' : 'Szukaj OSM' }}
            </button>
          </div>

          <p v-if="osmError" class="text-xs text-red-700">{{ osmError }}</p>

          <!-- Wyniki wyszukiwania OSM -->
          <div v-if="osmResults.length > 0" class="rounded-xl border border-slate-200 bg-white divide-y divide-slate-100 max-h-44 overflow-y-auto">
            <button
              v-for="(item, i) in osmResults"
              :key="i"
              type="button"
              class="w-full text-left px-3 py-2 hover:bg-amber-50 transition cursor-pointer"
              @click="selectOsmResult(item)"
            >
              <div class="text-xs font-semibold text-slate-900">{{ item.short_name }}</div>
              <div class="text-[11px] text-slate-500 truncate">{{ item.display_name }}</div>
            </button>
          </div>

          <!-- Wybrana lokalizacja + podgląd mapy OSM + aktualna pogoda -->
          <div v-if="screenForm.latitude !== null && screenForm.longitude !== null" class="space-y-2">
            <div class="flex items-center justify-between gap-2 text-xs">
              <div class="min-w-0">
                <span class="font-semibold text-slate-900">{{ screenForm.location_name || 'Wybrany punkt' }}</span>
                <span class="text-slate-500 ml-1.5 font-mono">
                  ({{ Number(screenForm.latitude).toFixed(4) }}, {{ Number(screenForm.longitude).toFixed(4) }})
                </span>
              </div>
              <button
                type="button"
                class="text-red-600 hover:underline shrink-0 cursor-pointer"
                @click="clearLocation"
              >
                Wyczyść
              </button>
            </div>

            <div v-if="weatherPreview" class="rounded-lg bg-white border border-slate-200 px-3 py-2 text-xs flex items-center justify-between">
              <span class="text-slate-600">Aktualnie z Open-Meteo:</span>
              <span class="font-bold text-slate-900">
                {{ weatherPreview.temp }}°C — {{ weatherPreview.label }}
              </span>
            </div>

            <div v-if="osmEmbedUrl" class="rounded-xl overflow-hidden border border-slate-300 h-40 bg-slate-200">
              <iframe
                :src="osmEmbedUrl"
                title="Mapa OpenStreetMap"
                class="w-full h-full border-0"
                loading="lazy"
              />
            </div>
          </div>
        </div>

        <div class="flex flex-col gap-2 pt-1">
          <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input v-model="screenForm.is_default" type="checkbox" class="h-4 w-4 accent-slate-900" />
            <span>Ekran domyślny (otwierany pod <code>/beros/menu/tv/</code>)</span>
          </label>
          <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input v-model="screenForm.is_active" type="checkbox" class="h-4 w-4 accent-emerald-600" />
            <span>Monitor aktywny</span>
          </label>
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
          <button
            type="button"
            class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
            @click="showScreenModal = false"
          >
            Anuluj
          </button>
          <button
            type="submit"
            class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
            :disabled="savingScreen"
          >
            {{ savingScreen ? 'Zapisywanie...' : 'Zapisz' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
