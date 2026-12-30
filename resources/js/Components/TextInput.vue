<script setup>
import { onMounted, ref } from 'vue';

const model = defineModel({
    type: String,
    required: true,
});

const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        class="rounded-xl border border-stone-300 bg-white text-stone-900 shadow-none placeholder:text-stone-400 focus:border-emerald-600 focus:ring-emerald-600 dark:border-slate-700 dark:bg-[#0F1419] dark:text-stone-100 dark:placeholder:text-stone-500 dark:focus:border-emerald-500 dark:focus:ring-emerald-500 transition-colors"
        v-model="model"
        ref="input"
    />
</template>
