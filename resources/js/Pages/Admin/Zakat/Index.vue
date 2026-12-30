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
  muzakki: { type: Array, default: () => [] },
  mustahik: { type: Array, default: () => [] },
  distributions: { type: Array, default: () => [] },
  summary: { type: Object, default: () => ({}) },
})

const muzakkiForm = useForm({
  name: "",
  phone: "",
  zakat_type: "fitrah",
  payment_form: "uang",
  money_amount: "",
  rice_amount: "",
  payment_date: new Date().toISOString().slice(0, 10),
  notes: "",
})

const mustahikForm = useForm({
  name: "",
  phone: "",
  address: "",
  category: "fakir",
  notes: "",
})

const distributionForm = useForm({
  mustahik_id: "",
  zakat_type: "fitrah",
  money_amount: "",
  rice_amount: "",
  distribution_date: new Date().toISOString().slice(0, 10),
  received: true,
  notes: "",
})

const showMuzakkiDialog = ref(false)
const showMustahikDialog = ref(false)
const showDistributionDialog = ref(false)

const formatCurrency = (value) =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(value || 0))

const submitMuzakki = () => {
  muzakkiForm.post(route("zakat.muzakki.store"), {
    preserveScroll: true,
    onSuccess: () => {
      showMuzakkiDialog.value = false
      muzakkiForm.reset()
    },
  })
}

const submitMustahik = () => {
  mustahikForm.post(route("zakat.mustahik.store"), {
    preserveScroll: true,
    onSuccess: () => {
      showMustahikDialog.value = false
      mustahikForm.reset()
    },
  })
}

const submitDistribution = () => {
  distributionForm.post(route("zakat.distribusi.store"), {
    preserveScroll: true,
    onSuccess: () => {
      showDistributionDialog.value = false
      distributionForm.reset()
    },
  })
}

const confirmMuzakki = ref({ open: false, id: null, name: "" })
const statusForm = useForm({ status: "confirmed" })
const promptConfirmMuzakki = (item) => {
  confirmMuzakki.value = { open: true, id: item.id, name: item.name }
}
const executeConfirmMuzakki = () => {
  if (!confirmMuzakki.value.id) return
  statusForm.status = "confirmed"
  statusForm.patch(route("zakat.muzakki.status", confirmMuzakki.value.id), {
    preserveScroll: true,
    onSuccess: () => { confirmMuzakki.value = { open: false, id: null, name: "" } },
  })
}
</script>

