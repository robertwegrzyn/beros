<script setup>
import { computed, onMounted, ref } from 'vue'
import { apiFetch } from '../api/client'
import { useAuth } from '../stores/auth'

const auth = useAuth()
const canEdit = computed(() => auth.canEdit.value)

const dishes = ref([])
const loading = ref(true)
const error = ref('')
const toast = ref('')

const search = ref('')
const filter = ref('all')

const showModal = ref(false)
const saving = ref(false)
const form = ref({
  id: null,
  name: '',
  subtitle: '',
  default_price: '',
  category: 'danie_glowne',
  is_wege: false,
})

function showToast(msg) {
  toast.value = msg
  window.setTimeout(() => {
    if (toast.value === msg) toast.value = ''
  }, 3000)
}

function categoryLabel(cat) {
  if (cat === 'zupa') return 'Zupa'
  if (cat === 'dowolne') return 'Dowolne'
  return 'Danie główne'
}

const filtered = computed(() => {
  const q = search.value.trim().toLowerCase()
  return dishes.value.filter((d) => {
    if (filter.value === 'wege' && !d.is_wege) return false
    if (filter.value !== 'all' && filter.value !== 'wege' && d.category !== filter.value) return false
    if (!q) return true
    return d.name.toLowerCase().includes(q) || (d.subtitle || '').toLowerCase().includes(q)
  })
})

async function loadDishes() {
  loading.value = true
  error.value = ''
  try {
    const data = await apiFetch('/dishes/index.php')
    dishes.value = data.dishes || []
  } catch (err) {
    error.value = err.message || 'Nie udało się pobrać katalogu dań.'
  } finally {
    loading.value = false
  }
}

function openCreate() {
  form.value = {
    id: null,
    name: '',
    subtitle: '',
    default_price: '',
    category: 'danie_glowne',
    is_wege: false,
  }
  showModal.value = true
}

function openEdit(d) {
  form.value = {
    id: d.id,
    name: d.name,
    subtitle: d.subtitle || '',
    default_price: d.default_price || '',
    category: d.category || 'danie_glowne',
    is_wege: Boolean(d.is_wege),
  }
  showModal.value = true
}

async function submitForm() {
  saving.value = true
  error.value = ''
  try {
    const isEdit = form.value.id !== null
    await apiFetch('/dishes/index.php', {
      method: isEdit ? 'PUT' : 'POST',
      body: JSON.stringify(form.value),
    })
    showModal.value = false
    await loadDishes()
    showToast(isEdit ? 'Zaktualizowano danie w katalogu' : 'Dodano danie do katalogu')
  } catch (err) {
    error.value = err.message || 'Nie udało się zapisać dania.'
  } finally {
    saving.value = false
  }
}

async function deleteDish(d) {
  if (!window.confirm(`Usunąć „${d.name}” z katalogu dań?`)) return
  try {
    await apiFetch(`/dishes/index.php?id=${d.id}`, { method: 'DELETE' })
    await loadDishes()
    showToast('Usunięto danie z katalogu')
  } catch (err) {
    error.value = err.message || 'Nie udało się usunąć dania.'
  }
}

