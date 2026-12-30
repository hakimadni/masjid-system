<script setup>
import { ref, computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import ApplicationLogo from '@/Components/ApplicationLogo.vue'
import ThemeToggle from '@/Components/ui/ThemeToggle.vue'
import { Menu, X, Monitor, LogIn } from 'lucide-vue-next'

const props = defineProps({
  mosque: { type: Object, default: null },
  settings: { type: Object, default: () => ({}) },
})

const page = usePage()
const mobileMenuOpen = ref(false)
const currentPath = computed(() => (page.url || '').split('?')[0])

const navItems = computed(() => {
  const s = props.settings || {}
  const items = [
    { label: 'Beranda', href: '/portal', show: true },
    { label: 'Jadwal Shalat', href: '/jadwal', show: s.show_prayer_schedule !== false },
    { label: 'Kajian', href: '/kajian', show: s.show_events !== false },
    { label: 'Pengumuman', href: '/pengumuman', show: s.show_announcements !== false },
    { label: 'Donasi', href: '/donasi', show: s.show_donation_page !== false },
    { label: 'Laporan Kas', href: '/laporan-keuangan', show: s.show_public_report !== false },
    { label: 'Profil', href: '/profil', show: true },
    { label: 'Kontak', href: '/kontak', show: s.show_contact !== false },
  ]
  return items.filter((item) => item.show)
})

const isActive = (href) => {
  if (href === '/portal') return currentPath.value === '/portal'
  return currentPath.value.startsWith(href)
}
</script>

<template>
  <div class="min-h-screen flex flex-col bg-[#FAF8F5] text-stone-900 dark:bg-[#0F1419] dark:text-stone-100 font-sans selection:bg-emerald-600 selection:text-white transition-colors">
    <!-- Sticky Header -->
    <header class="sticky top-0 z-50 border-b border-stone-200/90 bg-white/95 backdrop-blur-sm dark:border-slate-800 dark:bg-[#171E26]/95">
      <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
        <Link href="/portal" class="flex min-w-0 items-center gap-3 group">
          <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white transition-colors group-hover:bg-emerald-700">
            <ApplicationLogo class="h-6 w-6 text-white" />
          </div>
          <div class="min-w-0">
            <p class="truncate text-sm font-bold leading-tight text-stone-900 dark:text-stone-100">
              {{ mosque?.name || 'MasjidOS' }}
            </p>
            <p class="truncate text-xs text-stone-500 dark:text-stone-400">
              {{ mosque?.address || 'Portal Informasi Jamaah' }}
            </p>
          </div>
        </Link>

        <!-- Desktop Navigation -->
        <nav class="hidden lg:flex items-center gap-1" aria-label="Navigasi Portal">
          <Link
            v-for="item in navItems"
            :key="item.href"
            :href="item.href"
            class="rounded-xl px-3 py-2 text-sm font-medium transition-colors"
            :class="
              isActive(item.href)
                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400'
                : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900 dark:text-stone-300 dark:hover:bg-slate-800 dark:hover:text-stone-100'
            "
          >
            {{ item.label }}
          </Link>
        </nav>

        <!-- Actions -->
        <div class="flex shrink-0 items-center gap-2">
          <ThemeToggle />

          <Link
            href="/jadwal-shalat"
            class="hidden sm:inline-flex items-center gap-1.5 rounded-xl border border-stone-200/90 bg-white px-3 py-2 text-xs font-semibold text-stone-700 hover:border-emerald-300 hover:bg-emerald-50/50 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-800 dark:text-stone-200 dark:hover:border-emerald-700 dark:hover:text-emerald-400 transition-colors"
            title="Buka tampilan layar TV masjid"
          >
            <Monitor class="h-3.5 w-3.5" />
            <span>Layar TV</span>
          </Link>

          <Link
            href="/login"
            class="hidden sm:inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 transition-colors"
          >
            <LogIn class="h-3.5 w-3.5" />
            <span>Pengurus</span>
          </Link>

          <button
            type="button"
            class="inline-flex lg:hidden items-center justify-center rounded-xl border border-stone-200/90 bg-white p-2 text-stone-700 hover:bg-stone-100 dark:border-slate-700 dark:bg-slate-800 dark:text-stone-200 dark:hover:bg-slate-700 transition-colors"
            :aria-label="mobileMenuOpen ? 'Tutup menu' : 'Buka menu'"
            @click="mobileMenuOpen = !mobileMenuOpen"
          >
            <X v-if="mobileMenuOpen" class="h-5 w-5" />
            <Menu v-else class="h-5 w-5" />
          </button>
        </div>
      </div>

      <!-- Mobile Navigation Drawer -->
      <div
        v-if="mobileMenuOpen"
        class="lg:hidden border-t border-stone-200/90 bg-white px-4 py-3 dark:border-slate-800 dark:bg-[#171E26]"
      >
        <nav class="space-y-1" aria-label="Navigasi Portal Mobile">
          <Link
            v-for="item in navItems"
            :key="item.href"
            :href="item.href"
            class="block rounded-xl px-3.5 py-2.5 text-sm font-medium transition-colors"
            :class="
              isActive(item.href)
                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400'
                : 'text-stone-700 hover:bg-stone-100 dark:text-stone-300 dark:hover:bg-slate-800'
            "
            @click="mobileMenuOpen = false"
          >
            {{ item.label }}
          </Link>
        </nav>

        <div class="mt-3 grid grid-cols-2 gap-2 border-t border-stone-200/90 pt-3 dark:border-slate-800">
          <Link
            href="/jadwal-shalat"
            class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-stone-200/90 bg-stone-50 px-3 py-2 text-xs font-semibold text-stone-700 dark:border-slate-700 dark:bg-slate-800 dark:text-stone-200"
            @click="mobileMenuOpen = false"
          >
            <Monitor class="h-3.5 w-3.5" />
            <span>Layar TV</span>
          </Link>
          <Link
            href="/login"
            class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
            @click="mobileMenuOpen = false"
          >
            <LogIn class="h-3.5 w-3.5" />
            <span>Masuk Pengurus</span>
          </Link>
        </div>
      </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1">
      <slot />
    </main>

    <!-- Calm Minimalist Footer -->
    <footer class="mt-16 border-t border-stone-200/90 bg-white dark:border-slate-800 dark:bg-[#171E26]">
      <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
          <div class="flex items-center gap-3">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white">
              <ApplicationLogo class="h-5 w-5 text-white" />
            </div>
            <div>
              <p class="text-sm font-bold text-stone-900 dark:text-stone-100">{{ mosque?.name || 'MasjidOS' }}</p>
              <p class="text-xs text-stone-500 dark:text-stone-400">Amanah, transparan, dan mudah diakses jamaah.</p>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-medium text-stone-600 dark:text-stone-400">
            <Link href="/jadwal" class="hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors">Jadwal Shalat</Link>
            <Link href="/donasi" class="hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors">Donasi</Link>
            <Link href="/laporan-keuangan" class="hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors">Laporan Kas</Link>
            <Link href="/kontak" class="hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors">Kontak</Link>
            <Link href="/login" class="hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors">Masuk Pengurus</Link>
          </div>
        </div>

        <div class="mt-6 flex flex-col gap-2 border-t border-stone-200/70 pt-5 text-xs text-stone-500 dark:border-slate-800 dark:text-stone-400 sm:flex-row sm:items-center sm:justify-between">
          <p>&copy; {{ new Date().getFullYear() }} {{ mosque?.name || 'MasjidOS' }}. Hak cipta dilindungi.</p>
          <p>Ditenagai oleh <span class="font-semibold text-emerald-700 dark:text-emerald-400">MasjidOS</span></p>
        </div>
      </div>
    </footer>
  </div>
</template>
