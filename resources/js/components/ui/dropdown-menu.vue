<script setup>
import { provide, ref, watch } from 'vue'

const props = defineProps({
  open: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['update:open'])

const isOpen = ref(props.open || false)

watch(() => props.open, (newVal) => {
  isOpen.value = newVal
})

const openMenu = () => {
  isOpen.value = true
  emit('update:open', true)
}

const closeMenu = () => {
  isOpen.value = false
  emit('update:open', false)
}

provide('dropdownMenu', {
  isOpen,
  openMenu,
  closeMenu
})
</script>

<template>
  <div class="relative">
    <slot />
  </div>
</template>


