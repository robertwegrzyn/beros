<script setup>
import { computed, onMounted, ref } from 'vue'
import SlideStage from '@shared/slides/SlideStage.vue'
import DishPickerModal from '../components/DishPickerModal.vue'
import { apiFetch, apiUploadImage } from '../api/client'
import { useAuth } from '../stores/auth'

const auth = useAuth()
const canEdit = computed(() => auth.canEdit.value)

const slides = ref([])
const catalog = ref([])
const previewWeather = ref(null)
const selectedSlideId = ref(null)
const draft = ref(null)

const loading = ref(true)
const saving = ref(false)
const uploading = ref(false)
const error = ref('')
const toast = ref('')

const showHeaderSettings = ref(false)
const showPreview = ref(true)
const showNewModal = ref(false)
const newSlideTitle = ref('')
const newSlideType = ref('obiady_domowe')
const creating = ref(false)

// Stan modalu wyboru z katalogu
const pickerOpen = ref(false)
const pickerCategory = ref('')
const pickerCallback = ref(null)

function showToast(msg) {
  toast.value = msg
  window.setTimeout(() => {
    if (toast.value === msg) toast.value = ''
  }, 3000)
}

function typeLabel(type) {
  if (type === 'obiady_domowe') return 'Obiady domowe'
  if (type === 'promocja') return 'Promocja'
  if (type === 'plakat') return 'Plakat'
  return type
}

function defaultContentFor(type) {
  if (type === 'obiady_domowe') {
    return {
      kicker: 'Tradycyjna Kuchnia Krakowska',
      mainTitle: 'OBIADY DOMOWE',
      medallionLabel: 'Kram Krakowski',
      medallionSub: 'Świeżo gotowane',
      danieDnia: { name: '', subtitle: '', price: '', soldOut: false },
      dishes: [
        { id: 1, name: '', subtitle: '', price: '', isWege: false, soldOut: false },
        { id: 2, name: '', subtitle: '', price: '', isWege: false, soldOut: false },
        { id: 3, name: '', subtitle: '', price: '', isWege: false, soldOut: false },
        { id: 4, name: '', subtitle: '', price: '', isWege: true, soldOut: false },
      ],
      zupa: { name: '', subtitle: '', price: '', soldOut: false },
      zupaWege: { name: '', subtitle: '', price: '', soldOut: false },
    }
  }
  if (type === 'promocja') {
    return {
      kicker: 'Oferta Specjalna',
      badge: 'PROMOCJA DNIA',
      title: 'Zestaw obiadowy',
      subtitle: 'Zupa dnia + Danie dnia + Domowy kompot',
      details: 'Codziennie w godzinach 12:00 – 16:00',
      price: '44',
      oldPrice: '55',
      currency: 'zł',
      imageUrl: '',
      medallionLabel: 'Kram Krakowski',
      medallionSub: 'Poleca Szef Kuchni',
    }
  }
  return {
    imageUrl: '',
    fit: 'contain',
    bgColor: '#120905',
    caption: '',
  }
}

function normalizeSlide(raw) {
  const cloned = JSON.parse(JSON.stringify(raw))
  const defaults = defaultContentFor(cloned.type)
  cloned.content = { ...defaults, ...(cloned.content || {}) }
  if (cloned.type === 'obiady_domowe') {
    cloned.content.danieDnia = { ...defaults.danieDnia, ...(cloned.content.danieDnia || {}) }
    cloned.content.zupa = { ...defaults.zupa, ...(cloned.content.zupa || {}) }
    cloned.content.zupaWege = { ...defaults.zupaWege, ...(cloned.content.zupaWege || {}) }
    if (!Array.isArray(cloned.content.dishes)) {
      cloned.content.dishes = defaults.dishes
    } else {
      cloned.content.dishes = cloned.content.dishes.map((d, i) => ({
        id: d.id ?? i + 1,
        name: d.name || '',
        subtitle: d.subtitle || '',
        price: d.price || '',
        isWege: Boolean(d.isWege),
        soldOut: Boolean(d.soldOut),
      }))
    }
  }
  return cloned
}

function selectSlide(slide) {
  selectedSlideId.value = slide.id
  draft.value = normalizeSlide(slide)
  showHeaderSettings.value = false
}

