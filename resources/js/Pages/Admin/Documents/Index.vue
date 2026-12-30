<script setup>
import Dialog from "@/Components/ui/dialog/Dialog.vue"
import MobileFab from "@/Components/MobileFab.vue"
import { computed, ref } from "vue"
import { Head, router, useForm, usePage } from "@inertiajs/vue3"
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import Card from "@/Components/ui/card/Card.vue"
import CardHeader from "@/Components/ui/card/CardHeader.vue"
import CardTitle from "@/Components/ui/card/CardTitle.vue"
import CardContent from "@/Components/ui/card/CardContent.vue"
import Button from "@/Components/ui/button/Button.vue"
import Input from "@/Components/ui/input/Input.vue"
import Select from "@/Components/ui/select/Select.vue"
import Textarea from "@/Components/ui/textarea/Textarea.vue"
import DataTable from "@/Components/ui/table/DataTable.vue"
import Badge from "@/Components/ui/badge/Badge.vue"
import ToastMessage from "@/Components/ui/toast/ToastMessage.vue"
import ActionMenu from "@/Components/ui/dropdown/ActionMenu.vue"
import ConfirmDialog from "@/Components/ui/dialog/ConfirmDialog.vue"
import PageHeader from "@/Components/ui/page/PageHeader.vue"
import { statusLabel } from "@/lib/labels"

const props = defineProps({
  documents: Object,
  filters: Object,
  categories: Array,
})

const page = usePage()
const flash = computed(() => page.props.flash ?? {})

const createDialogOpen = ref(false)
const createForm = useForm({
  title: "",
  category: "surat-masuk",
  document_number: "",
  document_date: "",
  description: "",
  file: null,
  status: "draft",
})

const confirmDelete = ref(false)
const selectedDoc = ref(null)
const deleteForm = useForm({})

const submitCreate = () => {
  createForm.post(route("documents.store"), {
    preserveScroll: true,
    onSuccess: () => {
      createDialogOpen.value = false
      createForm.reset("title", "category", "document_number", "document_date", "description", "file")
    },
  })
}

const statusVariant = (status) => {
  if (status === "published") return "success"
  if (status === "archived") return "muted"
  return "default"
}

const formatFileSize = (bytes) => {
  if (!bytes) return "-"
  const units = ["B", "KB", "MB", "GB"]
  let i = 0
  let size = bytes
  while (size >= 1024 && i < units.length - 1) { size /= 1024; i++ }
  return `${size.toFixed(1)} ${units[i]}`
}

const openDeleteDialog = (doc) => { selectedDoc.value = doc; confirmDelete.value = true }
const closeDeleteDialog = () => { confirmDelete.value = false; selectedDoc.value = null }

const destroyDocument = () => {
  if (!selectedDoc.value) return
  deleteForm.delete(route("documents.destroy", selectedDoc.value.id), {
    preserveScroll: true,
    onSuccess: closeDeleteDialog,
  })
}

const actionItems = (doc) => [
  { key: "detail", label: "Rincian" },
  { key: "download", label: "Unduh", disabled: !doc.file_path },
  { key: "delete", label: "Hapus", tone: "danger" },
]

const handleAction = (doc, key) => {
  if (key === "detail") router.visit(route("documents.show", doc.id))
  if (key === "download") window.open(route("documents.download", doc.id), "_blank")
  if (key === "delete") openDeleteDialog(doc)
}
</script>

