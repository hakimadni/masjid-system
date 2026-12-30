<script setup>
import Dialog from "@/Components/ui/dialog/Dialog.vue"
import MobileFab from "@/Components/MobileFab.vue"
import { computed, ref } from "vue"
import { Head, router, useForm, usePage } from "@inertiajs/vue3"
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import PageHeader from "@/Components/ui/page/PageHeader.vue"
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

const props = defineProps({
  filters: { type: Object, required: true },
  announcements: { type: Object, required: true },
  summary: { type: Object, required: true },
})

const page = usePage()
const flash = computed(() => page.props.flash ?? {})
const errors = computed(() => page.props.errors ?? {})
const loadingTable = ref(false)

const filterForm = useForm({
  search: props.filters.search ?? "",
  status: props.filters.status ?? "",
})

const createDialogOpen = ref(false)
const createForm = useForm({
  title: "",
  content: "",
  status: "draft",
  published_at: "",
  attachment: null,
})

const editDialogOpen = ref(false)
const selectedAnnouncement = ref(null)
const editForm = useForm({
  _method: "put",
  title: "",
  content: "",
  status: "draft",
  published_at: "",
  attachment: null,
})

const errorFor = (key) => errors.value[key] ?? ""

const visitTable = (url, data = filterForm.data()) => {
  loadingTable.value = true
  router.get(url, data, {
    preserveState: true,
    replace: true,
    preserveScroll: true,
    onFinish: () => {
      loadingTable.value = false
    },
  })
}

const applyFilters = () => visitTable(route("announcements.index"))

const resetFilters = () => {
  filterForm.search = ""
  filterForm.status = ""
  applyFilters()
}

const submitCreate = () => createForm.post(route("announcements.store"), { 
  preserveScroll: true,
  onSuccess: () => {
    createDialogOpen.value = false
    createForm.reset()
  }
})

const openEdit = (item) => {
  selectedAnnouncement.value = item
  editForm.title = item.title
  editForm.content = item.content
  editForm.status = item.status
  // Format date if needed, usually it's string or can just pass what backend sends, maybe split space to get T format if datetime-local?
  // Let's just set it
  let pubAt = item.published_at || ""
  if (pubAt && pubAt.includes(" ")) {
    pubAt = pubAt.replace(" ", "T")
  }
  editForm.published_at = pubAt
  editForm.attachment = null
  editDialogOpen.value = true
}

const submitEdit = () => {
  if (!selectedAnnouncement.value) return
  editForm.post(route("announcements.update", selectedAnnouncement.value.id), {
    preserveScroll: true,
    onSuccess: () => {
      editDialogOpen.value = false
      editForm.reset()
    }
  })
}

const updateStatus = (id, status) =>
  useForm({ status }).patch(route("announcements.update-status", id), { preserveScroll: true })

const actionItems = (item) => [
  { key: "edit", label: "Ubah" },
  { key: "publish", label: "Publikasikan", disabled: item.status === "published" },
  { key: "draft", label: "Jadikan Draf", disabled: item.status === "draft" },
  { key: "archive", label: "Arsipkan", tone: "danger", disabled: item.status === "archived" },
]

const handleAction = (item, key) => {
  if (key === "edit") openEdit(item)
  if (key === "publish") updateStatus(item.id, "published")
  if (key === "draft") updateStatus(item.id, "draft")
  if (key === "archive") updateStatus(item.id, "archived")
}
</script>

