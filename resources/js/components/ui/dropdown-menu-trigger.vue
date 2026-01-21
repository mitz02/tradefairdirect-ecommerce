<script setup>
import { inject, ref } from 'vue'

const props = defineProps({
  asChild: {
    type: Boolean,
    default: false
  }
})

const dropdownMenu = inject('dropdownMenu')
const triggerRef = ref(null)

const handleClick = (e) => {
  e.preventDefault()
  e.stopPropagation()
  
  if (dropdownMenu) {
    if (dropdownMenu.isOpen.value) {
      dropdownMenu.closeMenu()
    } else {
      dropdownMenu.openMenu()
    }
  }
}
</script>

<template>
  <div ref="triggerRef" data-dropdown-trigger @click="handleClick" class="cursor-pointer inline-block" style="pointer-events: auto; z-index: 10;">
    <slot />
  </div>
</template>


