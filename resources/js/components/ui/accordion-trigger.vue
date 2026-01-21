<script setup>
import { inject, computed } from 'vue'
import { ChevronDown } from 'lucide-vue-next'
import { cn } from "@/lib/utils"

const props = defineProps({
  className: {
    type: String,
    default: ""
  }
})

const accordion = inject('accordion', null)
const accordionItem = inject('accordionItem', null)

const isOpen = computed(() => accordionItem?.isOpen.value || false)

const handleClick = () => {
  accordion?.toggleItem(accordionItem.value)
}
</script>

<template>
  <button
    :class="cn(
      'flex flex-1 items-center justify-between py-4 font-medium transition-all hover:underline',
      isOpen && '[&>svg]:rotate-180',
      className
    )"
    @click="handleClick"
  >
    <slot />
    <ChevronDown class="h-4 w-4 shrink-0 transition-transform duration-200" />
  </button>
</template>
