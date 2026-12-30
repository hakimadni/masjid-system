<template>
  <div class="w-full">
    <!-- Mobile cards -->
    <div class="flex flex-col gap-3 md:hidden">
      <slot name="mobile-card" v-for="(item, index) in data" :key="item.id ?? index" :item="item" />
    </div>

    <!-- Desktop table -->
    <div class="hidden md:block rounded-2xl border border-stone-200/90 bg-white shadow-sm dark:border-slate-800 dark:bg-[#171E26]">
      <div class="overflow-x-auto rounded-2xl">
        <table class="min-w-full divide-y divide-stone-200/80 text-sm text-stone-700 dark:divide-slate-800 dark:text-stone-200">
          <slot />
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  data: {
    type: Array,
    default: () => [],
  }
});
</script>
