<script setup>
import { Head, Link } from "@inertiajs/vue3"
import { ref, computed } from "vue"
import PublicLayout from "@/Layouts/PublicLayout.vue"
import {
  ArrowLeft,
  Landmark,
  Copy,
  Check,
  QrCode,
  MessageCircle,
  AlertCircle,
  HeartHandshake,
} from "lucide-vue-next"

const props = defineProps({
  mosque: { type: Object, default: null },
  settings: { type: Object, default: () => ({}) },
})

const copiedKey = ref(null)
const copyToClipboard = async (text, key) => {
  try {
    await navigator.clipboard.writeText(text)
    copiedKey.value = key
    setTimeout(() => {
      if (copiedKey.value === key) copiedKey.value = null
    }, 2000)
  } catch (err) {
    console.error("Failed to copy!", err)
  }
}

const bankAccounts = computed(() =>
  Array.isArray(props.settings?.bank_accounts) ? props.settings.bank_accounts : []
)

const whatsappUrl = computed(() => {
  if (!props.mosque?.phone) return null
  const digits = String(props.mosque.phone).replace(/[^0-9]/g, "")
  return digits ? `https://wa.me/${digits}` : null
})
</script>

<template>
  <Head :title="'Donasi - ' + (mosque?.name || 'MasjidOS')" />

  <PublicLayout :mosque="mosque" :settings="settings">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 sm:py-12 space-y-8">
      <!-- Back Link -->
      <div>
        <Link
          href="/portal"
          class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300"
        >
          <ArrowLeft class="h-4 w-4" />
          <span>Kembali ke Beranda</span>
        </Link>
      </div>

      <!-- Page Header -->
      <div class="text-center">
        <div class="mx-auto mb-4 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-4 py-1.5 text-xs font-semibold text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-400">
          <HeartHandshake class="h-3.5 w-3.5" />
          <span>Infaq, Sedekah & Wakaf</span>
        </div>
        <h1 class="text-3xl font-bold tracking-tight text-stone-900 dark:text-stone-100 sm:text-4xl">
          Salurkan Sedekah Anda
        </h1>
        <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-stone-600 dark:text-stone-300 sm:text-base">
          "Perumpamaan orang-orang yang menafkahkan hartanya di jalan Allah adalah serupa dengan sebutir benih yang menumbuhkan tujuh bulir..." (QS. Al-Baqarah: 261)
        </p>
      </div>

      <!-- Bank Transfer Accounts -->
      <section class="rounded-2xl border border-stone-200/90 bg-white p-6 dark:border-slate-800 dark:bg-[#171E26] sm:p-8">
        <div class="mb-6 flex items-center gap-3">
          <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
            <Landmark class="h-5 w-5" />
          </div>
          <div>
            <h2 class="text-xl font-bold text-stone-900 dark:text-stone-100">Transfer Bank Resmi</h2>
            <p class="text-sm text-stone-500 dark:text-stone-400">Pastikan nama penerima sesuai sebelum mengirim</p>
          </div>
        </div>

        <div v-if="bankAccounts.length" class="space-y-4">
          <div
            v-for="(account, idx) in bankAccounts"
            :key="idx"
            class="rounded-2xl border border-stone-200/90 bg-stone-50/70 p-5 dark:border-slate-800 dark:bg-slate-900/50 space-y-4"
          >
            <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
              <div>
                <p class="text-xs font-medium uppercase tracking-wide text-stone-500 dark:text-stone-400">
                  Bank Tujuan
                </p>
                <p class="text-lg font-bold text-stone-900 dark:text-stone-100">
                  {{ account.bank_name }}
                </p>
              </div>
              <div class="sm:text-right">
                <p class="text-xs font-medium uppercase tracking-wide text-stone-500 dark:text-stone-400">
                  Atas Nama
                </p>
                <p class="text-base font-semibold text-stone-800 dark:text-stone-200">
                  {{ account.account_holder }}
                </p>
              </div>
            </div>

            <div class="flex flex-col gap-3 rounded-xl border border-stone-200/90 bg-white p-4 dark:border-slate-700 dark:bg-[#171E26] sm:flex-row sm:items-center sm:justify-between">
              <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-wide text-stone-500 dark:text-stone-400">
                  Nomor Rekening
                </p>
                <p class="mt-1 break-all font-mono text-2xl font-bold tracking-wider tabular-nums text-emerald-700 dark:text-emerald-400">
                  {{ account.account_number }}
                </p>
              </div>

              <button
                type="button"
                @click="copyToClipboard(account.account_number, idx)"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition-colors"
                :class="
                  copiedKey === idx
                    ? 'bg-emerald-600 text-white'
                    : 'border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-400 dark:hover:bg-emerald-950/70'
                "
              >
                <Check v-if="copiedKey === idx" class="h-4 w-4" />
                <Copy v-else class="h-4 w-4" />
                <span>{{ copiedKey === idx ? 'Tersalin!' : 'Salin Nomor Rekening' }}</span>
              </button>
            </div>
          </div>
        </div>

        <div
          v-else
          class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center dark:border-amber-900/50 dark:bg-amber-950/30"
        >
          <div class="mx-auto mb-2 flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-400">
            <AlertCircle class="h-5 w-5" />
          </div>
          <p class="font-semibold text-amber-800 dark:text-amber-300">
            Informasi rekening resmi belum diatur oleh pengurus masjid.
          </p>
          <p class="mt-1.5 text-sm text-amber-700/90 dark:text-amber-300/80">
            Silakan hubungi pengurus melalui
            <Link href="/kontak" class="font-semibold underline underline-offset-2">halaman Kontak</Link>
            untuk memastikan rekening donasi yang sah.
          </p>
        </div>
      </section>

      <!-- QRIS Card (Optional) -->
      <section
        v-if="settings?.qris_info?.image_url"
        class="rounded-2xl border border-stone-200/90 bg-white p-6 text-center dark:border-slate-800 dark:bg-[#171E26] sm:p-8"
      >
        <div class="mb-5 flex flex-col items-center">
          <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
            <QrCode class="h-5 w-5" />
          </div>
          <h2 class="text-xl font-bold text-stone-900 dark:text-stone-100">Scan QRIS</h2>
          <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">
            Bisa dipindai dari aplikasi bank atau dompet digital Anda
          </p>
        </div>

        <div class="preserve-white inline-block rounded-2xl border border-stone-200 bg-white p-4">
          <img
            :src="settings.qris_info.image_url"
            alt="Kode QRIS Donasi Masjid"
            class="h-56 w-56 object-contain sm:h-64 sm:w-64"
          />
        </div>
      </section>

      <!-- Confirmation Steps -->
      <section class="rounded-2xl border border-emerald-200/80 bg-emerald-50/70 p-6 dark:border-emerald-900/50 dark:bg-emerald-950/30 sm:p-8">
        <h2 class="text-xl font-bold text-stone-900 dark:text-stone-100">
          Langkah Konfirmasi Donasi
        </h2>
        <p class="mt-1 text-sm text-stone-600 dark:text-stone-300">
          Agar infaq Anda tercatat dengan rapi di laporan kas masjid:
        </p>

        <ol class="mt-6 space-y-4">
          <li class="flex items-start gap-3.5">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-xs font-bold text-white">
              1
            </span>
            <p class="pt-0.5 text-sm leading-relaxed text-stone-700 dark:text-stone-200 sm:text-base">
              Lakukan transfer ke rekening resmi di atas atau pindai kode QRIS sesuai niat Anda.
            </p>
          </li>

          <li class="flex items-start gap-3.5">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-xs font-bold text-white">
              2
            </span>
            <p class="pt-0.5 text-sm leading-relaxed text-stone-700 dark:text-stone-200 sm:text-base">
              Jika tersedia, tulis keterangan <strong class="font-semibold text-stone-900 dark:text-stone-100">"Sedekah / Infaq"</strong> pada berita transfer.
            </p>
          </li>

          <li class="flex items-start gap-3.5">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-xs font-bold text-white">
              3
            </span>
            <div class="pt-0.5">
              <p class="text-sm leading-relaxed text-stone-700 dark:text-stone-200 sm:text-base">
                Simpan bukti transfer dan kirimkan ke pengurus melalui WhatsApp agar segera dicatat.
              </p>
              <a
                v-if="whatsappUrl"
                :href="whatsappUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="mt-3 inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-emerald-700"
              >
                <MessageCircle class="h-4 w-4" />
                <span>Konfirmasi via WhatsApp</span>
              </a>
            </div>
          </li>
        </ol>
      </section>
    </div>
  </PublicLayout>
</template>
