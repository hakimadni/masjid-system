<script setup>
import { computed, onBeforeUnmount, onMounted, ref, useSlots, watch } from "vue"
import { Link, usePage } from "@inertiajs/vue3"
import { ChevronDown, Menu, Search, BookOpen, Sparkles, ExternalLink } from "lucide-vue-next"
import Button from "@/Components/ui/button/Button.vue"
import Breadcrumbs from "@/Components/ui/navigation/Breadcrumbs.vue"
import SheetPanel from "@/Components/ui/sheet/SheetPanel.vue"
import UserMenu from "@/Components/ui/menu/UserMenu.vue"
import ThemeToggle from "@/Components/ui/ThemeToggle.vue"
import ApplicationLogo from "@/Components/ApplicationLogo.vue"
import OnboardingTour from "@/Components/guide/OnboardingTour.vue"
import GuideBookModal from "@/Components/guide/GuideBookModal.vue"
import MobileBottomNav from "@/Components/MobileBottomNav.vue"
import GlobalToast from "@/Components/ui/toast/GlobalToast.vue"
import { useGuide } from "@/lib/guide"
import {
  buildBreadcrumbs,
  findCurrentNavItem,
  findParentNavItem,
  getGroupedNavigation,
  getVisibleNavigation,
  isNavItemActive,
  isNavItemOrChildActive,
} from "@/lib/adminNavigation"

const props = defineProps({
  title: { type: String, default: "" },
})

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
const groupedNavigation = computed(() => getGroupedNavigation(auth.value))
const currentItem = computed(() => findCurrentNavItem(auth.value, currentRouteName.value, currentPath.value))
const parentItem = computed(() => findParentNavItem(auth.value, currentRouteName.value, currentPath.value))
const pageTitle = computed(() => props.title || currentItem.value?.label || "Panel Pengurus")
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

const handleGlobalShortcut = (e) => {
  if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === "k") {
    e.preventDefault()
    searchOpen.value = !searchOpen.value
  }
}

onMounted(() => window.addEventListener("keydown", handleGlobalShortcut))
onBeforeUnmount(() => window.removeEventListener("keydown", handleGlobalShortcut))
</script>

