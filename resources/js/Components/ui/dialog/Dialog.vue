<script setup>
import { computed, onBeforeUnmount, onMounted } from "vue"

const props = defineProps({
  open: { type: Boolean, required: true },
  title: { type: String, default: "" },
  description: { type: String, default: "" },
})

const emit = defineEmits(["update:open", "close"])

const isOpen = computed({
  get: () => props.open,
  set: (value) => { emit("update:open", value); if (!value) emit("close"); },
})

const onKeydown = (event) => {
  if (event.key === "Escape" && isOpen.value) {
    isOpen.value = false
  }
}

onMounted(() => window.addEventListener("keydown", onKeydown))
onBeforeUnmount(() => window.removeEventListener("keydown", onKeydown))
</script>

<template>
  <Teleport to="body">
    <transition enter-from-class="opacity-0" enter-active-class="transition-opacity duration-200" leave-to-class="opacity-0" leave-active-class="transition-opacity duration-200">
      <div v-if="isOpen" role="dialog" aria-modal="true" :aria-label="title || 'Dialog'" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs dark:bg-black/70" @click.self="isOpen = false">
        <div class="w-[92vw] sm:max-w-md max-h-[90vh] overflow-y-auto rounded-2xl border border-transparent bg-white shadow-2xl relative flex flex-col dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100 dark:shadow-black/60 transition-colors">
          <!-- Close button -->
          <button type="button" @click="isOpen = false" aria-label="Tutup Dialog" class="absolute top-4 right-4 z-50 rounded-full bg-slate-100 p-2 text-slate-500 hover:bg-slate-200 active:scale-95 transition-all dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700 dark:hover:text-slate-100">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
          </button>
          <div v-if="title" class="border-b border-slate-200/80 px-6 py-4 pr-14 dark:border-slate-800">
            <h3 class="text-base font-semibold text-slate-900 dark:text-white">{{ title }}</h3>
            <p v-if="description" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ description }}</p>
          </div>
          <slot :close="() => (isOpen = false)" />
        </div>

      </div>
    </transition>
  </Teleport>
</template>