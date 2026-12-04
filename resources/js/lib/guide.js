import { ref, computed } from "vue";
import { router } from "@inertiajs/vue3";

export const TOUR_STORAGE_KEY = "masjidos_onboarding_completed";

export const isTourActive = ref(false);
export const currentTourStep = ref(0);
export const isGuideBookOpen = ref(false);
export const activeGuideTab = ref("bab1");
export const showWelcomeDialog = ref(false);

export const tourSteps = [
  {
    id: "welcome",
    target: "welcome",
    stepNumber: 1,
    title: "Selamat Datang di MasjidOS",
    badge: "Langkah 1 dari 7",
    subtitle: "Ruang Kerja Digital Pengurus DKM",
    description:
      "Selamat datang di sistem manajemen operasional masjid terpadu. Tur interaktif singkat ini akan mengenalkan tombol dan fitur utama agar pencatatan kas, donasi, jadwal, hingga laporan jamaah dapat dikelola secara rapi, cepat, dan transparan.",
    tips: "Tur ini memakan waktu kurang dari 1 menit. Anda dapat mengulanginya kapan saja melalui tombol Bantuan.",
    icon: "Sparkles",
  },
  {
    id: "income-card",
    target: "income-card",
    stepNumber: 2,
    title: "Pencatatan Uang Masuk",
    badge: "Langkah 2 dari 7",
    subtitle: "Infaq, Sedekah & Penerimaan Kas",
    description:
      "Tombol hijau utama ini adalah gerbang untuk mencatat setiap rupiah kas yang masuk. Gunakan untuk Infaq Kotak Jum'at, Gerakan Sedekah Subuh, transfer bank donatur, zakat mal, hingga wakaf operasional. Saldo kas otomatis bertambah secara real-time.",
    tips: "Setiap transaksi masuk dapat langsung dicetak bukti setor atau kuitansinya.",
    icon: "ArrowDownLeft",
  },
  {
    id: "expense-card",
    target: "expense-card",
    stepNumber: 3,
    title: "Pencatatan Uang Keluar",
    badge: "Langkah 3 dari 7",
    subtitle: "Operasional, Tagihan & Belanja",
    description:
      "Tombol merah ini digunakan untuk mencatat seluruh pengeluaran kas masjid. Mulai dari pembayaran listrik & air, honor marbot/imam, konsumsi kajian, hingga belanja renovasi fisik masjid. Dilengkapi fitur unggah foto nota/kuitansi.",
    tips: "Selalu foto nota atau struk belanja langsung dari kamera HP agar pembukuan akuntabel.",
    icon: "ArrowUpRight",
  },
  {
    id: "quick-modules",
    target: "quick-modules",
    stepNumber: 4,
    title: "Menu Operasional Cepat",
    badge: "Langkah 4 dari 7",
    subtitle: "Akses Kilat 6 Modul Harian",
    description:
      "Akses kilat ke 6 modul harian masjid dalam 1 sentuhan: Donasi & ZIS (daftar donatur), Qurban (hewan & distribusi daging), Jadwal Imam & Khatib Jum'at, Pengumuman Siap Sebar WA, Agenda Kajian, dan Database Jamaah.",
    tips: "Semua modul dirancang responsive dan mudah dioperasikan langsung dari ponsel.",
    icon: "Layers",
  },
  {
    id: "summary-cards",
    target: "summary-cards",
    stepNumber: 5,
    title: "Kartu Ringkasan Data",
    badge: "Langkah 5 dari 7",
    subtitle: "Saldo Kas & Statistik Real-time",
    description:
      "Menampilkan ringkasan saldo kas aktif, total penerimaan, dan pengeluaran bulan berjalan. Di layar HP, kartu ini dirancang ergonomis dan bisa digeser ke samping kanan/kiri (geser layar 75vw) dengan sangat nyaman menggunakan jempol.",
    tips: "Geser kartu ke kanan dan kiri di smartphone untuk melihat rincian saldo dan transaksi.",
    icon: "CreditCard",
  },
  {
    id: "theme-toggle",
    target: "theme-toggle",
    stepNumber: 6,
    title: "Mode Siang & Malam Cerdas",
    badge: "Langkah 6 dari 7",
    subtitle: "Adaptif Waktu Sholat Otomatis",
    description:
      "Tombol tema pintar dengan mode Otomatis yang menyesuaikan waktu sholat Jakarta (Maghrib s/d Syuruq otomatis beralih gelap) agar mata pengurus tidak silau saat bertugas di masjid pada malam hari. Anda juga bisa beralih manual kapan saja.",
    tips: "Klik tombol tema untuk melihat status sholat Jakarta dan jam Maghrib hari ini.",
    icon: "Sunrise",
  },
  {
    id: "bottom-nav",
    target: "bottom-nav",
    stepNumber: 7,
    title: "Navigasi Bawah di Ponsel",
    badge: "Langkah 7 dari 7",
    subtitle: "Akses Cepat Satu Jempol",
    description:
      "Saat membuka aplikasi di ponsel pintar, bilah menu di bawah layar memberi akses instan ke Beranda, Kas Keuangan, Donasi, Qurban, dan menu lengkap lainnya tanpa perlu scroll ke atas. Di komputer desktop, Anda dapat memakai menu bilah samping.",
    tips: "Navigasi bawah selalu siap di posisi tetap untuk kenyamanan pengurus mobile.",
    icon: "Smartphone",
  },
];

