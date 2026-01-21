<script setup>
import LogisticsDashboardLayout from "@/components/layout/logistics/LogisticsDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Bell, CheckCircle } from 'lucide-vue-next'

const props = defineProps({
  notifications: {
    type: Object,
    default: () => ({ data: [] })
  },
  unreadCount: {
    type: Number,
    default: 0
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const markAllReadForm = useForm({})

const markAllAsRead = () => {
  markAllReadForm.post('/logistics/notifications/mark-all-read', {
    preserveScroll: true,
  })
}
</script>

<template>
  <LogisticsDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6 flex justify-between items-center">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Notifications</h1>
          <p class="text-gray-600 dark:text-gray-400">Stay updated with your orders and activities</p>
        </div>
        <Button
          v-if="unreadCount > 0"
          @click="markAllAsRead"
          :disabled="markAllReadForm.processing"
          variant="outline"
        >
          Mark All as Read
        </Button>
      </div>

      <!-- Filter -->
      <Card class="mb-6">
        <CardContent class="pt-6">
          <select
            v-model="filters.read"
            @change="router.visit(`/logistics/notifications${filters.read !== null ? '?read=' + filters.read : ''}`)"
            class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
          >
            <option :value="null">All Notifications</option>
            <option :value="false">Unread Only</option>
            <option :value="true">Read Only</option>
          </select>
        </CardContent>
      </Card>

      <!-- Notifications List -->
      <div class="space-y-4">
        <Card
          v-for="notification in notifications.data"
          :key="notification.id"
          class="hover:shadow-lg transition-shadow"
          :class="{ 'bg-blue-50 dark:bg-blue-900/20': !notification.is_read }"
        >
          <CardContent class="pt-6">
            <div class="flex items-start gap-4">
              <div class="w-10 h-10 rounded-full bg-[#F68B1E] flex items-center justify-center flex-shrink-0">
                <Bell class="h-5 w-5 text-white" />
              </div>
              <div class="flex-1">
                <div class="flex items-start justify-between">
                  <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white mb-1">{{ notification.title }}</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ notification.message }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-500 mt-2">
                      {{ new Date(notification.created_at).toLocaleString() }}
                    </p>
                  </div>
                  <div v-if="!notification.is_read" class="w-2 h-2 bg-[#F68B1E] rounded-full flex-shrink-0 mt-2"></div>
                </div>
                <Button
                  v-if="notification.action_url"
                  @click="router.visit(notification.action_url)"
                  variant="outline"
                  size="sm"
                  class="mt-3"
                >
                  View Details
                </Button>
              </div>
            </div>
          </CardContent>
        </Card>

        <Card v-if="notifications.data.length === 0">
          <CardContent class="pt-12 pb-12 text-center">
            <Bell class="h-16 w-16 mx-auto mb-4 text-gray-400" />
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No Notifications</h3>
            <p class="text-gray-500 dark:text-gray-400">You're all caught up!</p>
          </CardContent>
        </Card>
      </div>

      <!-- Pagination -->
      <div v-if="notifications.links && notifications.links.length > 3" class="mt-6 flex justify-center">
        <div class="flex gap-2">
          <Button
            v-for="link in notifications.links"
            :key="link.label"
            @click="link.url ? router.visit(link.url) : null"
            :disabled="!link.url"
            variant="outline"
            :class="{ 'bg-[#F68B1E] text-white': link.active }"
            v-html="link.label"
          />
        </div>
      </div>
    </div>
  </LogisticsDashboardLayout>
</template>

