<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import ThemeToggle from '@/Components/ui/ThemeToggle.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div
        class="relative flex min-h-screen flex-col items-center bg-slate-50 pt-8 sm:justify-center sm:pt-0 dark:bg-[#0b1320] transition-colors duration-300"
    >
        <!-- Top Right Theme Control -->
        <div class="absolute top-4 right-4 sm:top-6 sm:right-6 z-20">
            <ThemeToggle />
        </div>

        <div class="flex flex-col items-center">
            <Link href="/" class="flex flex-col items-center gap-3 group">
                <div class="flex h-20 w-20 items-center justify-center rounded-3xl bg-gradient-to-br from-emerald-500 via-teal-600 to-emerald-800 shadow-xl shadow-emerald-700/25 transition-all duration-300 group-hover:scale-105 group-hover:shadow-emerald-700/35">
                    <ApplicationLogo class="h-14 w-14 text-white" />
                </div>
                <div class="text-center">
                    <span class="text-2xl font-bold tracking-tight text-slate-800 dark:text-white">Masjid<span class="text-emerald-600 dark:text-emerald-400">OS</span></span>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wider uppercase mt-0.5">Sistem Informasi & Manajemen Masjid</p>
                </div>
            </Link>
        </div>

        <div
            class="mt-6 w-full overflow-hidden bg-white px-6 py-6 shadow-xl shadow-slate-200/50 sm:max-w-md sm:rounded-2xl border border-slate-100 dark:bg-slate-900/95 dark:border-slate-800 dark:shadow-slate-950/60 transition-colors"
        >
            <slot />
        </div>
    </div>
</template>
