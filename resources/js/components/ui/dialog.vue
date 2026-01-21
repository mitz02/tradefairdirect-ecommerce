<script setup>
import {
  DialogRoot,
  DialogPortal,
  DialogOverlay,
} from "radix-vue"

const props = defineProps({
  open: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['update:open'])
</script>

<template>
  <DialogRoot 
    :open="open" 
    @update:open="(value) => emit('update:open', value)"
  >
    <DialogPortal>
      <DialogOverlay
        class="fixed inset-0 z-50 bg-black/80 data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0"
      />
      <slot />
    </DialogPortal>
  </DialogRoot>
</template>
