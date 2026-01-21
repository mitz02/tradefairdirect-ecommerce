<script setup>
import { computed, ref } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { Bell, CircleUser, Search, Sun, Moon, Menu } from "lucide-vue-next"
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

const user = computed(() => page.props.admin?.user || page.props.auth?.user)
const searchQuery = ref('')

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

const userName = computed(() => user.value?.name?.split(' ')[0] || 'Admin')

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
    router.visit(`/admin/products?search=${encodeURIComponent(searchQuery.value)}`)
  }
}

const handleSearchKeydown = (e) => {
  if (e.key === 'Enter') {
    e.preventDefault()
    handleSearch()
  }
}

// Get notifications from shared props
const notifications = computed(() => page.props.adminNotifications?.recent || [])
const unreadCount = computed(() => page.props.adminNotifications?.unreadCount || props.unreadNotifications || 0)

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
  const actionUrl = notification.link || '/admin/notifications'
  router.visit(actionUrl)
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

    <!-- Logo (hidden on mobile, shown on desktop) -->
    <Link href="/admin" class="hidden lg:flex items-center gap-2 flex-shrink-0">
      <img :src="logoSrc" alt="iMart Logo" class="h-8 sm:h-10 w-auto object-contain" />
    </Link>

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
          placeholder="Search products, vendors..."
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
          <DropdownMenuLabel class="font-extrabold">Notifications</DropdownMenuLabel>
          <DropdownMenuSeparator />
          <div v-if="notifications.length === 0" class="p-4 text-center text-sm text-gray-500">
            <div class="bg-gradient-to-br from-orange-100 to-red-100 w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-2 border-2 border-orange-200">
              <Bell class="h-8 w-8 text-orange-600" />
            </div>
            <p class="font-semibold">No new notifications</p>
          </div>
          <div v-else class="py-2">
            <div 
              v-for="notification in notifications" 
              :key="notification.id"
              @click="handleNotificationClick(notification)"
              :class="[
                'px-4 py-3 cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800 transition-colors border-b border-orange-100 dark:border-gray-700',
                !notification.is_read ? 'bg-orange-50/50 dark:bg-orange-900/10' : ''
              ]"
            >
              <div class="flex items-start gap-3">
                <div :class="[
                  'w-2 h-2 rounded-full mt-2 flex-shrink-0',
                  !notification.is_read ? 'bg-orange-500' : 'bg-transparent'
                ]"></div>
                <div class="flex-1 min-w-0">
                  <p class="font-semibold text-sm text-gray-900 dark:text-white">{{ notification.title }}</p>
                  <p class="text-xs text-gray-600 dark:text-gray-400 mt-1 line-clamp-2">{{ notification.message }}</p>
                  <p class="text-xs text-gray-500 dark:text-gray-500 mt-1">{{ formatTime(notification.created_at) }}</p>
                </div>
              </div>
            </div>
          </div>
          <DropdownMenuSeparator />
          <DropdownMenuItem 
            class="cursor-pointer hover:bg-orange-50 text-center justify-center font-semibold" 
            @click="router.visit('/admin/notifications')"
          >
            View all notifications
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>

      <!-- User Menu -->
      <DropdownMenu>
        <DropdownMenuTrigger as-child>
          <Button variant="ghost" size="icon" class="rounded-full hover:bg-orange-100 dark:hover:bg-gray-800 transition-colors">
            <div class="h-9 w-9 rounded-full bg-gradient-to-br from-orange-500 to-red-500 flex items-center justify-center text-white font-extrabold text-sm shadow-lg border-2 border-white">
              {{ userName.charAt(0).toUpperCase() }}
            </div>
            <span class="sr-only">Toggle user menu</span>
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-56 shadow-xl border-2 border-orange-100">
          <div class="px-3 py-3 border-b-2 border-orange-100 dark:border-gray-700 bg-gradient-to-r from-orange-50 to-red-50 dark:from-gray-800 dark:to-gray-800">
            <p class="text-sm font-extrabold text-gray-900 dark:text-gray-100">{{ user?.name || 'Admin' }}</p>
            <p class="text-xs text-gray-600 dark:text-gray-400 truncate font-semibold">{{ user?.email || 'admin@imart.com' }}</p>
          </div>
          <DropdownMenuSeparator />
          <DropdownMenuItem 
            class="cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800 font-semibold" 
            @click="router.visit('/admin/settings')"
          >
            <CircleUser class="h-4 w-4 mr-2 text-orange-600" />
            Settings
          </DropdownMenuItem>
          <DropdownMenuSeparator />
          <DropdownMenuItem 
            class="cursor-pointer text-red-600 hover:bg-red-50 font-extrabold" 
            @click="router.post('/admin/logout')"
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
