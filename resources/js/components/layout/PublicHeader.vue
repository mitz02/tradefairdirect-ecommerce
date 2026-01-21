<script setup>
import { ref, watch, computed } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { Menu, X, LogOut, GitCompare } from 'lucide-vue-next'

// Props from parent
const props = defineProps({
  cartCount: { type: Number, default: 0 },
  favoriteCount: { type: Number, default: 0 },
  favoriteIds: { type: Array, default: () => [] },
  compareIds: { type: Array, default: () => [] },
})

const page = usePage()
const searchQuery = ref('')
const showBrandDropdown = ref(false)
const showMobileMenu = ref(false)

// Local reactive counts
const cartCountLocal = ref(props.cartCount)
const wishlistCount = ref(props.favoriteCount)
const compareIdsLocal = ref([...props.compareIds])

// Update local counts if props change
watch(() => props.cartCount, (newVal) => { cartCountLocal.value = newVal })
watch(() => props.favoriteCount, (newVal) => { wishlistCount.value = newVal })
watch(() => props.compareIds, (newVal) => { compareIdsLocal.value = [...(newVal || [])] }, { deep: true })

// Compare count
const compareCount = computed(() => compareIdsLocal.value.length)

// Update counts on Inertia navigation
router.on('success', () => {
  if (page.props.cartCount !== undefined) cartCountLocal.value = page.props.cartCount
  if (page.props.favoriteCount !== undefined) wishlistCount.value = page.props.favoriteCount
  if (page.props.compareIds !== undefined) compareIdsLocal.value = [...(page.props.compareIds || [])]
})

// Check if user is logged in (any role)
const isLoggedIn = computed(() => {
  const user = page.props.auth?.user
  const admin = page.props.admin?.user
  return !!(user || admin)
})

// Get user role and logout route
const userRole = computed(() => {
  const user = page.props.auth?.user
  const admin = page.props.admin?.user
  
  if (admin) return { role: 'admin', logoutRoute: '/admin/logout' }
  if (user) {
    if (user.role === 'vendor' || page.props.auth?.vendor) return { role: 'vendor', logoutRoute: '/vendor/logout' }
    if (user.role === 'buyer' || user.role === 'customer' || page.props.auth?.buyer) return { role: 'buyer', logoutRoute: '/buyer/logout' }
    if (user.role === 'logistics' || page.props.auth?.logistics) return { role: 'logistics', logoutRoute: '/logistics/logout' }
  }
  return null
})

// Check if user is a buyer/customer
const isBuyer = computed(() => {
  if (!isLoggedIn.value) return false
  const user = page.props.auth?.user
  if (!user) return false
  // Check multiple ways to identify a buyer
  return user.role === 'buyer' || 
         user.role === 'customer' || 
         page.props.auth?.buyer !== null ||
         userRole.value?.role === 'buyer' ||
         userRole.value?.role === 'customer'
})

const handleLogout = () => {
  if (userRole.value) {
    router.post(userRole.value.logoutRoute, {}, {
      onSuccess: () => {
        router.visit('/')
      }
    })
  }
}

// Search handler
const handleSearch = () => {
  if (searchQuery.value.trim()) {
    router.visit(`/?search=${encodeURIComponent(searchQuery.value.trim())}`)
  }
}
</script>

