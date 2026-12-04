<template>
  <Modal :show="show" max-width="lg" @close="$emit('update:show', false)">
    <div class="p-6 text-slate-900 dark:text-slate-100">
      <slot />

      <!-- Action buttons for Setujui / Tolak -->
      <div v-if="data && data.status === 'pending'" class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-3">
        <SecondaryButton @click="reject" class="text-rose-600 hover:bg-rose-50 border-rose-200 dark:text-rose-400 dark:hover:bg-rose-950/40 dark:border-rose-900/50">
          Tolak
        </SecondaryButton>
        <PrimaryButton @click="approve" class="bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-600 dark:hover:bg-emerald-500">
          Setujui
        </PrimaryButton>
      </div>
    </div>
  </Modal>
</template>

<script>
import Modal from '@/Components/Modal.vue'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

export default {
  name: 'DetailModal',
  components: { Modal, PrimaryButton, SecondaryButton },
  props: {
    show: { type: Boolean, default: false },
    data: { type: Object, default: () => ({}) }
  },
  emits: ['update:show', 'approve', 'reject'],
  methods: {
    approve() { this.$emit('approve'); this.$emit('update:show', false) },
    reject() { this.$emit('reject'); this.$emit('update:show', false) }
  }
}
</script>

<style scoped>
/* optional modal styling overrides */
</style>