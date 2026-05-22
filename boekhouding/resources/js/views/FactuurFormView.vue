<template>
  <div class="p-8">
    <div class="flex items-center gap-3 mb-6">
      <RouterLink to="/facturen" class="text-gray-400 hover:text-gray-600">← Facturen</RouterLink>
      <h2 class="text-2xl font-bold text-gray-900">{{ isEdit ? 'Factuur bewerken' : 'Nieuwe factuur' }}</h2>
    </div>

    <form @submit.prevent="opslaan" class="max-w-3xl space-y-6">
      <!-- Header gegevens -->
      <div class="bg-white rounded-2xl border border-gray-100 p-6 space-y-4">
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Klant *</label>
            <select v-model="form.contact_id" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
              <option value="">Selecteer klant...</option>
              <option v-for="c in klanten" :key="c.id" :value="c.id">{{ c.bedrijfsnaam || c.naam }}</option>
            </select>
          </div>
          <div v-if="isEdit">
            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select v-model="form.status" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
              <option value="concept">Concept</option>
              <option value="verzonden">Verzonden</option>
              <option value="betaald">Betaald</option>
              <option value="verlopen">Verlopen</option>
              <option value="geannuleerd">Geannuleerd</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Factuurdatum *</label>
            <input v-model="form.factuurdatum" type="date" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Vervaldatum *</label>
            <input v-model="form.vervaldatum" type="date" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
          </div>
        </div>

        <div v-if="form.status === 'betaald'">
          <label class="block text-sm font-medium text-gray-700 mb-1">Betaaldatum</label>
          <input v-model="form.betaaldatum" type="date" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
        </div>
      </div>

      <!-- Regelitems -->
      <div class="bg-white rounded-2xl border border-gray-100 p-6">
        <h3 class="font-semibold text-gray-800 mb-4">Regelitems</h3>

        <div class="space-y-3">
          <div v-for="(regel, i) in form.regels" :key="i" class="grid grid-cols-12 gap-2 items-end">
            <div class="col-span-4">
              <label v-if="i === 0" class="block text-xs font-medium text-gray-500 mb-1">Omschrijving</label>
              <input v-model="regel.omschrijving" required placeholder="Omschrijving" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
            </div>
            <div class="col-span-2">
              <label v-if="i === 0" class="block text-xs font-medium text-gray-500 mb-1">Aantal</label>
              <input v-model.number="regel.aantal" type="number" min="0.01" step="0.01" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" @input="herbereken(i)" />
            </div>
            <div class="col-span-2">
              <label v-if="i === 0" class="block text-xs font-medium text-gray-500 mb-1">Prijs excl.</label>
              <input v-model.number="regel.eenheidsprijs" type="number" step="0.01" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" @input="herbereken(i)" />
            </div>
            <div class="col-span-2">
              <label v-if="i === 0" class="block text-xs font-medium text-gray-500 mb-1">BTW</label>
              <select v-model="regel.btw_tarief" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" @change="herbereken(i)">
                <option value="21">21%</option>
                <option value="9">9%</option>
                <option value="0">0%</option>
              </select>
            </div>
            <div class="col-span-1">
              <label v-if="i === 0" class="block text-xs font-medium text-gray-500 mb-1">Totaal</label>
              <p class="px-2 py-2 text-sm font-medium text-right">{{ formatBedrag(regel._totaal) }}</p>
            </div>
            <div class="col-span-1 flex justify-end">
              <button type="button" @click="verwijderRegel(i)" class="text-gray-300 hover:text-red-500" :disabled="form.regels.length === 1">
                <TrashIcon class="w-4 h-4" />
              </button>
            </div>
          </div>
        </div>

        <button type="button" @click="voegRegelToe" class="mt-4 text-sm text-indigo-600 hover:underline flex items-center gap-1">
          <PlusIcon class="w-4 h-4" /> Regel toevoegen
        </button>

        <!-- Totalen -->
        <div class="mt-6 border-t border-gray-100 pt-4 text-sm space-y-1 max-w-xs ml-auto">
          <div class="flex justify-between text-gray-500">
            <span>Subtotaal (excl. BTW)</span>
            <span>{{ formatBedrag(totalen.subtotaal) }}</span>
          </div>
          <div class="flex justify-between text-gray-500">
            <span>BTW</span>
            <span>{{ formatBedrag(totalen.btw) }}</span>
          </div>
          <div class="flex justify-between font-bold text-gray-900 text-base pt-2 border-t border-gray-100">
            <span>Totaal</span>
            <span>{{ formatBedrag(totalen.totaal) }}</span>
          </div>
        </div>
      </div>

      <!-- Notities -->
      <div class="bg-white rounded-2xl border border-gray-100 p-6 grid grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Notities</label>
          <textarea v-model="form.notities" rows="3" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Voettekst</label>
          <textarea v-model="form.voettekst" rows="3" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" placeholder="Bijv. betalingsinstructies..." />
        </div>
      </div>

      <div v-if="errors.length" class="bg-red-50 rounded-lg p-4">
        <p v-for="err in errors" :key="err" class="text-red-600 text-sm">{{ err }}</p>
      </div>

      <div class="flex gap-3">
        <button type="submit" :disabled="loading" class="bg-indigo-600 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-indigo-700 transition-colors disabled:opacity-50">
          {{ loading ? 'Opslaan...' : 'Opslaan' }}
        </button>
        <RouterLink to="/facturen" class="px-4 py-2.5 border border-gray-200 rounded-lg text-sm text-gray-600 hover:bg-gray-50">
          Annuleren
        </RouterLink>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import { PlusIcon, TrashIcon } from '@heroicons/vue/24/outline'
