<script setup>
import { ref } from "vue"
import { Head, useForm } from "@inertiajs/vue3"
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import StatCard from "@/Components/qurban/StatCard.vue"
import PageHeader from "@/Components/ui/page/PageHeader.vue"
import Card from "@/Components/ui/card/Card.vue"
import CardHeader from "@/Components/ui/card/CardHeader.vue"
import CardTitle from "@/Components/ui/card/CardTitle.vue"
import CardContent from "@/Components/ui/card/CardContent.vue"
import Button from "@/Components/ui/button/Button.vue"
import ConfirmDialog from "@/Components/ui/dialog/ConfirmDialog.vue"
import Dialog from "@/Components/ui/dialog/Dialog.vue"
import Input from "@/Components/ui/input/Input.vue"
import Select from "@/Components/ui/select/Select.vue"
import Textarea from "@/Components/ui/textarea/Textarea.vue"
import EmptyState from "@/Components/ui/empty/EmptyState.vue"
import StatusBadge from "@/Components/ui/status/StatusBadge.vue"
import { statusLabel } from "@/lib/labels"

const props = defineProps({
  wakif: { type: Array, default: () => [] },
  records: { type: Array, default: () => [] },
  usages: { type: Array, default: () => [] },
  summary: { type: Object, default: () => ({}) },
})

const wakifForm = useForm({
  name: "",
  phone: "",
  email: "",
  address: "",
  display_publicly: false,
})

const recordForm = useForm({
  wakaf_wakif_id: "",
  wakaf_type: "uang",
  amount: "",
  asset_description: "",
  purpose: "",
  pledged_date: new Date().toISOString().slice(0, 10),
  status: "pledged",
})

const usageForm = useForm({
  wakaf_record_id: "",
  amount: "",
  description: "",
  usage_date: new Date().toISOString().slice(0, 10),
})

const showWakifDialog = ref(false)
const showRecordDialog = ref(false)
const showUsageDialog = ref(false)

const formatCurrency = (value) =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(value || 0))

const submitWakif = () => {
  wakifForm.post(route("wakaf.wakif.store"), {
    preserveScroll: true,
    onSuccess: () => {
      showWakifDialog.value = false
      wakifForm.reset()
    },
  })
}

const submitRecord = () => {
  recordForm.post(route("wakaf.store"), {
    preserveScroll: true,
    onSuccess: () => {
      showRecordDialog.value = false
      recordForm.reset()
      recordForm.status = "pledged"
      recordForm.wakaf_type = "uang"
    },
  })
}

const submitUsage = () => {
  usageForm.post(route("wakaf.usage.store"), {
    preserveScroll: true,
    onSuccess: () => {
      showUsageDialog.value = false
      usageForm.reset()
    },
  })
}

const confirmReceive = ref({ open: false, id: null, label: "" })
const confirmDelete = ref({ open: false, id: null, label: "" })
const statusForm = useForm({ status: "received" })
const deleteForm = useForm({})

const promptReceiveRecord = (item) => {
  confirmReceive.value = { open: true, id: item.id, label: item.wakif?.name ?? "Umum" }
}
const executeReceiveRecord = () => {
  if (!confirmReceive.value.id) return
  statusForm.status = "received"
  statusForm.patch(route("wakaf.status", confirmReceive.value.id), {
    preserveScroll: true,
    onSuccess: () => { confirmReceive.value = { open: false, id: null, label: "" } },
  })
}

const promptDeleteRecord = (item) => {
  confirmDelete.value = { open: true, id: item.id, label: item.purpose || item.wakaf_type }
}
const executeDeleteRecord = () => {
  if (!confirmDelete.value.id) return
  deleteForm.delete(route("wakaf.destroy", confirmDelete.value.id), {
    preserveScroll: true,
    onSuccess: () => { confirmDelete.value = { open: false, id: null, label: "" } },
  })
}
</script>

