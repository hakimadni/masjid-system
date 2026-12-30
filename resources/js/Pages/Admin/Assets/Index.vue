<script setup>
import Dialog from "@/Components/ui/dialog/Dialog.vue"
import MobileFab from "@/Components/MobileFab.vue"
import { computed, ref } from "vue"
import { Head, router, useForm, usePage } from "@inertiajs/vue3"
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import StatCard from "@/Components/qurban/StatCard.vue"
import Card from "@/Components/ui/card/Card.vue"
import Button from "@/Components/ui/button/Button.vue"
import DataTable from "@/Components/ui/table/DataTable.vue"
import TableSkeleton from "@/Components/ui/table/TableSkeleton.vue"
import EmptyState from "@/Components/ui/empty/EmptyState.vue"
import Input from "@/Components/ui/input/Input.vue"
import Select from "@/Components/ui/select/Select.vue"
import Textarea from "@/Components/ui/textarea/Textarea.vue"
import StatusBadge from "@/Components/ui/status/StatusBadge.vue"
import ActionMenu from "@/Components/ui/dropdown/ActionMenu.vue"
import ConfirmDialog from "@/Components/ui/dialog/ConfirmDialog.vue"
import PageHeader from "@/Components/ui/page/PageHeader.vue"
import RecordDetailModal from "@/Components/RecordDetailModal.vue"
import { statusLabel } from "@/lib/labels"

const props = defineProps({
  filters: { type: Object, required: true },
  assets: { type: Object, required: true },
  summary: { type: Object, required: true },
  categories: { type: Array, required: true },
})

const page = usePage()
const flash = computed(() => page.props.flash ?? {})
const errors = computed(() => page.props.errors ?? {})
const loadingTable = ref(false)

const filterForm = useForm({
  search: props.filters.search ?? "",
  status: props.filters.status ?? "",
  condition: props.filters.condition ?? "",
  category: props.filters.category ?? "",
})

const createDialogOpen = ref(false)
const createForm = useForm({
  name: "",
  category: "",
  location: "",
  quantity: 1,
  condition: "baik",
  status: "active",
  notes: "",
  photo: null,
})

const photoPreview = ref(null)
const onPhotoChange = (e) => {
  const file = e.target.files[0]
  createForm.photo = file
  if (file) {
    photoPreview.value = URL.createObjectURL(file)
  } else {
    photoPreview.value = null
  }
}

const confirmDelete = ref(false)
const selectedItem = ref(null)
const deleteForm = useForm({})

const errorFor = (key) => errors.value[key] ?? ""

const visitTable = (url, data = filterForm.data()) => {
  loadingTable.value = true
  router.get(url, data, {
    preserveState: true,
    replace: true,
    preserveScroll: true,
    onFinish: () => { loadingTable.value = false },
  })
}

const applyFilters = () => visitTable(route("assets.index"))
const resetFilters = () => {
  filterForm.search = ""
  filterForm.category = ""
  filterForm.condition = ""
  filterForm.status = ""
  applyFilters()
}
const submitCreate = () => createForm.post(route("assets.store"), {
  preserveScroll: true,
  onSuccess: () => {
    createDialogOpen.value = false
    createForm.reset()
    photoPreview.value = null
  },
})
const updateStatus = (id, status) => useForm({ status }).patch(route("assets.update-status", id), { preserveScroll: true })

const openDeleteDialog = (item) => { selectedItem.value = item; confirmDelete.value = true }
const closeDeleteDialog = () => { confirmDelete.value = false; selectedItem.value = null }

const destroyAsset = () => {
  if (!selectedItem.value) return
  deleteForm.delete(route("assets.destroy", selectedItem.value.id), {
    preserveScroll: true,
    onSuccess: closeDeleteDialog,
  })
}

