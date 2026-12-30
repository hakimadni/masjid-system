<script setup>
import { computed, ref } from "vue"
import { Head, Link, useForm, usePage } from "@inertiajs/vue3"
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import MobileFab from "@/Components/MobileFab.vue"
import Dialog from "@/Components/ui/dialog/Dialog.vue"
import Card from "@/Components/ui/card/Card.vue"
import Button from "@/Components/ui/button/Button.vue"
import PageHeader from "@/Components/ui/page/PageHeader.vue"
import Input from "@/Components/ui/input/Input.vue"
import Select from "@/Components/ui/select/Select.vue"
import Badge from "@/Components/ui/badge/Badge.vue"
import StatCard from "@/Components/qurban/StatCard.vue"

const props = defineProps({ savings: { type: Object, default: () => ({ data: [] }) }, users: { type: Array, default: () => [] }, summary: { type: Object, default: () => ({}) } })
const page = usePage()
const flash = computed(() => page.props.flash ?? {})
const createDialogOpen = ref(false)
const createForm = useForm({ user_id: "", target_amount: "", status: "active" })
const quickTargets = [{ label: "Kambing", value: 2500000 }, { label: "Sapi 1/7", value: 3000000 }, { label: "Custom", value: null }]
const submitCreate = () => createForm.post(route("savings.store"), { preserveScroll: true, onSuccess: () => { createDialogOpen.value = false; createForm.reset() } })
const chooseQuickTarget = (value) => { if (value !== null) createForm.target_amount = String(value) }
const formatCurrency = (value) => new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 }).format(Number(value || 0))
const statusLabel = (status) => ({ active: "Aktif", completed: "Selesai", cancelled: "Dibatalkan" }[status] ?? status)
const statusVariant = (status) => status === "completed" ? "success" : status === "cancelled" ? "danger" : "info"
</script>

<template>
  <Head title="Qurban" />
  <AuthenticatedLayout title="Qurban">
    <div class="min-w-0 space-y-6">
      <PageHeader title="Tabungan Qurban" description="Kelola rekening tabungan qurban jamaah, progres target, dan kelayakan hewan.">
        <template #actions>
          <Button class="hidden md:inline-flex" @click="createDialogOpen = true">Buat Tabungan</Button>
        </template>
      </PageHeader>
      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <StatCard title="Total Rekening" :value="summary.total_accounts ?? 0" />
        <StatCard title="Total Saldo" :value="formatCurrency(summary.total_balance)" />
        <StatCard title="Aktif" :value="summary.active_accounts ?? 0" />
        <StatCard title="Selesai" :value="summary.completed_accounts ?? 0" />
        <StatCard title="Rata-rata Progres" :value="`${Number(summary.avg_progress || 0).toFixed(1)}%`" />
      </div>

      <div v-if="!savings.data?.length" class="rounded-xl border border-dashed border-slate-300 p-10 text-center dark:border-slate-700">
        <p class="font-medium text-slate-700 dark:text-slate-200">Belum ada tabungan qurban</p>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Buat tabungan baru untuk mulai mencatat setoran.</p>
      </div>
      <div v-else class="grid min-w-0 gap-4 md:grid-cols-2 xl:grid-cols-3">
        <Link v-for="item in savings.data" :key="item.id" :href="route('savings.show', item.id)" class="block min-w-0 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
          <Card class="h-full p-5 transition hover:-translate-y-0.5 hover:shadow-lg dark:border-slate-700 dark:bg-slate-900">
            <div class="flex items-start justify-between gap-3">
              <div class="min-w-0"><p class="truncate font-semibold text-slate-900 dark:text-white">{{ item.user?.name ?? `User #${item.user_id}` }}</p><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Tabungan #{{ item.id }}</p></div>
              <Badge :variant="statusVariant(item.status)">{{ statusLabel(item.status) }}</Badge>
            </div>
            <div class="mt-5 grid grid-cols-2 gap-4 text-sm">
              <div><p class="text-slate-500 dark:text-slate-400">Target</p><p class="mt-1 font-semibold text-slate-900 dark:text-white">{{ formatCurrency(item.target_amount) }}</p></div>
              <div><p class="text-slate-500 dark:text-slate-400">Saldo</p><p class="mt-1 font-semibold text-slate-900 dark:text-white">{{ formatCurrency(item.current_balance) }}</p></div>
            </div>
            <div class="mt-5"><div class="mb-2 flex justify-between text-xs"><span class="text-slate-500 dark:text-slate-400">Progres</span><span class="font-semibold text-slate-700 dark:text-slate-200">{{ item.progress_percentage }}%</span></div><div class="h-2 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700"><div class="h-full rounded-full bg-indigo-600" :style="`width: ${Math.min(Number(item.progress_percentage || 0), 100)}%`" /></div></div>
            <div class="mt-4 flex flex-wrap gap-2"><Badge :variant="item.eligible_kambing ? 'success' : 'default'">{{ item.eligible_kambing ? "Siap kambing" : "Kambing" }}</Badge><Badge :variant="item.eligible_sapi_share ? 'success' : 'default'">{{ item.eligible_sapi_share ? "Siap sapi 1/7" : "Sapi 1/7" }}</Badge></div>
          </Card>
        </Link>
      </div>
    </div>
    <MobileFab @click="createDialogOpen = true" />
    <Dialog :open="createDialogOpen" @close="createDialogOpen = false">
      <div class="max-h-[85vh] overflow-y-auto p-5"><p class="text-sm font-medium text-slate-700 dark:text-slate-200">Buat Tabungan Baru</p><div class="mt-3 flex flex-wrap gap-2"><Button v-for="item in quickTargets" :key="item.label" variant="outline" size="sm" @click="chooseQuickTarget(item.value)">{{ item.label }}</Button></div><div class="mt-4 grid gap-3"><Select v-model="createForm.user_id"><option disabled value="">Pilih Pengguna</option><option v-for="user in users" :key="user.id" :value="user.id">{{ user.name }}</option></Select><Input v-model="createForm.target_amount" placeholder="Target Nominal (IDR)" /><Select v-model="createForm.status"><option value="active">Aktif</option><option value="cancelled">Dibatalkan</option></Select><Button :disabled="createForm.processing" @click="submitCreate">Simpan</Button></div></div>
    </Dialog>
  </AuthenticatedLayout>
</template>
