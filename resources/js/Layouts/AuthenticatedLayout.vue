<script setup>
import { computed, ref, useSlots, watch } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import { ChevronRight, ChevronDown, Menu, Search, BookOpen, HelpCircle, Sparkles } from "lucide-vue-next";
import Button from "@/Components/ui/button/Button.vue";
import Breadcrumbs from "@/Components/ui/navigation/Breadcrumbs.vue";
import SheetPanel from "@/Components/ui/sheet/SheetPanel.vue";
import UserMenu from "@/Components/ui/menu/UserMenu.vue";
import ThemeToggle from "@/Components/ui/ThemeToggle.vue";
import ApplicationLogo from "@/Components/ApplicationLogo.vue";
import OnboardingTour from "@/Components/guide/OnboardingTour.vue";
import GuideBookModal from "@/Components/guide/GuideBookModal.vue";
import { useGuide } from "@/lib/guide";
import {
  buildBreadcrumbs,
  findCurrentNavItem,
  findParentNavItem,
  getVisibleNavigation,
  isNavItemActive,
  isNavItemOrChildActive,
} from "@/lib/adminNavigation";

import MobileBottomNav from "@/Components/MobileBottomNav.vue";
import GlobalToast from "@/Components/ui/toast/GlobalToast.vue";

const props = defineProps({
  title: { type: String, default: "" },
});

const slots = useSlots()
const page = usePage()
const mobileOpen = ref(false)
const searchOpen = ref(false)
const searchQuery = ref("")
const { openGuideBook, startTour } = useGuide()

const auth = computed(() => page.props.auth ?? {})
const user = computed(() => auth.value.user ?? {})
const activeMosque = computed(() => auth.value.active_mosque ?? null)
const currentPath = computed(() => page.url ?? "")
const currentRouteName = computed(() => route().current())
const navigation = computed(() => getVisibleNavigation(auth.value))
const currentItem = computed(() => findCurrentNavItem(auth.value, currentRouteName.value, currentPath.value))
const parentItem = computed(() => findParentNavItem(auth.value, currentRouteName.value, currentPath.value))
const pageTitle = computed(() => props.title || currentItem.value?.label || "Panel Admin")
const breadcrumbs = computed(() =>
  buildBreadcrumbs({
    currentItem: currentItem.value,
    parentItem: parentItem.value,
    title: props.title || currentItem.value?.label,
  })
)

const isActive = (item) => isNavItemOrChildActive(item, currentRouteName.value, currentPath.value)
const isChildActive = (child) => isNavItemActive(child, currentRouteName.value, currentPath.value)
const childHref = (child) => route(child.route, child.tab ? { tab: child.tab } : undefined)
const searchableNavItems = computed(() => {
  const flat = []
  navigation.value.forEach((item) => {
    if (item.children?.length) {
      item.children.forEach((child) => {
        flat.push({
          key: `${item.route}-${child.route}-${child.tab ?? ""}`,
          label: `${item.label} — ${child.label}`,
          group: item.group || item.label,
          icon: child.icon || item.icon,
          href: childHref(child),
        })
      })
    } else {
      flat.push({
        key: item.route,
        label: item.label,
        group: item.group || "Menu",
        icon: item.icon,
        href: route(item.route),
      })
    }
  })
  const q = searchQuery.value.trim().toLowerCase()
  if (!q) return flat
  return flat.filter(
    (entry) =>
      entry.label.toLowerCase().includes(q) || entry.group.toLowerCase().includes(q)
  )
})
const expandedGroups = ref(new Set())

const syncExpandedGroups = () => {
  const activeParents = navigation.value
    .filter((item) => item.children?.length && isActive(item))
    .map((item) => item.route)

  expandedGroups.value = new Set(activeParents)
}

const toggleGroup = (item) => {
  const next = new Set(expandedGroups.value)
  if (next.has(item.route)) next.delete(item.route)
  else next.add(item.route)
  expandedGroups.value = next
}