<template>
  <Head title="Dokumen" />
  <AuthenticatedLayout title="Dokumen">

    <div class="space-y-6">
      

      <PageHeader title="Dokumen" description="Kelola surat, proposal, LPJ, SK, dan arsip masjid.">
        <template #actions>
          <Button class="hidden md:inline-flex" @click="createDialogOpen = true">Tambah Dokumen</Button>
        </template>
      </PageHeader>

      

      <DataTable :data="documents.data">
        <template #mobile-card="{ item }">
          <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800/70">
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <p class="font-semibold text-slate-900 dark:text-slate-100 truncate">{{ item.title }}</p>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ item.category }} • {{ item.document_number || '-' }}</p>
              </div>
              <Badge :variant="statusVariant(item.status)">{{ statusLabel(item.status) }}</Badge>
            </div>
            <div class="mt-3 flex items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
              <span>{{ item.document_date || '-' }} • {{ formatFileSize(item.file_size) }}</span>
              <ActionMenu :items="actionItems(item)" @select="handleAction(item, $event)" />
            </div>
          </div>
        </template>
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
          <tr>
            <th class="px-4 py-3 text-left">Judul</th>
            <th class="px-4 py-3 text-left">Kategori</th>
            <th class="px-4 py-3 text-left">Nomor</th>
            <th class="px-4 py-3 text-left">Tanggal</th>
            <th class="px-4 py-3 text-left">Status</th>
            <th class="px-4 py-3 text-left">Ukuran</th>
            <th class="px-4 py-3 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="doc in documents.data" :key="doc.id" class="border-t border-slate-100 hover:bg-slate-50/80">
            <td class="px-4 py-3 font-medium">{{ doc.title }}</td>
            <td class="px-4 py-3">{{ doc.category }}</td>
            <td class="px-4 py-3">{{ doc.document_number || '-' }}</td>
            <td class="px-4 py-3">{{ doc.document_date || '-' }}</td>
            <td class="px-4 py-3">
              <Badge :variant="statusVariant(doc.status)">{{ statusLabel(doc.status) }}</Badge>
            </td>
            <td class="px-4 py-3">{{ formatFileSize(doc.file_size) }}</td>
            <td class="px-4 py-3 text-right">
              <ActionMenu :items="actionItems(doc)" @select="handleAction(doc, $event)" />
            </td>
          </tr>
        </tbody>
      </DataTable>

      <ConfirmDialog
        :open="confirmDelete"
        title="Hapus Dokumen"
        :description="selectedDoc ? `Hapus dokumen ${selectedDoc.title}? Tindakan ini tidak dapat dibatalkan.` : 'Hapus dokumen ini?'"
        confirm-text="Hapus"
        cancel-text="Batal"
        :processing="deleteForm.processing"
        :danger="true"
        @update:open="confirmDelete = $event"
        @cancel="closeDeleteDialog"
        @confirm="destroyDocument"
      />
    </div>
  
    <MobileFab @click="createDialogOpen = true" />
    <Dialog :open="createDialogOpen" @close="createDialogOpen = false">
      <div class="p-5 max-h-[85vh] overflow-y-auto">
        <CardHeader>
          <CardTitle>Tambah Dokumen Baru</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="grid gap-4 md:grid-cols-2">
            <div>
              <label class="text-sm font-medium">Judul</label>
              <Input v-model="createForm.title" placeholder="Judul dokumen" />
            </div>
            <div>
              <label class="text-sm font-medium">Kategori</label>
              <Select v-model="createForm.category">
                <option value="surat-masuk">Surat Masuk</option>
                <option value="surat-keluar">Surat Keluar</option>
                <option value="proposal">Proposal</option>
                <option value="lpj">LPJ Kegiatan</option>
                <option value="sk-pengurus">SK Pengurus</option>
              </Select>
            </div>
            <div>
              <label class="text-sm font-medium">Nomor Dokumen</label>
              <Input v-model="createForm.document_number" placeholder="Nomor dokumen" />
            </div>
            <div>
              <label class="text-sm font-medium">Tanggal</label>
              <Input type="date" v-model="createForm.document_date" />
            </div>
            <div class="md:col-span-2">
              <label class="text-sm font-medium">Deskripsi</label>
              <Textarea v-model="createForm.description" placeholder="Deskripsi dokumen" />
            </div>
            <div class="md:col-span-2">
              <label class="text-sm font-medium">File</label>
              <input
                type="file"
                accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp,.txt,.csv"
                class="mt-1 block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-emerald-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                @change="e => createForm.file = e.target.files?.[0] ?? null"
              />
              <p v-if="createForm.errors.file" class="mt-1 text-xs text-rose-600">{{ createForm.errors.file }}</p>
            </div>
          </div>
          <div class="mt-4 flex justify-end gap-2">
            <Button type="button" variant="outline" @click="createDialogOpen = false">Batal</Button>
            <Button :disabled="createForm.processing" @click="submitCreate">{{ createForm.processing ? "Menyimpan..." : "Simpan" }}</Button>
          </div>
        </CardContent>
      </div>
    </Dialog>
  </AuthenticatedLayout>

</template>