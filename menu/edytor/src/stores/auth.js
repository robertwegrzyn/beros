import { computed, ref } from 'vue'
import { apiFetch } from '../api/client'

const user = ref(null)
const initialized = ref(false)
const loading = ref(false)

export function useAuth() {
  const isAuthenticated = computed(() => user.value !== null)
  const isAdmin = computed(() => user.value?.role === 'admin')
  const canEdit = computed(() => user.value?.role === 'admin' || user.value?.role === 'editor')

  async function fetchMe(force = false) {
    if (initialized.value && !force) return user.value
    loading.value = true
    try {
      const data = await apiFetch('/auth/me.php', { method: 'GET' })
      user.value = data.user || null
    } catch {
      user.value = null
    } finally {
      initialized.value = true
      loading.value = false
    }
    return user.value
  }

  async function loginWithGoogle(credential) {
    loading.value = true
    try {
      const data = await apiFetch('/auth/google.php', {
        method: 'POST',
        body: JSON.stringify({ credential }),
      })
      user.value = data.user || null
      initialized.value = true
      return user.value
    } finally {
      loading.value = false
    }
  }

  async function logout() {
    loading.value = true
    try {
      await apiFetch('/auth/logout.php', { method: 'POST' })
    } catch {
      // ignore network error on logout
    } finally {
      if (window.google?.accounts?.id) {
        window.google.accounts.id.disableAutoSelect()
      }
      user.value = null
      initialized.value = true
      loading.value = false
    }
  }

  return {
    user,
    initialized,
    loading,
    isAuthenticated,
    isAdmin,
    canEdit,
    fetchMe,
    loginWithGoogle,
    logout,
  }
}
