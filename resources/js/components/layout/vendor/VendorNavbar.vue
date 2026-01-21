<script setup>
import { computed, ref } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { Bell, CircleUser, Search, Sun, Moon, Menu, MessageSquare } from "lucide-vue-next"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import DropdownMenu from "@/components/ui/dropdown-menu.vue"
import DropdownMenuContent from "@/components/ui/dropdown-menu-content.vue"
import DropdownMenuItem from "@/components/ui/dropdown-menu-item.vue"
import DropdownMenuLabel from "@/components/ui/dropdown-menu-label.vue"
import DropdownMenuSeparator from "@/components/ui/dropdown-menu-separator.vue"
import DropdownMenuTrigger from "@/components/ui/dropdown-menu-trigger.vue"

const page = usePage()
const props = defineProps({
  unreadNotifications: {
    type: Number,
    default: 0
  }
})

const user = computed(() => page.props.auth?.user)
const vendor = computed(() => page.props.auth?.vendor || page.props.vendor)
const searchQuery = ref('')

// Get notifications from Inertia props
const notifications = computed(() => page.props.vendorNotifications?.recent || [])
const unreadCount = computed(() => page.props.vendorNotifications?.unreadCount || 0)

// Format time for notifications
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

// Handle notification click
const handleNotificationClick = (notification) => {
  // Mark as read if unread
  if (!notification.is_read) {
    router.post(`/vendor/messages/notifications/${notification.id}/mark-read`, {}, {
      preserveScroll: true,
      preserveState: true,
    })
  }
  
  // Navigate to the action URL if available
  if (notification.data?.action_url) {
    router.visit(notification.data.action_url)
  } else if (notification.type === 'new_message' && notification.data?.buyer_id) {
    // Default action for message notifications
    router.visit(`/vendor/messages/buyer/${notification.data.buyer_id}`)
  }
}

// Get vendor store logo for profile image
const profileImage = computed(() => {
  if (vendor.value?.store_logo) {
    return vendor.value.store_logo.startsWith('http') || vendor.value.store_logo.startsWith('/') 
      ? vendor.value.store_logo 
      : `/storage/${vendor.value.store_logo}`
  }
  return null
})

const logoSrc = computed(() => {
  const base = (import.meta?.env?.BASE_URL || '/')
  const normalized = base.endsWith('/') ? base : `${base}/`
  return `${normalized}images/logo2.png`
})

const getGreeting = () => {
  const hour = new Date().getHours()
  if (hour < 12) return 'Good Morning'
  if (hour < 18) return 'Good Afternoon'
  return 'Good Evening'
}

const userName = computed(() => user.value?.name?.split(' ')[0] || 'Vendor')

const toggleTheme = () => {
  const html = document.documentElement
  if (html.classList.contains('dark')) {
    html.classList.remove('dark')
    localStorage.setItem('theme', 'light')
  } else {
    html.classList.add('dark')
    localStorage.setItem('theme', 'dark')
  }
}

const isDark = computed(() => {
  if (typeof window !== 'undefined') {
    return document.documentElement.classList.contains('dark')
  }
  return false
})

const handleSearch = () => {
  if (searchQuery.value.trim()) {
    router.visit(`/vendor/products?search=${encodeURIComponent(searchQuery.value)}`)
  }
}

const handleSearchKeydown = (e) => {
  if (e.key === 'Enter') {
    e.preventDefault()
    handleSearch()
  }
}
</script>

