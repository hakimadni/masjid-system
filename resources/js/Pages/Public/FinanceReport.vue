<script setup>
import { computed } from "vue"
import { Head, Link } from "@inertiajs/vue3"
import PublicLayout from "@/Layouts/PublicLayout.vue"
import {
  ArrowLeft,
  ArrowDownLeft,
  ArrowUpRight,
  Wallet,
  AlertTriangle,
  ReceiptText,
  TrendingUp,
  Building2,
  Banknote,
} from "lucide-vue-next"

const props = defineProps({
  mosque: { type: Object, default: null },
  financeData: { type: Object, default: null },
  error: { type: String, default: null },
})

const formatCurrency = (value) =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(value || 0))

const formatMonth = (item) => {
  if (!item) return "-"
  const months = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agt", "Sep", "Okt", "Nov", "Des"]
  return `${months[item.month - 1]} ${item.year}`
}

const expenseColors = [
  "bg-rose-500",
  "bg-amber-500",
  "bg-orange-500",
  "bg-purple-500",
  "bg-sky-500",
  "bg-stone-400",
]

const incomeColors = [
  "bg-emerald-600",
  "bg-teal-500",
  "bg-lime-500",
  "bg-sky-500",
  "bg-indigo-500",
  "bg-stone-400",
]

const maxMonthlyVal = computed(() => {
  const list = props.financeData?.monthly ?? []
  let max = 0
  for (const m of list) {
    max = Math.max(max, Number(m.income || 0), Number(m.expense || 0))
  }
  return max > 0 ? max : 1
})

const barHeight = (val) => {
  const n = Number(val || 0)
  if (n <= 0) return "0%"
  return `${Math.max(8, Math.round((n / maxMonthlyVal.value) * 100))}%`
}
</script>

