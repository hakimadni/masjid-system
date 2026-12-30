<script setup>
import { cn } from "@/lib/utils"

defineProps({ class: { type: String, default: "" } })
const model = defineModel({ type: [String, Number], default: "" })
</script>

<template>
  <input
    v-model="model"
    :class="cn('h-10 w-full max-w-full rounded-xl border border-stone-300/90 bg-white px-3.5 py-2 text-sm text-stone-900 placeholder:text-stone-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600/15 focus-visible:border-emerald-600 transition-colors dark:border-slate-700 dark:bg-slate-800/90 dark:text-stone-100 dark:placeholder:text-slate-500', $props.class)"
  />
</template>
