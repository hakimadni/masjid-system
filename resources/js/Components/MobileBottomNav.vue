<script setup>
import { computed } from "vue"
import { Link, usePage } from "@inertiajs/vue3"
import { Menu } from "lucide-vue-next"
import { getVisibleNavigation, isNavItemOrChildActive } from "@/lib/adminNavigation"

const page = usePage()
const auth = computed(() => page.props.auth ?? {})
const currentRouteName = computed(() => route().current())
const currentPath = computed(() => page.url?.split("?")[0] ?? "")

const navigation = computed(() => getVisibleNavigation(auth.value))

// Take the first 4 visible navigation items for the bottom nav
const bottomNavItems = computed(() => {
  return navigation.value.slice(0, 4)
})

const isActive = (item) => isNavItemOrChildActive(item, currentRouteName.value, currentPath.value)

const resolveItemHref = (item) => {
  if (item.children?.length) {
    const firstChild = item.children[0]
    return route(firstChild.route, firstChild.tab ? { tab: firstChild.tab } : undefined)
  }
  return route(item.route)
}

defineEmits(["openMenu"])
</script>

<template>
  <div
    data-tour="bottom-nav"
    class="fixed inset-x-0 bottom-0 z-40 border-t border-stone-200/90 bg-white/95 backdrop-blur-sm dark:border-slate-800 dark:bg-[#171E26]/95 md:hidden transition-colors"
    style="padding-bottom: max(1.25rem, calc(env(safe-area-inset-bottom, 20px) + 0.5rem));"
  >
    <div class="flex h-[3.75rem] items-center justify-around px-2 pt-1.5 w-full max-w-full">
      <Link
        v-for="item in bottomNavItems"
        :key="item.route"
        :href="resolveItemHref(item)"
        class="relative flex flex-1 flex-col items-center justify-center gap-1 min-w-0 max-w-[5rem] px-0.5 py-1 transition-colors"
        :class="isActive(item) ? 'text-emerald-700 dark:text-emerald-400' : 'text-stone-500 hover:text-stone-900 dark:text-stone-400 dark:hover:text-stone-200'"
      >
        <div class="relative">
          <component
            :is="item.icon"
            class="h-6 w-6 transition-transform"
            :class="isActive(item) ? 'scale-110' : ''"
          />
          <span
            v-if="item.badge"
            class="absolute -top-1 -right-1 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white shadow-sm"
          >
            {{ item.badge }}
          </span>
        </div>
        <span
          class="text-[10px] truncate w-full text-center"
          :class="isActive(item) ? 'font-semibold' : 'font-medium'"
        >
          {{ item.label }}
        </span>
      </Link>
      
      <button
        type="button"
        @click="$emit('openMenu')"
        class="flex flex-1 flex-col items-center justify-center gap-1 min-w-0 max-w-[5rem] px-0.5 py-1 text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-200 transition-colors"
      >
        <Menu class="h-6 w-6" />
        <span class="text-[10px] font-medium w-full text-center truncate">Menu</span>
      </button>
    </div>
  </div>
</template>
