<script setup>
import { computed, ref } from "vue"
import { Head, useForm, usePage, router } from "@inertiajs/vue3"
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import Card from "@/Components/ui/card/Card.vue"
import CardHeader from "@/Components/ui/card/CardHeader.vue"
import CardTitle from "@/Components/ui/card/CardTitle.vue"
import CardContent from "@/Components/ui/card/CardContent.vue"
import Button from "@/Components/ui/button/Button.vue"
import Input from "@/Components/ui/input/Input.vue"
import Textarea from "@/Components/ui/textarea/Textarea.vue"
import ConfirmDialog from "@/Components/ui/dialog/ConfirmDialog.vue"
import { ExternalLink, Trash2, ArrowUp, ArrowDown, Upload, Check, X, Monitor } from "lucide-vue-next"

const props = defineProps({
  mosque: { type: Object, required: true },
  settings: { type: Object, required: true },
  slides: { type: Array, default: () => [] },
})

const page = usePage()
const errors = computed(() => page.props.errors ?? {})

// Duration & Settings Form
const form = useForm({
  display_mode: props.settings?.display_mode ?? 'normal',
  adzan_seconds: props.settings?.adzan_seconds ?? 180,
  iqomah_minutes: {
    subuh: props.settings?.iqomah_minutes?.subuh ?? 10,
    dzuhur: props.settings?.iqomah_minutes?.dzuhur ?? 10,
    ashar: props.settings?.iqomah_minutes?.ashar ?? 10,
    maghrib: props.settings?.iqomah_minutes?.maghrib ?? 7,
    isya: props.settings?.iqomah_minutes?.isya ?? 10,
  },
  sholat_minutes: props.settings?.sholat_minutes ?? 10,
  running_text_auto: props.settings?.running_text === null || props.settings?.running_text === undefined,
  running_text: props.settings?.running_text ?? "",
  slide_interval_seconds: props.settings?.slide_interval_seconds ?? 10,
  info_slides: {
    events: props.settings?.info_slides?.events ?? true,
    finance: props.settings?.info_slides?.finance ?? true,
    officers: props.settings?.info_slides?.officers ?? true,
  },
  jumat_mode: props.settings?.jumat_mode ?? true,
  jumat_minutes: props.settings?.jumat_minutes ?? 60,
  sound_enabled: props.settings?.sound_enabled ?? false,
  prebeep_seconds: props.settings?.prebeep_seconds ?? 300,
  beep_volume: props.settings?.beep_volume ?? 0.5,
})

const submitSettings = () => {
  form.patch(route("admin.tv-display.update"), {
    preserveScroll: true,
  })
}

// Upload Slide Form
const uploadForm = useForm({
  title: "",
  image: null,
})

const handleFileChange = (e) => {
  uploadForm.image = e.target.files[0] || null
}

const submitUpload = () => {
  uploadForm.post(route("admin.tv-display.slides.store"), {
    preserveScroll: true,
    onSuccess: () => {
      uploadForm.reset()
      const fileInput = document.getElementById('slide-file-input')
      if (fileInput) fileInput.value = ""
    },
  })
}

// Slide actions
const toggleActive = (slide) => {
  router.patch(route("admin.tv-display.slides.update", slide.id), {
    is_active: !slide.is_active,
  }, {
    preserveScroll: true,
  })
}

const moveOrder = (slide, direction) => {
  const newOrder = direction === 'up' ? slide.order - 1 : slide.order + 1
  router.patch(route("admin.tv-display.slides.update", slide.id), {
    order: newOrder,
  }, {
    preserveScroll: true,
  })
}

// Delete Slide
const deleteConfirmOpen = ref(false)
const slideToDelete = ref(null)

const confirmDeleteSlide = (slide) => {
  slideToDelete.value = slide
  deleteConfirmOpen.value = true
}

const executeDeleteSlide = () => {
  if (!slideToDelete.value) return
  router.delete(route("admin.tv-display.slides.destroy", slideToDelete.value.id), {
    preserveScroll: true,
    onFinish: () => {
      deleteConfirmOpen.value = false
      slideToDelete.value = null
    }
  })
}
</script>

