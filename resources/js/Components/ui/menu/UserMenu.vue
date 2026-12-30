<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import { ChevronDown, LogOut, User2, Sun, Moon, Sunrise, BookOpen, Sparkles } from "lucide-vue-next";
import { useTheme } from "@/lib/theme";
import { useGuide } from "@/lib/guide";

const props = defineProps({
  user: {
    type: Object,
    default: () => ({}),
  },
});

const page = usePage();
const { theme, setTheme } = useTheme();
const { openGuideBook, startTour } = useGuide();

const open = ref(false);
const root = ref(null);

const roleLabels = {
  "super-admin": "Super Admin",
  admin: "Administrator",
  "ketua-dkm": "Ketua DKM",
  bendahara: "Bendahara",
  sekretaris: "Sekretaris",
  panitia: "Panitia Qurban",
  marbot: "Marbot",
  jamaah: "Jamaah",
  donatur: "Donatur",
  relawan: "Relawan",
};

const roleLabel = computed(() => {
  const slug = page.props.auth?.role_slugs?.[0] ?? props.user?.role;
  if (!slug) return "Pengurus";
  return roleLabels[String(slug).toLowerCase()] ?? String(slug);
});

const initials = computed(() => {
  const name = String(props.user?.name ?? "A").trim();
  return (name[0] ?? "A").toUpperCase();
});

const closeOnOutside = (event) => {
  if (!root.value?.contains(event.target)) {
    open.value = false;
  }
};

onMounted(() => window.addEventListener("click", closeOnOutside));
onBeforeUnmount(() => window.removeEventListener("click", closeOnOutside));
</script>

<template>
  <div ref="root" class="relative">
    <button
      type="button"
      class="flex items-center gap-2 sm:gap-3 rounded-2xl border border-white/70 bg-white/90 p-1 sm:px-3 sm:py-2 text-left shadow-sm shadow-slate-950/5 transition hover:border-emerald-200 hover:bg-white dark:border-slate-700/80 dark:bg-slate-800/90 dark:hover:border-slate-600 dark:hover:bg-slate-800"
      @click.stop="open = !open"
    >
      <div class="flex h-8 w-8 sm:h-9 sm:w-9 items-center justify-center rounded-xl bg-emerald-100 text-xs font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 shrink-0">
        {{ initials }}
      </div>
      <div class="hidden min-w-0 sm:block">
        <p class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ user?.name ?? "Pengguna" }}</p>
        <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ roleLabel }}</p>
      </div>
      <ChevronDown class="hidden sm:block h-4 w-4 text-slate-400" />
    </button>

    <Transition
      enter-active-class="transition duration-150 ease-out"
      enter-from-class="translate-y-1 opacity-0"
      enter-to-class="translate-y-0 opacity-100"
      leave-active-class="transition duration-100 ease-in"
      leave-from-class="translate-y-0 opacity-100"
      leave-to-class="translate-y-1 opacity-0"
    >
      <div
        v-if="open"
        class="absolute right-0 top-[calc(100%+0.75rem)] z-50 w-64 rounded-2xl border border-slate-200/90 bg-white/95 p-2 shadow-xl shadow-slate-950/10 backdrop-blur-xl dark:border-slate-700 dark:bg-slate-900/95 dark:shadow-slate-950/60"
      >
        <div class="rounded-xl bg-slate-50 px-3 py-3 dark:bg-slate-800/80">
          <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ user?.name ?? "Pengguna" }}</p>
          <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ user?.email ?? "Tidak ada email" }}</p>
        </div>

        <div class="mt-2 space-y-1">
          <Link
            :href="route('profile.edit')"
            class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-emerald-400"
            @click="open = false"
          >
            <User2 class="h-4 w-4" />
            Profil &amp; Akun
          </Link>
          <button
            type="button"
            class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-emerald-400"
            @click="open = false; openGuideBook()"
          >
            <BookOpen class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
            Buku Panduan DKM
          </button>
          <button
            type="button"
            class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-emerald-400"
            @click="open = false; startTour()"
          >
            <Sparkles class="h-4 w-4 text-amber-500" />
            Mulai Tur Panduan
          </button>
        </div>

        <!-- Theme options in user menu -->
        <div class="my-2 border-t border-slate-100 pt-2 px-1 dark:border-slate-800">
          <p class="px-2 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Pilihan Tema</p>
          <div class="mt-1.5 flex items-center gap-1 rounded-xl bg-slate-100/80 p-1 dark:bg-slate-800">
            <button
              type="button"
              @click="setTheme('auto')"
              class="flex flex-1 items-center justify-center gap-1 rounded-lg py-1.5 text-xs transition"
              :class="theme === 'auto' ? 'bg-white text-emerald-700 shadow-sm font-semibold dark:bg-slate-700 dark:text-emerald-300' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
              title="Otomatis (Maghrib - Syuruq)"
            >
              <Sunrise class="h-3 w-3" />
              <span>Otomatis</span>
            </button>
            <button
              type="button"
              @click="setTheme('light')"
              class="flex flex-1 items-center justify-center gap-1 rounded-lg py-1.5 text-xs transition"
              :class="theme === 'light' ? 'bg-white text-emerald-700 shadow-sm font-semibold dark:bg-slate-700 dark:text-emerald-300' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
              title="Terang"
            >
              <Sun class="h-3 w-3" />
              <span>Terang</span>
            </button>
            <button
              type="button"
              @click="setTheme('dark')"
              class="flex flex-1 items-center justify-center gap-1 rounded-lg py-1.5 text-xs transition"
              :class="theme === 'dark' ? 'bg-white text-emerald-700 shadow-sm font-semibold dark:bg-slate-700 dark:text-emerald-300' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
              title="Gelap"
            >
              <Moon class="h-3 w-3" />
              <span>Gelap</span>
            </button>
          </div>
        </div>

        <div class="border-t border-slate-100 pt-1 dark:border-slate-800">
          <Link
            :href="route('logout')"
            method="post"
            as="button"
            class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm text-rose-600 transition hover:bg-rose-50 dark:hover:bg-rose-950/40"
            @click="open = false"
          >
            <LogOut class="h-4 w-4" />
            Keluar
          </Link>
        </div>
      </div>
    </Transition>
  </div>
</template>
