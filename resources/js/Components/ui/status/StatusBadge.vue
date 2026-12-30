<script setup>
import { computed } from "vue"
import Badge from "@/Components/ui/badge/Badge.vue"

const props = defineProps({
  status: { type: String, default: "" },
  label: { type: String, default: "" },
})

const normalizedStatus = computed(() => String(props.status ?? "").trim().toLowerCase())

const variant = computed(() => {
  if (["approved", "confirmed", "published", "active", "paid", "delivered", "success", "received", "allocated", "baik"].includes(normalizedStatus.value)) return "success"
  if (["pending", "draft", "process", "processing", "queued", "new", "pledged", "partial", "in_progress", "maintenance", "perlu_perbaikan"].includes(normalizedStatus.value)) return "warning"
  if (["cancelled", "canceled", "failed", "rejected", "inactive", "unpaid", "rusak", "rusak_ringan", "rusak_berat"].includes(normalizedStatus.value)) return "danger"
  if (["completed", "available", "assigned", "slaughtered", "distributed"].includes(normalizedStatus.value)) return "info"
  if (["archived", "deceased", "moved"].includes(normalizedStatus.value)) return "muted"
  return "info"
})

const statusLabels = {
  approved: "Disetujui",
  confirmed: "Dikonfirmasi",
  published: "Dipublikasikan",
  active: "Aktif",
  paid: "Lunas",
  partial: "Sebagian",
  unpaid: "Belum lunas",
  delivered: "Terkirim",
  success: "Berhasil",
  pending: "Menunggu",
  draft: "Draf",
  process: "Diproses",
  processing: "Diproses",
  in_progress: "Sedang berjalan",
  queued: "Dalam antrean",
  new: "Baru",
  pledged: "Komitmen",
  received: "Diterima",
  allocated: "Dialokasikan",
  cancelled: "Dibatalkan",
  canceled: "Dibatalkan",
  failed: "Gagal",
  rejected: "Ditolak",
  inactive: "Tidak aktif",
  deceased: "Wafat",
  moved: "Pindah",
  completed: "Selesai",
  archived: "Diarsipkan",
  available: "Tersedia",
  assigned: "Ditugaskan",
  slaughtered: "Disembelih",
  distributed: "Didistribusikan",
  maintenance: "Perawatan",
  baik: "Baik",
  perlu_perbaikan: "Perlu perbaikan",
  rusak: "Rusak",
}

const text = computed(() => props.label || statusLabels[normalizedStatus.value] || props.status || "Tidak diketahui")
</script>

<template>
  <Badge :variant="variant">
    {{ text }}
  </Badge>
</template>