<template>
  <header class="sticky top-0 z-40 flex h-16 items-center gap-2 sm:gap-4 border-b border-black/8 shadow-lg px-3 sm:px-4 lg:px-6" style="background: linear-gradient(90deg, #ffb07a 0%, #ff7a62 38%, #ff6a5f 62%, #ff5c57 100%); width: 100%; max-width: 100%;">
    <!-- Mobile Menu Button (hidden on desktop) -->
    <Button 
      variant="ghost" 
      size="icon" 
      class="lg:hidden hover:bg-orange-100 dark:hover:bg-gray-800 rounded-xl flex-shrink-0"
      @click="$emit('toggle-sidebar')"
    >
      <Menu class="h-5 w-5 text-gray-700 dark:text-gray-300" />
    </Button>

    <!-- Greeting -->
    <div class="hidden md:flex items-center gap-2 px-3 py-1.5 bg-white/70 dark:bg-gray-800/70 backdrop-blur-sm rounded-lg border border-orange-100 dark:border-gray-700 flex-shrink-0">
        <h1 class="text-xs sm:text-sm font-extrabold text-gray-800 dark:text-gray-200 whitespace-nowrap">
        {{ getGreeting() }}, <span class="text-orange-600">{{ userName }}</span>!
      </h1>
    </div>

    <!-- Search Bar (hidden on mobile) -->
    <div class="hidden lg:flex flex-1 min-w-0 max-w-2xl mx-2 sm:mx-4">
      <div class="relative imart-search w-full">
        <input
          v-model="searchQuery"
          @keydown="handleSearchKeydown"
          type="text"
          placeholder="Search products, orders..."
          class="imart-search-input w-full h-10 sm:h-11 rounded-full pl-4 sm:pl-5 pr-11 sm:pr-12 outline-none border border-orange-200/50 dark:border-gray-600/50 bg-white/85 dark:bg-gray-800/85 backdrop-blur-sm focus:bg-white dark:focus:bg-gray-800 focus:border-orange-400 dark:focus:border-orange-500 focus:ring-2 focus:ring-orange-200 dark:focus:ring-orange-800 transition-all shadow-sm hover:shadow-md text-sm sm:text-base text-gray-900 dark:text-gray-100"
        />
        <button 
          type="button" 
          @click="handleSearch" 
          class="imart-search-btn absolute right-2 top-1/2 transform -translate-y-1/2 w-9 h-9 rounded-full bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 flex items-center justify-center text-white shadow-md hover:shadow-lg transition-all"
          aria-label="Search"
        >
          <Search class="h-4 w-4" />
        </button>
      </div>
    </div>

    <!-- Right Side Icons -->
    <div class="flex items-center gap-1 sm:gap-2 ml-auto flex-shrink-0">
      <!-- Theme Toggle -->
      <Button 
        variant="ghost" 
        size="icon" 
        class="hover:bg-orange-100 dark:hover:bg-gray-800 rounded-xl transition-colors"
        @click="toggleTheme"
      >
        <Sun v-if="isDark" class="h-5 w-5 text-gray-700 dark:text-gray-300" />
        <Moon v-else class="h-5 w-5 text-gray-700 dark:text-gray-300" />
        <span class="sr-only">Toggle theme</span>
      </Button>

      <!-- Notifications -->
      <DropdownMenu>
        <DropdownMenuTrigger as-child>
          <Button variant="ghost" size="icon" class="relative hover:bg-orange-100 dark:hover:bg-gray-800 rounded-xl transition-colors">
            <Bell class="h-5 w-5 text-gray-700 dark:text-gray-300" />
            <span 
              v-if="unreadCount > 0" 
              class="absolute -top-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full bg-gradient-to-r from-orange-500 to-red-500 text-xs font-extrabold text-white border-2 border-white shadow-lg"
            >
              {{ unreadCount > 9 ? '9+' : unreadCount }}
            </span>
            <span class="sr-only">Toggle notifications</span>
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-80 shadow-xl border-2 border-orange-100 dark:border-gray-700 max-h-[500px] overflow-y-auto">
          <DropdownMenuLabel class="font-extrabold flex items-center justify-between">
            <span>Notifications</span>
            <span v-if="unreadCount > 0" class="text-xs font-normal text-orange-600">
              {{ unreadCount }} unread
            </span>
          </DropdownMenuLabel>
          <DropdownMenuSeparator />
          
          <!-- Notifications List -->
          <div v-if="notifications.length > 0" class="max-h-[400px] overflow-y-auto">
            <DropdownMenuItem
              v-for="notification in notifications"
              :key="notification.id"
              :class="[
                'cursor-pointer p-3 border-b border-orange-50 dark:border-gray-700 hover:bg-orange-50 dark:hover:bg-gray-800 transition-colors',
                !notification.is_read ? 'bg-orange-50/50 dark:bg-gray-800/50' : ''
              ]"
              @click="handleNotificationClick(notification)"
            >
              <div class="flex items-start gap-3 w-full">
                <div :class="[
                  'h-10 w-10 rounded-full flex items-center justify-center flex-shrink-0',
                  notification.type === 'new_message' ? 'bg-purple-100 text-purple-600' :
                  notification.type === 'order' ? 'bg-blue-100 text-blue-600' :
                  notification.type === 'review' ? 'bg-yellow-100 text-yellow-600' :
                  'bg-gray-100 text-gray-600'
                ]">
                  <MessageSquare v-if="notification.type === 'new_message'" class="h-5 w-5" />
                  <Bell v-else class="h-5 w-5" />
                </div>
                <div class="flex-1 min-w-0">
                  <div class="flex items-start justify-between gap-2">
                    <p :class="[
                      'text-sm font-semibold truncate',
                      !notification.is_read ? 'text-gray-900 dark:text-gray-100 font-extrabold' : 'text-gray-700 dark:text-gray-300'
                    ]">
                      {{ notification.title }}
                    </p>
                    <span v-if="!notification.is_read" class="h-2 w-2 bg-orange-500 rounded-full flex-shrink-0 mt-1"></span>
                  </div>
                  <p class="text-xs text-gray-600 dark:text-gray-400 mt-1 line-clamp-2">{{ notification.message }}</p>
                  <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">{{ formatTime(notification.created_at) }}</p>
                </div>
              </div>
            </DropdownMenuItem>
          </div>
          
          <!-- Empty State -->
          <div v-else class="p-4 text-center text-sm text-gray-500">
            <div class="bg-gradient-to-br from-orange-100 to-red-100 w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-2 border-2 border-orange-200">
              <Bell class="h-8 w-8 text-orange-600" />
            </div>
            <p class="font-semibold">No new notifications</p>
          </div>
          
          <DropdownMenuSeparator />
          <DropdownMenuItem 
            class="cursor-pointer hover:bg-orange-50 text-center justify-center font-semibold" 
            @click="router.visit('/vendor/messages/notifications')"
          >
            View all notifications
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>

      <!-- User Menu -->
      <DropdownMenu>
        <DropdownMenuTrigger as-child>
          <Button variant="ghost" size="icon" class="rounded-full hover:bg-orange-100 dark:hover:bg-gray-800 transition-colors">
            <div v-if="profileImage" class="h-9 w-9 rounded-full overflow-hidden border-2 border-white shadow-lg">
              <img 
                :src="profileImage" 
                :alt="userName + ' logo'"
                class="w-full h-full object-cover"
              />
            </div>
            <div v-else class="h-9 w-9 rounded-full bg-gradient-to-br from-orange-500 to-red-500 flex items-center justify-center text-white font-extrabold text-sm shadow-lg border-2 border-white">
              {{ userName.charAt(0).toUpperCase() }}
            </div>
            <span class="sr-only">Toggle user menu</span>
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-56 shadow-xl border-2 border-orange-100 dark:border-gray-700">
          <div class="px-3 py-3 border-b-2 border-orange-100 dark:border-gray-700 bg-gradient-to-r from-orange-50 to-red-50 dark:from-gray-800 dark:to-gray-800">
            <p class="text-sm font-extrabold text-gray-900 dark:text-gray-100">{{ user?.name }}</p>
            <p class="text-xs text-gray-600 dark:text-gray-400 truncate font-semibold">{{ user?.email }}</p>
          </div>
          <DropdownMenuSeparator />
          <DropdownMenuItem 
            class="cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800 font-semibold" 
            @click="router.visit('/vendor/profile')"
          >
            <CircleUser class="h-4 w-4 mr-2 text-orange-600" />
            Settings
          </DropdownMenuItem>
          <DropdownMenuItem 
            class="cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800 font-semibold" 
            @click="router.visit('/vendor/messages/support-tickets')"
          >
            <Bell class="h-4 w-4 mr-2 text-orange-600" />
            Support
          </DropdownMenuItem>
          <DropdownMenuSeparator />
          <DropdownMenuItem 
            class="cursor-pointer text-red-600 hover:bg-red-50 font-extrabold" 
            @click="router.post('/vendor/logout')"
          >
            Logout
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
    </div>
  </header>
</template>

<style scoped>
.imart-search {
  position: relative;
}

.imart-search-input {
  transition: all 0.2s ease;
}

.imart-search-input:focus {
  box-shadow: 0 4px 12px rgba(249, 115, 22, 0.15);
}

.imart-search-btn {
  transition: all 0.2s ease;
}

.imart-search-btn:hover {
  transform: translateY(-50%) scale(1.05);
}
</style>
