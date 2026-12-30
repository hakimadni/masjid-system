<script setup>
import { ref } from "vue"
import { Head, Link, useForm } from "@inertiajs/vue3"
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import AnimalStatusBadge from "@/Components/qurban/AnimalStatusBadge.vue"
import RecordDetailModal from "@/Components/RecordDetailModal.vue"
import Dialog from "@/Components/ui/dialog/Dialog.vue"
import MobileFab from "@/Components/MobileFab.vue"
import PageHeader from "@/Components/ui/page/PageHeader.vue"
import Button from "@/Components/ui/button/Button.vue"
import Input from "@/Components/ui/input/Input.vue"
import Select from "@/Components/ui/select/Select.vue"

defineProps({ animals: Object })

const createDialogOpen = ref(false)
const createForm = useForm({
  type: "sapi",
  weight: "",
  price: "",
  supplier: "",
  location: "",
  slaughter_type: "onsite",
  status: "available",
})

const submitCreate = () => {
  createForm.post(route("animals.store"), {
    preserveScroll: true,
    onSuccess: () => {
      createDialogOpen.value = false
      createForm.reset()
      createForm.type = "sapi"
      createForm.slaughter_type = "onsite"
      createForm.status = "available"
    },
  })
}

const capacityFor = (animal) => (animal?.capacity ?? (animal?.type === "sapi" ? 7 : 1))

const detailOpen = ref(false)
const detailItem = ref(null)
const detailModal = ref(null)
const photoPreview = ref(null)
const deleteForm = useForm({})
const editForm = useForm({
  _method: "put",
  type: "kambing", weight: "", price: "", supplier: "", location: "",
  slaughter_type: "onsite", vendor: "", vendor_cost: "", pickup_schedule: "",
  status: "available", photo: null,
})

const rupiah = (v) => `Rp ${Number(v || 0).toLocaleString("id-ID")}`
const openDetail = (animal) => { detailItem.value = animal; detailOpen.value = true }

const fillEditForm = () => {
  const a = detailItem.value
  if (!a) return
  editForm.clearErrors()
  editForm.type = a.type ?? "kambing"
  editForm.weight = a.weight ?? ""
  editForm.price = a.price ?? ""
  editForm.supplier = a.supplier ?? ""
  editForm.location = a.location ?? ""
  editForm.slaughter_type = a.slaughter_type ?? "onsite"
  editForm.vendor = a.vendor ?? ""
  editForm.vendor_cost = a.vendor_cost ?? ""
  editForm.pickup_schedule = a.pickup_schedule ? String(a.pickup_schedule).slice(0, 10) : ""
  editForm.status = a.status ?? "available"
  editForm.photo = null
  photoPreview.value = null
}

const onPhotoChange = (e) => {
  const file = e.target.files[0] ?? null
  editForm.photo = file
  photoPreview.value = file ? URL.createObjectURL(file) : null
}

const saveDetail = () => {
  if (!detailItem.value) return
  editForm.post(route("animals.update", detailItem.value.id), {
    preserveScroll: true,
    forceFormData: true,
    onSuccess: () => { detailModal.value?.stopEditing(); detailOpen.value = false },
  })
}

const deleteDetail = () => {
  if (!detailItem.value) return
  deleteForm.delete(route("animals.destroy", detailItem.value.id), {
    preserveScroll: true,
    onSuccess: () => { detailOpen.value = false },
  })
}
</script>

