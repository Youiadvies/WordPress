<template>
  <div class="p-8" v-if="contact">
    <div class="flex items-center gap-3 mb-6">
      <RouterLink to="/contacten" class="text-gray-400 hover:text-gray-600">← Contacten</RouterLink>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 p-8 max-w-2xl">
      <div class="flex items-start justify-between mb-6">
        <div>
          <h2 class="text-2xl font-bold text-gray-900">{{ contact.bedrijfsnaam || contact.naam }}</h2>
          <p v-if="contact.bedrijfsnaam" class="text-gray-500">{{ contact.naam }}</p>
        </div>
        <span class="px-3 py-1 rounded-full text-sm font-medium" :class="typeBadge(contact.type)">{{ contact.type }}</span>
      </div>

      <dl class="grid grid-cols-2 gap-4 text-sm">
        <div v-if="contact.email">
          <dt class="text-gray-400">E-mail</dt>
          <dd class="font-medium">{{ contact.email }}</dd>
        </div>
        <div v-if="contact.telefoon">
          <dt class="text-gray-400">Telefoon</dt>
          <dd class="font-medium">{{ contact.telefoon }}</dd>
        </div>
        <div v-if="contact.straat">
          <dt class="text-gray-400">Adres</dt>
          <dd class="font-medium">{{ contact.straat }} {{ contact.huisnummer }}, {{ contact.postcode }} {{ contact.stad }}</dd>
        </div>
        <div v-if="contact.kvk_nummer">
          <dt class="text-gray-400">KvK-nummer</dt>
          <dd class="font-medium">{{ contact.kvk_nummer }}</dd>
        </div>
        <div v-if="contact.btw_nummer">
          <dt class="text-gray-400">BTW-nummer</dt>
          <dd class="font-medium">{{ contact.btw_nummer }}</dd>
        </div>
        <div v-if="contact.iban">
          <dt class="text-gray-400">IBAN</dt>
          <dd class="font-medium">{{ contact.iban }}</dd>
        </div>
      </dl>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import axios from 'axios'

const route = useRoute()
const contact = ref(null)

function typeBadge(type) {
  return {
    klant: 'bg-blue-100 text-blue-700',
    leverancier: 'bg-orange-100 text-orange-700',
    beide: 'bg-purple-100 text-purple-700',
  }[type] || 'bg-gray-100 text-gray-600'
}

onMounted(async () => {
  const res = await axios.get(`/contacts/${route.params.id}`)
  contact.value = res.data
})
</script>
