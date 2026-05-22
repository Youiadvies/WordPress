<template>
  <div class="p-8" v-if="factuur">
    <div class="flex items-center justify-between mb-6">
      <div class="flex items-center gap-3">
        <RouterLink to="/facturen" class="text-gray-400 hover:text-gray-600">← Facturen</RouterLink>
        <h2 class="text-2xl font-bold text-gray-900">{{ factuur.factuurnummer }}</h2>
        <StatusBadge :status="factuur.status" />
      </div>
      <div class="flex gap-3">
        <RouterLink :to="`/facturen/${factuur.id}/bewerken`" class="px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-600 hover:bg-gray-50">
          Bewerken
        </RouterLink>
      </div>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 p-8 max-w-3xl">
      <!-- Header -->
      <div class="flex justify-between mb-8">
        <div>
          <h3 class="font-bold text-lg text-gray-900">{{ factuur.contact?.bedrijfsnaam || factuur.contact?.naam }}</h3>
          <p v-if="factuur.contact?.straat" class="text-sm text-gray-500 mt-1">
            {{ factuur.contact.straat }} {{ factuur.contact.huisnummer }}<br>
            {{ factuur.contact.postcode }} {{ factuur.contact.stad }}
          </p>
          <p v-if="factuur.contact?.btw_nummer" class="text-xs text-gray-400 mt-1">BTW: {{ factuur.contact.btw_nummer }}</p>
        </div>
        <div class="text-right text-sm text-gray-500">
          <p>Factuurdatum: <strong>{{ formatDatum(factuur.factuurdatum) }}</strong></p>
          <p>Vervaldatum: <strong>{{ formatDatum(factuur.vervaldatum) }}</strong></p>
          <p v-if="factuur.betaaldatum">Betaaldatum: <strong>{{ formatDatum(factuur.betaaldatum) }}</strong></p>
        </div>
      </div>

      <!-- Regelitems -->
      <table class="w-full text-sm mb-6">
        <thead class="border-b-2 border-gray-200">
          <tr>
            <th class="pb-2 text-left font-semibold text-gray-600">Omschrijving</th>
            <th class="pb-2 text-right font-semibold text-gray-600">Aantal</th>
            <th class="pb-2 text-right font-semibold text-gray-600">Prijs excl.</th>
            <th class="pb-2 text-right font-semibold text-gray-600">BTW</th>
            <th class="pb-2 text-right font-semibold text-gray-600">Totaal incl.</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="regel in factuur.lines" :key="regel.id" class="border-b border-gray-50">
            <td class="py-3">{{ regel.omschrijving }}</td>
            <td class="py-3 text-right">{{ regel.aantal }}</td>
            <td class="py-3 text-right">{{ formatBedrag(regel.aantal * regel.eenheidsprijs) }}</td>
            <td class="py-3 text-right">{{ regel.btw_tarief }}%</td>
            <td class="py-3 text-right font-medium">{{ formatBedrag(regel.totaal) }}</td>
          </tr>
        </tbody>
      </table>

      <!-- Totalen -->
      <div class="flex justify-end">
        <div class="w-64 space-y-2 text-sm">
          <div class="flex justify-between text-gray-500">
            <span>Subtotaal excl. BTW</span>
            <span>{{ formatBedrag(factuur.subtotaal) }}</span>
          </div>
          <div class="flex justify-between text-gray-500">
            <span>BTW</span>
            <span>{{ formatBedrag(factuur.btw_bedrag) }}</span>
          </div>
          <div class="flex justify-between font-bold text-lg border-t border-gray-200 pt-2">
            <span>Totaal</span>
            <span>{{ formatBedrag(factuur.totaal) }}</span>
          </div>
        </div>
      </div>

      <div v-if="factuur.voettekst" class="mt-8 pt-6 border-t border-gray-100 text-xs text-gray-400">
        {{ factuur.voettekst }}
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import axios from 'axios'
import StatusBadge from '../components/StatusBadge.vue'
import { formatBedrag, formatDatum } from '../composables/formatters'

const route = useRoute()
const factuur = ref(null)

onMounted(async () => {
  const res = await axios.get(`/invoices/${route.params.id}`)
  factuur.value = res.data
})
</script>
