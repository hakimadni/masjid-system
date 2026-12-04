<script setup>
import { ref, computed } from "vue";
import { Link } from "@inertiajs/vue3";
import {
  BookOpen,
  Sparkles,
  X,
  Search,
  CheckCircle2,
  HelpCircle,
  DollarSign,
  HeartHandshake,
  Calendar,
  Megaphone,
  Package,
  Layers,
  ShieldCheck,
  Smartphone,
  ExternalLink,
  ChevronRight,
  Info,
  AlertCircle,
  Copy,
  Check,
  UserCheck,
} from "lucide-vue-next";
import { useGuide } from "@/lib/guide";

const {
  isGuideBookOpen,
  activeGuideTab,
  closeGuideBook,
  startTourFromGuide,
} = useGuide();

const searchQuery = ref("");
const copiedWa = ref(false);

const chapters = [
  {
    id: "bab1",
    num: "1",
    title: "Pengenalan & Peran",
    shortTitle: "Bab 1: Peran DKM",
    icon: UserCheck,
    badge: "Struktur & Amanah",
  },
  {
    id: "bab2",
    num: "2",
    title: "Keuangan Kas & Bank",
    shortTitle: "Bab 2: Kas & Bank",
    icon: DollarSign,
    badge: "Infaq, Belanja & Persetujuan",
  },
  {
    id: "bab3",
    num: "3",
    title: "Donasi & Donatur",
    shortTitle: "Bab 3: Donasi & ZIS",
    icon: HeartHandshake,
    badge: "Hamba Allah & Kuitansi",
  },
  {
    id: "bab4",
    num: "4",
    title: "Jadwal Sholat & Petugas",
    shortTitle: "Bab 4: Jadwal Sholat",
    icon: Calendar,
    badge: "Imam & Khatib Jum'at",
  },
  {
    id: "bab5",
    num: "5",
    title: "Pengumuman & WhatsApp",
    shortTitle: "Bab 5: Pengumuman WA",
    icon: Megaphone,
    badge: "Broadcast 1-Klik",
  },
  {
    id: "bab6",
    num: "6",
    title: "Modul Qurban",
    shortTitle: "Bab 6: Qurban",
    icon: Layers,
    badge: "Shohibul & Distribusi",
  },
  {
    id: "bab7",
    num: "7",
    title: "Inventaris & Fasilitas",
    shortTitle: "Bab 7: Inventaris",
    icon: Package,
    badge: "Aset & Pemeliharaan",
  },
  {
    id: "faq",
    num: "?",
    title: "FAQ & Tanya Jawab",
    shortTitle: "FAQ Pengurus",
    icon: HelpCircle,
    badge: "Solusi Cepat",
  },
];

const filteredChapters = computed(() => {
  if (!searchQuery.value.trim()) return chapters;
  const q = searchQuery.value.toLowerCase();
  return chapters.filter(
    (c) =>
      c.title.toLowerCase().includes(q) ||
      c.shortTitle.toLowerCase().includes(q) ||
      c.badge.toLowerCase().includes(q)
  );
});

const sampleWaText = `🕌 *MAKLUMAT KAJIAN & LAPORAN MASJID*
_Assalamu'alaikum Warahmatullahi Wabarakatuh_

Yth. Jamaah Masjid yang dirahmati Allah,

Kami mengundang Bapak/Ibu untuk menghadiri Kajian Subuh Berjamaah:
🗓 *Ahad Pagi, 06:00 WIB*
🎙 *Narasumber:* Ust. Dr. H. Ahmad Fauzi, M.A.
📖 *Tema:* Menggapai Keberkahan Harta Melalui Infaq Subuh

*Laporan Kas Terkini:*
💰 Kas Operasional Aktif: Terkelola & Akuntabel via MasjidOS.

_Jazakumullahu Khairan Katsiran_
*Pengurus DKM Masjid*`;

