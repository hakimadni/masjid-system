<script setup>
import { Head, router, useForm } from "@inertiajs/vue3"
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import StatCard from "@/Components/qurban/StatCard.vue"
import Card from "@/Components/ui/card/Card.vue"
import Button from "@/Components/ui/button/Button.vue"
import DataTable from "@/Components/ui/table/DataTable.vue"
import EmptyState from "@/Components/ui/empty/EmptyState.vue"
import Input from "@/Components/ui/input/Input.vue"
import StatusBadge from "@/Components/ui/status/StatusBadge.vue"
import Download from "lucide-vue-next/dist/esm/icons/download.js"
import { entryTypeLabel } from "@/lib/labels"

// ChartJS imports
import { Bar, Line, Doughnut } from 'vue-chartjs'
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
  ArcElement
} from 'chart.js'

ChartJS.register(
  Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale, PointElement, LineElement, ArcElement
)

const chartOptionsCurrency = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { display: true, labels: { color: '#94a3b8' } },
    tooltip: {
      callbacks: {
        label: function(context) {
          let label = context.dataset.label || '';
          if (label) label += ': ';
          if (context.parsed.y !== null) {
            label += new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(context.parsed.y);
          }
          return label;
        }
      }
    }
  },
  scales: {
    x: {
      ticks: { color: '#94a3b8' },
      grid: { color: 'rgba(148, 163, 184, 0.12)' },
    },
    y: {
      ticks: {
        color: '#94a3b8',
        callback: function(value) {
          return new Intl.NumberFormat('id-ID', { notation: "compact" }).format(value);
        }
      },
      grid: { color: 'rgba(148, 163, 184, 0.12)' },
    }
  }
}

const chartOptionsPie = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { position: 'bottom', labels: { color: '#94a3b8' } }
  }
}

const props = defineProps({
  filters: { type: Object, required: true },
  summary: { type: Object, required: true },
  chartData: { type: Object, required: true },
  expenseByCategory: { type: Array, default: () => [] },
  incomeByCategory: { type: Array, default: () => [] },
  recentFinance: { type: Array, required: true },
  campaignBreakdown: { type: Array, required: true },
  upcomingEvents: { type: Array, required: true },
  assetConditions: { type: Array, required: true },
})

const expensePalette = ["bg-rose-500", "bg-amber-500", "bg-teal-600", "bg-indigo-500", "bg-violet-500", "bg-stone-400"]
const incomePalette = ["bg-emerald-600", "bg-teal-500", "bg-lime-500", "bg-sky-500", "bg-indigo-500", "bg-stone-400"]

const filterForm = useForm({
  start_date: props.filters.start_date ?? "",
  end_date: props.filters.end_date ?? "",
})

const applyFilters = () => {
  router.get(route("reports.index"), filterForm.data(), {
    preserveState: true,
    replace: true,
    preserveScroll: true,
  })
}

const exportUrl = (type = "keuangan") => {
  const url = new URL(route("reports.export"), window.location.origin)
  url.searchParams.set("type", type)
  if (filterForm.start_date) url.searchParams.set("start_date", filterForm.start_date)
  if (filterForm.end_date) url.searchParams.set("end_date", filterForm.end_date)
  return url.toString()
}

const formatCurrency = (value) =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(value || 0))
</script>

