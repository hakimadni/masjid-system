<script setup>
import { ref } from "vue"
import ConfirmDialog from "@/Components/ui/dialog/ConfirmDialog.vue"
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import AnimalStatusBadge from "@/Components/qurban/AnimalStatusBadge.vue"
import Card from "@/Components/ui/card/Card.vue"
import Button from "@/Components/ui/button/Button.vue"
import Input from "@/Components/ui/input/Input.vue"
import Select from "@/Components/ui/select/Select.vue"
import Badge from "@/Components/ui/badge/Badge.vue"
import { Head, Link, useForm } from "@inertiajs/vue3"
import { statusLabel } from "@/lib/labels"

const props = defineProps({ slaughtering: Object, animals: Array, volunteers: Array })

const editing = ref(false)
const form = useForm({
  animal_id: props.slaughtering.animal_id ?? "",
  date: props.slaughtering.date ?? "",
  location: props.slaughtering.location ?? "",
})
const submitEdit = () => form.put(route("slaughterings.update", props.slaughtering.id), { onSuccess: () => { editing.value = false } })
const confirmDeleteOpen = ref(false)
const destroy = () => { confirmDeleteOpen.value = true }
const confirmDestroy = () => { confirmDeleteOpen.value = false; useForm({}).delete(route("slaughterings.destroy", props.slaughtering.id)) }

const formatCurrency = (v) => new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 }).format(Number(v || 0))
const distStatusVariant = (s) => s === "completed" ? "success" : s === "in_progress" ? "warning" : "default"
const animalLabel = (a) => `${a.animal_number ?? a.display_number ?? `#${a.id}`} — ${a.type} (${a.weight}kg) — ${a.supplier || "-"} [${statusLabel(a.status)}]`

const cutForm = useForm({
  cut_time: props.slaughtering.cut_time ? String(props.slaughtering.cut_time).slice(0, 16) : new Date().toISOString().slice(0, 16),
  meat_total_kg: props.slaughtering.meat_total_kg ?? "",
})
const submitMarkCut = () => cutForm.post(route("slaughterings.mark-cut", props.slaughtering.id), { preserveScroll: true })

const volunteerForm = useForm({
  volunteer_ids: Array.isArray(props.slaughtering.volunteers) ? props.slaughtering.volunteers.map((v) => v.id) : [],
})
const submitVolunteers = () => volunteerForm.post(route("slaughterings.assign-volunteers", props.slaughtering.id), { preserveScroll: true })
</script>

