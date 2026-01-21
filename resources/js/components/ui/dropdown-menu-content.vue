<script setup>
import { inject, watch, onMounted, onUnmounted, ref, nextTick } from 'vue'
import { Teleport } from 'vue'
import { cn } from '@/lib/utils'

const props = defineProps({
  align: {
    type: String,
    default: 'start'
  },
  class: {
    type: String,
    default: ''
  }
})

const dropdownMenu = inject('dropdownMenu')
const contentRef = ref(null)
const position = ref({ top: 0, left: 0 })

const updatePosition = () => {
  nextTick(() => {
    if (contentRef.value && dropdownMenu) {
      // Find the trigger element that's a sibling or in the same dropdown context
      // We'll look for the closest trigger element
      const allTriggers = Array.from(document.querySelectorAll('[data-dropdown-trigger]'))
      
      // Find the trigger that's most recently clicked or visible
      let trigger = null
      for (let i = allTriggers.length - 1; i >= 0; i--) {
        const t = allTriggers[i]
        if (t.offsetParent !== null) { // Check if visible
          trigger = t
          break
        }
      }
      
      if (trigger) {
        const rect = trigger.getBoundingClientRect()
        const contentWidth = contentRef.value.offsetWidth || 200
        
        if (props.align === 'end') {
          position.value = {
            top: rect.bottom + 4,
            left: Math.max(4, rect.right - contentWidth)
          }
        } else {
          position.value = {
            top: rect.bottom + 4,
            left: Math.min(rect.left, window.innerWidth - contentWidth - 4)
          }
        }
      }
    }
  })
}

watch(() => dropdownMenu?.isOpen.value, (isOpen) => {
  if (isOpen) {
    updatePosition()
  }
})

const handleClickOutside = (e) => {
  if (dropdownMenu && dropdownMenu.isOpen.value) {
    const target = e.target
    if (!target.closest('[data-dropdown-menu]') && !target.closest('[data-dropdown-trigger]')) {
      dropdownMenu.closeMenu()
    }
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside, true)
  window.addEventListener('scroll', updatePosition, true)
  window.addEventListener('resize', updatePosition)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside, true)
  window.removeEventListener('scroll', updatePosition, true)
  window.removeEventListener('resize', updatePosition)
})
</script>

<template>
  <Teleport to="body">
    <div
      v-if="dropdownMenu && dropdownMenu.isOpen.value"
      ref="contentRef"
      data-dropdown-menu
      :class="cn(
        'z-50 min-w-[8rem] overflow-hidden rounded-md border bg-white dark:bg-gray-900 p-1 text-popover-foreground shadow-lg',
        props.class
      )"
      :style="{
        position: 'fixed',
        top: position.top + 'px',
        left: position.left + 'px',
        pointerEvents: 'auto'
      }"
    >
      <slot />
    </div>
  </Teleport>
</template>


