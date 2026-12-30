<script setup>
import { Head, Link } from "@inertiajs/vue3"
import PublicLayout from "@/Layouts/PublicLayout.vue"
import { ArrowLeft, Calendar, MapPin } from "lucide-vue-next"

defineProps({
  mosque: { type: Object, default: null },
  events: { type: Object, required: true },
})
</script>

<template>
  <Head title="Kajian & Acara" />

  <PublicLayout :mosque="mosque">
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 space-y-6">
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
          Kajian &amp; Acara
        </h1>
        <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
          Ikuti jadwal kajian, majelis ilmu, dan kegiatan kebersamaan jamaah.
        </p>
      </div>

      <!-- Events Grid -->
      <div v-if="events.data?.length" class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
        <article
          v-for="event in events.data"
          :key="event.id"
          class="flex flex-col rounded-2xl border border-stone-200/90 bg-white p-6 dark:border-slate-800 dark:bg-[#171E26] transition-colors hover:border-emerald-300 dark:hover:border-emerald-800"
        >
          <div class="mb-3 inline-flex w-fit items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
            <Calendar class="h-3.5 w-3.5" />
            <span>{{ event.start_at || 'Jadwal menyusul' }}</span>
          </div>

          <h2 class="text-lg font-semibold leading-snug text-stone-900 dark:text-stone-100">
            {{ event.title }}
          </h2>

          <p class="mt-2.5 flex-1 text-sm leading-relaxed text-stone-600 dark:text-stone-300 line-clamp-3">
            {{ event.notes || event.description || event.excerpt || '-' }}
          </p>

          <div
            v-if="event.location"
            class="mt-4 flex items-center gap-1.5 border-t border-stone-100 pt-3.5 text-xs text-stone-500 dark:border-slate-800 dark:text-stone-400"
          >
            <MapPin class="h-3.5 w-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
            <span class="truncate">{{ event.location }}</span>
          </div>
        </article>
      </div>

      <!-- Empty State -->
      <div
        v-else
        class="rounded-2xl border border-stone-200/90 bg-white px-6 py-14 text-center dark:border-slate-800 dark:bg-[#171E26]"
      >
        <div class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-xl bg-stone-100 text-stone-500 dark:bg-slate-800 dark:text-stone-400">
          <Calendar class="h-5 w-5" />
        </div>
        <p class="text-sm font-medium text-stone-800 dark:text-stone-200">
          Belum ada kajian atau acara yang dijadwalkan.
        </p>
        <p class="mt-1 text-xs text-stone-500 dark:text-stone-400">
          Silakan kembali lagi nanti untuk melihat pembaruan kegiatan masjid.
        </p>
      </div>

      <!-- Pagination -->
      <nav
        v-if="events.links && events.links.length > 3"
        class="flex flex-wrap items-center justify-center gap-2 pt-2"
        aria-label="Navigasi halaman kajian"
      >
        <template v-for="(link, idx) in events.links" :key="idx">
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