async function loadData(keepSelected = true) {
  loading.value = true
  error.value = ''
  try {
    const [slData, catData, weatherData] = await Promise.all([
      apiFetch('/slides/index.php'),
      apiFetch('/dishes/index.php'),
      apiFetch('/tv/weather.php').catch(() => null),
    ])
    slides.value = slData.slides || []
    catalog.value = catData.dishes || []
    previewWeather.value = weatherData?.enabled ? weatherData.weather : null

    if (slides.value.length > 0) {
      const target = keepSelected
        ? slides.value.find((s) => s.id === selectedSlideId.value) || slides.value[0]
        : slides.value[0]
      selectSlide(target)
    } else {
      selectedSlideId.value = null
      draft.value = null
    }
  } catch (err) {
    error.value = err.message || 'Nie udało się wczytać slajdów.'
  } finally {
    loading.value = false
  }
}

async function saveSlide() {
  if (!draft.value || !canEdit.value) return
  saving.value = true
  error.value = ''
  try {
    await apiFetch('/slides/index.php', {
      method: 'PUT',
      body: JSON.stringify({
        id: draft.value.id,
        title: draft.value.title,
        type: draft.value.type,
        is_active: draft.value.is_active,
        content: draft.value.content,
      }),
    })
    await loadData(true)
    showToast('Zapisano slajd — zmiany pojawią się na TV automatycznie')
  } catch (err) {
    error.value = err.message || 'Nie udało się zapisać slajdu.'
  } finally {
    saving.value = false
  }
}

function openCreateModal() {
  newSlideTitle.value = ''
  newSlideType.value = 'obiady_domowe'
  showNewModal.value = true
}

async function createSlide() {
  if (!newSlideTitle.value.trim()) return
  creating.value = true
  error.value = ''
  try {
    const res = await apiFetch('/slides/index.php', {
      method: 'POST',
      body: JSON.stringify({
        title: newSlideTitle.value.trim(),
        type: newSlideType.value,
        is_active: true,
        content: defaultContentFor(newSlideType.value),
      }),
    })
    showNewModal.value = false
    selectedSlideId.value = res.id
    await loadData(true)
    showToast('Utworzono nowy slajd — możesz go przypisać do monitora w zakładce Ekrany TV')
  } catch (err) {
    error.value = err.message || 'Nie udało się utworzyć slajdu.'
  } finally {
    creating.value = false
  }
}

async function deleteSlide() {
  if (!draft.value || !canEdit.value) return
  if (!window.confirm(`Usunąć slajd „${draft.value.title}”? Zniknie też z playlist monitorów.`)) return
  try {
    await apiFetch(`/slides/index.php?id=${draft.value.id}`, { method: 'DELETE' })
    selectedSlideId.value = null
    await loadData(false)
    showToast('Usunięto slajd')
  } catch (err) {
    error.value = err.message || 'Nie udało się usunąć slajdu.'
  }
}

// Operacje na liście dań głównych w szablonie obiady_domowe
function addMainDish() {
  if (!draft.value || draft.value.content.dishes.length >= 6) return
  draft.value.content.dishes.push({
    id: Date.now(),
    name: '',
    subtitle: '',
    price: '',
    isWege: false,
    soldOut: false,
  })
}

function removeMainDish(idx) {
  if (!draft.value || draft.value.content.dishes.length <= 1) return
  draft.value.content.dishes.splice(idx, 1)
}

function moveMainDish(idx, delta) {
  if (!draft.value) return
  const list = draft.value.content.dishes
  const target = idx + delta
  if (target < 0 || target >= list.length) return
  const [item] = list.splice(idx, 1)
  list.splice(target, 0, item)
}

// Wybór z katalogu / Zapis do katalogu
function openPicker(category, onSelect) {
  pickerCategory.value = category
  pickerCallback.value = onSelect
  pickerOpen.value = true
}

function handlePickerSelect(dish) {
  if (typeof pickerCallback.value === 'function') {
    pickerCallback.value(dish)
  }
  pickerOpen.value = false
}

