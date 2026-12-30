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
import { ExternalLink, Trash2, ArrowUp, ArrowDown, Upload, Monitor, Image as ImageIcon, BookOpen, Mic } from "lucide-vue-next"

const props = defineProps({
  mosque: { type: Object, required: true },
  settings: { type: Object, required: true },
  slides: { type: Array, default: () => [] },
})

const page = usePage()
const errors = computed(() => page.props.errors ?? {})

// Duration, mode & spotlight settings form
const form = useForm({
  display_mode: props.settings?.display_mode ?? "normal",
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
    events: props.settings?.info_slides?.events ?? false,
    finance: props.settings?.info_slides?.finance ?? true,
    officers: props.settings?.info_slides?.officers ?? false,
  },
  jumat_mode: props.settings?.jumat_mode ?? true,
  jumat_minutes: props.settings?.jumat_minutes ?? 60,
  sound_enabled: props.settings?.sound_enabled ?? false,
  prebeep_seconds: props.settings?.prebeep_seconds ?? 300,
  beep_volume: props.settings?.beep_volume ?? 0.5,
  kajian_spotlight: {
    title: props.settings?.kajian_spotlight?.title ?? "",
    subtitle: props.settings?.kajian_spotlight?.subtitle ?? "",
    speaker_name: props.settings?.kajian_spotlight?.speaker_name ?? "",
    speaker_role: props.settings?.kajian_spotlight?.speaker_role ?? "Pemateri",
    schedule_text: props.settings?.kajian_spotlight?.schedule_text ?? "",
  },
  jumat_spotlight: {
    khutbah_title: props.settings?.jumat_spotlight?.khutbah_title ?? "",
    khatib_name: props.settings?.jumat_spotlight?.khatib_name ?? "",
    imam_name: props.settings?.jumat_spotlight?.imam_name ?? "",
    muadzin_name: props.settings?.jumat_spotlight?.muadzin_name ?? "",
  },
})

const submitSettings = () => {
  form.patch(route("admin.tv-display.update"), {
    preserveScroll: true,
  })
}

// Spotlight photo upload / delete
const uploadingSlot = ref(null)
const photoUrls = computed(() => ({
  kajian_speaker: props.settings?.kajian_spotlight?.speaker_photo_url ?? null,
  kajian_poster: props.settings?.kajian_spotlight?.poster_image_url ?? null,
  jumat_khatib: props.settings?.jumat_spotlight?.khatib_photo_url ?? null,
}))

const handleSpotlightPhotoUpload = (slot, event) => {
  const file = event.target.files?.[0]
  if (!file) return
  uploadingSlot.value = slot
  router.post(
    route("admin.tv-display.spotlight-photo.store"),
    { slot, image: file },
    {
      forceFormData: true,
      preserveScroll: true,
      onFinish: () => {
        uploadingSlot.value = null
        event.target.value = ""
      },
    }
  )
}

const removeSpotlightPhoto = (slot) => {
  uploadingSlot.value = slot
  router.delete(route("admin.tv-display.spotlight-photo.destroy", slot), {
    preserveScroll: true,
    onFinish: () => {
      uploadingSlot.value = null
    },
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
      const fileInput = document.getElementById("slide-file-input")
      if (fileInput) fileInput.value = ""
    },
  })
}

// Slide actions
const toggleActive = (slide) => {
  router.patch(
    route("admin.tv-display.slides.update", slide.id),
    { is_active: !slide.is_active },
    { preserveScroll: true }
  )
}

const moveOrder = (slide, direction) => {
  const newOrder = direction === "up" ? slide.order - 1 : slide.order + 1
  router.patch(
    route("admin.tv-display.slides.update", slide.id),
    { order: newOrder },
    { preserveScroll: true }
  )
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
    },
  })
}

const modeOptions = [
  { key: "normal", label: "Default (Media + Kas)" },
  { key: "jumat", label: "Jumat / Khutbah" },
  { key: "media", label: "Media / Slideshow" },
  { key: "laporan", label: "Laporan Keuangan" },
  { key: "kajian", label: "Kajian & Acara" },
]
</script>

