<template>
  <div class="p-8">
    <div class="flex items-center justify-between mb-6">
      <h2 class="text-2xl font-bold text-gray-900">Facturen</h2>
      <RouterLink to="/facturen/nieuw" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-indigo-700 transition-colors flex items-center gap-2">
        <PlusIcon class="w-4 h-4" /> Nieuwe factuur
      </RouterLink>
    </div>

    <!-- Status tabs -->
    <div class="flex gap-2 mb-6">
      <button
        v-for="s in statussen"
        :key="s.value"
        @click="statusFilter = s.value"
        class="px-4 py-1.5 rounded-full text-sm font-medium transition-colors"
        :class="statusFilter === s.value ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
      >
        {{ s.label }}
      </button>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-100">
          <tr>
            <th class="px-5 py-3 text-left font-semibold text-gray-600">Nummer</th>
            <th class="px-5 py-3 text-left font-semibold text-gray-600">Klant</th>
            <th class="px-5 py-3 text-left font-semibold text-gray-600">Datum</th>
            <th class="px-5 py-3 text-left font-semibold text-gray-600">Vervaldatum</th>
            <th class="px-5 py-3 text-right font-semibold text-gray-600">Totaal</th>
            <th class="px-5 py-3 text-left font-semibold text-gray-600">Status</th>
            <th class="px-5 py-3"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="f in gefilterd" :key="f.id" class="border-b border-gray-50 hover:bg-gray-50 transition-colors">
            <td class="px-5 py-3">
              <RouterLink :to="`/facturen/${f.id}`" class="font-medium text-indigo-600 hover:underline">{{ f.factuurnummer }}</RouterLink>
            </td>
            <td class="px-5 py-3 text-gray-800">{{ f.contact?.bedrijfsnaam || f.contact?.naam }}</td>
            <td class="px-5 py-3 text-gray-600">{{ formatDatum(f.factuurdatum) }}</td>
            <td class="px-5 py-3 text-gray-600">{{ formatDatum(f.vervaldatum) }}</td>
            <td class="px-5 py-3 text-right font-semibold">{{ formatBedrag(f.totaal) }}</td>
            <td class="px-5 py-3"><StatusBadge :status="f.status" /></td>
            <td class="px-5 py-3 text-right">
              <RouterLink :to="`/facturen/${f.id}/bewerken`" class="text-gray-400 hover:text-indigo-600 mr-3">
                <PencilIcon class="w-4 h-4 inline" />
              </RouterLink>
              <button @click="verwijder(f)" class="text-gray-400 hover:text-red-600">
                <TrashIcon class="w-4 h-4 inline" />
              </button>
            </td>
          </tr>
          <tr v-if="!gefilterd.length">
            <td colspan="7" class="px-5 py-8 text-center text-gray-400">Geen facturen gevonden</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import { PlusIcon, PencilIcon, TrashIcon } from '@heroicons/vue/24/outline'
import StatusBadge from '../components/StatusBadge.vue'
import { formatBedrag, formatDatum } from '../composables/formatters'

const facturen = ref([])
const statusFilter = ref('')

const statussen = [
  { label: 'Alle', value: '' },
  { label: 'Concept', value: 'concept' },
  { label: 'Verzonden', value: 'verzonden' },
  { label: 'Betaald', value: 'betaald' },
  { label: 'Verlopen', value: 'verlopen' },
]

const gefilterd = computed(() =>
  statusFilter.value ? facturen.value.filter(f => f.status === statusFilter.value) : facturen.value
)

async function laad() {
  const res = await axios.get('/invoices')
  facturen.value = res.data
}

async function verwijder(f) {
  if (!confirm(`Factuur ${f.factuurnummer} verwijderen?`)) return
  await axios.delete(`/invoices/${f.id}`)
  laad()
}

onMounted(laad)
</script>
