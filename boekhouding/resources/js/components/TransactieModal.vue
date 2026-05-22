<template>
  <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg">
      <div class="flex items-center justify-between p-6 border-b border-gray-100">
        <h3 class="text-lg font-semibold">{{ transactie ? 'Transactie bewerken' : 'Nieuwe transactie' }}</h3>
        <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600">
          <XMarkIcon class="w-5 h-5" />
        </button>
      </div>

      <form @submit.prevent="opslaan" class="p-6 space-y-4">
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Type *</label>
            <select v-model="form.type" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
              <option value="inkomst">Inkomst</option>
              <option value="uitgave">Uitgave</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Datum *</label>
            <input v-model="form.datum" type="date" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Omschrijving *</label>
          <input v-model="form.omschrijving" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Bedrag incl. BTW *</label>
            <input v-model.number="form.bedrag" type="number" step="0.01" min="0" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">BTW-tarief *</label>
            <select v-model="form.btw_tarief" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
              <option value="21">21%</option>
              <option value="9">9%</option>
              <option value="0">0%</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Categorie</label>
            <select v-model="form.categorie" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
              <option value="">Geen categorie</option>
              <option v-for="cat in categorieen" :key="cat" :value="cat">{{ cat }}</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Contact</label>
            <select v-model="form.contact_id" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
              <option value="">Geen contact</option>
              <option v-for="c in contacten" :key="c.id" :value="c.id">{{ c.bedrijfsnaam || c.naam }}</option>
            </select>
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Referentie</label>
          <input v-model="form.referentie" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" placeholder="Factuurnummer, bon, etc." />
        </div>

        <div v-if="errors.length" class="bg-red-50 rounded-lg p-3">
          <p v-for="err in errors" :key="err" class="text-red-600 text-sm">{{ err }}</p>
        </div>

        <div class="flex gap-3 pt-2">
          <button type="submit" :disabled="loading" class="flex-1 bg-indigo-600 text-white py-2.5 rounded-lg font-medium hover:bg-indigo-700 transition-colors disabled:opacity-50">
            {{ loading ? 'Opslaan...' : 'Opslaan' }}
          </button>
          <button type="button" @click="$emit('close')" class="px-4 py-2.5 border border-gray-200 rounded-lg text-sm text-gray-600 hover:bg-gray-50">
            Annuleren
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue'
import axios from 'axios'
import { XMarkIcon } from '@heroicons/vue/24/outline'
import { transactieCategorieen } from '../composables/formatters'

const props = defineProps({ transactie: Object })
const emit = defineEmits(['saved', 'close'])

const categorieen = transactieCategorieen
const contacten = ref([])
const loading = ref(false)
const errors = ref([])

const leegForm = () => ({
  type: 'inkomst',
  datum: new Date().toISOString().slice(0, 10),
  omschrijving: '',
  bedrag: '',
  btw_tarief: '21',
  categorie: '',
  contact_id: '',
  referentie: '',
})

const form = ref(leegForm())

watch(() => props.transactie, (tx) => {
  form.value = tx ? {
    type: tx.type, datum: tx.datum?.slice(0, 10), omschrijving: tx.omschrijving,
    bedrag: tx.bedrag, btw_tarief: tx.btw_tarief, categorie: tx.categorie || '',
    contact_id: tx.contact_id || '', referentie: tx.referentie || '',
  } : leegForm()
}, { immediate: true })

async function opslaan() {
  errors.value = []
  loading.value = true
  try {
    if (props.transactie) {
      await axios.put(`/transactions/${props.transactie.id}`, form.value)
    } else {
      await axios.post('/transactions', form.value)
    }
    emit('saved')
  } catch (e) {
    const data = e.response?.data
    errors.value = data?.errors ? Object.values(data.errors).flat() : [data?.message || 'Opslaan mislukt.']
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  const res = await axios.get('/contacts')
  contacten.value = res.data
})
</script>
