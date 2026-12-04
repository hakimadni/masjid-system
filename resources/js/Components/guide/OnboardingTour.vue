<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick } from "vue";
import {
  Sparkles,
  ArrowDownLeft,
  ArrowUpRight,
  Layers,
  CreditCard,
  Sunrise,
  Smartphone,
  ChevronLeft,
  ChevronRight,
  ChevronUp,
  ChevronDown,
  X,
  Check,
  BookOpen,
  HelpCircle,
  Lightbulb,
} from "lucide-vue-next";
import { useGuide } from "@/lib/guide";

const {
  isTourActive,
  currentTourStep,
  tourSteps,
  currentStep,
  totalSteps,
  isFirstStep,
  isLastStep,
  showWelcomeDialog,
  startTour,
  nextTourStep,
  prevTourStep,
  setTourStep,
  skipTour,
  finishTour,
  dismissWelcomeDialog,
  openGuideBook,
} = useGuide();

// Icon map for dynamic components
const iconMap = {
  Sparkles,
  ArrowDownLeft,
  ArrowUpRight,
  Layers,
  CreditCard,
  Sunrise,
  Smartphone,
};

const currentIcon = computed(() => iconMap[currentStep.value.icon] || Sparkles);

// Target bounding rect and tooltip positioning
const targetRect = ref({ top: 0, left: 0, width: 0, height: 0, bottom: 0, right: 0 });
const hasTargetElement = ref(false);
const tooltipPos = ref({ top: 0, left: 0, width: 380, placement: "bottom", arrowX: 30 });

const spotlightStyle = computed(() => {
  if (!hasTargetElement.value) {
    return { display: "none" };
  }
  const pad = 8;
  return {
    top: `${Math.max(0, targetRect.value.top - pad)}px`,
    left: `${Math.max(0, targetRect.value.left - pad)}px`,
    width: `${targetRect.value.width + pad * 2}px`,
    height: `${targetRect.value.height + pad * 2}px`,
    boxShadow: "0 0 0 9999px rgba(15, 23, 42, 0.72), 0 0 25px rgba(16, 185, 129, 0.45)",
    border: "2px solid rgba(52, 211, 153, 0.9)",
  };
});

const isElementVisible = (element) => {
  if (!element) return false;
  const style = window.getComputedStyle(element);
  if (style.display === "none" || style.visibility === "hidden" || style.opacity === "0") return false;
  const r = element.getBoundingClientRect();
  return r.width > 0 && r.height > 0;
};

const measureTarget = () => {
  if (!isTourActive.value) return;

  const targetKey = currentStep.value.target;
  if (!targetKey || targetKey === "welcome") {
    hasTargetElement.value = false;
    return;
  }

  let el = document.querySelector(`[data-tour="${targetKey}"]`);

  // Fallback for bottom-nav if on desktop (MobileBottomNav has md:hidden)
  if (targetKey === "bottom-nav" && !isElementVisible(el)) {
    el = document.querySelector("aside nav") || document.querySelector("aside");
  }

  if (el) {
    hasTargetElement.value = true;
    const r = el.getBoundingClientRect();
    targetRect.value = {
      top: r.top,
      left: r.left,
      width: r.width,
      height: r.height,
      bottom: r.bottom,
      right: r.right,
    };
    computeTooltipPosition();
  } else {
    hasTargetElement.value = false;
  }
};