<template>
  <Head :title="'Penyembelihan #' + slaughtering.id" />
  <AuthenticatedLayout :title="'Penyembelihan #' + slaughtering.id">

    <div class="mb-4 flex items-center gap-3">
      <Link :href="route('slaughterings.index')"><Button variant="ghost">&larr; Kembali</Button></Link>
      <Button v-if="!editing" size="sm" @click="editing = true">Ubah</Button>
      <Button v-else size="sm" variant="outline" @click="editing = false">Batal</Button>
      <Button size="sm" variant="destructive" @click="destroy">Hapus</Button>
    </div>

    <Card v-if="!editing" class="p-6">
      <div class="mb-4 flex items-center gap-2">
        <Badge size="sm" :variant="distStatusVariant(slaughtering.distribution_status)">{{ statusLabel(slaughtering.distribution_status) }}</Badge>
      </div>
      <div class="grid gap-4 text-sm md:grid-cols-3">
        <div>
          <p class="text-slate-500">Hewan</p>
          <template v-if="slaughtering.animal">
            <p class="font-medium">
              <Badge>{{ slaughtering.animal.type }}</Badge>
              {{ slaughtering.animal.animal_number ?? slaughtering.animal.display_number ?? ('#' + slaughtering.animal_id) }} · {{ slaughtering.animal.weight }}kg
            </p>
            <p class="text-xs text-slate-500">{{ slaughtering.animal.supplier }} · {{ formatCurrency(slaughtering.animal.price) }}</p>
            <AnimalStatusBadge :status="slaughtering.animal.status" />
          </template>
        </div>
        <div><p class="text-slate-500">Tanggal</p><p class="font-medium">{{ slaughtering.date }}</p></div>
        <div><p class="text-slate-500">Lokasi</p><p class="font-medium">{{ slaughtering.location }}</p></div>
        <div><p class="text-slate-500">Waktu Potong</p><p class="font-medium">{{ slaughtering.cut_time ?? "—" }}</p></div>
        <div><p class="text-slate-500">Total Daging</p><p class="font-medium">{{ slaughtering.meat_total_kg ?? "—" }} kg</p></div>
        <div><p class="text-slate-500">Relawan</p><p class="font-medium">{{ slaughtering.volunteers_count ?? 0 }} orang</p></div>
        <div><p class="text-slate-500">Peserta Hewan</p><p class="font-medium">{{ slaughtering.animal?.participants_count ?? 0 }} orang</p></div>
      </div>

      <div v-if="slaughtering.volunteers?.length" class="mt-6 border-t pt-4">
        <p class="mb-2 text-sm font-semibold text-slate-700 dark:text-slate-200">Relawan Bertugas ({{ slaughtering.volunteers.length }})</p>
        <div class="flex flex-wrap gap-2">
          <Badge v-for="v in slaughtering.volunteers" :key="v.id">{{ v.name }} ({{ v.pivot?.team_role ?? v.role_type ?? "—" }})</Badge>
        </div>
      </div>

      <div class="mt-6 grid gap-6 border-t border-slate-200 pt-5 dark:border-slate-700 md:grid-cols-2">
        <form class="space-y-3" @submit.prevent="submitMarkCut">
          <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">Catat Hasil Pemotongan</p>
          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <label class="mb-1 block text-xs text-slate-500">Waktu Potong</label>
              <Input v-model="cutForm.cut_time" type="datetime-local" />
              <p v-if="cutForm.errors.cut_time" class="mt-1 text-xs text-rose-600">{{ cutForm.errors.cut_time }}</p>
            </div>
            <div>
              <label class="mb-1 block text-xs text-slate-500">Total Daging Bersih (kg)</label>
              <Input v-model="cutForm.meat_total_kg" type="number" min="0" step="0.1" placeholder="Contoh: 120.5" />
              <p v-if="cutForm.errors.meat_total_kg" class="mt-1 text-xs text-rose-600">{{ cutForm.errors.meat_total_kg }}</p>
            </div>
          </div>
          <Button type="submit" size="sm" :disabled="cutForm.processing">{{ cutForm.processing ? "Menyimpan..." : "Tandai Sudah Disembelih" }}</Button>
        </form>

        <form v-if="volunteers?.length" class="space-y-3" @submit.prevent="submitVolunteers">
          <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">
            Tugaskan Relawan
            <span v-if="slaughtering.animal?.type === 'sapi'" class="text-xs font-normal text-slate-500">(Sapi wajib 7 relawan)</span>
          </p>
          <div class="max-h-36 overflow-y-auto rounded-xl border border-slate-200 p-3 space-y-1.5 dark:border-slate-700">
            <label v-for="v in volunteers" :key="v.id" class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-200 cursor-pointer">
              <input v-model="volunteerForm.volunteer_ids" type="checkbox" :value="v.id" class="rounded border-slate-300 text-emerald-600" />
              <span>{{ v.name }} <span class="text-slate-400">({{ v.role_type }})</span></span>
            </label>
          </div>
          <p v-if="volunteerForm.errors.volunteer_ids" class="text-xs text-rose-600">{{ volunteerForm.errors.volunteer_ids }}</p>
          <Button type="submit" size="sm" variant="outline" :disabled="volunteerForm.processing">{{ volunteerForm.processing ? "Menyimpan..." : "Simpan Penugasan Relawan" }}</Button>
        </form>
      </div>
    </Card>

    <Card v-else class="p-6">
      <p class="mb-4 text-sm font-semibold text-slate-800">Ubah Penyembelihan #{{ slaughtering.id }}</p>
      <div class="grid gap-4 md:grid-cols-3">
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-600">Hewan</label>
          <Select v-model="form.animal_id">
            <option disabled value="">Pilih Hewan</option>
            <option v-for="a in animals" :key="a.id" :value="a.id">{{ animalLabel(a) }}</option>
          </Select>
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-600">Tanggal</label>
          <Input v-model="form.date" type="date" />
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-600">Lokasi</label>
          <Input v-model="form.location" />
        </div>
      </div>
      <div class="mt-4 flex gap-3">
        <Button @click="submitEdit" :disabled="form.processing">Simpan</Button>
        <Button variant="outline" @click="editing = false">Batal</Button>
      </div>
    </Card>

  <ConfirmDialog :open="confirmDeleteOpen" title="Hapus Penyembelihan" description="Yakin ingin menghapus catatan penyembelihan ini?" confirm-text="Ya, Hapus" danger @update:open="confirmDeleteOpen = $event" @confirm="confirmDestroy" />
</AuthenticatedLayout>
</template>
