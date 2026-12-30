<template>
  <div @click="open" class="card cursor-pointer rounded-2xl border border-stone-200/90 bg-white p-4 shadow-sm hover:border-emerald-300 transition-colors dark:border-slate-800 dark:bg-[#171E26] dark:text-stone-100 dark:hover:border-emerald-700/60">
    <slot />
  </div>
</template>

<script>
export default {
  name: 'ClickableCard',
  methods: {
    open() {
      this.$emit('open')
    }
  }
}
</script>

<style scoped>
.card {
  display: flex;
  flex-direction: column;
}
</style>