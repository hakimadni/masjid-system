<script setup>
const props = defineProps({
  title: { type: String, required: true },
  description: { type: String, default: "" },
})
</script>

<template>
  <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
    <div>
      <h1 class="text-xl font-bold tracking-tight text-stone-900 dark:text-stone-100 md:text-2xl">{{ title }}</h1>
      <p v-if="description" class="mt-0.5 text-sm text-stone-500 dark:text-slate-400">{{ description }}</p>
    </div>
    <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
      <slot name="actions" />
    </div>
  </div>
</template>