<template>
  <Head title="Laporan" />

  <AuthenticatedLayout title="Laporan">
    <div class="space-y-6">
      <Card class="p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <p class="text-sm font-semibold text-slate-900">Periode Laporan</p>
            <p class="mt-1 text-sm text-slate-500">Ringkasan lintas keuangan, donasi, agenda, jadwal, dan inventaris untuk pengurus inti.</p>
          </div>
          <div class="flex gap-2">
            <Input v-model="filterForm.start_date" type="date" />
            <Input v-model="filterForm.end_date" type="date" />
            <Button :disabled="filterForm.processing" @click="applyFilters">{{ filterForm.processing ? "Memuat..." : "Terapkan" }}</Button>
          </div>
        </div>
      </Card>

      <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <StatCard title="Pemasukan Disetujui" :value="formatCurrency(summary.income_total)" />
        <StatCard title="Pengeluaran Disetujui" :value="formatCurrency(summary.expense_total)" />
        <StatCard title="Donasi Terkonfirmasi" :value="formatCurrency(summary.donation_total)" />
        <StatCard title="Kegiatan Periode Ini" :value="summary.event_total" />
        <StatCard title="Total Inventaris" :value="summary.asset_total" />
        <StatCard title="Jadwal Periode Ini" :value="summary.schedule_total" />
      </div>

      <!-- Detailed Expense & Income Category Breakdown -->
      <div class="grid gap-6 xl:grid-cols-2">
        <Card class="p-0">
          <div class="border-b border-stone-200/90 px-5 py-4 dark:border-slate-800">
            <p class="text-sm font-semibold text-stone-900 dark:text-stone-100">Pengeluaran per Kategori</p>
            <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">Sebaran pos pengeluaran yang sudah disetujui pada periode terpilih</p>
          </div>
          <div class="space-y-4 p-5">
            <div v-if="expenseByCategory.length" class="grid gap-5 sm:grid-cols-5 sm:items-center">
              <div class="h-[190px] sm:col-span-2">
                <Doughnut v-if="chartData.pengeluaran_kategori" :data="chartData.pengeluaran_kategori" :options="chartOptionsPie" />
              </div>
              <div class="space-y-3 sm:col-span-3">
                <div v-for="(cat, idx) in expenseByCategory" :key="cat.category" class="space-y-1.5">
                  <div class="flex items-center justify-between gap-2 text-xs">
                    <span class="flex min-w-0 items-center gap-2 font-semibold text-stone-800 dark:text-stone-200">
                      <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="expensePalette[idx % expensePalette.length]"></span>
                      <span class="truncate">{{ cat.category }}</span>
                      <span class="font-normal text-stone-400">({{ cat.count }})</span>
                    </span>
                    <span class="shrink-0 font-bold tabular-nums text-rose-600 dark:text-rose-400">
                      {{ formatCurrency(cat.total) }} • {{ cat.percentage }}%
                    </span>
                  </div>
                  <div class="h-2 w-full overflow-hidden rounded-full bg-stone-100 dark:bg-slate-800">
                    <div
                      class="h-full rounded-full"
                      :class="expensePalette[idx % expensePalette.length]"
                      :style="{ width: Math.max(3, cat.percentage) + '%' }"
                    ></div>
                  </div>
                </div>
              </div>
            </div>
            <EmptyState
              v-else
              title="Belum ada pengeluaran"
              description="Pengeluaran yang disetujui pada periode ini akan dirinci per kategori di sini."
            />
          </div>
        </Card>

        <Card class="p-0">
          <div class="border-b border-stone-200/90 px-5 py-4 dark:border-slate-800">
            <p class="text-sm font-semibold text-stone-900 dark:text-stone-100">Pemasukan per Kategori</p>
            <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">Sumber penerimaan dana yang sudah disetujui pada periode terpilih</p>
          </div>
          <div class="space-y-3 p-5">
            <template v-if="incomeByCategory.length">
              <div v-for="(cat, idx) in incomeByCategory" :key="cat.category" class="space-y-1.5 rounded-xl border border-stone-200/80 bg-stone-50/70 p-3.5 dark:border-slate-800 dark:bg-slate-900/40">
                <div class="flex items-center justify-between gap-2 text-xs">
                  <span class="flex min-w-0 items-center gap-2 font-semibold text-stone-800 dark:text-stone-200">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="incomePalette[idx % incomePalette.length]"></span>
                    <span class="truncate">{{ cat.category }}</span>
                    <span class="font-normal text-stone-400">({{ cat.count }} transaksi)</span>
                  </span>
                  <span class="shrink-0 font-bold tabular-nums text-emerald-700 dark:text-emerald-400">
                    {{ formatCurrency(cat.total) }} • {{ cat.percentage }}%
                  </span>
                </div>
                <div class="h-2 w-full overflow-hidden rounded-full bg-stone-200/70 dark:bg-slate-800">
                  <div
                    class="h-full rounded-full"
                    :class="incomePalette[idx % incomePalette.length]"
                    :style="{ width: Math.max(3, cat.percentage) + '%' }"
                  ></div>
                </div>
              </div>
            </template>
            <EmptyState
              v-else
              title="Belum ada pemasukan"
              description="Pemasukan yang disetujui pada periode ini akan dirinci per kategori di sini."
            />
          </div>
        </Card>
      </div>

      <div class="grid gap-6 xl:grid-cols-2">
        <Card class="flex flex-col p-0">
          <div class="border-b border-slate-200 px-5 py-4">
            <p class="text-sm font-semibold text-slate-900">Tren Pemasukan & Pengeluaran</p>
            <p class="text-xs text-slate-500 mt-1">Grafik kinerja keuangan dalam 6 bulan terakhir</p>
          </div>
          <div class="flex-1 flex flex-col p-5">
            <div class="h-[250px] w-full mb-6">
                <Bar v-if="chartData.keuangan_bulanan" :data="chartData.keuangan_bulanan" :options="chartOptionsCurrency" />
            </div>
            <div class="mt-auto">
                <Button as="a" :href="exportUrl('keuangan')" variant="outline" class="w-full">
                    <Download class="mr-2 h-4 w-4" /> Unduh CSV Keuangan
                </Button>
            </div>
          </div>
        </Card>

        <Card class="flex flex-col p-0">
          <div class="border-b border-slate-200 px-5 py-4">
            <p class="text-sm font-semibold text-slate-900">Rincian Donasi per Program</p>
            <p class="text-xs text-slate-500 mt-1">Sebaran dana donasi per program (5 teratas)</p>
          </div>
          <div class="flex-1 flex flex-col p-5">
            <div class="h-[250px] w-full mb-6">
                <Doughnut v-if="chartData.donasi_campaign" :data="chartData.donasi_campaign" :options="chartOptionsPie" />
            </div>
            <div class="mt-auto">
                <Button as="a" :href="exportUrl('donasi')" variant="outline" class="w-full">
                    <Download class="mr-2 h-4 w-4" /> Unduh CSV Donasi
                </Button>
            </div>
          </div>
        </Card>
      </div>

      <div class="grid gap-6 xl:grid-cols-2">
        <Card class="flex flex-col p-0">
          <div class="border-b border-slate-200 px-5 py-4">
            <p class="text-sm font-semibold text-slate-900">Kondisi Inventaris Aset</p>
            <p class="text-xs text-slate-500 mt-1">Rangkuman kondisi fasilitas masjid</p>
          </div>
          <div class="flex-1 flex flex-col p-5">
            <div class="h-[250px] w-full mb-6">
                <Doughnut v-if="chartData.aset_kondisi" :data="chartData.aset_kondisi" :options="chartOptionsPie" />
            </div>
            <div class="mt-auto">
                <Button as="a" :href="exportUrl('aset')" variant="outline" class="w-full">
                    <Download class="mr-2 h-4 w-4" /> Unduh CSV Aset
                </Button>
            </div>
          </div>
        </Card>

        <Card class="p-0">
          <div class="border-b border-slate-200 px-5 py-4">
            <p class="text-sm font-semibold text-slate-900">Transaksi Terbaru</p>
          </div>
          <div class="p-5">
            <DataTable v-if="recentFinance.length" :data="recentFinance">
              <template #mobile-card="{ item }">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800/70">
                  <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                      <p class="font-semibold text-slate-900 dark:text-slate-100 truncate">{{ item.title }}</p>
                      <p class="text-xs text-slate-500 dark:text-slate-400">{{ item.transaction_date }} • {{ formatCurrency(item.amount) }}</p>
                    </div>
                    <StatusBadge :status="item.status" />
                  </div>
                </div>
              </template>
              <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                  <th class="px-4 py-3 text-left">Transaksi</th>
                  <th class="px-4 py-3 text-left">Tanggal</th>
                  <th class="px-4 py-3 text-left">Status</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in recentFinance" :key="item.id" class="border-t border-slate-100">
                  <td class="px-4 py-3">
                    <p class="font-medium text-slate-900 dark:text-slate-100">{{ item.title }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ entryTypeLabel(item.entry_type) }} • {{ formatCurrency(item.amount) }}</p>
                  </td>
                  <td class="px-4 py-3 text-sm text-slate-600">{{ item.transaction_date }}</td>
                  <td class="px-4 py-3"><StatusBadge :status="item.status" /></td>
                </tr>
              </tbody>
            </DataTable>
            <EmptyState
              v-else
              title="Belum ada transaksi"
              description="Data transaksi pada periode terpilih akan tampil di sini."
            />
          </div>
        </Card>

        <Card class="p-0">
          <div class="border-b border-slate-200 px-5 py-4">
            <p class="text-sm font-semibold text-slate-900">Kegiatan Mendatang</p>
          </div>
          <div class="p-5">
            <DataTable v-if="upcomingEvents.length" :data="upcomingEvents">
              <template #mobile-card="{ item }">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800/70">
                  <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                      <p class="font-semibold text-slate-900 dark:text-slate-100 truncate">{{ item.title }}</p>
                      <p class="text-xs text-slate-500 dark:text-slate-400">{{ item.start_at }} • {{ item.location || "-" }}</p>
                    </div>
                    <StatusBadge :status="item.status" />
                  </div>
                </div>
              </template>
              <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                  <th class="px-4 py-3 text-left">Agenda</th>
                  <th class="px-4 py-3 text-left">Waktu</th>
                  <th class="px-4 py-3 text-left">Status</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in upcomingEvents" :key="item.id" class="border-t border-slate-100">
                  <td class="px-4 py-3">
                    <p class="font-medium text-slate-900">{{ item.title }}</p>
                    <p class="text-xs text-slate-500">{{ item.location || "-" }}</p>
                  </td>
                  <td class="px-4 py-3 text-sm text-slate-600">{{ item.start_at }}</td>
                  <td class="px-4 py-3"><StatusBadge :status="item.status" /></td>
                </tr>
              </tbody>
            </DataTable>
            <EmptyState
              v-else
              title="Tidak ada agenda mendatang"
              description="Agenda kegiatan berikutnya akan tampil di sini."
            />
          </div>
        </Card>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
