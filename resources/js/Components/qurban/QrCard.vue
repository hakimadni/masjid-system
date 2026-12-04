<script setup>
defineProps({
  label: { type: String, required: true },
  token: { type: String, required: true },
})
</script>

<template>
  <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-800/80">
    <p class="text-xs text-slate-500 dark:text-slate-400">{{ label }}</p>
    <p class="mt-1 break-all text-xs text-slate-700 dark:text-slate-200">{{ token }}</p>
  </div>
</template>
