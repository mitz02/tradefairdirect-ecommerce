<script setup>
import { computed } from 'vue'
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import { cn } from "@/lib/utils"

const props = defineProps({
  title: {
    type: String,
    required: true
  },
  value: {
    type: String,
    required: true
  },
  description: {
    type: String,
    required: true
  },
  icon: {
    type: Object,
    required: true
  },
  variant: {
    type: String,
    default: "default"
  }
})

const variantClasses = {
  default: {
    iconBg: "bg-gray-100 dark:bg-gray-700",
    iconColor: "text-muted-foreground",
  },
  "jumia-yellow": {
    iconBg: "bg-jumia-yellow/20",
    iconColor: "text-jumia-yellow",
  },
  "jumia-orange": {
    iconBg: "bg-jumia-orange/20",
    iconColor: "text-jumia-orange",
  },
  "jumia-red": {
    iconBg: "bg-jumia-red/20",
    iconColor: "text-jumia-red",
  },
  blue: {
    iconBg: "bg-blue-500/20",
    iconColor: "text-blue-500",
  },
  green: {
    iconBg: "bg-green-500/20",
    iconColor: "text-green-500",
  },
}

const currentClasses = computed(() => variantClasses[props.variant] || variantClasses.default)
</script>

<template>
  <Card class="shadow-md hover:shadow-lg transition-shadow duration-200 border bg-white dark:bg-gray-800 dark:border-gray-700">
    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
      <CardTitle class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ props.title }}</CardTitle>
      <div :class="cn('p-2 rounded-full', currentClasses.iconBg, 'dark:opacity-90')">
        <component :is="props.icon" :class="cn('h-4 w-4', currentClasses.iconColor)" />
      </div>
    </CardHeader>
    <CardContent>
      <div class="text-2xl font-bold text-gray-900 dark:text-gray-50">{{ props.value }}</div>
      <p class="text-xs text-muted-foreground dark:text-gray-400">{{ props.description }}</p>
    </CardContent>
  </Card>
</template>


