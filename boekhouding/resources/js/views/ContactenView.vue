<template>
  <div class="p-8">
    <div class="flex items-center justify-between mb-6">
      <h2 class="text-2xl font-bold text-gray-900">Contacten</h2>
      <button @click="openForm()" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-indigo-700 transition-colors flex items-center gap-2">
        <PlusIcon class="w-4 h-4" /> Nieuw contact
      </button>
    </div>

    <!-- Filters -->
    <div class="flex gap-3 mb-6">
      <input v-model="zoek" placeholder="Zoeken..." class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300 w-64" />
      <select v-model="typeFilter" class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
        <option value="">Alle types</option>
        <option value="klant">Klanten</option>
        <option value="leverancier">Leveranciers</option>
        <option value="beide">Beide</option>
      </select>
    </div>

    <!-- Tabel -->
    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-100">
          <tr>
            <th class="px-5 py-3 text-left font-semibold text-gray-600">Naam</th>
            <th class="px-5 py-3 text-left font-semibold text-gray-600">Type</th>
            <th class="px-5 py-3 text-left font-semibold text-gray-600">E-mail</th>
            <th class="px-5 py-3 text-left font-semibold text-gray-600">Stad</th>
            <th class="px-5 py-3"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="c in gefilterd" :key="c.id" class="border-b border-gray-50 hover:bg-gray-50 transition-colors">
            <td class="px-5 py-3">
              <RouterLink :to="`/contacten/${c.id}`" class="font-medium text-gray-900 hover:text-indigo-600">
                {{ c.bedrijfsnaam || c.naam }}
              </RouterLink>
              <p v-if="c.bedrijfsnaam" class="text-xs text-gray-400">{{ c.naam }}</p>
            </td>
            <td class="px-5 py-3">
              <span class="px-2 py-0.5 rounded-full text-xs font-medium" :class="typeBadge(c.type)">{{ c.type }}</span>
            </td>
            <td class="px-5 py-3 text-gray-600">{{ c.email || '—' }}</td>
            <td class="px-5 py-3 text-gray-600">{{ c.stad || '—' }}</td>
            <td class="px-5 py-3 text-right">
              <button @click="openForm(c)" class="text-gray-400 hover:text-indigo-600 mr-3">
                <PencilIcon class="w-4 h-4 inline" />
              </button>
              <button @click="verwijder(c)" class="text-gray-400 hover:text-red-600">
                <TrashIcon class="w-4 h-4 inline" />
              </button>
            </td>
          </tr>
          <tr v-if="!gefilterd.length">
            <td colspan="5" class="px-5 py-8 text-center text-gray-400">Geen contacten gevonden</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal -->
    <ContactModal v-if="showModal" :contact="geselecteerd" @saved="onSaved" @close="showModal = false" />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import { PlusIcon, PencilIcon, TrashIcon } from '@heroicons/vue/24/outline'
import ContactModal from '../components/ContactModal.vue'

const contacten = ref([])
const zoek = ref('')
const typeFilter = ref('')
const showModal = ref(false)
const geselecteerd = ref(null)

const gefilterd = computed(() => {
  return contacten.value.filter(c => {
    const matchZoek = !zoek.value || [c.naam, c.bedrijfsnaam, c.email].some(v => v?.toLowerCase().includes(zoek.value.toLowerCase()))
    const matchType = !typeFilter.value || c.type === typeFilter.value
    return matchZoek && matchType
  })
})

function typeBadge(type) {
  return {
    klant: 'bg-blue-100 text-blue-700',
    leverancier: 'bg-orange-100 text-orange-700',
    beide: 'bg-purple-100 text-purple-700',
  }[type] || 'bg-gray-100 text-gray-600'
}

async function laad() {
  const res = await axios.get('/contacts')
  contacten.value = res.data
}

function openForm(contact = null) {
  geselecteerd.value = contact
  showModal.value = true
}

function onSaved() {
  showModal.value = false
  laad()
}

async function verwijder(c) {
  if (!confirm(`${c.bedrijfsnaam || c.naam} verwijderen?`)) return
  await axios.delete(`/contacts/${c.id}`)
  laad()
}

onMounted(laad)
</script>