const computeTooltipPosition = () => {
  const isMobile = window.innerWidth < 640;
  const pad = 16;
  const tooltipW = isMobile ? window.innerWidth - pad * 2 : 400;
  const estimatedH = 260;

  const r = targetRect.value;
  const spaceBelow = window.innerHeight - r.bottom;
  const spaceAbove = r.top;

  let placement = "bottom";
  let top = 0;

  if (spaceBelow >= estimatedH + 20) {
    placement = "bottom";
    top = r.bottom + 14;
  } else if (spaceAbove >= estimatedH + 20) {
    placement = "top";
    top = Math.max(pad, r.top - estimatedH - 14);
  } else {
    // If tight space, choose side with more room
    if (spaceBelow >= spaceAbove) {
      placement = "bottom";
      top = Math.min(window.innerHeight - estimatedH - pad, r.bottom + 14);
    } else {
      placement = "top";
      top = Math.max(pad, r.top - estimatedH - 14);
    }
  }

  // Horizontal position
  let left = isMobile
    ? pad
    : Math.max(pad, Math.min(r.left + r.width / 2 - tooltipW / 2, window.innerWidth - tooltipW - pad));

  // Pointer arrow X inside the tooltip card
  const targetCenterX = r.left + r.width / 2;
  const arrowX = Math.max(24, Math.min(targetCenterX - left, tooltipW - 24));

  tooltipPos.value = { top, left, width: tooltipW, placement, arrowX };
};

const scrollToTarget = async () => {
  const targetKey = currentStep.value.target;
  if (!targetKey || targetKey === "welcome") {
    hasTargetElement.value = false;
    return;
  }

  await nextTick();
  let el = document.querySelector(`[data-tour="${targetKey}"]`);
  if (targetKey === "bottom-nav" && !isElementVisible(el)) {
    el = document.querySelector("aside nav") || document.querySelector("aside");
  }

  if (el) {
    el.scrollIntoView({ behavior: "smooth", block: "center" });
    setTimeout(measureTarget, 80);
    setTimeout(measureTarget, 250);
    setTimeout(measureTarget, 450);
  } else {
    hasTargetElement.value = false;
  }
};

watch(
  () => currentTourStep.value,
  () => {
    if (isTourActive.value) {
      scrollToTarget();
    }
  }
);

watch(
  () => isTourActive.value,
  (active) => {
    if (active) {
      scrollToTarget();
    }
  }
);

const handleKeyDown = (e) => {
  if (showWelcomeDialog.value && e.key === "Escape") {
    dismissWelcomeDialog();
  }
  if (!isTourActive.value) return;

  if (e.key === "Escape") {
    skipTour();
  } else if (e.key === "ArrowRight") {
    nextTourStep();
  } else if (e.key === "ArrowLeft") {
    prevTourStep();
  }
};

const handleScrollOrResize = () => {
  if (isTourActive.value) {
    measureTarget();
  }
};

onMounted(() => {
  window.addEventListener("keydown", handleKeyDown);
  window.addEventListener("resize", handleScrollOrResize);
  window.addEventListener("scroll", handleScrollOrResize, { passive: true });

  // Check if tour should auto-start from navigation or if first time
  try {
    if (sessionStorage.getItem("masjidos_launch_tour") === "true") {
      sessionStorage.removeItem("masjidos_launch_tour");
      startTour();
    } else {
      const currentPath = window.location.pathname;
      if (currentPath === "/dashboard" || currentPath === "/") {
        // If not completed, show welcome prompt
        const completed = localStorage.getItem("masjidos_onboarding_completed");
        if (!completed) {
          showWelcomeDialog.value = true;
        }
      }
    }
  } catch (e) {}
});

onBeforeUnmount(() => {
  window.removeEventListener("keydown", handleKeyDown);
  window.removeEventListener("resize", handleScrollOrResize);
  window.removeEventListener("scroll", handleScrollOrResize);
});
</script>

