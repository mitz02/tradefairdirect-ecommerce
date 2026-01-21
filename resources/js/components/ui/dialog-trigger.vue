<script setup>
import { Trigger as DialogTrigger } from "radix-vue"
</script>

<template>
  <DialogTrigger v-bind="$attrs">
    <slot />
  </DialogTrigger>
</template>


