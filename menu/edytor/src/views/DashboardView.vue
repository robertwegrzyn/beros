<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuth } from '../stores/auth'

const router = useRouter()
const auth = useAuth()

const roleMeta = computed(() => {
  switch (auth.user.value?.role) {
    case 'admin':
      return {
        label: 'Administrator',
        badgeClass: 'bg-amber-100 text-amber-900 border-amber-200',
        description: 'Pełny dostęp: zarządzanie użytkownikami, monitorami, menu, promocjami i slajdami.',
      }
    case 'editor':
      return {
        label: 'Edytor',
        badgeClass: 'bg-emerald-100 text-emerald-900 border-emerald-200',
        description: 'Dostęp do edycji menu, promocji, slajdów oraz sterowania monitorami.',
      }
    default:
      return {
        label: 'Tylko podgląd',
        badgeClass: 'bg-slate-100 text-slate-700 border-slate-200',
        description: 'Tryb odczytu: możesz przeglądać konfigurację i stan monitorów bez wprowadzania zmian.',
      }
  }
})

const initials = computed(() => {
  const source = auth.user.value?.name || auth.user.value?.email || '?'
  return source
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase() || '')
    .join('')
})

const modules = computed(() => [
  {
    title: 'Monitory TV',
    desc: 'Przypisywanie widoków, orientacja pozioma/pionowa i podgląd statusu ekranów.',
    access: auth.canEdit.value ? 'Edycja' : 'Podgląd',
  },
  {
    title: 'Menu i ceny',
    desc: 'Kategorie, pozycje, opisy, ceny oraz szybkie ukrywanie brakujących dań.',
    access: auth.canEdit.value ? 'Edycja' : 'Podgląd',
  },
  {
    title: 'Promocje i rotacja slajdów',
    desc: 'Kolejność slajdów, czasy wyświetlania oraz banery i oferty specjalne.',
    access: auth.canEdit.value ? 'Edycja' : 'Podgląd',
  },
  ...(auth.isAdmin.value
    ? [
        {
          title: 'Użytkownicy i role',
          desc: 'Lista dozwolonych adresów Google i przypisywanie ról (admin / editor / viewer).',
          access: 'Tylko admin',
        },
      ]
    : []),
])

async function handleLogout() {
  await auth.logout()
  await router.replace({ name: 'login' })
}
</script>

<template>
  <div class="min-h-screen bg-slate-50 flex flex-col">
    <header class="sticky top-0 z-10 bg-white/95 backdrop-blur border-b border-slate-200">
      <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="h-9 w-9 shrink-0 rounded-lg bg-slate-900 text-amber-400 flex items-center justify-center font-bold text-sm">
            BM
          </div>
          <div class="truncate">
            <div class="font-bold text-slate-900 leading-tight truncate">Beros Menu</div>
            <div class="text-xs text-slate-500">Panel sterowania</div>
          </div>
        </div>

        <div class="flex items-center gap-3">
          <span
            class="hidden sm:inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
            :class="roleMeta.badgeClass"
          >
            {{ roleMeta.label }}
          </span>
          <button
            type="button"
            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100 active:bg-slate-200 transition cursor-pointer"
            :disabled="auth.loading.value"
            @click="handleLogout"
          >
            Wyloguj
          </button>
        </div>
      </div>
    </header>

    <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">
      <section class="rounded-2xl bg-white border border-slate-200 p-5 sm:p-6 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div class="flex items-center gap-4 min-w-0">
            <img
              v-if="auth.user.value?.avatar_url"
              :src="auth.user.value.avatar_url"
              :alt="auth.user.value?.name || auth.user.value?.email"
              referrerpolicy="no-referrer"
              class="h-14 w-14 rounded-full border border-slate-200 object-cover shrink-0"
            />
            <div
              v-else
              class="h-14 w-14 rounded-full bg-slate-900 text-white flex items-center justify-center font-semibold text-lg shrink-0"
            >
              {{ initials }}
            </div>

            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-lg sm:text-xl font-bold text-slate-900 truncate">
                  {{ auth.user.value?.name || auth.user.value?.email }}
                </h1>
                <span
                  class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                  :class="roleMeta.badgeClass"
                >
                  {{ roleMeta.label }}
                </span>
              </div>
              <p class="text-sm text-slate-500 truncate">{{ auth.user.value?.email }}</p>
              <p class="text-xs text-slate-600 mt-1.5">{{ roleMeta.description }}</p>
            </div>
          </div>

          <a
            href="/beros/menu/tv/"
            target="_blank"
            rel="noopener"
            class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-slate-800 transition shrink-0"
          >
            Otwórz ekran TV ↗
          </a>
        </div>
      </section>

      <section>
        <div class="flex items-center justify-between mb-3">
          <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">
            Moduły systemu (kolejne etapy)
          </h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <article
            v-for="mod in modules"
            :key="mod.title"
            class="rounded-2xl bg-white border border-slate-200 p-5 flex flex-col justify-between"
          >
            <div>
              <div class="flex items-center justify-between gap-2">
                <h3 class="font-semibold text-slate-900">{{ mod.title }}</h3>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                  {{ mod.access }}
                </span>
              </div>
              <p class="mt-2 text-sm text-slate-600 leading-relaxed">{{ mod.desc }}</p>
            </div>
            <p class="mt-4 text-xs font-medium text-amber-700">Wkrótce — po ustaleniu założeń biznesowych</p>
          </article>
        </div>
      </section>
    </main>
  </div>
</template>
