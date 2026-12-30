<script setup>
import { computed } from 'vue';

const emit = defineEmits(['update:checked']);

const props = defineProps({
    checked: {
        type: [Array, Boolean],
        required: true,
    },
    value: {
        default: null,
    },
});

const proxyChecked = computed({
    get() {
        return props.checked;
    },

    set(val) {
        emit('update:checked', val);
    },
});
</script>

<template>
    <input
        type="checkbox"
        :value="value"
        v-model="proxyChecked"
        class="rounded border-stone-300 text-emerald-600 shadow-none focus:ring-emerald-500 dark:border-slate-700 dark:bg-[#0F1419] dark:checked:bg-emerald-600 dark:focus:ring-offset-[#171E26]"
    />
</template>
