<script setup>
defineProps({
  message: { type: String, default: "" },
})
</script>

<template>
  <div v-if="message" class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-300">
    {{ message }}
  </div>
</template>