<template>
  <div class="admin-shell min-h-screen w-full max-w-full min-w-0 overflow-x-hidden bg-[#FAF8F5] dark:bg-[#0F1419]">
    <div class="flex min-h-screen w-full max-w-full min-w-0">
      <!-- Warm Amanah Minimalist Sidebar -->
      <aside class="hidden w-68 shrink-0 border-r border-stone-200/90 bg-white xl:flex xl:w-72 xl:flex-col dark:border-slate-800 dark:bg-[#171E26]">
        <div class="sticky top-0 flex h-screen flex-col">
          <!-- Brand & Active Mosque -->
          <div class="border-b border-stone-200/80 px-5 py-4 dark:border-slate-800">
            <div class="flex items-center justify-between gap-3">
              <Link :href="route('dashboard')" class="flex items-center gap-3 min-w-0">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm">
                  <ApplicationLogo class="h-6 w-6 text-white" />
                </div>
                <div class="min-w-0">
                  <p class="text-base font-bold tracking-tight text-stone-900 dark:text-stone-100">
                    Masjid<span class="text-emerald-600 dark:text-emerald-400">OS</span>
                  </p>
                  <p class="truncate text-xs text-stone-500 dark:text-slate-400">
                    {{ activeMosque?.name ?? "Panel Pengurus Masjid" }}
                  </p>
                </div>
              </Link>
              <Link
                href="/portal"
                title="Buka Portal Publik Jamaah"
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-stone-200 text-stone-500 hover:bg-stone-50 hover:text-emerald-700 transition dark:border-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-emerald-400"
              >
                <ExternalLink class="h-3.5 w-3.5" />
              </Link>
            </div>
          </div>

          <!-- Grouped Navigation -->
          <div class="min-h-0 flex-1 overflow-y-auto px-3.5 py-4 space-y-5">
            <div v-for="section in groupedNavigation" :key="section.name">
              <p
                v-if="section.name !== 'Utama'"
                class="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-wider text-stone-400 dark:text-slate-500"
              >
                {{ section.name }}
              </p>

              <nav class="space-y-1">
                <template v-for="item in section.items" :key="item.route">
                  <Link
                    v-if="!item.children"
                    :href="route(item.route)"
                    :class="[
                      'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition-colors',
                      isActive(item)
                        ? 'bg-emerald-50 text-emerald-900 font-semibold border border-emerald-200/80 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/50'
                        : 'text-stone-600 font-medium hover:bg-stone-100/80 hover:text-stone-900 dark:text-slate-300 dark:hover:bg-slate-800/70 dark:hover:text-white',
                    ]"
                  >
                    <component
                      :is="item.icon"
                      :class="[
                        'h-4 w-4 shrink-0 transition-colors',
                        isActive(item)
                          ? 'text-emerald-700 dark:text-emerald-400'
                          : 'text-stone-400 group-hover:text-stone-700 dark:text-slate-500 dark:group-hover:text-slate-200',
                      ]"
                    />
                    <span class="truncate flex-1">{{ item.label }}</span>
                  </Link>

                  <div v-else>
                    <button
                      type="button"
                      @click="toggleGroup(item)"
                      :aria-expanded="expandedGroups.has(item.route)"
                      :class="[
                        'group flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition-colors',
                        isActive(item)
                          ? 'bg-emerald-50/70 text-emerald-900 font-semibold dark:bg-emerald-950/40 dark:text-emerald-300'
                          : 'text-stone-600 font-medium hover:bg-stone-100/80 hover:text-stone-900 dark:text-slate-300 dark:hover:bg-slate-800/70 dark:hover:text-white',
                      ]"
                    >
                      <component
                        :is="item.icon"
                        :class="[
                          'h-4 w-4 shrink-0 transition-colors',
                          isActive(item)
                            ? 'text-emerald-700 dark:text-emerald-400'
                            : 'text-stone-400 group-hover:text-stone-700 dark:text-slate-500 dark:group-hover:text-slate-200',
                        ]"
                      />
                      <span class="truncate flex-1 text-left">{{ item.label }}</span>
                      <ChevronDown
                        :class="[
                          'h-4 w-4 shrink-0 text-stone-400 transition-transform duration-150',
                          expandedGroups.has(item.route) ? 'rotate-180' : '',
                        ]"
                      />
                    </button>

                    <div
                      v-show="expandedGroups.has(item.route)"
                      class="mt-1 ml-5 border-l border-stone-200 pl-3 space-y-0.5 dark:border-slate-800"
                    >
                      <Link
                        v-for="child in item.children"
                        :key="`${child.route}-${child.tab ?? ''}`"
                        :href="childHref(child)"
                        :class="[
                          'flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-xs transition-colors',
                          isChildActive(child)
                            ? 'bg-emerald-600 text-white font-semibold'
                            : 'text-stone-600 font-medium hover:bg-stone-100 hover:text-stone-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white',
                        ]"
                      >
                        <component :is="child.icon" class="h-3.5 w-3.5 shrink-0" />
                        <span class="truncate">{{ child.label }}</span>
                      </Link>
                    </div>
                  </div>
                </template>
              </nav>
            </div>
          </div>

          <!-- Compact User Footer -->
          <div class="border-t border-stone-200/80 p-3.5 dark:border-slate-800">
            <div class="rounded-xl bg-[#FAF8F5] px-3.5 py-2.5 border border-stone-200/70 dark:bg-slate-800/60 dark:border-slate-700/60">
              <p class="truncate text-xs font-semibold text-stone-900 dark:text-stone-100">{{ user.name ?? "Pengurus Masjid" }}</p>
              <p class="truncate text-[11px] text-stone-500 dark:text-slate-400">{{ user.email ?? "" }}</p>
            </div>
          </div>
        </div>
      </aside>

      <!-- Main Workspace Column -->
      <div class="flex min-h-screen min-w-0 flex-1 flex-col w-full max-w-full">
        <!-- Minimalist Sticky Topbar -->
        <header class="sticky top-0 z-30 border-b border-stone-200/80 bg-[#FAF8F5]/90 backdrop-blur-md dark:border-slate-800 dark:bg-[#0F1419]/90">
          <div class="mx-auto flex w-full max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <div class="flex min-w-0 flex-1 items-center gap-2.5">
              <Button variant="outline" size="icon" class="xl:hidden shrink-0 h-9 w-9" @click="mobileOpen = true" aria-label="Buka menu navigasi">
                <Menu class="h-4 w-4" />
              </Button>

              <div class="min-w-0">
                <div class="hidden sm:block">
                  <slot name="breadcrumb">
                    <Breadcrumbs :items="breadcrumbs" />
                  </slot>
                </div>
                <div v-if="slots.header" class="text-base sm:text-lg font-bold tracking-tight text-stone-900 dark:text-stone-100 truncate">
                  <slot name="header" />
                </div>
                <h1 v-else class="text-base sm:text-lg font-bold tracking-tight text-stone-900 dark:text-stone-100 truncate">
                  {{ pageTitle }}
                </h1>
              </div>
            </div>

            <div class="flex shrink-0 items-center gap-2">
              <button
                type="button"
                @click="searchOpen = true"
                class="hidden md:flex items-center gap-2.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs text-stone-500 transition hover:border-stone-300 hover:text-stone-800 dark:border-slate-700 dark:bg-[#171E26] dark:text-slate-400 dark:hover:border-slate-600"
              >
                <Search class="h-3.5 w-3.5" />
                <span>Cari menu...</span>
                <kbd class="ml-2 rounded border border-stone-200 bg-stone-50 px-1.5 py-0.5 text-[10px] font-mono text-stone-400 dark:border-slate-700 dark:bg-slate-800">⌘K</kbd>
              </button>

              <button
                type="button"
                @click="searchOpen = true"
                class="flex md:hidden h-9 w-9 items-center justify-center rounded-xl border border-stone-200 bg-white text-stone-600 hover:bg-stone-50 dark:border-slate-700 dark:bg-[#171E26] dark:text-slate-300"
                aria-label="Cari menu"
              >
                <Search class="h-4 w-4" />
              </button>

              <slot name="topbar-actions" />
              <slot name="actions" />
              <slot name="toolbar" />

              <button
                type="button"
                @click="openGuideBook()"
                class="flex h-9 w-9 items-center justify-center rounded-xl border border-stone-200 bg-white text-emerald-700 hover:bg-emerald-50 transition dark:border-slate-700 dark:bg-[#171E26] dark:text-emerald-400 dark:hover:bg-slate-800"
                title="Panduan Pemakaian"
                aria-label="Panduan Pemakaian"
              >
                <BookOpen class="h-4 w-4" />
              </button>

              <div data-tour="theme-toggle" class="inline-flex">
                <ThemeToggle />
              </div>

              <UserMenu :user="user" />
            </div>
          </div>
        </header>

        <!-- Page Body -->
        <main class="mx-auto flex-1 w-full max-w-7xl min-w-0 px-4 pt-5 sm:px-6 sm:pt-6 lg:px-8 pb-[calc(6rem+env(safe-area-inset-bottom,1rem))] md:pb-10">
          <slot />
        </main>

        <footer class="mx-auto w-full max-w-7xl border-t border-stone-200/70 dark:border-slate-800 px-4 sm:px-6 lg:px-8 py-4 text-xs text-stone-400 dark:text-slate-500 flex flex-wrap items-center justify-between gap-2">
          <p><span class="font-semibold text-stone-600 dark:text-slate-400">MasjidOS</span> &copy; {{ new Date().getFullYear() }}</p>
          <span>{{ activeMosque?.name ?? "MasjidOS" }}</span>
        </footer>
      </div>
    </div>

    <MobileBottomNav @open-menu="mobileOpen = true" />

    <!-- Quick Search Drawer -->
    <SheetPanel
      :open="searchOpen"
      title="Cari Menu Cepat"
      description="Ketik nama menu yang ingin dibuka."
      @update:open="searchOpen = $event"
    >
      <div class="p-4 space-y-4">
        <div class="relative">
          <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-stone-400" />
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Contoh: Uang masuk, Zakat, Qurban..."
            class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-stone-300 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600/15 focus:border-emerald-600 dark:border-slate-700 dark:bg-slate-800 dark:text-stone-100"
          />
        </div>
        <div class="space-y-1">
          <Link
            v-for="entry in searchableNavItems"
            :key="entry.key"
            :href="entry.href"
            @click="searchOpen = false; searchQuery = ''"
            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-stone-700 hover:bg-emerald-50 hover:text-emerald-800 transition dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-emerald-400"
          >
            <component :is="entry.icon" class="h-4 w-4 text-stone-400" />
            <div class="min-w-0 flex-1">
              <p class="truncate font-medium">{{ entry.label }}</p>
              <p class="truncate text-[11px] text-stone-400">{{ entry.group }}</p>
            </div>
          </Link>
          <p v-if="!searchableNavItems.length" class="px-3 py-6 text-center text-sm text-stone-500">
            Menu "{{ searchQuery }}" tidak ditemukan.
          </p>
        </div>
      </div>
    </SheetPanel>

    <!-- Mobile Navigation Drawer -->
    <SheetPanel
      :open="mobileOpen"
      title="Menu Pengurus"
      description="Pilih bagian yang ingin dikelola."
      @update:open="mobileOpen = $event"
    >
      <div class="space-y-4 p-4">
        <div class="flex items-center justify-between rounded-xl border border-stone-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-800/80">
          <div>
            <p class="text-xs font-semibold text-stone-800 dark:text-slate-200">Tampilan Layar</p>
            <p class="text-[11px] text-stone-500 dark:text-slate-400">Terang / Gelap / Otomatis</p>
          </div>
          <ThemeToggle />
        </div>

        <div class="flex items-center justify-between rounded-xl border border-emerald-200/80 bg-emerald-50/70 p-3 dark:border-emerald-900/40 dark:bg-emerald-950/30">
          <div>
            <p class="text-xs font-bold text-emerald-900 dark:text-emerald-300">Butuh Bantuan?</p>
            <p class="text-[11px] text-stone-600 dark:text-slate-400">Panduan langkah demi langkah</p>
          </div>
          <div class="flex items-center gap-1.5">
            <button
              type="button"
              @click="openGuideBook(); mobileOpen = false"
              class="flex items-center gap-1 rounded-lg bg-white px-2.5 py-1.5 text-xs font-semibold text-emerald-800 border border-emerald-200 dark:bg-slate-800 dark:text-emerald-300 dark:border-emerald-800"
            >
              <BookOpen class="h-3.5 w-3.5" />
              <span>Panduan</span>
            </button>
            <button
              type="button"
              @click="startTour(); mobileOpen = false"
              class="flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white"
            >
              <Sparkles class="h-3.5 w-3.5" />
              <span>Tur</span>
            </button>
          </div>
        </div>

        <div v-for="section in groupedNavigation" :key="`m-${section.name}`" class="space-y-1.5">
          <p class="px-2 text-[11px] font-semibold uppercase tracking-wider text-stone-400 dark:text-slate-500">
            {{ section.name }}
          </p>

          <template v-for="item in section.items" :key="`mi-${item.route}`">
            <Link
              v-if="!item.children"
              :href="route(item.route)"
              @click="mobileOpen = false"
              :class="[
                'flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition',
                isActive(item)
                  ? 'bg-emerald-600 text-white font-semibold'
                  : 'bg-white text-stone-700 border border-stone-200/80 hover:bg-stone-50 dark:bg-slate-800/80 dark:text-slate-200 dark:border-slate-700/60',
              ]"
            >
              <component :is="item.icon" class="h-4 w-4 shrink-0" />
              <span class="truncate font-medium">{{ item.label }}</span>
            </Link>

            <div v-else class="rounded-xl border border-stone-200/80 bg-white p-2 dark:border-slate-700/60 dark:bg-slate-800/70">
              <div class="flex items-center gap-2.5 px-2 py-1.5 text-xs font-semibold text-stone-500 dark:text-slate-400">
                <component :is="item.icon" class="h-4 w-4" />
                <span>{{ item.label }}</span>
              </div>
              <div class="mt-1 space-y-1 pl-2">
                <Link
                  v-for="child in item.children"
                  :key="`${child.route}-${child.tab ?? ''}`"
                  :href="childHref(child)"
                  @click="mobileOpen = false"
                  :class="[
                    'flex items-center gap-2 rounded-lg px-3 py-2 text-xs transition',
                    isChildActive(child)
                      ? 'bg-emerald-600 text-white font-semibold'
                      : 'text-stone-700 hover:bg-stone-100 dark:text-slate-300 dark:hover:bg-slate-700',
                  ]"
                >
                  <component :is="child.icon" class="h-3.5 w-3.5 shrink-0" />
                  <span class="truncate">{{ child.label }}</span>
                </Link>
              </div>
            </div>
          </template>
        </div>
      </div>
    </SheetPanel>

    <GlobalToast />
    <OnboardingTour />
    <GuideBookModal />
  </div>
</template>
