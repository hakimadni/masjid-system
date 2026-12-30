<script setup>
import { computed } from "vue"
import { cva } from "class-variance-authority"
import { cn } from "@/lib/utils"

const props = defineProps({
  as: { type: String, default: "button" },
  type: { type: String, default: "button" },
  variant: { type: String, default: "default" },
  size: { type: String, default: "default" },
  class: { type: String, default: "" },
  disabled: { type: Boolean, default: false },
})

const buttonVariants = cva(
  "inline-flex items-center justify-center gap-2 rounded-xl text-sm font-semibold transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-1 disabled:pointer-events-none disabled:opacity-50",
  {
    variants: {
      variant: {
        default:
          "bg-emerald-600 text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-600",
        destructive:
          "bg-rose-600 text-white shadow-sm hover:bg-rose-700 focus-visible:ring-rose-600 dark:bg-rose-600 dark:hover:bg-rose-500",
        "rose-outline":
          "border border-rose-200 bg-white text-rose-700 hover:bg-rose-50 hover:border-rose-300 focus-visible:ring-rose-400 dark:border-rose-900/60 dark:bg-[#171E26] dark:text-rose-300 dark:hover:bg-rose-950/40",
        outline:
          "border border-stone-200 bg-white text-stone-800 hover:border-stone-300 hover:bg-stone-50 focus-visible:ring-emerald-500 dark:border-slate-700 dark:bg-[#171E26] dark:text-stone-200 dark:hover:border-slate-600 dark:hover:bg-slate-800",
        secondary:
          "bg-stone-100 text-stone-800 hover:bg-stone-200/80 focus-visible:ring-stone-300 dark:bg-slate-800 dark:text-stone-200 dark:hover:bg-slate-700",
        success:
          "bg-emerald-50 text-emerald-800 border border-emerald-200/80 hover:bg-emerald-100 focus-visible:ring-emerald-400 dark:border-emerald-800/50 dark:bg-emerald-950/50 dark:text-emerald-300",
        ghost:
          "text-stone-600 hover:bg-stone-100/80 hover:text-stone-900 focus-visible:ring-stone-300 dark:text-stone-300 dark:hover:bg-slate-800 dark:hover:text-white",
      },
      size: {
        default: "h-10 px-4 py-2",
        sm: "h-8 rounded-lg px-3 text-xs",
        lg: "h-11 px-5 text-sm",
        icon: "h-10 w-10",
      },
    },
  }
)

const classes = computed(() => cn(buttonVariants({ variant: props.variant, size: props.size }), props.class))
</script>

<template>
  <component :is="as" :type="type" :class="classes" :disabled="disabled">
    <slot />
  </component>
</template>
