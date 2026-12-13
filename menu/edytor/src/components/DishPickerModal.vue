<script setup>
import { computed, ref, watch } from 'vue'

const props = defineProps({
  open: { type: Boolean, default: false },
  dishes: { type: Array, default: () => [] },
  preferredCategory: { type: String, default: '' },
})

const emit = defineEmits(['close', 'select'])

const search = ref('')
const categoryFilter = ref('all')

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      search.value = ''
      categoryFilter.value = props.preferredCategory || 'all'
    }
  }
)

const filtered = computed(() => {
  const q = search.value.trim().toLowerCase()
  return props.dishes.filter((d) => {
    if (categoryFilter.value === 'wege' && !d.is_wege) return false
    if (
      categoryFilter.value !== 'all' &&
      categoryFilter.value !== 'wege' &&
      d.category !== categoryFilter.value &&
      d.category !== 'dowolne'
    ) {
      return false
    }
    if (!q) return true
    return (
      d.name.toLowerCase().includes(q) ||
      (d.subtitle || '').toLowerCase().includes(q)
    )
  })
})
</script>

<template>
  <div
    v-if="open"
    class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
    @click.self="emit('close')"
  >
    <div class="w-full sm:max-w-lg max-h-[85vh] bg-white rounded-t-2xl sm:rounded-2xl shadow-2xl flex flex-col overflow-hidden">
      <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3">
        <h3 class="font-bold text-slate-900">Wybierz danie z katalogu</h3>
        <button
          type="button"
          class="rounded-lg px-2.5 py-1 text-sm text-slate-500 hover:bg-slate-100 cursor-pointer"
          @click="emit('close')"
        >
          Zamknij
        </button>
      </div>

      <div class="p-4 border-b border-slate-100 space-y-3">
        <input
          v-model="search"
          type="search"
          placeholder="Szukaj po nazwie lub dodatkach..."
          class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900"
        />
        <div class="flex flex-wrap gap-1.5">
          <button
            v-for="tab in [
              { id: 'all', label: 'Wszystkie' },
              { id: 'danie_glowne', label: 'Dania główne' },
              { id: 'zupa', label: 'Zupy' },
              { id: 'wege', label: 'Wege' },
            ]"
            :key="tab.id"
            type="button"
            class="px-3 py-1 rounded-full text-xs font-medium cursor-pointer transition"
            :class="categoryFilter === tab.id ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
            @click="categoryFilter = tab.id"
          >
            {{ tab.label }}
          </button>
        </div>
      </div>

      <div class="flex-1 overflow-y-auto divide-y divide-slate-100">
        <button
          v-for="dish in filtered"
          :key="dish.id"
          type="button"
          class="w-full text-left px-5 py-3.5 hover:bg-amber-50/70 active:bg-amber-100/70 transition flex items-center justify-between gap-3 cursor-pointer"
          @click="emit('select', dish)"
        >
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              <span class="font-semibold text-sm text-slate-900 truncate">{{ dish.name }}</span>
              <span
                v-if="dish.is_wege"
                class="shrink-0 rounded-full bg-emerald-100 text-emerald-800 px-2 py-0.5 text-[11px] font-semibold"
              >
                Wege
              </span>
            </div>
            <p v-if="dish.subtitle" class="text-xs text-slate-500 truncate mt-0.5">
              {{ dish.subtitle }}
            </p>
          </div>
          <span class="shrink-0 font-bold text-sm text-slate-900 tabular-nums">
            {{ dish.default_price ? `${dish.default_price} zł` : '—' }}
          </span>
        </button>

        <div v-if="filtered.length === 0" class="p-8 text-center text-sm text-slate-500">
          Brak pasujących dań w katalogu.
        </div>
      </div>
    </div>
  </div>
</template>
