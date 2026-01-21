<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Bell, CheckCircle, Circle, CheckCheck } from 'lucide-vue-next'

const props = defineProps({
  notifications: {
    type: Object,
    default: () => ({})
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const filterForm = useForm({
  read_status: props.filters.read_status || '',
})

const applyFilters = () => {
  filterForm.get('/admin/notifications', {
    preserveState: true,
    preserveScroll: true,
  })
}

const markAsRead = (notificationId) => {
  router.post(`/admin/notifications/${notificationId}/mark-read`, {}, {
    preserveScroll: true,
  })
}

const markAllAsRead = () => {
  router.post('/admin/notifications/mark-all-read', {}, {
    preserveScroll: true,
  })
}

const getTypeColor = (type) => {
  const colors = {
    'new_vendor': 'bg-blue-100 text-blue-800',
    'new_order': 'bg-green-100 text-green-800',
    'payout_request': 'bg-yellow-100 text-yellow-800',
    'dispute': 'bg-red-100 text-red-800',
  }
  return colors[type] || 'bg-gray-100 text-gray-800'
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Notifications</h1>
          <p class="text-gray-600 dark:text-gray-400">Manage your notifications</p>
        </div>
        <Button @click="markAllAsRead" variant="outline">
          <CheckCheck class="h-4 w-4 mr-2" />
          Mark All as Read
        </Button>
      </div>

      <Card class="mb-6">
        <CardContent class="pt-6">
          <div class="flex gap-4">
            <select
              v-model="filterForm.read_status"
              @change="applyFilters"
              class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
            >
              <option value="">All Notifications</option>
              <option value="read">Read</option>
              <option value="unread">Unread</option>
            </select>
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>All Notifications ({{ notifications.total || 0 }})</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="space-y-3">
            <div
              v-for="notification in notifications.data"
              :key="notification.id"
              :class="[
                'p-4 rounded-lg border',
                notification.is_read ? 'bg-gray-50 dark:bg-gray-800 border-gray-200 dark:border-gray-700' : 'bg-white dark:bg-gray-900 border-[#F68B1E]'
              ]"
            >
              <div class="flex items-start justify-between">
                <div class="flex-1">
                  <div class="flex items-center gap-2 mb-2">
                    <Bell class="h-4 w-4 text-[#F68B1E]" />
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ notification.title }}</h3>
                    <span v-if="notification.type" :class="['px-2 py-1 rounded-full text-xs font-medium', getTypeColor(notification.type)]">
                      {{ notification.type }}
                    </span>
                  </div>
                  <p class="text-gray-600 dark:text-gray-400 mb-2">{{ notification.message }}</p>
                  <p class="text-xs text-gray-500">{{ new Date(notification.created_at).toLocaleString() }}</p>
                </div>
                <div class="flex items-center gap-2 ml-4">
                  <Button
                    v-if="!notification.is_read"
                    @click="markAsRead(notification.id)"
                    variant="ghost"
                    size="sm"
                    class="text-green-600"
                  >
                    <CheckCircle class="h-4 w-4" />
                  </Button>
                  <Button
                    v-if="notification.link"
                    @click="router.visit(notification.link)"
                    variant="outline"
                    size="sm"
                  >
                    View
                  </Button>
                </div>
              </div>
            </div>
            <div v-if="notifications.data && notifications.data.length === 0" class="text-center py-8 text-gray-500">
              No notifications found
            </div>
          </div>

          <div v-if="notifications.links && notifications.links.length > 3" class="mt-4 flex justify-center">
            <div class="flex gap-2">
              <Button
                v-for="link in notifications.links"
                :key="link.label"
                @click="link.url ? router.visit(link.url) : null"
                :disabled="!link.url"
                variant="outline"
                size="sm"
                :class="link.active ? 'bg-[#F68B1E] text-white' : ''"
                v-html="link.label"
              />
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

