<template>
  <div class="min-h-screen bg-gradient-to-br from-indigo-50 to-white flex items-center justify-center p-4">
    <div class="w-full max-w-md">
      <div class="text-center mb-8">
        <h1 class="text-3xl font-bold text-indigo-600">Boekhouding</h1>
        <p class="text-gray-500 mt-2">Maak een nieuw account aan</p>
      </div>

      <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">
        <form @submit.prevent="handleRegister" class="space-y-5">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Naam</label>
            <input v-model="form.name" type="text" required class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-300 text-sm" placeholder="Jan de Vries" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">E-mailadres</label>
            <input v-model="form.email" type="email" required class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-300 text-sm" placeholder="naam@bedrijf.nl" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Wachtwoord</label>
            <input v-model="form.password" type="password" required class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-300 text-sm" placeholder="Minimaal 8 tekens" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Wachtwoord herhalen</label>
            <input v-model="form.password_confirmation" type="password" required class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-300 text-sm" placeholder="••••••••" />
          </div>

          <div v-if="errors.length" class="bg-red-50 rounded-lg p-3">
            <p v-for="err in errors" :key="err" class="text-red-600 text-sm">{{ err }}</p>
          </div>

          <button type="submit" :disabled="loading" class="w-full bg-indigo-600 text-white py-2.5 rounded-lg font-medium hover:bg-indigo-700 transition-colors disabled:opacity-50">
            {{ loading ? 'Account aanmaken...' : 'Account aanmaken' }}
          </button>
        </form>

        <p class="text-center text-sm text-gray-500 mt-6">
          Al een account?
          <RouterLink to="/login" class="text-indigo-600 hover:underline font-medium">Log hier in</RouterLink>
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
const form = ref({ name: '', email: '', password: '', password_confirmation: '' })
const loading = ref(false)
const errors = ref([])

async function handleRegister() {
  errors.value = []
  loading.value = true
  try {
    await auth.register(form.value.name, form.value.email, form.value.password, form.value.password_confirmation)
    router.push({ name: 'dashboard' })
  } catch (e) {
    const data = e.response?.data
    if (data?.errors) {
      errors.value = Object.values(data.errors).flat()
    } else {
      errors.value = [data?.message || 'Registratie mislukt.']
    }
  } finally {
    loading.value = false
  }
}
</script>
