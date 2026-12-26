<script setup>
import { ref } from "vue"
import ConfirmDialog from "@/Components/ui/dialog/ConfirmDialog.vue"
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import PaymentBadge from "@/Components/qurban/PaymentBadge.vue"
import Card from "@/Components/ui/card/Card.vue"
import Button from "@/Components/ui/button/Button.vue"
import Input from "@/Components/ui/input/Input.vue"
import Select from "@/Components/ui/select/Select.vue"
import Badge from "@/Components/ui/badge/Badge.vue"
import { Head, Link, useForm } from "@inertiajs/vue3"

const props = defineProps({ saving: { type: Object, required: true } })
const editing = ref(false)
const form = useForm({ target_amount: props.saving.target_amount ?? "", status: props.saving.status ?? "active" })
const topupForm = useForm({ amount: "", notes: "" })
const withdrawForm = useForm({ amount: "", notes: "" })
const submitEdit = () => form.put(route("savings.update", props.saving.id), { preserveScroll: true, onSuccess: () => { editing.value = false } })
const submitTopup = () => { if (Number(topupForm.amount) > 0) topupForm.post(route("savings.topup", props.saving.id), { preserveScroll: true, onSuccess: () => topupForm.reset() }) }
const submitWithdraw = () => { if (Number(withdrawForm.amount) > 0) withdrawForm.post(route("savings.withdraw", props.saving.id), { preserveScroll: true, onSuccess: () => withdrawForm.reset() }) }
const confirmDeleteOpen = ref(false)
const destroy = () => { confirmDeleteOpen.value = true }
const confirmDestroy = () => { confirmDeleteOpen.value = false; useForm({}).delete(route("savings.destroy", props.saving.id), { preserveScroll: true }) }
const formatCurrency = (v) => new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 }).format(Number(v || 0))
const statusLabel = (status) => ({ active: "Aktif", completed: "Selesai", cancelled: "Dibatalkan" }[status] ?? status)
</script>

<template>
  <Head :title="'Tabungan #' + saving.id" />
  <AuthenticatedLayout :title="'Tabungan #' + saving.id">
    <div class="min-w-0 space-y-4">
      <div class="flex flex-wrap items-center gap-2"><Link :href="route('savings.index')"><Button variant="ghost">&larr; Kembali</Button></Link><Button v-if="!editing" size="sm" @click="editing = true">Ubah</Button><Button v-else size="sm" variant="outline" @click="editing = false">Batal</Button><Button size="sm" variant="danger" @click="destroy">Hapus</Button></div>
      <Card v-if="!editing" class="p-5 dark:border-slate-700 dark:bg-slate-900">
        <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-lg font-semibold text-slate-900 dark:text-white">{{ saving.user?.name ?? "User #" + saving.user_id }}</p><p class="text-sm text-slate-500 dark:text-slate-400">Tabungan qurban #{{ saving.id }}</p></div><Badge :variant="saving.status === 'active' ? 'info' : saving.status === 'completed' ? 'success' : 'danger'">{{ statusLabel(saving.status) }}</Badge></div>
        <div class="mt-5 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4"><div><p class="text-slate-500">Target</p><p class="font-semibold dark:text-white">{{ formatCurrency(saving.target_amount) }}</p></div><div><p class="text-slate-500">Saldo Saat Ini</p><p class="font-semibold dark:text-white">{{ formatCurrency(saving.current_balance) }}</p></div><div><p class="text-slate-500">Sisa</p><p class="font-semibold dark:text-white">{{ formatCurrency(saving.remaining_amount) }}</p></div><div><p class="text-slate-500">Progres</p><p class="font-semibold dark:text-white">{{ saving.progress_percentage }}%</p></div><div><p class="text-slate-500">Kelayakan Kambing</p><p class="font-semibold dark:text-white">{{ saving.eligible_kambing ? 'Siap' : 'Belum' }}</p></div><div><p class="text-slate-500">Kelayakan Sapi 1/7</p><p class="font-semibold dark:text-white">{{ saving.eligible_sapi_share ? 'Siap' : 'Belum' }}</p></div><div><p class="text-slate-500">Peserta</p><p class="font-semibold dark:text-white">{{ saving.participants?.length ?? 0 }} orang</p></div></div>
        <div class="mt-6 grid gap-4 border-t border-slate-200 pt-5 dark:border-slate-700 md:grid-cols-2"><form class="space-y-2" @submit.prevent="submitTopup"><p class="font-semibold dark:text-white">Top up saldo</p><Input v-model="topupForm.amount" type="number" min="1" placeholder="Nominal" /><Input v-model="topupForm.notes" placeholder="Catatan (opsional)" /><Button type="submit" :disabled="topupForm.processing">Isi Saldo</Button></form><form class="space-y-2" @submit.prevent="submitWithdraw"><p class="font-semibold dark:text-white">Withdraw saldo</p><Input v-model="withdrawForm.amount" type="number" min="1" placeholder="Nominal" /><Input v-model="withdrawForm.notes" placeholder="Catatan (opsional)" /><Button type="submit" variant="outline" :disabled="withdrawForm.processing">Tarik Dana</Button></form></div>
        <div v-if="saving.participants?.length" class="mt-6 border-t border-slate-200 pt-4 dark:border-slate-700"><p class="mb-3 font-semibold dark:text-white">Peserta dan relasi</p><div class="grid gap-3 sm:grid-cols-2"><div v-for="p in saving.participants" :key="p.id" class="rounded-lg border border-slate-200 p-3 text-sm dark:border-slate-700"><p class="font-medium dark:text-white">{{ p.name }}</p><p class="text-slate-500">Hewan {{ p.animal_display_number ?? p.animal_number ?? ('#' + p.animal_id) }} · {{ formatCurrency(p.amount_paid) }} / {{ formatCurrency(p.amount_due) }}</p><PaymentBadge :status="p.payment_status" /></div></div></div><p v-else class="mt-5 border-t pt-4 text-sm text-slate-500 dark:border-slate-700">Belum ada peserta yang terhubung ke tabungan ini.</p>
      </Card>
      <Card v-else class="p-5 dark:border-slate-700 dark:bg-slate-900"><p class="mb-4 font-semibold dark:text-white">Ubah Tabungan #{{ saving.id }}</p><div class="grid gap-4 sm:grid-cols-2"><div><label class="mb-1 block text-xs font-medium text-slate-600">Target</label><Input v-model="form.target_amount" type="number" /></div><div><label class="mb-1 block text-xs font-medium text-slate-600">Status</label><Select v-model="form.status"><option value="active">Aktif</option><option value="completed">Selesai</option><option value="cancelled">Dibatalkan</option></Select></div></div><div class="mt-4 flex gap-3"><Button @click="submitEdit" :disabled="form.processing">Simpan</Button><Button variant="outline" @click="editing = false">Batal</Button></div></Card>
    </div>
  <ConfirmDialog :open="confirmDeleteOpen" title="Hapus Tabungan" description="Yakin ingin menghapus data tabungan qurban ini?" confirm-text="Ya, Hapus" danger @update:open="confirmDeleteOpen = $event" @confirm="confirmDestroy" />
</AuthenticatedLayout>
</template>