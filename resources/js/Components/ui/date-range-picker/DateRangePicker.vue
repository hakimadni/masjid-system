<script setup>
import Input from "@/Components/ui/input/Input.vue"

defineProps({
  startDate: { type: String, default: "" },
  endDate: { type: String, default: "" },
})

const emit = defineEmits(["update:startDate", "update:endDate"])
</script>

<template>
  <div class="flex flex-wrap items-center gap-2">
    <Input
      type="date"
      :model-value="startDate"
      aria-label="Tanggal mulai"
      @update:model-value="emit('update:startDate', $event)"
    />
    <span class="text-xs text-slate-400">s/d</span>
    <Input
      type="date"
      :model-value="endDate"
      aria-label="Tanggal selesai"
      @update:model-value="emit('update:endDate', $event)"
    />
  </div>
</template>
