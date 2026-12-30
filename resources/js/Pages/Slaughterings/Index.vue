<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import AnimalStatusBadge from "@/Components/qurban/AnimalStatusBadge.vue"
import DataTable from "@/Components/ui/table/DataTable.vue"
import EmptyState from "@/Components/ui/empty/EmptyState.vue"
import PageHeader from "@/Components/ui/page/PageHeader.vue"
import Card from "@/Components/ui/card/Card.vue"
import Button from "@/Components/ui/button/Button.vue"
import Input from "@/Components/ui/input/Input.vue"
import Select from "@/Components/ui/select/Select.vue"
import Badge from "@/Components/ui/badge/Badge.vue"
import { Head, Link, useForm } from "@inertiajs/vue3"
import { statusLabel } from "@/lib/labels"

defineProps({ slaughterings: Object, animals: Array })

const form = useForm({ animal_id: "", date: "", location: "" })
const submit = () => form.post(route("slaughterings.store"), {
  preserveScroll: true,
  onSuccess: () => form.reset(),
})

const distStatusVariant = (s) => s === "completed" ? "success" : s === "in_progress" ? "warning" : "default"
const animalLabel = (a) => `${a.animal_number ?? a.display_number ?? `#${a.id}`} — ${a.type} (${a.weight}kg) — ${a.supplier || "-"} [${statusLabel(a.status)}]`
</script>

<template>
  <Head title="Penyembelihan" />
  <AuthenticatedLayout title="Penyembelihan">

    <div class="space-y-6">
      <PageHeader title="Jadwal & Pelaksanaan Penyembelihan" description="Atur jadwal pemotongan hewan qurban, lokasi, tim relawan, dan hasil timbangan daging." />

      <Card class="p-5">
        <p class="text-sm font-medium text-slate-700 dark:text-slate-200">Jadwalkan Penyembelihan</p>
        <div class="mt-4 grid gap-3 md:grid-cols-4">
          <div>
            <Select v-model="form.animal_id">
              <option disabled value="">Pilih Hewan</option>
              <option v-for="a in animals" :key="a.id" :value="a.id">{{ animalLabel(a) }}</option>
            </Select>
            <p v-if="form.errors.animal_id" class="mt-1 text-xs text-rose-600">{{ form.errors.animal_id }}</p>
          </div>
          <div>
            <Input v-model="form.date" type="date" />
            <p v-if="form.errors.date" class="mt-1 text-xs text-rose-600">{{ form.errors.date }}</p>
          </div>
          <div>
            <Input v-model="form.location" placeholder="Lokasi pemotongan" />
            <p v-if="form.errors.location" class="mt-1 text-xs text-rose-600">{{ form.errors.location }}</p>
          </div>
          <Button :disabled="form.processing" @click="submit">{{ form.processing ? "Menyimpan..." : "Simpan Jadwal" }}</Button>
        </div>
      </Card>

      <DataTable v-if="slaughterings.data.length" :data="slaughterings.data">
        <template #mobile-card="{ item }">
          <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800/70">
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <p class="font-semibold text-slate-900 dark:text-slate-100">{{ item.animal ? (item.animal.animal_number ?? ('#' + item.animal_id)) : ('#' + item.animal_id) }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ item.date }} • {{ item.location }}</p>
              </div>
              <AnimalStatusBadge v-if="item.animal" :status="item.animal.status" />
            </div>
            <div class="mt-2 flex items-center justify-between text-xs text-slate-600 dark:text-slate-300">
              <span>Relawan: {{ item.volunteers_count ?? 0 }}</span>
              <Link :href="route('slaughterings.show', item.id)"><Button size="sm" variant="outline">Rincian</Button></Link>
            </div>
          </div>
        </template>
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
          <tr>
            <th class="px-4 py-3 text-left">Hewan</th>
            <th class="px-4 py-3 text-left">Tanggal</th>
            <th class="px-4 py-3 text-left">Lokasi</th>
            <th class="px-4 py-3 text-left">Relawan</th>
            <th class="px-4 py-3 text-left">Distribusi</th>
            <th class="px-4 py-3 text-left">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in slaughterings.data" :key="item.id" class="border-t border-slate-100 hover:bg-slate-50/80">
            <td class="px-4 py-3">
              <template v-if="item.animal">
                <Badge>{{ item.animal.type }}</Badge>
                <p class="text-xs text-slate-600">{{ item.animal.supplier }}</p>
                <p class="text-xs text-slate-500">{{ item.animal.animal_number ?? item.animal.display_number ?? ('#' + item.animal_id) }} · {{ item.animal.weight }}kg</p>
                <p class="mt-1"><AnimalStatusBadge :status="item.animal.status" /></p>
              </template>
              <span v-else class="text-xs text-slate-400">#{{ item.animal_id }}</span>
            </td>
            <td class="px-4 py-3">{{ item.date }}</td>
            <td class="px-4 py-3">{{ item.location }}</td>
            <td class="px-4 py-3">
              <span class="font-medium">{{ item.volunteers_count ?? 0 }}</span>
            </td>
            <td class="px-4 py-3">
              <Badge size="sm" :variant="distStatusVariant(item.distribution_status)">{{ statusLabel(item.distribution_status) }}</Badge>
            </td>
            <td class="px-4 py-3">
              <Link :href="route('slaughterings.show', item.id)">
                <Button size="sm" variant="outline">Rincian</Button>
              </Link>
            </td>
          </tr>
        </tbody>
      </DataTable>
      <EmptyState v-else title="Belum ada jadwal penyembelihan" description="Pilih hewan qurban di atas untuk menjadwalkan waktu dan lokasi pemotongan." />
    </div>
  </AuthenticatedLayout>
</template>
