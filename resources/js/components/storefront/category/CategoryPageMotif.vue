<script setup>
import { computed, ref } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { Search, ShoppingCart, Eye, Heart, Star, Menu, X, Package } from 'lucide-vue-next'
import StorefrontPagination from '@/components/storefront/StorefrontPagination.vue'
import StorefrontBottomNav from '@/components/storefront/StorefrontBottomNav.vue'

const props = defineProps({
  vendor: { type: Object, required: true },
  category: { type: Object, required: true },
  products: { type: Object, required: true },
  allProducts: { type: Array, default: () => [] },
  sections: { type: Object, default: () => ({}) },
  storefrontCategories: { type: Array, default: () => [] },
  sidebarCategories: { type: Array, default: () => [] },
  categoryCustom: { type: Boolean, default: false },
  cartCount: { type: Number, default: 0 },
  cartUrl: { type: String, default: '/guest/cart' },
  accentColor: { type: String, default: '#EC4899' },
})

const emit = defineEmits(['quick-view', 'add-to-cart'])

const page = usePage()
const storefrontUrl = computed(() => (props.vendor?.store_slug ? `/store/${props.vendor.store_slug}` : '/'))
const productUrl = (slug) => `/products/${slug}`

const logoSrc = computed(() => {
  if (props.vendor.store_logo) {
    return props.vendor.store_logo.startsWith('http') || props.vendor.store_logo.startsWith('/') 
      ? props.vendor.store_logo 
      : `/storage/${props.vendor.store_logo}`
  }
  return '/images/logo2.png'
})

// Helper to get category link
const getCategoryLink = (cat) => {
  // If link is already provided (from backend), use it
  if (cat.link) return cat.link
  // Otherwise construct it from slug
  if (cat.slug && props.vendor.store_slug) {
    return `/store/${props.vendor.store_slug}/category/${cat.slug}`
  }
  return '/products'
}

// Filter categories to only show vendor-created categories (from custom product sections)
const headerCategories = computed(() => {
  // Prioritize sidebarCategories (vendor-created) - these are the categories created when vendor creates custom sections
  const categories = props.sidebarCategories?.length > 0 ? props.sidebarCategories : []
  if (!Array.isArray(categories) || categories.length === 0) return []
  
  // Filter to only show categories that have section_id (vendor-created category linked to custom product section) OR are "All Products"
  return categories.filter(cat => {
    // Always include "All Products" category
    if (cat.id === 'all-products') return true
    // Must have section_id - this means it was created as a result of vendor creating a custom product section
    if (!cat.section_id) return false
    // Include all categories with section_id (they're linked to vendor-created sections)
    return true
  }).map(cat => ({
    ...cat,
    link: getCategoryLink(cat) // Ensure link is set
  }))
})

const themePrimary = computed(() => props.accentColor || '#EC4899')

// Global theme background color (from general storefront settings)
const themeBackground = computed(() => {
  const colors = props.vendor?.theme_settings?.colors
  return colors?.background || '#FFFFFF'
})

// Header background (color / image) from theme_settings.header
const headerBackground = computed(() => props.vendor?.theme_settings?.header?.background || '#FFFFFF')
const headerBackgroundImage = computed(() => {
  const u = props.vendor?.theme_settings?.header?.background_image
  return u && typeof u === 'string' ? u : null
})
const headerStyle = computed(() => {
  const bg = headerBackground.value
  const img = headerBackgroundImage.value
  const style = { backgroundColor: bg }
  if (img) {
    style.backgroundImage = `url(${img})`
    style.backgroundSize = 'cover'
    style.backgroundPosition = 'center'
  }
  return style
})
const isHeaderDark = computed(() => {
  if (headerBackgroundImage.value) return true
  const hex = (headerBackground.value || '#FFFFFF').replace('#', '')
  if (hex.length !== 6) return false
  const r = parseInt(hex.slice(0, 2), 16) / 255
  const g = parseInt(hex.slice(2, 4), 16) / 255
  const b = parseInt(hex.slice(4, 6), 16) / 255
  const luminance = 0.299 * r + 0.587 * g + 0.114 * b
  return luminance < 0.5
})