<template>
  <Head :title="'Transparansi Keuangan - ' + (mosque?.name || 'MasjidOS')" />

  <PublicLayout :mosque="mosque">
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-12 space-y-8">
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
          <ReceiptText class="h-3.5 w-3.5" />
          <span>Laporan Kas Terbuka • 12 Bulan Terakhir</span>
        </div>
        <h1 class="text-3xl font-bold tracking-tight text-stone-900 dark:text-stone-100 sm:text-4xl">
          Statistik &amp; Transparansi Keuangan
        </h1>
        <p class="mx-auto mt-3 max-w-2xl text-sm leading-relaxed text-stone-600 dark:text-stone-300 sm:text-base">
          Rincian saldo, arus kas bulanan, serta alokasi pemasukan dan pengeluaran per kategori {{ mosque?.name || 'masjid kami' }}.
        </p>
      </div>

      <!-- Error Notice -->
      <div
        v-if="error"
        class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300"
      >
        <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0" />
        <p class="text-sm font-medium leading-relaxed sm:text-base">{{ error }}</p>
      </div>

      <div v-else class="space-y-8">
        <!-- 4 Summary KPI Cards -->
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <div class="rounded-2xl border border-emerald-200/90 bg-emerald-50/70 p-5 dark:border-emerald-900/50 dark:bg-emerald-950/40">
            <div class="flex items-center justify-between gap-2">
              <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-400">
                Total Saldo Kas
              </p>
              <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-emerald-700 dark:bg-[#171E26] dark:text-emerald-400">
                <Wallet class="h-4 w-4" />
              </div>
            </div>
            <p class="mt-3 text-2xl font-bold tabular-nums text-emerald-800 dark:text-emerald-300">
              {{ formatCurrency(financeData?.totals?.balance || 0) }}
            </p>
            <p class="mt-1 text-xs text-emerald-700/80 dark:text-emerald-400/80">
              Seluruh akun kas &amp; bank aktif
            </p>
          </div>

          <div class="rounded-2xl border border-stone-200/90 bg-white p-5 dark:border-slate-800 dark:bg-[#171E26]">
            <div class="flex items-center justify-between gap-2">
              <p class="text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                Pemasukan (12 Bln)
              </p>
              <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
                <ArrowDownLeft class="h-4 w-4" />
              </div>
            </div>
            <p class="mt-3 text-2xl font-bold tabular-nums text-emerald-700 dark:text-emerald-400">
              {{ formatCurrency(financeData?.totals?.income || 0) }}
            </p>
            <p class="mt-1 text-xs text-stone-500 dark:text-stone-400">
              {{ financeData?.totals?.income_tx_count || 0 }} transaksi masuk
            </p>
          </div>

          <div class="rounded-2xl border border-stone-200/90 bg-white p-5 dark:border-slate-800 dark:bg-[#171E26]">
            <div class="flex items-center justify-between gap-2">
              <p class="text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                Pengeluaran (12 Bln)
              </p>
              <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400">
                <ArrowUpRight class="h-4 w-4" />
              </div>
            </div>
            <p class="mt-3 text-2xl font-bold tabular-nums text-rose-600 dark:text-rose-400">
              {{ formatCurrency(financeData?.totals?.expense || 0) }}
            </p>
            <p class="mt-1 text-xs text-stone-500 dark:text-stone-400">
              {{ financeData?.totals?.expense_tx_count || 0 }} transaksi keluar
            </p>
          </div>

          <div class="rounded-2xl border border-stone-200/90 bg-white p-5 dark:border-slate-800 dark:bg-[#171E26]">
            <div class="flex items-center justify-between gap-2">
              <p class="text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                Surplus / Defisit
              </p>
              <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-stone-100 text-stone-700 dark:bg-slate-800 dark:text-stone-300">
                <TrendingUp class="h-4 w-4" />
              </div>
            </div>
            <p
              class="mt-3 text-2xl font-bold tabular-nums"
              :class="(financeData?.totals?.net_period ?? 0) >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
            >
              {{ (financeData?.totals?.net_period ?? 0) >= 0 ? '+' : '' }}{{ formatCurrency(financeData?.totals?.net_period ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-stone-500 dark:text-stone-400">
              Rasio serapan dana: {{ financeData?.totals?.absorption_pct ?? 0 }}%
            </p>
          </div>
        </section>

        <!-- Account Balances Strip -->
        <section v-if="financeData?.accounts?.length" class="space-y-3">
          <h2 class="text-sm font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
            Posisi Saldo Akun Kas &amp; Bank
          </h2>
          <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div
              v-for="(acc, idx) in financeData.accounts"
              :key="idx"
              class="flex items-center justify-between gap-4 rounded-2xl border border-stone-200/90 bg-white px-5 py-4 dark:border-slate-800 dark:bg-[#171E26]"
            >
              <div class="flex items-center gap-3 min-w-0">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
                  <Building2 v-if="acc.account_type === 'bank'" class="h-5 w-5" />
                  <Banknote v-else class="h-5 w-5" />
                </div>
                <div class="min-w-0">
                  <p class="truncate text-sm font-semibold text-stone-900 dark:text-stone-100">{{ acc.name }}</p>
                  <p class="text-xs text-stone-500 dark:text-stone-400">
                    {{ acc.account_type === 'bank' ? 'Rekening Bank' : 'Kas Tunai' }}
                  </p>
                </div>
              </div>
              <p class="shrink-0 text-sm font-bold tabular-nums text-stone-900 dark:text-emerald-400">
                {{ formatCurrency(acc.balance) }}
              </p>
            </div>
          </div>
        </section>

        <!-- Detailed Category Breakdown Cards -->
        <section class="grid gap-6 lg:grid-cols-2">
          <!-- Expense by Category -->
          <div class="rounded-2xl border border-stone-200/90 bg-white p-6 dark:border-slate-800 dark:bg-[#171E26] sm:p-7">
            <div class="mb-4 flex items-center justify-between gap-2">
              <div>
                <h2 class="flex items-center gap-2 text-lg font-bold text-stone-900 dark:text-stone-100">
                  <span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span>
                  <span>Pengeluaran per Kategori</span>
                </h2>
                <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">
                  Rincian pemanfaatan dana umat berdasarkan pos belanja
                </p>
              </div>
              <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold tabular-nums text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">
                {{ formatCurrency(financeData?.totals?.expense || 0) }}
              </span>
            </div>

            <!-- Multi-color Stacked Distribution Bar -->
            <div v-if="financeData?.expense_by_category?.length" class="mb-5 flex h-3 w-full overflow-hidden rounded-full bg-stone-100 dark:bg-slate-800">
              <div
                v-for="(cat, idx) in financeData.expense_by_category"
                :key="'exp-seg-' + cat.category"
                :class="expenseColors[idx % expenseColors.length]"
                :style="{ width: Math.max(2, cat.percentage ?? 0) + '%' }"
                :title="`${cat.category}: ${cat.percentage ?? 0}%`"
              ></div>
            </div>

            <div class="space-y-4">
              <div
                v-for="(cat, idx) in financeData?.expense_by_category"
                :key="cat.category"
                class="space-y-2 rounded-xl border border-stone-200/80 bg-stone-50/70 p-4 dark:border-slate-800 dark:bg-slate-900/40"
              >
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0">
                    <div class="flex items-center gap-2">
                      <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="expenseColors[idx % expenseColors.length]"></span>
                      <span class="truncate text-sm font-semibold text-stone-800 dark:text-stone-200">{{ cat.category }}</span>
                    </div>
                    <p class="mt-0.5 pl-4 text-xs text-stone-500 dark:text-stone-400">
                      {{ cat.count ?? 0 }} transaksi
                      <template v-if="cat.avg"> • rata-rata {{ formatCurrency(cat.avg) }}</template>
                    </p>
                  </div>
                  <div class="shrink-0 text-right">
                    <p class="text-sm font-bold tabular-nums text-rose-600 dark:text-rose-400">
                      {{ formatCurrency(cat.total) }}
                    </p>
                    <span class="inline-block rounded-full bg-rose-100/80 px-2 py-0.5 text-[11px] font-semibold tabular-nums text-rose-700 dark:bg-rose-950/50 dark:text-rose-300">
                      {{ cat.percentage ?? 0 }}%
                    </span>
                  </div>
                </div>
                <div class="h-2 w-full overflow-hidden rounded-full bg-stone-200/70 dark:bg-slate-800">
                  <div
                    class="h-full rounded-full transition-all"
                    :class="expenseColors[idx % expenseColors.length]"
                    :style="{ width: Math.max(3, cat.percentage ?? 0) + '%' }"
                  ></div>
                </div>
              </div>
              <p v-if="!financeData?.expense_by_category?.length" class="py-8 text-center text-sm text-stone-500 dark:text-stone-400">
                Belum ada data pengeluaran pada 12 bulan terakhir.
              </p>
            </div>
          </div>

          <!-- Income by Category -->
          <div class="rounded-2xl border border-stone-200/90 bg-white p-6 dark:border-slate-800 dark:bg-[#171E26] sm:p-7">
            <div class="mb-4 flex items-center justify-between gap-2">
              <div>
                <h2 class="flex items-center gap-2 text-lg font-bold text-stone-900 dark:text-stone-100">
                  <span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                  <span>Pemasukan per Kategori</span>
                </h2>
                <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">
                  Sumber penerimaan infaq, sedekah, dan dana umat
                </p>
              </div>
              <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold tabular-nums text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                {{ formatCurrency(financeData?.totals?.income || 0) }}
              </span>
            </div>

            <!-- Multi-color Stacked Distribution Bar -->
            <div v-if="financeData?.income_by_category?.length" class="mb-5 flex h-3 w-full overflow-hidden rounded-full bg-stone-100 dark:bg-slate-800">
              <div
                v-for="(cat, idx) in financeData.income_by_category"
                :key="'inc-seg-' + cat.category"
                :class="incomeColors[idx % incomeColors.length]"
                :style="{ width: Math.max(2, cat.percentage ?? 0) + '%' }"
                :title="`${cat.category}: ${cat.percentage ?? 0}%`"
              ></div>
            </div>

            <div class="space-y-4">
              <div
                v-for="(cat, idx) in financeData?.income_by_category"
                :key="cat.category"
                class="space-y-2 rounded-xl border border-stone-200/80 bg-stone-50/70 p-4 dark:border-slate-800 dark:bg-slate-900/40"
              >
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0">
                    <div class="flex items-center gap-2">
                      <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="incomeColors[idx % incomeColors.length]"></span>
                      <span class="truncate text-sm font-semibold text-stone-800 dark:text-stone-200">{{ cat.category }}</span>
                    </div>
                    <p class="mt-0.5 pl-4 text-xs text-stone-500 dark:text-stone-400">
                      {{ cat.count ?? 0 }} transaksi
                      <template v-if="cat.avg"> • rata-rata {{ formatCurrency(cat.avg) }}</template>
                    </p>
                  </div>
                  <div class="shrink-0 text-right">
                    <p class="text-sm font-bold tabular-nums text-emerald-700 dark:text-emerald-400">
                      {{ formatCurrency(cat.total) }}
                    </p>
                    <span class="inline-block rounded-full bg-emerald-100/80 px-2 py-0.5 text-[11px] font-semibold tabular-nums text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                      {{ cat.percentage ?? 0 }}%
                    </span>
                  </div>
                </div>
                <div class="h-2 w-full overflow-hidden rounded-full bg-stone-200/70 dark:bg-slate-800">
                  <div
                    class="h-full rounded-full transition-all"
                    :class="incomeColors[idx % incomeColors.length]"
                    :style="{ width: Math.max(3, cat.percentage ?? 0) + '%' }"
                  ></div>
                </div>
              </div>
              <p v-if="!financeData?.income_by_category?.length" class="py-8 text-center text-sm text-stone-500 dark:text-stone-400">
                Belum ada data pemasukan pada 12 bulan terakhir.
              </p>
            </div>
          </div>
        </section>

        <!-- Monthly Visual Bar Chart + History Table -->
        <section class="rounded-2xl border border-stone-200/90 bg-white p-6 dark:border-slate-800 dark:bg-[#171E26] sm:p-8 space-y-6">
          <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
              <h2 class="text-xl font-bold text-stone-900 dark:text-stone-100">Tren &amp; Riwayat Kas Bulanan</h2>
              <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">
                Perbandingan uang masuk, keluar, dan surplus/defisit setiap bulan
              </p>
            </div>
            <div class="flex items-center gap-4 text-xs font-medium text-stone-600 dark:text-stone-400">
              <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-600"></span> Pemasukan</span>
              <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-rose-500"></span> Pengeluaran</span>
            </div>
          </div>

          <!-- Pure CSS Vertical Bar Chart -->
          <div v-if="financeData?.monthly?.length" class="rounded-xl border border-stone-200/80 bg-stone-50/70 p-4 dark:border-slate-800 dark:bg-slate-900/40">
            <div class="flex h-44 items-end gap-3 overflow-x-auto pb-1">
              <div
                v-for="month in financeData.monthly"
                :key="'bar-' + month.year + '-' + month.month"
                class="flex min-w-[52px] flex-1 flex-col items-center justify-end gap-2 h-full"
              >
                <div class="flex w-full flex-1 items-end justify-center gap-1 border-b border-stone-200/90 pb-1 dark:border-slate-700">
                  <div
                    class="w-3 rounded-t bg-emerald-600 dark:bg-emerald-500 transition-all"
                    :style="{ height: barHeight(month.income) }"
                    :title="`Masuk: ${formatCurrency(month.income)}`"
                  ></div>
                  <div
                    class="w-3 rounded-t bg-rose-500 dark:bg-rose-400 transition-all"
                    :style="{ height: barHeight(month.expense) }"
                    :title="`Keluar: ${formatCurrency(month.expense)}`"
                  ></div>
                </div>
                <span class="whitespace-nowrap text-[11px] font-medium text-stone-600 dark:text-stone-400">
                  {{ formatMonth(month) }}
                </span>
              </div>
            </div>
          </div>

          <div class="overflow-x-auto rounded-xl border border-stone-200/90 dark:border-slate-800">
            <table class="w-full text-sm">
              <thead class="border-b border-stone-200/90 bg-stone-50 dark:border-slate-800 dark:bg-slate-900/60">
                <tr>
                  <th class="px-5 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-stone-600 dark:text-stone-300">
                    Bulan
                  </th>
                  <th class="px-5 py-3.5 text-right text-xs font-semibold uppercase tracking-wide text-stone-600 dark:text-stone-300">
                    Pemasukan
                  </th>
                  <th class="px-5 py-3.5 text-right text-xs font-semibold uppercase tracking-wide text-stone-600 dark:text-stone-300">
                    Pengeluaran
                  </th>
                  <th class="px-5 py-3.5 text-right text-xs font-semibold uppercase tracking-wide text-stone-600 dark:text-stone-300">
                    Surplus / Defisit
                  </th>
                </tr>
              </thead>
              <tbody class="divide-y divide-stone-200/70 dark:divide-slate-800">
                <tr
                  v-for="month in financeData?.monthly"
                  :key="`${month.year}-${month.month}`"
                  class="transition-colors hover:bg-stone-50/70 dark:hover:bg-slate-800/40"
                >
                  <td class="whitespace-nowrap px-5 py-4 font-semibold text-stone-900 dark:text-stone-100">
                    {{ formatMonth(month) }}
                  </td>
                  <td class="whitespace-nowrap px-5 py-4 text-right font-medium tabular-nums text-emerald-700 dark:text-emerald-400">
                    {{ formatCurrency(month.income) }}
                  </td>
                  <td class="whitespace-nowrap px-5 py-4 text-right font-medium tabular-nums text-rose-600 dark:text-rose-400">
                    {{ formatCurrency(month.expense) }}
                  </td>
                  <td
                    class="whitespace-nowrap px-5 py-4 text-right font-bold tabular-nums"
                    :class="(month.income - month.expense) >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
                  >
                    {{ formatCurrency(month.income - month.expense) }}
                  </td>
                </tr>
                <tr v-if="!financeData?.monthly?.length">
                  <td colspan="4" class="px-5 py-12 text-center text-sm text-stone-500 dark:text-stone-400">
                    Belum ada catatan pembukuan bulanan yang ditampilkan.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <!-- Recent Approved Expenses Table -->
        <section class="rounded-2xl border border-stone-200/90 bg-white p-6 dark:border-slate-800 dark:bg-[#171E26] sm:p-8">
          <div class="mb-5">
            <h2 class="text-xl font-bold text-stone-900 dark:text-stone-100">Rincian Pengeluaran Terbaru</h2>
            <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">
              Transaksi pengeluaran terakhir yang telah disetujui pengurus DKM
            </p>
          </div>

          <div v-if="financeData?.recent_expenses?.length" class="overflow-x-auto rounded-xl border border-stone-200/90 dark:border-slate-800">
            <table class="w-full text-sm">
              <thead class="border-b border-stone-200/90 bg-stone-50 dark:border-slate-800 dark:bg-slate-900/60">
                <tr>
                  <th class="px-5 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-stone-600 dark:text-stone-300">Tanggal</th>
                  <th class="px-5 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-stone-600 dark:text-stone-300">Keperluan</th>
                  <th class="px-5 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-stone-600 dark:text-stone-300">Kategori</th>
                  <th class="px-5 py-3.5 text-right text-xs font-semibold uppercase tracking-wide text-stone-600 dark:text-stone-300">Nominal</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-stone-200/70 dark:divide-slate-800">
                <tr
                  v-for="item in financeData.recent_expenses"
                  :key="item.id"
                  class="transition-colors hover:bg-stone-50/70 dark:hover:bg-slate-800/40"
                >
                  <td class="whitespace-nowrap px-5 py-3.5 text-stone-600 dark:text-stone-400">{{ item.date }}</td>
                  <td class="px-5 py-3.5 font-medium text-stone-900 dark:text-stone-100">{{ item.title }}</td>
                  <td class="whitespace-nowrap px-5 py-3.5">
                    <span class="rounded-full bg-stone-100 px-2.5 py-1 text-xs font-medium text-stone-700 dark:bg-slate-800 dark:text-stone-300">
                      {{ item.category }}
                    </span>
                  </td>
                  <td class="whitespace-nowrap px-5 py-3.5 text-right font-bold tabular-nums text-rose-600 dark:text-rose-400">
                    -{{ formatCurrency(item.amount) }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <p v-else class="py-10 text-center text-sm text-stone-500 dark:text-stone-400">
            Belum ada rincian pengeluaran yang dipublikasikan.
          </p>
        </section>
      </div>
    </div>
  </PublicLayout>
</template>
