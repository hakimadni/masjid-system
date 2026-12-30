<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import { ref } from 'vue'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import { Search, MapPin, Users, Compass, Newspaper } from 'lucide-vue-next'

const props = defineProps({
    mosques: Object,
    filters: Object,
})

const search = ref(props.filters?.search || '')

const handleSearch = () => {
    router.get('/social/explore', { search: search.value }, { preserveState: true, replace: true })
}
</script>

<template>
    <Head title="Eksplorasi Masjid" />

    <PublicLayout>
        <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 space-y-8">
            <!-- Community Sub-nav -->
            <div class="flex flex-wrap items-center justify-center gap-2">
                <Link
                    href="/social/explore"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400"
                >
                    <Compass class="h-4 w-4" />
                    <span>Eksplorasi Masjid</span>
                </Link>
                <Link
                    href="/social/feed"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200/90 bg-white px-4 py-2 text-sm font-medium text-stone-600 hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-[#171E26] dark:text-stone-300 dark:hover:border-emerald-700 dark:hover:text-emerald-400 transition-colors"
                >
                    <Newspaper class="h-4 w-4" />
                    <span>Feed Komunitas</span>
                </Link>
            </div>

            <!-- Search Header -->
            <div class="mx-auto max-w-xl text-center">
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-stone-900 dark:text-stone-100">
                    Cari &amp; Temukan Masjid
                </h1>
                <p class="mt-2 text-sm text-stone-600 dark:text-stone-400">
                    Temukan masjid di sekitar Anda dan ikuti untuk mendapatkan pembaruan kajian serta pengumuman secara berkala.
                </p>

                <div class="mt-6 flex gap-2">
                    <div class="relative flex-1">
                        <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
                        <input
                            type="text"
                            v-model="search"
                            @keyup.enter="handleSearch"
                            placeholder="Nama masjid atau alamat..."
                            class="w-full rounded-xl border border-stone-200/90 bg-white py-2.5 pl-10 pr-4 text-sm text-stone-900 placeholder:text-stone-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-[#171E26] dark:text-stone-100 dark:placeholder:text-stone-500"
                        />
                    </div>
                    <button
                        type="button"
                        @click="handleSearch"
                        class="inline-flex shrink-0 items-center justify-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition-colors"
                    >
                        Cari
                    </button>
                </div>
            </div>

            <!-- Mosques Grid -->
            <div v-if="mosques?.data?.length" class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="m in mosques.data"
                    :key="m.id"
                    class="flex flex-col justify-between rounded-2xl border border-stone-200/90 bg-white p-6 dark:border-slate-800 dark:bg-[#171E26]"
                >
                    <div>
                        <div class="mb-4 flex items-center gap-3.5">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-lg font-bold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
                                {{ m.name.charAt(0) }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="truncate text-base font-semibold text-stone-900 dark:text-stone-100">
                                    {{ m.name }}
                                </h3>
                                <p class="mt-0.5 inline-flex items-center gap-1 text-xs text-stone-500 dark:text-stone-400">
                                    <Users class="h-3.5 w-3.5" />
                                    <span>{{ m.followers_count }} Pengikut</span>
                                </p>
                            </div>
                        </div>

                        <p class="flex items-start gap-1.5 text-sm text-stone-600 dark:text-stone-400">
                            <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                            <span>{{ m.address || 'Alamat belum diatur' }}</span>
                        </p>
                    </div>

                    <div class="mt-5 flex items-center justify-between border-t border-stone-100 pt-4 dark:border-slate-800">
                        <Link
                            :href="`/social/follow/${m.id}`"
                            method="post"
                            as="button"
                            class="rounded-xl px-4 py-2 text-xs font-semibold transition-colors"
                            :class="
                                m.is_following
                                    ? 'bg-stone-100 text-stone-700 hover:bg-stone-200 dark:bg-slate-800 dark:text-stone-200 dark:hover:bg-slate-700'
                                    : 'bg-emerald-600 text-white hover:bg-emerald-700'
                            "
                        >
                            {{ m.is_following ? 'Mengikuti' : 'Ikuti' }}
                        </Link>
                        <Link
                            :href="`/portal?masjid=${encodeURIComponent(m.slug)}`"
                            class="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                        >
                            Lihat Info
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div
                v-else
                class="rounded-2xl border border-stone-200/90 bg-white px-6 py-14 text-center dark:border-slate-800 dark:bg-[#171E26]"
            >
                <p class="text-sm font-medium text-stone-800 dark:text-stone-200">
                    Masjid tidak ditemukan.
                </p>
                <p class="mt-1 text-xs text-stone-500 dark:text-stone-400">
                    Coba kata kunci nama masjid atau alamat yang berbeda.
                </p>
            </div>

            <!-- Pagination -->
            <nav
                v-if="mosques.links?.length > 3"
                class="flex flex-wrap items-center justify-center gap-2"
                aria-label="Navigasi halaman masjid"
            >
                <template v-for="(link, idx) in mosques.links" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        :class="[
                            'rounded-xl px-3.5 py-2 text-sm font-medium transition-colors',
                            link.active
                                ? 'bg-emerald-600 text-white'
                                : 'border border-stone-200/90 bg-white text-stone-700 hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-[#171E26] dark:text-stone-300 dark:hover:border-emerald-700 dark:hover:text-emerald-400',
                        ]"
                        v-html="link.label"
                    />
                    <span
                        v-else
                        class="rounded-xl px-3.5 py-2 text-sm text-stone-400 dark:text-stone-600"
                        v-html="link.label"
                    />
                </template>
            </nav>
        </div>
    </PublicLayout>
</template>
