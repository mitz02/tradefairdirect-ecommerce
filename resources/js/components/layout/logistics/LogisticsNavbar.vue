<script setup>
import { computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { Bell, CircleUser } from "lucide-vue-next"
import Button from "@/components/ui/button.vue"
import DropdownMenu from "@/components/ui/dropdown-menu.vue"
import DropdownMenuContent from "@/components/ui/dropdown-menu-content.vue"
import DropdownMenuItem from "@/components/ui/dropdown-menu-item.vue"
import DropdownMenuLabel from "@/components/ui/dropdown-menu-label.vue"
import DropdownMenuSeparator from "@/components/ui/dropdown-menu-separator.vue"
import DropdownMenuTrigger from "@/components/ui/dropdown-menu-trigger.vue"
import ThemeToggle from "../ThemeToggle.vue"

const page = usePage()
const user = computed(() => page.props.auth?.user)
const logisticsUser = computed(() => page.props.logisticsUser)

const unreadNotifications = computed(() => {
  return logisticsUser.value?.unread_notifications_count || 0
})
</script>

<template>
  <header class="sticky top-0 z-20 flex h-14 lg:h-[60px] items-center gap-4 border-b bg-white px-6 dark:bg-gray-950 shadow-sm">
    <div class="flex-1">
      <h1 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Logistics Dashboard</h1>
    </div>
    <ThemeToggle />
    <DropdownMenu>
      <DropdownMenuTrigger as-child>
        <Button variant="ghost" size="icon" class="relative hover:bg-gray-100 dark:hover:bg-gray-800">
          <Bell class="h-5 w-5 text-gray-700 dark:text-gray-300" />
          <span v-if="unreadNotifications > 0" class="absolute -top-1 -right-1 flex h-4 w-4 items-center justify-center rounded-full bg-[#F68B1E] text-xs text-white animate-pulse">
            {{ unreadNotifications }}
          </span>
          <span class="sr-only">Toggle notifications</span>
        </Button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end" class="w-80 shadow-lg">
        <DropdownMenuLabel>Notifications</DropdownMenuLabel>
        <DropdownMenuSeparator />
        <DropdownMenuItem class="cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800" @click="router.visit('/logistics/notifications')">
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
        <DropdownMenuLabel>{{ user?.name || 'Logistics User' }}</DropdownMenuLabel>
        <DropdownMenuSeparator />
        <DropdownMenuItem class="cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800" @click="router.visit('/logistics/settings')">Settings</DropdownMenuItem>
        <DropdownMenuItem class="cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800" @click="router.visit('/logistics/disputes')">Disputes</DropdownMenuItem>
        <DropdownMenuSeparator />
        <DropdownMenuItem class="cursor-pointer text-red-600 hover:bg-red-50" @click="router.post('/logistics/logout')">Logout</DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  </header>
</template>

