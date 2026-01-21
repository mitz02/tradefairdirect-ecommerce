<script setup>
import { computed, inject } from 'vue'
import { Circle } from 'lucide-vue-next'
import { cn } from "@/lib/utils"

const props = defineProps({
  value: {
    type: String,
    required: true
  },
  id: {
    type: String,
    default: ''
  },
  className: {
    type: String,
    default: ""
  },
  disabled: {
    type: Boolean,
    default: false
  }
})

const radioGroupValue = inject('radioGroupValue', computed(() => ''))

const isChecked = computed(() => radioGroupValue.value === props.value)

const handleClick = () => {
  if (!props.disabled && radioGroupValue.value !== props.value) {
    radioGroupValue.value = props.value
  }
}
</script>

<template>
  <label
    :for="id"
    :class="cn(
      'aspect-square h-4 w-4 rounded-full border border-primary text-primary ring-offset-background focus:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 cursor-pointer flex items-center justify-center',
      className,
      disabled && 'cursor-not-allowed opacity-50'
    )"
    @click="handleClick"
  >
    <input
      :id="id"
      type="radio"
      :value="value"
      :checked="isChecked"
      :disabled="disabled"
      class="sr-only"
      @change="handleClick"
    />
    <Circle v-if="isChecked" class="h-2.5 w-2.5 fill-current text-current" />
  </label>
</template>


