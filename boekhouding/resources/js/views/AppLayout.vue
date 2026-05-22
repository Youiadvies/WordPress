<template>
  <div class="min-h-screen bg-gray-50 flex">
    <!-- Sidebar -->
    <aside class="w-64 bg-white border-r border-gray-200 flex flex-col">
      <div class="p-6 border-b border-gray-100">
        <h1 class="text-xl font-bold text-indigo-600">Boekhouding</h1>
        <p class="text-xs text-gray-400 mt-1">{{ auth.user?.name }}</p>
      </div>

      <nav class="flex-1 p-4 space-y-1">
        <RouterLink
          v-for="item in menu"
          :key="item.name"
          :to="item.to"
          class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors"
          :class="isActive(item.to) ? 'bg-indigo-50 text-indigo-700' : 'text-gray-600 hover:bg-gray-100'"
        >
          <component :is="item.icon" class="w-5 h-5 shrink-0" />
          {{ item.label }}
        </RouterLink>
      </nav>

      <div class="p-4 border-t border-gray-100">
        <button
          @click="handleLogout"
          class="flex items-center gap-2 text-sm text-gray-500 hover:text-red-600 transition-colors w-full px-3 py-2 rounded-lg hover:bg-red-50"
        >
          <ArrowRightOnRectangleIcon class="w-5 h-5" />
          Uitloggen
        </button>
      </div>
    </aside>

    <!-- Main content -->
    <main class="flex-1 overflow-auto">
      <RouterView />
    </main>
  </div>
</template>

<script setup>
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import {
  HomeIcon,
  UsersIcon,
  DocumentTextIcon,
  ArrowsRightLeftIcon,
  CalculatorIcon,
  ArrowRightOnRectangleIcon,
} from '@heroicons/vue/24/outline'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const menu = [
  { label: 'Dashboard', to: '/', icon: HomeIcon, name: 'dashboard' },
  { label: 'Contacten', to: '/contacten', icon: UsersIcon, name: 'contacten' },
  { label: 'Facturen', to: '/facturen', icon: DocumentTextIcon, name: 'facturen' },
  { label: 'Transacties', to: '/transacties', icon: ArrowsRightLeftIcon, name: 'transacties' },
  { label: 'BTW-aangifte', to: '/btw', icon: CalculatorIcon, name: 'btw' },
]

function isActive(to) {
  if (to === '/') return route.path === '/'
  return route.path.startsWith(to)
}

async function handleLogout() {
  await auth.logout()
  router.push({ name: 'login' })
}
</script>
