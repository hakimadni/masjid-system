<script setup>
import { cn } from "@/lib/utils"

defineProps({ class: { type: String, default: "" } })
const model = defineModel({ type: [String, Number], default: "" })
</script>

<template>
  <select
    v-model="model"
    :class="cn('h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/20 focus-visible:border-emerald-500 transition-colors dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:focus-visible:ring-emerald-500/30', $props.class)"
  >
    <slot />
  </select>
</template>
