<script setup>
import { Inbox } from "lucide-vue-next"

defineProps({
  title: { type: String, default: "Belum ada data" },
  description: { type: String, default: "Data akan muncul di sini setelah tersedia." },
})
</script>

<template>
  <div class="rounded-2xl border border-dashed border-stone-300 bg-stone-50/60 px-6 py-10 text-center dark:border-slate-700 dark:bg-slate-900/40 transition-colors">
    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400">
      <Inbox class="h-5 w-5" />
    </div>
    <h3 class="mt-3 text-sm font-semibold text-stone-900 dark:text-stone-100">{{ title }}</h3>
    <p class="mx-auto mt-1 max-w-md text-xs leading-relaxed text-stone-500 dark:text-slate-400">{{ description }}</p>
    <div v-if="$slots.default" class="mt-4">
      <slot />
    </div>
  </div>
</template>
