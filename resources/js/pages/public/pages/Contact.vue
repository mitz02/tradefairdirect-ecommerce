<script setup>
import { Head, useForm, Link, router, usePage } from '@inertiajs/vue3'
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"

const page = usePage()

const props = defineProps({
  cartCount: { type: Number, default: 0 },
  favoriteCount: { type: Number, default: 0 },
  compareCount: { type: Number, default: 0 },
  categories: { type: Array, default: () => [] },
  jobsPreview: { type: Array, default: () => [] },
  logisticsAgentsPreview: { type: Array, default: () => [] },
  favoriteIds: { type: Array, default: () => [] },
  compareIds: { type: Array, default: () => [] },
  searchType: { type: String, default: 'products' },
  searchPlaceholder: { type: String, default: 'Search products, brands...' },
  searchRoute: { type: String, default: '/products' },
})

// Authentication check
const isAuthenticated = computed(() => {
  return !!page.props.auth?.user || !!page.props.auth?.buyer || !!page.props.admin?.user
})

// Browsing history state
const browsingHistory = ref([])
const loadingHistory = ref(false)
const historyImagesLoaded = ref({})
const showHistoryHover = ref(false)
const historyHoverTimer = ref(null)

// Notifications state
const notifications = ref([])
const unreadNotificationCount = ref(0)
const loadingNotifications = ref(false)
const showNotificationsDropdown = ref(false)

// Orders modal state
const showOrdersModal = ref(false)
const orders = ref([])
const loadingOrders = ref(false)

