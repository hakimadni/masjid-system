<script setup>
import { onBeforeUnmount, watch } from "vue"
import { X } from "lucide-vue-next"
import { cn } from "@/lib/utils"

const props = defineProps({
  open: { type: Boolean, default: false },
  title: { type: String, default: "" },
  description: { type: String, default: "" },
  class: { type: String, default: "" },
})

const emit = defineEmits(["update:open"])

const close = () => emit("update:open", false)

watch(
  () => props.open,
  (value) => {
    document.body.classList.toggle("overflow-hidden", value)
  }
)

onBeforeUnmount(() => {
  document.body.classList.remove("overflow-hidden")
})
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition-opacity duration-200"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition-opacity duration-150"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div v-if="open" class="fixed inset-0 z-40 bg-slate-950/40 backdrop-blur-sm dark:bg-black/60" @click="close" />
    </Transition>

    <Transition
      enter-active-class="transform transition duration-200 ease-out"
      enter-from-class="-translate-x-full"
      enter-to-class="translate-x-0"
      leave-active-class="transform transition duration-150 ease-in"
      leave-from-class="translate-x-0"
      leave-to-class="-translate-x-full"
    >
      <aside
        v-if="open"
        :class="
          cn(
            'fixed inset-y-0 left-0 z-50 flex w-[88vw] max-w-sm flex-col border-r border-stone-200 bg-[#FAF8F5] shadow-2xl dark:border-slate-800 dark:bg-[#171E26] dark:shadow-black/60 transition-colors',
            props.class
          )
        "
      >
        <div class="flex items-start justify-between border-b border-stone-200/90 bg-white px-5 py-4 dark:border-slate-800 dark:bg-[#171E26]">
          <div>
            <p v-if="title" class="text-sm font-bold text-stone-900 dark:text-white">{{ title }}</p>
            <p v-if="description" class="mt-0.5 text-xs text-stone-500 dark:text-slate-400">{{ description }}</p>
          </div>
          <button
            type="button"
            class="rounded-xl border border-stone-200 bg-stone-50 p-2 text-stone-500 transition hover:bg-stone-100 hover:text-stone-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700 dark:hover:text-white"
            @click="close"
            aria-label="Tutup Panel"
          >
            <X class="h-4 w-4" />
          </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto">
          <slot />
        </div>
      </aside>
    </Transition>
  </Teleport>
</template>
