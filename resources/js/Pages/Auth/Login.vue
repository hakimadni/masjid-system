<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login', undefined, false), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Masuk" />

        <div class="mb-6 text-center">
            <h1 class="text-xl font-bold tracking-tight text-stone-900 dark:text-stone-100">
                Masuk Pengurus DKM
            </h1>
            <p class="mt-1.5 text-sm text-stone-600 dark:text-stone-400">
                Kelola administrasi, keuangan, dan kegiatan masjid dengan tenang dan amanah.
            </p>
        </div>

        <div
            v-if="status"
            class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-400"
        >
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <InputLabel for="email" value="Email" class="text-stone-700 dark:text-stone-300" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1.5 block w-full rounded-xl border-stone-200/90 bg-white text-stone-900 focus:border-emerald-600 focus:ring-emerald-600 dark:border-slate-700 dark:bg-[#0F1419] dark:text-stone-100 dark:focus:border-emerald-500 dark:focus:ring-emerald-500"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="password" value="Kata Sandi" class="text-stone-700 dark:text-stone-300" />

                <TextInput
                    id="password"
                    type="password"
                    class="mt-1.5 block w-full rounded-xl border-stone-200/90 bg-white text-stone-900 focus:border-emerald-600 focus:ring-emerald-600 dark:border-slate-700 dark:bg-[#0F1419] dark:text-stone-100 dark:focus:border-emerald-500 dark:focus:ring-emerald-500"
                    v-model="form.password"
                    required
                    autocomplete="current-password"
                />

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div class="flex items-center justify-between pt-1">
                <label class="flex items-center">
                    <Checkbox name="remember" v-model:checked="form.remember" />
                    <span class="ms-2 text-sm text-stone-600 dark:text-stone-400">
                        Ingat saya
                    </span>
                </label>

                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="rounded-md text-sm font-medium text-emerald-700 hover:text-emerald-600 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2 dark:text-emerald-400 dark:hover:text-emerald-300 dark:focus:ring-offset-[#171E26]"
                >
                    Lupa kata sandi?
                </Link>
            </div>

            <div class="pt-2">
                <PrimaryButton
                    class="w-full justify-center rounded-xl bg-emerald-600 py-2.5 text-sm font-semibold normal-case tracking-normal text-white hover:bg-emerald-700 focus:bg-emerald-700 active:bg-emerald-700 focus:ring-emerald-600 dark:bg-emerald-600 dark:hover:bg-emerald-500 dark:focus:ring-offset-[#171E26] transition-colors"
                    :class="{ 'opacity-50': form.processing }"
                    :disabled="form.processing"
                >
                    Masuk
                </PrimaryButton>
            </div>
        </form>

        <div class="mt-6 border-t border-stone-200/80 pt-4 text-center dark:border-slate-800">
            <Link
                href="/portal"
                class="text-sm font-medium text-stone-600 hover:text-emerald-700 dark:text-stone-400 dark:hover:text-emerald-400 transition-colors"
            >
                &larr; Kembali ke Portal Masjid
            </Link>
        </div>
    </GuestLayout>
</template>
