<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'

const props = defineProps({
  screenCode: {
    type: String,
    default: '',
  },
})

const displayCode = computed(() => props.screenCode || 'domyslny')
const now = ref(new Date())
const apiStatus = ref('sprawdzanie...')
const apiOnline = ref(false)
const lastSync = ref(null)

let clockTimer = null
let pollTimer = null

const formattedTime = computed(() =>
  now.value.toLocaleTimeString('pl-PL', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
)

const formattedDate = computed(() =>
  now.value.toLocaleDateString('pl-PL', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
)

async function checkApi() {
  try {
    const res = await fetch('/beros/menu/api/health.php', { cache: 'no-store' })
    if (!res.ok) throw new Error(`HTTP ${res.status}`)
    const data = await res.json()
    apiOnline.value = data.status === 'ok' && data.db?.connected === true
    apiStatus.value = apiOnline.value ? 'Połączono z API i bazą' : 'API działa (sprawdź bazę)'
    lastSync.value = new Date().toLocaleTimeString('pl-PL')
  } catch {
    apiOnline.value = false
    apiStatus.value = 'Tryb offline — ponawianie...'
  }
}

onMounted(() => {
  clockTimer = window.setInterval(() => {
    now.value = new Date()
  }, 1000)

  checkApi()
  pollTimer = window.setInterval(checkApi, 30000)
})

onUnmounted(() => {
  if (clockTimer) clearInterval(clockTimer)
  if (pollTimer) clearInterval(pollTimer)
})
</script>

<template>
  <main class="min-h-screen w-screen flex flex-col justify-between p-10 bg-gradient-to-br from-slate-950 via-slate-900 to-slate-950 text-white select-none">
    <header class="flex items-center justify-between border-b border-white/10 pb-6">
      <div>
        <p class="text-xs uppercase tracking-[0.25em] text-amber-400 font-semibold">Beros Digital Menu</p>
        <h1 class="text-3xl font-bold tracking-tight mt-1">Ekran TV: {{ displayCode }}</h1>
      </div>
      <div class="text-right">
        <div class="text-4xl font-mono font-semibold tabular-nums">{{ formattedTime }}</div>
        <div class="text-sm text-slate-400 capitalize mt-1">{{ formattedDate }}</div>
      </div>
    </header>

    <section class="flex-1 flex flex-col items-center justify-center text-center max-w-3xl mx-auto py-12">
      <div class="inline-flex items-center gap-2 rounded-full bg-amber-500/15 border border-amber-400/30 px-4 py-1.5 text-amber-300 text-sm font-medium mb-6">
        Vue 3 + Vite — Ekran gotowy do konfiguracji
      </div>
      <h2 class="text-5xl md:text-6xl font-bold tracking-tight leading-tight">
        System prezentacji menu działa
      </h2>
      <p class="text-xl text-slate-300 mt-5 leading-relaxed">
        Ten widok obsługuje wiele monitorów (np. <code class="text-amber-300">/tv/ekran-1</code>) i cyklicznie odpytuje serwer o aktualizacje slajdów i promocji.
      </p>
    </section>

    <footer class="flex items-center justify-between border-t border-white/10 pt-5 text-sm text-slate-400">
      <div class="flex items-center gap-2.5">
        <span
          class="inline-block h-2.5 w-2.5 rounded-full"
          :class="apiOnline ? 'bg-emerald-400 shadow-[0_0_10px_rgba(52,211,153,0.8)]' : 'bg-amber-400'"
        />
        <span>{{ apiStatus }}</span>
      </div>
      <div v-if="lastSync">Ostatnia synchronizacja: {{ lastSync }}</div>
    </footer>
  </main>
</template>
