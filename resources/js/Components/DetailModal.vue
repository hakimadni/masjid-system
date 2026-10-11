<template>
  <Modal :show="show" max-width="lg" @close="$emit('update:show', false)">
    <div class="p-6">
      <slot />

      <!-- Action buttons for Approve / Reject -->
      <div v-if="data && data.status === 'pending'" class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
        <SecondaryButton @click="reject" class="text-rose-600 hover:bg-rose-50 border-rose-200">
          Tolak (Reject)
        </SecondaryButton>
        <PrimaryButton @click="approve" class="bg-emerald-600 hover:bg-emerald-700">
          Setujui (Approve)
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