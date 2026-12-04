<script setup>
import { computed } from "vue"
import Badge from "@/Components/ui/badge/Badge.vue"

const props = defineProps({
  status: { type: String, required: true },
})

const classes = computed(() => {
  if (props.status === "paid") return "success"
  if (props.status === "partial") return "warning"
  return "danger"
})

const labels = {
  paid: "Lunas",
  partial: "Sebagian",
  unpaid: "Belum lunas",
}
</script>

<template>
  <Badge :variant="classes">
    {{ labels[status] ?? status }}
  </Badge>
</template>
