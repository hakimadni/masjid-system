<script setup>
import { computed } from "vue"
import { Head, Link, usePage } from "@inertiajs/vue3"
import {
  Plus,
  Minus,
  HandCoins,
  Coins,
  CalendarDays,
  Megaphone,
  Home,
  Users,
  Beef,
  ArrowRight,
  Clock,
} from "lucide-vue-next"
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import StatCard from "@/Components/qurban/StatCard.vue"
import Card from "@/Components/ui/card/Card.vue"
import Button from "@/Components/ui/button/Button.vue"
import EmptyState from "@/Components/ui/empty/EmptyState.vue"
import StatusBadge from "@/Components/ui/status/StatusBadge.vue"

import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  BarElement,
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
} from "chart.js"
import { Bar, Line } from "vue-chartjs"

ChartJS.register(CategoryScale, LinearScale, BarElement, PointElement, LineElement, Title, Tooltip, Legend)

const props = defineProps({
  can: {
    type: Object,
    default: () => ({
      finance_view: true,
      finance_create: true,
      donation_view: true,
      schedule_view: true,
      event_view: true,
      announcement_view: true,
      jamaah_view: true,
      qurban_view: true,
    }),
  },
  cards: { type: Array, required: true },
  financeChart: { type: Object, required: true },
  donationChart: { type: Object, required: true },
  recentFinance: { type: Array, required: true },
  recentDonations: { type: Array, required: true },
  upcomingSchedules: { type: Array, required: true },
  activeAnnouncements: { type: Array, required: true },
})

const page = usePage()
const user = computed(() => page.props.auth?.user ?? {})
const activeMosque = computed(() => page.props.auth?.active_mosque ?? null)
const prayerTimes = computed(() => page.props.prayer_times?.today ?? null)

const todayFormatted = computed(() =>
  new Intl.DateTimeFormat("id-ID", {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric",
  }).format(new Date())
)

const nextPrayerBadge = computed(() => {
  const pt = prayerTimes.value
  if (!pt) return null
  const nowStr = new Date().toTimeString().slice(0, 5)
  const order = [
    ["Subuh", pt.subuh],
    ["Dzuhur", pt.dzuhur],
    ["Ashar", pt.ashar],
    ["Maghrib", pt.maghrib],
    ["Isya", pt.isya],
  ]
  const upcoming = order.find(([, time]) => time && time >= nowStr) || order[0]
  return upcoming?.[1] ? `${upcoming[0]} ${upcoming[1]} WIB` : null
})

const formatCurrency = (value) =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(value || 0))

const formatValue = (card) => (card.type === "currency" ? formatCurrency(card.value) : card.value)

const findCardValue = (label) => props.cards.find((c) => c.label === label)?.value ?? 0
const cashBalance = computed(() => findCardValue("Saldo Kas"))
const monthlyIncome = computed(() => findCardValue("Pemasukan Bulan Ini"))
const monthlyExpense = computed(() => findCardValue("Pengeluaran Bulan Ini"))
const pendingCount = computed(() => findCardValue("Transaksi Menunggu"))

const quickModules = computed(() => {
  const items = [
    {
      show: props.can.donation_view,
      label: "Donasi & Infaq",
      desc: "Catat & konfirmasi donatur",
      href: route("donations.index"),
      icon: HandCoins,
      tint: "bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400",
    },
    {
      show: props.can.finance_view,
      label: "Zakat & Mustahik",
      desc: "Fitrah, mal & penyaluran",
      href: route("zakat.index"),
      icon: Coins,
      tint: "bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400",
    },
    {
      show: props.can.schedule_view,
      label: "Jadwal Shalat",
      desc: "Imam, muadzin & khatib",
      href: route("schedules.index"),
      icon: CalendarDays,
      tint: "bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-400",
    },
    {
      show: props.can.event_view,
      label: "Kegiatan Masjid",
      desc: "Kajian & acara warga",
      href: route("events.index"),
      icon: Home,
      tint: "bg-violet-50 text-violet-700 dark:bg-violet-950/60 dark:text-violet-400",
    },
    {
      show: props.can.announcement_view,
      label: "Pengumuman",
      desc: "Informasi untuk jamaah",
      href: route("announcements.index"),
      icon: Megaphone,
      tint: "bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-400",
    },
    {
      show: props.can.jamaah_view,
      label: "Data Jamaah",
      desc: "Direktori warga & mustahik",
      href: route("jamaahs.index"),
      icon: Users,
      tint: "bg-teal-50 text-teal-700 dark:bg-teal-950/60 dark:text-teal-400",
    },
    {
      show: props.can.qurban_view,
      label: "Qurban",
      desc: "Tabungan, hewan & daging",
      href: route("qurban.index"),
      icon: Beef,
      tint: "bg-orange-50 text-orange-700 dark:bg-orange-950/60 dark:text-orange-400",
    },
  ]
  return items.filter((i) => i.show)
})

