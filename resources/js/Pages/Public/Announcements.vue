<script setup>
import { Head, Link } from "@inertiajs/vue3"
import PublicLayout from "@/Layouts/PublicLayout.vue"
import { ArrowLeft, Calendar, Megaphone } from "lucide-vue-next"

defineProps({
  mosque: { type: Object, default: null },
  announcements: { type: Object, required: true },
})

const formatDate = (dateStr) => {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  })
}
</script>

<template>
  <Head title="Pengumuman" />

  <PublicLayout :mosque="mosque">
    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 space-y-6">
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
          Pengumuman
        </h1>
        <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
          Pemberitahuan dan informasi resmi dari pengurus masjid untuk seluruh jamaah.
        </p>
      </div>

      <!-- Announcements List -->
      <div v-if="announcements.data?.length" class="space-y-4">
        <article
          v-for="announcement in announcements.data"
          :key="announcement.id"
          class="rounded-2xl border border-stone-200/90 bg-white p-6 dark:border-slate-800 dark:bg-[#171E26]"
        >
          <div class="flex items-start gap-3.5">
            <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
              <Megaphone class="h-4 w-4" />
            </div>
            <div class="min-w-0 flex-1">
              <h2 class="text-lg font-semibold leading-snug text-stone-900 dark:text-stone-100">
                {{ announcement.title }}
              </h2>
              <p class="mt-1 inline-flex items-center gap-1.5 text-xs text-stone-500 dark:text-stone-400">
                <Calendar class="h-3.5 w-3.5" />
                <span>{{ announcement.published_at || '-' }}</span>
              </p>
              <p class="mt-3.5 whitespace-pre-line text-sm leading-relaxed text-stone-700 dark:text-stone-300">
                {{ announcement.content || announcement.excerpt }}
              </p>
            </div>
          </div>
        </article>
      </div>

      <!-- Empty State -->
      <div
        v-else
        class="rounded-2xl border border-stone-200/90 bg-white px-6 py-14 text-center dark:border-slate-800 dark:bg-[#171E26]"
      >
        <div class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-xl bg-stone-100 text-stone-500 dark:bg-slate-800 dark:text-stone-400">
          <Megaphone class="h-5 w-5" />
        </div>
        <p class="text-sm font-medium text-stone-800 dark:text-stone-200">
          Belum ada pengumuman saat ini.
        </p>
        <p class="mt-1 text-xs text-stone-500 dark:text-stone-400">
          Informasi penting dari pengurus masjid akan ditampilkan di halaman ini.
        </p>
      </div>

      <!-- Pagination -->
      <nav
        v-if="announcements.links?.length > 3"
        class="flex flex-wrap items-center justify-center gap-2 pt-2"
        aria-label="Navigasi halaman pengumuman"
      >
        <template v-for="(link, idx) in announcements.links" :key="idx">
          <Link
            v-if="link.url"
            :href="link.url"
            :class="[
              'rounded-xl px-3.5 py-2 text-sm font-medium transition-colors',
              link.active
                ? 'bg-emerald-600 text-white'
                : 'border border-stone-200/90 bg-white text-stone-700 hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-[#171E26] dark:text-stone-300 dark:hover:border-emerald-700 dark:hover:text-emerald-400',
            ]"
            v-html="link.label"
          />
          <span
            v-else
            class="rounded-xl px-3.5 py-2 text-sm text-stone-400 dark:text-stone-600"
            v-html="link.label"
          />
        </template>
      </nav>
    </div>
  </PublicLayout>
</template>
