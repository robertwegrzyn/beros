<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ApiError, apiFetch } from '../api/client'
import { useAuth } from '../stores/auth'

const router = useRouter()
const auth = useAuth()

const googleButtonRef = ref(null)
const initializing = ref(true)
const signingIn = ref(false)
const errorTitle = ref('')
const errorMessage = ref('')

function loadGoogleScript() {
  return new Promise((resolve, reject) => {
    if (window.google?.accounts?.id) {
      resolve()
      return
    }
    const existing = document.querySelector('script[data-google-gsi="true"]')
    if (existing) {
      existing.addEventListener('load', () => resolve(), { once: true })
      existing.addEventListener('error', () => reject(new Error('Nie udało się załadować skryptu Google.')), { once: true })
      return
    }

    const script = document.createElement('script')
    script.src = 'https://accounts.google.com/gsi/client'
    script.async = true
    script.defer = true
    script.dataset.googleGsi = 'true'
    script.onload = () => resolve()
    script.onerror = () => reject(new Error('Nie udało się załadować skryptu Google Sign-In.'))
    document.head.appendChild(script)
  })
}

async function handleCredentialResponse(response) {
  if (!response?.credential) {
    errorTitle.value = 'Błąd logowania'
    errorMessage.value = 'Google nie zwróciło tokenu uwierzytelniającego.'
    return
  }

  signingIn.value = true
  errorTitle.value = ''
  errorMessage.value = ''

  try {
    await auth.loginWithGoogle(response.credential)
    await router.replace({ name: 'dashboard' })
  } catch (err) {
    if (err instanceof ApiError) {
      if (err.code === 'NOT_AUTHORIZED') {
        errorTitle.value = 'Brak dostępu'
        const email = err.data?.email ? ` (${err.data.email})` : ''
        errorMessage.value = `Konto${email} nie znajduje się na liście uprawnionych użytkowników. Poproś administratora o nadanie dostępu.`
      } else if (err.code === 'ACCOUNT_INACTIVE') {
        errorTitle.value = 'Konto nieaktywne'
        errorMessage.value = 'Twoje konto zostało dezaktywowane przez administratora.'
      } else {
        errorTitle.value = 'Nie udało się zalogować'
        errorMessage.value = err.message
      }
    } else {
      errorTitle.value = 'Błąd połączenia'
      errorMessage.value = 'Nie udało się połączyć z serwerem logowania. Spróbuj ponownie.'
    }
  } finally {
    signingIn.value = false
  }
}

onMounted(async () => {
  try {
    const config = await apiFetch('/auth/public-config.php', { method: 'GET' })
    if (!config?.configured || !config?.google_client_id) {
      errorTitle.value = 'Brak konfiguracji Google OAuth'
      errorMessage.value = 'Uzupełnij pole google.client_id w pliku api/config.php na serwerze.'
      initializing.value = false
      return
    }

    await loadGoogleScript()

    window.google.accounts.id.initialize({
      client_id: config.google_client_id,
      callback: handleCredentialResponse,
      auto_select: false,
      cancel_on_tap_outside: true,
    })

    if (googleButtonRef.value) {
      window.google.accounts.id.renderButton(googleButtonRef.value, {
        type: 'standard',
        theme: 'outline',
        size: 'large',
        text: 'signin_with',
        shape: 'rectangular',
        width: 280,
        locale: 'pl',
      })
    }
  } catch (err) {
    errorTitle.value = 'Błąd inicjalizacji'
    errorMessage.value = err instanceof Error ? err.message : 'Nie udało się przygotować logowania Google.'
  } finally {
    initializing.value = false
  }
})
</script>

<template>
  <main class="min-h-screen flex items-center justify-center p-4 bg-gradient-to-b from-slate-100 to-slate-200">
    <section class="w-full max-w-md rounded-2xl bg-white shadow-xl border border-slate-200/80 p-7 sm:p-8">
      <div class="text-center">
        <div class="mx-auto h-12 w-12 rounded-xl bg-slate-900 text-amber-400 flex items-center justify-center font-bold text-lg shadow-sm">
          BM
        </div>
        <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Beros Menu</h1>
        <p class="mt-1.5 text-sm text-slate-500">
          Panel sterowania ekranami i menu restauracji
        </p>
      </div>

      <div class="mt-7 flex flex-col items-center">
        <div v-if="initializing" class="py-4 text-sm text-slate-500">
          Ładowanie logowania Google...
        </div>

        <div
          v-show="!initializing"
          ref="googleButtonRef"
          class="min-h-[44px] flex items-center justify-center"
          :class="{ 'opacity-50 pointer-events-none': signingIn }"
        />

        <p v-if="signingIn" class="mt-3 text-sm text-slate-600">
          Weryfikowanie konta...
        </p>
      </div>

      <div
        v-if="errorMessage"
        role="alert"
        class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800"
      >
        <p class="font-semibold text-red-900">{{ errorTitle }}</p>
        <p class="mt-1 leading-relaxed">{{ errorMessage }}</p>
      </div>

      <p class="mt-7 pt-5 border-t border-slate-100 text-center text-xs text-slate-400">
        Dostęp wyłącznie dla uprawnionych kont Google.
      </p>
    </section>
  </main>
</template>
