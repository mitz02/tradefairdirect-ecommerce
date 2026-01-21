<script setup>
import { inject } from 'vue'
import { cn } from '@/lib/utils'

const props = defineProps({
  class: {
    type: String,
    default: ''
  },
  inset: {
    type: Boolean,
    default: false
  }
})

const dropdownMenu = inject('dropdownMenu')

const handleClick = () => {
  if (dropdownMenu) {
    dropdownMenu.closeMenu()
  }
}
</script>

<template>
  <div
    :class="cn(
      'relative flex cursor-pointer select-none items-center rounded-sm px-2 py-1.5 text-sm outline-none transition-colors focus:bg-accent focus:text-accent-foreground hover:bg-gray-50 dark:hover:bg-gray-800',
      props.inset && 'pl-8',
      props.class
    )"
    @click.stop="handleClick"
    style="pointer-events: auto;"
  >
    <slot />
  </div>
</template>


