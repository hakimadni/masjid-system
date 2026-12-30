<script setup>
import { Head, Link } from "@inertiajs/vue3"
import PublicLayout from "@/Layouts/PublicLayout.vue"
import {
  Clock,
  CalendarDays,
  Wallet,
  ArrowDownLeft,
  ArrowUpRight,
  Megaphone,
  Phone,
  Mail,
  ArrowRight,
  HeartHandshake,
} from "lucide-vue-next"

const props = defineProps({
  mosque: { type: Object, required: true },
  todayPrayerTimes: { type: Object, default: null },
  upcomingEvents: { type: Array, default: () => [] },
  latestAnnouncements: { type: Array, default: () => [] },
  financeSummary: { type: Object, default: () => ({}) },
  settings: { type: Object, default: () => ({}) },
})

const formatCurrency = (value) =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(value || 0))

const formatEventDay = (startAt) => {
  if (!startAt) return "--"
  return String(startAt).substring(8, 10)
}

const formatEventMonth = (startAt) => {
  if (!startAt) return ""
  const date = new Date(startAt)
  if (Number.isNaN(date.getTime())) return ""
  return date.toLocaleString("id-ID", { month: "short" })
}

const formatEventTime = (startAt) => {
  if (!startAt) return "-"
  return `${String(startAt).substring(11, 16)} WIB`
}
</script>

