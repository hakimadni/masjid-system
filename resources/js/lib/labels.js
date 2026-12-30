const STATUS_LABELS = {
  // keuangan / persetujuan
  draft: "Draf",
  pending: "Menunggu",
  approved: "Disetujui",
  confirmed: "Dikonfirmasi",
  rejected: "Ditolak",
  published: "Dipublikasikan",
  unpublished: "Belum dipublikasikan",
  active: "Aktif",
  inactive: "Tidak aktif",
  cancelled: "Dibatalkan",
  canceled: "Dibatalkan",
  completed: "Selesai",
  failed: "Gagal",
  archived: "Diarsipkan",
  // pembayaran
  paid: "Lunas",
  partial: "Sebagian",
  unpaid: "Belum lunas",
  // hewan qurban
  available: "Tersedia",
  assigned: "Ditugaskan",
  slaughtered: "Disembelih",
  distributed: "Didistribusikan",
  // distribusi daging
  delivered: "Terkirim",
  in_progress: "Sedang berjalan",
  scheduled: "Dijadwalkan",
  // wakaf
  pledged: "Komitmen",
  received: "Diterima",
  allocated: "Dialokasikan",
  // jamaah
  deceased: "Wafat",
  moved: "Pindah",
  // kondisi inventaris
  baik: "Baik",
  perlu_perbaikan: "Perlu perbaikan",
  rusak: "Rusak",
  rusak_ringan: "Rusak ringan",
  rusak_berat: "Rusak berat",
  maintenance: "Perawatan",
  // jenis keuangan
  income: "Pemasukan",
  expense: "Pengeluaran",
}

const normalize = (value) => String(value ?? "").trim().toLowerCase()

/**
 * Terjemahkan status/kode enum menjadi label Bahasa Indonesia.
 * Nilai yang tidak dikenal dikembalikan apa adanya agar tidak menghilangkan informasi.
 */
export const statusLabel = (value, fallback = "-") => {
  const key = normalize(value)
  if (!key) return fallback
  return STATUS_LABELS[key] ?? String(value)
}

/** Label status distribusi daging qurban. */
export const distributionStatusLabel = (value) => statusLabel(value)

/** Label jenis transaksi keuangan (pemasukan/pengeluaran). */
export const entryTypeLabel = (value) => {
  const key = normalize(value)
  if (key === "income") return "Pemasukan"
  if (key === "expense") return "Pengeluaran"
  return value ?? "-"
}
