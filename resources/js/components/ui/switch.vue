<script setup>
import { defineProps, defineEmits, ref, watch } from "vue"

const props = defineProps({
  modelValue: {
    type: Boolean,
    default: false
  },
  disabled: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(["update:modelValue"])

// local reactive state
const isChecked = ref(props.modelValue)

// watch for external changes
watch(
  () => props.modelValue,
  (val) => {
    isChecked.value = val
  }
)

// toggle function
const toggle = () => {
  if (!props.disabled) {
    isChecked.value = !isChecked.value
    emit("update:modelValue", isChecked.value)
  }
}
</script>

<template>
  <button
    type="button"
    :class="[
      'relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full transition-colors focus:outline-none',
      isChecked ? 'bg-green-500' : 'bg-gray-300',
      props.disabled ? 'opacity-50 cursor-not-allowed' : ''
    ]"
    @click="toggle"
  >
    <span
      class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition-transform"
      :class="isChecked ? 'translate-x-5' : 'translate-x-0'"
    ></span>
  </button>
</template>