const copySampleWa = async () => {
  try {
    await navigator.clipboard.writeText(sampleWaText);
    copiedWa.value = true;
    setTimeout(() => {
      copiedWa.value = false;
    }, 2500);
  } catch (err) {}
};
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition-opacity duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition-opacity duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="isGuideBookOpen"
        class="fixed inset-0 z-[110] flex items-center justify-center bg-slate-950/75 p-2 sm:p-4 md:p-6 backdrop-blur-sm"
        @click.self="closeGuideBook"
      >
        <!-- Modal Frame -->
        <div
          class="relative flex h-[92vh] sm:h-[86vh] w-full max-w-5xl flex-col overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-2xl shadow-slate-950/20 backdrop-blur-xl dark:border-slate-800 dark:bg-slate-900 text-slate-800 dark:text-slate-100"
        >
          <!-- Topbar Modal Header -->
          <div
            class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200/80 bg-slate-50/80 px-4 py-3.5 sm:px-6 sm:py-4 dark:border-slate-800 dark:bg-slate-850/90"
          >
            <div class="flex items-center gap-3">
              <div
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-700 text-white shadow-md shadow-emerald-700/20"
              >
                <BookOpen class="h-6 w-6" />
              </div>
              <div>
                <div class="flex items-center gap-2">
                  <h2 class="text-base sm:text-lg font-bold text-slate-900 dark:text-slate-100">
                    Buku Panduan Pengurus MasjidOS
                  </h2>
                  <span
                    class="hidden sm:inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300"
                  >
                    Edisi DKM
                  </span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                  Pedoman operasional, transparansi kas, dan tata cara digital masjid
                </p>
              </div>
            </div>

            <div class="flex items-center gap-2">
              <!-- Prominent Interactive Tour Launch Button -->
              <button
                type="button"
                @click="startTourFromGuide"
                class="flex items-center gap-2 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 px-3.5 py-2 text-xs font-semibold text-white shadow-md shadow-emerald-600/20 hover:from-emerald-700 hover:to-teal-700 active:scale-95 transition"
              >
                <Sparkles class="h-4 w-4 text-emerald-200" />
                <span class="hidden sm:inline">Jalankan Tur Interaktif di Layar</span>
                <span class="sm:hidden">Tur Layar</span>
              </button>

              <button
                type="button"
                @click="closeGuideBook"
                class="flex h-9 w-9 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200 transition"
                aria-label="Tutup Panduan"
              >
                <X class="h-5 w-5" />
              </button>
            </div>
          </div>

          <!-- Main Body: Sidebar Tabs + Content Area -->
          <div class="flex flex-1 min-h-0 flex-col md:flex-row overflow-hidden">
            <!-- Sidebar Navigation (Desktop) / Horizontal Tabs (Mobile) -->
            <div
              class="w-full md:w-64 shrink-0 border-b md:border-b-0 md:border-r border-slate-200/80 bg-slate-50/50 p-2 sm:p-3 dark:border-slate-800 dark:bg-slate-900/60 overflow-x-auto md:overflow-y-auto"
            >
              <!-- Search in guide -->
              <div class="hidden md:block mb-3">
                <div class="relative">
                  <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-slate-400" />
                  <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari topik..."
                    class="w-full pl-9 pr-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 focus:outline-none focus:ring-1 focus:ring-emerald-500"
                  />
                </div>
              </div>

              <!-- Tabs List -->
              <div class="flex md:flex-col gap-1">
                <button
                  v-for="ch in filteredChapters"
                  :key="ch.id"
                  type="button"
                  @click="activeGuideTab = ch.id"
                  class="flex shrink-0 items-center gap-2.5 rounded-2xl px-3 py-2 text-left text-xs transition-all"
                  :class="
                    activeGuideTab === ch.id
                      ? 'bg-emerald-600 text-white font-semibold shadow-md shadow-emerald-700/20'
                      : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100'
                  "
                >
                  <component :is="ch.icon" class="h-4 w-4 shrink-0" />
                  <div class="min-w-0 flex-1">
                    <p class="truncate">{{ ch.title }}</p>
                    <p
                      class="hidden md:block truncate text-[10px]"
                      :class="activeGuideTab === ch.id ? 'text-white/80' : 'text-slate-400'"
                    >
                      {{ ch.badge }}
                    </p>
                  </div>
                </button>
              </div>
            </div>

            <!-- Content Reading Area -->
            <div class="flex-1 overflow-y-auto p-4 sm:p-6 md:p-8 space-y-6">
              <!-- ================= BAB 1 ================= -->
              <div v-if="activeGuideTab === 'bab1'" class="space-y-6">
                <div>
                  <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                    <UserCheck class="h-4 w-4" />
                    <span>Bab 1: Struktur & Peran Pengurus</span>
                  </div>
                  <h3 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Pengenalan & Pembagian Amanah DKM
                  </h3>
                  <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    MasjidOS dirancang untuk memudahkan seluruh jajaran Dewan Kemakmuran Masjid (DKM) bekerja secara kolaboratif, tertib administrasi, dan transparan di hadapan Allah SWT dan seluruh jamaah.
                  </p>
                </div>

                <!-- 5 Peran Utama Grid -->
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                  <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-850">
                    <div class="flex items-center gap-2 font-semibold text-sm text-slate-900 dark:text-slate-100">
                      <span class="flex h-7 w-7 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 text-xs font-bold dark:bg-emerald-950 dark:text-emerald-300">1</span>
                      <span>Ketua DKM (Otorisasi & Kebijakan)</span>
                    </div>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                      Memegang kendali umum, persetujuan (approval) pengeluaran dana di atas batas limit operasional, evaluasi program kerja bulanan, dan kebijakan maklumat masjid.
                    </p>
                  </div>

                  <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-850">
                    <div class="flex items-center gap-2 font-semibold text-sm text-slate-900 dark:text-slate-100">
                      <span class="flex h-7 w-7 items-center justify-center rounded-xl bg-blue-100 text-blue-700 text-xs font-bold dark:bg-blue-950 dark:text-blue-300">2</span>
                      <span>Bendahara (Buku Kas & Rekening)</span>
                    </div>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                      Mencatat kotak infaq Jum'at bersama saksi, membukukan transfer donasi, menginput belanja operasional beserta kuitansi, dan mencetak laporan kas mingguan.
                    </p>
                  </div>

                  <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-850">
                    <div class="flex items-center gap-2 font-semibold text-sm text-slate-900 dark:text-slate-100">
                      <span class="flex h-7 w-7 items-center justify-center rounded-xl bg-purple-100 text-purple-700 text-xs font-bold dark:bg-purple-950 dark:text-purple-300">3</span>
                      <span>Sekretaris (Agenda & Maklumat)</span>
                    </div>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                      Menyusun jadwal Imam, Khatib Jum'at, dan Muadzin. Membuat pengumuman resmi dan broadcast WhatsApp kajian kepada seluruh warga jamaah.
                    </p>
                  </div>

                  <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-850">
                    <div class="flex items-center gap-2 font-semibold text-sm text-slate-900 dark:text-slate-100">
                      <span class="flex h-7 w-7 items-center justify-center rounded-xl bg-amber-100 text-amber-700 text-xs font-bold dark:bg-amber-950 dark:text-amber-300">4</span>
                      <span>Marbot & Petugas Lapangan</span>
                    </div>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                      Mengecek kelayakan fasilitas sound system, kebersihan tempat wudhu, ketersediaan perlengkapan, dan pelaporan kerusakan barang inventaris secara cepat.
                    </p>
                  </div>
                </div>

                <!-- Prinsip Amanah Callout -->
                <div class="rounded-2xl border border-emerald-300/60 bg-emerald-50/70 p-4 text-xs dark:border-emerald-800 dark:bg-emerald-950/40">
                  <div class="flex items-center gap-2 font-bold text-emerald-800 dark:text-emerald-300 text-sm">
                    <ShieldCheck class="h-4 w-4" />
                    <span>Prinsip 3T MasjidOS: Terbuka, Tertib, Tepat Sasaran</span>
                  </div>
                  <p class="mt-1 leading-relaxed text-emerald-900/90 dark:text-emerald-200/90">
                    Uang kas masjid adalah amanah umat yang wajib dipertanggungjawabkan hingga ke akhirat. Setiap sen yang masuk dan keluar harus tercatat secara akurat, didukung bukti sah, dan dapat diakses laporannya oleh jamaah secara transparan.
                  </p>
                </div>
              </div>

              <!-- ================= BAB 2 ================= -->
              <div v-if="activeGuideTab === 'bab2'" class="space-y-6">
                <div>
                  <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                    <DollarSign class="h-4 w-4" />
                    <span>Bab 2: Manajemen Keuangan</span>
                  </div>
                  <h3 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Keuangan Kas & Bank Masjid
                  </h3>
                  <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    Modul Keuangan adalah jantung dari pencatatan MasjidOS. Di sini Anda mengelola arus kas riil, pengajuan biaya, hingga persetujuan DKM.
                  </p>
                </div>

                <div class="space-y-4">
                  <!-- Langkah 1: Uang Masuk -->
                  <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-850">
                    <h4 class="font-bold text-sm text-emerald-700 dark:text-emerald-400 flex items-center gap-2">
                      <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800 text-xs font-bold dark:bg-emerald-950 dark:text-emerald-300">A</span>
                      <span>Mencatat Uang Masuk (Infaq Kotak Jum'at & Sedekah)</span>
                    </h4>
                    <ul class="mt-2.5 list-disc list-inside space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                      <li>Buka tombol hijau <strong>"Uang Masuk"</strong> di Dasbor atau menu Keuangan.</li>
                      <li>Pilih kategori: Infaq Kotak Jum'at, Sedekah Subuh, Transfer Bank, atau ZIS.</li>
                      <li>Untuk Infaq Kotak Jum'at, sangat disarankan dihitung bersama minimal 2 orang saksi pengurus sebelum nominal diinput ke sistem.</li>
                      <li>Klik <strong>Simpan Transaksi</strong>. Saldo kas masjid akan langsung bertambah seketika.</li>
                    </ul>
                  </div>

                  <!-- Langkah 2: Uang Keluar -->
                  <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-850">
                    <h4 class="font-bold text-sm text-rose-700 dark:text-rose-400 flex items-center gap-2">
                      <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-rose-100 text-rose-800 text-xs font-bold dark:bg-rose-950 dark:text-rose-300">B</span>
                      <span>Mencatat Uang Keluar & Lampiran Nota/Kuitansi</span>
                    </h4>
                    <ul class="mt-2.5 list-disc list-inside space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                      <li>Buka tombol merah <strong>"Uang Keluar"</strong>.</li>
                      <li>Tulis judul pengeluaran dengan jelas (Contoh: "Pembayaran Listrik PLN Bulan Ramadhan" atau "Honor Marbot & Imam").</li>
                      <li>Wajib melampirkan foto bukti fisik (nota, struk, atau tanda terima bermaterai). Pengurus dapat langsung memotret struk melalui kamera HP.</li>
                      <li>Unggah foto nota langsung tersimpan aman di server masjid.</li>
                    </ul>
                  </div>

                  <!-- Langkah 3: Persetujuan DKM -->
                  <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-850">
                    <h4 class="font-bold text-sm text-slate-900 dark:text-slate-100 flex items-center gap-2">
                      <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-slate-100 text-slate-800 text-xs font-bold dark:bg-slate-800 dark:text-slate-200">C</span>
                      <span>Persetujuan Ketua DKM</span>
                    </h4>
                    <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                      Untuk menjaga tata kelola yang sehat, pengeluaran besar (misal renovasi atap, sound system baru) memerlukan status verifikasi Ketua DKM sebelum dana dicairkan oleh bendahara. Ini memastikan tidak ada belanja liar di luar rencana anggaran.
                    </p>
                  </div>
                </div>

                <div class="flex items-center gap-3 pt-2">
                  <Link
                    :href="route('finance.index')"
                    @click="closeGuideBook"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow hover:bg-emerald-700 transition"
                  >
                    <span>Buka Halaman Kas & Bank</span>
                    <ExternalLink class="h-3.5 w-3.5" />
                  </Link>
                </div>
              </div>

              <!-- ================= BAB 3 ================= -->
              <div v-if="activeGuideTab === 'bab3'" class="space-y-6">
                <div>
                  <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                    <HeartHandshake class="h-4 w-4" />
                    <span>Bab 3: Donasi & ZIS</span>
                  </div>
                  <h3 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Pencatatan Donatur & Donasi Anonim
                  </h3>
                  <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    Kelola data donatur, penerimaan zakat, infaq pembangunan, dan sedekah terikat dengan sistem bukti setor digital.
                  </p>
                </div>

                <div class="space-y-4">
                  <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-850">
                    <h4 class="font-bold text-sm text-slate-900 dark:text-slate-100">Perlakuan Khusus Donatur Anonim ("Hamba Allah")</h4>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                      Banyak muhsinin yang menginginkan keikhlasan sempurna tanpa ingin namanya disebut di publik. Pada formulir donasi, centang opsi <strong>"Anonim / Hamba Allah"</strong>. Nama donatur akan disamarkan di papan layar publik dan laporan mading, namun catatan nomor kuitansi tetap tersimpan rapi untuk audit internal bendahara.
                    </p>
                  </div>

                  <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-850">
                    <h4 class="font-bold text-sm text-slate-900 dark:text-slate-100">Kuitansi Digital WhatsApp</h4>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                      Setelah donasi diinput, sistem dapat mencetak tanda terima resmi berupa format teks WA yang berisi Nomor Kuitansi, Nama Masjid, Nominal, Tanggal, dan Doa Keberkahan:
                      <em class="block mt-1 font-serif text-[11px] text-emerald-800 dark:text-emerald-300">
                        "Ajarakallahu fiima a'thaita wa baaraka fiima abqaita waja'alahu laka thahuuran..."
                      </em>
                    </p>
                  </div>
                </div>

                <div class="flex items-center gap-3 pt-2">
                  <Link
                    :href="route('donations.index')"
                    @click="closeGuideBook"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow hover:bg-emerald-700 transition"
                  >
                    <span>Buka Modul Donasi & ZIS</span>
                    <ExternalLink class="h-3.5 w-3.5" />
                  </Link>
                </div>
              </div>

              <!-- ================= BAB 4 ================= -->
              <div v-if="activeGuideTab === 'bab4'" class="space-y-6">
                <div>
                  <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                    <Calendar class="h-4 w-4" />
                    <span>Bab 4: Jadwal Sholat & Petugas</span>
                  </div>
                  <h3 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Waktu Sholat Otomatis & Penataan Petugas Jum'at
                  </h3>
                  <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    Jadwal sholat terhubung langsung dengan kalkulasi waktu sholat DKI Jakarta & Kemenag secara akurat setiap hari.
                  </p>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                  <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-850">
                    <h4 class="font-bold text-sm text-slate-900 dark:text-slate-100">Sinkronisasi Waktu Sholat</h4>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                      Sistem menghitung waktu Subuh, Terbit, Dzuhur, Ashar, Maghrib, dan Isya secara harian. Juga menggerakkan fitur <strong>Mode Gelap Otomatis</strong> tepat saat adzan Maghrib berkumandang hingga fajar Syuruq.
                    </p>
                  </div>

                  <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-850">
                    <h4 class="font-bold text-sm text-slate-900 dark:text-slate-100">Penataan Khatib & Imam Jum'at</h4>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                      Susun jadwal Khatib Jum'at untuk 4 hingga 8 pekan ke depan. Sistem menyediakan daftar nomor kontak ustadz agar sekretaris mudah mengirimkan reminder H-2 Jum'at.
                    </p>
                  </div>
                </div>

                <div class="flex items-center gap-3 pt-2">
                  <Link
                    :href="route('schedules.index')"
                    @click="closeGuideBook"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow hover:bg-emerald-700 transition"
                  >
                    <span>Buka Jadwal Sholat & Petugas</span>
                    <ExternalLink class="h-3.5 w-3.5" />
                  </Link>
                </div>
              </div>

              <!-- ================= BAB 5 ================= -->
              <div v-if="activeGuideTab === 'bab5'" class="space-y-6">
                <div>
                  <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                    <Megaphone class="h-4 w-4" />
                    <span>Bab 5: Pengumuman & Broadcast WA</span>
                  </div>
                  <h3 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Maklumat Rapi & Salin 1-Klik ke Grup WhatsApp
                  </h3>
                  <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    Memudahkan sekretaris menyebarkan informasi kajian, lelang pembangunan, sholat gerhana, atau kabar duka ke grup-grup WA warga jamaah dengan format rapi dan berwibawa.
                  </p>
                </div>

                <!-- Template Preview & Copy -->
                <div class="rounded-2xl border border-slate-200/80 bg-slate-50/80 p-4 dark:border-slate-800 dark:bg-slate-850">
                  <div class="flex items-center justify-between pb-2 border-b border-slate-200 dark:border-slate-700">
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Contoh Format Pesan WhatsApp Siap Sebar:</span>
                    <button
                      type="button"
                      @click="copySampleWa"
                      class="flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-700 transition"
                    >
                      <component :is="copiedWa ? Check : Copy" class="h-3.5 w-3.5" />
                      <span>{{ copiedWa ? "Tersalin!" : "Salin Format WA" }}</span>
                    </button>
                  </div>
                  <pre class="mt-3 overflow-x-auto whitespace-pre-wrap font-mono text-[11px] leading-relaxed text-slate-600 dark:text-slate-300 bg-white dark:bg-slate-900 p-3 rounded-xl border border-slate-200/60 dark:border-slate-800">{{ sampleWaText }}</pre>
                </div>

                <div class="flex items-center gap-3 pt-2">
                  <Link
                    :href="route('announcements.index')"
                    @click="closeGuideBook"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow hover:bg-emerald-700 transition"
                  >
                    <span>Buka Modul Pengumuman</span>
                    <ExternalLink class="h-3.5 w-3.5" />
                  </Link>
                </div>
              </div>

              <!-- ================= BAB 6 ================= -->
              <div v-if="activeGuideTab === 'bab6'" class="space-y-6">
                <div>
                  <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                    <Layers class="h-4 w-4" />
                    <span>Bab 6: Modul Qurban</span>
                  </div>
                  <h3 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Penyelenggaraan Ibadah Qurban Idul Adha
                  </h3>
                  <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    Dari pendaftaran shohibul qurban, pendataan hewan (bobot hidup & jenis), hingga pembagian kupon daging agar tertib tanpa kerumunan.
                  </p>
                </div>

                <div class="space-y-3">
                  <div class="flex items-start gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-850">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 font-bold text-xs dark:bg-amber-950 dark:text-amber-300">1</span>
                    <div>
                      <h4 class="font-bold text-sm text-slate-900 dark:text-slate-100">Pendaftaran Shohibul Qurban</h4>
                      <p class="text-xs text-slate-600 dark:text-slate-300 mt-1">
                        Mendukung pendaftaran Sapi Kolektif (kelompok 7 orang) atau Kambing/Domba mandiri. Lengkap dengan status lunas/DP pembayaran.
                      </p>
                    </div>
                  </div>

                  <div class="flex items-start gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-850">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 font-bold text-xs dark:bg-amber-950 dark:text-amber-300">2</span>
                    <div>
                      <h4 class="font-bold text-sm text-slate-900 dark:text-slate-100">Penimbangan & Tagging Hewan</h4>
                      <p class="text-xs text-slate-600 dark:text-slate-300 mt-1">
                        Pemberian nomor tag kalung hewan, foto fisik saat tiba di kandang penampungan masjid, dan pencatatan estimasi bobot hidup.
                      </p>
                    </div>
                  </div>

                  <div class="flex items-start gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-850">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 font-bold text-xs dark:bg-amber-950 dark:text-amber-300">3</span>
                    <div>
                      <h4 class="font-bold text-sm text-slate-900 dark:text-slate-100">Distribusi & Kupon Daging</h4>
                      <p class="text-xs text-slate-600 dark:text-slate-300 mt-1">
                        Kalkulasi hak shohibul (1/3 bagian) dan kuota mustahik warga RT/RW sekitar. Kupon bernomor memudahkan antrean tertib saat hari tasyrik.
                      </p>
                    </div>
                  </div>
                </div>

                <div class="flex items-center gap-3 pt-2">
                  <Link
                    :href="route('qurban.index')"
                    @click="closeGuideBook"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow hover:bg-emerald-700 transition"
                  >
                    <span>Buka Modul Qurban</span>
                    <ExternalLink class="h-3.5 w-3.5" />
                  </Link>
                </div>
              </div>

              <!-- ================= BAB 7 ================= -->
              <div v-if="activeGuideTab === 'bab7'" class="space-y-6">
                <div>
                  <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                    <Package class="h-4 w-4" />
                    <span>Bab 7: Inventaris & Fasilitas</span>
                  </div>
                  <h3 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Pencatatan Aset & Pemeliharaan Sarana
                  </h3>
                  <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    Pantau kondisi sound system, AC, proyektor, genset, karpet sajadah, dan kendaraan operasional masjid agar selalu siap melayani jamaah.
                  </p>
                </div>

                <div class="space-y-3">
                  <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-850">
                    <h4 class="font-bold text-sm text-slate-900 dark:text-slate-100">Klasifikasi Status Kondisi Aset</h4>
                    <div class="mt-2.5 flex flex-wrap gap-2 text-xs">
                      <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-3 py-1 font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                        <CheckCircle2 class="h-3.5 w-3.5" /> Baik (Siap Pakai)
                      </span>
                      <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-3 py-1 font-semibold text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                        <AlertCircle class="h-3.5 w-3.5" /> Perlu Servis (Jadwal Cuci/Perbaikan)
                      </span>
                      <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-3 py-1 font-semibold text-rose-800 dark:bg-rose-950 dark:text-rose-300">
                        <X class="h-3.5 w-3.5" /> Rusak / Usang (Ajukan Penggantian)
                      </span>
                    </div>
                  </div>

                  <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-850">
                    <h4 class="font-bold text-sm text-slate-900 dark:text-slate-100">Prosedur Peminjaman Fasilitas</h4>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                      Warga yang ingin meminjam tenda, kursi, sound portable, atau aula masjid wajib tercatat nama peminjam, tanggal kembali, dan kondisi awal barang saat diserahkan.
                    </p>
                  </div>
                </div>

                <div class="flex items-center gap-3 pt-2">
                  <Link
                    :href="route('admin.assets.index')"
                    @click="closeGuideBook"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow hover:bg-emerald-700 transition"
                  >
                    <span>Buka Modul Inventaris Aset</span>
                    <ExternalLink class="h-3.5 w-3.5" />
                  </Link>
                </div>
              </div>

              <!-- ================= FAQ ================= -->
              <div v-if="activeGuideTab === 'faq'" class="space-y-6">
                <div>
                  <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                    <HelpCircle class="h-4 w-4" />
                    <span>Pertanyaan Umum (FAQ)</span>
                  </div>
                  <h3 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Tanya Jawab Pengurus Seputar MasjidOS
                  </h3>
                  <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    Jawaban cepat untuk pertanyaan yang sering ditanyakan pengurus dan bendahara masjid.
                  </p>
                </div>

                <div class="space-y-3">
                  <details class="group rounded-2xl border border-slate-200/80 bg-white p-4 dark:border-slate-800 dark:bg-slate-850">
                    <summary class="flex cursor-pointer items-center justify-between font-semibold text-xs sm:text-sm text-slate-900 dark:text-slate-100">
                      <span>Bagaimana jika terjadi selisih hitung antara uang fisik dan catatan?</span>
                      <ChevronRight class="h-4 w-4 text-slate-400 transition-transform group-open:rotate-90" />
                    </summary>
                    <p class="mt-2.5 text-xs leading-relaxed text-slate-600 dark:text-slate-300 border-t border-slate-100 pt-2 dark:border-slate-800">
                      Lakukan rekonsiliasi kas bersama Ketua DKM. Buat entri penyesuaian kas (kategori "Koreksi Pembukuan") dengan melampirkan berita acara yang ditandatangani bendahara dan ketua agar tidak ada tuduhan penyelewengan.
                    </p>
                  </details>

                  <details class="group rounded-2xl border border-slate-200/80 bg-white p-4 dark:border-slate-800 dark:bg-slate-850">
                    <summary class="flex cursor-pointer items-center justify-between font-semibold text-xs sm:text-sm text-slate-900 dark:text-slate-100">
                      <span>Apakah aplikasi bisa digunakan lewat smartphone di lokasi masjid?</span>
                      <ChevronRight class="h-4 w-4 text-slate-400 transition-transform group-open:rotate-90" />
                    </summary>
                    <p class="mt-2.5 text-xs leading-relaxed text-slate-600 dark:text-slate-300 border-t border-slate-100 pt-2 dark:border-slate-800">
                      Ya, 100%! Seluruh antarmuka MasjidOS dibuat Mobile-First dengan bilah navigasi bawah 5 jari, swipeable stat card 75vw, dan tombol kamera langsung untuk memotret kuitansi belanja di toko.
                    </p>
                  </details>

                  <details class="group rounded-2xl border border-slate-200/80 bg-white p-4 dark:border-slate-800 dark:bg-slate-850">
                    <summary class="flex cursor-pointer items-center justify-between font-semibold text-xs sm:text-sm text-slate-900 dark:text-slate-100">
                      <span>Bagaimana cara mencetak laporan keuangan untuk ditempel di papan mading?</span>
                      <ChevronRight class="h-4 w-4 text-slate-400 transition-transform group-open:rotate-90" />
                    </summary>
                    <p class="mt-2.5 text-xs leading-relaxed text-slate-600 dark:text-slate-300 border-t border-slate-100 pt-2 dark:border-slate-800">
                      Masuk ke menu Kas & Bank, gunakan filter rentang tanggal (misal 1 bulan terakhir), lalu klik tombol "Cetak Laporan / Ekspor". Hasil cetak sudah diformat rapi standar DKM siap print A4.
                    </p>
                  </details>

                  <details class="group rounded-2xl border border-slate-200/80 bg-white p-4 dark:border-slate-800 dark:bg-slate-850">
                    <summary class="flex cursor-pointer items-center justify-between font-semibold text-xs sm:text-sm text-slate-900 dark:text-slate-100">
                      <span>Mengapa tema aplikasi otomatis berubah menjadi gelap di malam hari?</span>
                      <ChevronRight class="h-4 w-4 text-slate-400 transition-transform group-open:rotate-90" />
                    </summary>
                    <p class="mt-2.5 text-xs leading-relaxed text-slate-600 dark:text-slate-300 border-t border-slate-100 pt-2 dark:border-slate-800">
                      Ini adalah fitur Mode Malam Cerdas berbasis jadwal sholat Jakarta. Setelah masuk waktu Maghrib hingga Syuruq, layar menjadi teduh agar mata tidak silau saat pengurus beraktivitas di dalam masjid yang temaram. Anda bisa mengubah ke Mode Terang kapan saja via tombol tema di topbar.
                    </p>
                  </details>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
