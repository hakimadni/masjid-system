<script setup>
import { ref } from "vue"
import Dialog from "@/Components/ui/dialog/Dialog.vue"
import MobileFab from "@/Components/MobileFab.vue"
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
const submit = () => form.post(route("volunteers.store"))
</script>

<template>
  <Head title="Relawan Qurban" />
  <AuthenticatedLayout title="Relawan Qurban">

    <div class="space-y-6">
      

      <DataTable>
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
