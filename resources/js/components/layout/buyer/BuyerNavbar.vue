<script setup>
import { computed, ref, onMounted, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { Teleport } from 'vue'
import { Bell, CircleUser, Search, Sun, Moon, Globe, Menu, ShoppingBag, Star, User, Tag, CreditCard, Store, Clock, MapPin, Shield, Lock, LogOut, Users } from "lucide-vue-next"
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
const searchQuery = ref('')
const showAccountMenu = ref(false)
const browsingHistory = ref([])
const loadingHistory = ref(false)
const historyImagesLoaded = ref({})

// Get user role
const userRole = computed(() => {
  const user = page?.props?.auth?.user
  const admin = page?.props?.admin?.user
  
  if (admin) return 'admin'
  if (user) {
    if (user.role === 'vendor' || page?.props?.auth?.vendor) return 'vendor'
    if (user.role === 'buyer' || user.role === 'customer' || page?.props?.auth?.buyer) return 'buyer'
    if (user.role === 'logistics' || page?.props?.auth?.logistics) return 'logistics'
    return user.role || 'buyer'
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

const userName = computed(() => user.value?.name?.split(' ')[0] || 'User')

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
    router.visit(`/products?search=${encodeURIComponent(searchQuery.value)}`)
  }
}

const handleSearchKeydown = (e) => {
  if (e.key === 'Enter') {
    e.preventDefault()
    handleSearch()
  }
}

const fetchBrowsingHistory = async () => {
  if (!user.value || loadingHistory.value) return
  
  loadingHistory.value = true
  try {
    const response = await fetch('/buyer/history/today')
    const data = await response.json()
    browsingHistory.value = data.products || []
    // Initialize all products as loading, they'll be marked as loaded when images load
    historyImagesLoaded.value = {}
    // Pre-check images to see if they're already cached
    browsingHistory.value.forEach(product => {
      if (product.image) {
        const img = new Image()
        img.onload = () => {
          historyImagesLoaded.value[product.id] = true
        }
        img.onerror = () => {
          historyImagesLoaded.value[product.id] = true // Show anyway even if image fails
        }
        img.src = product.image
      } else {
        // No image, show immediately
        historyImagesLoaded.value[product.id] = true
      }
    })
  } catch (error) {
    console.error('Failed to fetch browsing history:', error)
    browsingHistory.value = []
  } finally {
    loadingHistory.value = false
  }
}

const onHistoryImageLoad = (productId) => {
  historyImagesLoaded.value[productId] = true
}

const onHistoryImageError = (productId) => {
  // Mark as loaded even if image fails, so content still shows
  historyImagesLoaded.value[productId] = true
}

const isHistoryImageLoaded = (productId) => {
  // Default to true if not set, so products show immediately
  return historyImagesLoaded.value[productId] !== false
}

watch(showAccountMenu, (isOpen) => {
  if (isOpen && user.value) {
    fetchBrowsingHistory()
  }
}, { immediate: false })

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(amount)
}

// Get minimum price for product (handles variable products)
const getMinPrice = (product) => {
  // If price_data exists (from backend), use the minimum price
  if (product.price_data && product.price_data.min) {
    return product.price_data.min
  }
  
  // For variable products without price_data, calculate from variations
  if (product.type === 'variable' && product.variations && product.variations.length > 0) {
    const prices = product.variations
      .map(v => v.sale_price ?? v.price)
      .filter(p => p != null)
      .sort((a, b) => a - b)
    
    if (prices.length > 0) {
      return prices[0]
    }
  }
  
  // Fallback to sale_price or price
  return product.sale_price ?? product.price ?? 0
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
    <Link href="/" class="hidden lg:flex items-center gap-2 flex-shrink-0">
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
          placeholder="Search products, brands..."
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
      <!-- Language/Region Selector (hidden on mobile) -->
      <DropdownMenu>
        <DropdownMenuTrigger as-child>
          <Button variant="ghost" size="icon" class="hidden lg:flex hover:bg-orange-100 dark:hover:bg-gray-800 rounded-xl transition-colors">
            <Globe class="h-5 w-5 text-gray-700 dark:text-gray-300" />
            <span class="sr-only">Select language</span>
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-48 border-2 border-orange-100 dark:border-gray-700 shadow-xl">
          <DropdownMenuLabel class="font-extrabold">Select Language</DropdownMenuLabel>
          <DropdownMenuSeparator />
          <DropdownMenuItem class="cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800">
            <span class="mr-2">🇺🇸</span> English
          </DropdownMenuItem>
          <DropdownMenuItem class="cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800">
            <span class="mr-2">🇫🇷</span> French
          </DropdownMenuItem>
          <DropdownMenuItem class="cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800">
            <span class="mr-2">🇪🇸</span> Spanish
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>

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
              v-if="unreadNotifications > 0" 
              class="absolute -top-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full bg-gradient-to-r from-orange-500 to-red-500 text-xs font-extrabold text-white border-2 border-white shadow-lg"
            >
              {{ unreadNotifications > 9 ? '9+' : unreadNotifications }}
            </span>
            <span class="sr-only">Toggle notifications</span>
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-80 shadow-xl border-2 border-orange-100 dark:border-gray-700">
          <DropdownMenuLabel class="font-extrabold">Notifications</DropdownMenuLabel>
          <DropdownMenuSeparator />
          <div class="p-4 text-center text-sm text-gray-500">
            <div class="bg-gradient-to-br from-orange-100 to-red-100 w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-2 border-2 border-orange-200">
              <Bell class="h-8 w-8 text-orange-600" />
            </div>
            <p class="font-semibold">No new notifications</p>
          </div>
          <DropdownMenuSeparator />
          <DropdownMenuItem 
            class="cursor-pointer hover:bg-orange-50 text-center justify-center font-semibold" 
            @click="router.visit('/buyer/notifications')"
          >
            View all notifications
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>

      <!-- User Menu with Browsing History Sidebar -->
      <div class="relative">
        <DropdownMenu v-model:open="showAccountMenu">
          <DropdownMenuTrigger as-child>
            <Button variant="ghost" size="icon" class="rounded-full hover:bg-orange-100 dark:hover:bg-gray-800 transition-colors">
              <div class="h-9 w-9 rounded-full bg-gradient-to-br from-orange-500 to-red-500 flex items-center justify-center text-white font-extrabold text-sm shadow-lg border-2 border-white">
                {{ userName.charAt(0).toUpperCase() }}
              </div>
              <span class="sr-only">Toggle user menu</span>
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end" class="w-56 shadow-xl border-2 border-orange-100 dark:border-gray-700 p-0" style="position: relative; z-index: 10;">
            <!-- Browsing History Sidebar (Left) -->
            <div 
              v-if="user && browsingHistory.length > 0" 
              class="absolute right-full mr-0 w-80 bg-white dark:bg-gray-800 rounded-lg shadow-2xl border-2 border-orange-100 dark:border-gray-700 overflow-hidden flex flex-col"
              style="border-top-right-radius: 0; border-bottom-right-radius: 0; border-right: none; top: 0; max-height: 600px; z-index: 1000;"
              @mouseenter.stop
              @mouseleave.stop
            >
              <div class="px-4 py-3 border-b-2 border-orange-100 dark:border-gray-700 bg-gradient-to-r from-orange-50 to-red-50 dark:from-gray-800">
                <div class="flex items-center justify-between">
                  <h3 class="text-sm font-extrabold text-gray-900 dark:text-gray-100">Browsing history</h3>
                  <button 
                    @click="router.visit('/buyer/history')"
                    class="text-xs text-orange-600 hover:text-orange-700 font-semibold transition-colors"
                  >
                    View all >
                  </button>
                </div>
              </div>
              <div class="overflow-y-auto flex-1">
                <div class="divide-y divide-orange-100 dark:divide-gray-700">
                  <div 
                    v-for="product in browsingHistory.slice(0, 7)" 
                    :key="product.id"
                    class="p-3 hover:bg-orange-50 dark:hover:bg-gray-700 cursor-pointer transition-all duration-200 group"
                    style="animation: fadeIn 0.3s ease-in-out;"
                    @click="router.visit(`/products/${product.slug}`)"
                  >
                    <div class="flex items-center gap-3">
                      <div class="relative w-16 h-16 flex-shrink-0 rounded-lg overflow-hidden border border-orange-200 dark:border-gray-600 group-hover:border-orange-400 dark:group-hover:border-orange-500 transition-colors bg-gray-100 dark:bg-gray-700">
                        <img 
                          :src="product.image || '/placeholder-product.jpg'" 
                          :alt="product.name"
                          @load="onHistoryImageLoad(product.id)"
                          @error="onHistoryImageError(product.id)"
                          class="w-full h-full object-cover transition-opacity duration-200"
                          :class="{ 'opacity-0': !isHistoryImageLoaded(product.id) }"
                          style="display: block;"
                        />
                        <div v-if="!isHistoryImageLoaded(product.id)" class="absolute inset-0 bg-gray-200 dark:bg-gray-700 animate-pulse flex items-center justify-center">
                          <Clock class="h-4 w-4 text-gray-400" />
                        </div>
                      </div>
                      <div class="flex-1 min-w-0">
                        <p class="text-xs font-bold text-gray-900 dark:text-gray-100 truncate group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">{{ product.name }}</p>
                        <p class="text-xs font-extrabold text-orange-600 mt-0.5">
                          {{ formatCurrency(getMinPrice(product)) }}
                        </p>
                      </div>
                      <button 
                        @click.stop="router.post('/buyer/cart', { product_id: product.id, quantity: 1 })"
                        class="p-2 hover:bg-orange-100 dark:hover:bg-gray-600 rounded-lg transition-colors flex-shrink-0 opacity-0 group-hover:opacity-100"
                        title="Add to cart"
                      >
                        <ShoppingBag class="h-4 w-4 text-orange-600" />
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="relative z-10 bg-white dark:bg-gray-800 rounded-lg">
            <div class="px-3 py-3 border-b-2 border-orange-100 dark:border-gray-700 bg-gradient-to-r from-orange-50 to-red-50 dark:from-gray-800 dark:to-gray-800">
              <p class="text-sm font-extrabold text-gray-900 dark:text-gray-100">{{ user?.name }}</p>
              <p class="text-xs text-gray-600 dark:text-gray-400 truncate font-semibold">{{ user?.email }}</p>
            </div>
            <DropdownMenuSeparator />
            <DropdownMenuItem 
              class="cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800 font-semibold" 
              @click="router.visit('/buyer/orders')"
            >
              <ShoppingBag class="h-4 w-4 mr-2 text-orange-600" />
              Your orders
            </DropdownMenuItem>
            <DropdownMenuItem 
              class="cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800 font-semibold" 
              @click="router.visit('/buyer/ratings')"
            >
              <Star class="h-4 w-4 mr-2 text-orange-600" />
              Your reviews
            </DropdownMenuItem>
            <DropdownMenuItem 
              class="cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800 font-semibold" 
              @click="router.visit('/buyer/settings')"
            >
              <User class="h-4 w-4 mr-2 text-orange-600" />
              Your profile
            </DropdownMenuItem>
            <DropdownMenuItem 
              class="cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800 font-semibold" 
              @click="router.visit('/buyer/cart')"
            >
              <Tag class="h-4 w-4 mr-2 text-orange-600" />
              Coupons & offers
            </DropdownMenuItem>
            <DropdownMenuItem 
              class="cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800 font-semibold" 
              @click="router.visit('/buyer/wallet')"
            >
              <CreditCard class="h-4 w-4 mr-2 text-orange-600" />
              Credit balance
            </DropdownMenuItem>
            <DropdownMenuItem 
              class="cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800 font-semibold" 
              @click="router.visit('/')"
            >
              <Store class="h-4 w-4 mr-2 text-orange-600" />
              Followed stores
            </DropdownMenuItem>
            <DropdownMenuItem 
              class="cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800 font-semibold" 
              @click="router.visit('/buyer/history')"
            >
              <Clock class="h-4 w-4 mr-2 text-orange-600" />
              Browsing history
            </DropdownMenuItem>
            <DropdownMenuItem 
              class="cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800 font-semibold" 
              @click="router.visit('/buyer/addresses')"
            >
              <MapPin class="h-4 w-4 mr-2 text-orange-600" />
              Addresses
            </DropdownMenuItem>
            <DropdownMenuItem 
              class="cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800 font-semibold" 
              @click="router.visit('/buyer/settings/privacy')"
            >
              <Shield class="h-4 w-4 mr-2 text-orange-600" />
              Account security
            </DropdownMenuItem>
            <DropdownMenuItem 
              class="cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800 font-semibold" 
              @click="router.visit('/buyer/settings/privacy')"
            >
              <Lock class="h-4 w-4 mr-2 text-orange-600" />
              Permissions
            </DropdownMenuItem>
            <DropdownMenuItem 
              class="cursor-pointer hover:bg-orange-50 dark:hover:bg-gray-800 font-semibold" 
              @click="router.visit('/buyer/notifications')"
            >
              <Bell class="h-4 w-4 mr-2 text-orange-600" />
              Notifications
            </DropdownMenuItem>
            <!-- Switch to Role Dashboard for non-buyer roles -->
            <template v-if="userRole === 'vendor'">
              <DropdownMenuSeparator />
              <DropdownMenuItem 
                class="cursor-pointer hover:bg-blue-50 dark:hover:bg-blue-900/20 font-semibold text-blue-600 dark:text-blue-400" 
                @click="router.visit('/vendor/dashboard')"
              >
                <Store class="h-4 w-4 mr-2" />
                Switch to Vendor Dashboard
              </DropdownMenuItem>
            </template>
            <template v-else-if="userRole === 'logistics'">
              <DropdownMenuSeparator />
              <DropdownMenuItem 
                class="cursor-pointer hover:bg-blue-50 dark:hover:bg-blue-900/20 font-semibold text-blue-600 dark:text-blue-400" 
                @click="router.visit('/logistics/dashboard')"
              >
                <Store class="h-4 w-4 mr-2" />
                Switch to Logistics Dashboard
              </DropdownMenuItem>
            </template>
            <template v-else-if="userRole === 'admin'">
              <DropdownMenuSeparator />
              <DropdownMenuItem 
                class="cursor-pointer hover:bg-blue-50 dark:hover:bg-blue-900/20 font-semibold text-blue-600 dark:text-blue-400" 
                @click="router.visit('/admin/dashboard')"
              >
                <Store class="h-4 w-4 mr-2" />
                Switch to Admin Dashboard
              </DropdownMenuItem>
            </template>
            <DropdownMenuSeparator />
            <DropdownMenuItem 
              class="cursor-pointer text-red-600 hover:bg-red-50 font-extrabold" 
              @click="router.post('/buyer/logout')"
            >
              <LogOut class="h-4 w-4 mr-2" />
              Sign out
            </DropdownMenuItem>
            </div>
          </DropdownMenuContent>
        </DropdownMenu>

      </div>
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

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(-5px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
</style>