const displaySidebarCategories = computed(() => {
  const list = props.sidebarCategories?.length ? props.sidebarCategories : props.storefrontCategories
  if (!Array.isArray(list) || !list.length) return []
  return list.map((c) => ({
    name: c.name,
    icon: c.icon ? (c.icon.startsWith('bi-') ? c.icon : `bi-${c.icon}`) : 'bi-bag',
    link: c.link || '/products',
    active: (props.categoryCustom && c.id != null && String(c.id) === String(props.category?.id)) || (!props.categoryCustom && c.slug === props.category?.slug),
  }))
})

const accountUrl = computed(() => {
  const auth = page.props?.auth
  const admin = page.props?.admin
  if (admin?.user) return '/admin/dashboard'
  if (auth?.vendor) return '/vendor/dashboard'
  if (auth?.buyer) return '/buyer/dashboard'
  if (auth?.logistics) return '/logistics/dashboard'
  const r = encodeURIComponent(window.location.origin + storefrontUrl.value)
  return `/buyer/login?redirect=${r}`
})

const isAuthenticated = computed(() => {
  const auth = page.props?.auth
  return !!(auth?.buyer || auth?.vendor || auth?.admin || auth?.logistics)
})

const loginUrl = computed(() => {
  const redirect = encodeURIComponent(window.location.origin + window.location.pathname)
  return `/buyer/login?redirect=${redirect}`
})

const favoriteCount = computed(() => page.props?.favoriteCount ?? 0)

const formatCurrency = (amount) =>
  new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(amount || 0)

const getProductImage = (p) => {
  if (p?.images && Array.isArray(p.images) && p.images.length) {
    const first = p.images[0]
    if (typeof first === 'string') return first.startsWith('http') || first.startsWith('/') ? first : `/storage/${first}`
  }
  return 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=800&h=800&fit=crop'
}

const getStockStatus = (p) => ((p?.stock_quantity ?? 0) > 0 ? 'in_stock' : 'out_of_stock')

const productsPerPage = computed(() => Math.max(4, Math.min(48, Number(props.sections?.products_per_page) || 12)))
const sortBy = ref('newest')
const inStockOnly = ref(false)
const onSaleOnly = ref(false)
const ratingMin = ref('')
const priceMin = ref('')
const priceMax = ref('')
const currentPage = ref(1)
const sidebarOpen = ref(true)

const priceBounds = computed(() => {
  let list = [...(props.allProducts || [])]
  if (!list.length && (props.products?.data ?? []).length) list = [...(props.products.data || [])]
  if (!list.length) return { min: 0, max: 0 }
  const prices = list.map((p) => (p.sale_price ?? p.price) ?? 0).filter((n) => n > 0)
  return { min: prices.length ? Math.min(...prices) : 0, max: prices.length ? Math.max(...prices) : 0 }
})

const filteredSortedProducts = computed(() => {
  let list = [...(props.allProducts || [])]
  if (!list.length && (props.products?.data ?? []).length) list = [...(props.products.data || [])]
  if (inStockOnly.value) list = list.filter((p) => (p.stock_quantity ?? 0) > 0)
  if (onSaleOnly.value) list = list.filter((p) => p.sale_price != null && p.sale_price < (p.price ?? 0))
  const r = parseFloat(ratingMin.value)
  if (!Number.isNaN(r) && r >= 1 && r <= 5) list = list.filter((p) => (p.average_rating ?? 0) >= r)
  const min = parseFloat(priceMin.value)
  const max = parseFloat(priceMax.value)
  if (!Number.isNaN(min) && min > 0) list = list.filter((p) => ((p.sale_price ?? p.price) ?? 0) >= min)
  if (!Number.isNaN(max) && max > 0) list = list.filter((p) => ((p.sale_price ?? p.price) ?? 0) <= max)
  const s = sortBy.value
  if (s === 'price_asc') list.sort((a, b) => ((a.sale_price ?? a.price) ?? 0) - ((b.sale_price ?? b.price) ?? 0))
  else if (s === 'price_desc') list.sort((a, b) => ((b.sale_price ?? b.price) ?? 0) - ((a.sale_price ?? a.price) ?? 0))
  else if (s === 'name_asc') list.sort((a, b) => (a.name || '').localeCompare(b.name || ''))
  else list.sort((a, b) => new Date(b.created_at || 0) - new Date(a.created_at || 0))
  return list
})

