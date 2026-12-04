<script setup>
import { ref, onMounted, onBeforeUnmount } from "vue";
import { Sun, Moon, Sunrise, Check, Clock, Sparkles } from "lucide-vue-next";
import { useTheme } from "@/lib/theme";

const props = defineProps({
  compact: { type: Boolean, default: false },
});

const {
  theme,
  effectiveTheme,
  isNightMode,
  prayerTimes,
  currentJakartaTime,
  prayerStatusText,
  setTheme,
} = useTheme();

const open = ref(false);
const containerRef = ref(null);

const toggleDropdown = () => {
  open.value = !open.value;
};

const selectTheme = (mode) => {
  setTheme(mode);
  open.value = false;
};

const handleOutsideClick = (e) => {
  if (containerRef.value && !containerRef.value.contains(e.target)) {
    open.value = false;
  }
};

const handleKeyDown = (e) => {
  if (e.key === "Escape" && open.value) {
    open.value = false;
  }
};

onMounted(() => {
  window.addEventListener("click", handleOutsideClick);
  window.addEventListener("keydown", handleKeyDown);
});

onBeforeUnmount(() => {
  window.removeEventListener("click", handleOutsideClick);
  window.removeEventListener("keydown", handleKeyDown);
});
</script>

<template>
  <div ref="containerRef" class="relative inline-block text-left">
    <!-- Backdrop Scrim for mobile -->
    <div
      v-if="open"
      class="fixed inset-0 z-40 bg-black/50 backdrop-blur-xs sm:hidden"
      @click="open = false"
    />

    <!-- Trigger Button -->
    <button
      type="button"
      @click="toggleDropdown"
      class="group relative flex h-10 w-10 items-center justify-center rounded-2xl border border-slate-200/90 bg-white/90 text-slate-600 shadow-sm transition-all duration-200 hover:border-emerald-300 hover:bg-emerald-50/60 hover:text-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 active:scale-95 dark:border-slate-700/80 dark:bg-slate-800/90 dark:text-slate-200 dark:hover:border-emerald-500/50 dark:hover:bg-slate-700/80 dark:hover:text-emerald-400"
      :title="`Tema: ${theme === 'auto' ? 'Otomatis' : theme === 'dark' ? 'Gelap' : 'Terang'} (${effectiveTheme === 'dark' ? 'Mode Malam' : 'Mode Siang'})`"
      :aria-expanded="open"
      aria-haspopup="true"
    >
      <!-- Sun icon for light mode -->
      <Sun
        v-if="effectiveTheme === 'light'"
        class="h-4.5 w-4.5 transition-transform duration-300 group-hover:rotate-45 text-amber-500"
      />

      <!-- Moon icon for dark mode -->
      <Moon
        v-else
        class="h-4.5 w-4.5 transition-transform duration-300 group-hover:-rotate-12 text-emerald-400"
      />

      <!-- Elegant dot indicator for 'auto' mode -->
      <span
        v-if="theme === 'auto'"
        class="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-emerald-500 shadow-sm ring-1 ring-white dark:ring-slate-900"
      />
    </button>

    <!-- Dropdown Menu -->
    <Transition
      enter-active-class="transition duration-150 ease-out"
      enter-from-class="transform opacity-0 scale-95 translate-y-1"
      enter-to-class="transform opacity-100 scale-100 translate-y-0"
      leave-active-class="transition duration-100 ease-in"
      leave-from-class="transform opacity-100 scale-100 translate-y-0"
      leave-to-class="transform opacity-0 scale-95 translate-y-1"
    >
      <div
        v-if="open"
        class="absolute right-0 top-[calc(100%+0.5rem)] z-50 w-72 max-w-[calc(100vw-2rem)] origin-top-right rounded-2xl border border-slate-200/90 bg-white/95 p-2 shadow-2xl shadow-emerald-950/15 backdrop-blur-xl focus:outline-none dark:border-slate-700 dark:bg-slate-900/95 dark:shadow-slate-950/60"
        role="menu"
      >
        <!-- Header -->
        <div class="border-b border-slate-100 px-3 py-2 dark:border-slate-800">
          <div class="flex items-center justify-between">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Pengaturan Tema
            </p>
            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-medium text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
              <Clock class="h-3 w-3" />
              {{ currentJakartaTime }} WIB
            </span>
          </div>
        </div>

        <!-- Options -->
        <div class="space-y-1 py-1.5" role="none">
          <!-- 1. AUTO: Maghrib - Syuruq -->
          <button
            type="button"
            role="menuitem"
            @click="selectTheme('auto')"
            class="flex w-full items-start gap-3 rounded-xl px-3 py-2.5 text-left text-sm transition-all duration-150"
            :class="[
              theme === 'auto'
                ? 'bg-emerald-50/90 text-emerald-900 font-medium dark:bg-emerald-950/40 dark:text-emerald-200'
                : 'text-slate-700 hover:bg-slate-100/70 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white',
            ]"
          >
            <div
              class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border transition-colors"
              :class="[
                theme === 'auto'
                  ? 'border-emerald-300 bg-emerald-500 text-white shadow-sm dark:border-emerald-600'
                  : 'border-slate-200 bg-slate-50 text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400',
              ]"
            >
              <Sunrise class="h-4 w-4" />
            </div>
            <div class="min-w-0 flex-1">
              <div class="flex items-center justify-between gap-1.5">
                <span class="text-xs font-semibold text-slate-800 dark:text-slate-100">Otomatis (Jadwal Sholat)</span>
                <span class="shrink-0 rounded bg-emerald-100 px-1.5 py-0.5 text-[9px] font-semibold text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300">
                  Default
                </span>
              </div>
              <p class="mt-0.5 text-[11px] leading-snug" :class="theme === 'auto' ? 'text-emerald-700 dark:text-emerald-300' : 'text-slate-500 dark:text-slate-400'">
                Gelap dari Maghrib hingga Syuruq (WIB)
              </p>
            </div>
            <Check v-if="theme === 'auto'" class="mt-1 h-4 w-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
          </button>

          <!-- 2. DARK -->
          <button
            type="button"
            role="menuitem"
            @click="selectTheme('dark')"
            class="flex w-full items-start gap-3 rounded-xl px-3 py-2 text-left text-sm transition-all duration-150"
            :class="[
              theme === 'dark'
                ? 'bg-emerald-50/90 text-emerald-900 font-medium dark:bg-emerald-950/40 dark:text-emerald-200'
                : 'text-slate-700 hover:bg-slate-100/70 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white',
            ]"
          >
            <div
              class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border transition-colors"
              :class="[
                theme === 'dark'
                  ? 'border-emerald-300 bg-emerald-500 text-white shadow-sm dark:border-emerald-600'
                  : 'border-slate-200 bg-slate-50 text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400',
              ]"
            >
              <Moon class="h-4 w-4" />
            </div>
            <div class="min-w-0 flex-1">
              <span class="text-xs font-semibold text-slate-800 dark:text-slate-100">Mode Gelap</span>
              <p class="text-[11px] text-slate-500 dark:text-slate-400">Selalu gunakan tema gelap bernuansa malam</p>
            </div>
            <Check v-if="theme === 'dark'" class="mt-1 h-4 w-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
          </button>

          <!-- 3. LIGHT -->
          <button
            type="button"
            role="menuitem"
            @click="selectTheme('light')"
            class="flex w-full items-start gap-3 rounded-xl px-3 py-2 text-left text-sm transition-all duration-150"
            :class="[
              theme === 'light'
                ? 'bg-emerald-50/90 text-emerald-900 font-medium dark:bg-emerald-950/40 dark:text-emerald-200'
                : 'text-slate-700 hover:bg-slate-100/70 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white',
            ]"
          >
            <div
              class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border transition-colors"
              :class="[
                theme === 'light'
                  ? 'border-emerald-300 bg-emerald-500 text-white shadow-sm dark:border-emerald-600'
                  : 'border-slate-200 bg-slate-50 text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400',
              ]"
            >
              <Sun class="h-4 w-4" />
            </div>
            <div class="min-w-0 flex-1">
              <span class="text-xs font-semibold text-slate-800 dark:text-slate-100">Mode Terang</span>
              <p class="text-[11px] text-slate-500 dark:text-slate-400">Selalu gunakan tema terang bernuansa bersih</p>
            </div>
            <Check v-if="theme === 'light'" class="mt-1 h-4 w-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
          </button>
        </div>

        <!-- Status Card / Prayer Times Info -->
        <div class="mt-1 rounded-xl border border-slate-100 bg-slate-50/80 p-2.5 text-xs dark:border-slate-800 dark:bg-slate-800/60">
          <div class="flex items-center gap-1.5 font-medium text-slate-800 dark:text-slate-200">
            <Sparkles class="h-3.5 w-3.5 text-emerald-500" />
            <span class="truncate">{{ prayerStatusText }}</span>
          </div>
          <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
            <span>Maghrib: <strong class="text-slate-700 dark:text-slate-200">{{ prayerTimes.maghrib }}</strong></span>
            <span>Syuruq: <strong class="text-slate-700 dark:text-slate-200">{{ prayerTimes.terbit || prayerTimes.syuruq }}</strong></span>
          </div>
        </div>
      </div>
    </Transition>
  </div>
</template>
