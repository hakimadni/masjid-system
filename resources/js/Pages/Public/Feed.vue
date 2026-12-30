<script setup>
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import { Compass, Newspaper, Calendar, Megaphone, MapPin } from 'lucide-vue-next'

defineProps({
    events: Array,
    announcements: Array,
    followedMosques: Array,
    recommendedMosques: Array,
})
</script>

<template>
    <Head title="Feed Komunitas" />

    <PublicLayout>
        <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 space-y-6">
            <!-- Community Sub-nav -->
            <div class="flex flex-wrap items-center gap-2">
                <Link
                    href="/social/explore"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200/90 bg-white px-4 py-2 text-sm font-medium text-stone-600 hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-[#171E26] dark:text-stone-300 dark:hover:border-emerald-700 dark:hover:text-emerald-400 transition-colors"
                >
                    <Compass class="h-4 w-4" />
                    <span>Eksplorasi Masjid</span>
                </Link>
                <Link
                    href="/social/feed"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400"
                >
                    <Newspaper class="h-4 w-4" />
                    <span>Feed Komunitas</span>
                </Link>
            </div>

            <div class="grid gap-6 lg:grid-cols-12">
                <!-- Sidebar -->
                <aside class="space-y-6 lg:col-span-4">
                    <!-- Followed Mosques -->
                    <section class="rounded-2xl border border-stone-200/90 bg-white p-6 dark:border-slate-800 dark:bg-[#171E26]">
                        <h3 class="text-base font-semibold text-stone-900 dark:text-stone-100">
                            Masjid yang Diikuti
                        </h3>
                        <ul v-if="followedMosques?.length" class="mt-4 divide-y divide-stone-100 dark:divide-slate-800">
                            <li v-for="m in followedMosques" :key="m.id" class="py-2.5 first:pt-0 last:pb-0">
                                <p class="text-sm font-semibold text-stone-800 dark:text-stone-200">{{ m.name }}</p>
                                <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">{{ m.address || 'Alamat belum diatur' }}</p>
                            </li>
                        </ul>
                        <p v-else class="mt-3 text-sm text-stone-500 dark:text-stone-400">
                            Anda belum mengikuti masjid apa pun.
                        </p>
                    </section>

                    <!-- Recommended Mosques -->
                    <section class="rounded-2xl border border-stone-200/90 bg-white p-6 dark:border-slate-800 dark:bg-[#171E26]">
                        <h3 class="text-base font-semibold text-stone-900 dark:text-stone-100">
                            Masjid Rekomendasi
                        </h3>
                        <ul v-if="recommendedMosques?.length" class="mt-4 divide-y divide-stone-100 dark:divide-slate-800">
                            <li v-for="m in recommendedMosques" :key="m.id" class="py-2.5 first:pt-0 last:pb-0">
                                <p class="text-sm font-semibold text-stone-800 dark:text-stone-200">{{ m.name }}</p>
                                <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">{{ m.address || 'Alamat belum diatur' }}</p>
                            </li>
                        </ul>
                        <p v-else class="mt-3 text-sm text-stone-500 dark:text-stone-400">
                            Belum ada rekomendasi masjid saat ini.
                        </p>
                    </section>
                </aside>

                <!-- Feed Content -->
                <section class="space-y-5 lg:col-span-8">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-stone-900 dark:text-stone-100">
                            Feed Kegiatan &amp; Pengumuman
                        </h1>
                        <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
                            Kabar terbaru kajian dan informasi dari masjid yang Anda ikuti.
                        </p>
                    </div>

                    <div
                        v-if="!events?.length && !announcements?.length"
                        class="rounded-2xl border border-stone-200/90 bg-white px-6 py-12 text-center dark:border-slate-800 dark:bg-[#171E26]"
                    >
                        <p class="text-sm text-stone-600 dark:text-stone-400">
                            Belum ada aktivitas. Silakan cari dan ikuti masjid di sekitar Anda.
                        </p>
                        <Link
                            href="/social/explore"
                            class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition-colors"
                        >
                            <Compass class="h-4 w-4" />
                            <span>Mulai Eksplorasi</span>
                        </Link>
                    </div>

                    <!-- Events -->
                    <article
                        v-for="event in events"
                        :key="'evt-' + event.id"
                        class="rounded-2xl border border-stone-200/90 border-l-4 border-l-emerald-500 bg-white p-6 dark:border-slate-800 dark:border-l-emerald-500 dark:bg-[#171E26]"
                    >
                        <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
                                <Calendar class="h-3.5 w-3.5" />
                                <span>Kajian / Acara</span>
                            </span>
                            <span class="text-xs text-stone-500 dark:text-stone-400">
                                {{ new Date(event.start_at).toLocaleString('id-ID') }}
                            </span>
                        </div>
                        <h3 class="text-lg font-semibold text-stone-900 dark:text-stone-100">
                            {{ event.title }}
                        </h3>
                        <p class="mt-1 flex items-center gap-1.5 text-xs font-medium text-emerald-700 dark:text-emerald-400">
                            <MapPin class="h-3.5 w-3.5 shrink-0" />
                            <span>{{ event.mosque?.name }}<template v-if="event.location"> ({{ event.location }})</template></span>
                        </p>
                        <p class="mt-3 text-sm leading-relaxed text-stone-600 dark:text-stone-300 line-clamp-3">
                            {{ event.description }}
                        </p>
                    </article>

                    <!-- Announcements -->
                    <article
                        v-for="ann in announcements"
                        :key="'ann-' + ann.id"
                        class="rounded-2xl border border-stone-200/90 border-l-4 border-l-amber-500 bg-white p-6 dark:border-slate-800 dark:border-l-amber-500 dark:bg-[#171E26]"
                    >
                        <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                                <Megaphone class="h-3.5 w-3.5" />
                                <span>Pengumuman</span>
                            </span>
                            <span class="text-xs text-stone-500 dark:text-stone-400">
                                {{ new Date(ann.published_at).toLocaleString('id-ID') }}
                            </span>
                        </div>
                        <h3 class="text-lg font-semibold text-stone-900 dark:text-stone-100">
                            {{ ann.title }}
                        </h3>
                        <p class="mt-1 text-xs font-medium text-emerald-700 dark:text-emerald-400">
                            Dari: {{ ann.mosque?.name }}
                        </p>
                        <p class="mt-3 text-sm leading-relaxed text-stone-600 dark:text-stone-300 line-clamp-3">
                            {{ ann.excerpt || ann.content }}
                        </p>
                    </article>
                </section>
            </div>
        </div>
    </PublicLayout>
</template>