<template>
  <Head title="Wakaf" />

  <AuthenticatedLayout title="Wakaf">
    <div class="space-y-6">
      <PageHeader
        title="Pengelolaan Wakaf"
        description="Catat pemberi wakaf (Wakif), aset/dana wakaf, dan penggunaannya secara transparan."
      >
        <template #actions>
          <div class="flex flex-wrap gap-2">
            <Button variant="outline" @click="showWakifDialog = true">Tambah Wakif</Button>
            <Button @click="showRecordDialog = true">Tambah Wakaf</Button>
          </div>
        </template>
      </PageHeader>

      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard title="Total Wakaf Masuk" :value="formatCurrency(summary.total_received)" />
        <StatCard title="Total Dialokasikan" :value="formatCurrency(summary.total_allocated)" />
        <StatCard title="Total Selesai" :value="formatCurrency(summary.total_completed)" />
        <StatCard title="Total Digunakan" :value="formatCurrency(summary.total_usage)" />
      </div>

      <Card>
        <CardHeader class="flex flex-row items-center justify-between gap-3">
          <CardTitle>Daftar Wakaf</CardTitle>
          <Button size="sm" @click="showRecordDialog = true">Tambah Wakaf</Button>
        </CardHeader>
        <CardContent>
          <div v-if="records.length" class="space-y-3 md:hidden">
            <div v-for="item in records" :key="`m-${item.id}`" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800/70">
              <div class="flex items-start justify-between gap-2">
                <div>
                  <p class="font-semibold text-slate-900 dark:text-slate-100">{{ item.wakif?.name ?? "Umum" }}</p>
                  <p class="text-xs text-slate-500 capitalize">{{ item.wakaf_type }} • {{ item.purpose || item.asset_description || "-" }}</p>
                </div>
                <StatusBadge :status="item.status || 'pledged'" />
              </div>
              <div class="mt-3 flex items-center justify-between gap-2">
                <span class="text-sm font-medium text-slate-800 dark:text-slate-200">{{ formatCurrency(item.amount) }}</span>
                <div class="flex gap-1.5">
                  <Button v-if="item.status === 'pledged'" size="sm" variant="outline" @click="promptReceiveRecord(item)">Terima</Button>
                  <Button v-if="item.status === 'pledged' || item.status === 'cancelled'" size="sm" variant="destructive" @click="promptDeleteRecord(item)">Hapus</Button>
                </div>
              </div>
            </div>
          </div>
          <div v-if="records.length" class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-700">
              <thead class="text-xs uppercase text-slate-500">
                <tr>
                  <th class="px-3 py-2 text-left">Wakif</th>
                  <th class="px-3 py-2 text-left">Jenis</th>
                  <th class="px-3 py-2 text-left">Tujuan</th>
                  <th class="px-3 py-2 text-right">Jumlah</th>
                  <th class="px-3 py-2 text-center">Status</th>
                  <th class="px-3 py-2 text-center">Tanggal</th>
                  <th class="px-3 py-2 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <tr v-for="item in records" :key="item.id">
                  <td class="px-3 py-2.5 font-medium text-slate-900 dark:text-slate-100">{{ item.wakif?.name ?? "Umum" }}</td>
                  <td class="px-3 py-2.5 capitalize">{{ item.wakaf_type }}</td>
                  <td class="px-3 py-2.5 text-slate-600 dark:text-slate-400">{{ item.purpose || item.asset_description || "-" }}</td>
                  <td class="px-3 py-2.5 text-right">{{ formatCurrency(item.amount) }}</td>
                  <td class="px-3 py-2.5 text-center">
                    <StatusBadge :status="item.status || 'pledged'" />
                  </td>
                  <td class="px-3 py-2.5 text-center text-slate-600 dark:text-slate-400">{{ item.pledged_date || "-" }}</td>
                  <td class="px-3 py-2.5 text-right">
                    <div class="flex justify-end gap-1.5">
                      <Button
                        v-if="item.status === 'pledged'"
                        size="sm"
                        variant="outline"
                        @click="promptReceiveRecord(item)"
                      >
                        Terima
                      </Button>
                      <Button
                        v-if="item.status === 'pledged' || item.status === 'cancelled'"
                        size="sm"
                        variant="destructive"
                        @click="promptDeleteRecord(item)"
                      >
                        Hapus
                      </Button>
                      <span v-if="item.status !== 'pledged' && item.status !== 'cancelled'" class="text-xs text-slate-400">{{ statusLabel(item.status) }}</span>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <EmptyState
            v-else
            title="Belum ada data wakaf"
            description="Tambahkan catatan wakaf uang, aset, atau fidiyah pertama."
          />
        </CardContent>
      </Card>

      <div class="grid gap-6 md:grid-cols-2">
        <Card>
          <CardHeader class="flex flex-row items-center justify-between gap-3">
            <CardTitle>Daftar Wakif</CardTitle>
            <Button size="sm" variant="outline" @click="showWakifDialog = true">Tambah</Button>
          </CardHeader>
          <CardContent>
            <ul v-if="wakif.length" class="divide-y divide-slate-100 dark:divide-slate-800">
              <li v-for="item in wakif" :key="item.id" class="py-2.5 text-sm">
                <p class="font-medium text-slate-900 dark:text-slate-100">{{ item.name }}</p>
                <p class="text-xs text-slate-500">{{ item.phone || item.email || "Tanpa kontak" }}</p>
              </li>
            </ul>
            <EmptyState v-else title="Belum ada wakif" description="Data pemberi wakaf akan muncul di sini." />
          </CardContent>
        </Card>

        <Card>
          <CardHeader class="flex flex-row items-center justify-between gap-3">
            <CardTitle>Penggunaan Dana Wakaf</CardTitle>
            <Button size="sm" variant="outline" :disabled="!records.length" @click="showUsageDialog = true">Catat</Button>
          </CardHeader>
          <CardContent>
            <ul v-if="usages.length" class="divide-y divide-slate-100 dark:divide-slate-800">
              <li v-for="item in usages" :key="item.id" class="py-2.5 text-sm flex items-start justify-between gap-3">
                <div>
                  <p class="font-medium text-slate-900 dark:text-slate-100">{{ item.description || "Penggunaan wakaf" }}</p>
                  <p class="text-xs text-slate-500">{{ item.usage_date }}</p>
                </div>
                <span class="font-medium text-slate-900 dark:text-slate-100">{{ formatCurrency(item.amount) }}</span>
              </li>
            </ul>
            <EmptyState v-else title="Belum ada penggunaan" description="Realisasi penggunaan dana wakaf akan tampil di sini." />
          </CardContent>
        </Card>
      </div>
    </div>

    <Dialog :open="showWakifDialog" @close="showWakifDialog = false">
      <form @submit.prevent="submitWakif" class="space-y-4 p-6">
        <h3 class="text-lg font-semibold">Tambah Wakif</h3>
        <div class="space-y-3">
          <div>
            <label class="mb-1 block text-sm font-medium">Nama Wakif</label>
            <Input v-model="wakifForm.name" placeholder="Nama lengkap" required />
            <p v-if="wakifForm.errors.name" class="mt-1 text-xs text-rose-600">{{ wakifForm.errors.name }}</p>
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Nomor HP (Opsional)</label>
            <Input v-model="wakifForm.phone" placeholder="08..." />
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Email (Opsional)</label>
            <Input v-model="wakifForm.email" type="email" placeholder="nama@email.com" />
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Alamat</label>
            <Textarea v-model="wakifForm.address" :rows="2" placeholder="Opsional" />
          </div>
          <label class="inline-flex items-center gap-2 text-sm">
            <input v-model="wakifForm.display_publicly" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
            Tampilkan nama di halaman publik
          </label>
        </div>
        <div class="flex justify-end gap-2">
          <Button type="button" variant="outline" @click="showWakifDialog = false">Batal</Button>
          <Button type="submit" :disabled="wakifForm.processing">
            {{ wakifForm.processing ? "Menyimpan..." : "Simpan" }}
          </Button>
        </div>
      </form>
    </Dialog>

    <Dialog :open="showRecordDialog" @close="showRecordDialog = false">
      <form @submit.prevent="submitRecord" class="space-y-4 p-6">
        <h3 class="text-lg font-semibold">Tambah Wakaf</h3>
        <div class="space-y-3">
          <div>
            <label class="mb-1 block text-sm font-medium">Pemberi Wakaf (Opsional)</label>
            <Select v-model="recordForm.wakaf_wakif_id">
              <option value="">Hamba Allah / Umum</option>
              <option v-for="person in wakif" :key="person.id" :value="person.id">{{ person.name }}</option>
            </Select>
          </div>
          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <label class="mb-1 block text-sm font-medium">Jenis Wakaf</label>
              <Select v-model="recordForm.wakaf_type">
                <option value="uang">Uang</option>
                <option value="aset">Aset</option>
                <option value="fidiyah">Fidiyah</option>
              </Select>
            </div>
            <div>
              <label class="mb-1 block text-sm font-medium">Status</label>
              <Select v-model="recordForm.status">
                <option value="pledged">Janji / Komitmen</option>
                <option value="received">Sudah Diterima</option>
                <option value="allocated">Dialokasikan</option>
              </Select>
            </div>
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Jumlah (Rp)</label>
            <Input v-model="recordForm.amount" type="number" min="0" step="1000" placeholder="0" />
            <p v-if="recordForm.errors.amount" class="mt-1 text-xs text-rose-600">{{ recordForm.errors.amount }}</p>
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Deskripsi Aset (jika jenis Aset)</label>
            <Input v-model="recordForm.asset_description" placeholder="Contoh: Tanah 200 m² di Jl. ..." />
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Tujuan Wakaf</label>
            <Input v-model="recordForm.purpose" placeholder="Contoh: Pembangunan lantai 2" />
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Tanggal</label>
            <Input v-model="recordForm.pledged_date" type="date" />
          </div>
        </div>
        <div class="flex justify-end gap-2">
          <Button type="button" variant="outline" @click="showRecordDialog = false">Batal</Button>
          <Button type="submit" :disabled="recordForm.processing">
            {{ recordForm.processing ? "Menyimpan..." : "Simpan" }}
          </Button>
        </div>
      </form>
    </Dialog>

    <Dialog :open="showUsageDialog" @close="showUsageDialog = false">
      <form @submit.prevent="submitUsage" class="space-y-4 p-6">
        <h3 class="text-lg font-semibold">Catat Penggunaan Wakaf</h3>
        <div class="space-y-3">
          <div>
            <label class="mb-1 block text-sm font-medium">Sumber Dana Wakaf</label>
            <Select v-model="usageForm.wakaf_record_id" required>
              <option value="">Pilih catatan wakaf</option>
              <option v-for="rec in records" :key="rec.id" :value="rec.id">
                {{ rec.wakif?.name ?? "Umum" }} — {{ rec.purpose || rec.wakaf_type }} ({{ formatCurrency(rec.amount) }})
              </option>
            </Select>
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Jumlah Digunakan (Rp)</label>
            <Input v-model="usageForm.amount" type="number" min="0" step="1000" required />
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Keterangan</label>
            <Textarea v-model="usageForm.description" :rows="2" placeholder="Untuk keperluan apa dana dipakai" />
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Tanggal Penggunaan</label>
            <Input v-model="usageForm.usage_date" type="date" required />
          </div>
        </div>
        <div class="flex justify-end gap-2">
          <Button type="button" variant="outline" @click="showUsageDialog = false">Batal</Button>
          <Button type="submit" :disabled="usageForm.processing">
            {{ usageForm.processing ? "Menyimpan..." : "Simpan" }}
          </Button>
        </div>
      </form>
    </Dialog>

    <ConfirmDialog
      v-model:open="confirmReceive.open"
      title="Terima Wakaf"
      :description="`Tandai komitmen wakaf dari ${confirmReceive.label} sebagai Diterima? Wakaf uang akan otomatis masuk ke pencatatan Kas Masuk masjid.`"
      confirm-text="Ya, Terima"
      :processing="statusForm.processing"
      @confirm="executeReceiveRecord"
    />

    <ConfirmDialog
      v-model:open="confirmDelete.open"
      title="Hapus Catatan Wakaf"
      :description="`Hapus catatan wakaf (${confirmDelete.label})? Tindakan ini tidak dapat dibatalkan.`"
      confirm-text="Hapus"
      :danger="true"
      :processing="deleteForm.processing"
      @confirm="executeDeleteRecord"
    />
  </AuthenticatedLayout>
</template>