<template>
  <Head :title="'Beranda - ' + (mosque?.name || 'MasjidOS')" />

  <PublicLayout :mosque="mosque" :settings="settings">
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14 space-y-12 sm:space-y-16">
      <!-- Warm Hero Section -->
      <section class="rounded-2xl border border-stone-200/90 bg-white px-6 py-12 text-center dark:border-slate-800 dark:bg-[#171E26] sm:px-10 sm:py-16">
        <div class="mx-auto mb-5 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-4 py-1.5 text-xs font-semibold text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-400">
          <HeartHandshake class="h-3.5 w-3.5" />
          <span>Portal Informasi Resmi Jamaah</span>
        </div>

        <h1 class="mx-auto max-w-3xl text-3xl font-bold tracking-tight text-stone-900 dark:text-stone-100 sm:text-5xl sm:leading-tight">
          Selamat Datang di {{ mosque?.name || 'Masjid Kami' }}
        </h1>

        <p class="mx-auto mt-4 max-w-2xl text-base leading-relaxed text-stone-600 dark:text-stone-300 sm:text-lg">
          {{ mosque?.description || 'Pusat ibadah, ilmu, dan kebersamaan umat. Dikelola dengan transparan, amanah, dan mudah diakses oleh seluruh jamaah.' }}
        </p>

        <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row sm:items-center">
          <Link
            v-if="settings?.show_donation_page !== false"
            href="/donasi"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-emerald-700"
          >
            <HeartHandshake class="h-4 w-4" />
            <span>Salurkan Donasi</span>
          </Link>
          <Link
            href="/jadwal"
            class="inline-flex items-center justify-center gap-2 rounded-xl border border-stone-200/90 bg-stone-50 px-6 py-3 text-sm font-semibold text-stone-800 transition-colors hover:border-emerald-300 hover:bg-emerald-50/50 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-800 dark:text-stone-100 dark:hover:border-emerald-700 dark:hover:text-emerald-400"
          >
            <Clock class="h-4 w-4" />
            <span>Lihat Jadwal Shalat</span>
          </Link>
        </div>
      </section>

      <!-- Prayer Times 7-Card Strip -->
      <section v-if="todayPrayerTimes && settings?.show_prayer_schedule !== false">
        <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
          <div class="flex items-center gap-2.5">
            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
              <Clock class="h-4.5 w-4.5" />
            </div>
            <div>
              <h2 class="text-xl font-bold text-stone-900 dark:text-stone-100">Waktu Shalat Hari Ini</h2>
              <p class="text-xs text-stone-500 dark:text-stone-400">Jadwal shalat harian untuk jamaah</p>
            </div>
          </div>
          <Link
            href="/jadwal"
            class="inline-flex items-center gap-1 text-sm font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300"
          >
            <span>Jadwal Lengkap</span>
            <ArrowRight class="h-4 w-4" />
          </Link>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 md:grid-cols-7">
          <div
            v-for="(time, name) in todayPrayerTimes"
            :key="name"
            class="rounded-2xl border border-stone-200/90 bg-white px-4 py-5 text-center transition-colors hover:border-emerald-300 dark:border-slate-800 dark:bg-[#171E26] dark:hover:border-emerald-800"
          >
            <p class="text-xs font-medium capitalize text-stone-500 dark:text-stone-400">
              {{ String(name).replace(/_/g, ' ') }}
            </p>
            <p class="mt-1.5 text-xl font-bold tabular-nums text-stone-900 dark:text-stone-100">
              {{ time }}
            </p>
          </div>
        </div>
      </section>

      <!-- Finance Transparency & Upcoming Events -->
      <section class="grid gap-6 lg:grid-cols-2">
        <!-- Transparansi Kas Masjid -->
        <div
          v-if="settings?.show_public_report !== false"
          class="flex flex-col rounded-2xl border border-stone-200/90 bg-white p-6 dark:border-slate-800 dark:bg-[#171E26] sm:p-7"
        >
          <div class="mb-6 flex items-start justify-between gap-4">
            <div class="flex items-center gap-3">
              <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
                <Wallet class="h-5 w-5" />
              </div>
              <div>
                <h2 class="text-xl font-bold text-stone-900 dark:text-stone-100">Transparansi Kas Masjid</h2>
                <p class="text-sm text-stone-500 dark:text-stone-400">Ringkasan dana umat terkini</p>
              </div>
            </div>
            <Link
              href="/laporan-keuangan"
              class="inline-flex shrink-0 items-center gap-1 text-sm font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300"
            >
              <span>Rincian</span>
              <ArrowRight class="h-4 w-4" />
            </Link>
          </div>

          <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/70 p-5 dark:border-emerald-900/50 dark:bg-emerald-950/40">
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-400">
              Total Saldo Kas
            </p>
            <p class="mt-1.5 text-3xl font-bold tabular-nums text-emerald-700 dark:text-emerald-400 sm:text-4xl">
              {{ formatCurrency(financeSummary?.balance) }}
            </p>
          </div>

          <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div class="rounded-2xl border border-stone-200/80 bg-stone-50 p-4 dark:border-slate-800 dark:bg-slate-900/50">
              <div class="flex items-center gap-1.5 text-xs font-medium text-stone-500 dark:text-stone-400">
                <ArrowDownLeft class="h-3.5 w-3.5 text-emerald-600 dark:text-emerald-400" />
                <span>Pemasukan</span>
              </div>
              <p class="mt-1.5 text-lg font-bold tabular-nums text-emerald-700 dark:text-emerald-400">
                {{ formatCurrency(financeSummary?.income_total) }}
              </p>
            </div>
            <div class="rounded-2xl border border-stone-200/80 bg-stone-50 p-4 dark:border-slate-800 dark:bg-slate-900/50">
              <div class="flex items-center gap-1.5 text-xs font-medium text-stone-500 dark:text-stone-400">
                <ArrowUpRight class="h-3.5 w-3.5 text-rose-600 dark:text-rose-400" />
                <span>Pengeluaran</span>
              </div>
              <p class="mt-1.5 text-lg font-bold tabular-nums text-rose-600 dark:text-rose-400">
                {{ formatCurrency(financeSummary?.expense_total) }}
              </p>
            </div>
          </div>
        </div>

        <!-- Kajian & Kegiatan Terdekat -->
        <div
          v-if="upcomingEvents.length && settings?.show_events !== false"
          class="flex flex-col rounded-2xl border border-stone-200/90 bg-white p-6 dark:border-slate-800 dark:bg-[#171E26] sm:p-7"
        >
          <div class="mb-6 flex items-start justify-between gap-4">
            <div class="flex items-center gap-3">
              <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
                <CalendarDays class="h-5 w-5" />
              </div>
              <div>
                <h2 class="text-xl font-bold text-stone-900 dark:text-stone-100">Kajian & Kegiatan Terdekat</h2>
                <p class="text-sm text-stone-500 dark:text-stone-400">Agenda belajar dan ibadah di masjid</p>
              </div>
            </div>
            <Link
              href="/kajian"
              class="inline-flex shrink-0 items-center gap-1 text-sm font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300"
            >
              <span>Semua</span>
              <ArrowRight class="h-4 w-4" />
            </Link>
          </div>

          <div class="space-y-3">
            <div
              v-for="event in upcomingEvents"
              :key="event.id"
              class="flex items-center gap-4 rounded-2xl border border-stone-200/80 bg-stone-50/70 p-4 dark:border-slate-800 dark:bg-slate-900/40"
            >
              <div class="flex h-13 w-13 shrink-0 flex-col items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400">
                <span class="text-lg font-bold leading-none tabular-nums">{{ formatEventDay(event.start_at) }}</span>
                <span class="mt-0.5 text-[10px] font-semibold uppercase">{{ formatEventMonth(event.start_at) }}</span>
              </div>
              <div class="min-w-0 flex-1">
                <p class="truncate text-base font-semibold text-stone-900 dark:text-stone-100">
                  {{ event.title }}
                </p>
                <p class="mt-1 flex items-center gap-1.5 text-sm text-stone-500 dark:text-stone-400">
                  <Clock class="h-3.5 w-3.5 shrink-0" />
                  <span class="tabular-nums">{{ formatEventTime(event.start_at) }}</span>
                </p>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Latest Announcements -->
      <section v-if="latestAnnouncements.length && settings?.show_announcements !== false">
        <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
          <div class="flex items-center gap-2.5">
            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
              <Megaphone class="h-4.5 w-4.5" />
            </div>
            <div>
              <h2 class="text-xl font-bold text-stone-900 dark:text-stone-100">Pengumuman Terbaru</h2>
              <p class="text-xs text-stone-500 dark:text-stone-400">Kabar dan pemberitahuan penting untuk jamaah</p>
            </div>
          </div>
          <Link
            href="/pengumuman"
            class="inline-flex items-center gap-1 text-sm font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300"
          >
            <span>Lihat Semua</span>
            <ArrowRight class="h-4 w-4" />
          </Link>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
          <article
            v-for="announcement in latestAnnouncements"
            :key="announcement.id"
            class="flex flex-col rounded-2xl border border-stone-200/90 bg-white p-6 transition-colors hover:border-emerald-300 dark:border-slate-800 dark:bg-[#171E26] dark:hover:border-emerald-800"
          >
            <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
              <Megaphone class="h-4.5 w-4.5" />
            </div>
            <h3 class="text-base font-bold text-stone-900 dark:text-stone-100">
              {{ announcement.title }}
            </h3>
            <p class="mt-2 text-sm leading-relaxed text-stone-600 line-clamp-3 dark:text-stone-400">
              {{ announcement.excerpt || announcement.content }}
            </p>
          </article>
        </div>
      </section>

      <!-- Calm Contact CTA Card -->
      <section v-if="settings?.show_contact !== false">
        <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/70 px-6 py-10 text-center dark:border-emerald-900/50 dark:bg-emerald-950/30 sm:px-10 sm:py-12">
          <h2 class="text-2xl font-bold text-stone-900 dark:text-stone-100 sm:text-3xl">
            Hubungi Pengurus Masjid
          </h2>
          <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-stone-600 dark:text-stone-300 sm:text-base">
            Ada pertanyaan seputar kegiatan, infaq, atau layanan keumatan? Pengurus kami siap membantu dengan senang hati.
          </p>

          <div class="mt-7 flex flex-wrap justify-center gap-3">
            <a
              v-if="mosque?.phone"
              :href="'tel:' + mosque.phone"
              class="inline-flex items-center gap-2 rounded-xl border border-stone-200/90 bg-white px-5 py-2.5 text-sm font-semibold text-stone-800 transition-colors hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-[#171E26] dark:text-stone-100 dark:hover:border-emerald-700 dark:hover:text-emerald-400"
            >
              <Phone class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
              <span class="tabular-nums">{{ mosque.phone }}</span>
            </a>

            <a
              v-if="mosque?.email"
              :href="'mailto:' + mosque.email"
              class="inline-flex items-center gap-2 rounded-xl border border-stone-200/90 bg-white px-5 py-2.5 text-sm font-semibold text-stone-800 transition-colors hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-[#171E26] dark:text-stone-100 dark:hover:border-emerald-700 dark:hover:text-emerald-400"
            >
              <Mail class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
              <span>{{ mosque.email }}</span>
            </a>

            <Link
              href="/kontak"
              class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-emerald-700"
            >
              <span>Halaman Kontak</span>
              <ArrowRight class="h-4 w-4" />
            </Link>
          </div>
        </div>
      </section>
    </div>
  </PublicLayout>
</template>
