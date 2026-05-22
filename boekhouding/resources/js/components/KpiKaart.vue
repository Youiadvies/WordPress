<template>
  <div class="bg-white rounded-2xl border border-gray-100 p-6">
    <p class="text-sm text-gray-500 font-medium">{{ label }}</p>
    <p class="text-2xl font-bold mt-2" :class="textColor">{{ formatBedrag(waarde) }}</p>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { formatBedrag } from '../composables/formatters'

const props = defineProps({
  label: String,
  waarde: { type: Number, default: 0 },
  color: { type: String, default: 'indigo' },
})

const textColor = computed(() => ({
  indigo: 'text-indigo-700',
  green: 'text-green-700',
  amber: 'text-amber-700',
  purple: 'text-purple-700',
  red: 'text-red-700',
}[props.color] || 'text-gray-900'))
</script>