<template>
  <Head title="Pengaturan Layar TV" />

  <AuthenticatedLayout>
    <template #header>
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
          <h2 class="text-xl font-semibold leading-tight text-stone-900 dark:text-stone-100">
            Pengaturan Layar TV / Public Display
          </h2>
          <p class="text-sm text-stone-500 dark:text-stone-400 mt-0.5">
            Konfigurasi tampilan TV 32-inch (tinggi pasang ±2.5m), mode spotlight foto, dan statistik kas masjid.
          </p>
        </div>
        <div>
          <a
            href="/jadwal-shalat"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-xl transition"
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
        <div class="rounded-2xl border border-amber-200/90 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-200 flex items-start gap-3">
          <span class="font-bold">💡 Tips TV 32":</span>
          <div>
            Buka di browser TV lalu tekan
            <kbd class="rounded bg-amber-100 px-1.5 py-0.5 font-mono font-semibold dark:bg-amber-900/50">F11</kbd>
            untuk layar penuh. Seluruh ukuran huruf, bobot angka, dan kontras sudah dioptimalkan untuk jarak pandang 3–7m di ketinggian ±2.5m.
          </div>
        </div>

        <!-- Preview & Uji Mode -->
        <Card>
          <CardHeader>
            <CardTitle>Preview & Uji Mode Layar TV</CardTitle>
          </CardHeader>
          <CardContent>
            <p class="text-xs text-stone-500 dark:text-stone-400 mb-4">
              Uji coba mode tampilan TV di tab baru tanpa mengubah pengaturan aktif:
            </p>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
              <a
                href="/jadwal-shalat?preview=jumat&simulate=10:00"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-stone-200/90 bg-stone-50 px-3 py-2.5 text-sm font-medium text-stone-800 hover:bg-stone-100 dark:border-slate-700 dark:bg-slate-800 dark:text-stone-100 dark:hover:bg-slate-700 transition"
                aria-label="Preview mode Jumat"
              >
                <Monitor class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
                <span>Jumat</span>
              </a>
              <a
                href="/jadwal-shalat?preview=media&simulate=10:00"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-stone-200/90 bg-stone-50 px-3 py-2.5 text-sm font-medium text-stone-800 hover:bg-stone-100 dark:border-slate-700 dark:bg-slate-800 dark:text-stone-100 dark:hover:bg-slate-700 transition"
                aria-label="Preview slide media"
              >
                <Monitor class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
                <span>Media</span>
              </a>
              <a
                href="/jadwal-shalat?preview=laporan&simulate=10:00"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-stone-200/90 bg-stone-50 px-3 py-2.5 text-sm font-medium text-stone-800 hover:bg-stone-100 dark:border-slate-700 dark:bg-slate-800 dark:text-stone-100 dark:hover:bg-slate-700 transition"
                aria-label="Preview laporan keuangan"
              >
                <Monitor class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
                <span>Laporan</span>
              </a>
              <a
                href="/jadwal-shalat?preview=kajian&simulate=10:00"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-stone-200/90 bg-stone-50 px-3 py-2.5 text-sm font-medium text-stone-800 hover:bg-stone-100 dark:border-slate-700 dark:bg-slate-800 dark:text-stone-100 dark:hover:bg-slate-700 transition"
                aria-label="Preview kajian dan acara"
              >
                <Monitor class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
                <span>Kajian</span>
              </a>
              <a
                href="/jadwal-shalat?simulate_state=iqomah"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-amber-200/90 bg-amber-50 px-3 py-2.5 text-sm font-medium text-amber-900 hover:bg-amber-100 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-200 dark:hover:bg-amber-950/50 transition"
                aria-label="Preview iqomah hening"
              >
                <Monitor class="w-4 h-4 shrink-0" />
                <span>Iqomah</span>
              </a>
              <a
                href="/jadwal-shalat?simulate_state=sholat"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-rose-200/90 bg-rose-50 px-3 py-2.5 text-sm font-medium text-rose-900 hover:bg-rose-100 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-200 dark:hover:bg-rose-950/50 transition"
                aria-label="Preview mode hening shalat"
              >
                <Monitor class="w-4 h-4 shrink-0" />
                <span>Hening</span>
              </a>
            </div>
          </CardContent>
        </Card>

        <!-- Active Display Mode -->
        <Card>
          <CardHeader>
            <div class="flex flex-wrap items-center justify-between gap-2">
              <CardTitle>Mode Tampilan Aktif Layar TV</CardTitle>
              <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 border border-emerald-200/80 dark:bg-emerald-950/40 dark:border-emerald-900/60 dark:text-emerald-300">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                Sinkron Otomatis ke TV (~3 detik tanpa refresh)
              </span>
            </div>
          </CardHeader>
          <CardContent class="space-y-4">
            <p class="text-xs text-stone-500 dark:text-stone-400">
              Mode Default menampilkan pergantian otomatis antara Media &amp; Laporan Keuangan. Perubahan langsung diterapkan di layar TV tanpa perlu refresh browser:
            </p>
            <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
              <button
                type="button"
                v-for="modeOption in modeOptions"
                :key="modeOption.key"
                @click="form.display_mode = modeOption.key; submitSettings()"
                :class="[
                  'px-4 py-3 rounded-xl border text-sm font-medium transition text-center flex flex-col items-center justify-center gap-1',
                  form.display_mode === modeOption.key
                    ? 'bg-emerald-600 text-white border-emerald-600'
                    : 'bg-white hover:bg-stone-50 text-stone-700 border-stone-200/90 dark:bg-slate-800 dark:border-slate-700 dark:text-stone-200 dark:hover:bg-slate-700',
                ]"
              >
                <Monitor class="w-4 h-4" />
                {{ modeOption.label }}
              </button>
            </div>
            <p v-if="form.errors.display_mode" class="text-xs text-rose-600 mt-1">{{ form.errors.display_mode }}</p>
          </CardContent>
        </Card>

        <!-- Spotlight Mode Kajian & Jumat (Slot Foto & Teks) -->
        <Card>
          <CardHeader>
            <CardTitle>Konten & Slot Foto Mode Kajian / Jumat</CardTitle>
          </CardHeader>
          <CardContent class="space-y-6">
            <p class="text-xs text-stone-500 dark:text-stone-400">
              Unggah foto potret Ustadz / Khatib dan sampul Kitab / Poster untuk memperkaya tampilan Mode Kajian &amp; Jumat. Kosongkan kolom teks jika ingin mengambil otomatis dari jadwal Kegiatan atau Petugas Shalat.
            </p>

            <div class="grid lg:grid-cols-2 gap-6">
              <!-- Kajian Spotlight -->
              <div class="rounded-2xl border border-stone-200/90 bg-stone-50/60 p-5 space-y-4 dark:border-slate-800 dark:bg-[#0F1419]/60">
                <div class="flex items-center gap-2 text-stone-900 dark:text-stone-100">
                  <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400">
                    <BookOpen class="w-4 h-4" />
                  </div>
                  <h3 class="text-sm font-semibold">Spotlight Mode Kajian</h3>
                </div>

                <!-- Photo Slots Grid -->
                <div class="grid sm:grid-cols-2 gap-3">
                  <!-- Speaker Photo -->
                  <div class="rounded-xl border border-stone-200/90 bg-white p-3 space-y-2 dark:border-slate-700 dark:bg-[#171E26]">
                    <p class="text-xs font-semibold text-stone-700 dark:text-stone-300">Foto Pemateri / Ustadz</p>
                    <div class="relative aspect-[4/5] w-full overflow-hidden rounded-lg bg-stone-100 dark:bg-slate-800 flex items-center justify-center">
                      <img
                        v-if="photoUrls.kajian_speaker"
                        :src="photoUrls.kajian_speaker"
                        alt="Foto Pemateri"
                        class="h-full w-full object-cover object-top"
                      />
                      <div v-else class="text-center p-3 text-stone-400">
                        <ImageIcon class="w-6 h-6 mx-auto mb-1" />
                        <span class="text-[11px]">Rasio potret 4:5</span>
                      </div>
                    </div>
                    <div class="flex items-center gap-2">
                      <label class="flex-1 cursor-pointer text-center rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                        {{ uploadingSlot === 'kajian_speaker' ? 'Proses...' : 'Unggah' }}
                        <input
                          type="file"
                          class="hidden"
                          accept="image/jpeg,image/png,image/jpg,image/webp"
                          @change="(e) => handleSpotlightPhotoUpload('kajian_speaker', e)"
                        />
                      </label>
                      <button
                        v-if="photoUrls.kajian_speaker"
                        type="button"
                        class="rounded-lg border border-rose-200 p-1.5 text-rose-600 hover:bg-rose-50 dark:border-rose-900/60 dark:hover:bg-rose-950/40"
                        title="Hapus foto pemateri"
                        @click="removeSpotlightPhoto('kajian_speaker')"
                      >
                        <Trash2 class="w-3.5 h-3.5" />
                      </button>
                    </div>
                  </div>

                  <!-- Poster / Kitab Cover -->
                  <div class="rounded-xl border border-stone-200/90 bg-white p-3 space-y-2 dark:border-slate-700 dark:bg-[#171E26]">
                    <p class="text-xs font-semibold text-stone-700 dark:text-stone-300">Sampul Kitab / Poster</p>
                    <div class="relative aspect-[4/5] w-full overflow-hidden rounded-lg bg-stone-100 dark:bg-slate-800 flex items-center justify-center">
                      <img
                        v-if="photoUrls.kajian_poster"
                        :src="photoUrls.kajian_poster"
                        alt="Poster Kajian"
                        class="h-full w-full object-cover"
                      />
                      <div v-else class="text-center p-3 text-stone-400">
                        <ImageIcon class="w-6 h-6 mx-auto mb-1" />
                        <span class="text-[11px]">Opsional (kitab/flyer)</span>
                      </div>
                    </div>
                    <div class="flex items-center gap-2">
                      <label class="flex-1 cursor-pointer text-center rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                        {{ uploadingSlot === 'kajian_poster' ? 'Proses...' : 'Unggah' }}
                        <input
                          type="file"
                          class="hidden"
                          accept="image/jpeg,image/png,image/jpg,image/webp"
                          @change="(e) => handleSpotlightPhotoUpload('kajian_poster', e)"
                        />
                      </label>
                      <button
                        v-if="photoUrls.kajian_poster"
                        type="button"
                        class="rounded-lg border border-rose-200 p-1.5 text-rose-600 hover:bg-rose-50 dark:border-rose-900/60 dark:hover:bg-rose-950/40"
                        title="Hapus poster kajian"
                        @click="removeSpotlightPhoto('kajian_poster')"
                      >
                        <Trash2 class="w-3.5 h-3.5" />
                      </button>
                    </div>
                  </div>
                </div>

                <!-- Kajian Texts -->
                <div class="space-y-3">
                  <div>
                    <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Judul Kajian</label>
                    <Input v-model="form.kajian_spotlight.title" placeholder="Contoh: Pengajian Subuh Kitab Fathul Majid" />
                  </div>
                  <div>
                    <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Subjudul / Nama Kitab</label>
                    <Input v-model="form.kajian_spotlight.subtitle" placeholder="Contoh: Pembahasan Tauhid & Adab Penuntut Ilmu" />
                  </div>
                  <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                      <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Nama Pemateri</label>
                      <Input v-model="form.kajian_spotlight.speaker_name" placeholder="Contoh: Ust. A. Burhani, Lc" />
                    </div>
                    <div>
                      <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Label Peran</label>
                      <Input v-model="form.kajian_spotlight.speaker_role" placeholder="Pemateri" />
                    </div>
                  </div>
                  <div>
                    <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Waktu &amp; Lokasi</label>
                    <Input v-model="form.kajian_spotlight.schedule_text" placeholder="Contoh: Ahad Ba'da Subuh • Aula Utama" />
                  </div>
                </div>
              </div>

              <!-- Jumat Spotlight -->
              <div class="rounded-2xl border border-stone-200/90 bg-stone-50/60 p-5 space-y-4 dark:border-slate-800 dark:bg-[#0F1419]/60">
                <div class="flex items-center gap-2 text-stone-900 dark:text-stone-100">
                  <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400">
                    <Mic class="w-4 h-4" />
                  </div>
                  <h3 class="text-sm font-semibold">Spotlight Mode Jumat</h3>
                </div>

                <!-- Khatib Photo Slot -->
                <div class="rounded-xl border border-stone-200/90 bg-white p-3 space-y-2 max-w-[240px] dark:border-slate-700 dark:bg-[#171E26]">
                  <p class="text-xs font-semibold text-stone-700 dark:text-stone-300">Foto Khatib Jumat</p>
                  <div class="relative aspect-[4/5] w-full overflow-hidden rounded-lg bg-stone-100 dark:bg-slate-800 flex items-center justify-center">
                    <img
                      v-if="photoUrls.jumat_khatib"
                      :src="photoUrls.jumat_khatib"
                      alt="Foto Khatib"
                      class="h-full w-full object-cover object-top"
                    />
                    <div v-else class="text-center p-3 text-stone-400">
                      <ImageIcon class="w-6 h-6 mx-auto mb-1" />
                      <span class="text-[11px]">Rasio potret 4:5</span>
                    </div>
                  </div>
                  <div class="flex items-center gap-2">
                    <label class="flex-1 cursor-pointer text-center rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                      {{ uploadingSlot === 'jumat_khatib' ? 'Proses...' : 'Unggah' }}
                      <input
                        type="file"
                        class="hidden"
                        accept="image/jpeg,image/png,image/jpg,image/webp"
                        @change="(e) => handleSpotlightPhotoUpload('jumat_khatib', e)"
                      />
                    </label>
                    <button
                      v-if="photoUrls.jumat_khatib"
                      type="button"
                      class="rounded-lg border border-rose-200 p-1.5 text-rose-600 hover:bg-rose-50 dark:border-rose-900/60 dark:hover:bg-rose-950/40"
                      title="Hapus foto khatib"
                      @click="removeSpotlightPhoto('jumat_khatib')"
                    >
                      <Trash2 class="w-3.5 h-3.5" />
                    </button>
                  </div>
                </div>

                <!-- Jumat Texts -->
                <div class="space-y-3">
                  <div>
                    <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Tema Khutbah Jumat</label>
                    <Input v-model="form.jumat_spotlight.khutbah_title" placeholder="Contoh: Khutbah Jumat : Belajar Menjaga Lisan" />
                  </div>
                  <div>
                    <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Nama Khatib</label>
                    <Input v-model="form.jumat_spotlight.khatib_name" placeholder="Kosongkan untuk ambil otomatis dari jadwal" />
                  </div>
                  <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                      <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Nama Imam</label>
                      <Input v-model="form.jumat_spotlight.imam_name" placeholder="Otomatis dari jadwal" />
                    </div>
                    <div>
                      <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Nama Muadzin</label>
                      <Input v-model="form.jumat_spotlight.muadzin_name" placeholder="Otomatis dari jadwal" />
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="flex justify-end">
              <Button type="button" :disabled="form.processing" @click="submitSettings">
                Simpan Konten Spotlight
              </Button>
            </div>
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
                  <label class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">Durasi Adzan (detik)</label>
                  <Input type="number" v-model.number="form.adzan_seconds" min="30" max="900" required />
                  <p class="text-xs text-stone-500 dark:text-stone-400 mt-1">Rentang: 30 - 900 detik (default 180).</p>
                  <p v-if="form.errors.adzan_seconds" class="text-xs text-rose-600 mt-1">{{ form.errors.adzan_seconds }}</p>
                </div>
                <div>
                  <label class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">Durasi Shalat Berjamaah (menit)</label>
                  <Input type="number" v-model.number="form.sholat_minutes" min="0" max="60" required />
                  <p class="text-xs text-stone-500 dark:text-stone-400 mt-1">Rentang: 0 - 60 menit (default 10).</p>
                  <p v-if="form.errors.sholat_minutes" class="text-xs text-rose-600 mt-1">{{ form.errors.sholat_minutes }}</p>
                </div>
                <div>
                  <label class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">Interval Slide Foto (detik)</label>
                  <Input type="number" v-model.number="form.slide_interval_seconds" min="5" max="120" required />
                  <p class="text-xs text-stone-500 dark:text-stone-400 mt-1">Rentang: 5 - 120 detik (default 10).</p>
                  <p v-if="form.errors.slide_interval_seconds" class="text-xs text-rose-600 mt-1">{{ form.errors.slide_interval_seconds }}</p>
                </div>
              </div>

              <div class="border-t border-stone-200/90 dark:border-slate-800 pt-4">
                <label class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-2">Durasi Iqomah per Waktu Shalat (menit)</label>
                <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                  <div>
                    <label class="block text-xs text-stone-600 dark:text-stone-400 mb-1">Subuh</label>
                    <Input type="number" v-model.number="form.iqomah_minutes.subuh" min="0" max="60" required />
                  </div>
                  <div>
                    <label class="block text-xs text-stone-600 dark:text-stone-400 mb-1">Dzuhur</label>
                    <Input type="number" v-model.number="form.iqomah_minutes.dzuhur" min="0" max="60" required />
                  </div>
                  <div>
                    <label class="block text-xs text-stone-600 dark:text-stone-400 mb-1">Ashar</label>
                    <Input type="number" v-model.number="form.iqomah_minutes.ashar" min="0" max="60" required />
                  </div>
                  <div>
                    <label class="block text-xs text-stone-600 dark:text-stone-400 mb-1">Maghrib</label>
                    <Input type="number" v-model.number="form.iqomah_minutes.maghrib" min="0" max="60" required />
                  </div>
                  <div>
                    <label class="block text-xs text-stone-600 dark:text-stone-400 mb-1">Isya</label>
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
                  <input type="checkbox" v-model="form.running_text_auto" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500" />
                  <span class="text-sm font-medium text-stone-700 dark:text-stone-300">Otomatis dari pengumuman yang dipublikasikan</span>
                </label>

                <div v-if="!form.running_text_auto">
                  <label class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">Kustom Running Text</label>
                  <Textarea v-model="form.running_text" rows="3" placeholder="Masukkan teks berjalan khusus..." maxlength="1000" />
                  <p class="text-xs text-stone-500 dark:text-stone-400 mt-1">Maksimal 1000 karakter.</p>
                  <p v-if="form.errors.running_text" class="text-xs text-rose-600 mt-1">{{ form.errors.running_text }}</p>
                </div>
              </CardContent>
            </Card>

            <Card>
              <CardHeader>
                <CardTitle>Slide Informasi Tambahan</CardTitle>
              </CardHeader>
              <CardContent class="space-y-3">
                <p class="text-xs text-stone-500 dark:text-stone-400 mb-2">
                  Pilih bagian informasi yang ditampilkan bergantian di mode Normal:
                </p>
                <label class="flex items-center gap-2 cursor-pointer">
                  <input type="checkbox" v-model="form.info_slides.events" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500" />
                  <span class="text-sm font-medium text-stone-700 dark:text-stone-300">Kajian &amp; Acara Masjid</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                  <input type="checkbox" v-model="form.info_slides.finance" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500" />
                  <span class="text-sm font-medium text-stone-700 dark:text-stone-300">Ringkasan Kas Keuangan &amp; Grafik</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                  <input type="checkbox" v-model="form.info_slides.officers" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500" />
                  <span class="text-sm font-medium text-stone-700 dark:text-stone-300">Petugas Shalat &amp; Jumat</span>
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
                <p class="text-xs text-stone-500 dark:text-stone-400">
                  Pada hari Jumat, waktu Dzuhur berganti label menjadi Jumat, menampilkan foto/nama khatib, dan layar shalat berubah menjadi layar khutbah redup.
                </p>
                <label class="flex items-center gap-2 cursor-pointer">
                  <input type="checkbox" v-model="form.jumat_mode" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500" />
                  <span class="text-sm font-medium text-stone-700 dark:text-stone-300">Aktifkan Mode Jumat Otomatis</span>
                </label>

                <div>
                  <label class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">Durasi Khutbah Jumat (menit)</label>
                  <Input type="number" v-model.number="form.jumat_minutes" min="10" max="180" required />
                  <p class="text-xs text-stone-500 dark:text-stone-400 mt-1">Rentang: 10 - 180 menit (default 60).</p>
                  <p v-if="form.errors.jumat_minutes" class="text-xs text-rose-600 mt-1">{{ form.errors.jumat_minutes }}</p>
                </div>
              </CardContent>
            </Card>

            <Card>
              <CardHeader>
                <CardTitle>Suara & Peringatan Audio</CardTitle>
              </CardHeader>
              <CardContent class="space-y-4">
                <p class="text-xs text-stone-500 dark:text-stone-400">
                  Peringatan audio sebelum adzan. Peramban memerlukan satu kali ketuk pada layar TV agar suara aktif.
                </p>
                <label class="flex items-center gap-2 cursor-pointer">
                  <input type="checkbox" v-model="form.sound_enabled" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500" />
                  <span class="text-sm font-medium text-stone-700 dark:text-stone-300">Bunyi Peringatan</span>
                </label>

                <div>
                  <label class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">Beep Sebelum Adzan (detik)</label>
                  <Input type="number" v-model.number="form.prebeep_seconds" min="0" max="1800" required />
                  <p class="text-xs text-stone-500 dark:text-stone-400 mt-1">Rentang: 0 - 1800 detik (default 300). Nilai 0 menonaktifkan beep.</p>
                  <p v-if="form.errors.prebeep_seconds" class="text-xs text-rose-600 mt-1">{{ form.errors.prebeep_seconds }}</p>
                </div>

                <div>
                  <label class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">Volume Beep (0.0 - 1.0)</label>
                  <Input type="number" step="0.1" v-model.number="form.beep_volume" min="0" max="1" required />
                  <p class="text-xs text-stone-500 dark:text-stone-400 mt-1">Rentang: 0.0 - 1.0 (default 0.5).</p>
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
            <form @submit.prevent="submitUpload" class="rounded-2xl border border-stone-200/90 bg-stone-50/70 p-4 space-y-4 dark:border-slate-800 dark:bg-[#0F1419]/60">
              <h3 class="text-sm font-semibold text-stone-800 dark:text-stone-100">Unggah Slide Baru</h3>
              <div class="grid md:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">Judul / Keterangan</label>
                  <Input v-model="uploadForm.title" placeholder="Contoh: Jadwal Kegiatan Ramadhan" />
                </div>
                <div>
                  <label class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1">File Gambar (JPG, PNG, WebP, maks 5MB)</label>
                  <input
                    id="slide-file-input"
                    type="file"
                    accept="image/jpeg,image/png,image/jpg,image/webp"
                    @change="handleFileChange"
                    class="block w-full text-sm text-stone-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer dark:text-stone-400"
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

            <div>
              <h3 class="text-sm font-semibold text-stone-800 dark:text-stone-100 mb-3">Daftar Slide Aktif ({{ slides.length }})</h3>
              <div v-if="slides.length === 0" class="text-center py-8 text-stone-500 dark:text-stone-400 text-sm border border-dashed border-stone-300 dark:border-slate-700 rounded-xl">
                Belum ada slide gambar yang diunggah. Tampilan TV akan menggunakan latar belakang default atau informasi teks.
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div
                  v-for="(slide, index) in slides"
                  :key="slide.id"
                  class="rounded-2xl border border-stone-200/90 overflow-hidden bg-white dark:border-slate-800 dark:bg-[#171E26] flex flex-col justify-between"
                >
                  <div>
                    <div class="relative h-40 bg-stone-100 dark:bg-slate-800 overflow-hidden">
                      <img :src="slide.url" :alt="slide.title" class="w-full h-full object-cover" />
                      <div class="absolute top-2 left-2 bg-black/60 text-white text-xs px-2 py-0.5 rounded-md">
                        #{{ slide.order }}
                      </div>
                      <div class="absolute top-2 right-2">
                        <span
                          :class="slide.is_active ? 'bg-emerald-600 text-white' : 'bg-stone-500 text-white'"
                          class="text-xs px-2 py-0.5 rounded-full font-medium"
                        >
                          {{ slide.is_active ? "Aktif" : "Nonaktif" }}
                        </span>
                      </div>
                    </div>
                    <div class="p-3">
                      <h4 class="font-medium text-stone-800 dark:text-stone-100 text-sm truncate" :title="slide.title">
                        {{ slide.title || "Tanpa Judul" }}
                      </h4>
                    </div>
                  </div>

                  <div class="p-3 bg-stone-50 border-t border-stone-200/90 dark:bg-[#0F1419]/60 dark:border-slate-800 flex items-center justify-between text-xs">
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
                        {{ slide.is_active ? "Nonaktifkan" : "Aktifkan" }}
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

    <ConfirmDialog
      v-model:open="deleteConfirmOpen"
      title="Hapus Slide"
      description="Apakah Anda yakin ingin menghapus slide ini? File gambar akan dihapus permanen dari penyimpanan."
      confirm-text="Hapus"
      :danger="true"
      @confirm="executeDeleteSlide"
    />
  </AuthenticatedLayout>
</template>