watch([navigation, currentRouteName, currentPath], syncExpandedGroups, { immediate: true })
</script>


<template>
  <div class="admin-shell min-h-screen w-full max-w-full min-w-0 overflow-x-hidden">
    <div class="pointer-events-none fixed inset-x-0 top-0 z-0 h-72 bg-[radial-gradient(circle_at_top,_rgba(74,222,128,0.16),_transparent_48%)]" />

    <div class="relative z-10 flex min-h-screen w-full max-w-full min-w-0 overflow-x-hidden">
      <aside class="hidden w-80 shrink-0 px-5 py-5 xl:block">
        <div class="sticky top-5 flex h-[calc(100vh-2.5rem)] flex-col overflow-hidden rounded-[2rem] border border-white/70 bg-white/85 shadow-xl shadow-emerald-950/10 backdrop-blur dark:border-slate-800 dark:bg-slate-900/90 dark:shadow-slate-950/50">
          <div class="border-b border-slate-200/80 px-6 py-6 dark:border-slate-800">
            <div class="flex items-center gap-4">
              <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-700 text-white shadow-lg shadow-emerald-950/20">
                <ApplicationLogo class="h-8 w-8 text-white" />
              </div>
              <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700 dark:text-emerald-400">MasjidOS</p>
                <p class="mt-1 text-lg font-semibold text-slate-900 dark:text-slate-100">Admin Masjid</p>
              </div>
            </div>

            <div class="mt-5 rounded-2xl border border-emerald-200/50 bg-gradient-to-br from-emerald-50 to-teal-50/50 px-4 py-3 shadow-inner dark:border-emerald-800/40 dark:from-emerald-950/40 dark:to-slate-900/60">
              <p class="text-xs font-medium uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-400">Ruang Kerja</p>
              <p class="mt-1 text-sm leading-6 text-slate-600 dark:text-slate-300">Operasional masjid yang rapi, tenang, dan siap dipakai cepat setiap hari.</p>
            </div>
          </div>

          <div class="min-h-0 flex-1 overflow-y-auto px-4 py-4">
            <nav class="space-y-2">
              <template v-for="item in navigation" :key="item.route">
                <Link
                  v-if="!item.children"
                  :href="route(item.route)"
                  :class="[
                    'group flex items-center gap-3 rounded-2xl px-4 py-3 text-sm transition-all duration-200',
                    isActive(item)
                      ? 'bg-slate-900 text-white shadow-lg shadow-slate-900/10 dark:bg-emerald-600 dark:text-white dark:shadow-emerald-950/20'
                      : 'text-slate-600 hover:bg-emerald-50 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white',
                  ]"
                >
                  <span
                    :class="[
                      'flex h-10 w-10 items-center justify-center rounded-xl border transition',
                      isActive(item)
                        ? 'border-white/15 bg-white/10 text-white'
                        : 'border-slate-200 bg-white text-slate-500 group-hover:border-emerald-100 group-hover:bg-emerald-100/70 group-hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400 dark:group-hover:bg-slate-700 dark:group-hover:text-emerald-400',
                    ]"
                  >
                    <component :is="item.icon" class="h-4 w-4" />
                  </span>
                  <div class="min-w-0 flex-1">
                    <p class="truncate font-medium">{{ item.label }}</p>
                    <p
                      :class="[
                        'truncate text-xs',
                        isActive(item) ? 'text-white/70' : 'text-slate-400 group-hover:text-emerald-700/80 dark:text-slate-500 dark:group-hover:text-emerald-400',
                      ]"
                    >
                      {{ item.group }}
                    </p>
                  </div>
                  <ChevronRight :class="[isActive(item) ? 'text-white/70' : 'text-slate-300 dark:text-slate-600']" class="h-4 w-4" />
                </Link>

                <div v-else class="group">
                  <button
                    type="button"
                    @click="toggleGroup(item)"
                    class="flex items-center gap-3 w-full rounded-2xl px-4 py-3 text-sm transition-all duration-200 text-slate-600 hover:bg-emerald-50 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white"
                    :class="isActive(item) ? 'bg-slate-900 text-white dark:bg-emerald-600 dark:text-white' : ''"
                    :aria-expanded="expandedGroups.has(item.route)"
                    :aria-label="`${item.label} — submenu`"
                  >
                    <span
                      :class="[
                        'flex h-10 w-10 items-center justify-center rounded-xl border transition',
                        isActive(item)
                          ? 'border-white/15 bg-white/10 text-white'
                          : 'border-slate-200 bg-white text-slate-500 group-hover:border-emerald-100 group-hover:bg-emerald-100/70 group-hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400 dark:group-hover:bg-slate-700 dark:group-hover:text-emerald-400',
                      ]"
                    >
                      <component :is="item.icon" class="h-4 w-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                      <p class="truncate font-medium">{{ item.label }}</p>
                      <p
                        v-if="item.group"
                        :class="[
                          'truncate text-xs',
                          isActive(item) ? 'text-white/70' : 'text-slate-400 group-hover:text-emerald-700/80 dark:text-slate-500 dark:group-hover:text-emerald-400',
                        ]"
                      >
                        {{ item.group }}
                      </p>
                      <p
                        v-else
                        :class="[
                          'truncate text-xs',
                          isActive(item) ? 'text-white/70' : 'text-slate-400 group-hover:text-emerald-700/80 dark:text-slate-500 dark:group-hover:text-emerald-400',
                        ]"
                      >
                        {{ item.children.length }} submenu
                      </p>
                    </div>
                    <ChevronDown
                      :class="[
                        'h-4 w-4 transition-transform duration-200',
                        expandedGroups.has(item.route) ? 'rotate-180' : '',
                        isActive(item) ? 'text-white/70' : 'text-slate-300 dark:text-slate-600',
                      ]"
                    />
                  </button>

                  <Transition
                    enter-active-class="transition-all duration-200 ease-out"
                    enter-from-class="opacity-0 -translate-y-1 max-h-0"
                    enter-to-class="opacity-100 translate-y-0 max-h-60"
                    leave-active-class="transition-all duration-150 ease-in"
                    leave-from-class="opacity-100 translate-y-0 max-h-60"
                    leave-to-class="opacity-0 -translate-y-1 max-h-0"
                  >
                    <div v-show="expandedGroups.has(item.route)" class="overflow-hidden mt-1 ml-10 border-l border-slate-200/50 dark:border-slate-800 pl-3 space-y-1">
                      <Link
                        v-for="child in item.children"
                        :key="child.route"
                        :href="childHref(child)"
                        :class="[
                          'flex items-center gap-2 rounded-xl px-3 py-2 text-xs transition',
                          isChildActive(child)
                            ? 'bg-slate-900 text-white dark:bg-emerald-600 dark:text-white'
                            : 'text-slate-600 hover:bg-emerald-50 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white',
                        ]"
                      >
                        <component :is="child.icon" class="h-3.5 w-3.5" />
                        <span class="truncate font-medium">{{ child.label }}</span>
                      </Link>
                    </div>
                  </Transition>
                </div>
              </template>
            </nav>
          </div>

          <div class="border-t border-slate-200/80 p-4 dark:border-slate-800">
            <div class="rounded-2xl bg-slate-50 px-4 py-4 dark:bg-slate-800/80">
              <p class="text-xs font-medium uppercase tracking-[0.2em] text-slate-500 dark:text-slate-400">Masuk Sebagai</p>
              <p class="mt-2 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ user.name ?? "Administrator" }}</p>
              <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ user.email ?? "Tidak ada email" }}</p>
              <p v-if="activeMosque?.name" class="mt-1 text-xs text-emerald-700 dark:text-emerald-400">{{ activeMosque.name }}</p>
            </div>
          </div>
        </div>
      </aside>

      <div class="flex min-h-screen min-w-0 flex-1 flex-col w-full max-w-full overflow-x-hidden px-2 sm:px-4 lg:px-6 pb-[calc(6rem+max(1.25rem,env(safe-area-inset-bottom,1.25rem)))] md:pb-4 pt-3">
        <header class="sticky top-3 z-30 w-full max-w-full min-w-0">
          <div class="rounded-[2rem] border border-emerald-900/5 bg-white/80 shadow-xl shadow-emerald-900/5 backdrop-blur-xl ring-1 ring-white dark:border-slate-800 dark:bg-slate-900/85 dark:shadow-slate-950/40 dark:ring-slate-800 w-full max-w-full min-w-0">
            <div class="flex items-center justify-between gap-1.5 sm:gap-3 px-3 py-2.5 sm:px-5 sm:py-3 lg:px-6">
              <div class="flex min-w-0 flex-1 items-center gap-1.5 sm:gap-3">
                <Button variant="outline" size="icon" class="xl:hidden shrink-0 h-9 w-9 sm:h-10 sm:w-10" @click="mobileOpen = true">
                  <Menu class="h-4 w-4" />
                </Button>

                <button
                  type="button"
                  @click="searchOpen = true"
                  class="hidden min-w-0 flex-1 items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-left transition hover:border-emerald-200 hover:bg-emerald-50/50 lg:flex dark:border-slate-700 dark:bg-slate-800/70 dark:hover:border-emerald-700"
                >
                  <Search class="h-4 w-4 text-slate-400" />
                  <span class="truncate text-sm text-slate-400">Cari menu atau modul...</span>
                </button>

                <div class="min-w-0 flex-1 lg:hidden">
                  <p class="truncate text-xs sm:text-sm font-semibold text-slate-900 dark:text-slate-100">MasjidOS</p>
                  <p class="truncate text-[10px] sm:text-xs text-slate-500 dark:text-slate-400">{{ pageTitle }}</p>
                </div>
              </div>

              <div class="flex shrink-0 items-center gap-1.5 sm:gap-3">
                <button
                  type="button"
                  @click="searchOpen = true"
                  class="flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-xl sm:rounded-2xl border border-slate-200 bg-white text-slate-500 hover:border-emerald-100 hover:bg-emerald-50 hover:text-emerald-700 transition dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:text-white"
                  aria-label="Cari..."
                >
                  <Search class="h-4 w-4 sm:h-5 sm:w-5" />
                </button>
                <slot name="topbar-actions" />
                <slot name="actions" />
                <button
                  type="button"
                  @click="openGuideBook()"
                  class="flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-xl sm:rounded-2xl border border-slate-200 bg-white text-slate-500 hover:border-emerald-100 hover:bg-emerald-50 hover:text-emerald-700 transition dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:text-white"
                  title="Buku Panduan & Tur Interaktif"
                  aria-label="Buku Panduan & Tur Interaktif"
                >
                  <BookOpen class="h-4 w-4 sm:h-5 sm:w-5 text-emerald-600 dark:text-emerald-400" />
                </button>
                <div data-tour="theme-toggle" class="inline-flex">
                  <ThemeToggle />
                </div>
                <UserMenu :user="user" />
              </div>
            </div>

            <div class="border-t border-slate-200/80 px-3 py-3 sm:px-5 sm:py-4 lg:px-6 dark:border-slate-800 w-full max-w-full min-w-0">
              <div class="flex flex-col gap-3 sm:gap-4 lg:flex-row lg:items-end lg:justify-between w-full min-w-0">
                <div class="min-w-0 flex-1">
                  <div class="hidden sm:block">
                    <slot name="breadcrumb">
                      <Breadcrumbs :items="breadcrumbs" />
                    </slot>
                  </div>

                  <div class="sm:mt-2">
                    <div v-if="slots.header" class="text-xl font-semibold tracking-tight text-slate-950 sm:text-2xl dark:text-slate-100 truncate">
                      <slot name="header" />
                    </div>
                    <h1 v-else class="text-xl font-semibold tracking-tight text-slate-950 sm:text-2xl dark:text-slate-100 truncate">
                      {{ pageTitle }}
                    </h1>
                  </div>
                </div>

                <div v-if="slots.toolbar" class="flex shrink-0 items-center gap-2">
                  <slot name="toolbar" />
                </div>
              </div>
            </div>
          </div>
        </header>

        <main class="flex-1 w-full max-w-full min-w-0 overflow-x-hidden px-1 pt-5 sm:pt-6 pb-32 md:pb-6">
          <slot />
        </main>

        <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200/60 dark:border-slate-800 px-4 py-3 text-xs text-slate-400 dark:text-slate-500 w-full max-w-full min-w-0">
          <p>
            <span class="font-semibold text-slate-500 dark:text-slate-400">MasjidOS</span>
            &copy; {{ new Date().getFullYear() }}
          </p>
          <div class="flex items-center gap-3">
            <span>v1.0.0</span>
            <span class="inline-block h-1 w-1 rounded-full bg-slate-300 dark:bg-slate-700" />
            <span>{{ activeMosque?.name ?? 'Bendahara DKM' }}</span>
          </div>
        </footer>
      </div>
    </div>
    
    <MobileBottomNav @open-menu="mobileOpen = true" />

    <SheetPanel
      :open="searchOpen"
      title="Cari Cepat"
      description="Pindah ke modul atau fitur dengan cepat."
      @update:open="searchOpen = $event"
    >
      <div class="p-4 space-y-4">
        <div class="relative">
          <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari menu atau modul..."
            class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder-slate-500 dark:focus:bg-slate-800"
          />
        </div>
        <div class="space-y-1">
          <p class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider px-2">Menu Cepat</p>
          <div class="grid grid-cols-1 gap-1">
            <Link
              v-for="entry in searchableNavItems"
              :key="entry.key"
              :href="entry.href"
              @click="searchOpen = false; searchQuery = ''"
              class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-emerald-400"
            >
              <component :is="entry.icon" class="h-4 w-4 text-slate-400 dark:text-slate-500" />
              <div class="min-w-0 flex-1">
                <p class="truncate font-medium">{{ entry.label }}</p>
                <p class="truncate text-[11px] text-slate-400 dark:text-slate-500">{{ entry.group }}</p>
              </div>
            </Link>
            <p v-if="!searchableNavItems.length" class="px-3 py-6 text-center text-sm text-slate-500 dark:text-slate-400">
              Menu "{{ searchQuery }}" tidak ditemukan.
            </p>
          </div>
        </div>
      </div>
    </SheetPanel>

    <SheetPanel
      :open="mobileOpen"
      title="Navigasi Admin"
      description="Pindah modul operasional dengan cepat."
      @update:open="mobileOpen = $event"
    >
      <div class="space-y-3 p-4">
        <!-- Theme switcher inside mobile drawer -->
        <div class="flex items-center justify-between rounded-2xl border border-slate-200/80 bg-white/90 p-3 shadow-sm dark:border-slate-800 dark:bg-slate-800/80">
          <div>
            <p class="text-xs font-semibold text-slate-800 dark:text-slate-200">Tema Tampilan</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Otomatis Maghrib - Syuruq</p>
          </div>
          <ThemeToggle />
        </div>

        <!-- Buku Panduan & Tur banner in mobile drawer -->
        <div class="rounded-2xl border border-emerald-200/80 bg-gradient-to-br from-emerald-50 to-teal-50/60 p-3 shadow-sm dark:border-emerald-900/40 dark:from-emerald-950/40 dark:to-slate-900/60">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs font-bold text-emerald-900 dark:text-emerald-300">Buku Panduan & Tur</p>
              <p class="text-[11px] text-slate-600 dark:text-slate-400">Petunjuk langkah & fitur</p>
            </div>
            <div class="flex items-center gap-1.5">
              <button
                type="button"
                @click="openGuideBook(); mobileOpen = false"
                class="flex items-center gap-1 rounded-xl bg-white px-2.5 py-1.5 text-xs font-semibold text-emerald-800 shadow-sm border border-emerald-200 hover:bg-emerald-50 dark:bg-slate-800 dark:text-emerald-300 dark:border-emerald-800 dark:hover:bg-slate-700"
              >
                <BookOpen class="h-3.5 w-3.5" />
                <span>Buku</span>
              </button>
              <button
                type="button"
                @click="startTour(); mobileOpen = false"
                class="flex items-center gap-1 rounded-xl bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700"
              >
                <Sparkles class="h-3.5 w-3.5" />
                <span>Tur</span>
              </button>
            </div>
          </div>
        </div>

        <template v-for="item in navigation" :key="item.route">
          <Link
            v-if="!item.children"
            :href="route(item.route)"
            :class="[
              'flex items-center gap-3 rounded-2xl px-4 py-3 text-sm transition',
              isActive(item)
                ? 'bg-slate-900 text-white dark:bg-emerald-600 dark:text-white shadow-sm'
                : 'bg-white text-slate-600 hover:bg-emerald-50 hover:text-slate-900 dark:bg-slate-800/80 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:text-white border border-slate-200/50 dark:border-slate-700/60',
            ]"
            @click="mobileOpen = false"
          >
            <span
              :class="[
                'flex h-10 w-10 items-center justify-center rounded-xl border',
                isActive(item)
                  ? 'border-white/20 bg-white/10 text-white'
                  : 'border-slate-200 bg-slate-50 text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400',
              ]"
            >
              <component :is="item.icon" class="h-4 w-4" />
            </span>
            <div class="min-w-0 flex-1">
              <p class="truncate font-medium">{{ item.label }}</p>
              <p :class="[isActive(item) ? 'text-white/70' : 'text-slate-400 dark:text-slate-500']" class="truncate text-xs">{{ item.group }}</p>
            </div>
          </Link>

          <div v-else class="space-y-1">
            <div
              class="flex items-center gap-3 rounded-2xl px-4 py-3 text-sm transition"
              :class="isActive(item)
                ? 'bg-slate-900 text-white dark:bg-emerald-600 dark:text-white'
                : 'bg-white text-slate-600 dark:bg-slate-800/80 dark:text-slate-300 border border-slate-200/50 dark:border-slate-700/60'"
            >
              <span
                :class="[
                  'flex h-10 w-10 items-center justify-center rounded-xl border',
                  isActive(item)
                    ? 'border-white/20 bg-white/10 text-white'
                    : 'border-slate-200 bg-slate-50 text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400',
                ]"
              >
                <component :is="item.icon" class="h-4 w-4" />
              </span>
              <div class="min-w-0 flex-1">
                <p class="truncate font-medium">{{ item.label }}</p>
                <p class="truncate text-xs text-slate-400 dark:text-slate-500">
                  {{ item.group || `${item.children.length} submenu` }}
                </p>
              </div>
            </div>
            <div class="ml-10 border-l border-slate-200/50 dark:border-slate-800 pl-3 space-y-1">
              <Link
                v-for="child in item.children"
                :key="child.route"
                :href="childHref(child)"
                :class="[
                  'flex items-center gap-2 rounded-xl px-3 py-2 text-xs transition',
                  isChildActive(child)
                    ? 'bg-slate-900 text-white dark:bg-emerald-600 dark:text-white'
                    : 'bg-white text-slate-600 hover:bg-emerald-50 hover:text-slate-900 dark:bg-slate-800/80 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:text-white border border-slate-200/40 dark:border-slate-700/50',
                ]"
                @click="mobileOpen = false"
              >
                <component :is="child.icon" class="h-3.5 w-3.5" />
                <span class="truncate font-medium">{{ child.label }}</span>
              </Link>
            </div>
          </div>
        </template>
      </div>
    </SheetPanel>

    <GlobalToast />
    <OnboardingTour />
    <GuideBookModal />
  </div>
</template>