import { formatBedrag } from '../composables/formatters'

const route = useRoute()
const router = useRouter()
const isEdit = computed(() => !!route.params.id && route.path.includes('bewerken'))

const klanten = ref([])
const loading = ref(false)
const errors = ref([])

const leegRegel = () => ({ omschrijving: '', aantal: 1, eenheidsprijs: 0, btw_tarief: '21', _totaal: 0 })

const form = ref({
  contact_id: '',
  status: 'concept',
  factuurdatum: new Date().toISOString().slice(0, 10),
  vervaldatum: new Date(Date.now() + 30 * 86400000).toISOString().slice(0, 10),
  betaaldatum: null,
  notities: '',
  voettekst: 'Gelieve te betalen binnen 30 dagen. IBAN: ...',
  regels: [leegRegel()],
})

const totalen = computed(() => {
  const subtotaal = form.value.regels.reduce((s, r) => s + (r.aantal * r.eenheidsprijs || 0), 0)
  const btw = form.value.regels.reduce((s, r) => s + ((r.aantal * r.eenheidsprijs || 0) * r.btw_tarief / 100), 0)
  return { subtotaal: Math.round(subtotaal * 100) / 100, btw: Math.round(btw * 100) / 100, totaal: Math.round((subtotaal + btw) * 100) / 100 }
})

function herbereken(i) {
  const r = form.value.regels[i]
  const netto = (r.aantal || 0) * (r.eenheidsprijs || 0)
  r._totaal = Math.round((netto + netto * r.btw_tarief / 100) * 100) / 100
}

function voegRegelToe() {
  form.value.regels.push(leegRegel())
}

function verwijderRegel(i) {
  form.value.regels.splice(i, 1)
}

async function opslaan() {
  errors.value = []
  loading.value = true
  try {
    const payload = { ...form.value }
    if (isEdit.value) {
      await axios.put(`/invoices/${route.params.id}`, payload)
    } else {
      await axios.post('/invoices', payload)
    }
    router.push({ name: 'facturen' })
  } catch (e) {
    const data = e.response?.data
    errors.value = data?.errors ? Object.values(data.errors).flat() : [data?.message || 'Opslaan mislukt.']
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  const res = await axios.get('/contacts', { params: { type: 'klant' } })
  klanten.value = res.data

  if (route.params.id) {
    const fRes = await axios.get(`/invoices/${route.params.id}`)
    const f = fRes.data
    form.value = {
      contact_id: f.contact_id,
      status: f.status,
      factuurdatum: f.factuurdatum?.slice(0, 10),
      vervaldatum: f.vervaldatum?.slice(0, 10),
      betaaldatum: f.betaaldatum?.slice(0, 10) || null,
      notities: f.notities || '',
      voettekst: f.voettekst || '',
      regels: f.lines.map(l => ({
        omschrijving: l.omschrijving,
        aantal: parseFloat(l.aantal),
        eenheidsprijs: parseFloat(l.eenheidsprijs),
        btw_tarief: l.btw_tarief,
        _totaal: parseFloat(l.totaal),
      })),
    }
  }
})
</script>
