<script setup>
import { ref } from "vue"
import Dialog from "@/Components/ui/dialog/Dialog.vue"
import MobileFab from "@/Components/MobileFab.vue"
import PageHeader from "@/Components/ui/page/PageHeader.vue"
import EmptyState from "@/Components/ui/empty/EmptyState.vue"
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import DataTable from "@/Components/ui/table/DataTable.vue"
import QrCard from "@/Components/qurban/QrCard.vue"
import Card from "@/Components/ui/card/Card.vue"
import Button from "@/Components/ui/button/Button.vue"
import Input from "@/Components/ui/input/Input.vue"
import Select from "@/Components/ui/select/Select.vue"
import { Head, Link, useForm } from "@inertiajs/vue3"

defineProps({ volunteers: Object })

const createDialogOpen = ref(false)
const form = useForm({ name: "", phone: "", role_type: "administrasi" })
const submit = () => form.post(route("volunteers.store"), {
  preserveScroll: true,
  onSuccess: () => {
    createDialogOpen.value = false
    form.reset()
    form.role_type = "administrasi"
  },
})
</script>

<template>
  <Head title="Relawan Qurban" />
  <AuthenticatedLayout title="Relawan Qurban">

    <div class="space-y-6">
      <PageHeader title="Relawan Qurban" description="Kelola tim panitia qurban, penugasan peran, dan pencetakan kartu identitas QR.">
        <template #actions>
          <div class="hidden md:flex gap-2">
            <a :href="route('volunteers.id-card-batch-pdf')"><Button variant="outline">Cetak Kartu ID Massal</Button></a>
            <Button @click="createDialogOpen = true">Tambah Relawan</Button>
          </div>
        </template>
      </PageHeader>

      <DataTable v-if="volunteers.data.length" :data="volunteers.data">
        <template #mobile-card="{ item }">
          <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800/70">
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <p class="font-semibold text-slate-900 dark:text-slate-100 truncate">{{ item.name }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ item.role_type }}</p>
              </div>
              <div class="flex gap-1.5">
                <a :href="route('volunteers.id-card-pdf', item.id)"><Button variant="outline" size="sm">ID</Button></a>
                <Link :href="route('volunteers.show', item.id)"><Button size="sm" variant="outline">Rincian</Button></Link>
              </div>
            </div>
          </div>
        </template>
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
          <tr>
            <th class="px-4 py-3 text-left">Nama</th>
            <th class="px-4 py-3 text-left">Peran</th>
            <th class="px-4 py-3 text-left">QR</th>
            <th class="px-4 py-3 text-left">Kartu ID</th>
            <th class="px-4 py-3 text-left"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in volunteers.data" :key="item.id" class="border-t border-slate-100 align-top hover:bg-slate-50/80">
            <td class="px-4 py-3">{{ item.name }}</td>
            <td class="px-4 py-3">{{ item.role_type }}</td>
            <td class="px-4 py-3"><QrCard label="QR Token" :token="item.qr_token" /></td>
            <td class="px-4 py-3">
              <a :href="route('volunteers.id-card-pdf', item.id)"><Button variant="outline" size="sm">Cetak</Button></a>
            </td>
            <td class="px-4 py-3">
              <Link :href="route('volunteers.show', item.id)">
                <Button size="sm" variant="outline">Rincian</Button>
              </Link>
            </td>
          </tr>
        </tbody>
      </DataTable>
      <EmptyState v-else title="Belum ada relawan" description="Tambahkan relawan qurban untuk mengatur jadwal pemotongan dan distribusi." />
    </div>
  
    <MobileFab @click="createDialogOpen = true" />
    <Dialog :open="createDialogOpen" @close="createDialogOpen = false">
      <div class="p-5 max-h-[85vh] overflow-y-auto">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <p class="text-sm font-medium text-slate-700">Tambah Relawan</p>
          <a :href="route('volunteers.id-card-batch-pdf')"><Button variant="outline">Cetak Kartu ID Massal</Button></a>
        </div>

        <div class="mt-4 grid gap-3 md:grid-cols-4">
          <Input v-model="form.name" placeholder="Nama" />
          <Input v-model="form.phone" placeholder="Telepon" />
          <Select v-model="form.role_type">
            <option value="administrasi">Administrasi</option>
            <option value="penyembelih">Penyembelih</option>
            <option value="distribusi">Distribusi</option>
            <option value="dokumentasi">Dokumentasi</option>
          </Select>
          <Button @click="submit">Simpan</Button>
        </div>
      </div>
    </Dialog>
  </AuthenticatedLayout>

</template>