// Fetch browsing history
const fetchBrowsingHistory = async () => {
  if (!isAuthenticated.value || loadingHistory.value) return
  
  loadingHistory.value = true
  try {
    const response = await fetch('/buyer/history/today')
    const data = await response.json()
    browsingHistory.value = data.products || []
    historyImagesLoaded.value = {}
    browsingHistory.value.forEach(product => {
      if (product.image) {
        const img = new Image()
        img.onload = () => {
          historyImagesLoaded.value[product.id] = true
        }
        img.onerror = () => {
          historyImagesLoaded.value[product.id] = true
        }
        img.src = product.image
      } else {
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

// Fetch notifications
const fetchNotifications = async () => {
  if (!isAuthenticated.value || loadingNotifications.value) return
  
  loadingNotifications.value = true
  try {
    const response = await fetch('/buyer/notifications?limit=10', {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      credentials: 'same-origin',
    })
    if (response.ok) {
      const data = await response.json()
      notifications.value = data.notifications?.data || data.notifications || []
      unreadNotificationCount.value = data.unreadCount || 0
    }
  } catch (error) {
    console.error('Failed to fetch notifications:', error)
  } finally {
    loadingNotifications.value = false
  }
}

// Fetch orders for modal
const fetchOrders = async () => {
  if (!isAuthenticated.value || loadingOrders.value) return
  
  loadingOrders.value = true
  try {
    const response = await fetch('/buyer/orders?limit=10', {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      credentials: 'same-origin',
    })
    if (response.ok) {
      const data = await response.json()
      orders.value = data.orders?.data || data.data || []
    }
  } catch (error) {
    console.error('Failed to fetch orders:', error)
  } finally {
    loadingOrders.value = false
  }
}

// Show history hover
const showHistoryHoverMenu = () => {
  if (historyHoverTimer.value) {
    clearTimeout(historyHoverTimer.value)
  }
  if (isAuthenticated.value && browsingHistory.value.length === 0) {
    fetchBrowsingHistory()
  }
  showHistoryHover.value = true
}

// Hide history hover
const hideHistoryHoverMenu = () => {
  historyHoverTimer.value = setTimeout(() => {
    showHistoryHover.value = false
  }, 200)
}
const closeHistoryHover = () => {
  if (historyHoverTimer.value) clearTimeout(historyHoverTimer.value)
  historyHoverTimer.value = null
  showHistoryHover.value = false
}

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

// Get order status color
const getOrderStatusColor = (status) => {
  const colors = {
    pending: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
    processing: 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
    picked: 'bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-300',
    shipped: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/20 dark:text-indigo-300',
    delivered: 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    completed: 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300',
    cancelled: 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
  }
  return colors[status] || colors.pending
}

// Open orders modal
const openOrdersModal = () => {
  showOrdersModal.value = true
  if (isAuthenticated.value && orders.value.length === 0) fetchOrders()
}
const setOrdersModalOpen = (v) => { showOrdersModal.value = !!v }

// Sidebar categories hover
const slugify = (s) => (s || '').toString().toLowerCase().replace(/\s+/g, '-').replace(/[^a-z0-9-]/g, '')
const showSidebarCategories = ref(false)
let sidebarCategoriesTimer = null
const showSidebarCategoriesMenu = () => {
  if (sidebarCategoriesTimer) clearTimeout(sidebarCategoriesTimer)
  showSidebarCategories.value = true
}
const hideSidebarCategoriesMenu = () => {
  sidebarCategoriesTimer = setTimeout(() => { showSidebarCategories.value = false }, 180)
}
const onSidebarNotificationsEnter = () => {
  showNotificationsDropdown.value = true
  if (isAuthenticated.value) fetchNotifications()
}
const hideNotificationsDropdown = () => { showNotificationsDropdown.value = false }

// Format currency
const formatCurrency = (amount) => {
  const n = Number(amount)
  if (Number.isNaN(n)) return '₦0'
  return `₦${n.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 })}`
}

// Contact form
const form = useForm({
  name: '',
  email: '',
  phone: '',
  subject: '',
  message: '',
})

const submit = () => {
  form.post('/contact', {
    preserveScroll: true,
    onSuccess: () => {
      form.reset()
    }
  })
}

// Lifecycle hooks
let notificationsPollInterval = null
onMounted(() => {
  if (isAuthenticated.value) {
    fetchNotifications()
    notificationsPollInterval = setInterval(fetchNotifications, 60000)
  }
})
onBeforeUnmount(() => {
  if (sidebarCategoriesTimer) clearTimeout(sidebarCategoriesTimer)
  if (notificationsPollInterval) clearInterval(notificationsPollInterval)
})
</script>

<template>
  <MainLayout
    :cart-count="cartCount"
    :favorite-count="favoriteCount"
    :compare-count="compareCount"
    :categories="categories"
    :jobs-preview="jobsPreview"
    :logistics-agents-preview="logisticsAgentsPreview"
    :search-type="searchType"
    :search-placeholder="searchPlaceholder"
    :search-route="searchRoute"
  >
    <Head title="Contact Us - Jumia Nigeria" />

    <div class="min-h-screen bg-white">
      <!-- Fixed Sidebar (same as Homepage 2) -->
      <aside class="imart-sidebar hidden lg:flex">
        <div class="imart-sidebar-inner">
          <Link href="/" class="imart-sidebar-icon" aria-label="Home" title="Home">
            <i class="bi bi-house-door"></i>
          </Link>
          <Link href="/products" class="imart-sidebar-icon" aria-label="Search" title="Search">
            <i class="bi bi-search"></i>
          </Link>
          <div class="relative">
            <button 
              type="button" 
              class="imart-sidebar-icon relative" 
              aria-label="Notifications" 
              title="Notifications"
              @mouseenter="onSidebarNotificationsEnter"
              @mouseleave="hideNotificationsDropdown"
            >
              <i class="bi bi-bell"></i>
              <span v-if="isAuthenticated && unreadNotificationCount > 0" class="imart-sidebar-badge">
                {{ unreadNotificationCount > 9 ? '9+' : unreadNotificationCount }}
              </span>
            </button>
            <div 
              v-if="showNotificationsDropdown && isAuthenticated"
              class="imart-sidebar-flyout"
              @mouseenter="onSidebarNotificationsEnter"
              @mouseleave="hideNotificationsDropdown"
            >
              <div class="imart-sidebar-flyout-header">
                <span class="font-bold text-gray-900">Notifications</span>
                <Link href="/buyer/notifications" class="text-sm text-orange-600 hover:text-orange-700" @click="hideNotificationsDropdown">View all</Link>
              </div>
              <div v-if="loadingNotifications" class="p-4 text-center text-gray-500 text-sm">Loading...</div>
              <div v-else-if="notifications.length === 0" class="p-4 text-center text-gray-500 text-sm">No notifications</div>
              <div v-else class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
                <div 
                  v-for="notification in notifications.slice(0, 5)" 
                  :key="notification.id"
                  class="p-3 hover:bg-gray-50 cursor-pointer text-left"
                  @click="router.visit(notification.link || '/buyer/notifications'); hideNotificationsDropdown()"
                >
                  <p class="text-sm font-medium text-gray-900 truncate">{{ notification.title || notification.message }}</p>
                  <p class="text-xs text-gray-500 mt-0.5">{{ formatTime(notification.created_at) }}</p>
                </div>
              </div>
            </div>
          </div>
          <div class="relative">
            <button 
              type="button" 
              class="imart-sidebar-icon" 
              aria-label="Categories" 
              title="Categories"
              @mouseenter="showSidebarCategoriesMenu"
              @mouseleave="hideSidebarCategoriesMenu"
            >
              <i class="bi bi-grid-3x3-gap"></i>
            </button>
            <div 
              v-if="showSidebarCategories && (categories?.length || 0) > 0"
              class="imart-sidebar-flyout imart-sidebar-flyout--wide"
              @mouseenter="showSidebarCategoriesMenu"
              @mouseleave="hideSidebarCategoriesMenu"
            >
              <div class="imart-sidebar-flyout-header"><span class="font-bold text-gray-900">Categories</span></div>
              <div class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
                <Link 
                  v-for="c in categories" 
                  :key="c.slug || c.id || slugify(c.name)" 
                  :href="`/products?category=${encodeURIComponent(c.slug || slugify(c.name) || c.id || '')}`"
                  class="flex items-center gap-2 p-3 hover:bg-gray-50 text-gray-800 text-sm font-medium"
                  @click="showSidebarCategories = false"
                >
                  <span class="truncate">{{ c.name }}</span>
                </Link>
              </div>
            </div>
          </div>
          <div class="relative">
            <button 
              type="button" 
              class="imart-sidebar-icon" 
              aria-label="History" 
              title="Recently viewed"
              @mouseenter="showHistoryHoverMenu"
              @mouseleave="hideHistoryHoverMenu"
            >
              <i class="bi bi-clock-history"></i>
            </button>
            <div 
              v-if="showHistoryHover"
              class="imart-sidebar-flyout imart-sidebar-flyout--wide"
              @mouseenter="showHistoryHoverMenu"
              @mouseleave="hideHistoryHoverMenu"
            >
              <div class="imart-sidebar-flyout-header flex justify-between items-center">
                <span class="font-bold text-gray-900">Recently viewed</span>
                <Link v-if="isAuthenticated" href="/buyer/history" class="text-sm text-orange-600 hover:text-orange-700">View all</Link>
              </div>
              <div v-if="!isAuthenticated" class="p-4 text-center text-gray-500 text-sm">Log in to see your history</div>
              <div v-else-if="loadingHistory" class="p-4 text-center text-gray-500 text-sm">Loading...</div>
              <div v-else-if="browsingHistory.length === 0" class="p-4 text-center text-gray-500 text-sm">No recent views</div>
              <div v-else class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
                <div 
                  v-for="product in browsingHistory.slice(0, 10)" 
                  :key="product.id"
                  class="flex items-center gap-3 p-3 hover:bg-gray-50 cursor-pointer"
                  @click="router.visit(`/products/${product.slug}`); closeHistoryHover()"
                >
                  <img :src="product.image || '/placeholder-product.jpg'" :alt="product.name" class="w-12 h-12 object-cover rounded flex-shrink-0" />
                  <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-gray-900 truncate">{{ product.name }}</p>
                    <p class="text-xs text-orange-600 font-semibold">{{ formatCurrency(product.sale_price || product.price) }}</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <button type="button" class="imart-sidebar-icon" aria-label="Orders" title="My orders" @click="openOrdersModal">
            <i class="bi bi-bag-check"></i>
          </button>
          <button type="button" class="imart-sidebar-icon" aria-label="Messages" title="Messages">
            <i class="bi bi-chat-dots"></i>
          </button>
          <Link href="/contact" class="imart-sidebar-icon imart-sidebar-icon-active" aria-label="Help" title="Help">
            <i class="bi bi-question-circle"></i>
          </Link>
          <div class="imart-sidebar-divider"></div>
          <Link href="/buyer/jobs" class="imart-sidebar-icon" aria-label="Jobs" title="Jobs">
            <i class="bi bi-briefcase"></i>
          </Link>
        </div>
      </aside>

      <!-- Orders Modal -->
      <Dialog :open="showOrdersModal" @update:open="setOrdersModalOpen">
        <DialogContent class="max-w-4xl max-h-[90vh] overflow-y-auto">
          <DialogHeader>
            <DialogTitle>My Orders</DialogTitle>
          </DialogHeader>
          <div v-if="!isAuthenticated" class="p-8 text-center text-gray-500">
            <i class="bi bi-box-arrow-in-right text-4xl mb-4 text-gray-400"></i>
            <p class="text-lg font-medium mb-2">Log in to view your orders</p>
            <div class="flex gap-3 justify-center mt-4">
              <Link href="/buyer/login" class="px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700">Login</Link>
              <Link href="/buyer/register" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">Register</Link>
            </div>
          </div>
          <div v-else-if="loadingOrders" class="p-8 text-center text-gray-500">Loading orders...</div>
          <div v-else-if="orders.length === 0" class="p-8 text-center text-gray-500">
            <i class="bi bi-bag-x text-4xl mb-4 text-gray-400"></i>
            <p class="text-lg font-medium mb-2">No orders yet</p>
            <p class="text-sm text-gray-500 mb-4">Start shopping to see your orders here</p>
            <Link href="/products" class="inline-block px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700">
              Browse Products
            </Link>
          </div>
          <div v-else class="space-y-4">
            <div 
              v-for="order in orders" 
              :key="order.id"
              class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 hover:shadow-md transition-shadow cursor-pointer"
              @click="router.visit(`/buyer/orders/${order.id}`)"
            >
              <div class="flex justify-between items-start mb-3">
                <div>
                  <p class="font-semibold text-gray-900 dark:text-white">Order #{{ order.order_number }}</p>
                  <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ new Date(order.created_at).toLocaleDateString() }}
                  </p>
                </div>
                <span
                  :class="[
                    'px-3 py-1 rounded-full text-xs font-medium',
                    getOrderStatusColor(order.status)
                  ]"
                >
                  {{ order.status.replace('_', ' ').toUpperCase() }}
                </span>
              </div>
              <div class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
                <div>
                  <p class="text-gray-500 dark:text-gray-400">Vendor</p>
                  <p class="font-medium text-gray-900 dark:text-white">
                    {{ order.vendor?.store_name || 'N/A' }}
                  </p>
                </div>
                <div>
                  <p class="text-gray-500 dark:text-gray-400">Items</p>
                  <p class="font-medium text-gray-900 dark:text-white">
                    {{ order.items?.length || 0 }} item(s)
                  </p>
                </div>
                <div>
                  <p class="text-gray-500 dark:text-gray-400">Total</p>
                  <p class="font-bold text-lg text-orange-600 dark:text-orange-400">
                    {{ formatCurrency(order.total) }}
                  </p>
                </div>
              </div>
            </div>
            <div class="pt-4 border-t border-gray-200 dark:border-gray-700 text-center">
              <Link 
                href="/buyer/orders" 
                class="inline-block px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700"
                @click="setOrdersModalOpen(false)"
              >
                View All Orders
              </Link>
            </div>
          </div>
        </DialogContent>
      </Dialog>

      <!-- Main Content Container - offset for sidebar on desktop -->
      <div class="imart-container">
        <!-- Breadcrumb -->
        <div class="bg-white border-b">
          <div class="container mx-auto px-4 py-3 max-w-[1200px]">
            <nav class="flex items-center space-x-2 text-sm">
              <Link href="/" class="text-gray-500 hover:text-orange-500">Home</Link>
              <span class="text-gray-400">/</span>
              <span class="text-gray-900">Contact Us</span>
            </nav>
          </div>
        </div>

        <!-- Contact Content -->
        <div class="container mx-auto px-4 py-12 max-w-[1200px]">
        <!-- Hero Section -->
        <div class="text-center mb-12">
          <h1 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4">Contact Us</h1>
          <p class="text-xl text-gray-600 max-w-3xl mx-auto">
            We're here to help! Get in touch with us for any questions, concerns, or feedback.
          </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
          <!-- Contact Form -->
          <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-sm p-8">
              <h2 class="text-2xl font-bold text-gray-900 mb-6">Send us a Message</h2>
              
              <div v-if="$page.props.flash?.success" class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg">
                <p class="text-green-800">{{ $page.props.flash.success }}</p>
              </div>

              <form @submit.prevent="submit" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                  <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                      Full Name <span class="text-red-500">*</span>
                    </label>
                    <input
                      id="name"
                      v-model="form.name"
                      type="text"
                      required
                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                      placeholder="John Doe"
                    />
                    <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">{{ form.errors.name }}</p>
                  </div>

                  <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                      Email Address <span class="text-red-500">*</span>
                    </label>
                    <input
                      id="email"
                      v-model="form.email"
                      type="email"
                      required
                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                      placeholder="john@example.com"
                    />
                    <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">{{ form.errors.email }}</p>
                  </div>
                </div>

                <div>
                  <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">
                    Phone Number (Optional)
                  </label>
                  <input
                    id="phone"
                    v-model="form.phone"
                    type="tel"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                    placeholder="+234 800 000 0000"
                  />
                  <p v-if="form.errors.phone" class="mt-1 text-sm text-red-600">{{ form.errors.phone }}</p>
                </div>

                <div>
                  <label for="subject" class="block text-sm font-medium text-gray-700 mb-2">
                    Subject <span class="text-red-500">*</span>
                  </label>
                  <input
                    id="subject"
                    v-model="form.subject"
                    type="text"
                    required
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                    placeholder="How can we help you?"
                  />
                  <p v-if="form.errors.subject" class="mt-1 text-sm text-red-600">{{ form.errors.subject }}</p>
                </div>

                <div>
                  <label for="message" class="block text-sm font-medium text-gray-700 mb-2">
                    Message <span class="text-red-500">*</span>
                  </label>
                  <textarea
                    id="message"
                    v-model="form.message"
                    required
                    rows="6"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                    placeholder="Please provide details about your inquiry..."
                  ></textarea>
                  <p v-if="form.errors.message" class="mt-1 text-sm text-red-600">{{ form.errors.message }}</p>
                </div>

                <button
                  type="submit"
                  :disabled="form.processing"
                  class="w-full bg-orange-500 text-white px-6 py-3 rounded-lg font-semibold hover:bg-orange-600 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  <span v-if="!form.processing">Send Message</span>
                  <span v-else>Sending...</span>
                </button>
              </form>
            </div>
          </div>

          <!-- Contact Information -->
          <div class="space-y-6">
            <div class="bg-white rounded-lg shadow-sm p-6">
              <h3 class="text-lg font-bold text-gray-900 mb-4">Get in Touch</h3>
              <div class="space-y-4">
                <div class="flex items-start gap-3">
                  <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="bi bi-envelope text-orange-500"></i>
                  </div>
                  <div>
                    <h4 class="font-semibold text-gray-900 mb-1">Email</h4>
                    <a href="mailto:support@jumia.com" class="text-gray-600 hover:text-orange-500">
                      support@jumia.com
                    </a>
                  </div>
                </div>

                <div class="flex items-start gap-3">
                  <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="bi bi-telephone text-orange-500"></i>
                  </div>
                  <div>
                    <h4 class="font-semibold text-gray-900 mb-1">Phone</h4>
                    <a href="tel:+2348000000000" class="text-gray-600 hover:text-orange-500">
                      +234 800 000 0000
                    </a>
                  </div>
                </div>

                <div class="flex items-start gap-3">
                  <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="bi bi-clock text-orange-500"></i>
                  </div>
                  <div>
                    <h4 class="font-semibold text-gray-900 mb-1">Business Hours</h4>
                    <p class="text-gray-600 text-sm">
                      Monday - Friday: 8:00 AM - 6:00 PM<br>
                      Saturday: 9:00 AM - 4:00 PM<br>
                      Sunday: Closed
                    </p>
                  </div>
                </div>

                <div class="flex items-start gap-3">
                  <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="bi bi-geo-alt text-orange-500"></i>
                  </div>
                  <div>
                    <h4 class="font-semibold text-gray-900 mb-1">Address</h4>
                    <p class="text-gray-600 text-sm">
                      123 E-commerce Street<br>
                      Lagos, Nigeria<br>
                      100001
                    </p>
                  </div>
                </div>
              </div>
            </div>

            <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-lg p-6 text-white">
              <h3 class="text-lg font-bold mb-3">Need Immediate Help?</h3>
              <p class="text-sm mb-4 opacity-90">
                Check out our Help Center for answers to frequently asked questions.
              </p>
              <Link 
                href="#" 
                class="inline-block bg-white text-orange-500 px-4 py-2 rounded font-semibold hover:bg-gray-100 transition-colors"
              >
                Visit Help Center
              </Link>
            </div>

            <div class="bg-white rounded-lg shadow-sm p-6">
              <h3 class="text-lg font-bold text-gray-900 mb-4">Follow Us</h3>
              <div class="flex gap-4 text-2xl">
                <a href="#" class="text-gray-600 hover:text-orange-500 transition-colors">
                  <i class="bi bi-facebook"></i>
                </a>
                <a href="#" class="text-gray-600 hover:text-orange-500 transition-colors">
                  <i class="bi bi-twitter"></i>
                </a>
                <a href="#" class="text-gray-600 hover:text-orange-500 transition-colors">
                  <i class="bi bi-instagram"></i>
                </a>
                <a href="#" class="text-gray-600 hover:text-orange-500 transition-colors">
                  <i class="bi bi-youtube"></i>
                </a>
              </div>
            </div>
          </div>
        </div>
        </div>
      </div>
    </div>
  </MainLayout>
</template>

<style scoped>
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css');

/* Fixed Sidebar */
.imart-sidebar{
  position: fixed;
  left: 0;
  top: 0;
  bottom: 0;
  width: 70px;
  z-index: 100;
  background: rgba(255,255,255,.85);
  backdrop-filter: blur(12px);
  border-right: 1px solid rgba(0,0,0,.08);
  box-shadow: 4px 0 24px rgba(0,0,0,.08);
  padding: 20px 0;
  display: none; /* Hidden by default on mobile */
  flex-direction: column;
  align-items: center;
}
.imart-sidebar-inner{
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  width: 100%;
  padding: 0 12px;
}
.imart-sidebar-icon{
  width: 46px;
  height: 46px;
  border-radius: 14px;
  display: grid;
  place-items: center;
  background: rgba(255,255,255,.80);
  border: 1px solid rgba(0,0,0,.06);
  color: #374151;
  font-size: 20px;
  transition: all 180ms ease;
  box-shadow: 0 4px 12px rgba(0,0,0,.06);
  position: relative;
}
.imart-sidebar-icon:hover{
  background: linear-gradient(135deg, rgba(249,115,22,0.12), rgba(239,68,68,0.10));
  border-color: rgba(249,115,22,.25);
  color: #f97316;
  transform: translateX(4px) scale(1.05);
  box-shadow: 0 8px 20px rgba(249,115,22,.25);
}
.imart-sidebar-icon:active{
  transform: translateX(4px) scale(0.98);
}
.imart-sidebar-icon-active{
  background: linear-gradient(135deg, rgba(249,115,22,0.15), rgba(239,68,68,0.12));
  border-color: rgba(249,115,22,.35);
  color: #f97316;
}
.imart-sidebar-divider{
  width: 32px;
  height: 1px;
  background: linear-gradient(90deg, rgba(249,115,22,.15), rgba(239,68,68,.15));
  margin: 4px 0;
}
.imart-sidebar-badge{
  position: absolute; top: -4px; right: -4px; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 9999px;
  background: linear-gradient(135deg, #f97316, #ef4444); color: #fff; font-size: 11px; font-weight: 800;
  display: flex; align-items: center; justify-content: center; border: 2px solid #fff; box-shadow: 0 2px 8px rgba(0,0,0,.15);
}
.imart-sidebar-flyout{
  position: absolute; left: calc(100% + 8px); top: 0; width: 320px; max-width: min(320px, calc(100vw - 100px));
  background: #fff; border-radius: 12px; box-shadow: 0 18px 40px rgba(0,0,0,.18); border: 1px solid rgba(0,0,0,.08);
  z-index: 200; overflow: hidden;
}
.imart-sidebar-flyout--wide{ width: 280px; max-width: min(280px, calc(100vw - 100px)); }
.imart-sidebar-flyout-header{
  display: flex; align-items: center; justify-content: space-between; padding: 12px 14px;
  border-bottom: 1px solid rgba(0,0,0,.08); background: rgba(255,255,255,.95);
}

/* Show sidebar and adjust layout on large screens (desktop) only */
@media (min-width: 1024px){
  .imart-sidebar{
    display: flex;
  }
  .imart-container{
    margin-left: 70px;
  }
}
</style>

