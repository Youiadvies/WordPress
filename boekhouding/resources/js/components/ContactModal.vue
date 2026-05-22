<template>
  <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-xl max-h-screen overflow-y-auto">
      <div class="flex items-center justify-between p-6 border-b border-gray-100">
        <h3 class="text-lg font-semibold">{{ contact ? 'Contact bewerken' : 'Nieuw contact' }}</h3>
        <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600">
          <XMarkIcon class="w-5 h-5" />
        </button>
      </div>

      <form @submit.prevent="opslaan" class="p-6 space-y-4">
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Type *</label>
            <select v-model="form.type" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
              <option value="klant">Klant</option>
              <option value="leverancier">Leverancier</option>
              <option value="beide">Beide</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Naam *</label>
            <input v-model="form.naam" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Bedrijfsnaam</label>
          <input v-model="form.bedrijfsnaam" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">E-mail</label>
            <input v-model="form.email" type="email" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Telefoon</label>
            <input v-model="form.telefoon" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
          </div>
        </div>

        <div class="grid grid-cols-3 gap-3">
          <div class="col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Straat</label>
            <input v-model="form.straat" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Nr.</label>
            <input v-model="form.huisnummer" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
          </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Postcode</label>
            <input v-model="form.postcode" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Stad</label>
            <input v-model="form.stad" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
          </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">KvK-nummer</label>
            <input v-model="form.kvk_nummer" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">BTW-nummer</label>
            <input v-model="form.btw_nummer" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">IBAN</label>
          <input v-model="form.iban" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" placeholder="NL00 BANK 0000 0000 00" />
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
import { ref, watch } from 'vue'
import axios from 'axios'
import { XMarkIcon } from '@heroicons/vue/24/outline'

const props = defineProps({ contact: Object })
const emit = defineEmits(['saved', 'close'])

const leegForm = () => ({
  type: 'klant', naam: '', bedrijfsnaam: '', email: '', telefoon: '',
  straat: '', huisnummer: '', postcode: '', stad: '', land: 'Nederland',
  kvk_nummer: '', btw_nummer: '', iban: '',
})

const form = ref(leegForm())
const loading = ref(false)
const errors = ref([])

watch(() => props.contact, (c) => {
  form.value = c ? { ...leegForm(), ...c } : leegForm()
}, { immediate: true })

async function opslaan() {
  errors.value = []
  loading.value = true
  try {
    if (props.contact) {
      await axios.put(`/contacts/${props.contact.id}`, form.value)
    } else {
      await axios.post('/contacts', form.value)
    }
    emit('saved')
  } catch (e) {
    const data = e.response?.data
    errors.value = data?.errors ? Object.values(data.errors).flat() : [data?.message || 'Opslaan mislukt.']
  } finally {
    loading.value = false
  }
}
</script>
