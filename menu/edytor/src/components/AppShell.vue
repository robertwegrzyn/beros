<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuth } from '../stores/auth'

const route = useRoute()
const router = useRouter()
const auth = useAuth()

const navItems = computed(() => [
  { name: 'screens', to: '/ekrany', label: 'Ekrany TV', short: 'Ekrany' },
  { name: 'slides', to: '/slajdy', label: 'Slajdy i Menu', short: 'Slajdy' },
  { name: 'dishes', to: '/katalog', label: 'Katalog dań', short: 'Katalog' },
  ...(auth.isAdmin.value
    ? [{ name: 'users', to: '/uzytkownicy', label: 'Użytkownicy', short: 'Konta' }]
    : []),
])

const roleMeta = computed(() => {
  switch (auth.user.value?.role) {
    case 'admin':
      return { label: 'Administrator', cls: 'bg-amber-100 text-amber-900 border-amber-200' }
    case 'editor':
      return { label: 'Edytor', cls: 'bg-emerald-100 text-emerald-900 border-emerald-200' }
    default:
      return { label: 'Podgląd', cls: 'bg-slate-100 text-slate-700 border-slate-200' }
  }
})

async function handleLogout() {
  await auth.logout()
  await router.replace({ name: 'login' })
}
</script>

<template>
  <div class="min-h-screen bg-slate-50 flex flex-col pb-20 sm:pb-0">
    <header class="sticky top-0 z-20 bg-white/95 backdrop-blur border-b border-slate-200">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <div class="flex items-center gap-6 min-w-0">
          <router-link to="/ekrany" class="flex items-center gap-2.5 shrink-0">
            <div class="h-9 w-9 rounded-lg bg-[#1d120c] text-[#e8c67f] border border-[#c99e57]/60 flex items-center justify-center font-bold text-sm">
              PK
            </div>
            <div class="leading-tight">
              <div class="font-bold text-slate-900 text-sm sm:text-base">Po krakosku</div>
              <div class="text-[11px] text-slate-500">Panel TV</div>
            </div>
          </router-link>

          <nav class="hidden sm:flex items-center gap-1">
            <router-link
              v-for="item in navItems"
              :key="item.name"
              :to="item.to"
              class="px-3.5 py-2 rounded-lg text-sm font-medium transition"
              :class="route.name === item.name
                ? 'bg-slate-900 text-white'
                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
            >
              {{ item.label }}
            </router-link>
          </nav>
        </div>

        <div class="flex items-center gap-2.5 sm:gap-3">
          <div class="hidden md:block text-right leading-tight">
            <div class="text-xs font-semibold text-slate-800 max-w-[180px] truncate">
              {{ auth.user.value?.name || auth.user.value?.email }}
            </div>
            <div class="text-[11px] text-slate-500 max-w-[180px] truncate">
              {{ auth.user.value?.email }}
            </div>
          </div>

          <span
            class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
            :class="roleMeta.cls"
          >
            {{ roleMeta.label }}
          </span>

          <button
            type="button"
            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm font-medium text-slate-700 hover:bg-slate-100 transition cursor-pointer"
            @click="handleLogout"
          >
            Wyloguj
          </button>
        </div>
      </div>

      <div
        v-if="!auth.canEdit.value"
        class="bg-slate-100 border-t border-slate-200 px-4 py-1.5 text-center text-xs text-slate-600"
      >
        Tryb tylko do odczytu — możesz przeglądać konfigurację i podgląd ekranów bez zapisywania zmian.
      </div>
    </header>

    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-5 sm:py-7">
      <router-view />
    </main>

    <!-- Dolna nawigacja mobilna -->
    <nav class="sm:hidden fixed bottom-0 inset-x-0 z-30 bg-white border-t border-slate-200 grid" :style="{ gridTemplateColumns: `repeat(${navItems.length}, minmax(0, 1fr))` }">
      <router-link
        v-for="item in navItems"
        :key="item.name"
        :to="item.to"
        class="py-3 px-1 text-center text-xs font-semibold transition border-t-2"
        :class="route.name === item.name
          ? 'text-slate-950 border-slate-900 bg-slate-50'
          : 'text-slate-500 border-transparent'"
      >
        {{ item.short }}
      </router-link>
    </nav>
  </div>
</template>
