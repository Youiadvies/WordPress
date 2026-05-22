<template>
  <div class="p-8">
    <h2 class="text-2xl font-bold text-gray-900 mb-6">BTW-aangifte</h2>

    <!-- Bereken nieuw kwartaal -->
    <div class="bg-white rounded-2xl border border-gray-100 p-6 mb-6">
      <h3 class="font-semibold text-gray-800 mb-4">Kwartaal berekenen</h3>
      <div class="flex gap-4 items-end">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Jaar</label>
          <select v-model="nieuwJaar" class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
            <option v-for="j in jaren" :key="j" :value="j">{{ j }}</option>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Kwartaal</label>
          <select v-model="nieuwKwartaal" class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
            <option value="1">Q1 (jan–mrt)</option>
            <option value="2">Q2 (apr–jun)</option>
            <option value="3">Q3 (jul–sep)</option>
            <option value="4">Q4 (okt–dec)</option>
          </select>
        </div>
        <button @click="bereken" :disabled="berekenen" class="bg-indigo-600 text-white px-5 py-2 rounded-lg text-sm font-medium hover:bg-indigo-700 transition-colors disabled:opacity-50">
          {{ berekenen ? 'Berekenen...' : 'Berekenen' }}
        </button>
      </div>
    </div>

    <!-- Overzicht perioden -->
    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-100">
          <tr>
            <th class="px-5 py-3 text-left font-semibold text-gray-600">Periode</th>
            <th class="px-5 py-3 text-right font-semibold text-gray-600">BTW te betalen</th>
            <th class="px-5 py-3 text-right font-semibold text-gray-600">BTW te vorderen</th>
            <th class="px-5 py-3 text-right font-semibold text-gray-600">Saldo</th>
            <th class="px-5 py-3 text-left font-semibold text-gray-600">Status</th>
            <th class="px-5 py-3"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="p in perioden" :key="p.id" class="border-b border-gray-50 hover:bg-gray-50 transition-colors">
            <td class="px-5 py-3 font-medium">Q{{ p.kwartaal }} {{ p.jaar }}</td>
            <td class="px-5 py-3 text-right text-red-600">{{ formatBedrag(p.btw_te_betalen) }}</td>
            <td class="px-5 py-3 text-right text-green-600">{{ formatBedrag(p.btw_te_vorderen) }}</td>
            <td class="px-5 py-3 text-right font-bold" :class="p.saldo >= 0 ? 'text-red-700' : 'text-green-700'">
              {{ formatBedrag(Math.abs(p.saldo)) }}
              <span class="text-xs font-normal ml-1">{{ p.saldo >= 0 ? 'te betalen' : 'te ontvangen' }}</span>
            </td>
            <td class="px-5 py-3">
              <span v-if="p.ingediend" class="px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">
                Ingediend {{ formatDatum(p.ingediend_op) }}
              </span>
              <span v-else class="px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-700">
                Nog in te dienen
              </span>
            </td>
            <td class="px-5 py-3 text-right">
              <button
                v-if="!p.ingediend"
                @click="indienen(p)"
                class="text-sm text-indigo-600 hover:underline font-medium"
              >
                Markeer ingediend
              </button>
            </td>
          </tr>
          <tr v-if="!perioden.length">
            <td colspan="6" class="px-5 py-8 text-center text-gray-400">Nog geen BTW-perioden berekend</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { formatBedrag, formatDatum } from '../composables/formatters'

const perioden = ref([])
const nieuwJaar = ref(new Date().getFullYear())
const nieuwKwartaal = ref(Math.ceil((new Date().getMonth() + 1) / 3))
const jaren = Array.from({ length: 5 }, (_, i) => new Date().getFullYear() - i)
const berekenen = ref(false)

async function laad() {
  const res = await axios.get('/btw')
  perioden.value = res.data
}

async function bereken() {
  berekenen.value = true
  try {
    await axios.post('/btw/berekenen', { jaar: nieuwJaar.value, kwartaal: nieuwKwartaal.value })
    laad()
  } finally {
    berekenen.value = false
  }
}

async function indienen(p) {
  if (!confirm(`Q${p.kwartaal} ${p.jaar} als ingediend markeren?`)) return
  await axios.post(`/btw/${p.id}/indienen`)
  laad()
}

onMounted(laad)
</script>