<template>
<Head title="Hewan Qurban" />
<AuthenticatedLayout title="Hewan Qurban">
  <div class="space-y-6">
    <PageHeader title="Daftar Hewan Qurban" description="Kelola data hewan qurban, kapasitas slot peserta, dan status penyembelihan.">
      <template #actions>
        <Button class="hidden md:inline-flex" @click="createDialogOpen = true">Tambah Hewan</Button>
      </template>
    </PageHeader>

    <div class="max-w-7xl mx-auto">
      <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl border border-slate-200/80 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100 transition-colors">
        <div class="p-6">
          
          <!-- Mobile List -->
          <div class="block md:hidden space-y-4 mb-6">
            <div v-for="animal in animals.data" :key="animal.id" class="group relative flex flex-col cursor-pointer rounded-3xl border border-emerald-900/5 bg-white shadow-lg shadow-emerald-900/5 ring-1 ring-slate-100/50 p-4 active:scale-95 transition-all dark:border-slate-800 dark:bg-slate-800/90 dark:shadow-slate-950/40 dark:ring-slate-800" @click="openDetail(animal)">
              <div class="flex items-center justify-between">
                <div>
                  <p class="font-bold text-slate-800 dark:text-slate-100 text-base leading-tight">Hewan {{ animal.animal_number ?? animal.display_number ?? ('#' + animal.id) }} - <span class="capitalize">{{ animal.type }}</span></p>
                  <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-1">{{ animal.weight }} kg • Rp {{ Number(animal.price).toLocaleString('id-ID') }}</p>
                </div>
                <div class="text-right">
                  <AnimalStatusBadge :status="animal.status" />
                </div>
              </div>
              <div class="mt-4 flex gap-2">
                <button type="button" class="flex-1 inline-flex justify-center items-center px-4 py-2 bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 dark:hover:bg-emerald-900/60 font-semibold text-sm rounded-xl hover:bg-emerald-200 transition" @click.stop="openDetail(animal)">
                  Lihat Detail
                </button>
              </div>
            </div>
            
            <div v-if="!animals.data || animals.data.length === 0" class="text-center py-8 text-slate-500 dark:text-slate-400">
              Belum ada data hewan
            </div>
          </div>

          <table class="hidden md:table w-full text-left text-sm">
            <thead>
              <tr class="border-b-2 border-slate-200 dark:border-slate-800">
                <th class="px-4 py-3 font-semibold">No</th>
                <th class="px-4 py-3 font-semibold">Jenis</th>
                <th class="px-4 py-3 font-semibold">Berat</th>
                <th class="px-4 py-3 font-semibold">Harga</th>
                <th class="px-4 py-3 font-semibold">Pemasok</th>
                <th class="px-4 py-3 font-semibold">Lokasi</th>
                <th class="px-4 py-3 font-semibold">Status</th>
                <th class="px-4 py-3 font-semibold">Peserta</th>
                <th class="px-4 py-3 font-semibold"></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(animal, idx) in animals.data" :key="animal.id" class="cursor-pointer border-t border-slate-100 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/60" @click="openDetail(animal)">
                <td class="px-4 py-3">{{ idx + 1 + ((animals.current_page - 1) * animals.per_page) }}</td>
                <td class="px-4 py-3 capitalize">{{ animal.type }}</td>
                <td class="px-4 py-3">{{ animal.weight }} kg</td>
                <td class="px-4 py-3">Rp {{ Number(animal.price).toLocaleString('id-ID') }}</td>
                <td class="px-4 py-3">{{ animal.supplier }}</td>
                <td class="px-4 py-3">{{ animal.location }}</td>
                <td class="px-4 py-3"><AnimalStatusBadge :status="animal.status" /></td>
                <td class="px-4 py-3">{{ animal.participants_count }}/{{ capacityFor(animal) }}</td>
                <td class="px-4 py-3" @click.stop>
                  <button type="button" class="inline-block px-3 py-1 text-sm bg-blue-600 text-white rounded hover:bg-blue-700" @click="openDetail(animal)">
                    Detail
                  </button>
                </td>
              </tr>
              <tr v-if="!animals.data || animals.data.length === 0">
                <td colspan="9" class="px-4 py-8 text-center text-slate-400">Belum ada data hewan</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <RecordDetailModal
    ref="detailModal"
    v-model:open="detailOpen"
    :title="detailItem ? `Hewan #${detailItem.id} - ${detailItem.type}` : 'Detail Hewan'"
    :subtitle="detailItem?.location || ''"
    :processing="editForm.processing || deleteForm.processing"
    :delete-description="detailItem ? `Hapus Hewan #${detailItem.id}? Peserta terkait dapat terdampak. Tindakan ini tidak dapat dibatalkan.` : ''"
    @edit-start="fillEditForm"
    @save="saveDetail"
    @delete="deleteDetail"
  >
    <template #view>
      <div v-if="detailItem" class="space-y-4 text-sm">
        <img v-if="detailItem.photo_url" :src="detailItem.photo_url" alt="" class="h-48 w-full rounded-xl border object-cover" />
        <dl class="grid grid-cols-2 gap-3">
          <div><dt class="text-xs text-slate-500">Jenis</dt><dd class="font-medium capitalize text-slate-900">{{ detailItem.type }}</dd></div>
          <div><dt class="text-xs text-slate-500">Status</dt><dd><AnimalStatusBadge :status="detailItem.status" /></dd></div>
          <div><dt class="text-xs text-slate-500">Berat</dt><dd class="font-medium text-slate-900">{{ detailItem.weight }} kg</dd></div>
          <div><dt class="text-xs text-slate-500">Harga</dt><dd class="font-medium text-slate-900">{{ rupiah(detailItem.price) }}</dd></div>
          <div><dt class="text-xs text-slate-500">Pemasok</dt><dd class="font-medium text-slate-900">{{ detailItem.supplier }}</dd></div>
          <div><dt class="text-xs text-slate-500">Lokasi</dt><dd class="font-medium text-slate-900">{{ detailItem.location }}</dd></div>
          <div><dt class="text-xs text-slate-500">Penyembelihan</dt><dd class="font-medium capitalize text-slate-900">{{ detailItem.slaughter_type }}</dd></div>
          <div><dt class="text-xs text-slate-500">Peserta</dt><dd class="font-medium text-slate-900">{{ detailItem.participants_count ?? 0 }}/{{ capacityFor(detailItem) }}</dd></div>
          <template v-if="detailItem.slaughter_type === 'penjagalan'">
            <div><dt class="text-xs text-slate-500">Vendor</dt><dd class="font-medium text-slate-900">{{ detailItem.vendor || "-" }}</dd></div>
            <div><dt class="text-xs text-slate-500">Biaya vendor</dt><dd class="font-medium text-slate-900">{{ rupiah(detailItem.vendor_cost) }}</dd></div>
          </template>
        </dl>
        <Link :href="route('animals.show', detailItem.id)" class="inline-block text-sm font-medium text-emerald-700 hover:underline">Buka halaman lengkap (peserta &amp; penyembelihan) &rarr;</Link>
      </div>
    </template>

    <template #edit>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="mb-1.5 block text-sm font-medium text-slate-900">Jenis</label>
          <Select v-model="editForm.type"><option value="kambing">Kambing</option><option value="sapi">Sapi</option></Select>
          <p v-if="editForm.errors.type" class="mt-1 text-xs text-rose-600">{{ editForm.errors.type }}</p>
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium text-slate-900">Status</label>
          <Select v-model="editForm.status">
            <option value="available">Tersedia</option><option value="assigned">Ditugaskan</option>
            <option value="slaughtered">Disembelih</option><option value="distributed">Didistribusikan</option>
          </Select>
          <p v-if="editForm.errors.status" class="mt-1 text-xs text-rose-600">{{ editForm.errors.status }}</p>
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium text-slate-900">Berat (kg)</label>
          <Input v-model="editForm.weight" type="number" min="1" step="0.1" />
          <p v-if="editForm.errors.weight" class="mt-1 text-xs text-rose-600">{{ editForm.errors.weight }}</p>
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium text-slate-900">Harga (Rp)</label>
          <Input v-model="editForm.price" type="number" min="1" />
          <p v-if="editForm.errors.price" class="mt-1 text-xs text-rose-600">{{ editForm.errors.price }}</p>
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium text-slate-900">Pemasok</label>
          <Input v-model="editForm.supplier" />
          <p v-if="editForm.errors.supplier" class="mt-1 text-xs text-rose-600">{{ editForm.errors.supplier }}</p>
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium text-slate-900">Lokasi</label>
          <Input v-model="editForm.location" />
          <p v-if="editForm.errors.location" class="mt-1 text-xs text-rose-600">{{ editForm.errors.location }}</p>
        </div>
        <div class="col-span-2">
          <label class="mb-1.5 block text-sm font-medium text-slate-900">Penyembelihan</label>
          <Select v-model="editForm.slaughter_type"><option value="onsite">Di lokasi</option><option value="penjagalan">Penjagalan (vendor)</option></Select>
        </div>
        <template v-if="editForm.slaughter_type === 'penjagalan'">
          <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Vendor</label>
            <Input v-model="editForm.vendor" />
            <p v-if="editForm.errors.vendor" class="mt-1 text-xs text-rose-600">{{ editForm.errors.vendor }}</p>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Biaya vendor (Rp)</label>
            <Input v-model="editForm.vendor_cost" type="number" min="0" />
            <p v-if="editForm.errors.vendor_cost" class="mt-1 text-xs text-rose-600">{{ editForm.errors.vendor_cost }}</p>
          </div>
          <div class="col-span-2">
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Jadwal pengambilan</label>
            <Input v-model="editForm.pickup_schedule" type="date" />
            <p v-if="editForm.errors.pickup_schedule" class="mt-1 text-xs text-rose-600">{{ editForm.errors.pickup_schedule }}</p>
          </div>
        </template>
      </div>
      <div>
        <label class="mb-1.5 block text-sm font-medium text-slate-900">Ganti foto (opsional)</label>
        <input type="file" accept="image/*" @change="onPhotoChange" class="block w-full text-sm text-slate-500 file:mr-4 file:rounded-md file:border-0 file:bg-slate-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-100" />
        <img v-if="photoPreview" :src="photoPreview" alt="" class="mt-2 h-20 w-20 rounded border object-cover" />
        <p v-if="editForm.errors.photo" class="mt-1 text-xs text-rose-600">{{ editForm.errors.photo }}</p>
      </div>
    </template>
  </RecordDetailModal>

  <MobileFab @click="createDialogOpen = true" />
  <Dialog :open="createDialogOpen" title="Tambah Hewan Qurban" @close="createDialogOpen = false">
    <form @submit.prevent="submitCreate" class="p-5 space-y-4">
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="mb-1 block text-sm font-medium">Jenis</label>
          <Select v-model="createForm.type">
            <option value="sapi">Sapi (7 slot)</option>
            <option value="kambing">Kambing (1 slot)</option>
          </Select>
          <p v-if="createForm.errors.type" class="mt-1 text-xs text-rose-600">{{ createForm.errors.type }}</p>
        </div>
        <div>
          <label class="mb-1 block text-sm font-medium">Penyembelihan</label>
          <Select v-model="createForm.slaughter_type">
            <option value="onsite">Di lokasi</option>
            <option value="penjagalan">Penjagalan (vendor)</option>
          </Select>
        </div>
        <div>
          <label class="mb-1 block text-sm font-medium">Berat (kg)</label>
          <Input v-model="createForm.weight" type="number" min="1" step="0.1" required />
          <p v-if="createForm.errors.weight" class="mt-1 text-xs text-rose-600">{{ createForm.errors.weight }}</p>
        </div>
        <div>
          <label class="mb-1 block text-sm font-medium">Harga (Rp)</label>
          <Input v-model="createForm.price" type="number" min="1" required />
          <p v-if="createForm.errors.price" class="mt-1 text-xs text-rose-600">{{ createForm.errors.price }}</p>
        </div>
        <div>
          <label class="mb-1 block text-sm font-medium">Pemasok</label>
          <Input v-model="createForm.supplier" required />
          <p v-if="createForm.errors.supplier" class="mt-1 text-xs text-rose-600">{{ createForm.errors.supplier }}</p>
        </div>
        <div>
          <label class="mb-1 block text-sm font-medium">Lokasi</label>
          <Input v-model="createForm.location" required />
          <p v-if="createForm.errors.location" class="mt-1 text-xs text-rose-600">{{ createForm.errors.location }}</p>
        </div>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <Button type="button" variant="outline" @click="createDialogOpen = false">Batal</Button>
        <Button type="submit" :disabled="createForm.processing">{{ createForm.processing ? "Menyimpan..." : "Simpan Hewan" }}</Button>
      </div>
    </form>
  </Dialog>
</AuthenticatedLayout>
</template>