<template>
  <Teleport to="body">
    <!-- 1. POPUP SAMBUTAN PERTAMA KALI (Welcome Dialog) -->
    <Transition
      enter-active-class="transition-opacity duration-300 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition-opacity duration-200 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="showWelcomeDialog && !isTourActive"
        class="fixed inset-0 z-[120] flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-sm"
      >
        <div
          class="relative w-full max-w-md overflow-hidden rounded-[2rem] border border-emerald-500/30 bg-white/95 p-6 shadow-2xl shadow-emerald-950/20 backdrop-blur-xl dark:border-emerald-500/30 dark:bg-slate-900/95 sm:p-7"
        >
          <!-- Top Accent Light -->
          <div class="pointer-events-none absolute -top-24 left-1/2 h-48 w-48 -translate-x-1/2 rounded-full bg-emerald-500/20 blur-3xl"></div>

          <div class="relative">
            <!-- Icon Badge -->
            <div class="flex items-center justify-between">
              <div
                class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-700 text-white shadow-lg shadow-emerald-600/30 ring-4 ring-emerald-500/20"
              >
                <Sparkles class="h-7 w-7 animate-pulse text-white" />
              </div>
              <button
                type="button"
                @click="dismissWelcomeDialog"
                class="rounded-xl p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200 transition"
                aria-label="Tutup"
              >
                <X class="h-5 w-5" />
              </button>
            </div>

            <!-- Header Content -->
            <div class="mt-4">
              <span
                class="inline-block rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-300"
              >
                Panduan Pengurus Masjid
              </span>
              <h2 class="mt-2 text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-2xl">
                Ahlan wa Sahlan di MasjidOS
              </h2>
              <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                Ruang kerja digital operasional masjid Anda telah siap. Kami menyediakan tur panduan singkat langsung di layar untuk mengenalkan fungsi tombol dan pencatatan penting.
              </p>
            </div>

            <!-- Features Highlights -->
            <div class="mt-4 space-y-2.5 rounded-2xl border border-slate-200/70 bg-slate-50/80 p-3.5 dark:border-slate-800 dark:bg-slate-800/60">
              <div class="flex items-start gap-2.5 text-xs text-slate-700 dark:text-slate-300">
                <div class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white">
                  <Check class="h-2.5 w-2.5 stroke-[3]" />
                </div>
                <span>Pointer spotlight langsung menunjuk ke tombol aksi di layar Anda</span>
              </div>
              <div class="flex items-start gap-2.5 text-xs text-slate-700 dark:text-slate-300">
                <div class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white">
                  <Check class="h-2.5 w-2.5 stroke-[3]" />
                </div>
                <span>Buku Panduan pengurus lengkap (Kas, Donasi, Jadwal, Qurban)</span>
              </div>
              <div class="flex items-start gap-2.5 text-xs text-slate-700 dark:text-slate-300">
                <div class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white">
                  <Check class="h-2.5 w-2.5 stroke-[3]" />
                </div>
                <span>Waktu tur hanya sekitar 1 menit (7 langkah interaktif)</span>
              </div>
            </div>

            <!-- Action Buttons -->
            <div class="mt-6 flex flex-col gap-2.5 sm:flex-row-reverse">
              <button
                type="button"
                @click="startTour()"
                class="flex flex-1 items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-600/25 transition hover:from-emerald-700 hover:to-teal-700 active:scale-[0.98]"
              >
                <span>Mulai Tur Panduan</span>
                <ChevronRight class="h-4 w-4" />
              </button>
              <button
                type="button"
                @click="openGuideBook()"
                class="flex items-center justify-center gap-2 rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
              >
                <BookOpen class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                <span>Buku Panduan</span>
              </button>
            </div>

            <button
              type="button"
              @click="dismissWelcomeDialog"
              class="mt-3 w-full text-center text-xs text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition"
            >
              Nanti saja, saya sudah paham
            </button>
          </div>
        </div>
      </div>
    </Transition>

    <!-- 2. ACTIVE ONBOARDING TOUR (Spotlight + Tooltip Pointer) -->
    <template v-if="isTourActive">
      <!-- Click-shield overlay to prevent clicking background controls during tour -->
      <div
        class="fixed inset-0 z-[95] bg-transparent"
        @click.prevent.stop
      ></div>

      <!-- Spotlight Cutout Box (with 9999px box shadow mask and glowing ring) -->
      <div
        v-if="hasTargetElement && currentStep.target !== 'welcome'"
        class="fixed pointer-events-none transition-all duration-300 ease-out z-[100] rounded-2xl sm:rounded-3xl"
        :style="spotlightStyle"
      >
        <!-- Top Right Pulsing Step Badge on target element -->
        <span class="absolute -top-3 -right-3 flex h-7 w-7">
          <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
          <span
            class="relative inline-flex rounded-full h-7 w-7 bg-emerald-500 text-white font-bold text-xs items-center justify-center shadow-lg shadow-emerald-500/50 ring-2 ring-white"
          >
            {{ currentTourStep + 1 }}
          </span>
        </span>
      </div>

      <!-- Full backdrop when on Step 1 (Welcome Modal) or if target element is not found -->
      <div
        v-if="!hasTargetElement || currentStep.target === 'welcome'"
        class="fixed inset-0 z-[100] bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4 transition-all duration-300"
      >
        <div
          class="relative w-full max-w-lg overflow-hidden rounded-[2rem] border border-emerald-500/40 bg-white/95 p-6 shadow-2xl shadow-emerald-950/30 backdrop-blur-xl dark:border-emerald-500/40 dark:bg-slate-900/95 sm:p-8"
        >
          <!-- Progres bar -->
          <div class="mb-4 flex items-center justify-between">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-300">
              <Sparkles class="h-3.5 w-3.5" />
              {{ currentStep.badge }}
            </span>
            <button
              type="button"
              @click="skipTour"
              class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200 transition"
              title="Lewati Tur"
            >
              <X class="h-5 w-5" />
            </button>
          </div>

          <div class="flex items-center gap-4">
            <div
              class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-700 text-white shadow-lg shadow-emerald-600/30"
            >
              <Sparkles class="h-7 w-7 text-white" />
            </div>
            <div>
              <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                {{ currentStep.subtitle }}
              </p>
              <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-2xl">
                {{ currentStep.title }}
              </h2>
            </div>
          </div>

          <p class="mt-4 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
            {{ currentStep.description }}
          </p>

          <div class="mt-4 flex items-start gap-2.5 rounded-2xl border border-emerald-200/60 bg-emerald-50/70 p-3.5 text-xs text-emerald-900 dark:border-emerald-900/40 dark:bg-emerald-950/40 dark:text-emerald-200">
            <Lightbulb class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400 mt-0.5" />
            <span>{{ currentStep.tips }}</span>
          </div>

          <!-- Progres dots -->
          <div class="mt-6 flex items-center justify-between border-t border-slate-200/70 pt-4 dark:border-slate-800">
            <div class="flex items-center gap-1.5">
              <button
                v-for="(st, idx) in tourSteps"
                :key="st.id"
                type="button"
                @click="setTourStep(idx)"
                class="h-2 rounded-full transition-all"
                :class="idx === currentTourStep ? 'w-6 bg-emerald-600' : 'w-2 bg-slate-300 dark:bg-slate-700 hover:bg-slate-400'"
                :title="st.title"
              />
            </div>

            <div class="flex items-center gap-2">
              <button
                type="button"
                @click="skipTour"
                class="rounded-xl px-3 py-2 text-xs font-semibold text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 transition"
              >
                Lewati
              </button>
              <button
                type="button"
                @click="nextTourStep"
                class="flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-md shadow-emerald-600/30 hover:bg-emerald-700 active:scale-95 transition"
              >
                <span>Mulai Pointer</span>
                <ChevronRight class="h-3.5 w-3.5" />
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- 3. INTERACTIVE POINTER TOOLTIP (when target element is highlighted) -->
      <div
        v-else
        class="fixed z-[105] transition-all duration-300 ease-out"
        :style="{
          top: `${tooltipPos.top}px`,
          left: `${tooltipPos.left}px`,
          width: `${tooltipPos.width}px`,
        }"
      >
        <!-- Pointer Arrow pointing to target -->
        <!-- Placement: Bottom (arrow points UP) -->
        <div
          v-if="tooltipPos.placement === 'bottom'"
          class="absolute -top-3 flex flex-col items-center pointer-events-none"
          :style="{ left: `${tooltipPos.arrowX - 8}px` }"
        >
          <!-- Pulsing dot pointer on target border -->
          <span class="flex h-3 w-3 -mb-1 relative">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500"></span>
          </span>
          <div class="h-0 w-0 border-x-8 border-x-transparent border-b-8 border-b-white dark:border-b-slate-900 drop-shadow-md"></div>
        </div>

        <!-- Placement: Top (arrow points DOWN) -->
        <div
          v-if="tooltipPos.placement === 'top'"
          class="absolute -bottom-3 flex flex-col items-center pointer-events-none"
          :style="{ left: `${tooltipPos.arrowX - 8}px` }"
        >
          <div class="h-0 w-0 border-x-8 border-x-transparent border-t-8 border-t-white dark:border-t-slate-900 drop-shadow-md"></div>
          <span class="flex h-3 w-3 -mt-1 relative">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500"></span>
          </span>
        </div>

        <!-- Tooltip Card Body -->
        <div
          class="relative overflow-hidden rounded-3xl border border-emerald-500/40 bg-white/95 p-5 shadow-2xl shadow-emerald-950/20 backdrop-blur-xl dark:border-emerald-500/40 dark:bg-slate-900/95 text-slate-800 dark:text-slate-100"
        >
          <!-- Header: Badge & Close -->
          <div class="flex items-center justify-between gap-2">
            <span
              class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800 dark:bg-emerald-950/90 dark:text-emerald-300"
            >
              <Sparkles class="h-3 w-3" />
              {{ currentStep.badge }}
            </span>
            <button
              type="button"
              @click="skipTour"
              class="rounded-xl p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200 transition"
              title="Lewati Tur"
            >
              <X class="h-4 w-4" />
            </button>
          </div>

          <!-- Title & Icon -->
          <div class="mt-3 flex items-center gap-3">
            <div
              class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-700 text-white shadow-md shadow-emerald-600/30"
            >
              <component :is="currentIcon" class="h-5 w-5" />
            </div>
            <div class="min-w-0 flex-1">
              <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 truncate">
                {{ currentStep.subtitle }}
              </p>
              <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 tracking-tight truncate">
                {{ currentStep.title }}
              </h3>
            </div>
          </div>

          <!-- Description -->
          <p class="mt-2.5 text-xs sm:text-sm leading-relaxed text-slate-600 dark:text-slate-300">
            {{ currentStep.description }}
          </p>

          <!-- Tips Pengurus -->
          <div
            class="mt-3 flex items-start gap-2 rounded-xl border border-emerald-200/50 bg-emerald-50/60 p-2.5 text-[11px] text-emerald-900 dark:border-emerald-900/40 dark:bg-emerald-950/40 dark:text-emerald-200"
          >
            <Lightbulb class="h-3.5 w-3.5 shrink-0 text-emerald-600 dark:text-emerald-400 mt-0.5" />
            <span class="leading-snug">{{ currentStep.tips }}</span>
          </div>

          <!-- Footer Navigation -->
          <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 dark:border-slate-800">
            <!-- Progres Dots -->
            <div class="flex items-center gap-1">
              <button
                v-for="(st, idx) in tourSteps"
                :key="st.id"
                type="button"
                @click="setTourStep(idx)"
                class="h-1.5 rounded-full transition-all"
                :class="idx === currentTourStep ? 'w-5 bg-emerald-600' : 'w-1.5 bg-slate-300 dark:bg-slate-700 hover:bg-slate-400'"
                :title="st.title"
              />
            </div>

            <!-- Buttons -->
            <div class="flex items-center gap-2">
              <button
                v-if="!isFirstStep"
                type="button"
                @click="prevTourStep"
                class="flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 transition"
              >
                <ChevronLeft class="h-3.5 w-3.5" />
                <span>Sebelumnya</span>
              </button>

              <button
                type="button"
                @click="isLastStep ? finishTour() : nextTourStep()"
                class="flex items-center gap-1 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-md shadow-emerald-600/25 hover:from-emerald-700 hover:to-teal-700 active:scale-95 transition"
              >
                <span>{{ isLastStep ? "Selesai" : "Lanjut" }}</span>
                <component :is="isLastStep ? Check : ChevronRight" class="h-3.5 w-3.5" />
              </button>
            </div>
          </div>
        </div>
      </div>
    </template>
  </Teleport>
</template>