export function useGuide() {
  const currentStep = computed(() => tourSteps[currentTourStep.value] || tourSteps[0]);
  const totalSteps = tourSteps.length;
  const isFirstStep = computed(() => currentTourStep.value === 0);
  const isLastStep = computed(() => currentTourStep.value === totalSteps - 1);

  const checkInitialOnboarding = () => {
    try {
      const completed = localStorage.getItem(TOUR_STORAGE_KEY);
      if (!completed) {
        showWelcomeDialog.value = true;
      }
    } catch (e) {
      // localStorage may fail in private mode
    }
  };

  const startTour = (forceNavigate = false) => {
    isGuideBookOpen.value = false;
    showWelcomeDialog.value = false;

    // Check if on dashboard
    const currentPath = window.location.pathname;
    const isDashboard = currentPath === "/dashboard" || currentPath === "/";

    if (!isDashboard || forceNavigate) {
      try {
        sessionStorage.setItem("masjidos_launch_tour", "true");
      } catch (e) {}
      if (typeof route === "function") {
        router.visit(route("dashboard"));
      } else {
        window.location.href = "/dashboard";
      }
      return;
    }

    currentTourStep.value = 0;
    isTourActive.value = true;
  };

  const nextTourStep = () => {
    if (currentTourStep.value < totalSteps - 1) {
      currentTourStep.value += 1;
    } else {
      finishTour();
    }
  };

  const prevTourStep = () => {
    if (currentTourStep.value > 0) {
      currentTourStep.value -= 1;
    }
  };

  const setTourStep = (index) => {
    if (index >= 0 && index < totalSteps) {
      currentTourStep.value = index;
    }
  };

  const skipTour = () => {
    isTourActive.value = false;
    currentTourStep.value = 0;
    try {
      localStorage.setItem(TOUR_STORAGE_KEY, "true");
    } catch (e) {}
  };

  const finishTour = () => {
    isTourActive.value = false;
    currentTourStep.value = 0;
    try {
      localStorage.setItem(TOUR_STORAGE_KEY, "true");
    } catch (e) {}
  };

  const dismissWelcomeDialog = () => {
    showWelcomeDialog.value = false;
    try {
      localStorage.setItem(TOUR_STORAGE_KEY, "true");
    } catch (e) {}
  };

  const openGuideBook = (tab = "bab1") => {
    isTourActive.value = false;
    showWelcomeDialog.value = false;
    activeGuideTab.value = tab;
    isGuideBookOpen.value = true;
  };

  const closeGuideBook = () => {
    isGuideBookOpen.value = false;
  };

  const startTourFromGuide = () => {
    isGuideBookOpen.value = false;
    startTour();
  };

  return {
    isTourActive,
    currentTourStep,
    isGuideBookOpen,
    activeGuideTab,
    showWelcomeDialog,
    tourSteps,
    currentStep,
    totalSteps,
    isFirstStep,
    isLastStep,
    checkInitialOnboarding,
    startTour,
    nextTourStep,
    prevTourStep,
    setTourStep,
    skipTour,
    finishTour,
    dismissWelcomeDialog,
    openGuideBook,
    closeGuideBook,
    startTourFromGuide,
  };
}