<template>
  <Head title="Zakat" />

  <AuthenticatedLayout title="Zakat">
    <div class="space-y-6">
      <PageHeader
        title="Pengelolaan Zakat"
        description="Catat pembayar zakat (Muzakki), penerima yang berhak (Mustahik), dan penyalurannya dalam satu tempat."
      >
        <template #actions>
          <Button @click="showMuzakkiDialog = true">Tambah Muzakki</Button>
        </template>
      </PageHeader>

      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard title="Total Zakat Fitrah" :value="formatCurrency(summary.total_fitrah)" />
        <StatCard title="Total Zakat Mal" :value="formatCurrency(summary.total_mal)" />
        <StatCard title="Total Beras" :value="`${summary.total_rice || 0} kg`" />
        <StatCard title="Disalurkan (Uang)" :value="formatCurrency(summary.distributed_money)" />
      </div>

      <Card>
        <CardHeader class="flex flex-row items-center justify-between gap-3">
          <div>
            <CardTitle>Daftar Muzakki (Pembayar Zakat)</CardTitle>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
              Konfirmasi pembayaran agar nominal uang otomatis tercatat di Kas Masuk.
            </p>
          </div>
          <Button size="sm" @click="showMuzakkiDialog = true">Tambah</Button>
        </CardHeader>
        <CardContent>
          <div v-if="muzakki.length" class="space-y-3 md:hidden">
            <div v-for="item in muzakki" :key="`m-${item.id}`" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800/70">
              <div class="flex items-start justify-between gap-2">
                <div>
                  <p class="font-semibold text-slate-900 dark:text-slate-100">{{ item.name }}</p>
                  <p class="text-xs text-slate-500 capitalize">{{ item.zakat_type }} • {{ item.payment_date }}</p>
                </div>
                <StatusBadge :status="item.status || 'pending'" />
              </div>
              <div class="mt-3 flex items-center justify-between gap-2">
                <p class="text-sm font-medium text-slate-800 dark:text-slate-200">
                  {{ Number(item.money_amount) > 0 ? formatCurrency(item.money_amount) : `${item.rice_amount || 0} kg beras` }}
                </p>
                <Button v-if="item.status !== 'confirmed'" size="sm" variant="outline" @click="promptConfirmMuzakki(item)">Konfirmasi</Button>
              </div>
            </div>
          </div>
          <div v-if="muzakki.length" class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-700">
              <thead class="text-xs uppercase text-slate-500">
                <tr>
                  <th class="px-3 py-2 text-left">Nama</th>
                  <th class="px-3 py-2 text-left">Jenis</th>
                  <th class="px-3 py-2 text-right">Uang</th>
                  <th class="px-3 py-2 text-right">Beras</th>
                  <th class="px-3 py-2 text-center">Status</th>
                  <th class="px-3 py-2 text-center">Tanggal</th>
                  <th class="px-3 py-2 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <tr v-for="item in muzakki" :key="item.id">
                  <td class="px-3 py-2.5">
                    <p class="font-medium text-slate-900 dark:text-slate-100">{{ item.name }}</p>
                    <p v-if="item.phone" class="text-xs text-slate-500">{{ item.phone }}</p>
                  </td>
                  <td class="px-3 py-2.5 capitalize">{{ item.zakat_type }}</td>
                  <td class="px-3 py-2.5 text-right">{{ formatCurrency(item.money_amount) }}</td>
                  <td class="px-3 py-2.5 text-right">{{ item.rice_amount || 0 }} kg</td>
                  <td class="px-3 py-2.5 text-center">
                    <StatusBadge :status="item.status || 'pending'" />
                  </td>
                  <td class="px-3 py-2.5 text-center text-slate-600 dark:text-slate-400">{{ item.payment_date }}</td>
                  <td class="px-3 py-2.5 text-right">
                    <Button
                      v-if="item.status !== 'confirmed'"
                      size="sm"
                      variant="outline"
                      @click="promptConfirmMuzakki(item)"
                    >
                      Konfirmasi
                    </Button>
                    <span v-else class="text-xs text-slate-400">{{ statusLabel(item.status) }}</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <EmptyState
            v-else
            title="Belum ada data muzakki"
            description="Tambahkan pembayar zakat fitrah atau zakat mal pertama untuk mulai mencatat."
          />
        </CardContent>
      </Card>

      <div class="grid gap-6 md:grid-cols-2">
        <Card>
          <CardHeader class="flex flex-row items-center justify-between gap-3">
            <CardTitle>Mustahik (Penerima Zakat)</CardTitle>
            <Button size="sm" @click="showMustahikDialog = true">Tambah</Button>
          </CardHeader>
          <CardContent>
            <ul v-if="mustahik.length" class="divide-y divide-slate-100 dark:divide-slate-800">
              <li v-for="item in mustahik" :key="item.id" class="py-2.5 text-sm">
                <p class="font-medium text-slate-900 dark:text-slate-100">{{ item.name }}</p>
                <p class="text-xs text-slate-500 capitalize">{{ item.category }} <span v-if="item.address">• {{ item.address }}</span></p>
              </li>
            </ul>
            <EmptyState
              v-else
              title="Belum ada mustahik"
              description="Daftarkan penerima yang berhak menerima zakat terlebih dahulu."
            />
          </CardContent>
        </Card>

        <Card>
          <CardHeader class="flex flex-row items-center justify-between gap-3">
            <CardTitle>Riwayat Penyaluran</CardTitle>
            <Button size="sm" :disabled="!mustahik.length" @click="showDistributionDialog = true">Salurkan</Button>
          </CardHeader>
          <CardContent>
            <ul v-if="distributions.length" class="divide-y divide-slate-100 dark:divide-slate-800">
              <li v-for="item in distributions" :key="item.id" class="py-2.5 text-sm flex items-start justify-between gap-3">
                <div>
                  <p class="font-medium text-slate-900 dark:text-slate-100">{{ item.mustahik?.name ?? '-' }}</p>
                  <p class="text-xs text-slate-500 capitalize">{{ item.zakat_type }} • {{ item.distribution_date }}</p>
                </div>
                <div class="text-right">
                  <p class="font-medium text-slate-900 dark:text-slate-100">{{ formatCurrency(item.money_amount) }}</p>
                  <p v-if="Number(item.rice_amount) > 0" class="text-xs text-slate-500">{{ item.rice_amount }} kg beras</p>
                </div>
              </li>
            </ul>
            <EmptyState
              v-else
              title="Belum ada penyaluran"
              description="Penyaluran zakat ke mustahik akan tercatat di sini."
            />
          </CardContent>
        </Card>
      </div>
    </div>

    <Dialog :open="showMuzakkiDialog" @close="showMuzakkiDialog = false">
      <form @submit.prevent="submitMuzakki" class="space-y-4 p-6">
        <h3 class="text-lg font-semibold">Tambah Muzakki</h3>
        <div class="space-y-3">
          <div>
            <label class="mb-1 block text-sm font-medium">Nama Lengkap</label>
            <Input v-model="muzakkiForm.name" placeholder="Nama pembayar zakat" required />
            <p v-if="muzakkiForm.errors.name" class="mt-1 text-xs text-rose-600">{{ muzakkiForm.errors.name }}</p>
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Nomor HP (Opsional)</label>
            <Input v-model="muzakkiForm.phone" placeholder="08..." />
          </div>
          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <label class="mb-1 block text-sm font-medium">Jenis Zakat</label>
              <Select v-model="muzakkiForm.zakat_type">
                <option value="fitrah">Zakat Fitrah</option>
                <option value="mal">Zakat Mal</option>
              </Select>
            </div>
            <div>
              <label class="mb-1 block text-sm font-medium">Bentuk Pembayaran</label>
              <Select v-model="muzakkiForm.payment_form">
                <option value="uang">Uang</option>
                <option value="beras">Beras</option>
              </Select>
            </div>
          </div>
          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <label class="mb-1 block text-sm font-medium">Jumlah Uang (Rp)</label>
              <Input v-model="muzakkiForm.money_amount" type="number" min="0" step="1000" placeholder="0" />
            </div>
            <div>
              <label class="mb-1 block text-sm font-medium">Jumlah Beras (kg)</label>
              <Input v-model="muzakkiForm.rice_amount" type="number" min="0" step="0.1" placeholder="0" />
            </div>
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Tanggal Bayar</label>
            <Input v-model="muzakkiForm.payment_date" type="date" required />
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Catatan</label>
            <Textarea v-model="muzakkiForm.notes" :rows="2" placeholder="Opsional" />
          </div>
        </div>
        <div class="flex justify-end gap-2">
          <Button type="button" variant="outline" @click="showMuzakkiDialog = false">Batal</Button>
          <Button type="submit" :disabled="muzakkiForm.processing">
            {{ muzakkiForm.processing ? "Menyimpan..." : "Simpan" }}
          </Button>
        </div>
      </form>
    </Dialog>

    <Dialog :open="showMustahikDialog" @close="showMustahikDialog = false">
      <form @submit.prevent="submitMustahik" class="space-y-4 p-6">
        <h3 class="text-lg font-semibold">Tambah Mustahik</h3>
        <div class="space-y-3">
          <div>
            <label class="mb-1 block text-sm font-medium">Nama Penerima</label>
            <Input v-model="mustahikForm.name" placeholder="Nama lengkap" required />
            <p v-if="mustahikForm.errors.name" class="mt-1 text-xs text-rose-600">{{ mustahikForm.errors.name }}</p>
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Golongan (Asnaf)</label>
            <Select v-model="mustahikForm.category">
              <option value="fakir">Fakir</option>
              <option value="miskin">Miskin</option>
              <option value="amil">Amil</option>
              <option value="mualaf">Mualaf</option>
              <option value="riqab">Riqab</option>
              <option value="gharim">Gharim</option>
              <option value="fisabilillah">Fisabilillah</option>
              <option value="ibnu_sabil">Ibnu Sabil</option>
            </Select>
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Nomor HP (Opsional)</label>
            <Input v-model="mustahikForm.phone" placeholder="08..." />
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Alamat</label>
            <Textarea v-model="mustahikForm.address" :rows="2" placeholder="RT/RW atau alamat singkat" />
          </div>
        </div>
        <div class="flex justify-end gap-2">
          <Button type="button" variant="outline" @click="showMustahikDialog = false">Batal</Button>
          <Button type="submit" :disabled="mustahikForm.processing">
            {{ mustahikForm.processing ? "Menyimpan..." : "Simpan" }}
          </Button>
        </div>
      </form>
    </Dialog>

    <Dialog :open="showDistributionDialog" @close="showDistributionDialog = false">
      <form @submit.prevent="submitDistribution" class="space-y-4 p-6">
        <h3 class="text-lg font-semibold">Salurkan Zakat</h3>
        <div class="space-y-3">
          <div>
            <label class="mb-1 block text-sm font-medium">Penerima (Mustahik)</label>
            <Select v-model="distributionForm.mustahik_id" required>
              <option value="">Pilih Penerima</option>
              <option v-for="person in mustahik" :key="person.id" :value="person.id">
                {{ person.name }} ({{ person.category }})
              </option>
            </Select>
            <p v-if="distributionForm.errors.mustahik_id" class="mt-1 text-xs text-rose-600">{{ distributionForm.errors.mustahik_id }}</p>
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Jenis Zakat</label>
            <Select v-model="distributionForm.zakat_type">
              <option value="fitrah">Zakat Fitrah</option>
              <option value="mal">Zakat Mal</option>
            </Select>
          </div>
          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <label class="mb-1 block text-sm font-medium">Uang (Rp)</label>
              <Input v-model="distributionForm.money_amount" type="number" min="0" step="1000" placeholder="0" />
            </div>
            <div>
              <label class="mb-1 block text-sm font-medium">Beras (kg)</label>
              <Input v-model="distributionForm.rice_amount" type="number" min="0" step="0.1" placeholder="0" />
            </div>
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Tanggal Penyaluran</label>
            <Input v-model="distributionForm.distribution_date" type="date" required />
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium">Catatan</label>
            <Textarea v-model="distributionForm.notes" :rows="2" placeholder="Opsional" />
          </div>
        </div>
        <div class="flex justify-end gap-2">
          <Button type="button" variant="outline" @click="showDistributionDialog = false">Batal</Button>
          <Button type="submit" :disabled="distributionForm.processing">
            {{ distributionForm.processing ? "Menyimpan..." : "Simpan" }}
          </Button>
        </div>
      </form>
    </Dialog>

    <ConfirmDialog
      v-model:open="confirmMuzakki.open"
      title="Konfirmasi Zakat Muzakki"
      :description="`Konfirmasi penerimaan zakat dari ${confirmMuzakki.name}? Nominal uang akan otomatis dicatat ke Kas Masuk masjid.`"
      confirm-text="Ya, Konfirmasi"
      :processing="statusForm.processing"
      @confirm="executeConfirmMuzakki"
    />
  </AuthenticatedLayout>
</template>
