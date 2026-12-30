<script setup>
import { cn } from "@/lib/utils"

defineProps({ class: { type: String, default: "" } })
</script>

<template>
  <div :class="cn('rounded-2xl border border-stone-200/90 bg-white text-stone-900 shadow-sm dark:border-slate-800 dark:bg-[#171E26] dark:text-stone-100 transition-colors', $props.class)">
    <slot />
  </div>
</template>