const actionItems = (item) => [
  { key: "detail", label: "Rincian" },
  { key: "active", label: "Aktifkan", disabled: item.status === "active" },
  { key: "maintenance", label: "Perawatan", disabled: item.status === "maintenance" },
  { key: "archived", label: "Arsipkan", tone: "danger", disabled: item.status === "archived" },
  { key: "delete", label: "Hapus", tone: "danger" },
]

const handleAction = (item, key) => {
  if (key === "detail") router.visit(route("assets.show", item.id))
  if (key === "active") updateStatus(item.id, "active")
  if (key === "maintenance") updateStatus(item.id, "maintenance")
  if (key === "archived") updateStatus(item.id, "archived")
  if (key === "delete") openDeleteDialog(item)
}

// ---- Detail modal (view / edit / delete) ----
const detailOpen = ref(false)
const detailItem = ref(null)
const detailModal = ref(null)
const editPhotoPreview = ref(null)
const editForm = useForm({
  _method: "put",
  name: "", category: "", location: "", quantity: 1,
  condition: "baik", status: "active", notes: "", photo: null,
})

const openDetail = (item) => {
  detailItem.value = item
  detailOpen.value = true
}

const fillEditForm = () => {
  const i = detailItem.value
  if (!i) return
  editForm.clearErrors()
  editForm.name = i.name ?? ""
  editForm.category = i.category ?? ""
  editForm.location = i.location ?? ""
  editForm.quantity = i.quantity ?? 1
  editForm.condition = i.condition ?? "baik"
  editForm.status = i.status ?? "active"
  editForm.notes = i.notes ?? ""
  editForm.photo = null
  editPhotoPreview.value = null
}

const onEditPhoto = (e) => {
  const file = e.target.files[0] ?? null
  editForm.photo = file
  editPhotoPreview.value = file ? URL.createObjectURL(file) : null
}

const saveDetail = () => {
  if (!detailItem.value) return
  // multipart + method spoofing so the optional photo upload works with PUT
  editForm.post(route("assets.update", detailItem.value.id), {
    preserveScroll: true,
    forceFormData: true,
    onSuccess: () => { detailModal.value?.stopEditing(); detailOpen.value = false },
  })
}

const deleteDetail = () => {
  if (!detailItem.value) return
  deleteForm.delete(route("assets.destroy", detailItem.value.id), {
    preserveScroll: true,
    onSuccess: () => { detailOpen.value = false },
  })
}

const conditionLabel = (c) => ({ baik: "Baik", perlu_perbaikan: "Perlu Perbaikan", rusak: "Rusak" }[c] ?? c)
</script>