async function saveItemToCatalog(item, category, isWege = false) {
  if (!item?.name?.trim()) {
    error.value = 'Wpisz najpierw nazwę dania, zanim dodasz je do katalogu.'
    return
  }
  try {
    await apiFetch('/dishes/index.php', {
      method: 'POST',
      body: JSON.stringify({
        name: item.name.trim(),
        subtitle: (item.subtitle || '').trim(),
        default_price: (item.price || '').trim(),
        category,
        is_wege: Boolean(isWege),
      }),
    })
    const catData = await apiFetch('/dishes/index.php')
    catalog.value = catData.dishes || []
    showToast(`Dodano „${item.name.trim()}” do katalogu dań`)
  } catch (err) {
    error.value = err.message || 'Nie udało się zapisać w katalogu.'
  }
}

// Upload grafiki (dla promocji i plakatu)
async function handleImageUpload(event) {
  const file = event.target?.files?.[0]
  if (!file || !draft.value) return
  uploading.value = true
  error.value = ''
  try {
    const res = await apiUploadImage(file)
    draft.value.content.imageUrl = res.url
    showToast('Wgrano grafikę — kliknij „Zapisz slajd”, aby zatwierdzić')
  } catch (err) {
    error.value = err.message || 'Nie udało się wgrać grafiki.'
  } finally {
    uploading.value = false
    if (event.target) event.target.value = ''
  }
}

const previewSlideObj = computed(() => {
  if (!draft.value) return null
  return {
    type: draft.value.type,
    content: draft.value.content,
  }
})