<template>
  <Head title="Pengumuman" />

  <AuthenticatedLayout title="Pengumuman">
    <div class="space-y-6">
      <PageHeader title="Pengumuman" description="Kelola pengumuman untuk jamaah dan layar informasi masjid.">
        <template #actions>
          <Button class="hidden md:inline-flex" @click="createDialogOpen = true">Buat Pengumuman</Button>
        </template>
      </PageHeader>
      

      <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <StatCard title="Terpublikasi" :value="summary.published_total" />
        <StatCard title="Draf" :value="summary.draft_total" />
        <StatCard title="Arsip" :value="summary.archived_total" />
        <StatCard title="Total Pengumuman" :value="summary.records_total" />
      </div>

      <Card class="p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <p class="text-sm font-semibold text-slate-900">Filter Pengumuman</p>
            <p class="mt-1 text-sm text-slate-500">Cari judul dan isi pengumuman aktif maupun arsip.</p>
          </div>
          <div class="flex gap-2">
            <Button variant="outline" @click="resetFilters">Atur Ulang</Button>
            <Button :disabled="filterForm.processing" @click="applyFilters">{{ filterForm.processing ? "Memuat..." : "Terapkan" }}</Button>
          </div>
        </div>

        <div class="mt-4 grid gap-3 md:grid-cols-2">
          <Input v-model="filterForm.search" placeholder="Cari judul / isi pengumuman" />
          <Select v-model="filterForm.status">
            <option value="">Semua status</option>
            <option value="draft">Draf</option>
            <option value="published">Dipublikasikan</option>
            <option value="archived">Diarsipkan</option>
          </Select>
        </div>
      </Card>

      

      <Card class="p-0">
        <div class="border-b border-slate-200 px-5 py-4">
          <p class="text-sm font-semibold text-slate-900">Daftar Pengumuman</p>
        </div>

        <div class="p-5">
          <TableSkeleton v-if="loadingTable" :rows="6" :columns="4" />

          <template v-else>
            <DataTable v-if="announcements.data.length" :data="announcements.data">
              <template #mobile-card="{ item }">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800/70">
                  <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                      <p class="font-semibold text-slate-900 dark:text-slate-100 truncate">{{ item.title }}</p>
                      <p class="text-xs text-slate-500 dark:text-slate-400">{{ item.published_at || item.created_at }}</p>
                    </div>
                    <StatusBadge :status="item.status" />
                  </div>
                  <p class="mt-2 text-sm text-slate-600 dark:text-slate-300 line-clamp-2">{{ item.excerpt }}</p>
                  <div class="mt-3 flex items-center justify-end">
                    <ActionMenu :items="actionItems(item)" @select="handleAction(item, $event)" />
                  </div>
                </div>
              </template>
              <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                  <th class="px-4 py-3 text-left">Judul</th>
                  <th class="px-4 py-3 text-left">Isi Ringkas</th>
                  <th class="px-4 py-3 text-left">Status</th>
                  <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in announcements.data" :key="item.id" class="border-t border-slate-100">
                  <td class="px-4 py-3">
                    <p class="font-medium text-slate-900">{{ item.title }}</p>
                    <p class="text-xs text-slate-500">{{ item.published_at || item.created_at }}</p>
                  </td>
                  <td class="px-4 py-3 text-sm text-slate-600">
                    <p>{{ item.excerpt }}</p>
                    <a v-if="item.attachment_url" :href="item.attachment_url" target="_blank" class="mt-1 inline-flex items-center text-xs font-medium text-indigo-600 hover:text-indigo-500">
                      <svg class="mr-1 h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13" /></svg>
                      Lihat Lampiran
                    </a>
                  </td>
                  <td class="px-4 py-3"><StatusBadge :status="item.status" /></td>
                  <td class="px-4 py-3 text-right">
                    <div class="flex justify-end">
                      <ActionMenu :items="actionItems(item)" @select="handleAction(item, $event)" />
                    </div>
                  </td>
                </tr>
              </tbody>
            </DataTable>

            <EmptyState
              v-else
              title="Belum ada pengumuman"
              description="Pengumuman aktif dan arsip akan ditampilkan di sini."
            />
          </template>
        </div>
      </Card>
    </div>
  
    <MobileFab @click="createDialogOpen = true" />
    <Dialog :open="createDialogOpen" @close="createDialogOpen = false">
      <div class="p-5 max-h-[85vh] overflow-y-auto">
        <div>
          <p class="text-sm font-semibold text-slate-900">Buat Pengumuman Baru</p>
          <p class="mt-1 text-sm text-slate-500">Gunakan draft untuk review internal, lalu publish saat siap ditampilkan ke admin dashboard.</p>
        </div>

        <div class="mt-4 grid gap-3 md:grid-cols-2">
          <div class="md:col-span-2">
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Judul pengumuman</label>
            <Input v-model="createForm.title" placeholder="Perubahan jadwal kajian malam Jumat" />
            <p v-if="errorFor('title')" class="mt-1 text-xs text-rose-600">{{ errorFor("title") }}</p>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Status</label>
            <Select v-model="createForm.status">
              <option value="draft">Draf</option>
              <option value="published">Dipublikasikan</option>
              <option value="archived">Diarsipkan</option>
            </Select>
            <p v-if="errorFor('status')" class="mt-1 text-xs text-rose-600">{{ errorFor("status") }}</p>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Waktu publish</label>
            <Input v-model="createForm.published_at" type="datetime-local" />
            <p v-if="errorFor('published_at')" class="mt-1 text-xs text-rose-600">{{ errorFor("published_at") }}</p>
          </div>
          <div class="md:col-span-2">
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Isi pengumuman</label>
            <Textarea v-model="createForm.content" :rows="5" placeholder="Tuliskan informasi yang perlu diketahui pengurus atau jamaah." />
            <p v-if="errorFor('content')" class="mt-1 text-xs text-rose-600">{{ errorFor("content") }}</p>
          </div>
          <div class="md:col-span-2">
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Attachment (Gambar)</label>
            <input type="file" class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" @change="e => createForm.attachment = e.target.files[0]">
            <p v-if="errorFor('attachment')" class="mt-1 text-xs text-rose-600">{{ errorFor("attachment") }}</p>
          </div>
        </div>

        <div class="mt-3 flex justify-end">
          <Button :disabled="createForm.processing" @click="submitCreate">{{ createForm.processing ? "Menyimpan..." : "Simpan Pengumuman" }}</Button>
        </div>
      </div>
    </Dialog>

    <Dialog :open="editDialogOpen" @close="editDialogOpen = false">
      <div class="p-5 max-h-[85vh] overflow-y-auto">
        <div>
          <p class="text-sm font-semibold text-slate-900">Ubah Pengumuman</p>
        </div>

        <div class="mt-4 grid gap-3 md:grid-cols-2">
          <div class="md:col-span-2">
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Judul pengumuman</label>
            <Input v-model="editForm.title" />
            <p v-if="errorFor('title')" class="mt-1 text-xs text-rose-600">{{ errorFor("title") }}</p>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Status</label>
            <Select v-model="editForm.status">
              <option value="draft">Draf</option>
              <option value="published">Dipublikasikan</option>
              <option value="archived">Diarsipkan</option>
            </Select>
            <p v-if="errorFor('status')" class="mt-1 text-xs text-rose-600">{{ errorFor("status") }}</p>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Waktu publish</label>
            <Input v-model="editForm.published_at" type="datetime-local" />
            <p v-if="errorFor('published_at')" class="mt-1 text-xs text-rose-600">{{ errorFor("published_at") }}</p>
          </div>
          <div class="md:col-span-2">
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Isi pengumuman</label>
            <Textarea v-model="editForm.content" :rows="5" />
            <p v-if="errorFor('content')" class="mt-1 text-xs text-rose-600">{{ errorFor("content") }}</p>
          </div>
          <div class="md:col-span-2">
            <label class="mb-1.5 block text-sm font-medium text-slate-900">Attachment (Gambar)</label>
            <div v-if="selectedAnnouncement?.attachment_url" class="mb-2">
              <img :src="selectedAnnouncement.attachment_url" class="h-32 w-auto object-contain rounded-md border border-slate-200" alt="Current attachment" />
            </div>
            <input type="file" class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" @change="e => editForm.attachment = e.target.files[0]">
            <p class="mt-1 text-xs text-slate-500">Biarkan kosong jika tidak ingin mengubah gambar.</p>
            <p v-if="errorFor('attachment')" class="mt-1 text-xs text-rose-600">{{ errorFor("attachment") }}</p>
          </div>
        </div>

        <div class="mt-4 flex justify-end gap-2">
          <Button variant="outline" type="button" @click="editDialogOpen = false">Batal</Button>
          <Button :disabled="editForm.processing" @click="submitEdit">{{ editForm.processing ? "Menyimpan..." : "Simpan Perubahan" }}</Button>
        </div>
      </div>
    </Dialog>
  </AuthenticatedLayout>

</template>