<template>
<div>
  <!-- Top Header -->
  <div class="hidden md:block bg-gray-800 text-white text-sm py-2">
    <div class="container mx-auto px-4  max-w-[1400px] mx-auto">
      <div class="flex justify-between items-center">
        <div class="flex gap-4">
          <Link href="/jobs" class="text-yellow-400 hover:text-yellow-300"><i class="bi bi-briefcase-fill mr-1"></i> Looking for a job?</Link>
          <Link href="/logistics" class="text-cyan-400 hover:text-cyan-300"><i class="bi bi-truck mr-1"></i> Logistics Companies</Link>
          <a href="#" class="text-green-300 hover:text-green-200"><i class="bi bi-headset mr-1"></i> 24/7 Support</a>
        </div>
        <div class="flex gap-4">
          <a href="#" class="hover:text-orange-400"><i class="bi bi-envelope mr-1"></i> support@jumia.com</a>
          <a href="#" class="hover:text-orange-400"><i class="bi bi-headset mr-1"></i> Customer Service</a>
        </div>
        <div class="flex gap-4 items-center">
          <a href="#" class="hover:text-orange-400"><i class="bi bi-phone-fill mr-1"></i> Download App</a>
          <a href="#" class="hover:text-orange-400"><i class="bi bi-facebook"></i></a>
          <a href="#" class="hover:text-orange-400"><i class="bi bi-twitter"></i></a>
          <a href="#" class="hover:text-orange-400"><i class="bi bi-instagram"></i></a>
          <a href="#" class="hover:text-orange-400"><i class="bi bi-youtube"></i></a>
        </div>
      </div>
    </div>
  </div>

  <!-- Main Header -->
  <header class="bg-white shadow-md py-4 sticky top-0 z-50">
    <div class="container mx-auto px-4 max-w-[1400px]">
      <div class="flex flex-col md:flex-row items-center gap-4">
        <!-- Logo -->
        <div class="flex-shrink-0">
          <Link href="/" class="text-4xl font-extrabold">
            <span class="text-orange-500">JUM</span><span class="text-gray-800">IA</span>
          </Link>
        </div>

        <!-- Search - Takes remaining space -->
        <div class="flex-1 w-full md:w-auto min-w-0">
          <div class="relative">
            <button
              @click="showBrandDropdown = !showBrandDropdown"
              class="absolute left-1 top-1/2 -translate-y-1/2 z-10 flex items-center gap-1 px-3 text-gray-500 hover:text-gray-700 text-sm"
            >
              <i class="bi bi-grid-3x3-gap"></i> All Brands
              <i class="bi bi-chevron-down text-xs"></i>
            </button>
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Search products, brands and categories"
              class="w-full pl-28 pr-10 py-2.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500"
              @keyup.enter="handleSearch"
            />
            <button
              @click="handleSearch"
              class="absolute right-2 top-1/2 -translate-y-1/2 bg-orange-500 text-white px-3 py-1 rounded-md hover:bg-orange-600 text-sm"
            >
              <i class="bi bi-search"></i>
            </button>

            <!-- Brand Dropdown -->
            <div v-if="showBrandDropdown" class="absolute top-full left-0 mt-1 w-64 bg-white border border-gray-200 rounded-md shadow-lg z-20 max-h-80 overflow-y-auto">
              <a href="#" class="flex items-center px-4 py-2 hover:bg-gray-100">
                <img src="https://upload.wikimedia.org/wikipedia/commons/2/24/Samsung_Logo.svg" alt="Samsung" class="w-6 h-6 mr-2" /> Samsung
              </a>
              <a href="#" class="flex items-center px-4 py-2 hover:bg-gray-100">
                <img src="https://upload.wikimedia.org/wikipedia/commons/a/ab/Apple-logo.png" alt="Apple" class="w-6 h-6 mr-2" /> Apple
              </a>
              <a href="#" class="flex items-center px-4 py-2 hover:bg-gray-100">
                <img src="https://upload.wikimedia.org/wikipedia/commons/4/48/HP_logo_2012.svg" alt="HP" class="w-6 h-6 mr-2" /> HP
              </a>
            </div>
          </div>
        </div>

        <!-- Right Content - Fixed at right -->
        <div class="flex items-center gap-4 flex-shrink-0">
        <template v-if="!isLoggedIn">
          <Link href="/buyer/login" class="hidden md:inline-block text-sm px-4 py-2 hover:text-orange-500">
            <i class="bi bi-box-arrow-in-right mr-1"></i> Login
          </Link>
          <Link href="/buyer/register" class="hidden md:inline-block text-sm px-4 py-2 bg-gray-800 text-white rounded hover:bg-gray-900">
            <i class="bi bi-person-plus mr-1"></i> Register
          </Link>
        </template>
        <button
          v-else
          @click="handleLogout"
          class="hidden md:inline-flex items-center gap-1 text-sm px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700"
        >
          <LogOut class="h-4 w-4" />
          Logout
        </button>
        <Link
          :href="isBuyer ? '/buyer/favorites' : '/buyer/login'"
          class="relative text-2xl text-gray-800 hover:text-orange-500 transition-colors"
          title="My Wishlist"
        >
          <i class="bi bi-heart"></i>
          <span v-if="wishlistCount > 0" class="absolute -top-2 -right-2 bg-orange-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center font-semibold">
            {{ wishlistCount > 9 ? '9+' : wishlistCount }}
          </span>
        </Link>
        <Link
          :href="isBuyer ? '/buyer/compare' : '/buyer/login'"
          class="relative text-xl text-gray-800 hover:text-blue-500 transition-colors"
          title="Compare Products"
        >
          <GitCompare class="h-6 w-6" />
          <span v-if="compareCount > 0" class="absolute -top-2 -right-2 bg-blue-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center font-semibold">
            {{ compareCount > 9 ? '9+' : compareCount }}
          </span>
        </Link>
        <Link
          :href="isLoggedIn && (userRole?.role === 'buyer' || userRole?.role === 'customer') ? '/buyer/cart' : '/guest/cart'"
          class="relative text-2xl text-gray-800 hover:text-orange-500"
        >
          <i class="bi bi-cart3"></i>
          <span v-if="cartCountLocal > 0" class="absolute -top-2 -right-2 bg-orange-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
            {{ cartCountLocal }}
          </span>
        </Link>
        <button @click="showMobileMenu = !showMobileMenu" class="md:hidden">
          <Menu v-if="!showMobileMenu" class="h-6 w-6" />
          <X v-else class="h-6 w-6" />
        </button>
      </div>
    </div>

    <!-- Mobile Menu -->
    <div v-if="showMobileMenu" class="md:hidden border-t mt-4 pt-4">
      <div class="container mx-auto px-4 space-y-3">
        <Link href="/" class="block py-2 text-gray-800 hover:text-orange-500">Home</Link>
        <Link href="#" class="block py-2 text-gray-800 hover:text-orange-500">About Us</Link>
        <Link href="#" class="block py-2 text-gray-800 hover:text-orange-500">Contact Us</Link>
        <template v-if="!isLoggedIn">
          <Link href="/vendor/register" class="block py-2 text-gray-800 hover:text-orange-500">
            <i class="bi bi-shop mr-1"></i> Become a Seller
          </Link>
        </template>
        <button
          v-else
          @click="handleLogout"
          class="block w-full text-left py-2 text-red-600 hover:text-red-700"
        >
          <LogOut class="h-4 w-4 inline mr-1" />
          Logout
        </button>
      </div>
    </div>
    </div>
  </header>

  <!-- Navigation -->
  <nav class="hidden md:block bg-gray-100 border-t border-b border-gray-200 py-2">
    <div class="container mx-auto px-4 flex justify-between items-center   max-w-[1400px] mx-auto">
      <div class="flex gap-6">
        <Link href="/" class="text-gray-800 font-medium hover:text-orange-500">Home</Link>
        <Link href="#" class="text-gray-800 font-medium hover:text-orange-500">About Us</Link>
        <Link href="#" class="text-gray-800 font-medium hover:text-orange-500">Contact Us</Link>
      </div>
      <div class="flex gap-4">
        <Link href="/vendor/register" class="text-gray-800 font-medium hover:text-orange-500">
          <i class="bi bi-shop mr-1"></i> Become a Seller
        </Link>
        <Link href="/vendor/register" class="bg-red-500 text-white px-4 py-1 rounded hover:bg-red-600">
          <i class="bi bi-briefcase mr-1"></i> Post a Job
        </Link>
        <Link href="/logistics" class="text-gray-800 font-medium hover:text-orange-500">
          <i class="bi bi-truck mr-1"></i> Logistics
        </Link>
      </div>
    </div>
  </nav>
</div>
</template>

<style scoped>
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css');
</style>
