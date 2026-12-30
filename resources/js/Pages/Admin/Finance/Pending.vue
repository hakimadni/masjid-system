<script setup>
import { Head, Link } from "@inertiajs/vue3"
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import StatCard from "@/Components/qurban/StatCard.vue"
import Card from "@/Components/ui/card/Card.vue"
import Button from "@/Components/ui/button/Button.vue"
import DataTable from "@/Components/ui/table/DataTable.vue"
import EmptyState from "@/Components/ui/empty/EmptyState.vue"
import StatusBadge from "@/Components/ui/status/StatusBadge.vue"
import MoneyDisplay from "@/Components/ui/display/MoneyDisplay.vue"
import PageHeader from "@/Components/ui/page/PageHeader.vue"

const props = defineProps({
  financeEntries: { type: Object, required: true },
  summary: { type: Object, required: true },
})

const formatCurrency = (value) =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(value || 0))
</script>

<template>
  <Head title="Persetujuan Keuangan Tertunda" />

  <AuthenticatedLayout title="Persetujuan Keuangan Tertunda">
    <div class="space-y-6">
      <PageHeader title="Persetujuan Keuangan Tertunda" description="Fokus pada transaksi draft dan pending yang masih menunggu validasi.">
        <template #actions>
          <Link :href="route('finance.index')"><Button variant="outline">Semua Transaksi</Button></Link>
        </template>
      </PageHeader>

      <div class="grid gap-4 md:grid-cols-3">
        <StatCard title="Draf" :value="summary.draft_total" />
        <StatCard title="Menunggu" :value="summary.pending_total" />
        <StatCard title="Nominal Menunggu" :value="formatCurrency(summary.approval_amount_total)" />
      </div>

      <Card class="p-0">
        <div class="border-b border-slate-200 px-5 py-4"><p class="text-sm font-semibold text-slate-900">Daftar Menunggu Persetujuan</p></div>
        <div class="p-5">
          <DataTable v-if="financeEntries.data.length" :data="financeEntries.data">
            <template #mobile-card="{ item }">
              <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800/70">
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0">
                    <p class="font-semibold text-slate-900 dark:text-slate-100 truncate">{{ item.title }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ item.category }} • {{ item.transaction_date }}</p>
                  </div>
                  <StatusBadge :status="item.status" />
                </div>
                <div class="mt-3 flex items-center justify-between gap-2">
                  <span class="text-sm font-semibold text-slate-900 dark:text-slate-100"><MoneyDisplay :value="item.amount" /></span>
                  <Link :href="route('finance.show', item.id)"><Button size="sm" variant="outline">Rincian</Button></Link>
                </div>
              </div>
            </template>
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
              <tr>
                <th class="px-4 py-3 text-left">Transaksi</th>
                <th class="px-4 py-3 text-left">Kategori</th>
                <th class="px-4 py-3 text-left">Nominal</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in financeEntries.data" :key="item.id" class="border-t border-slate-100">
                <td class="px-4 py-3"><p class="font-medium text-slate-900">{{ item.title }}</p><p class="text-xs text-slate-500">{{ item.reference_no }} • {{ item.transaction_date }}</p></td>
                <td class="px-4 py-3 text-sm text-slate-600">{{ item.category }}</td>
                <td class="px-4 py-3 text-sm text-slate-900"><MoneyDisplay :value="item.amount" /></td>
                <td class="px-4 py-3"><StatusBadge :status="item.status" /></td>
                <td class="px-4 py-3 text-right"><Link :href="route('finance.show', item.id)"><Button size="sm" variant="outline">Rincian</Button></Link></td>
              </tr>
            </tbody>
          </DataTable>
          <EmptyState v-else title="Tidak ada transaksi menunggu approval" description="Semua transaksi draft/pending sudah selesai diproses." />
        </div>
      </Card>
    </div>
  </AuthenticatedLayout>
</template>
