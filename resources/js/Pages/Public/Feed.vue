<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    events: Array,
    announcements: Array,
    followedMosques: Array,
    recommendedMosques: Array,
});
</script>

<template>
    <Head title="Feed Komunitas" />
    <div class="min-h-screen bg-slate-50">
        <header class="bg-slate-900 text-white p-6 shadow-md">
            <div class="container mx-auto flex items-center justify-between">
                <Link href="/" class="text-xl font-bold text-emerald-400">MasjidOS</Link>
                <div class="flex gap-4">
                    <Link href="/social/explore" class="text-emerald-100 hover:text-white">Cari Masjid</Link>
                    <Link href="/login" class="text-emerald-100 hover:text-white">Login</Link>
                </div>
            </div>
        </header>

        <main class="container mx-auto py-12 px-6">
            <div class="flex flex-col md:flex-row gap-8">
                <!-- Sidebar -->
                <div class="w-full md:w-1/3 space-y-8">
                    <!-- Followed Mosques -->
                    <div class="bg-white rounded-xl shadow p-6">
                        <h3 class="text-lg font-bold text-slate-800 mb-4">Masjid yang Diikuti</h3>
                        <ul v-if="followedMosques?.length" class="space-y-3">
                            <li v-for="m in followedMosques" :key="m.id" class="flex flex-col border-b pb-2">
                                <span class="font-semibold text-slate-700">{{ m.name }}</span>
                                <span class="text-xs text-slate-500">{{ m.address }}</span>
                            </li>
                        </ul>
                        <p v-else class="text-sm text-slate-500">Anda belum mengikuti masjid apa pun.</p>
                    </div>

                    <!-- Recommended Mosques -->
                    <div class="bg-white rounded-xl shadow p-6">
                        <h3 class="text-lg font-bold text-slate-800 mb-4">Masjid Rekomendasi</h3>
                        <ul v-if="recommendedMosques?.length" class="space-y-3">
                            <li v-for="m in recommendedMosques" :key="m.id" class="flex flex-col border-b pb-2">
                                <span class="font-semibold text-slate-700">{{ m.name }}</span>
                                <span class="text-xs text-slate-500">{{ m.address }}</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Feed Content -->
                <div class="w-full md:w-2/3 space-y-6">
                    <h2 class="text-2xl font-extrabold text-slate-800 mb-6">Feed Kegiatan & Pengumuman</h2>
                    
                    <div v-if="!events?.length && !announcements?.length" class="text-center py-10 bg-white rounded-xl shadow">
                        <p class="text-slate-500">Belum ada aktivitas. Silakan cari dan ikuti masjid di sekitar Anda.</p>
                        <Link href="/social/explore" class="mt-4 inline-block bg-emerald-600 text-white px-4 py-2 rounded">Mulai Eksplorasi</Link>
                    </div>

                    <!-- Mixed feed presentation (simplified for demo: events first, then announcements) -->
                    <div v-for="event in events" :key="'evt-'+event.id" class="bg-white rounded-xl shadow p-6 border-l-4 border-emerald-500">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold text-emerald-600 uppercase tracking-wide">Kajian / Acara</span>
                            <span class="text-xs text-slate-400">{{ new Date(event.start_at).toLocaleString('id-ID') }}</span>
                        </div>
                        <h3 class="text-xl font-bold text-slate-800">{{ event.title }}</h3>
                        <p class="text-sm text-emerald-600 font-medium mb-3">📍 {{ event.mosque?.name }} ({{ event.location }})</p>
                        <p class="text-slate-600 line-clamp-3">{{ event.description }}</p>
                    </div>

                    <div v-for="ann in announcements" :key="'ann-'+ann.id" class="bg-white rounded-xl shadow p-6 border-l-4 border-blue-500">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold text-blue-600 uppercase tracking-wide">Pengumuman</span>
                            <span class="text-xs text-slate-400">{{ new Date(ann.published_at).toLocaleString('id-ID') }}</span>
                        </div>
                        <h3 class="text-xl font-bold text-slate-800">{{ ann.title }}</h3>
                        <p class="text-sm text-emerald-600 font-medium mb-3">Dari: {{ ann.mosque?.name }}</p>
                        <p class="text-slate-600 line-clamp-3">{{ ann.excerpt || ann.content }}</p>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
