<script setup>
import { computed, ref, onMounted } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { Bell, CircleUser } from "lucide-vue-next"
import Button from "@/components/ui/button.vue"
import DropdownMenu from "@/components/ui/dropdown-menu.vue"
import DropdownMenuContent from "@/components/ui/dropdown-menu-content.vue"
import DropdownMenuItem from "@/components/ui/dropdown-menu-item.vue"
import DropdownMenuLabel from "@/components/ui/dropdown-menu-label.vue"
import DropdownMenuSeparator from "@/components/ui/dropdown-menu-separator.vue"
import DropdownMenuTrigger from "@/components/ui/dropdown-menu-trigger.vue"
import ThemeToggle from "./ThemeToggle.vue"

const page = usePage()
const notifications = ref([])
const unreadCount = computed(() => page.props.vendorNotifications?.unreadCount || 0)

// Fetch notifications
const fetchNotifications = async () => {
  try {
    const response = await fetch('/vendor/messages/notifications?limit=5', {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      credentials: 'same-origin',
    })
    if (response.ok) {
      const data = await response.json()
      notifications.value = data.notifications || []
    }
  } catch (error) {
    console.error('Failed to fetch notifications:', error)
  }
}

onMounted(() => {
  fetchNotifications()
  // Refresh notifications every 30 seconds
  setInterval(fetchNotifications, 30000)
})

const formatTime = (dateString) => {
  if (!dateString) return ''
  const date = new Date(dateString)
  const now = new Date()
  const diff = now - date
  const minutes = Math.floor(diff / 60000)
  const hours = Math.floor(diff / 3600000)
  const days = Math.floor(diff / 86400000)

  if (minutes < 1) return 'Just now'
  if (minutes < 60) return `${minutes}m ago`
  if (hours < 24) return `${hours}h ago`
  if (days < 7) return `${days}d ago`
  return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
}

const handleNotificationClick = (notification) => {
  const actionUrl = notification.data?.action_url || '/vendor/messages/notifications'
  router.visit(actionUrl)
}
</script>

<template>
  <header class="flex h-14 lg:h-[60px] items-center gap-4 border-b bg-white px-6 dark:bg-gray-950 shadow-sm">
    <div class="flex-1">
      <h1 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Vendor Dashboard</h1>
    </div>
    <ThemeToggle />
    <DropdownMenu>
      <DropdownMenuTrigger as-child>
        <Button variant="ghost" size="icon" class="relative hover:bg-gray-100 dark:hover:bg-gray-800">
          <Bell class="h-5 w-5 text-gray-700 dark:text-gray-300" />
          <span v-if="unreadCount > 0" class="absolute -top-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full bg-[#F68B1E] text-xs text-white font-semibold">
            {{ unreadCount > 9 ? '9+' : unreadCount }}
          </span>
          <span class="sr-only">Toggle notifications</span>
        </Button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end" class="w-80 shadow-lg max-h-[500px] overflow-y-auto">
        <DropdownMenuLabel>Notifications</DropdownMenuLabel>
        <DropdownMenuSeparator />
        <template v-if="notifications.length > 0">
          <DropdownMenuItem
            v-for="notification in notifications"
            :key="notification.id"
            @click="handleNotificationClick(notification)"
            class="flex flex-col items-start gap-1 hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer"
          >
            <span :class="!notification.is_read ? 'font-semibold text-gray-900 dark:text-gray-50' : 'text-gray-600 dark:text-gray-400'">
              {{ notification.title }}
            </span>
            <span class="text-sm text-gray-600 dark:text-gray-400">{{ notification.message }}</span>
            <span class="text-xs text-gray-500 dark:text-gray-500">{{ formatTime(notification.created_at) }}</span>
          </DropdownMenuItem>
        </template>
        <template v-else>
          <DropdownMenuItem class="text-gray-500">No new notifications</DropdownMenuItem>
        </template>
        <DropdownMenuSeparator />
        <DropdownMenuItem 
          class="text-[#F68B1E] hover:text-[#F68B1E]/80 cursor-pointer"
          @click="router.visit('/vendor/messages/notifications')"
        >
          View all notifications
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
    <DropdownMenu>
      <DropdownMenuTrigger as-child>
        <Button variant="secondary" size="icon" class="rounded-full shadow-sm hover:bg-gray-200 dark:hover:bg-gray-700">
          <CircleUser class="h-5 w-5 text-gray-700 dark:text-gray-300" />
          <span class="sr-only">Toggle user menu</span>
        </Button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end" class="shadow-lg">
        <DropdownMenuLabel>My Account</DropdownMenuLabel>
        <DropdownMenuSeparator />
        <DropdownMenuItem class="cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800" @click="router.visit('/vendor/profile')">Settings</DropdownMenuItem>
        <DropdownMenuItem class="cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800" @click="router.visit('/vendor/messages/support-tickets')">Support</DropdownMenuItem>
        <DropdownMenuSeparator />
        <DropdownMenuItem class="cursor-pointer text-jumia-red hover:bg-jumia-red/10">Logout</DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  </header>
</template>


