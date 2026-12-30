<script setup>
import { computed, ref } from "vue"
import ConfirmDialog from "@/Components/ui/dialog/ConfirmDialog.vue"
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import AnimalStatusBadge from "@/Components/qurban/AnimalStatusBadge.vue"
import PaymentBadge from "@/Components/qurban/PaymentBadge.vue"
import Card from "@/Components/ui/card/Card.vue"
import Button from "@/Components/ui/button/Button.vue"
import Input from "@/Components/ui/input/Input.vue"
import Select from "@/Components/ui/select/Select.vue"
import Badge from "@/Components/ui/badge/Badge.vue"
import Dialog from "@/Components/ui/dialog/Dialog.vue"
import { Head, Link, useForm } from "@inertiajs/vue3"
import { statusLabel } from "@/lib/labels"

const props = defineProps({ animal: Object })

const animalNumber = (a) => a?.animal_number ?? a?.display_number ?? `#${a?.id}`
const capacity = computed(() => (props.animal.type === "sapi" ? 7 : 1))
const participants = computed(() => props.animal.participants ?? [])
const isFull = computed(() => participants.value.length >= capacity.value)

const editing = ref(false)
const form = useForm({
  type: props.animal.type,
  weight: props.animal.weight ?? "",
  price: props.animal.price ?? "",
  supplier: props.animal.supplier ?? "",
  location: props.animal.location ?? "",
  slaughter_type: props.animal.slaughter_type ?? "onsite",
  vendor: props.animal.vendor ?? "",
  vendor_cost: props.animal.vendor_cost ?? "",
  pickup_schedule: props.animal.pickup_schedule ?? "",
  status: props.animal.status ?? "available",
})
const submitEdit = () => form.put(route("animals.update", props.animal.id), { onSuccess: () => { editing.value = false } })
const confirmState = ref({ open: false, title: "", description: "", action: null })
const openConfirm = (title, description, action) => { confirmState.value = { open: true, title, description, action } }
const runConfirm = () => { const fn = confirmState.value.action; confirmState.value.open = false; if (fn) fn() }
const destroy = () => openConfirm("Hapus Hewan Qurban", `Yakin ingin menghapus hewan ${animalNumber(props.animal)}?`, () => useForm({}).delete(route("animals.destroy", props.animal.id)))

const participantDialog = ref(false)
const participantEditing = ref(null)
const blankParticipant = () => ({ animal_id: props.animal.id, name: "", phone: "", amount_due: "", amount_paid: "", payment_status: "unpaid" })
const participantForm = useForm(blankParticipant())

const openAdd = () => {
  participantEditing.value = null
  Object.assign(participantForm, blankParticipant())
  participantForm.clearErrors()
  participantDialog.value = true
}
const openEditParticipant = (p) => {
  participantEditing.value = p
  Object.assign(participantForm, {
    animal_id: p.animal_id ?? props.animal.id,
    name: p.name ?? "",
    phone: p.phone ?? "",
    amount_due: p.amount_due ?? "",
    amount_paid: p.amount_paid ?? "",
    payment_status: p.payment_status ?? "unpaid",
  })
  participantForm.clearErrors()
  participantDialog.value = true
}
const saveParticipant = () => {
  const options = { preserveScroll: true, onSuccess: () => { participantDialog.value = false } }
  participantEditing.value
    ? participantForm.put(route("participants.update", participantEditing.value.id), options)
    : participantForm.post(route("participants.store"), options)
}
const removeParticipant = (p) => {
  openConfirm("Keluarkan Peserta", `Keluarkan ${p.name} dari ${animalNumber(props.animal)}?`, () => {
    useForm({}).delete(route("participants.destroy", p.id), { preserveScroll: true })
  })
}

const formatCurrency = (v) => new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 }).format(Number(v || 0))
</script>

