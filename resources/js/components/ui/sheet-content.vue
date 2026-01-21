<script setup>
import { inject, onMounted, onUnmounted } from 'vue'
import { Teleport } from 'vue'
import { X } from 'lucide-vue-next'
import { cn } from '@/lib/utils'

const props = defineProps({
  side: {
    type: String,
    default: 'right'
  },
  class: {
    type: String,
    default: ''
  }
})

const sheet = inject('sheet')

const sideClasses = {
  top: 'inset-x-0 top-0 border-b',
  bottom: 'inset-x-0 bottom-0 border-t',
  left: 'inset-y-0 left-0 h-full w-3/4 border-r sm:max-w-sm',
  right: 'inset-y-0 right-0 h-full w-3/4 border-l sm:max-w-sm'
}

const handleEscape = (e) => {
  if (e.key === 'Escape' && sheet && sheet.isOpen.value) {
    sheet.closeSheet()
  }
}

onMounted(() => {
  document.addEventListener('keydown', handleEscape)
})

onUnmounted(() => {
  document.removeEventListener('keydown', handleEscape)
})
</script>

<template>
  <Teleport to="body">
    <template v-if="sheet && sheet.isOpen.value">
      <div
        class="fixed inset-0 z-50 bg-black/80"
        @click="sheet.closeSheet()"
      />
      <div
        :class="cn(
          'fixed z-50 gap-4 bg-background p-6 shadow-lg transition ease-in-out',
          sideClasses[props.side] || sideClasses.right,
          props.class
        )"
      >
        <slot />
        <button
          class="absolute right-4 top-4 rounded-sm opacity-70 ring-offset-background transition-opacity hover:opacity-100 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:pointer-events-none"
          @click="sheet.closeSheet()"
        >
          <X class="h-4 w-4" />
          <span class="sr-only">Close</span>
        </button>
      </div>
    </template>
  </Teleport>
</template>


