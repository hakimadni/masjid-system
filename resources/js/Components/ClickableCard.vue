<template>
  <div @click="open" class="card cursor-pointer rounded-xl border border-slate-200 bg-white p-4 transition-colors dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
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
:global(.dark) .card {
  background-color: #0f172a !important;
  border-color: #1e293b !important;
  color: #f1f5f9 !important;
}
</style>