<template>
  <Head :title="'Hewan ' + animalNumber(animal)" />
  <AuthenticatedLayout :title="'Hewan ' + animalNumber(animal)">

    <div class="mb-4 flex flex-wrap items-center gap-3">
      <Link :href="route('animals.index')"><Button variant="ghost">&larr; Kembali</Button></Link>
      <Button v-if="!editing" size="sm" @click="editing = true">Ubah</Button>
      <Button v-else size="sm" variant="outline" @click="editing = false">Batal</Button>
      <Button size="sm" variant="destructive" @click="destroy">Hapus</Button>
    </div>

    <Card v-if="!editing" class="p-6">
      <div class="mb-4 flex flex-wrap items-center gap-3">
        <Badge>{{ animalNumber(animal) }}</Badge>
        <Badge>{{ animal.type }}</Badge>
        <AnimalStatusBadge :status="animal.status" />
        <span class="text-xs text-slate-500">Tahun {{ animal.animal_year ?? "—" }}</span>
      </div>
      <div class="grid gap-4 text-sm md:grid-cols-3">
        <div><p class="text-slate-500">Berat</p><p class="font-medium">{{ animal.weight }} kg</p></div>
        <div><p class="text-slate-500">Harga</p><p class="font-medium">{{ formatCurrency(animal.price) }}</p></div>
        <div><p class="text-slate-500">Pemasok</p><p class="font-medium">{{ animal.supplier }}</p></div>
        <div><p class="text-slate-500">Lokasi</p><p class="font-medium">{{ animal.location }}</p></div>
        <div><p class="text-slate-500">Tipe Sembelih</p><p class="font-medium">{{ animal.slaughter_type }}</p></div>
        <div><p class="text-slate-500">Vendor</p><p class="font-medium">{{ animal.vendor ?? "—" }}</p></div>
        <div><p class="text-slate-500">Biaya Vendor</p><p class="font-medium">{{ animal.vendor_cost ? formatCurrency(animal.vendor_cost) : "—" }}</p></div>
        <div><p class="text-slate-500">Jadwal Jemput</p><p class="font-medium">{{ animal.pickup_schedule ?? "—" }}</p></div>
      </div>

      <!-- Peserta: tambah / ubah / keluarkan langsung dari hewan -->
      <div class="mt-6 border-t pt-4">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
          <p class="text-sm font-semibold text-slate-700">
            Peserta ({{ participants.length }}/{{ capacity }})
            <span v-if="isFull" class="ml-2 text-xs font-normal text-emerald-700">penuh</span>
          </p>
          <Button size="sm" :disabled="isFull" @click="openAdd">Tambah Peserta</Button>
        </div>

        <p v-if="!participants.length" class="py-4 text-sm text-slate-500">Belum ada peserta pada hewan ini.</p>
        <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="border-b text-xs uppercase text-slate-500">
            <tr>
              <th class="py-2 pr-4">Slot</th>
              <th class="py-2 pr-4">Nama</th>
              <th class="py-2 pr-4">Telepon</th>
              <th class="py-2 pr-4">Dibayar</th>
              <th class="py-2 pr-4">Status</th>
              <th class="py-2 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in participants" :key="p.id" class="border-b border-slate-50">
              <td class="py-2 pr-4">{{ p.slot_number ?? "—" }}</td>
              <td class="py-2 pr-4 font-medium">{{ p.name }}</td>
              <td class="py-2 pr-4 text-slate-600">{{ p.phone }}</td>
              <td class="py-2 pr-4">{{ formatCurrency(p.amount_paid) }}</td>
              <td class="py-2 pr-4"><PaymentBadge :status="p.payment_status" /></td>
              <td class="py-2 text-right whitespace-nowrap">
                <Link :href="route('participants.show', p.id)" class="text-xs font-medium text-slate-600 hover:underline">Rincian</Link>
                <button type="button" class="ml-3 text-xs font-medium text-emerald-700 hover:underline" @click="openEditParticipant(p)">Ubah</button>
                <button type="button" class="ml-3 text-xs font-medium text-rose-600 hover:underline" @click="removeParticipant(p)">Keluarkan</button>
              </td>
            </tr>
          </tbody>
        </table>
        </div>
      </div>

      <!-- Penyembelihan -->
      <div v-if="animal.slaughtering" class="mt-6 border-t pt-4">
        <p class="mb-2 text-sm font-semibold text-slate-700">Penyembelihan</p>
        <div class="grid gap-2 text-sm md:grid-cols-3">
          <p>Tanggal: <span class="font-medium">{{ animal.slaughtering.date }}</span></p>
          <p>Lokasi: <span class="font-medium">{{ animal.slaughtering.location }}</span></p>
          <p>Daging: <span class="font-medium">{{ animal.slaughtering.meat_total_kg ?? "—" }} kg</span></p>
          <p>Distribusi: <Badge size="sm">{{ statusLabel(animal.slaughtering.distribution_status) }}</Badge></p>
        </div>
      </div>
    </Card>

    <!-- Edit hewan -->
    <Card v-else class="p-6">
      <p class="mb-4 text-sm font-semibold text-slate-800">Ubah {{ animalNumber(animal) }}</p>
      <div class="grid gap-4 md:grid-cols-3">
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-600">Tipe</label>
          <Select v-model="form.type"><option value="sapi">Sapi</option><option value="kambing">Kambing</option></Select>
          <p v-if="form.errors.type" class="mt-1 text-xs text-rose-600">{{ form.errors.type }}</p>
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-600">Berat (kg)</label>
          <Input v-model="form.weight" type="number" min="1" step="0.1" />
          <p v-if="form.errors.weight" class="mt-1 text-xs text-rose-600">{{ form.errors.weight }}</p>
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-600">Harga</label>
          <Input v-model="form.price" type="number" min="1" />
          <p v-if="form.errors.price" class="mt-1 text-xs text-rose-600">{{ form.errors.price }}</p>
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-600">Pemasok</label>
          <Input v-model="form.supplier" />
          <p v-if="form.errors.supplier" class="mt-1 text-xs text-rose-600">{{ form.errors.supplier }}</p>
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-600">Lokasi</label>
          <Input v-model="form.location" />
          <p v-if="form.errors.location" class="mt-1 text-xs text-rose-600">{{ form.errors.location }}</p>
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-600">Tipe Sembelih</label>
          <Select v-model="form.slaughter_type"><option value="onsite">Di lokasi</option><option value="penjagalan">Penjagalan</option></Select>
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-600">Status</label>
          <Select v-model="form.status">
            <option value="available">Tersedia</option>
            <option value="assigned">Terisi</option>
            <option value="slaughtered">Disembelih</option>
            <option value="distributed">Didistribusi</option>
          </Select>
        </div>
      </div>
      <div class="mt-4 flex gap-3">
        <Button @click="submitEdit" :disabled="form.processing">Simpan</Button>
        <Button variant="outline" @click="editing = false">Batal</Button>
      </div>
    </Card>

    <!-- Dialog peserta -->
    <Dialog v-model:open="participantDialog" :title="participantEditing ? 'Ubah Peserta' : 'Tambah Peserta'" :description="animalNumber(animal)">
      <div class="space-y-3 p-6">
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-600">Nama</label>
          <Input v-model="participantForm.name" placeholder="Nama peserta" />
          <p v-if="participantForm.errors.name" class="mt-1 text-xs text-rose-600">{{ participantForm.errors.name }}</p>
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-600">Telepon</label>
          <Input v-model="participantForm.phone" placeholder="08xxxxxxxxxx" />
          <p v-if="participantForm.errors.phone" class="mt-1 text-xs text-rose-600">{{ participantForm.errors.phone }}</p>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="mb-1 block text-xs font-medium text-slate-600">Tagihan</label>
            <Input v-model="participantForm.amount_due" type="number" min="0" />
            <p v-if="participantForm.errors.amount_due" class="mt-1 text-xs text-rose-600">{{ participantForm.errors.amount_due }}</p>
          </div>
          <div>
            <label class="mb-1 block text-xs font-medium text-slate-600">Terbayar</label>
            <Input v-model="participantForm.amount_paid" type="number" min="0" />
            <p v-if="participantForm.errors.amount_paid" class="mt-1 text-xs text-rose-600">{{ participantForm.errors.amount_paid }}</p>
          </div>
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-600">Status Bayar</label>
          <Select v-model="participantForm.payment_status">
            <option value="unpaid">Belum bayar</option>
            <option value="partial">Sebagian</option>
            <option value="paid">Lunas</option>
          </Select>
          <p v-if="participantForm.errors.payment_status" class="mt-1 text-xs text-rose-600">{{ participantForm.errors.payment_status }}</p>
        </div>
        <p v-if="participantForm.errors.animal_id" class="text-xs text-rose-600">{{ participantForm.errors.animal_id }}</p>
        <div class="flex justify-end gap-2 pt-2">
          <Button variant="outline" @click="participantDialog = false">Batal</Button>
          <Button :disabled="participantForm.processing" @click="saveParticipant">Simpan</Button>
        </div>
      </div>
    </Dialog>

  <ConfirmDialog :open="confirmState.open" :title="confirmState.title" :description="confirmState.description" confirm-text="Ya, Hapus" danger @update:open="confirmState.open = $event" @confirm="runConfirm" />
</AuthenticatedLayout>
</template>