<template>
  <Head title="Pengaturan Layar TV" />

  <AuthenticatedLayout>
    <template #header>
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
          <h2 class="text-xl font-semibold leading-tight text-slate-900">Pengaturan Layar TV / Public Display</h2>
          <p class="text-sm text-slate-500 mt-0.5">Konfigurasi tampilan layar shalat dan informasi publik masjid.</p>
        </div>
        <div>
          <a
            href="/jadwal-shalat?mode=normal"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-4 py-2 rounded-lg shadow-sm transition"
          >
            <Monitor class="w-4 h-4" />
            Buka Layar TV
            <ExternalLink class="w-4 h-4" />
          </a>
        </div>
      </div>
    </template>

    <div class="py-6">
      <div class="mx-auto max-w-5xl space-y-6">
        <!-- Tip Card -->
        <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-lg text-sm flex items-start gap-3">
          <span class="font-bold">💡 Tips:</span>
          <div>
            Buka di browser TV lalu tekan <kbd class="bg-amber-100 px-1.5 py-0.5 rounded font-mono font-semibold">F11</kbd> untuk layar penuh (fullscreen). Pastikan perangkat terhubung ke internet agar waktu shalat otomatis tersinkronisasi.
          </div>
        </div>

        <!-- Preview & Uji Mode -->
        <Card>
          <CardHeader>
            <CardTitle>Preview & Uji Mode Layar TV</CardTitle>
          </CardHeader>
          <CardContent>
            <p class="text-xs text-slate-500 mb-4">Uji coba mode tampilan TV secara aman di tab baru tanpa mengubah pengaturan atau database:</p>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
              <a
                href="/jadwal-shalat?mode=jumat"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center justify-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-800 font-medium px-4 py-2.5 rounded-lg border text-sm transition"
                aria-label="Preview mode Jumat"
              >
                <Monitor class="w-4 h-4 text-emerald-600" />
                Preview Jumat
                <ExternalLink class="w-3.5 h-3.5 text-slate-400" />
              </a>
              <a
                href="/jadwal-shalat?mode=media"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center justify-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-800 font-medium px-4 py-2.5 rounded-lg border text-sm transition"
                aria-label="Preview slide media"
              >
                <Monitor class="w-4 h-4 text-emerald-600" />
                Preview Media
                <ExternalLink class="w-3.5 h-3.5 text-slate-400" />
              </a>
              <a
                href="/jadwal-shalat?mode=laporan"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center justify-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-800 font-medium px-4 py-2.5 rounded-lg border text-sm transition"
                aria-label="Preview laporan keuangan"
              >
                <Monitor class="w-4 h-4 text-emerald-600" />
                Preview Laporan
                <ExternalLink class="w-3.5 h-3.5 text-slate-400" />
              </a>
              <a
                href="/jadwal-shalat?mode=kajian"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center justify-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-800 font-medium px-4 py-2.5 rounded-lg border text-sm transition"
                aria-label="Preview kajian dan acara"
              >
                <Monitor class="w-4 h-4 text-emerald-600" />
                Preview Kajian
                <ExternalLink class="w-3.5 h-3.5 text-slate-400" />
              </a>
            </div>
          </CardContent>
        </Card>

        <!-- Active Display Mode -->
        <Card>
          <CardHeader>
            <CardTitle>Mode Tampilan Aktif Layar TV</CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <p class="text-xs text-slate-500">Pilih mode tampilan utama untuk layar TV publik (berubah secara real-time tanpa reload):</p>
            <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
              <button
                type="button"
                v-for="modeOption in [
                  { key: 'normal', label: 'Normal (Jadwal)' },
                  { key: 'jumat', label: 'Jumat / Khutbah' },
                  { key: 'media', label: 'Media / Slideshow' },
                  { key: 'laporan', label: 'Laporan Keuangan' },
                  { key: 'kajian', label: 'Kajian & Acara' }
                ]"
                :key="modeOption.key"
                @click="form.display_mode = modeOption.key; submitSettings();"
                :class="[
                  'px-4 py-3 rounded-lg border text-sm font-medium transition text-center flex flex-col items-center justify-center gap-1',
                  form.display_mode === modeOption.key
                    ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm'
                    : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200'
                ]"
              >
                <Monitor class="w-4 h-4" />
                {{ modeOption.label }}
              </button>
            </div>
            <p v-if="form.errors.display_mode" class="text-xs text-rose-600 mt-1">{{ form.errors.display_mode }}</p>
          </CardContent>
        </Card>

        <form @submit.prevent="submitSettings" class="space-y-6">
          <!-- Durasi & Waktu -->
          <Card>
            <CardHeader>
              <CardTitle>Durasi Tampilan & Shalat</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div class="grid md:grid-cols-3 gap-4">
                <div>
                  <label class="block text-sm font-medium mb-1">Durasi Adzan (detik)</label>
                  <Input type="number" v-model.number="form.adzan_seconds" min="30" max="900" required />
                  <p class="text-xs text-slate-500 mt-1">Rentang: 30 - 900 detik (default 180).</p>
                  <p v-if="form.errors.adzan_seconds" class="text-xs text-rose-600 mt-1">{{ form.errors.adzan_seconds }}</p>
                </div>
                <div>
                  <label class="block text-sm font-medium mb-1">Durasi Shalat Berjamaah (menit)</label>
                  <Input type="number" v-model.number="form.sholat_minutes" min="0" max="60" required />
                  <p class="text-xs text-slate-500 mt-1">Rentang: 0 - 60 menit (default 10).</p>
                  <p v-if="form.errors.sholat_minutes" class="text-xs text-rose-600 mt-1">{{ form.errors.sholat_minutes }}</p>
                </div>
                <div>
                  <label class="block text-sm font-medium mb-1">Interval Slide Foto (detik)</label>
                  <Input type="number" v-model.number="form.slide_interval_seconds" min="5" max="120" required />
                  <p class="text-xs text-slate-500 mt-1">Rentang: 5 - 120 detik (default 10).</p>
                  <p v-if="form.errors.slide_interval_seconds" class="text-xs text-rose-600 mt-1">{{ form.errors.slide_interval_seconds }}</p>
                </div>
              </div>

              <div class="border-t pt-4">
                <label class="block text-sm font-medium mb-2">Durasi Iqomah per Waktu Shalat (menit)</label>
                <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                  <div>
                    <label class="block text-xs text-slate-600 mb-1">Subuh</label>
                    <Input type="number" v-model.number="form.iqomah_minutes.subuh" min="0" max="60" required />
                  </div>
                  <div>
                    <label class="block text-xs text-slate-600 mb-1">Dzuhur</label>
                    <Input type="number" v-model.number="form.iqomah_minutes.dzuhur" min="0" max="60" required />
                  </div>
                  <div>
                    <label class="block text-xs text-slate-600 mb-1">Ashar</label>
                    <Input type="number" v-model.number="form.iqomah_minutes.ashar" min="0" max="60" required />
                  </div>
                  <div>
                    <label class="block text-xs text-slate-600 mb-1">Maghrib</label>
                    <Input type="number" v-model.number="form.iqomah_minutes.maghrib" min="0" max="60" required />
                  </div>
                  <div>
                    <label class="block text-xs text-slate-600 mb-1">Isya</label>
                    <Input type="number" v-model.number="form.iqomah_minutes.isya" min="0" max="60" required />
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Running Text & Info Slides -->
          <div class="grid md:grid-cols-2 gap-6">
            <Card>
              <CardHeader>
                <CardTitle>Running Text (Teks Berjalan)</CardTitle>
              </CardHeader>
              <CardContent class="space-y-4">
                <label class="flex items-center gap-2 cursor-pointer">
                  <input type="checkbox" v-model="form.running_text_auto" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                  <span class="text-sm font-medium">Otomatis dari pengumuman yang dipublikasikan</span>
                </label>

                <div v-if="!form.running_text_auto">
                  <label class="block text-sm font-medium mb-1">Kustom Running Text</label>
                  <Textarea v-model="form.running_text" rows="3" placeholder="Masukkan teks berjalan khusus..." maxlength="1000" />
                  <p class="text-xs text-slate-500 mt-1">Maksimal 1000 karakter.</p>
                  <p v-if="form.errors.running_text" class="text-xs text-rose-600 mt-1">{{ form.errors.running_text }}</p>
                </div>
              </CardContent>
            </Card>

            <Card>
              <CardHeader>
                <CardTitle>Slide Informasi Tambahan</CardTitle>
              </CardHeader>
              <CardContent class="space-y-3">
                <p class="text-xs text-slate-500 mb-2">Pilih bagian informasi yang ingin ditampilkan bergantian di layar TV:</p>
                <label class="flex items-center gap-2 cursor-pointer">
                  <input type="checkbox" v-model="form.info_slides.events" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                  <span class="text-sm font-medium">Kajian & Acara Masjid</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                  <input type="checkbox" v-model="form.info_slides.finance" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                  <span class="text-sm font-medium">Ringkasan Kas Keuangan</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                  <input type="checkbox" v-model="form.info_slides.officers" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                  <span class="text-sm font-medium">Petugas Shalat & Jumat</span>
                </label>
              </CardContent>
            </Card>
          </div>

          <!-- Jumat Mode & Audio Settings -->
          <div class="grid md:grid-cols-2 gap-6">
            <Card>
              <CardHeader>
                <CardTitle>Mode Khutbah Jumat</CardTitle>
              </CardHeader>
              <CardContent class="space-y-4">
                <p class="text-xs text-slate-500">
                  Pada hari Jumat, waktu Dzuhur berganti label menjadi Jumat, menampilkan informasi khatib/imam, dan layar shalat berubah menjadi layar khutbah.
                </p>
                <label class="flex items-center gap-2 cursor-pointer">
                  <input type="checkbox" v-model="form.jumat_mode" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                  <span class="text-sm font-medium">Mode Jumat</span>
                </label>

                <div>
                  <label class="block text-sm font-medium mb-1">Durasi Khutbah Jumat (menit)</label>
                  <Input type="number" v-model.number="form.jumat_minutes" min="10" max="180" required />
                  <p class="text-xs text-slate-500 mt-1">Rentang: 10 - 180 menit (default 60).</p>
                  <p v-if="form.errors.jumat_minutes" class="text-xs text-rose-600 mt-1">{{ form.errors.jumat_minutes }}</p>
                </div>
              </CardContent>
            </Card>

            <Card>
              <CardHeader>
                <CardTitle>Suara & Peringatan Audio</CardTitle>
              </CardHeader>
              <CardContent class="space-y-4">
                <p class="text-xs text-slate-500">
                  Peringatan audio sebelum adzan. Catatan: Peramban (browser) memerlukan interaksi ketuk sekali pada layar TV agar suara dapat diputar karena pemutaran otomatis diblokir.
                </p>
                <label class="flex items-center gap-2 cursor-pointer">
                  <input type="checkbox" v-model="form.sound_enabled" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                  <span class="text-sm font-medium">Bunyi Peringatan</span>
                </label>

                <div>
                  <label class="block text-sm font-medium mb-1">Beep Sebelum Adzan (detik)</label>
                  <Input type="number" v-model.number="form.prebeep_seconds" min="0" max="1800" required />
                  <p class="text-xs text-slate-500 mt-1">Rentang: 0 - 1800 detik (default 300). Nilai 0 menonaktifkan beep.</p>
                  <p v-if="form.errors.prebeep_seconds" class="text-xs text-rose-600 mt-1">{{ form.errors.prebeep_seconds }}</p>
                </div>

                <div>
                  <label class="block text-sm font-medium mb-1">Volume Beep (0.0 - 1.0)</label>
                  <Input type="number" step="0.1" v-model.number="form.beep_volume" min="0" max="1" required />
                  <p class="text-xs text-slate-500 mt-1">Rentang: 0.0 - 1.0 (default 0.5).</p>
                  <p v-if="form.errors.beep_volume" class="text-xs text-rose-600 mt-1">{{ form.errors.beep_volume }}</p>
                </div>
              </CardContent>
            </Card>
          </div>

          <div class="flex justify-end">
            <Button type="submit" :disabled="form.processing">Simpan Pengaturan TV</Button>
          </div>
        </form>

        <!-- Slideshow Management -->
        <Card>
          <CardHeader>
            <CardTitle>Slideshow Gambar / Banner</CardTitle>
          </CardHeader>
          <CardContent class="space-y-6">
            <!-- Upload Form -->
            <form @submit.prevent="submitUpload" class="bg-slate-50 p-4 rounded-lg border border-slate-200 space-y-4">
              <h3 class="text-sm font-semibold text-slate-800">Unggah Slide Baru</h3>
              <div class="grid md:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium mb-1">Judul / Keterangan</label>
                  <Input v-model="uploadForm.title" placeholder="Contoh: Jadwal Kegiatan Ramadhan" />
                </div>
                <div>
                  <label class="block text-sm font-medium mb-1">File Gambar (JPG, PNG, WebP, maks 5MB)</label>
                  <input
                    id="slide-file-input"
                    type="file"
                    accept="image/jpeg,image/png,image/jpg,image/webp"
                    @change="handleFileChange"
                    class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer"
                    required
                  />
                </div>
              </div>
              <div class="flex justify-end">
                <Button type="submit" :disabled="uploadForm.processing" variant="secondary" class="inline-flex items-center gap-2">
                  <Upload class="w-4 h-4" />
                  Unggah Slide
                </Button>
              </div>
            </form>

            <!-- Slides Grid -->
            <div>
              <h3 class="text-sm font-semibold text-slate-800 mb-3">Daftar Slide Aktif ({{ slides.length }})</h3>
              <div v-if="slides.length === 0" class="text-center py-8 text-slate-500 text-sm border border-dashed rounded-lg">
                Belum ada slide gambar yang diunggah. Tampilan TV akan menggunakan latar belakang default atau informasi teks.
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div v-for="(slide, index) in slides" :key="slide.id" class="border rounded-lg overflow-hidden bg-white shadow-sm flex flex-col justify-between">
                  <div>
                    <div class="relative h-40 bg-slate-100 overflow-hidden">
                      <img :src="slide.url" :alt="slide.title" class="w-full h-full object-cover" />
                      <div class="absolute top-2 left-2 bg-black/60 text-white text-xs px-2 py-0.5 rounded">
                        #{{ slide.order }}
                      </div>
                      <div class="absolute top-2 right-2">
                        <span :class="slide.is_active ? 'bg-emerald-600 text-white' : 'bg-slate-500 text-white'" class="text-xs px-2 py-0.5 rounded-full font-medium">
                          {{ slide.is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                      </div>
                    </div>
                    <div class="p-3">
                      <h4 class="font-medium text-slate-800 text-sm truncate" :title="slide.title">{{ slide.title || 'Tanpa Judul' }}</h4>
                    </div>
                  </div>

                  <div class="p-3 bg-slate-50 border-t flex items-center justify-between text-xs">
                    <div class="flex items-center gap-1">
                      <Button size="sm" variant="ghost" @click="moveOrder(slide, 'up')" :disabled="index === 0" title="Geser ke atas">
                        <ArrowUp class="w-3.5 h-3.5" />
                      </Button>
                      <Button size="sm" variant="ghost" @click="moveOrder(slide, 'down')" :disabled="index === slides.length - 1" title="Geser ke bawah">
                        <ArrowDown class="w-3.5 h-3.5" />
                      </Button>
                    </div>
                    <div class="flex items-center gap-1">
                      <Button size="sm" variant="outline" @click="toggleActive(slide)">
                        {{ slide.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                      </Button>
                      <Button size="sm" variant="destructive" @click="confirmDeleteSlide(slide)" title="Hapus slide">
                        <Trash2 class="w-3.5 h-3.5" />
                      </Button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>

    <!-- Delete Confirmation Dialog -->
    <ConfirmDialog
      v-model:open="deleteConfirmOpen"
      title="Hapus Slide"
      description="Apakah Anda yakin ingin menghapus slide ini? File gambar akan dihapus permanen dari penyimpanan."
      confirm-text="Hapus"
      variant="destructive"
      @confirm="executeDeleteSlide"
    />
  </AuthenticatedLayout>
</template>