const total = computed(() => filteredSortedProducts.value.length)
const lastPage = computed(() => Math.max(1, Math.ceil(total.value / productsPerPage.value)))
const productList = computed(() => {
  const from = (currentPage.value - 1) * productsPerPage.value
  return filteredSortedProducts.value.slice(from, from + productsPerPage.value)
})

const hasActiveFilters = computed(() =>
  inStockOnly.value || onSaleOnly.value || (ratingMin.value !== '' && ratingMin.value != null) ||
  (priceMin.value !== '' && priceMin.value != null) || (priceMax.value !== '' && priceMax.value != null)
)

function onPageChange(p) { currentPage.value = p }
function applyFilters() { currentPage.value = 1 }
function clearFilters() {
  sortBy.value = 'newest'
  inStockOnly.value = false
  onSaleOnly.value = false
  ratingMin.value = ''
  priceMin.value = ''
  priceMax.value = ''
  currentPage.value = 1
}

const searchQuery = ref('')
const showSuggestions = ref(false)
const searchSuggestions = ref([])
let searchDebounce = null

const handleSearchInput = (e) => {
  searchQuery.value = e.target.value
  showSuggestions.value = false
  if (searchQuery.value.length < 2) {
    searchSuggestions.value = []
    return
  }
  if (searchDebounce) clearTimeout(searchDebounce)
  searchDebounce = setTimeout(async () => {
    try {
      const res = await fetch(`/store/${props.vendor.store_slug}/autocomplete?q=${encodeURIComponent(searchQuery.value)}`)
      if (res.ok) {
        const data = await res.json()
        searchSuggestions.value = data || []
        showSuggestions.value = (data && data.length) > 0
      }
    } catch (_) {}
  }, 300)
}

const handleSearchSubmit = () => {
  if (searchQuery.value.trim())
    router.get(`/store/${props.vendor.store_slug}`, { search: searchQuery.value.trim() }, { preserveState: true })
}

const handleSearchBlur = () => {
  setTimeout(() => { showSuggestions.value = false }, 200)
}

const mobileMenuOpen = ref(false)
const categoriesMenuOpen = ref(false)
</script>