const financeChartData = computed(() => ({
  labels: props.financeChart.labels,
  datasets: [
    {
      label: "Uang Masuk",
      backgroundColor: "#059669",
      data: props.financeChart.income,
      borderRadius: 6,
    },
    {
      label: "Uang Keluar",
      backgroundColor: "#E11D48",
      data: props.financeChart.expense,
      borderRadius: 6,
    },
  ],
}))

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: {
      position: "bottom",
      labels: { color: "#78716C", boxWidth: 12, usePointStyle: true },
    },
  },
  scales: {
    x: {
      ticks: { color: "#78716C" },
      grid: { display: false },
    },
    y: {
      beginAtZero: true,
      ticks: {
        color: "#78716C",
        callback: (val) => new Intl.NumberFormat("id-ID", { notation: "compact" }).format(val),
      },
      grid: { color: "rgba(120, 113, 108, 0.12)" },
    },
  },
}

const donationChartData = computed(() => {
  const colors = ["#059669", "#0284C7", "#D97706", "#7C3AED", "#0D9488"]
  return {
    labels: props.donationChart.labels,
    datasets: props.donationChart.datasets.map((ds, i) => ({
      ...ds,
      borderColor: colors[i % colors.length],
      backgroundColor: colors[i % colors.length],
      borderWidth: 2,
      tension: 0.3,
    })),
  }
})
</script>

