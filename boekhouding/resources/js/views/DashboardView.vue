<template>
  <div class="p-8">
    <div class="flex items-center justify-between mb-8">
      <h2 class="text-2xl font-bold text-gray-900">Dashboard</h2>
      <select v-model="jaar" @change="laadDashboard" class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
        <option v-for="j in jaren" :key="j" :value="j">{{ j }}</option>
      </select>
    </div>

    <!-- KPI kaarten -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">
      <KpiKaart label="Omzet" :waarde="data.omzet" color="indigo" />
      <KpiKaart label="Winst" :waarde="data.winst" color="green" />
      <KpiKaart label="Openstaand" :waarde="data.onbetaald" color="amber" />
      <KpiKaart label="BTW-saldo" :waarde="data.btw_saldo" color="purple" />
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
      <!-- Recente facturen -->
      <div class="bg-white rounded-2xl border border-gray-100 p-6">
        <div class="flex items-center justify-between mb-4">
          <h3 class="font-semibold text-gray-800">Recente facturen</h3>
          <RouterLink to="/facturen" class="text-sm text-indigo-600 hover:underline">Alle facturen →</RouterLink>
        </div>
        <div class="space-y-3">
          <div
            v-for="factuur in data.recente_facturen"
            :key="factuur.id"
            class="flex items-center justify-between py-2 border-b border-gray-50 last:border-0"
          >
            <div>
              <p class="text-sm font-medium text-gray-800">{{ factuur.contact?.bedrijfsnaam || factuur.contact?.naam }}</p>
              <p class="text-xs text-gray-400">{{ factuur.factuurnummer }} · {{ formatDatum(factuur.factuurdatum) }}</p>
            </div>
            <div class="text-right">
              <p class="text-sm font-semibold">{{ formatBedrag(factuur.totaal) }}</p>
              <StatusBadge :status="factuur.status" />
            </div>
          </div>
          <p v-if="!data.recente_facturen?.length" class="text-sm text-gray-400 text-center py-4">Nog geen facturen</p>
        </div>
      </div>

      <!-- Recente transacties -->
      <div class="bg-white rounded-2xl border border-gray-100 p-6">
        <div class="flex items-center justify-between mb-4">
          <h3 class="font-semibold text-gray-800">Recente transacties</h3>
          <RouterLink to="/transacties" class="text-sm text-indigo-600 hover:underline">Alle transacties →</RouterLink>
        </div>
        <div class="space-y-3">
          <div
            v-for="tx in data.recente_transacties"
            :key="tx.id"
            class="flex items-center justify-between py-2 border-b border-gray-50 last:border-0"
          >
            <div>
              <p class="text-sm font-medium text-gray-800">{{ tx.omschrijving }}</p>
              <p class="text-xs text-gray-400">{{ formatDatum(tx.datum) }}</p>
            </div>
            <p :class="tx.type === 'inkomst' ? 'text-green-600' : 'text-red-600'" class="text-sm font-semibold">
              {{ tx.type === 'inkomst' ? '+' : '-' }}{{ formatBedrag(tx.bedrag) }}
            </p>
          </div>
          <p v-if="!data.recente_transacties?.length" class="text-sm text-gray-400 text-center py-4">Nog geen transacties</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import KpiKaart from '../components/KpiKaart.vue'
import StatusBadge from '../components/StatusBadge.vue'
import { formatBedrag, formatDatum } from '../composables/formatters'

const jaar = ref(new Date().getFullYear())
const jaren = Array.from({ length: 5 }, (_, i) => new Date().getFullYear() - i)
const data = ref({
  omzet: 0, winst: 0, onbetaald: 0, btw_saldo: 0,
  recente_facturen: [], recente_transacties: [],
})

async function laadDashboard() {
  const res = await axios.get('/dashboard', { params: { jaar: jaar.value } })
  data.value = res.data
}

onMounted(laadDashboard)
</script>
