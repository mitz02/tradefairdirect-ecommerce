<script setup>
import { router } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { toast } from "sonner"
import { Bell, Check, Trash2, CheckCheck } from 'lucide-vue-next'

const props = defineProps({
  notifications: {
    type: Object,
    default: () => ({ data: [], links: [], meta: {} })
  }
})

const formatDate = (dateString) => {
  const date = new Date(dateString)
  const now = new Date()
  const diff = now - date
  const minutes = Math.floor(diff / 60000)
  const hours = Math.floor(diff / 3600000)
  const days = Math.floor(diff / 86400000)

  if (minutes < 1) return 'Just now'
  if (minutes < 60) return `${minutes} minute${minutes > 1 ? 's' : ''} ago`
  if (hours < 24) return `${hours} hour${hours > 1 ? 's' : ''} ago`
  if (days < 7) return `${days} day${days > 1 ? 's' : ''} ago`
  return date.toLocaleDateString()
}

const getTypeColor = (type) => {
  const colors = {
    order: 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
    message: 'bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-300',
    review: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
    payout: 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    dispute: 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
    default: 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300',
  }
  return colors[type] || colors.default
}

const handleMarkAsRead = (id) => {
  router.post(`/vendor/messages/notifications/${id}/mark-read`, {}, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success("Notification marked as read.")
    }
  })
}

const handleMarkAllAsRead = () => {
  router.post('/vendor/messages/notifications/mark-all-read', {}, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success("All notifications marked as read.")
    }
  })
}

const handleDeleteNotification = (id) => {
  router.delete(`/vendor/messages/notifications/${id}`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.info("Notification deleted.")
    }
  })
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="flex justify-between items-center mb-6">
      <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-gray-50">Notifications</h2>
      <Button 
        v-if="notifications.data && notifications.data.some(n => !n.is_read)"
        variant="outline" 
        @click="handleMarkAllAsRead"
      >
        <CheckCheck class="h-4 w-4 mr-2" />
        Mark All as Read
      </Button>
    </div>

    <Card class="shadow-lg">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-gray-50">Your System Notifications</CardTitle>
        <CardDescription>View all your system notifications and alerts.</CardDescription>
      </CardHeader>
      <CardContent>
        <div v-if="notifications.data && notifications.data.length > 0" class="space-y-3">
          <div
            v-for="notification in notifications.data"
            :key="notification.id"
            class="flex items-start gap-4 p-4 border rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors"
            :class="{ 'bg-blue-50 dark:bg-blue-900/20': !notification.is_read }"
          >
            <div class="p-2 rounded-full bg-[#F68B1E]/10">
              <Bell class="h-5 w-5 text-[#F68B1E]" />
            </div>
            <div class="flex-1 min-w-0">
              <div class="flex items-start justify-between gap-2">
                <div class="flex-1">
                  <div class="flex items-center gap-2 mb-1">
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ notification.title }}</h3>
                    <span 
                      :class="['px-2 py-0.5 rounded text-xs font-medium', getTypeColor(notification.type)]"
                    >
                      {{ notification.type }}
                    </span>
                  </div>
                  <p class="text-sm text-gray-600 dark:text-gray-400">{{ notification.message }}</p>
                  <p class="text-xs text-gray-500 dark:text-gray-500 mt-2">
                    {{ formatDate(notification.created_at) }}
                  </p>
                </div>
                <div class="flex items-center gap-2">
                  <Button
                    v-if="!notification.is_read"
                    variant="ghost"
                    size="sm"
                    @click="handleMarkAsRead(notification.id)"
                    title="Mark as read"
                  >
                    <Check class="h-4 w-4" />
                  </Button>
                  <Button
                    variant="ghost"
                    size="sm"
                    @click="handleDeleteNotification(notification.id)"
                    title="Delete"
                    class="text-red-600 hover:text-red-700"
                  >
                    <Trash2 class="h-4 w-4" />
                  </Button>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div v-else class="text-center py-12 text-gray-500 dark:text-gray-400">
          <Bell class="h-12 w-12 mx-auto mb-4 text-gray-400" />
          <p>No notifications yet</p>
        </div>
      </CardContent>
    </Card>
  </VendorDashboardLayout>
</template>


