<template>
  <span class="inline-block px-2 py-0.5 rounded-full text-xs font-medium" :class="kleur">
    {{ label }}
  </span>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({ status: String })

const config = {
  concept:      { label: 'Concept',    kleur: 'bg-gray-100 text-gray-600' },
  verzonden:    { label: 'Verzonden',  kleur: 'bg-blue-100 text-blue-700' },
  betaald:      { label: 'Betaald',    kleur: 'bg-green-100 text-green-700' },
  verlopen:     { label: 'Verlopen',   kleur: 'bg-red-100 text-red-700' },
  geannuleerd:  { label: 'Geannuleerd', kleur: 'bg-gray-100 text-gray-400' },
}

const label = computed(() => config[props.status]?.label || props.status)
const kleur = computed(() => config[props.status]?.kleur || 'bg-gray-100 text-gray-600')
</script>
