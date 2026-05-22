<template>
  <div class="min-h-screen bg-gradient-to-br from-indigo-50 to-white flex items-center justify-center p-4">
    <div class="w-full max-w-md">
      <div class="text-center mb-8">
        <h1 class="text-3xl font-bold text-indigo-600">Boekhouding</h1>
        <p class="text-gray-500 mt-2">Log in op uw account</p>
      </div>

      <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">
        <form @submit.prevent="handleLogin" class="space-y-5">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">E-mailadres</label>
            <input
              v-model="form.email"
              type="email"
              required
              class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-300 text-sm"
              placeholder="naam@bedrijf.nl"
            />
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Wachtwoord</label>
            <input
              v-model="form.password"
              type="password"
              required
              class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-300 text-sm"
              placeholder="••••••••"
            />
          </div>

          <p v-if="error" class="text-red-600 text-sm">{{ error }}</p>

          <button
            type="submit"
            :disabled="loading"
            class="w-full bg-indigo-600 text-white py-2.5 rounded-lg font-medium hover:bg-indigo-700 transition-colors disabled:opacity-50"
          >
            {{ loading ? 'Inloggen...' : 'Inloggen' }}
          </button>
        </form>

        <p class="text-center text-sm text-gray-500 mt-6">
          Nog geen account?
          <RouterLink to="/register" class="text-indigo-600 hover:underline font-medium">Registreer hier</RouterLink>
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const router = useRouter()

const form = ref({ email: '', password: '' })
const loading = ref(false)
const error = ref('')

async function handleLogin() {
  error.value = ''
  loading.value = true
  try {
    await auth.login(form.value.email, form.value.password)
    router.push({ name: 'dashboard' })
  } catch (e) {
    error.value = e.response?.data?.message || 'Inloggen mislukt.'
  } finally {
    loading.value = false
  }
}
</script>
