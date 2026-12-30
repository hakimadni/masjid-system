<script setup>
import { Head, Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import ThemeToggle from '@/Components/ui/ThemeToggle.vue';
import {
  BuildingLibraryIcon,
  BanknotesIcon,
  HeartIcon,
  CalendarDaysIcon,
  DevicePhoneMobileIcon,
  ShieldCheckIcon,
  ClipboardDocumentCheckIcon,
  ShareIcon,
  SparklesIcon,
  TvIcon,
  GlobeAltIcon,
  ArrowRightIcon,
} from '@heroicons/vue/24/outline';

defineProps({
    canLogin: {
        type: Boolean,
    },
});

const features = [
  {
    name: 'Jejaring Kolaborasi Antar-Masjid',
    description: 'Sinergi surplus-defisit daging qurban, koordinasi pemerataan mustahik zakat, agenda kajian bersama, dan pinjam-pakai aset inventaris.',
    icon: ShareIcon,
  },
  {
    name: 'Komunitas Jamaah & Unified Feed',
    description: 'Jamaah dapat mem-follow banyak masjid, melihat feed kajian terpadu, update pengumuman, dan berdonasi secara transparan dari satu tempat.',
    icon: SparklesIcon,
  },
  {
    name: 'Manajemen Keuangan Transparan',
    description: 'Pencatatan kas masuk & keluar, sistem persetujuan berlapis, dan laporan keuangan terpusat yang otomatis direkap per bulan.',
    icon: BanknotesIcon,
  },
  {
    name: 'Sistem ZISWAF Terintegrasi',
    description: 'Kelola penerimaan Zakat, Infaq, Shadaqah, dan Wakaf dengan mudah. Sistem akan mencatat donatur dan menyalurkan ke mustahik secara akurat.',
    icon: HeartIcon,
  },
  {
    name: 'Administrasi Qurban Profesional',
    description: 'Mulai dari tabungan hewan qurban, pendaftaran peserta, jadwal penyembelihan, hingga distribusi daging ke masyarakat sekitar.',
    icon: BuildingLibraryIcon,
  },
  {
    name: 'Hak Akses RBAC (10+ Roles)',
    description: 'Keamanan ekstra dengan pemisahan akses untuk Ketua DKM, Bendahara, Sekretaris, Marbot, Panitia, hingga Donatur.',
    icon: ShieldCheckIcon,
  },
  {
    name: 'Manajemen Acara & Kajian',
    description: 'Atur jadwal pengajian bulanan, tablig akbar, dan acara masjid dengan publikasi langsung ke portal jamaah.',
    icon: CalendarDaysIcon,
  },
  {
    name: 'TV Display Interaktif (Digital Signage)',
    description: 'Siarkan waktu sholat realtime dari API MyQuran, video kajian YouTube, dan ringkasan kas Masjid langsung di layar TV.',
    icon: DevicePhoneMobileIcon,
  },
  {
    name: 'Pencatatan Aset & Inventaris',
    description: 'Pantau barang inventaris masjid, kondisi fisik aset, serta jadwal perawatannya agar fasilitas selalu prima.',
    icon: ClipboardDocumentCheckIcon,
  },
];
</script>

<template>
    <Head title="Tentang MasjidOS" />

    <div class="min-h-screen bg-[#FAF8F5] text-stone-900 dark:bg-[#0F1419] dark:text-stone-100 font-sans selection:bg-emerald-600 selection:text-white transition-colors duration-200">
        <!-- Header / Navbar -->
        <header class="sticky top-0 z-40 border-b border-stone-200/80 bg-[#FAF8F5] dark:border-slate-800 dark:bg-[#0F1419]">
            <nav class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-6 py-4 lg:px-8" aria-label="Global">
                <Link href="/" class="flex shrink-0 items-center gap-3 group">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-600 text-white transition-transform duration-200 group-hover:scale-105">
                        <ApplicationLogo class="h-6 w-6 text-white" />
                    </div>
                    <span class="text-xl font-bold tracking-tight text-stone-900 dark:text-stone-100">
                        Masjid<span class="text-emerald-600 dark:text-emerald-400">OS</span>
                    </span>
                </Link>

                <div class="hidden lg:flex items-center gap-6">
                    <Link href="/portal" class="whitespace-nowrap text-sm font-medium text-stone-600 hover:text-emerald-700 dark:text-stone-300 dark:hover:text-emerald-400 transition-colors">
                        Portal Masjid
                    </Link>
                    <Link href="/jadwal-shalat" class="whitespace-nowrap text-sm font-medium text-stone-600 hover:text-emerald-700 dark:text-stone-300 dark:hover:text-emerald-400 transition-colors">
                        Layar TV
                    </Link>
                    <Link href="/social/feed" class="whitespace-nowrap text-sm font-medium text-stone-600 hover:text-emerald-700 dark:text-stone-300 dark:hover:text-emerald-400 transition-colors">
                        Feed Komunitas
                    </Link>
                    <Link href="/social/explore" class="whitespace-nowrap text-sm font-medium text-stone-600 hover:text-emerald-700 dark:text-stone-300 dark:hover:text-emerald-400 transition-colors">
                        Eksplorasi Masjid
                    </Link>
                </div>

                <div class="flex shrink-0 items-center gap-3">
                    <ThemeToggle />
                    <Link
                        v-if="canLogin"
                        href="/login"
                        class="inline-flex whitespace-nowrap items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 transition-colors"
                    >
                        Masuk Portal
                        <ArrowRightIcon class="h-4 w-4" aria-hidden="true" />
                    </Link>
                </div>
            </nav>
        </header>

        <!-- Hero Section -->
        <section class="border-b border-stone-200/80 dark:border-slate-800">
            <div class="mx-auto max-w-4xl px-6 py-20 sm:py-28 lg:px-8 text-center">
                <div class="mb-6 flex justify-center">
                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-4 py-1.5 text-sm font-medium text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-400">
                        <BuildingLibraryIcon class="h-4 w-4" aria-hidden="true" />
                        Platform Terpadu: ERP DKM &amp; Jejaring Komunitas Masjid
                    </span>
                </div>

                <h1 class="text-4xl font-bold tracking-tight text-stone-900 dark:text-stone-100 sm:text-5xl lg:text-6xl">
                    Menghubungkan <span class="text-emerald-600 dark:text-emerald-400">Masjid</span> &amp; Memakmurkan <span class="text-emerald-600 dark:text-emerald-400">Jamaah</span>
                </h1>

                <p class="mt-6 mx-auto max-w-2xl text-lg leading-8 text-stone-600 dark:text-stone-400">
                    Bukan sekadar aplikasi ERP internal. MasjidOS adalah ekosistem digital yang tenang, rapi, dan amanah untuk menyatukan operasional DKM, mempererat sinergi antar-masjid, dan membuka ruang interaksi dakwah bagi seluruh jamaah.
                </p>

                <div class="mt-10 flex flex-wrap items-center justify-center gap-3">
                    <Link
                        href="/portal"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 transition-colors"
                    >
                        <GlobeAltIcon class="h-5 w-5" aria-hidden="true" />
                        Portal Masjid
                    </Link>
                    <Link
                        href="/jadwal-shalat"
                        class="inline-flex items-center gap-2 rounded-xl border border-stone-200/90 bg-white px-6 py-3 text-sm font-semibold text-stone-900 hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-800 dark:bg-[#171E26] dark:text-stone-100 dark:hover:border-emerald-800 dark:hover:text-emerald-400 transition-colors"
                    >
                        <TvIcon class="h-5 w-5" aria-hidden="true" />
                        Layar TV
                    </Link>
                    <Link
                        href="/social/feed"
                        class="inline-flex items-center gap-2 rounded-xl border border-stone-200/90 bg-white px-6 py-3 text-sm font-semibold text-stone-900 hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-800 dark:bg-[#171E26] dark:text-stone-100 dark:hover:border-emerald-800 dark:hover:text-emerald-400 transition-colors"
                    >
                        <SparklesIcon class="h-5 w-5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        Feed Komunitas
                    </Link>
                    <Link
                        href="/social/explore"
                        class="inline-flex items-center gap-2 rounded-xl border border-stone-200/90 bg-white px-6 py-3 text-sm font-semibold text-stone-900 hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-800 dark:bg-[#171E26] dark:text-stone-100 dark:hover:border-emerald-800 dark:hover:text-emerald-400 transition-colors"
                    >
                        Cari &amp; Ikuti Masjid
                    </Link>
                </div>
            </div>
        </section>

        <!-- Social Community Banner -->
        <section class="mx-auto max-w-7xl px-6 pt-16 lg:px-8">
            <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50 p-8 sm:p-10 dark:border-emerald-900/50 dark:bg-emerald-950/40">
                <div class="flex flex-col items-start justify-between gap-6 md:flex-row md:items-center">
                    <div class="max-w-2xl">
                        <h2 class="text-2xl font-bold tracking-tight text-stone-900 dark:text-stone-100">Komunitas Sosial Masjid</h2>
                        <p class="mt-2 text-base leading-7 text-stone-600 dark:text-stone-300">
                            Ikuti berbagai masjid, simak jadwal kajian dan kegiatan terkini, serta berdonasi bersama dalam satu tempat yang transparan.
                        </p>
                    </div>
                    <Link
                        href="/social/feed"
                        class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700 transition-colors"
                    >
                        Lihat Feed Komunitas
                        <ArrowRightIcon class="h-4 w-4" aria-hidden="true" />
                    </Link>
                </div>
            </div>
        </section>

        <!-- Features Section -->
        <section class="py-20 sm:py-24">
            <div class="mx-auto max-w-7xl px-6 lg:px-8">
                <div class="mx-auto max-w-2xl lg:text-center">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                        Terpadu &amp; Komprehensif
                    </h2>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-stone-900 dark:text-stone-100 sm:text-4xl">
                        Semua Fitur yang DKM Butuhkan
                    </p>
                    <p class="mt-4 text-base leading-7 text-stone-600 dark:text-stone-400">
                        Dari laporan transparansi kas untuk jamaah hingga manajemen peserta tabungan hewan qurban. MasjidOS merapikan administrasi agar pengurus dapat fokus pada ibadah dan pemberdayaan umat.
                    </p>
                </div>

                <div class="mx-auto mt-14 max-w-2xl lg:mt-16 lg:max-w-none">
                    <dl class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="feature in features"
                            :key="feature.name"
                            class="flex flex-col rounded-2xl border border-stone-200/90 bg-white p-6 dark:border-slate-800 dark:bg-[#171E26] hover:border-emerald-300 dark:hover:border-emerald-800/80 transition-colors"
                        >
                            <dt class="flex items-center gap-x-3.5 text-base font-semibold leading-6 text-stone-900 dark:text-stone-100">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400">
                                    <component :is="feature.icon" class="h-5 w-5" aria-hidden="true" />
                                </div>
                                {{ feature.name }}
                            </dt>
                            <dd class="mt-4 flex flex-auto flex-col text-sm leading-6 text-stone-600 dark:text-stone-400">
                                <p class="flex-auto">{{ feature.description }}</p>
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </section>

        <!-- Bottom CTA Section -->
        <section class="border-t border-stone-200/80 bg-emerald-50 dark:border-slate-800 dark:bg-emerald-950/40">
            <div class="mx-auto max-w-7xl px-6 py-16 sm:py-20 lg:flex lg:items-center lg:justify-between lg:px-8">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight text-stone-900 dark:text-stone-100 sm:text-3xl">
                        Siap memodernisasi Masjid Anda?
                    </h2>
                    <p class="mt-1 text-lg font-medium text-emerald-700 dark:text-emerald-400">
                        Mulai gunakan MasjidOS hari ini.
                    </p>
                </div>
                <div class="mt-8 flex flex-wrap items-center gap-3 lg:mt-0 lg:flex-shrink-0">
                    <Link
                        href="/portal"
                        class="rounded-xl border border-stone-200/90 bg-white px-5 py-3 text-sm font-semibold text-stone-900 hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-800 dark:bg-[#171E26] dark:text-stone-100 dark:hover:border-emerald-800 dark:hover:text-emerald-400 transition-colors"
                    >
                        Buka Portal Masjid
                    </Link>
                    <Link
                        href="/login"
                        class="rounded-xl bg-emerald-600 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 transition-colors"
                    >
                        Masuk Sistem
                    </Link>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="border-t border-stone-200/80 bg-[#FAF8F5] dark:border-slate-800 dark:bg-[#0F1419]">
            <div class="mx-auto max-w-7xl px-6 py-8 md:flex md:items-center md:justify-between lg:px-8">
                <p class="text-center text-xs leading-5 text-stone-500 dark:text-stone-400">
                    &copy; {{ new Date().getFullYear() }} MasjidOS — Sistem Manajemen &amp; Komunitas Masjid.
                </p>
                <div class="mt-4 flex flex-wrap items-center justify-center gap-5 md:mt-0">
                    <Link href="/portal" class="text-xs font-medium text-stone-600 hover:text-emerald-700 dark:text-stone-400 dark:hover:text-emerald-400 transition-colors">
                        Portal Masjid
                    </Link>
                    <Link href="/jadwal-shalat" class="text-xs font-medium text-stone-600 hover:text-emerald-700 dark:text-stone-400 dark:hover:text-emerald-400 transition-colors">
                        Layar TV
                    </Link>
                    <Link href="/social/feed" class="text-xs font-medium text-stone-600 hover:text-emerald-700 dark:text-stone-400 dark:hover:text-emerald-400 transition-colors">
                        Feed Komunitas
                    </Link>
                    <Link href="/social/explore" class="text-xs font-medium text-stone-600 hover:text-emerald-700 dark:text-stone-400 dark:hover:text-emerald-400 transition-colors">
                        Eksplorasi Masjid
                    </Link>
                </div>
            </div>
        </footer>
    </div>
</template>