<template>
  <Head title="Inventaris" />

  <AuthenticatedLayout title="Inventaris">
    <div class="space-y-6">
      

      <PageHeader title="Inventaris" description="Kelola aset, perlengkapan, dan inventaris masjid.">
        <template #actions>
          <Button class="hidden md:inline-flex" @click="createDialogOpen = true">Tambah Inventaris</Button>
        </template>
      </PageHeader>

      <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <StatCard title="Aset Aktif" :value="summary.active_total" />
        <StatCard title="Perlu Perawatan" :value="summary.maintenance_total" />
        <StatCard title="Diarsipkan" :value="summary.archived_total" />
        <StatCard title="Total Unit" :value="summary.quantity_total" />
      </div>

      <Card class="p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <p class="text-sm font-semibold text-slate-900">Filter Inventaris</p>
            <p class="mt-1 text-sm text-slate-500">Telusuri barang berdasarkan kategori, kondisi, dan status perawatan.</p>
          </div>
          <div class="flex gap-2">
            <Button variant="outline" @click="resetFilters">Atur Ulang</Button>
            <Button :disabled="filterForm.processing" @click="applyFilters">{{ filterForm.processing ? "Memuat..." : "Terapkan" }}</Button>
          </div>
        </div>
        <div class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-4">
          <Input v-model="filterForm.search" placeholder="Cari nama / lokasi / catatan" />
          <Select v-model="filterForm.category">
            <option value="">Semua kategori</option>
            <option v-for="item in categories" :key="item" :value="item">{{ item }}</option>
          </Select>
          <Select v-model="filterForm.condition">
            <option value="">Semua kondisi</option>
            <option value="baik">Baik</option>
            <option value="perlu_perbaikan">Perlu Perbaikan</option>
            <option value="rusak">Rusak</option>
          </Select>
          <Select v-model="filterForm.status">
            <option value="">Semua status</option>
            <option value="active">Aktif</option>
            <option value="maintenance">Perawatan</option>
            <option value="archived">Arsip</option>
          </Select>
        </div>
      </Card>

      

      <Card class="p-0">
        <div class="border-b border-slate-200 px-5 py-4">
          <p class="text-sm font-semibold text-slate-900">Daftar Inventaris</p>
        </div>
        <div class="p-5">
          <TableSkeleton v-if="loadingTable" :rows="6" :columns="5" />
          <template v-else>
            <DataTable v-if="assets.data.length" :data="assets.data">
              <template #mobile-card="{ item }">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800/70" @click="openDetail(item)">
                  <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                      <p class="font-semibold text-slate-900 dark:text-slate-100 truncate">{{ item.name }}</p>
                      <p class="text-xs text-slate-500 dark:text-slate-400">{{ item.category || "-" }} • {{ item.location || "-" }}</p>
                    </div>
                    <StatusBadge :status="item.condition || item.status" />
                  </div>
                  <div class="mt-2 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                    <span>Jumlah: {{ item.quantity }}</span>
                    <span>{{ item.notes || "Tanpa catatan" }}</span>
                  </div>
                </div>
              </template>
              <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                  <th class="px-4 py-3 text-left">Foto</th>
                  <th class="px-4 py-3 text-left">Barang</th>
                  <th class="px-4 py-3 text-left">Kategori / Lokasi</th>
                  <th class="px-4 py-3 text-left">Jumlah</th>
                  <th class="px-4 py-3 text-left">Status</th>
                  <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in assets.data" :key="item.id" class="cursor-pointer border-t border-slate-100 hover:bg-slate-50" @click="openDetail(item)">
                  <td class="px-4 py-3">
                    <img v-if="item.photo_url" :src="item.photo_url" alt="" class="h-10 w-10 rounded object-cover border" />
                    <div v-else class="h-10 w-10 rounded bg-slate-100 flex items-center justify-center text-xs text-slate-400">Tanpa gambar</div>
                  </td>
                  <td class="px-4 py-3">
                    <p class="font-medium text-slate-900">{{ item.name }}</p>
                    <p class="text-xs text-slate-500">{{ item.notes || "Tanpa catatan" }}</p>
                  </td>
                  <td class="px-4 py-3 text-sm text-slate-600">
                    <p>{{ item.category || "-" }}</p>
                    <p class="text-xs text-slate-500">{{ item.location || "-" }}</p>
                  </td>
                  <td class="px-4 py-3 text-sm text-slate-600">
                    <p>{{ item.quantity }} unit</p>
                    <p class="text-xs text-slate-500">{{ statusLabel(item.condition) }}</p>
                  </td>
                  <td class="px-4 py-3"><StatusBadge :status="item.status" /></td>
                  <td class="px-4 py-3 text-right" @click.stop>
                    <div class="flex justify-end">
                      <ActionMenu :items="actionItems(item)" @select="handleAction(item, $event)" />
                    </div>
                  </td>
                </tr>
              </tbody>
            </DataTable>
            <EmptyState v-else title="Belum ada inventaris" description="Perlengkapan dan aset operasional masjid akan muncul di sini." />
          </template>
        </div>
      </Card>

      <ConfirmDialog
        :open="confirmDelete"
        title="Hapus Inventaris"
        :description="selectedItem ? `Hapus ${selectedItem.name} dari daftar inventaris? Tindakan ini tidak dapat dibatalkan.` : 'Hapus aset ini?'"
        confirm-text="Hapus"
        cancel-text="Batal"
        :processing="deleteForm.processing"
        :danger="true"
        @update:open="confirmDelete = $event"
        @cancel="closeDeleteDialog"
        @confirm="destroyAsset"
      />
    </div>
  
    <RecordDetailModal
      ref="detailModal"
      v-model:open="detailOpen"
      :title="detailItem?.name ?? 'Rincian Inventaris'"
      :subtitle="detailItem?.category || ''"
      :processing="editForm.processing || deleteForm.processing"
      :delete-description="detailItem ? `Hapus ${detailItem.name} dari inventaris? Tindakan ini tidak dapat dibatalkan.` : ''"
      @edit-start="fillEditForm"
      @save="saveDetail"
      @delete="deleteDetail"
    >
      <template #view>
        <div v-if="detailItem" class="space-y-4 text-sm">
          <img v-if="detailItem.photo_url" :src="detailItem.photo_url" alt="" class="h-48 w-full rounded-xl border object-cover" />
          <dl class="grid grid-cols-2 gap-3">
            <div><dt class="text-xs text-slate-500">Kategori</dt><dd class="font-medium text-slate-900">{{ detailItem.category || "-" }}</dd></div>
            <div><dt class="text-xs text-slate-500">Lokasi</dt><dd class="font-medium text-slate-900">{{ detailItem.location || "-" }}</dd></div>
            <div><dt class="text-xs text-slate-500">Jumlah</dt><dd class="font-medium text-slate-900">{{ detailItem.quantity }} unit</dd></div>
            <div><dt class="text-xs text-slate-500">Kondisi</dt><dd class="font-medium text-slate-900">{{ conditionLabel(detailItem.condition) }}</dd></div>
            <div><dt class="text-xs text-slate-500">Status</dt><dd><StatusBadge :status="detailItem.status" /></dd></div>
            <div><dt class="text-xs text-slate-500">Dicatat</dt><dd class="font-medium text-slate-900">{{ detailItem.created_at || "-" }}</dd></div>
          </dl>
          <div><dt class="text-xs text-slate-500">Catatan</dt><dd class="whitespace-pre-line text-slate-700">{{ detailItem.notes || "Tanpa catatan" }}</dd></div>
        </div>
      </template>

      <template #edit>
        <div>
          <label class="mb-1.5 block text-sm font-medium text-slate-900">Nama barang</label>
          <Input v-model="editForm.name" />
          <p v-if="editForm.errors.name" class="mt-1 text-xs text-rose-600">{{ editForm.errors.name }}</p>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Kategori</label>
            <Input v-model="editForm.category" />
            <p v-if="editForm.errors.category" class="mt-1 text-xs text-rose-600">{{ editForm.errors.category }}</p>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Lokasi</label>
            <Input v-model="editForm.location" />
            <p v-if="editForm.errors.location" class="mt-1 text-xs text-rose-600">{{ editForm.errors.location }}</p>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Jumlah</label>
            <Input v-model="editForm.quantity" type="number" min="1" />
            <p v-if="editForm.errors.quantity" class="mt-1 text-xs text-rose-600">{{ editForm.errors.quantity }}</p>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Kondisi</label>
            <Select v-model="editForm.condition">
              <option value="baik">Baik</option>
              <option value="perlu_perbaikan">Perlu Perbaikan</option>
              <option value="rusak">Rusak</option>
            </Select>
          </div>
          <div class="col-span-2">
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Status</label>
            <Select v-model="editForm.status">
              <option value="active">Aktif</option>
              <option value="maintenance">Perawatan</option>
              <option value="archived">Arsip</option>
            </Select>
          </div>
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium text-slate-900">Ganti foto (opsional)</label>
          <input type="file" accept="image/*" @change="onEditPhoto" class="block w-full text-sm text-slate-500 file:mr-4 file:rounded-md file:border-0 file:bg-slate-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-100" />
          <img v-if="editPhotoPreview" :src="editPhotoPreview" alt="" class="mt-2 h-20 w-20 rounded border object-cover" />
          <p v-if="editForm.errors.photo" class="mt-1 text-xs text-rose-600">{{ editForm.errors.photo }}</p>
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium text-slate-900">Catatan</label>
          <Textarea v-model="editForm.notes" :rows="3" />
          <p v-if="editForm.errors.notes" class="mt-1 text-xs text-rose-600">{{ editForm.errors.notes }}</p>
        </div>
      </template>
    </RecordDetailModal>

    <MobileFab @click="createDialogOpen = true" />
    <Dialog :open="createDialogOpen" @close="createDialogOpen = false">
      <div class="p-5 max-h-[85vh] overflow-y-auto">
        <div>
          <p class="text-sm font-semibold text-slate-900">Tambah Inventaris</p>
          <p class="mt-1 text-sm text-slate-500">Simpan aset utama masjid agar marbot dan pengurus punya sumber data yang sama.</p>
        </div>
        <div class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-4">
          <div class="xl:col-span-2">
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Nama barang</label>
            <Input v-model="createForm.name" placeholder="Karpet utama" />
            <p v-if="errorFor('name')" class="mt-1 text-xs text-rose-600">{{ errorFor("name") }}</p>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Kategori</label>
            <Input v-model="createForm.category" placeholder="Perlengkapan ibadah" />
            <p v-if="errorFor('category')" class="mt-1 text-xs text-rose-600">{{ errorFor("category") }}</p>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Lokasi</label>
            <Input v-model="createForm.location" placeholder="Ruang shalat utama" />
            <p v-if="errorFor('location')" class="mt-1 text-xs text-rose-600">{{ errorFor("location") }}</p>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Jumlah</label>
            <Input v-model="createForm.quantity" type="number" min="1" />
            <p v-if="errorFor('quantity')" class="mt-1 text-xs text-rose-600">{{ errorFor("quantity") }}</p>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Kondisi</label>
            <Select v-model="createForm.condition">
              <option value="baik">Baik</option>
              <option value="perlu_perbaikan">Perlu Perbaikan</option>
              <option value="rusak">Rusak</option>
            </Select>
            <p v-if="errorFor('condition')" class="mt-1 text-xs text-rose-600">{{ errorFor("condition") }}</p>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Status</label>
            <Select v-model="createForm.status">
              <option value="active">Aktif</option>
              <option value="maintenance">Perawatan</option>
              <option value="archived">Arsip</option>
            </Select>
            <p v-if="errorFor('status')" class="mt-1 text-xs text-rose-600">{{ errorFor("status") }}</p>
          </div>
          <div class="xl:col-span-2">
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Foto Aset</label>
            <input type="file" accept="image/*" @change="onPhotoChange" class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-slate-50 file:text-slate-700 hover:file:bg-slate-100" />
            <div v-if="photoPreview" class="mt-2">
              <img :src="photoPreview" alt="Preview Foto" class="h-20 w-20 object-cover rounded border" />
            </div>
            <p v-if="errorFor('photo')" class="mt-1 text-xs text-rose-600">{{ errorFor("photo") }}</p>
          </div>
        </div>
        <div class="mt-3 grid gap-3 md:grid-cols-[1fr_auto]">
          <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Catatan</label>
            <Textarea v-model="createForm.notes" :rows="3" placeholder="Jadwal perawatan, vendor, atau catatan kondisi." />
            <p v-if="errorFor('notes')" class="mt-1 text-xs text-rose-600">{{ errorFor("notes") }}</p>
          </div>
          <div class="flex items-end">
            <Button :disabled="createForm.processing" @click="submitCreate">{{ createForm.processing ? "Menyimpan..." : "Simpan Inventaris" }}</Button>
          </div>
        </div>
      </div>
    </Dialog>
  </AuthenticatedLayout>

</template>