<template>
  <div
    class="motif-category min-h-screen relative overflow-hidden"
    :style="{ backgroundColor: themeBackground }"
  >
    <!-- Decorative Background Circles -->
    <div class="fixed inset-0 pointer-events-none z-0">
      <div class="absolute top-20 left-10 w-32 h-32 bg-pink-200/30 rounded-full blur-2xl"></div>
      <div class="absolute top-40 left-32 w-24 h-24 bg-pink-200/40 rounded-full blur-xl"></div>
      <div class="absolute top-10 right-20 w-40 h-40 bg-cyan-200/30 rounded-full blur-2xl"></div>
      <div class="absolute bottom-20 left-16 w-36 h-36 bg-cyan-200/30 rounded-full blur-2xl"></div>
    </div>

    <!-- Top Bar (uses header background from theme) -->
    <div
      class="relative z-10 border-b border-gray-200/50 py-2 transition-colors"
      :style="headerStyle"
    >
      <div class="container mx-auto px-4 max-w-7xl">
        <div
          class="flex items-center justify-end gap-6 text-xs md:text-sm transition-colors"
          :class="isHeaderDark ? 'text-gray-200' : 'text-gray-500'"
        >
          <Link href="/buyer/favorites" class="hover:opacity-80 transition-opacity" :class="isHeaderDark ? 'text-gray-200' : 'hover:text-gray-900'">WISHLIST</Link>
          <Link :href="cartUrl" class="hover:opacity-80 transition-opacity" :class="isHeaderDark ? 'text-gray-200' : 'hover:text-gray-900'">MY CART</Link>
          <Link v-if="!isAuthenticated" :href="loginUrl" class="hover:opacity-80 transition-opacity" :class="isHeaderDark ? 'text-gray-200' : 'hover:text-gray-900'">LOGIN</Link>
          <Link v-else :href="accountUrl" class="hover:opacity-80 transition-opacity" :class="isHeaderDark ? 'text-gray-200' : 'hover:text-gray-900'">ACCOUNT</Link>
        </div>
      </div>
    </div>

    <!-- Header (uses header background from theme) -->
    <header
      class="relative z-10 border-b-2 border-gray-200/50 sticky top-0 shadow-md transition-colors"
      :style="headerStyle"
    >
      <div class="container mx-auto px-4 max-w-7xl">
        <!-- Top Header Row -->
        <div class="flex items-center justify-between gap-4 py-3">
          <!-- Logo -->
          <Link :href="storefrontUrl" class="flex-shrink-0 flex items-center gap-2">
            <img 
              :src="logoSrc" 
              :alt="vendor.store_name" 
              class="h-10 md:h-14 object-contain" 
              style="filter: hue-rotate(180deg) brightness(1.2);"
              onerror="this.src='/images/logo2.png'; this.onerror=null;"
            />
            <div class="hidden lg:block" :class="isHeaderDark ? 'text-white' : 'text-gray-900'">
              <h1 class="text-lg font-bold">{{ vendor.store_name }}</h1>
              <p class="text-xs" :class="isHeaderDark ? 'text-gray-300' : 'text-gray-500'">Your Trusted Store</p>
            </div>
          </Link>

          <!-- Search Bar -->
          <div class="flex-1 max-w-2xl mx-4 relative hidden md:block">
            <div class="relative">
              <Search class="absolute left-4 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400" />
              <input
                v-model="searchQuery"
                type="text"
                placeholder="Search products, brands, and more..."
                class="w-full pl-12 pr-14 py-2.5 rounded-lg border-2 border-gray-200 bg-gray-50 text-gray-900 focus:outline-none focus:ring-2 focus:ring-pink-400 focus:border-pink-400 focus:bg-white transition-all text-sm"
                @input="handleSearchInput"
                @blur="handleSearchBlur"
                @keydown.enter="handleSearchSubmit"
              />
              <button
                type="button"
                @click="handleSearchSubmit"
                class="absolute right-2 top-1/2 transform -translate-y-1/2 px-4 py-1.5 bg-gradient-to-r from-blue-400 to-blue-500 hover:from-blue-500 hover:to-blue-600 rounded-lg flex items-center justify-center transition-all text-white text-xs font-semibold shadow-md"
              >
                <Search class="w-4 h-4 mr-1" />
                Search
              </button>
            </div>
            
            <!-- Search Suggestions -->
            <div
              v-if="showSuggestions && searchSuggestions.length"
              class="absolute top-full left-0 right-0 mt-2 bg-white rounded-xl shadow-2xl border-2 border-gray-200 z-50 max-h-96 overflow-y-auto"
            >
              <div
                v-for="s in searchSuggestions"
                :key="s.id"
                class="flex items-center gap-3 p-3 hover:bg-pink-50 border-b border-gray-100 last:border-b-0 transition-colors"
              >
                <Link :href="productUrl(s.slug)" class="flex items-center gap-3 flex-1 min-w-0">
                  <img :src="s.image" :alt="s.name" class="w-14 h-14 object-cover rounded-lg border-2 border-gray-200" />
                  <div class="flex-1 min-w-0">
                    <h4 class="font-semibold text-gray-900 text-sm truncate">{{ s.name }}</h4>
                    <p class="text-sm font-bold text-pink-600">{{ formatCurrency(s.price) }}</p>
                  </div>
                </Link>
                <button
                  type="button"
                  class="p-2 rounded-lg text-white hover:scale-110 transition-transform shadow-md"
                  :style="{ backgroundColor: themePrimary }"
                  @click.stop="emit('add-to-cart', s); showSuggestions = false"
                >
                  <ShoppingCart class="w-4 h-4" />
                </button>
              </div>
            </div>
          </div>

          <!-- Right Actions -->
          <div class="flex items-center gap-3">
            <!-- Cart Icon -->
            <Link
              :href="cartUrl"
              class="relative flex items-center justify-center w-11 h-11 rounded-full bg-gradient-to-br from-cyan-300 to-cyan-400 hover:from-cyan-400 hover:to-cyan-500 transition-all shadow-md hover:shadow-lg flex-shrink-0"
            >
              <ShoppingCart class="w-5 h-5 text-cyan-800" />
              <span
                v-if="cartCount > 0"
                class="absolute -top-1 -right-1 min-w-[20px] h-[20px] px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center border-2 border-white shadow-lg"
              >
                {{ cartCount > 99 ? '99+' : cartCount }}
              </span>
            </Link>

            <!-- Mobile Menu Button -->
            <button class="md:hidden p-2 rounded-lg hover:bg-gray-100 transition-colors" @click="mobileMenuOpen = !mobileMenuOpen">
              <Menu v-if="!mobileMenuOpen" class="w-6 h-6" :class="isHeaderDark ? 'text-white' : 'text-gray-700'" />
              <X v-else class="w-6 h-6" :class="isHeaderDark ? 'text-white' : 'text-gray-700'" />
            </button>
          </div>
        </div>

        <!-- Mobile Search -->
        <div class="md:hidden pb-3">
          <div class="relative">
            <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400" />
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Search products..."
              class="w-full pl-10 pr-12 py-2.5 rounded-lg border-2 border-gray-200 bg-gray-50 text-gray-900 focus:outline-none focus:ring-2 focus:ring-pink-400 focus:border-pink-400 focus:bg-white text-sm"
              @input="handleSearchInput"
              @blur="handleSearchBlur"
              @keydown.enter="handleSearchSubmit"
            />
            <button
              type="button"
              @click="handleSearchSubmit"
              class="absolute right-2 top-1/2 transform -translate-y-1/2 px-3 py-1 bg-blue-400 hover:bg-blue-500 rounded-lg flex items-center justify-center text-white text-xs font-semibold"
            >
              Search
            </button>
          </div>
        </div>

        <!-- Navigation -->
        <nav class="hidden md:flex items-center gap-4 pb-3 border-t border-gray-100 pt-3">
          <div class="relative">
            <button
              @click="categoriesMenuOpen = !categoriesMenuOpen"
              class="flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-pink-500 to-pink-600 text-white rounded-lg font-semibold uppercase text-xs hover:from-pink-600 hover:to-pink-700 transition-all shadow-md whitespace-nowrap"
            >
              <Menu class="w-4 h-4" />
              CATEGORIES
            </button>
            <!-- Categories Dropdown -->
            <div
              v-if="categoriesMenuOpen"
              class="absolute top-full left-0 mt-2 w-72 bg-white rounded-lg shadow-2xl border-2 border-gray-200 z-50 py-2 max-h-96 overflow-y-auto"
              @click.stop
            >
              <Link
                v-for="cat in headerCategories"
                :key="cat.id"
                :href="cat.link"
                class="block px-4 py-2.5 text-sm text-gray-700 hover:bg-pink-50 hover:text-pink-600 transition-colors font-medium"
                @click="categoriesMenuOpen = false"
              >
                {{ cat.name }}
              </Link>
            </div>
          </div>
          <!-- All Categories in a Row -->
          <div class="flex-1 flex items-center gap-3 md:gap-4 lg:gap-5 overflow-x-auto scrollbar-hide pb-1">
            <Link
              v-for="cat in headerCategories"
              :key="cat.id"
              :href="cat.link"
              class="text-gray-700 hover:text-pink-600 font-semibold uppercase text-xs transition-colors whitespace-nowrap border-b-2 border-transparent hover:border-pink-500 pb-1 flex-shrink-0"
            >
              {{ cat.name }}
            </Link>
          </div>
        </nav>
      </div>
    </header>

    <div class="relative z-10 container mx-auto px-4 max-w-7xl py-6 md:py-8 pb-20 md:pb-8">
      <div class="flex flex-col lg:flex-row gap-6 lg:gap-8">
        <aside
          :class="['lg:w-72 xl:w-80 flex-shrink-0 self-start transition-all', sidebarOpen ? 'block' : 'hidden lg:block']"
          style="position: sticky; top: 120px;"
        >
          <div class="bg-gradient-to-br from-white to-gray-50 rounded-xl border-2 border-gray-200 shadow-lg overflow-hidden space-y-4">
            <div class="p-5 border-b-2 border-gray-200 bg-white">
              <h3 class="text-lg font-bold text-gray-900 mb-4">CATEGORIES</h3>
              <nav class="space-y-1">
                <Link
                  v-for="(cat, idx) in displaySidebarCategories"
                  :key="idx"
                  :href="cat.link"
                  :class="['flex items-center justify-between p-3 rounded-lg transition-all', cat.active ? 'font-semibold shadow-sm' : 'hover:bg-gray-100']"
                  :style="cat.active ? { backgroundColor: themePrimary + '20', color: themePrimary, borderLeft: `4px solid ${themePrimary}` } : {}"
                >
                  <div class="flex items-center gap-3">
                    <i :class="`bi ${cat.icon || 'bi-bag'} text-lg`"></i>
                    <span class="text-sm">{{ cat.name }}</span>
                  </div>
                </Link>
                <Link
                  :href="storefrontUrl"
                  class="flex items-center justify-center gap-2 p-3 rounded-lg mt-2 font-semibold hover:bg-pink-50 transition-colors border-2 border-dashed"
                  :style="{ borderColor: themePrimary, color: themePrimary }"
                >
                  <i class="bi bi-arrow-left"></i>
                  Back to Store
                </Link>
              </nav>
            </div>
            <div class="p-5 border-b-2 border-gray-200 bg-white">
              <h3 class="text-lg font-bold text-gray-900 mb-4">FILTERS</h3>
              <div class="space-y-4">
                <div>
                  <label class="block text-xs font-semibold text-gray-700 mb-2 uppercase tracking-wide">Sort</label>
                  <select
                    v-model="sortBy"
                    @change="applyFilters"
                    class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-lg text-sm bg-white text-gray-900 focus:ring-2 focus:ring-pink-400 focus:border-pink-400 transition-all"
                  >
                    <option value="newest">Newest</option>
                    <option value="price_asc">Price: Low to High</option>
                    <option value="price_desc">Price: High to Low</option>
                    <option value="name_asc">Name: A–Z</option>
                  </select>
                </div>
                <label class="flex items-center gap-3 text-sm text-gray-700 cursor-pointer p-2 rounded-lg hover:bg-gray-50 transition-colors">
                  <input type="checkbox" v-model="inStockOnly" @change="applyFilters" class="w-4 h-4 rounded border-gray-300 text-pink-500 focus:ring-pink-400" />
                  <span class="font-medium">In stock only</span>
                </label>
                <label class="flex items-center gap-3 text-sm text-gray-700 cursor-pointer p-2 rounded-lg hover:bg-gray-50 transition-colors">
                  <input type="checkbox" v-model="onSaleOnly" @change="applyFilters" class="w-4 h-4 rounded border-gray-300 text-pink-500 focus:ring-pink-400" />
                  <span class="font-medium">On sale only</span>
                </label>
                <div>
                  <label class="block text-xs font-semibold text-gray-700 mb-2 uppercase tracking-wide">Rating (min)</label>
                  <select v-model="ratingMin" @change="applyFilters" class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-lg text-sm bg-white text-gray-900 focus:ring-2 focus:ring-pink-400 focus:border-pink-400">
                    <option value="">Any</option>
                    <option value="4">4+ stars</option>
                    <option value="3">3+ stars</option>
                  </select>
                </div>
                <div>
                  <label class="block text-xs font-semibold text-gray-700 mb-2 uppercase tracking-wide">Price Range (NGN)</label>
                  <div class="flex gap-2">
                    <input v-model="priceMin" type="number" min="0" step="100" placeholder="Min" class="flex-1 px-3 py-2 border-2 border-gray-200 rounded-lg text-sm bg-white text-gray-900 focus:ring-2 focus:ring-pink-400 focus:border-pink-400" @change="applyFilters" />
                    <input v-model="priceMax" type="number" min="0" step="100" placeholder="Max" class="flex-1 px-3 py-2 border-2 border-gray-200 rounded-lg text-sm bg-white text-gray-900 focus:ring-2 focus:ring-pink-400 focus:border-pink-400" @change="applyFilters" />
                  </div>
                  <p class="text-xs text-gray-500 mt-2">Min {{ formatCurrency(priceBounds.min) }} – Max {{ formatCurrency(priceBounds.max) }}</p>
                </div>
                <button
                  v-if="hasActiveFilters"
                  type="button"
                  class="w-full py-2.5 text-sm font-semibold rounded-lg border-2 hover:bg-gray-50 transition-all"
                  :style="{ borderColor: themePrimary, color: themePrimary }"
                  @click="clearFilters"
                >
                  Clear Filters
                </button>
              </div>
            </div>
          </div>
        </aside>

        <main id="category-products" class="flex-1 min-w-0 scroll-mt-4">
          <div class="flex flex-wrap items-center justify-between gap-4 mb-6 md:mb-8">
            <div>
              <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-gradient-to-r from-pink-50 to-cyan-50 mb-3 border-2 border-pink-200">
                <Package class="w-5 h-5" :style="{ color: themePrimary }" />
                <span class="text-sm font-bold text-gray-700">{{ category.name }}</span>
              </div>
              <h1 class="text-3xl sm:text-4xl md:text-5xl font-bold text-gray-900 mb-2">{{ category.name }}</h1>
              <p class="text-base text-gray-600">{{ total }} products available</p>
            </div>
            <button
              type="button"
              class="lg:hidden flex items-center gap-2 px-4 py-2.5 rounded-lg border-2 text-sm font-semibold transition-all"
              :style="{ borderColor: themePrimary, color: themePrimary }"
              @click="sidebarOpen = !sidebarOpen"
            >
              <i class="bi bi-funnel"></i>
              {{ sidebarOpen ? 'Hide' : 'Show' }} Filters
            </button>
          </div>

          <div v-if="productList.length" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-4 xl:grid-cols-4 gap-5 md:gap-6">
            <div
              v-for="product in productList"
              :key="product.id"
              class="group bg-white rounded-xl border-2 border-gray-200 overflow-hidden hover:border-pink-300 transition-all hover:shadow-xl"
            >
            <div class="relative aspect-square overflow-hidden bg-gray-100">
              <Link :href="productUrl(product.slug)" class="block h-full">
                <img
                  :src="getProductImage(product)"
                  :alt="product.name"
                  class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-300"
                />
              </Link>
              <div class="absolute top-3 right-3 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity z-10">
                <button
                  type="button"
                  class="w-10 h-10 bg-white/95 rounded-full shadow-lg flex items-center justify-center text-gray-700 hover:text-pink-600 hover:scale-110 transition-all"
                  @click.stop="emit('quick-view', product)"
                >
                  <Eye class="w-5 h-5" />
                </button>
                <button
                  type="button"
                  :disabled="getStockStatus(product) === 'out_of_stock'"
                  class="w-10 h-10 rounded-full shadow-lg flex items-center justify-center text-white hover:opacity-90 hover:scale-110 disabled:opacity-50 transition-all"
                  :style="{ backgroundColor: themePrimary }"
                  @click.stop="emit('add-to-cart', product)"
                >
                  <ShoppingCart class="w-5 h-5" />
                </button>
              </div>
            </div>
            <div class="p-5">
              <Link :href="productUrl(product.slug)" class="block">
                <h3 class="font-semibold text-base text-gray-900 mb-2 line-clamp-2 min-h-[3rem] group-hover:text-pink-600 transition-colors">{{ product.name }}</h3>
              </Link>
              <div class="flex items-center gap-1 mb-2">
                <Star
                  v-for="i in 5"
                  :key="i"
                  :class="['w-4 h-4', i <= Math.round(product.average_rating || 5) ? 'text-yellow-400 fill-yellow-400' : 'text-gray-300 fill-gray-300']"
                />
                <span class="text-xs text-gray-500 ml-1">({{ product.total_reviews || 0 }})</span>
              </div>
              <div class="flex items-baseline gap-2">
                <span v-if="product.sale_price" class="text-sm text-gray-400 line-through">{{ formatCurrency(product.price) }}</span>
                <span class="text-lg font-bold" :style="{ color: themePrimary }">{{ formatCurrency(product.sale_price || product.price) }}</span>
              </div>
            </div>
          </div>
        </div>

          <div v-else class="py-16 text-center text-gray-500">
            <div class="max-w-md mx-auto">
              <Package class="w-16 h-16 mx-auto mb-4 text-gray-300" />
              <p class="text-lg font-semibold mb-2">{{ hasActiveFilters ? 'No products match your filters.' : 'No products in this category.' }}</p>
              <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                <template v-if="hasActiveFilters">
                  <button type="button" class="px-6 py-2.5 font-semibold rounded-lg border-2 hover:bg-gray-50 transition-all" :style="{ borderColor: themePrimary, color: themePrimary }" @click="clearFilters">Clear Filters</button>
                  <span class="text-gray-400">or</span>
                </template>
                <Link :href="storefrontUrl" class="px-6 py-2.5 font-semibold rounded-lg border-2 hover:bg-gray-50 transition-all" :style="{ borderColor: themePrimary, color: themePrimary }">Back to Store</Link>
              </div>
            </div>
          </div>

          <StorefrontPagination
            v-if="lastPage > 1"
            :current-page="currentPage"
            :last-page="lastPage"
            :total="total"
            :per-page="productsPerPage"
            :accent-color="themePrimary"
            scroll-target-id="category-products"
            @page-change="onPageChange"
          />
        </main>
      </div>
    </div>

    <!-- Mobile Bottom Navigation -->
    <StorefrontBottomNav
      :cart-count="cartCount"
      :cart-url="cartUrl"
      :account-url="accountUrl"
      :storefront-url="storefrontUrl"
      :accent-color="themePrimary"
      :favorite-count="favoriteCount"
    />
  </div>
</template>

<style scoped>
/* Hide scrollbar but allow scrolling */
.scrollbar-hide {
  -ms-overflow-style: none;  /* IE and Edge */
  scrollbar-width: none;  /* Firefox */
}

.scrollbar-hide::-webkit-scrollbar {
  display: none;  /* Chrome, Safari and Opera */
}
</style>