<template>
  <Head title="Beranda Pengurus" />

  <AuthenticatedLayout title="Beranda Pengurus">
    <div class="space-y-6 w-full max-w-full min-w-0">
      <!-- Warm Amanah Greeting Header -->
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <p class="text-xs font-medium text-stone-500 dark:text-slate-400">
            {{ activeMosque?.name ?? "Masjid Kami" }} • {{ todayFormatted }}
          </p>
          <h2 class="mt-0.5 text-xl sm:text-2xl font-bold tracking-tight text-stone-900 dark:text-stone-100">
            Assalamu'alaikum, {{ user.name ?? "Pengurus" }}
          </h2>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <span
            v-if="nextPrayerBadge"
            class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/50 dark:text-emerald-300"
          >
            <Clock class="h-3.5 w-3.5" />
            <span>{{ nextPrayerBadge }}</span>
          </span>
          <Link
            v-if="can.finance_view && pendingCount > 0"
            :href="route('finance.pending')"
            class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100 transition dark:border-amber-800/60 dark:bg-amber-950/50 dark:text-amber-300"
          >
            <span>{{ pendingCount }} transaksi menunggu persetujuan</span>
            <ArrowRight class="h-3.5 w-3.5" />
          </Link>
        </div>
      </div>

      <!-- Warm Amanah Hero Section: Saldo Kas Masjid + Catatan Kas Terbaru -->
      <div v-if="can.finance_view" class="grid gap-4 lg:grid-cols-12">
        <Card class="lg:col-span-7 p-5 sm:p-6 flex flex-col justify-between">
          <div>
            <div class="flex flex-wrap items-center justify-between gap-2">
              <p class="text-xs font-medium text-stone-500 dark:text-slate-400">Saldo Kas Masjid Saat Ini</p>
              <Link :href="route('finance.index')" class="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                Lihat Buku Kas &rarr;
              </Link>
            </div>

            <p class="mt-1.5 text-3xl sm:text-4xl font-extrabold tracking-tight tabular-nums text-emerald-800 dark:text-emerald-300">
              {{ formatCurrency(cashBalance) }}
            </p>

            <div class="mt-4 grid grid-cols-2 gap-3 rounded-xl bg-[#FAF8F5] p-3 border border-stone-200/70 dark:bg-slate-800/50 dark:border-slate-700/60">
              <div>
                <p class="text-[11px] text-stone-500 dark:text-slate-400">Masuk Bulan Ini</p>
                <p class="mt-0.5 text-sm sm:text-base font-bold tabular-nums text-emerald-700 dark:text-emerald-400">
                  +{{ formatCurrency(monthlyIncome) }}
                </p>
              </div>
              <div>
                <p class="text-[11px] text-stone-500 dark:text-slate-400">Keluar Bulan Ini</p>
                <p class="mt-0.5 text-sm sm:text-base font-bold tabular-nums text-rose-600 dark:text-rose-400">
                  −{{ formatCurrency(monthlyExpense) }}
                </p>
              </div>
            </div>
          </div>

          <div v-if="can.finance_create" class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <Link :href="route('finance.index', { create: 'income' })" data-tour="income-card" class="block">
              <Button size="lg" class="w-full justify-center">
                <Plus class="h-4 w-4" />
                <span>Catat Uang Masuk</span>
              </Button>
            </Link>
            <Link :href="route('finance.index', { create: 'expense' })" data-tour="expense-card" class="block">
              <Button size="lg" variant="rose-outline" class="w-full justify-center">
                <Minus class="h-4 w-4" />
                <span>Catat Uang Keluar</span>
              </Button>
            </Link>
          </div>
        </Card>

        <!-- Clean Bank-Statement Style Recent Transactions -->
        <Card class="lg:col-span-5 p-5 flex flex-col">
          <div class="flex items-center justify-between gap-2 pb-3 border-b border-stone-100 dark:border-slate-800">
            <p class="text-sm font-bold text-stone-900 dark:text-stone-100">Catatan Kas Terbaru</p>
            <Link :href="route('finance.index')" class="text-xs font-medium text-stone-500 hover:text-emerald-700 dark:text-slate-400">
              Semua
            </Link>
          </div>

          <div v-if="recentFinance.length" class="divide-y divide-stone-100 dark:divide-slate-800 flex-1">
            <Link
              v-for="item in recentFinance"
              :key="item.id"
              :href="route('finance.show', item.id)"
              class="flex items-center justify-between gap-3 py-3 hover:bg-stone-50/80 -mx-2 px-2 rounded-lg transition dark:hover:bg-slate-800/50"
            >
              <div class="min-w-0">
                <p class="truncate text-sm font-medium text-stone-900 dark:text-stone-100">{{ item.title }}</p>
                <p class="text-xs text-stone-500 dark:text-slate-400">
                  {{ item.category || "Umum" }} • {{ item.transaction_date }}
                </p>
              </div>
              <div class="text-right shrink-0">
                <p
                  class="text-sm font-bold tabular-nums"
                  :class="item.entry_type === 'income' ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
                >
                  {{ item.entry_type === "income" ? "+" : "−" }}{{ formatCurrency(item.amount) }}
                </p>
                <span v-if="item.status !== 'approved'" class="text-[11px] text-amber-600 dark:text-amber-400">
                  {{ item.status === "pending" ? "Menunggu" : "Draf" }}
                </span>
              </div>
            </Link>
          </div>
          <div v-else class="py-6 flex-1 flex items-center justify-center">
            <p class="text-xs text-stone-500 dark:text-slate-400">Belum ada catatan pemasukan atau pengeluaran.</p>
          </div>
        </Card>
      </div>

      <!-- Menu Cepat Ramah Awam -->
      <div v-if="quickModules.length" data-tour="quick-modules">
        <p class="mb-2.5 text-xs font-semibold uppercase tracking-wider text-stone-500 dark:text-slate-400">
          Menu Cepat Pengurus
        </p>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
          <Link
            v-for="mod in quickModules"
            :key="mod.label"
            :href="mod.href"
            class="group flex items-center gap-3 rounded-2xl border border-stone-200/90 bg-white p-3.5 shadow-sm hover:border-emerald-300 hover:bg-emerald-50/30 transition dark:border-slate-800 dark:bg-[#171E26] dark:hover:border-emerald-700/60"
          >
            <div :class="['flex h-10 w-10 shrink-0 items-center justify-center rounded-xl', mod.tint]">
              <component :is="mod.icon" class="h-5 w-5" />
            </div>
            <div class="min-w-0">
              <p class="truncate text-sm font-semibold text-stone-900 group-hover:text-emerald-800 dark:text-stone-100 dark:group-hover:text-emerald-300">
                {{ mod.label }}
              </p>
              <p class="truncate text-xs text-stone-500 dark:text-slate-400">{{ mod.desc }}</p>
            </div>
          </Link>
        </div>
      </div>

      <!-- Ringkasan Angka (Stat Cards) -->
      <div data-tour="summary-cards" class="w-full min-w-0">
        <p class="mb-2.5 text-xs font-semibold uppercase tracking-wider text-stone-500 dark:text-slate-400">
          Ringkasan Masjid
        </p>
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
          <StatCard v-for="card in cards" :key="card.label" :title="card.label" :value="formatValue(card)" />
        </div>
      </div>

      <!-- Grafik Kas & Donasi -->
      <div v-if="can.finance_view || can.donation_view" class="grid gap-4 xl:grid-cols-2">
        <Card v-if="can.finance_view" class="p-0">
          <div class="border-b border-stone-200/80 dark:border-slate-800 px-5 py-3.5">
            <p class="text-sm font-bold text-stone-900 dark:text-stone-100">Perbandingan Uang Masuk &amp; Keluar (6 Bulan)</p>
          </div>
          <div class="p-5 h-[290px]">
            <Bar :data="financeChartData" :options="chartOptions" />
          </div>
        </Card>

        <Card v-if="can.donation_view" class="p-0">
          <div class="border-b border-stone-200/80 dark:border-slate-800 px-5 py-3.5">
            <p class="text-sm font-bold text-stone-900 dark:text-stone-100">Perkembangan Donasi per Program (6 Bulan)</p>
          </div>
          <div class="p-5 h-[290px]">
            <Line :data="donationChartData" :options="chartOptions" />
          </div>
        </Card>
      </div>

      <!-- Panel Bawah: Donasi, Jadwal, Pengumuman -->
      <div class="grid gap-4 lg:grid-cols-3">
        <Card v-if="can.donation_view" class="p-0">
          <div class="flex items-center justify-between border-b border-stone-200/80 dark:border-slate-800 px-5 py-3.5">
            <p class="text-sm font-bold text-stone-900 dark:text-stone-100">Donasi Terbaru</p>
            <Link :href="route('donations.index')" class="text-xs font-medium text-emerald-700 hover:underline dark:text-emerald-400">Lihat</Link>
          </div>
          <div class="p-4 space-y-2.5">
            <EmptyState v-if="!recentDonations.length" title="Belum ada donasi" description="Catatan donasi masuk akan muncul di sini." />
            <div
              v-for="item in recentDonations"
              :key="item.id"
              class="flex items-center justify-between gap-3 rounded-xl border border-stone-200/80 px-3.5 py-2.5 dark:border-slate-800"
            >
              <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-stone-900 dark:text-stone-100">{{ item.donor_name }}</p>
                <p class="truncate text-xs text-stone-500 dark:text-slate-400">{{ item.campaign }}</p>
              </div>
              <div class="text-right shrink-0">
                <p class="text-sm font-bold tabular-nums text-emerald-700 dark:text-emerald-400">{{ formatCurrency(item.amount) }}</p>
                <StatusBadge :status="item.status" />
              </div>
            </div>
          </div>
        </Card>

        <Card class="p-0" :class="can.donation_view ? '' : 'lg:col-span-2'">
          <div class="flex items-center justify-between border-b border-stone-200/80 dark:border-slate-800 px-5 py-3.5">
            <p class="text-sm font-bold text-stone-900 dark:text-stone-100">Jadwal Petugas Terdekat</p>
            <Link v-if="can.schedule_view" :href="route('schedules.index')" class="text-xs font-medium text-emerald-700 hover:underline dark:text-emerald-400">Kelola</Link>
          </div>
          <div class="p-4 space-y-2.5">
            <EmptyState v-if="!upcomingSchedules.length" title="Belum ada jadwal" description="Jadwal shalat & petugas terdekat akan tampil di sini." />
            <div
              v-for="item in upcomingSchedules"
              :key="item.id"
              class="rounded-xl border border-stone-200/80 px-3.5 py-2.5 dark:border-slate-800"
            >
              <div class="flex items-start justify-between gap-2">
                <p class="text-sm font-semibold text-stone-900 dark:text-stone-100">{{ item.title }}</p>
                <StatusBadge :status="item.status" />
              </div>
              <p class="mt-0.5 text-xs text-stone-500 dark:text-slate-400">{{ item.subtitle || "-" }}</p>
              <p class="mt-1.5 text-xs font-medium text-stone-700 dark:text-slate-300">{{ item.scheduled_at }}</p>
            </div>
          </div>
        </Card>

        <Card class="p-0">
          <div class="flex items-center justify-between border-b border-stone-200/80 dark:border-slate-800 px-5 py-3.5">
            <p class="text-sm font-bold text-stone-900 dark:text-stone-100">Pengumuman Aktif</p>
            <Link v-if="can.announcement_view" :href="route('announcements.index')" class="text-xs font-medium text-emerald-700 hover:underline dark:text-emerald-400">Kelola</Link>
          </div>
          <div class="p-4 space-y-2.5">
            <EmptyState v-if="!activeAnnouncements.length" title="Belum ada pengumuman" description="Pengumuman aktif akan tampil di sini." />
            <div
              v-for="item in activeAnnouncements"
              :key="item.id"
              class="rounded-xl border border-stone-200/80 px-3.5 py-2.5 dark:border-slate-800"
            >
              <p class="text-sm font-semibold text-stone-900 dark:text-stone-100">{{ item.title }}</p>
              <p class="mt-1 text-xs text-stone-500 dark:text-slate-400">{{ item.published_at || "Dipublikasikan" }}</p>
            </div>
          </div>
        </Card>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
