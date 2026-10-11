<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    mosques: Object,
    filters: Object,
});

const search = ref(props.filters?.search || '');

const handleSearch = () => {
    router.get('/social/explore', { search: search.value }, { preserveState: true, replace: true });
};
</script>

<template>
    <Head title="Eksplorasi Masjid" />
    <div class="min-h-screen bg-slate-50">
        <header class="bg-slate-900 text-white p-6 shadow-md">
            <div class="container mx-auto flex items-center justify-between">
                <Link href="/" class="text-xl font-bold text-emerald-400">MasjidOS</Link>
                <div class="flex gap-4">
                    <Link href="/social/feed" class="text-emerald-100 hover:text-white">Feed Komunitas</Link>
                    <Link href="/login" class="text-emerald-100 hover:text-white">Login</Link>
                </div>
            </div>
        </header>

        <main class="container mx-auto py-12 px-6">
            <div class="text-center max-w-xl mx-auto mb-10">
                <h1 class="text-3xl font-extrabold text-slate-800 mb-4">Cari & Temukan Masjid</h1>
                <p class="text-slate-600 mb-6">Temukan masjid di sekitar Anda dan ikuti untuk mendapatkan update kegiatan secara berkala.</p>
                <div class="flex gap-2">
                    <input 
                        type="text" 
                        v-model="search" 
                        @keyup.enter="handleSearch"
                        placeholder="Nama masjid atau alamat..." 
                        class="flex-1 border rounded-lg px-4 py-2 text-slate-800"
                    />
                    <button @click="handleSearch" class="bg-emerald-600 text-white px-6 py-2 rounded-lg font-semibold hover:bg-emerald-500">
                        Cari
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div v-for="m in mosques.data" :key="m.id" class="bg-white rounded-xl shadow p-6 border flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-4 mb-4">
                            <div class="w-12 h-12 bg-emerald-100 rounded-full flex items-center justify-center font-bold text-emerald-600">
                                {{ m.name.charAt(0) }}
                            </div>
                            <div>
                                <h3 class="font-bold text-slate-800 text-lg">{{ m.name }}</h3>
                                <p class="text-xs text-slate-400">{{ m.followers_count }} Pengikut</p>
                            </div>
                        </div>
                        <p class="text-sm text-slate-600 mb-4">{{ m.address || 'Alamat belum diatur' }}</p>
                    </div>

                    <div class="mt-4 border-t pt-4 flex justify-between items-center">
                        <Link :href="`/social/follow/${m.id}`" method="post" as="button" class="text-sm px-4 py-2 rounded font-semibold transition"
                            :class="m.is_following ? 'bg-slate-200 text-slate-700' : 'bg-emerald-600 text-white hover:bg-emerald-500'">
                            {{ m.is_following ? 'Mengikuti' : 'Ikuti' }}
                        </Link>
                        <a :href="`/portal`" class="text-sm text-emerald-600 font-semibold hover:underline">
                            Lihat Info
                        </a>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
