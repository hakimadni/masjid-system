<script setup>
import { Head, Link } from "@inertiajs/vue3"
import PublicLayout from "@/Layouts/PublicLayout.vue"
import { ArrowLeft, MapPin, Phone, Mail, FileText } from "lucide-vue-next"

defineProps({
  mosque: { type: Object, default: null },
})
</script>

<template>
  <Head title="Profil Masjid" />

  <PublicLayout :mosque="mosque">
    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 space-y-6">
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
          Profil Masjid
        </h1>
        <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
          Mengenal lebih dekat identitas, sejarah, dan informasi layanan masjid kami.
        </p>
      </div>

      <!-- Profile Card -->
      <section class="rounded-2xl border border-stone-200/90 bg-white p-6 sm:p-8 dark:border-slate-800 dark:bg-[#171E26]">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
          <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 text-white">
            <span class="text-3xl font-bold">م</span>
          </div>
          <div class="min-w-0">
            <h2 class="text-2xl font-bold tracking-tight text-stone-900 dark:text-stone-100">
              {{ mosque?.name || 'Nama Masjid' }}
            </h2>
            <p class="mt-1.5 flex items-start gap-1.5 text-sm text-stone-600 dark:text-stone-400">
              <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
              <span>{{ mosque?.address || 'Alamat belum diisi' }}</span>
            </p>
          </div>
        </div>

        <div
          v-if="mosque?.description"
          class="mt-8 border-t border-stone-100 pt-6 dark:border-slate-800"
        >
          <div class="mb-3 flex items-center gap-2">
            <FileText class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
            <h3 class="text-base font-semibold text-stone-900 dark:text-stone-100">Tentang Kami</h3>
          </div>
          <p class="whitespace-pre-line text-sm leading-relaxed text-stone-700 dark:text-stone-300">
            {{ mosque.description }}
          </p>
        </div>

        <div
          v-if="mosque?.phone || mosque?.email"
          class="mt-8 grid gap-4 border-t border-stone-100 pt-6 sm:grid-cols-2 dark:border-slate-800"
        >
          <div
            v-if="mosque?.phone"
            class="flex items-center gap-3 rounded-xl border border-stone-200/80 bg-[#FAF8F5] p-4 dark:border-slate-700/80 dark:bg-slate-800/50"
          >
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
              <Phone class="h-4 w-4" />
            </div>
            <div class="min-w-0">
              <p class="text-xs font-medium text-stone-500 dark:text-stone-400">Telepon</p>
              <a
                :href="`tel:${mosque.phone}`"
                class="block truncate text-sm font-semibold text-stone-900 hover:text-emerald-700 dark:text-stone-100 dark:hover:text-emerald-400"
              >
                {{ mosque.phone }}
              </a>
            </div>
          </div>

          <div
            v-if="mosque?.email"
            class="flex items-center gap-3 rounded-xl border border-stone-200/80 bg-[#FAF8F5] p-4 dark:border-slate-700/80 dark:bg-slate-800/50"
          >
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
              <Mail class="h-4 w-4" />
            </div>
            <div class="min-w-0">
              <p class="text-xs font-medium text-stone-500 dark:text-stone-400">Email</p>
              <a
                :href="`mailto:${mosque.email}`"
                class="block truncate text-sm font-semibold text-stone-900 hover:text-emerald-700 dark:text-stone-100 dark:hover:text-emerald-400"
              >
                {{ mosque.email }}
              </a>
            </div>
          </div>
        </div>
      </section>
    </div>
  </PublicLayout>
</template>
