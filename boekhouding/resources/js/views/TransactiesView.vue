<template>
  <div class="p-8">
    <div class="flex items-center justify-between mb-6">
      <h2 class="text-2xl font-bold text-gray-900">Transacties</h2>
      <button @click="openForm()" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-indigo-700 transition-colors flex items-center gap-2">
        <PlusIcon class="w-4 h-4" /> Nieuwe transactie
      </button>
    </div>

    <!-- Filters -->
    <div class="flex gap-3 mb-6">
      <select v-model="typeFilter" class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
        <option value="">Alle types</option>
        <option value="inkomst">Inkomsten</option>
        <option value="uitgave">Uitgaven</option>
      </select>
      <select v-model="jaarFilter" class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
        <option v-for="j in jaren" :key="j" :value="j">{{ j }}</option>
      </select>
    </div>

    <!-- Samenvatting -->
    <div class="grid grid-cols-3 gap-4 mb-6">
      <div class="bg-green-50 rounded-xl p-4">
        <p class="text-xs text-green-600 font-medium">Totaal inkomsten</p>
        <p class="text-xl font-bold text-green-700 mt-1">{{ formatBedrag(totaalInkomsten) }}</p>
      </div>
      <div class="bg-red-50 rounded-xl p-4">
        <p class="text-xs text-red-600 font-medium">Totaal uitgaven</p>
        <p class="text-xl font-bold text-red-700 mt-1">{{ formatBedrag(totaalUitgaven) }}</p>
      </div>
      <div class="bg-indigo-50 rounded-xl p-4">
        <p class="text-xs text-indigo-600 font-medium">Saldo</p>
        <p class="text-xl font-bold text-indigo-700 mt-1">{{ formatBedrag(totaalInkomsten - totaalUitgaven) }}</p>
      </div>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-100">
          <tr>
            <th class="px-5 py-3 text-left font-semibold text-gray-600">Datum</th>
            <th class="px-5 py-3 text-left font-semibold text-gray-600">Omschrijving</th>
            <th class="px-5 py-3 text-left font-semibold text-gray-600">Categorie</th>
            <th class="px-5 py-3 text-left font-semibold text-gray-600">Contact</th>
            <th class="px-5 py-3 text-right font-semibold text-gray-600">Bedrag incl.</th>
            <th class="px-5 py-3 text-right font-semibold text-gray-600">BTW</th>
            <th class="px-5 py-3"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="tx in gefilterd" :key="tx.id" class="border-b border-gray-50 hover:bg-gray-50 transition-colors">
            <td class="px-5 py-3 text-gray-500">{{ formatDatum(tx.datum) }}</td>
            <td class="px-5 py-3 text-gray-800">{{ tx.omschrijving }}</td>
            <td class="px-5 py-3 text-gray-500">{{ tx.categorie || '—' }}</td>
            <td class="px-5 py-3 text-gray-500">{{ tx.contact?.bedrijfsnaam || tx.contact?.naam || '—' }}</td>
            <td class="px-5 py-3 text-right font-semibold" :class="tx.type === 'inkomst' ? 'text-green-700' : 'text-red-700'">
              {{ tx.type === 'inkomst' ? '+' : '-' }}{{ formatBedrag(tx.bedrag) }}
            </td>
            <td class="px-5 py-3 text-right text-gray-500">{{ formatBedrag(tx.btw_bedrag) }}</td>
            <td class="px-5 py-3 text-right">
              <button @click="openForm(tx)" class="text-gray-400 hover:text-indigo-600 mr-3">
                <PencilIcon class="w-4 h-4 inline" />
              </button>
              <button @click="verwijder(tx)" class="text-gray-400 hover:text-red-600">
                <TrashIcon class="w-4 h-4 inline" />
              </button>
            </td>
          </tr>
          <tr v-if="!gefilterd.length">
            <td colspan="7" class="px-5 py-8 text-center text-gray-400">Geen transacties gevonden</td>
          </tr>
        </tbody>
      </table>
    </div>

    <TransactieModal v-if="showModal" :transactie="geselecteerd" @saved="onSaved" @close="showModal = false" />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import axios from 'axios'
import { PlusIcon, PencilIcon, TrashIcon } from '@heroicons/vue/24/outline'
import TransactieModal from '../components/TransactieModal.vue'
import { formatBedrag, formatDatum } from '../composables/formatters'

const transacties = ref([])
const typeFilter = ref('')
const jaarFilter = ref(new Date().getFullYear())
const jaren = Array.from({ length: 5 }, (_, i) => new Date().getFullYear() - i)
const showModal = ref(false)
const geselecteerd = ref(null)

const gefilterd = computed(() =>
  transacties.value.filter(tx => !typeFilter.value || tx.type === typeFilter.value)
)

const totaalInkomsten = computed(() =>
  transacties.value.filter(tx => tx.type === 'inkomst').reduce((s, tx) => s + parseFloat(tx.bedrag), 0)
)
const totaalUitgaven = computed(() =>
  transacties.value.filter(tx => tx.type === 'uitgave').reduce((s, tx) => s + parseFloat(tx.bedrag), 0)
)

async function laad() {
  const res = await axios.get('/transactions', { params: { jaar: jaarFilter.value } })
  transacties.value = res.data
}

function openForm(tx = null) {
  geselecteerd.value = tx
  showModal.value = true
}

function onSaved() {
  showModal.value = false
  laad()
}

async function verwijder(tx) {
  if (!confirm(`"${tx.omschrijving}" verwijderen?`)) return
  await axios.delete(`/transactions/${tx.id}`)
  laad()
}

watch(jaarFilter, laad)
onMounted(laad)
</script>
