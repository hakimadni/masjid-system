<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import ThemeToggle from '@/Components/ui/ThemeToggle.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div
        class="relative flex min-h-screen flex-col items-center bg-[#FAF8F5] px-4 pt-10 sm:justify-center sm:pt-0 dark:bg-[#0F1419] transition-colors duration-200"
    >
        <!-- Top Right Theme Control -->
        <div class="absolute top-4 right-4 sm:top-6 sm:right-6 z-20">
            <ThemeToggle />
        </div>

        <div class="flex flex-col items-center">
            <Link href="/" class="flex flex-col items-center gap-3 group">
                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-600 text-white shadow-sm transition-transform duration-200 group-hover:scale-105">
                    <ApplicationLogo class="h-9 w-9 text-white" />
                </div>
                <div class="text-center">
                    <span class="text-2xl font-bold tracking-tight text-stone-900 dark:text-white">Masjid<span class="text-emerald-600 dark:text-emerald-400">OS</span></span>
                    <p class="text-xs font-medium text-stone-500 dark:text-slate-400 mt-0.5">Pengelolaan Masjid yang Tenang, Rapi &amp; Amanah</p>
                </div>
            </Link>
        </div>

        <div
            class="mt-6 w-full overflow-hidden rounded-2xl border border-stone-200/90 bg-white px-6 py-6 shadow-sm sm:max-w-md dark:bg-[#171E26] dark:border-slate-800 transition-colors"
        >
            <slot />
        </div>
    </div>
</template>