onMounted(loadDishes)
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Katalog zapisanych dań</h1>
        <p class="text-sm text-slate-500 mt-0.5">
          Zapisane dania i zupy możesz wybierać jednym kliknięciem podczas układania dziennego menu.
        </p>
      </div>
      <button
        v-if="canEdit"
        type="button"
        class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer"
        @click="openCreate"
      >
        + Dodaj danie
      </button>
    </div>

    <div v-if="toast" class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-900">
      {{ toast }}
    </div>
    <div v-if="error" class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
      {{ error }}
    </div>

    <div class="rounded-2xl bg-white border border-slate-200 p-4 space-y-3">
      <input
        v-model="search"
        type="search"
        placeholder="Szukaj dania po nazwie lub dodatkach..."
        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900"
      />
      <div class="flex flex-wrap gap-1.5">
        <button
          v-for="tab in [
            { id: 'all', label: 'Wszystkie' },
            { id: 'danie_glowne', label: 'Dania główne' },
            { id: 'zupa', label: 'Zupy' },
            { id: 'dowolne', label: 'Dowolne' },
            { id: 'wege', label: 'Wege' },
          ]"
          :key="tab.id"
          type="button"
          class="px-3 py-1 rounded-full text-xs font-medium cursor-pointer"
          :class="filter === tab.id ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
          @click="filter = tab.id"
        >
          {{ tab.label }}
        </button>
      </div>
    </div>

    <div v-if="loading" class="py-12 text-center text-sm text-slate-500">
      Wczytywanie katalogu...
    </div>

    <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-3">
      <article
        v-for="d in filtered"
        :key="d.id"
        class="rounded-2xl bg-white border border-slate-200 p-4 flex flex-col justify-between gap-3"
      >
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <h2 class="font-bold text-slate-900 text-sm sm:text-base">{{ d.name }}</h2>
              <span
                v-if="d.is_wege"
                class="rounded-full bg-emerald-100 text-emerald-800 px-2 py-0.5 text-[11px] font-semibold"
              >
                Wege
              </span>
            </div>
            <p v-if="d.subtitle" class="text-xs text-slate-600 mt-1">{{ d.subtitle }}</p>
            <p class="text-[11px] text-slate-400 mt-1.5">{{ categoryLabel(d.category) }}</p>
          </div>
          <span class="shrink-0 font-extrabold text-base text-slate-900 tabular-nums">
            {{ d.default_price ? `${d.default_price} zł` : '—' }}
          </span>
        </div>

        <div v-if="canEdit" class="flex justify-end gap-2 pt-2 border-t border-slate-100">
          <button
            type="button"
            class="rounded-lg border border-slate-300 px-3 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
            @click="openEdit(d)"
          >
            Edytuj
          </button>
          <button
            type="button"
            class="rounded-lg px-2.5 py-1 text-xs font-medium text-red-600 hover:bg-red-50 cursor-pointer"
            @click="deleteDish(d)"
          >
            Usuń
          </button>
        </div>
      </article>

      <div
        v-if="filtered.length === 0"
        class="md:col-span-2 rounded-2xl bg-white border border-slate-200 p-8 text-center text-sm text-slate-500"
      >
        Brak dań spełniających kryteria wyszukiwania.
      </div>
    </div>

    <div
      v-if="showModal"
      class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
      @click.self="showModal = false"
    >
      <form
        class="w-full sm:max-w-md bg-white rounded-t-2xl sm:rounded-2xl shadow-2xl p-6 space-y-4"
        @submit.prevent="submitForm"
      >
        <h3 class="text-lg font-bold text-slate-900">
          {{ form.id ? 'Edytuj danie w katalogu' : 'Nowe danie w katalogu' }}
        </h3>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Nazwa dania</label>
          <input
            v-model="form.name"
            type="text"
            required
            placeholder="np. Kotlet schabowy z kością"
            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
          />
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Dodatki / opis</label>
          <input
            v-model="form.subtitle"
            type="text"
            placeholder="np. Ziemniaki z koperkiem, surówka"
            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
          />
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Domyślna cena (zł)</label>
            <input
              v-model="form.default_price"
              type="text"
              placeholder="np. 34"
              class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
            />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Kategoria</label>
            <select
              v-model="form.category"
              class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm"
            >
              <option value="danie_glowne">Danie główne</option>
              <option value="zupa">Zupa</option>
              <option value="dowolne">Dowolne</option>
            </select>
          </div>
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
          <input v-model="form.is_wege" type="checkbox" class="h-4 w-4 accent-emerald-600" />
          <span>Oznacz jako <strong>Wege</strong></span>
        </label>

        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
          <button
            type="button"
            class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
            @click="showModal = false"
          >
            Anuluj
          </button>
          <button
            type="submit"
            class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
            :disabled="saving"
          >
            {{ saving ? 'Zapisywanie...' : 'Zapisz' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
