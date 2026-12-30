<script setup>
import { Head, useForm } from "@inertiajs/vue3"
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import Card from "@/Components/ui/card/Card.vue"
import CardHeader from "@/Components/ui/card/CardHeader.vue"
import CardTitle from "@/Components/ui/card/CardTitle.vue"
import CardContent from "@/Components/ui/card/CardContent.vue"
import Button from "@/Components/ui/button/Button.vue"
import Input from "@/Components/ui/input/Input.vue"
import Textarea from "@/Components/ui/textarea/Textarea.vue"

const props = defineProps({
  mosque: { type: Object, required: true },
  accounts: { type: Array, default: () => [] },
  settings: { type: Object, default: () => ({}) },
})

const form = useForm({
  name: props.mosque?.name ?? "",
  address: props.mosque?.address ?? "",
  phone: props.mosque?.phone ?? "",
  email: props.mosque?.email ?? "",
  description: props.mosque?.description ?? "",
  settings: {
    show_public_report: props.settings?.show_public_report ?? false,
    show_donation_page: props.settings?.show_donation_page ?? true,
    show_events: props.settings?.show_events ?? true,
    show_announcements: props.settings?.show_announcements ?? true,
    show_prayer_schedule: props.settings?.show_prayer_schedule ?? true,
    show_contact: props.settings?.show_contact ?? true,
    donation_bank_name: props.settings?.donation_bank_name ?? "",
    donation_account_number: props.settings?.donation_account_number ?? "",
    donation_account_holder: props.settings?.donation_account_holder ?? "",
    donation_qris_url: props.settings?.donation_qris_url ?? "",
  },
})

const submit = () => {
  form.patch(route("settings.update"), { preserveScroll: true })
}
</script>

<template>
  <Head title="Pengaturan Masjid" />

  <AuthenticatedLayout title="Pengaturan Masjid">
    <form @submit.prevent="submit" class="mx-auto max-w-3xl space-y-6 pb-8">
      <Card>
        <CardHeader>
          <CardTitle>Profil Masjid</CardTitle>
        </CardHeader>
        <CardContent class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">Nama Masjid</label>
            <Input v-model="form.name" required />
            <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ form.errors.name }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">Alamat</label>
            <Textarea v-model="form.address" rows="2" />
            <p v-if="form.errors.address" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ form.errors.address }}</p>
          </div>

          <div class="grid md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">Telepon / WhatsApp</label>
              <Input v-model="form.phone" placeholder="628xxxxxxxxxx" />
              <p v-if="form.errors.phone" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ form.errors.phone }}</p>
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">Email</label>
              <Input v-model="form.email" type="email" />
              <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ form.errors.email }}</p>
            </div>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">Deskripsi</label>
            <Textarea v-model="form.description" rows="3" />
            <p v-if="form.errors.description" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ form.errors.description }}</p>
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>Visibilitas Portal Publik</CardTitle>
        </CardHeader>
        <CardContent class="space-y-3">
          <label class="flex items-center gap-3 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
            <input type="checkbox" v-model="form.settings.show_public_report" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
            <span>Tampilkan laporan keuangan publik</span>
          </label>
          <label class="flex items-center gap-3 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
            <input type="checkbox" v-model="form.settings.show_donation_page" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
            <span>Tampilkan halaman donasi</span>
          </label>
          <label class="flex items-center gap-3 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
            <input type="checkbox" v-model="form.settings.show_events" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
            <span>Tampilkan acara &amp; kajian</span>
          </label>
          <label class="flex items-center gap-3 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
            <input type="checkbox" v-model="form.settings.show_announcements" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
            <span>Tampilkan pengumuman</span>
          </label>
          <label class="flex items-center gap-3 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
            <input type="checkbox" v-model="form.settings.show_prayer_schedule" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
            <span>Tampilkan jadwal shalat</span>
          </label>
          <label class="flex items-center gap-3 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
            <input type="checkbox" v-model="form.settings.show_contact" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
            <span>Tampilkan kontak masjid</span>
          </label>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>Rekening Donasi Publik</CardTitle>
        </CardHeader>
        <CardContent class="space-y-4">
          <p class="text-xs text-slate-500 dark:text-slate-400">
            Informasi rekening ini ditampilkan langsung pada halaman Donasi Publik agar jamaah mentransfer ke rekening resmi masjid.
          </p>
          <div class="grid md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">Nama Bank</label>
              <Input v-model="form.settings.donation_bank_name" placeholder="Contoh: BSI (Bank Syariah Indonesia)" />
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">Nomor Rekening</label>
              <Input v-model="form.settings.donation_account_number" placeholder="Contoh: 714-233-1990" />
            </div>
          </div>
          <div class="grid md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">Atas Nama</label>
              <Input v-model="form.settings.donation_account_holder" placeholder="Contoh: DKM Masjid Al-Ikhlas" />
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">URL Gambar QRIS (Opsional)</label>
              <Input v-model="form.settings.donation_qris_url" placeholder="https://.../qris.png" />
            </div>
          </div>

          <div v-if="accounts.length" class="pt-3 border-t border-slate-200 dark:border-slate-800">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">Akun Kas Terdaftar di Sistem</p>
            <ul class="text-sm space-y-1 text-slate-700 dark:text-slate-300">
              <li v-for="account in accounts" :key="account.id" class="flex items-center justify-between py-1">
                <span>{{ account.name }} <span class="text-xs text-slate-500">({{ account.account_type }})</span></span>
                <span class="font-mono text-xs text-slate-500">{{ account.code || "-" }}</span>
              </li>
            </ul>
          </div>
        </CardContent>
      </Card>

      <div class="flex justify-end">
        <Button type="submit" :disabled="form.processing">
          {{ form.processing ? "Menyimpan..." : "Simpan Semua Pengaturan" }}
        </Button>
      </div>
    </form>
  </AuthenticatedLayout>
</template>