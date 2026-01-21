<script setup>
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Bell, CheckCheck } from 'lucide-vue-next'

const props = defineProps({
  notifications: {
    type: Object,
    default: () => ({ data: [], links: [], meta: {} })
  }
})

const form = useForm({})

const markAllAsRead = () => {
  form.post('/buyer/notifications/mark-all-read', {
    preserveScroll: true,
  })
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6 flex justify-between items-center">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Notifications</h1>
          <p class="text-gray-600 dark:text-gray-400">Stay updated with your orders and activities</p>
        </div>
        <Button
          variant="outline"
          @click="markAllAsRead"
          :disabled="form.processing"
        >
          <CheckCheck class="h-4 w-4 mr-2" />
          Mark All as Read
        </Button>
      </div>

      <div v-if="notifications.data && notifications.data.length > 0" class="space-y-4">
        <Card
          v-for="notification in notifications.data"
          :key="notification.id"
          class="hover:shadow-lg transition-shadow cursor-pointer"
          :class="{ 'bg-blue-50 dark:bg-blue-900/20': !notification.is_read }"
          @click="notification.action_url && router.visit(notification.action_url)"
        >
          <CardContent class="pt-6">
            <div class="flex items-start gap-4">
              <div class="flex-1">
                <div class="flex items-center gap-2 mb-2">
                  <h3 class="font-semibold text-gray-900 dark:text-white">{{ notification.title }}</h3>
                  <div v-if="!notification.is_read" class="w-2 h-2 bg-[#F68B1E] rounded-full"></div>
                </div>
                <p class="text-gray-600 dark:text-gray-400 mb-2">{{ notification.message }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                  {{ new Date(notification.created_at).toLocaleString() }}
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <Card v-else>
        <CardContent class="pt-12 pb-12 text-center">
          <Bell class="h-16 w-16 mx-auto mb-4 text-gray-400" />
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No Notifications</h3>
          <p class="text-gray-500 dark:text-gray-400">You're all caught up!</p>
        </CardContent>
      </Card>

      <!-- Pagination -->
      <div v-if="notifications.links && notifications.links.length > 3" class="flex justify-center gap-2 mt-6">
        <Button
          v-for="link in notifications.links"
          :key="link.label"
          variant="outline"
          size="sm"
          :disabled="!link.url"
          :class="{ 'bg-[#F68B1E] text-white': link.active }"
          @click="link.url && router.visit(link.url)"
          v-html="link.label"
        />
      </div>
    </div>
  </BuyerDashboardLayout>
</template>

