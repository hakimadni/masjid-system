<script setup>
import { cn } from "@/lib/utils"

defineProps({ class: { type: String, default: "" } })
</script>

<template>
  <div :class="cn('rounded-2xl border border-emerald-900/5 bg-white text-slate-900 shadow-xl shadow-emerald-900/5 ring-1 ring-slate-100/50 dark:border-slate-800 dark:bg-slate-900/90 dark:text-slate-100 dark:shadow-slate-950/40 dark:ring-slate-800 transition-colors', $props.class)">
    <slot />
  </div>
</template>
