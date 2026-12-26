<script setup>
import { Head, Link } from "@inertiajs/vue3"
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import Table from "@/Components/ui/table/DataTable.vue"
import Card from "@/Components/ui/card/Card.vue"
import CardContent from "@/Components/ui/card/CardContent.vue"
import CardHeader from "@/Components/ui/card/CardHeader.vue"
import CardTitle from "@/Components/ui/card/CardTitle.vue"

defineProps({
    filters: Object,
    logs: Object,
    actions: Array,
})
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Audit Log" />

        <Card>
            <CardHeader>
                <CardTitle>Riwayat Aktivitas</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="overflow-x-auto">
                    <Table :data="logs.data">
                        <template #mobile-card="{ item }">
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800/70">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="font-semibold text-slate-900 dark:text-slate-100">{{ item.action }}</p>
                                    <span class="text-xs text-slate-500 dark:text-slate-400">{{ item.created_at }}</span>
                                </div>
                                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ item.entity_type }} #{{ item.entity_id }}</p>
                                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ item.user_name }} • IP: {{ item.ip_address ?? '-' }}</p>
                            </div>
                        </template>
                        <thead>
                            <tr>
                                <th class="px-4 py-2 text-left">Waktu</th>
                                <th class="px-4 py-2 text-left">Aksi</th>
                                <th class="px-4 py-2 text-left">Entitas</th>
                                <th class="px-4 py-2 text-left">Pengguna</th>
                                <th class="px-4 py-2 text-left">Alamat IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="log in logs.data" :key="log.id" class="border-t">
                                <td class="px-4 py-2">{{ log.created_at }}</td>
                                <td class="px-4 py-2">{{ log.action }}</td>
                                <td class="px-4 py-2">{{ log.entity_type }} #{{ log.entity_id }}</td>
                                <td class="px-4 py-2">{{ log.user_name }}</td>
                                <td class="px-4 py-2">{{ log.ip_address ?? '-' }}</td>
                            </tr>
                            <tr v-if="!logs.data.length">
                                <td colspan="5" class="px-4 py-8 text-center text-gray-500">Belum ada riwayat aktivitas</td>
                            </tr>
                        </tbody>
                    </Table>
                </div>
            </CardContent>
        </Card>
    </AuthenticatedLayout>
</template>