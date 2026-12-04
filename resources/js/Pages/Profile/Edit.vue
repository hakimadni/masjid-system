<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});
</script>

<template>
    <Head title="Profil" />

    <AuthenticatedLayout>
        <template #header>
            <h2
                class="text-xl font-semibold leading-tight text-gray-800 dark:text-slate-100"
            >
                Profil
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                <div
                    class="border border-slate-200/80 bg-white p-4 shadow-sm sm:rounded-2xl sm:p-8 dark:border-slate-800 dark:bg-slate-900 transition-colors"
                >
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        class="max-w-xl"
                    />
                </div>

                <div
                    class="border border-slate-200/80 bg-white p-4 shadow-sm sm:rounded-2xl sm:p-8 dark:border-slate-800 dark:bg-slate-900 transition-colors"
                >
                    <UpdatePasswordForm class="max-w-xl" />
                </div>

                <div
                    class="border border-slate-200/80 bg-white p-4 shadow-sm sm:rounded-2xl sm:p-8 dark:border-slate-800 dark:bg-slate-900 transition-colors"
                >
                    <DeleteUserForm class="max-w-xl" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
