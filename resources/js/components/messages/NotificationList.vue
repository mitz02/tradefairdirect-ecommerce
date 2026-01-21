<script setup>
import { Bell, CheckCircle, Trash2 } from 'lucide-vue-next'
import Button from "@/components/ui/button.vue"
import { cn } from "@/lib/utils"

defineProps({
  notifications: {
    type: Array,
    required: true
  },
  onMarkAsRead: {
    type: Function,
    required: true
  },
  onDelete: {
    type: Function,
    required: true
  }
})

const getIcon = (type) => {
  switch (type) {
    case "info":
      return Bell
    case "warning":
      return Bell
    case "success":
      return CheckCircle
    case "error":
      return Bell
    default:
      return Bell
  }
}

const getIconClass = (type) => {
  switch (type) {
    case "info":
      return "h-5 w-5 text-blue-500"
    case "warning":
      return "h-5 w-5 text-jumia-orange"
    case "success":
      return "h-5 w-5 text-green-500"
    case "error":
      return "h-5 w-5 text-jumia-red"
    default:
      return "h-5 w-5 text-gray-500"
  }
}
</script>

<template>
  <div class="grid gap-4">
    <p v-if="notifications.length === 0" class="text-muted-foreground text-center py-8">No new notifications.</p>
    <div
      v-for="notification in notifications"
      :key="notification.id"
      :class="cn(
        'flex items-start gap-4 p-4 rounded-lg border shadow-sm transition-all',
        !notification.read ? 'bg-blue-50 dark:bg-blue-950 border-blue-200 dark:border-blue-800' : 'bg-white dark:bg-gray-800'
      )"
    >
      <div class="flex-shrink-0 mt-1">
        <component :is="getIcon(notification.type)" :class="getIconClass(notification.type)" />
      </div>
      <div class="flex-1">
        <p :class="cn('font-medium', !notification.read ? 'text-gray-900 dark:text-gray-50' : 'text-gray-700 dark:text-gray-300')">
          {{ notification.message }}
        </p>
        <p class="text-xs text-muted-foreground mt-1">{{ notification.timestamp }}</p>
      </div>
      <div class="flex-shrink-0 flex gap-1">
        <Button v-if="!notification.read" variant="ghost" size="icon" @click="() => onMarkAsRead(notification.id)" title="Mark as read">
          <CheckCircle class="h-4 w-4 text-green-600" />
        </Button>
        <Button variant="ghost" size="icon" @click="() => onDelete(notification.id)" title="Delete notification">
          <Trash2 class="h-4 w-4 text-jumia-red" />
        </Button>
      </div>
    </div>
  </div>
</template>


