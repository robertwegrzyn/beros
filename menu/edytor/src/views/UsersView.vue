<script setup>
import { onMounted, ref } from 'vue'
import { apiFetch } from '../api/client'
import { useAuth } from '../stores/auth'

const auth = useAuth()

const users = ref([])
const loading = ref(true)
const error = ref('')
const toast = ref('')

const newEmail = ref('')
const newRole = ref('editor')
const adding = ref(false)

function showToast(msg) {
  toast.value = msg
  window.setTimeout(() => {
    if (toast.value === msg) toast.value = ''
  }, 3000)
}

async function loadUsers() {
  loading.value = true
  error.value = ''
  try {
    const data = await apiFetch('/users/index.php')
    users.value = data.users || []
  } catch (err) {
    error.value = err.message || 'Nie udało się pobrać listy użytkowników.'
  } finally {
    loading.value = false
  }
}

async function addUser() {
  if (!newEmail.value.trim()) return
  adding.value = true
  error.value = ''
  try {
    await apiFetch('/users/index.php', {
      method: 'POST',
      body: JSON.stringify({
        email: newEmail.value.trim(),
        role: newRole.value,
      }),
    })
    newEmail.value = ''
    newRole.value = 'editor'
    await loadUsers()
    showToast('Dodano użytkownika do listy dostępu')
  } catch (err) {
    error.value = err.message || 'Nie udało się dodać użytkownika.'
  } finally {
    adding.value = false
  }
}

async function updateUser(u) {
  error.value = ''
  try {
    await apiFetch('/users/index.php', {
      method: 'PUT',
      body: JSON.stringify({
        id: u.id,
        role: u.role,
        is_active: u.is_active,
      }),
    })
    showToast(`Zaktualizowano uprawnienia dla ${u.email}`)
  } catch (err) {
    error.value = err.message || 'Nie udało się zapisać zmian.'
    await loadUsers()
  }
}

async function deleteUser(u) {
  if (!window.confirm(`Usunąć dostęp dla ${u.email}?`)) return
  error.value = ''
  try {
    await apiFetch(`/users/index.php?id=${u.id}`, { method: 'DELETE' })
    await loadUsers()
    showToast('Usunięto użytkownika')
  } catch (err) {
    error.value = err.message || 'Nie udało się usunąć użytkownika.'
  }
}

onMounted(loadUsers)
</script>

<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Użytkownicy i role dostępowe</h1>
      <p class="text-sm text-slate-500 mt-0.5">
        Zarządzaj listą adresów Google uprawnionych do logowania. Pamiętaj, aby w Google Cloud (jeśli projekt jest w trybie „Testowanie”) również dodać nowy e-mail do użytkowników testowych lub opublikować aplikację.
      </p>
    </div>

    <div v-if="toast" class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-900">
      {{ toast }}
    </div>
    <div v-if="error" class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
      {{ error }}
    </div>

    <form
      class="rounded-2xl bg-white border border-slate-200 p-4 sm:p-5 flex flex-col sm:flex-row gap-3"
      @submit.prevent="addUser"
    >
      <input
        v-model="newEmail"
        type="email"
        required
        placeholder="adres.uzytkownika@gmail.com"
        class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
      />
      <select
        v-model="newRole"
        class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm"
      >
        <option value="admin">Administrator</option>
        <option value="editor">Edytor</option>
        <option value="viewer">Tylko podgląd</option>
      </select>
      <button
        type="submit"
        class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
        :disabled="adding"
      >
        {{ adding ? 'Dodawanie...' : '+ Dodaj dostęp' }}
      </button>
    </form>

    <div v-if="loading" class="py-12 text-center text-sm text-slate-500">
      Wczytywanie użytkowników...
    </div>

    <div v-else class="space-y-3">
      <div
        v-for="u in users"
        :key="u.id"
        class="rounded-2xl bg-white border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
      >
        <div class="flex items-center gap-3 min-w-0">
          <img
            v-if="u.avatar_url"
            :src="u.avatar_url"
            :alt="u.name || u.email"
            referrerpolicy="no-referrer"
            class="h-10 w-10 rounded-full border border-slate-200 object-cover shrink-0"
          />
          <div
            v-else
            class="h-10 w-10 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center font-bold text-sm shrink-0"
          >
            {{ (u.email[0] || '?').toUpperCase() }}
          </div>
          <div class="min-w-0">
            <div class="font-semibold text-sm text-slate-900 truncate">
              {{ u.name || u.email }}
              <span v-if="u.id === auth.user.value?.id" class="text-xs font-normal text-slate-500">(Ty)</span>
            </div>
            <div class="text-xs text-slate-500 truncate">{{ u.email }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">
              Ostatnie logowanie: {{ u.last_login_at || 'jeszcze brak' }}
            </div>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
          <select
            v-model="u.role"
            :disabled="u.id === auth.user.value?.id"
            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium disabled:opacity-50"
            @change="updateUser(u)"
          >
            <option value="admin">Administrator</option>
            <option value="editor">Edytor</option>
            <option value="viewer">Tylko podgląd</option>
          </select>

          <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700">
            <input
              v-model="u.is_active"
              type="checkbox"
              :disabled="u.id === auth.user.value?.id"
              class="h-4 w-4 accent-emerald-600"
              @change="updateUser(u)"
            />
            <span>Aktywny</span>
          </label>

          <button
            v-if="u.id !== auth.user.value?.id"
            type="button"
            class="rounded-lg px-2.5 py-1 text-xs font-medium text-red-600 hover:bg-red-50 cursor-pointer"
            @click="deleteUser(u)"
          >
            Usuń
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
