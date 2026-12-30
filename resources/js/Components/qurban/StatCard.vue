<script setup>
import Card from "@/Components/ui/card/Card.vue"

defineProps({
  title: { type: String, required: true },
  value: { type: [String, Number], required: true },
  subtitle: { type: String, default: "" },
})
</script>

<template>
  <Card class="p-4 sm:p-5">
    <p class="text-xs font-medium text-stone-500 dark:text-slate-400">{{ title }}</p>
    <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-stone-900 dark:text-stone-100">{{ value }}</p>
    <p v-if="subtitle" class="mt-1 text-xs text-stone-500 dark:text-slate-400">{{ subtitle }}</p>
  </Card>
</template>
