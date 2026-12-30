<script setup>
import { Head, Link } from "@inertiajs/vue3"
import PublicLayout from "@/Layouts/PublicLayout.vue"
import { ArrowLeft, MapPin, Phone, Mail, MessageCircle } from "lucide-vue-next"

defineProps({
  mosque: { type: Object, default: null },
  show_contact: { type: Boolean, default: true },
})
</script>

<template>
  <Head title="Kontak" />

  <PublicLayout :mosque="mosque">
    <div class="mx-auto max-w-2xl px-4 py-8 sm:px-6 space-y-6">
      <!-- Page Header -->
      <div>
        <Link
          href="/portal"
          class="inline-flex items-center gap-1.5 text-sm font-medium text-stone-500 hover:text-emerald-700 dark:text-stone-400 dark:hover:text-emerald-400 transition-colors"
        >
          <ArrowLeft class="h-4 w-4" />
          <span>Kembali ke Beranda</span>
        </Link>
        <h1 class="mt-2 text-2xl sm:text-3xl font-bold tracking-tight text-stone-900 dark:text-stone-100">
          Kontak Masjid
        </h1>
        <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
          Hubungi pengurus untuk pertanyaan, saran, atau koordinasi kegiatan jamaah.
        </p>
      </div>

      <!-- Contact Card -->
      <section class="rounded-2xl border border-stone-200/90 bg-white p-6 sm:p-8 dark:border-slate-800 dark:bg-[#171E26]">
        <h2 class="text-xl font-semibold text-stone-900 dark:text-stone-100">
          {{ mosque?.name || 'Masjid Kami' }}
        </h2>

        <div v-if="show_contact" class="mt-6 space-y-4">
          <div class="flex items-start gap-3.5 rounded-xl border border-stone-200/80 bg-[#FAF8F5] p-4 dark:border-slate-700/80 dark:bg-slate-800/50">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
              <MapPin class="h-4 w-4" />
            </div>
            <div>
              <p class="text-xs font-medium text-stone-500 dark:text-stone-400">Alamat</p>
              <p class="mt-0.5 text-sm font-medium text-stone-900 dark:text-stone-100">
                {{ mosque?.address || 'Belum diisi' }}
              </p>
            </div>
          </div>

          <div
            v-if="mosque?.phone"
            class="flex items-start gap-3.5 rounded-xl border border-stone-200/80 bg-[#FAF8F5] p-4 dark:border-slate-700/80 dark:bg-slate-800/50"
          >
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
              <Phone class="h-4 w-4" />
            </div>
            <div>
              <p class="text-xs font-medium text-stone-500 dark:text-stone-400">Telepon</p>
              <a
                :href="`tel:${mosque.phone}`"
                class="mt-0.5 block text-sm font-medium text-stone-900 hover:text-emerald-700 dark:text-stone-100 dark:hover:text-emerald-400"
              >
                {{ mosque.phone }}
              </a>
            </div>
          </div>

          <div
            v-if="mosque?.email"
            class="flex items-start gap-3.5 rounded-xl border border-stone-200/80 bg-[#FAF8F5] p-4 dark:border-slate-700/80 dark:bg-slate-800/50"
          >
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
              <Mail class="h-4 w-4" />
            </div>
            <div>
              <p class="text-xs font-medium text-stone-500 dark:text-stone-400">Email</p>
              <a
                :href="`mailto:${mosque.email}`"
                class="mt-0.5 block text-sm font-medium text-stone-900 hover:text-emerald-700 dark:text-stone-100 dark:hover:text-emerald-400"
              >
                {{ mosque.email }}
              </a>
            </div>
          </div>
        </div>

        <div
          v-else
          class="mt-5 rounded-xl border border-stone-200/80 bg-[#FAF8F5] px-4 py-6 text-center text-sm text-stone-600 dark:border-slate-700/80 dark:bg-slate-800/50 dark:text-stone-400"
        >
          Informasi kontak belum ditampilkan secara publik.
        </div>

        <div class="mt-6 flex items-start gap-2.5 border-t border-stone-100 pt-5 text-xs text-stone-500 dark:border-slate-800 dark:text-stone-400">
          <MessageCircle class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
          <p>
            Untuk informasi lebih lanjut atau koordinasi kegiatan, silakan hubungi pengurus masjid.
          </p>
        </div>
      </section>
    </div>
  </PublicLayout>
</template>
