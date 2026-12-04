<script setup>
import { computed } from "vue"
import Badge from "@/Components/ui/badge/Badge.vue"

const props = defineProps({
  status: { type: String, default: "" },
  label: { type: String, default: "" },
})

const normalizedStatus = computed(() => String(props.status ?? "").trim().toLowerCase())

const variant = computed(() => {
  if (["approved", "confirmed", "published", "active", "paid", "delivered", "success"].includes(normalizedStatus.value)) return "success"
  if (["pending", "draft", "process", "processing", "queued", "new"].includes(normalizedStatus.value)) return "warning"
  if (["cancelled", "canceled", "failed", "rejected", "inactive"].includes(normalizedStatus.value)) return "danger"
  if (["completed"].includes(normalizedStatus.value)) return "info"
  if (["archived"].includes(normalizedStatus.value)) return "muted"
  return "info"
})

const statusLabels = {
  approved: "Disetujui",
  confirmed: "Dikonfirmasi",
  published: "Dipublikasikan",
  active: "Aktif",
  paid: "Lunas",
  delivered: "Terkirim",
  success: "Berhasil",
  pending: "Menunggu",
  draft: "Draf",
  process: "Diproses",
  processing: "Diproses",
  queued: "Dalam antrean",
  new: "Baru",
  cancelled: "Dibatalkan",
  canceled: "Dibatalkan",
  failed: "Gagal",
  rejected: "Ditolak",
  inactive: "Tidak aktif",
  completed: "Selesai",
  archived: "Diarsipkan",
}

const text = computed(() => props.label || statusLabels[normalizedStatus.value] || props.status || "Tidak diketahui")
</script>

<template>
  <Badge :variant="variant">
    {{ text }}
  </Badge>
</template>
