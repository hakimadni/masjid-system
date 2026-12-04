<script setup>
import { ref, watch } from "vue"
import Dialog from "@/Components/ui/dialog/Dialog.vue"
import ConfirmDialog from "@/Components/ui/dialog/ConfirmDialog.vue"
import Button from "@/Components/ui/button/Button.vue"

const props = defineProps({
  open: { type: Boolean, required: true },
  title: { type: String, default: "Detail" },
  subtitle: { type: String, default: "" },
  canEdit: { type: Boolean, default: true },
  canDelete: { type: Boolean, default: true },
  processing: { type: Boolean, default: false },
  deleteDescription: { type: String, default: "Data ini akan dihapus permanen. Lanjutkan?" },
})

const emit = defineEmits(["update:open", "save", "delete", "edit-start", "edit-cancel"])

const editing = ref(false)
const confirmOpen = ref(false)

watch(() => props.open, (value) => {
  if (!value) {
    editing.value = false
    confirmOpen.value = false
  }
})

const startEdit = () => { editing.value = true; emit("edit-start") }
const cancelEdit = () => { editing.value = false; emit("edit-cancel") }
const close = () => emit("update:open", false)

// Parent calls this via template ref after a successful save.
defineExpose({ stopEditing: () => { editing.value = false } })
</script>

<template>
  <Dialog :open="open" @update:open="(v) => emit('update:open', v)">
    <div class="max-h-[85vh] overflow-y-auto p-5 text-slate-900 dark:text-slate-100">
      <div class="pr-10">
        <p class="text-base font-semibold text-slate-900 dark:text-white">{{ editing ? `Ubah ${title}` : title }}</p>
        <p v-if="subtitle && !editing" class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ subtitle }}</p>
      </div>

      <div class="mt-4">
        <form v-if="editing" class="space-y-3" @submit.prevent="emit('save')">
          <slot name="edit" />
          <div class="flex justify-end gap-2 pt-2">
            <Button variant="outline" type="button" :disabled="processing" @click="cancelEdit">Batal</Button>
            <Button type="submit" :disabled="processing">{{ processing ? "Menyimpan..." : "Simpan Perubahan" }}</Button>
          </div>
        </form>

        <template v-else>
          <slot name="view" />
          <div class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 dark:border-slate-800 pt-4">
            <Button v-if="canDelete" variant="outline" class="text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40 dark:border-rose-900/50" @click="confirmOpen = true">Hapus</Button>
            <span v-else />
            <div class="flex gap-2">
              <Button variant="outline" @click="close">Tutup</Button>
              <Button v-if="canEdit" @click="startEdit">Ubah</Button>
            </div>
          </div>
        </template>
      </div>
    </div>

    <ConfirmDialog
      :open="confirmOpen"
      title="Konfirmasi Hapus"
      :description="deleteDescription"
      confirm-text="Hapus"
      cancel-text="Batal"
      :processing="processing"
      :danger="true"
      @update:open="confirmOpen = $event"
      @cancel="confirmOpen = false"
      @confirm="emit('delete')"
    />
  </Dialog>
</template>
