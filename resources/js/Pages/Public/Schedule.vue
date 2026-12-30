<script setup>
import { Head, Link } from "@inertiajs/vue3"
import PublicLayout from "@/Layouts/PublicLayout.vue"
import { ArrowLeft, Monitor, Clock, Users, CalendarCheck } from "lucide-vue-next"

defineProps({
  mosque: { type: Object, default: null },
  todayPrayerTimes: { type: Object, default: null },
  prayerSchedules: { type: Array, default: () => [] },
  serviceSchedules: { type: Array, default: () => [] },
})
</script>

<template>
  <Head title="Jadwal Shalat & Kegiatan" />

  <PublicLayout :mosque="mosque">
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 space-y-6">
      <!-- Page Header -->
      <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <Link
            href="/portal"
            class="inline-flex items-center gap-1.5 text-sm font-medium text-stone-500 hover:text-emerald-700 dark:text-stone-400 dark:hover:text-emerald-400 transition-colors"
          >
            <ArrowLeft class="h-4 w-4" />
            <span>Kembali ke Beranda</span>
          </Link>
          <h1 class="mt-2 text-2xl sm:text-3xl font-bold tracking-tight text-stone-900 dark:text-stone-100">
            Jadwal Shalat &amp; Petugas
          </h1>
          <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
            Informasi waktu shalat hari ini serta jadwal imam, muadzin, khatib, dan petugas kegiatan.
          </p>
        </div>

        <Link
          href="/jadwal-shalat"
          class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition-colors"
        >
          <Monitor class="h-4 w-4" />
          <span>Buka Layar TV</span>
        </Link>
      </div>

      <!-- Today Prayer Times -->
      <section
        v-if="todayPrayerTimes"
        class="rounded-2xl border border-stone-200/90 bg-white p-6 dark:border-slate-800 dark:bg-[#171E26]"
      >
        <div class="mb-5 flex items-center gap-2.5">
          <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
            <Clock class="h-5 w-5" />
          </div>
          <div>
            <h2 class="text-lg font-semibold text-stone-900 dark:text-stone-100">Waktu Shalat Hari Ini</h2>
            <p class="text-xs text-stone-500 dark:text-stone-400">Diperbarui sesuai lokasi masjid</p>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 md:grid-cols-7">
          <div
            v-for="(time, name) in todayPrayerTimes"
            :key="name"
            class="rounded-xl border border-stone-200/80 bg-[#FAF8F5] p-4 text-center dark:border-slate-700/80 dark:bg-slate-800/50"
          >
            <p class="text-xs font-medium uppercase tracking-wide text-stone-500 dark:text-stone-400">
              {{ name }}
            </p>
            <p class="mt-1.5 text-lg font-bold tabular-nums text-emerald-700 dark:text-emerald-400">
              {{ time }}
            </p>
          </div>
        </div>
      </section>

      <!-- Imam / Muadzin / Khatib Schedules -->
      <section class="rounded-2xl border border-stone-200/90 bg-white p-6 dark:border-slate-800 dark:bg-[#171E26]">
        <div class="mb-5 flex items-center gap-2.5">
          <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
            <Users class="h-5 w-5" />
          </div>
          <div>
            <h2 class="text-lg font-semibold text-stone-900 dark:text-stone-100">Jadwal Imam, Muadzin &amp; Khatib</h2>
            <p class="text-xs text-stone-500 dark:text-stone-400">Daftar petugas ibadah yang telah dipublikasikan pengurus</p>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-stone-200 dark:border-slate-700 text-left text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                <th class="py-3 pr-4">Tanggal</th>
                <th class="py-3 pr-4">Shalat</th>
                <th class="py-3 pr-4">Imam</th>
                <th class="py-3 pr-4">Muadzin</th>
                <th class="py-3">Khatib</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-stone-100 dark:divide-slate-800">
              <tr
                v-for="schedule in prayerSchedules"
                :key="schedule.id"
                class="text-stone-700 dark:text-stone-300"
              >
                <td class="py-3 pr-4 font-medium whitespace-nowrap text-stone-900 dark:text-stone-100">
                  {{ schedule.schedule_date || '-' }}
                </td>
                <td class="py-3 pr-4 capitalize whitespace-nowrap">
                  {{ schedule.prayer_name || '-' }}
                  <span v-if="schedule.prayer_time" class="ml-1 text-xs tabular-nums text-stone-500 dark:text-stone-400">
                    ({{ schedule.prayer_time }})
                  </span>
                </td>
                <td class="py-3 pr-4">{{ schedule.imam_name || '-' }}</td>
                <td class="py-3 pr-4">{{ schedule.muadzin_name || '-' }}</td>
                <td class="py-3">{{ schedule.khatib_name || '-' }}</td>
              </tr>
              <tr v-if="!prayerSchedules.length">
                <td colspan="5" class="py-10 text-center text-sm text-stone-500 dark:text-stone-400">
                  Belum ada jadwal imam/petugas yang dipublikasikan.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Service Schedules -->
      <section class="rounded-2xl border border-stone-200/90 bg-white p-6 dark:border-slate-800 dark:bg-[#171E26]">
        <div class="mb-5 flex items-center gap-2.5">
          <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
            <CalendarCheck class="h-5 w-5" />
          </div>
          <div>
            <h2 class="text-lg font-semibold text-stone-900 dark:text-stone-100">Jadwal Petugas &amp; Kegiatan</h2>
            <p class="text-xs text-stone-500 dark:text-stone-400">Penugasan dan agenda layanan jamaah mendatang</p>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-stone-200 dark:border-slate-700 text-left text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                <th class="py-3 pr-4">Waktu</th>
                <th class="py-3 pr-4">Agenda</th>
                <th class="py-3 pr-4">Petugas</th>
                <th class="py-3">Lokasi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-stone-100 dark:divide-slate-800">
              <tr
                v-for="schedule in serviceSchedules"
                :key="schedule.id"
                class="text-stone-700 dark:text-stone-300"
              >
                <td class="py-3 pr-4 font-medium whitespace-nowrap text-stone-900 dark:text-stone-100">
                  {{ schedule.scheduled_at || '-' }}
                </td>
                <td class="py-3 pr-4">{{ schedule.title || '-' }}</td>
                <td class="py-3 pr-4">
                  {{ schedule.person_name || '-' }}
                  <span
                    v-if="schedule.role_type"
                    class="ml-1.5 inline-flex items-center rounded-md bg-emerald-50 px-1.5 py-0.5 text-[11px] font-medium uppercase text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400"
                  >
                    {{ schedule.role_type }}
                  </span>
                </td>
                <td class="py-3">{{ schedule.location || '-' }}</td>
              </tr>
              <tr v-if="!serviceSchedules.length">
                <td colspan="4" class="py-10 text-center text-sm text-stone-500 dark:text-stone-400">
                  Belum ada jadwal petugas yang dipublikasikan.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </PublicLayout>
</template>
