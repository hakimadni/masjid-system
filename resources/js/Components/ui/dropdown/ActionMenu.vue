<script setup>
import { onBeforeUnmount, onMounted, ref } from "vue"
import { MoreHorizontal } from "lucide-vue-next"

defineProps({
  items: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits(["select"])

const open = ref(false)
const rootEl = ref(null)

const pick = (key) => {
  open.value = false
  emit("select", key)
}

const handleOutsideClick = (event) => {
  if (open.value && rootEl.value && !rootEl.value.contains(event.target)) {
    open.value = false
  }
}

const handleKeydown = (event) => {
  if (open.value && event.key === "Escape") {
    open.value = false
  }
}

onMounted(() => {
  document.addEventListener("click", handleOutsideClick)
  document.addEventListener("keydown", handleKeydown)
})

onBeforeUnmount(() => {
  document.removeEventListener("click", handleOutsideClick)
  document.removeEventListener("keydown", handleKeydown)
})
</script>

<template>
  <div ref="rootEl" class="relative inline-block text-left" @click.stop>
    <button
      type="button"
      aria-label="Menu aksi"
      :aria-expanded="open"
      class="cursor-pointer p-2 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-full transition-colors flex items-center justify-center h-9 w-9"
      @click="open = !open"
    >
      <MoreHorizontal class="h-5 w-5 text-slate-500 dark:text-slate-400" />
    </button>

    <div
      v-if="open"
      class="absolute right-0 z-50 mt-1.5 min-w-40 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl shadow-slate-950/10 dark:border-slate-700 dark:bg-slate-900 dark:shadow-slate-950/50"
    >
      <button
        v-for="item in items"
        :key="item.key"
        type="button"
        :disabled="item.disabled"
        class="flex w-full items-center rounded-xl px-3 py-2 text-left text-sm transition hover:bg-slate-50 dark:hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-50"
        :class="item.tone === 'danger' ? 'text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40' : 'text-slate-700 dark:text-slate-200'"
        @click="pick(item.key)"
      >
        {{ item.label }}
      </button>
    </div>
  </div>
</template>