onMounted(() => loadData(false))
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Slajdy i Menu</h1>
        <p class="text-sm text-slate-500 mt-0.5">
          Edytuj codzienne menu „Po krakosku”, promocje oraz plakaty z podglądem na żywo 4K.
        </p>
      </div>
      <button
        v-if="canEdit"
        type="button"
        class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer"
        @click="openCreateModal"
      >
        + Nowy slajd
      </button>
    </div>

    <div v-if="toast" class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-900">
      {{ toast }}
    </div>
    <div v-if="error" class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
      {{ error }}
    </div>

    <!-- Pasek wyboru slajdu -->
    <div v-if="!loading && slides.length > 0" class="flex gap-2 overflow-x-auto pb-1">
      <button
        v-for="sl in slides"
        :key="sl.id"
        type="button"
        class="shrink-0 rounded-xl border px-3.5 py-2 text-left transition cursor-pointer"
        :class="selectedSlideId === sl.id
          ? 'bg-slate-900 text-white border-slate-900'
          : 'bg-white text-slate-800 border-slate-200 hover:border-slate-300'"
        @click="selectSlide(sl)"
      >
        <div class="text-sm font-semibold">{{ sl.title }}</div>
        <div
          class="text-[11px]"
          :class="selectedSlideId === sl.id ? 'text-amber-300' : 'text-slate-500'"
        >
          {{ typeLabel(sl.type) }}
        </div>
      </button>
    </div>

    <div v-if="loading" class="py-12 text-center text-sm text-slate-500">
      Wczytywanie slajdów...
    </div>

    <div v-else-if="draft" class="space-y-5">
      <!-- Podgląd na żywo 4K (16:9) -->
      <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <span class="h-2.5 w-2.5 rounded-full bg-emerald-500" />
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-600">
              Podgląd na żywo (4K 16:9)
            </span>
          </div>
          <button
            type="button"
            class="text-xs font-medium text-slate-600 hover:text-slate-900 cursor-pointer"
            @click="showPreview = !showPreview"
          >
            {{ showPreview ? 'Ukryj podgląd' : 'Pokaż podgląd' }}
          </button>
        </div>

        <div v-if="showPreview" class="p-3 sm:p-4 bg-[#0d0603]">
          <div class="w-full aspect-video rounded-xl overflow-hidden shadow-lg">
            <SlideStage v-if="previewSlideObj" :slide="previewSlideObj" :weather="previewWeather" />
          </div>
        </div>
      </section>

      <!-- Pasek zapisu + nazwa slajdu -->
      <section class="rounded-2xl bg-white border border-slate-200 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-end gap-3 justify-between">
        <div class="flex-1">
          <label class="block text-xs font-semibold text-slate-600 mb-1">Nazwa robocza slajdu (widoczna w panelu)</label>
          <input
            v-model="draft.title"
            type="text"
            :disabled="!canEdit"
            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-semibold disabled:bg-slate-50"
          />
        </div>

        <div v-if="canEdit" class="flex flex-wrap items-center gap-2">
          <button
            type="button"
            class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50 cursor-pointer"
            :disabled="saving"
            @click="saveSlide"
          >
            {{ saving ? 'Zapisywanie...' : 'Zapisz slajd' }}
          </button>
          <button
            type="button"
            class="rounded-xl border border-red-200 px-3.5 py-2.5 text-sm font-medium text-red-700 hover:bg-red-50 cursor-pointer"
            @click="deleteSlide"
          >
            Usuń
          </button>
        </div>
      </section>

      <!-- ================================================================= -->
      <!-- EDYTOR: OBIADY DOMOWE ("PO KRAKOSKU")                             -->
      <!-- ================================================================= -->
      <template v-if="draft.type === 'obiady_domowe'">
        <!-- DANIE DNIA -->
        <section class="rounded-2xl bg-white border border-amber-300/80 p-4 sm:p-5 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-bold text-slate-900 flex items-center gap-2">
              <span class="rounded-md bg-[#7A1A20] text-[#FBF5E8] px-2 py-0.5 text-xs font-bold">DANIE DNIA</span>
            </h2>
            <div v-if="canEdit" class="flex flex-wrap items-center gap-2">
              <button
                type="button"
                class="rounded-lg bg-slate-100 hover:bg-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-800 cursor-pointer"
                @click="openPicker('danie_glowne', (d) => {
                  draft.content.danieDnia.name = d.name
                  draft.content.danieDnia.subtitle = d.subtitle || ''
                  if (d.default_price) draft.content.danieDnia.price = d.default_price
                })"
              >
                Z katalogu
              </button>
              <button
                type="button"
                class="rounded-lg border border-slate-300 hover:bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 cursor-pointer"
                @click="saveItemToCatalog(draft.content.danieDnia, 'danie_glowne', false)"
              >
                + Katalog
              </button>
              <label class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-semibold cursor-pointer" :class="draft.content.danieDnia.soldOut ? 'bg-red-50 border-red-300 text-red-800' : 'bg-white border-slate-300 text-slate-700'">
                <input v-model="draft.content.danieDnia.soldOut" type="checkbox" class="accent-red-700" />
                Wyprzedane
              </label>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-6">
              <label class="block text-[11px] font-semibold text-slate-500 mb-1">Nazwa dania</label>
              <input v-model="draft.content.danieDnia.name" type="text" :disabled="!canEdit" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50" />
            </div>
            <div class="sm:col-span-4">
              <label class="block text-[11px] font-semibold text-slate-500 mb-1">Dodatki / opis</label>
              <input v-model="draft.content.danieDnia.subtitle" type="text" :disabled="!canEdit" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50" />
            </div>
            <div class="sm:col-span-2">
              <label class="block text-[11px] font-semibold text-slate-500 mb-1">Cena (zł)</label>
              <input v-model="draft.content.danieDnia.price" type="text" :disabled="!canEdit" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-bold text-center disabled:bg-slate-50" />
            </div>
          </div>
        </section>

        <!-- DANIA GŁÓWNE (1–6) -->
        <section class="rounded-2xl bg-white border border-slate-200 p-4 sm:p-5 space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h2 class="font-bold text-slate-900">Dania główne ({{ draft.content.dishes.length }}/6)</h2>
              <p class="text-xs text-slate-500">Optymalnie 4 pozycje jak w prototypie; przy 5–6 rozmiar tekstu dopasuje się automatycznie.</p>
            </div>
            <button
              v-if="canEdit && draft.content.dishes.length < 6"
              type="button"
              class="rounded-xl border border-slate-900 px-3 py-1.5 text-xs font-semibold text-slate-900 hover:bg-slate-900 hover:text-white transition cursor-pointer"
              @click="addMainDish"
            >
              + Dodaj danie
            </button>
          </div>

          <div
            v-for="(dish, idx) in draft.content.dishes"
            :key="dish.id ?? idx"
            class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5 space-y-3"
          >
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <span class="font-bold text-sm text-[#7A1A20]">Pozycja {{ idx + 1 }}.</span>
                <div v-if="canEdit" class="flex gap-1">
                  <button type="button" class="rounded border border-slate-300 bg-white px-2 py-0.5 text-xs disabled:opacity-30 cursor-pointer" :disabled="idx === 0" @click="moveMainDish(idx, -1)">↑</button>
                  <button type="button" class="rounded border border-slate-300 bg-white px-2 py-0.5 text-xs disabled:opacity-30 cursor-pointer" :disabled="idx === draft.content.dishes.length - 1" @click="moveMainDish(idx, 1)">↓</button>
                </div>
              </div>

              <div v-if="canEdit" class="flex flex-wrap items-center gap-2">
                <button
                  type="button"
                  class="rounded-lg bg-white border border-slate-300 hover:bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-800 cursor-pointer"
                  @click="openPicker('danie_glowne', (d) => {
                    dish.name = d.name
                    dish.subtitle = d.subtitle || ''
                    if (d.default_price) dish.price = d.default_price
                    dish.isWege = Boolean(d.is_wege)
                  })"
                >
                  Z katalogu
                </button>
                <button
                  type="button"
                  class="rounded-lg bg-white border border-slate-300 hover:bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700 cursor-pointer"
                  @click="saveItemToCatalog(dish, 'danie_glowne', dish.isWege)"
                >
                  + Katalog
                </button>
                <label class="inline-flex items-center gap-1 rounded-lg border px-2 py-1 text-xs font-semibold cursor-pointer" :class="dish.isWege ? 'bg-emerald-50 border-emerald-300 text-emerald-800' : 'bg-white border-slate-300 text-slate-700'">
                  <input v-model="dish.isWege" type="checkbox" class="accent-emerald-700" />
                  Wege
                </label>
                <label class="inline-flex items-center gap-1 rounded-lg border px-2 py-1 text-xs font-semibold cursor-pointer" :class="dish.soldOut ? 'bg-red-50 border-red-300 text-red-800' : 'bg-white border-slate-300 text-slate-700'">
                  <input v-model="dish.soldOut" type="checkbox" class="accent-red-700" />
                  Wyprzedane
                </label>
                <button
                  v-if="draft.content.dishes.length > 1"
                  type="button"
                  class="rounded-lg px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50 cursor-pointer"
                  @click="removeMainDish(idx)"
                >
                  Usuń
                </button>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
              <div class="sm:col-span-6">
                <input v-model="dish.name" type="text" placeholder="Nazwa dania" :disabled="!canEdit" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm disabled:bg-slate-100" />
              </div>
              <div class="sm:col-span-4">
                <input v-model="dish.subtitle" type="text" placeholder="Dodatki / opis" :disabled="!canEdit" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm disabled:bg-slate-100" />
              </div>
              <div class="sm:col-span-2">
                <input v-model="dish.price" type="text" placeholder="Cena" :disabled="!canEdit" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-bold text-center disabled:bg-slate-100" />
              </div>
            </div>
          </div>
        </section>

        <!-- ZUPY -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <section class="rounded-2xl bg-white border border-slate-200 p-4 sm:p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h2 class="font-bold text-slate-900">Zupa</h2>
              <div v-if="canEdit" class="flex flex-wrap items-center gap-1.5">
                <button
                  type="button"
                  class="rounded-lg bg-slate-100 hover:bg-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-800 cursor-pointer"
                  @click="openPicker('zupa', (d) => {
                    draft.content.zupa.name = d.name
                    draft.content.zupa.subtitle = d.subtitle || ''
                    if (d.default_price) draft.content.zupa.price = d.default_price
                  })"
                >
                  Z katalogu
                </button>
                <button
                  type="button"
                  class="rounded-lg border border-slate-300 px-2 py-1 text-xs font-medium text-slate-700 cursor-pointer"
                  @click="saveItemToCatalog(draft.content.zupa, 'zupa', false)"
                >
                  + Katalog
                </button>
                <label class="inline-flex items-center gap-1 rounded-lg border px-2 py-1 text-xs font-semibold cursor-pointer" :class="draft.content.zupa.soldOut ? 'bg-red-50 border-red-300 text-red-800' : 'bg-white border-slate-300 text-slate-700'">
                  <input v-model="draft.content.zupa.soldOut" type="checkbox" class="accent-red-700" />
                  Brak
                </label>
              </div>
            </div>

            <input v-model="draft.content.zupa.name" type="text" placeholder="Nazwa zupy" :disabled="!canEdit" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50" />
            <div class="grid grid-cols-4 gap-2">
              <input v-model="draft.content.zupa.subtitle" type="text" placeholder="Dodatki" :disabled="!canEdit" class="col-span-3 rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50" />
              <input v-model="draft.content.zupa.price" type="text" placeholder="Cena" :disabled="!canEdit" class="col-span-1 rounded-xl border border-slate-300 px-3 py-2 text-sm font-bold text-center disabled:bg-slate-50" />
            </div>
          </section>

          <section class="rounded-2xl bg-white border border-emerald-200 p-4 sm:p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h2 class="font-bold text-emerald-900">Zupa Wege</h2>
              <div v-if="canEdit" class="flex flex-wrap items-center gap-1.5">
                <button
                  type="button"
                  class="rounded-lg bg-emerald-50 hover:bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-900 cursor-pointer"
                  @click="openPicker('zupa', (d) => {
                    draft.content.zupaWege.name = d.name
                    draft.content.zupaWege.subtitle = d.subtitle || ''
                    if (d.default_price) draft.content.zupaWege.price = d.default_price
                  })"
                >
                  Z katalogu
                </button>
                <button
                  type="button"
                  class="rounded-lg border border-slate-300 px-2 py-1 text-xs font-medium text-slate-700 cursor-pointer"
                  @click="saveItemToCatalog(draft.content.zupaWege, 'zupa', true)"
                >
                  + Katalog
                </button>
                <label class="inline-flex items-center gap-1 rounded-lg border px-2 py-1 text-xs font-semibold cursor-pointer" :class="draft.content.zupaWege.soldOut ? 'bg-red-50 border-red-300 text-red-800' : 'bg-white border-slate-300 text-slate-700'">
                  <input v-model="draft.content.zupaWege.soldOut" type="checkbox" class="accent-red-700" />
                  Brak
                </label>
              </div>
            </div>

            <input v-model="draft.content.zupaWege.name" type="text" placeholder="Nazwa zupy wege" :disabled="!canEdit" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50" />
            <div class="grid grid-cols-4 gap-2">
              <input v-model="draft.content.zupaWege.subtitle" type="text" placeholder="Dodatki" :disabled="!canEdit" class="col-span-3 rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50" />
              <input v-model="draft.content.zupaWege.price" type="text" placeholder="Cena" :disabled="!canEdit" class="col-span-1 rounded-xl border border-slate-300 px-3 py-2 text-sm font-bold text-center disabled:bg-slate-50" />
            </div>
          </section>
        </div>

        <!-- OPCJONALNE USTAWIENIA NAGŁÓWKA -->
        <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
          <button
            type="button"
            class="w-full px-5 py-3.5 text-left text-sm font-semibold text-slate-700 flex items-center justify-between hover:bg-slate-50 cursor-pointer"
            @click="showHeaderSettings = !showHeaderSettings"
          >
            <span>Ustawienia nagłówka i medalionu (opcjonalne)</span>
            <span>{{ showHeaderSettings ? '▲' : '▼' }}</span>
          </button>
          <div v-if="showHeaderSettings" class="p-5 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1">Główny szyld</label>
              <input v-model="draft.content.mainTitle" type="text" :disabled="!canEdit" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1">Nadtytuł szyldu</label>
              <input v-model="draft.content.kicker" type="text" :disabled="!canEdit" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1">Medalion — górny napis</label>
              <input v-model="draft.content.medallionLabel" type="text" :disabled="!canEdit" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1">Medalion — dolny napis</label>
              <input v-model="draft.content.medallionSub" type="text" :disabled="!canEdit" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
            </div>
          </div>
        </section>
      </template>

      <!-- ================================================================= -->
      <!-- EDYTOR: PROMOCJA W STYLU "PO KRAKOSKU"                            -->
      <!-- ================================================================= -->
      <section v-else-if="draft.type === 'promocja'" class="rounded-2xl bg-white border border-slate-200 p-5 space-y-4">
        <h2 class="font-bold text-slate-900">Treść slajdu promocyjnego</h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Etykieta / szyld</label>
            <input v-model="draft.content.badge" type="text" :disabled="!canEdit" placeholder="np. PROMOCJA DNIA" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Nadtytuł</label>
            <input v-model="draft.content.kicker" type="text" :disabled="!canEdit" placeholder="np. Oferta Specjalna" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-600 mb-1">Tytuł oferty</label>
          <input v-model="draft.content.title" type="text" :disabled="!canEdit" placeholder="np. Zestaw obiadowy po krakosku" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-600 mb-1">Opis oferty</label>
          <input v-model="draft.content.subtitle" type="text" :disabled="!canEdit" placeholder="np. Zupa dnia + Danie dnia + Kompot domowy" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-600 mb-1">Dodatkowa informacja (np. godziny / dni)</label>
          <input v-model="draft.content.details" type="text" :disabled="!canEdit" placeholder="np. Codziennie 12:00 – 16:00" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
        </div>

        <div class="grid grid-cols-3 gap-3">
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Cena promocyjna</label>
            <input v-model="draft.content.price" type="text" :disabled="!canEdit" placeholder="44" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-bold" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Stara cena (opcj.)</label>
            <input v-model="draft.content.oldPrice" type="text" :disabled="!canEdit" placeholder="55" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Waluta</label>
            <input v-model="draft.content.currency" type="text" :disabled="!canEdit" placeholder="zł" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
          </div>
        </div>

        <div class="pt-3 border-t border-slate-100 space-y-2">
          <label class="block text-xs font-semibold text-slate-600">Opcjonalne zdjęcie (JPG / PNG / WebP, max 10 MB)</label>
          <div v-if="canEdit" class="flex flex-wrap items-center gap-3">
            <label class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 cursor-pointer">
              {{ uploading ? 'Wgrywanie...' : 'Wgraj zdjęcie z urządzenia' }}
              <input type="file" accept="image/jpeg,image/png,image/webp" class="hidden" :disabled="uploading" @change="handleImageUpload" />
            </label>
            <button
              v-if="draft.content.imageUrl"
              type="button"
              class="rounded-xl border border-red-200 px-3 py-2 text-xs font-medium text-red-700 hover:bg-red-50 cursor-pointer"
              @click="draft.content.imageUrl = ''"
            >
              Usuń zdjęcie
            </button>
          </div>
        </div>
      </section>

      <!-- ================================================================= -->
      <!-- EDYTOR: PLAKAT PEŁNOEKRANOWY                                      -->
      <!-- ================================================================= -->
      <section v-else-if="draft.type === 'plakat'" class="rounded-2xl bg-white border border-slate-200 p-5 space-y-4">
        <h2 class="font-bold text-slate-900">Plakat pełnoekranowy (grafika)</h2>

        <div v-if="canEdit" class="flex flex-wrap items-center gap-3">
          <label class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">
            {{ uploading ? 'Wgrywanie grafiki...' : 'Wybierz obrazek (JPG / PNG / WebP)' }}
            <input type="file" accept="image/jpeg,image/png,image/webp" class="hidden" :disabled="uploading" @change="handleImageUpload" />
          </label>
          <button
            v-if="draft.content.imageUrl"
            type="button"
            class="rounded-xl border border-red-200 px-3.5 py-2 text-xs font-medium text-red-700 hover:bg-red-50 cursor-pointer"
            @click="draft.content.imageUrl = ''"
          >
            Usuń obrazek
          </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Dopasowanie na ekranie 16:9</label>
            <select v-model="draft.content.fit" :disabled="!canEdit" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
              <option value="contain">Pokaż cały plakat (bez przycinania)</option>
              <option value="cover">Wypełnij cały ekran (może przyciąć brzegi)</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Kolor tła wokół plakatu</label>
            <div class="flex items-center gap-2">
              <input v-model="draft.content.bgColor" type="color" :disabled="!canEdit" class="h-10 w-14 rounded-lg border border-slate-300 p-1" />
              <input v-model="draft.content.bgColor" type="text" :disabled="!canEdit" class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono" />
            </div>
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-600 mb-1">Opcjonalny podpis na dole ekranu</label>
          <input v-model="draft.content.caption" type="text" :disabled="!canEdit" placeholder="Zostaw puste, jeśli plakat ma własne napisy" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
        </div>
      </section>

      <!-- Dolny przycisk zapisu wygodny na telefonie -->
      <div v-if="canEdit" class="flex justify-end">
        <button
          type="button"
          class="w-full sm:w-auto rounded-xl bg-emerald-600 px-6 py-3 text-sm font-bold text-white hover:bg-emerald-700 disabled:opacity-50 shadow-sm cursor-pointer"
          :disabled="saving"
          @click="saveSlide"
        >
          {{ saving ? 'Zapisywanie...' : 'Zapisz zmiany na TV' }}
        </button>
      </div>
    </div>

    <div v-else class="rounded-2xl bg-white border border-slate-200 p-10 text-center text-sm text-slate-500">
      Brak slajdów. Kliknij „+ Nowy slajd”, aby utworzyć pierwszy widok.
    </div>

    <!-- Modal nowego slajdu -->
    <div
      v-if="showNewModal"
      class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
      @click.self="showNewModal = false"
    >
      <form
        class="w-full sm:max-w-md bg-white rounded-t-2xl sm:rounded-2xl shadow-2xl p-6 space-y-4"
        @submit.prevent="createSlide"
      >
        <h3 class="text-lg font-bold text-slate-900">Nowy slajd</h3>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Nazwa slajdu</label>
          <input
            v-model="newSlideTitle"
            type="text"
            required
            placeholder="np. Menu weekendowe / Promocja pierogi"
            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
          />
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Typ szablonu</label>
          <div class="space-y-2">
            <label class="flex items-start gap-2.5 rounded-xl border p-3 cursor-pointer" :class="newSlideType === 'obiady_domowe' ? 'border-slate-900 bg-slate-50' : 'border-slate-200'">
              <input v-model="newSlideType" type="radio" value="obiady_domowe" class="mt-0.5 accent-slate-900" />
              <div>
                <div class="text-sm font-semibold text-slate-900">Obiady domowe (Po krakosku 4K)</div>
                <div class="text-xs text-slate-500">Danie dnia + 1–6 dań głównych + Zupa + Zupa Wege</div>
              </div>
            </label>
            <label class="flex items-start gap-2.5 rounded-xl border p-3 cursor-pointer" :class="newSlideType === 'promocja' ? 'border-slate-900 bg-slate-50' : 'border-slate-200'">
              <input v-model="newSlideType" type="radio" value="promocja" class="mt-0.5 accent-slate-900" />
              <div>
                <div class="text-sm font-semibold text-slate-900">Promocja w stylu „Po krakosku”</div>
                <div class="text-xs text-slate-500">Tytuł, opis, cena promocyjna, przekreślona stara cena + opcj. zdjęcie</div>
              </div>
            </label>
            <label class="flex items-start gap-2.5 rounded-xl border p-3 cursor-pointer" :class="newSlideType === 'plakat' ? 'border-slate-900 bg-slate-50' : 'border-slate-200'">
              <input v-model="newSlideType" type="radio" value="plakat" class="mt-0.5 accent-slate-900" />
              <div>
                <div class="text-sm font-semibold text-slate-900">Plakat graficzny (pełny ekran)</div>
                <div class="text-xs text-slate-500">Gotowa grafika JPG / PNG / WebP wgrana z telefonu lub komputera</div>
              </div>
            </label>
          </div>
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
          <button
            type="button"
            class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
            @click="showNewModal = false"
          >
            Anuluj
          </button>
          <button
            type="submit"
            class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
            :disabled="creating"
          >
            {{ creating ? 'Tworzenie...' : 'Utwórz slajd' }}
          </button>
        </div>
      </form>
    </div>

    <DishPickerModal
      :open="pickerOpen"
      :dishes="catalog"
      :preferred-category="pickerCategory"
      @close="pickerOpen = false"
      @select="handlePickerSelect"
    />
  </div>
</template>
