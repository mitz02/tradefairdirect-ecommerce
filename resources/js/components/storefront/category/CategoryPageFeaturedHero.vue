<script setup>
import { computed, ref } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { Search, ShoppingCart, Eye, Heart, Star, Menu, X } from 'lucide-vue-next'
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
  accentColor: { type: String, default: '#2563EB' },
})

const emit = defineEmits(['quick-view', 'add-to-cart'])

const page = usePage()
const storefrontUrl = computed(() => (props.vendor?.store_slug ? `/store/${props.vendor.store_slug}` : '/'))
const productUrl = (slug) => `/products/${slug}`

const themeColors = computed(() => {
  const c = props.vendor?.theme_settings?.colors
  const fallback = { primary: '#2563EB', secondary: '#1E40AF', accent: props.accentColor || '#2563EB', background: '#F8FAFC', text: '#111827' }
  return c && typeof c === 'object' ? { ...fallback, ...c } : fallback
})
const themePrimary = computed(() => themeColors.value.primary || themeColors.value.accent || props.accentColor || '#2563EB')
const themeAccent = computed(() => themeColors.value.accent || themeColors.value.primary || props.accentColor || '#2563EB')
const themeBg = computed(() => themeColors.value.background || '#FFFFFF')
const headerBackground = computed(() => {
  const h = props.vendor?.theme_settings?.header
  return (h && typeof h.background === 'string' && h.background) || themeBg.value
})
const baseUrl = computed(() => {
  const b = import.meta?.env?.BASE_URL || '/'
  return b.endsWith('/') ? b : `${b}/`
})
const siteLogoSrc = computed(() => `${baseUrl.value}images/logo2.png`)
const mobileLogoSrc = computed(() => {
  const logo = props.vendor?.store_logo
  if (logo && typeof logo === 'string') return logo.startsWith('http') || logo.startsWith('/') ? logo : `/${logo}`
  return siteLogoSrc.value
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

const logoutRoute = computed(() => {
  const auth = page.props?.auth
  const admin = page.props?.admin
  if (admin?.user) return '/admin/logout'
  if (auth?.vendor) return '/vendor/logout'
  if (auth?.buyer) return '/buyer/logout'
  if (auth?.logistics) return '/logistics/logout'
  return '/buyer/logout'
})

const loginUrl = computed(() => {
  const redirect = encodeURIComponent(window.location.origin + window.location.pathname)
  return `/buyer/login?redirect=${redirect}`
})

const registerUrl = computed(() => {
  const redirect = encodeURIComponent(window.location.origin + window.location.pathname)
  return `/buyer/register?redirect=${redirect}`
})

const handleLogout = () => {
  router.post(logoutRoute.value)
}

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

const displaySidebarCategories = computed(() => {
  const list = props.sidebarCategories && props.sidebarCategories.length
    ? props.sidebarCategories
    : props.storefrontCategories
  if (!Array.isArray(list) || !list.length) return []
  return list.map((c) => ({
    name: c.name,
    icon: c.icon ? (c.icon.startsWith('bi-') ? c.icon : `bi-${c.icon}`) : 'bi-bag',
    link: c.link || '/products',
    active: (props.categoryCustom && c.id !== undefined && String(c.id) === String(props.category?.id)) ||
      (!props.categoryCustom && c.slug === props.category?.slug),
  }))
})

const productsPerPage = computed(() =>
  Math.max(4, Math.min(48, Number(props.sections?.products_per_page) || 12))
)
const sortBy = ref('newest')
const inStockOnly = ref(false)
const onSaleOnly = ref(false)
const ratingMin = ref('')
const priceMin = ref('')
const priceMax = ref('')
const currentPage = ref(1)

const priceBounds = computed(() => {
  let list = [...(props.allProducts || [])]
  if (!list.length && (props.products?.data ?? []).length) list = [...(props.products.data || [])]
  if (!list.length) return { min: 0, max: 0 }
  const prices = list.map((p) => (p.sale_price ?? p.price) ?? 0).filter((n) => n > 0)
  return { min: prices.length ? Math.min(...prices) : 0, max: prices.length ? Math.max(...prices) : 0 }
})

const filteredSortedProducts = computed(() => {
  let list = [...(props.allProducts || [])]
  if (props.allProducts && props.allProducts.length === 0 && (props.products?.data ?? []).length) {
    list = [...(props.products.data || [])]
  }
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

const hasActiveFilters = computed(() =>
  inStockOnly.value || onSaleOnly.value || (ratingMin.value !== '' && ratingMin.value != null) ||
  (priceMin.value !== '' && priceMin.value != null) || (priceMax.value !== '' && priceMax.value != null)
)

function clearFilters() {
  sortBy.value = 'newest'
  inStockOnly.value = false
  onSaleOnly.value = false
  ratingMin.value = ''
  priceMin.value = ''
  priceMax.value = ''
  currentPage.value = 1
}

const total = computed(() => filteredSortedProducts.value.length)
const lastPage = computed(() => Math.max(1, Math.ceil(total.value / productsPerPage.value)))
const productList = computed(() => {
  const from = (currentPage.value - 1) * productsPerPage.value
  return filteredSortedProducts.value.slice(from, from + productsPerPage.value)
})

function onPageChange(p) {
  currentPage.value = p
}

function applyFilters() {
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
const categorySidebarOpen = ref(true)
</script>

<template>
  <div class="featured-hero-category" :style="{ backgroundColor: themeBg }">
    <header class="border-b border-gray-200 z-50 shadow-sm" :style="{ backgroundColor: headerBackground }">
      <div class="container mx-auto px-4 max-w-7xl">
        <div class="flex items-center justify-between py-3 gap-4">
          <div class="flex items-center gap-2 min-w-0">
            <Link :href="storefrontUrl" class="md:hidden flex-shrink-0" aria-label="Store home">
              <img
                :src="mobileLogoSrc"
                alt="Store logo"
                class="h-9 w-auto object-contain"
                onerror="this.src='/images/logo2.png'; this.onerror=null;"
              />
            </Link>
            <Link :href="storefrontUrl" class="hidden md:inline-block text-2xl font-bold truncate" :style="{ color: themeColors.text || '#111827' }">{{ vendor.store_name || 'Store' }}</Link>
          </div>
          <div class="hidden md:flex flex-1 max-w-2xl mx-8 relative">
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Search..."
              class="flex-1 w-full pl-4 pr-12 py-2.5 border border-gray-300 rounded-l-lg text-sm focus:outline-none focus:ring-2"
              :style="{ '--tw-ring-color': themePrimary }"
              @input="handleSearchInput"
              @blur="handleSearchBlur"
              @keydown.enter="handleSearchSubmit"
            />
            <button
              type="button"
              class="absolute right-0 top-0 bottom-0 text-white px-4 rounded-r-lg hover:opacity-90 transition-opacity"
              :style="{ backgroundColor: themePrimary }"
              @click="handleSearchSubmit"
            >
              <Search class="w-4 h-4" />
            </button>
            <div
              v-if="showSuggestions && searchSuggestions.length"
              class="absolute top-full left-0 right-0 mt-1 bg-white rounded-xl shadow-xl border z-50 max-h-80 overflow-y-auto"
            >
              <div
                v-for="s in searchSuggestions"
                :key="s.id"
                class="flex items-center gap-3 p-3 hover:bg-gray-50 border-b last:border-b-0"
              >
                <Link :href="productUrl(s.slug)" class="flex items-center gap-3 flex-1 min-w-0">
                  <img :src="s.image" :alt="s.name" class="w-12 h-12 object-cover rounded-lg border" />
                  <div class="flex-1 min-w-0">
                    <h4 class="font-semibold text-gray-900 text-sm truncate">{{ s.name }}</h4>
                    <p class="text-sm font-bold" :style="{ color: themePrimary }">{{ formatCurrency(s.price) }}</p>
                  </div>
                </Link>
                <button
                  type="button"
                  class="p-2 text-white rounded-lg hover:opacity-90"
                  :style="{ backgroundColor: themePrimary }"
                  @click.stop="emit('add-to-cart', s); showSuggestions = false"
                >
                  <ShoppingCart class="w-4 h-4" />
                </button>
              </div>
            </div>
          </div>
          <div class="flex items-center gap-3">
            <!-- Cart/Account hidden on mobile (moved to bottom nav) -->
            <Link :href="cartUrl" class="hidden md:flex relative p-2 hover:bg-gray-100 rounded-lg" title="Cart">
              <ShoppingCart class="w-5 h-5 text-gray-700" />
              <span class="absolute top-0 right-0 min-w-[1.25rem] h-5 px-1 bg-red-500 text-white text-xs font-bold rounded-full flex items-center justify-center">{{ cartCount }}</span>
            </Link>
            <div class="hidden md:flex items-center gap-2">
              <template v-if="isAuthenticated">
                <Link :href="accountUrl" class="px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg">Account</Link>
                <button
                  @click="handleLogout"
                  class="px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                >
                  Logout
                </button>
              </template>
              <template v-else>
                <Link
                  :href="loginUrl"
                  class="px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg"
                >
                  Login
                </Link>
                <Link
                  :href="registerUrl"
                  class="px-3 py-2 text-sm font-medium text-white rounded-lg transition-colors"
                  :style="{ backgroundColor: themePrimary }"
                >
                  Register
                </Link>
              </template>
            </div>
            <button class="lg:hidden p-2" @click="mobileMenuOpen = !mobileMenuOpen">
              <Menu v-if="!mobileMenuOpen" class="w-6 h-6" />
              <X v-else class="w-6 h-6" />
            </button>
          </div>
        </div>
        <div class="hidden lg:flex items-center justify-between py-3 border-t border-gray-200" :style="{ backgroundColor: headerBackground }">
          <button
            type="button"
            class="flex items-center gap-2 px-6 py-3 text-white font-semibold rounded-lg hover:opacity-90 transition-opacity"
            :style="{ backgroundColor: themePrimary }"
            @click="categorySidebarOpen = !categorySidebarOpen"
          >
            <i class="bi bi-list"></i>
            Browse Categories &amp; Filters
          </button>
          <nav class="flex items-center gap-6">
            <Link href="/" class="font-medium transition-colors hover:opacity-80" :style="{ color: themeColors.text || '#374151' }">Home</Link>
            <Link href="/jobs" class="font-medium transition-colors hover:opacity-80" :style="{ color: themeColors.text || '#374151' }">Jobs</Link>
            <Link href="/products" class="font-medium transition-colors hover:opacity-80" :style="{ color: themeColors.text || '#374151' }">Products</Link>
            <Link :href="storefrontUrl" class="font-medium transition-colors hover:opacity-80" :style="{ color: themePrimary }">Store</Link>
          </nav>
        </div>
      </div>
    </header>

    <div class="container mx-auto px-4 max-w-7xl py-4 md:py-6 pb-20 md:pb-6">
      <div class="flex flex-col lg:flex-row gap-4 lg:gap-6">
        <aside
          :class="['lg:w-72 xl:w-80 flex-shrink-0 self-start transition-all', categorySidebarOpen ? 'block' : 'hidden lg:block']"
          style="position: sticky; top: 100px;"
        >
          <div class="rounded-xl border border-gray-200 shadow-sm overflow-hidden space-y-4" :style="{ backgroundColor: themeBg }">
            <div class="border-b border-gray-200 p-3">
              <h3 class="text-sm font-semibold uppercase tracking-wider mb-2" :style="{ color: themeColors.text || '#111827' }">Categories</h3>
              <nav class="space-y-0.5">
                <Link
                  v-for="(cat, idx) in displaySidebarCategories"
                  :key="idx"
                  :href="cat.link"
                  :class="[
                    'flex items-center justify-between p-3 rounded-lg transition-colors',
                    cat.active ? 'font-medium' : 'hover:bg-gray-100',
                  ]"
                  :style="cat.active ? { backgroundColor: themePrimary + '20', color: themePrimary } : { color: themeColors.text || '#374151' }"
                >
                  <div class="flex items-center gap-3">
                    <i :class="`bi ${cat.icon || 'bi-bag'} text-lg`"></i>
                    <span>{{ cat.name }}</span>
                  </div>
                </Link>
                <Link
                  :href="storefrontUrl"
                  class="flex items-center justify-center gap-2 p-3 rounded-lg mt-2 font-semibold hover:bg-gray-100 transition-colors"
                  :style="{ color: themePrimary }"
                >
                  View All Categories
                </Link>
              </nav>
            </div>

            <div class="p-3 border-b border-gray-200">
              <h3 class="text-sm font-semibold uppercase tracking-wider mb-3" :style="{ color: themeColors.text || '#111827' }">Filters</h3>
              <div class="space-y-4">
                <div>
                  <label class="block text-xs font-medium text-gray-500 mb-1">Sort</label>
                  <select
                    v-model="sortBy"
                    @change="applyFilters"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-offset-0"
                    :style="{ '--tw-ring-color': themePrimary }"
                  >
                    <option value="newest">Newest</option>
                    <option value="price_asc">Price: Low to High</option>
                    <option value="price_desc">Price: High to Low</option>
                    <option value="name_asc">Name: A–Z</option>
                  </select>
                </div>
                <label class="flex items-center gap-2 text-sm cursor-pointer" :style="{ color: themeColors.text || '#374151' }">
                  <input type="checkbox" v-model="inStockOnly" @change="applyFilters" class="rounded border-gray-300" />
                  <span>In stock only</span>
                </label>
                <label class="flex items-center gap-2 text-sm cursor-pointer" :style="{ color: themeColors.text || '#374151' }">
                  <input type="checkbox" v-model="onSaleOnly" @change="applyFilters" class="rounded border-gray-300" />
                  <span>On sale only</span>
                </label>
                <div>
                  <label class="block text-xs font-medium text-gray-500 mb-1">Rating (min)</label>
                  <select
                    v-model="ratingMin"
                    @change="applyFilters"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-offset-0"
                    :style="{ '--tw-ring-color': themePrimary }"
                  >
                    <option value="">Any</option>
                    <option value="4">4+ stars</option>
                    <option value="3">3+ stars</option>
                  </select>
                </div>
                <div>
                  <label class="block text-xs font-medium text-gray-500 mb-1">Price range (NGN)</label>
                  <div class="flex gap-2">
                    <input
                      v-model="priceMin"
                      type="number"
                      min="0"
                      step="100"
                      placeholder="Min"
                      class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm"
                      @change="applyFilters"
                    />
                    <input
                      v-model="priceMax"
                      type="number"
                      min="0"
                      step="100"
                      placeholder="Max"
                      class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm"
                      @change="applyFilters"
                    />
                  </div>
                  <p class="text-xs text-gray-400 mt-1">Min {{ formatCurrency(priceBounds.min) }} – Max {{ formatCurrency(priceBounds.max) }}</p>
                </div>
                <button
                  v-if="hasActiveFilters"
                  type="button"
                  class="w-full py-2 text-sm font-medium rounded-lg border hover:bg-gray-50 transition-colors"
                  :style="{ borderColor: themePrimary, color: themePrimary }"
                  @click="clearFilters"
                >
                  Clear filters
                </button>
              </div>
            </div>
          </div>
        </aside>

        <main id="category-products" class="flex-1 min-w-0 scroll-mt-4">
          <div class="flex flex-wrap items-center justify-between gap-3 mb-4 md:mb-6">
            <div>
              <h1 class="text-2xl sm:text-3xl md:text-4xl font-bold mb-1 md:mb-2" :style="{ color: themeColors.text || '#111827' }">{{ category.name }}</h1>
              <p class="text-sm md:text-base text-gray-500">{{ total }} products</p>
            </div>
            <button
              type="button"
              class="lg:hidden flex items-center gap-2 px-4 py-2 rounded-lg border text-sm font-medium transition-colors"
              :style="{ borderColor: themePrimary, color: themePrimary }"
              @click="categorySidebarOpen = !categorySidebarOpen"
            >
              <i class="bi bi-funnel"></i>
              {{ categorySidebarOpen ? 'Hide' : 'Show' }} filters &amp; categories
            </button>
          </div>

          <div v-if="productList.length" class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 md:gap-4">
            <div
              v-for="product in productList"
              :key="product.id"
              class="group rounded-lg overflow-hidden hover:shadow-xl transition-all border border-gray-200"
              :style="{ backgroundColor: themeBg }"
            >
              <div class="relative aspect-square overflow-hidden bg-gray-100">
                <Link :href="productUrl(product.slug)" class="block absolute inset-0 z-0">
                  <img
                    :src="getProductImage(product)"
                    :alt="product.name"
                    class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                  />
                </Link>
                <div class="absolute top-2 right-2 flex flex-col gap-2 opacity-0 group-hover:opacity-100 translate-y-2 group-hover:translate-y-0 transition-all z-10">
                  <button
                    type="button"
                    class="w-10 h-10 bg-white rounded-full shadow-lg flex items-center justify-center hover:scale-110 transition-all"
                    :style="{ color: themeColors.text || '#374151' }"
                    @click.stop="emit('quick-view', product)"
                  >
                    <Eye class="w-5 h-5" />
                  </button>
                  <button
                    type="button"
                    :disabled="getStockStatus(product) === 'out_of_stock'"
                    class="w-10 h-10 rounded-full shadow-lg flex items-center justify-center text-white hover:opacity-90 hover:scale-110 disabled:opacity-50 disabled:cursor-not-allowed transition-all"
                    :style="{ backgroundColor: themePrimary }"
                    @click.stop="emit('add-to-cart', product)"
                  >
                    <ShoppingCart class="w-5 h-5" />
                  </button>
                </div>
              </div>
              <div class="p-4">
                <Link :href="productUrl(product.slug)" class="block">
                  <h3 class="font-semibold text-gray-900 text-sm mb-2 line-clamp-2 min-h-[2.5rem]">{{ product.name }}</h3>
                </Link>
                <div class="flex items-center gap-1 mb-2">
                  <Star
                    v-for="i in 5"
                    :key="i"
                    :class="['w-3 h-3', i <= Math.round(product.average_rating || 5) ? 'text-yellow-400 fill-yellow-400' : 'text-gray-300 fill-gray-300']"
                  />
                  <span class="text-xs text-gray-500">({{ product.total_reviews || 0 }})</span>
                </div>
                <div class="flex items-baseline gap-2">
                  <span class="text-lg font-bold" :style="{ color: themePrimary }">{{ formatCurrency(product.sale_price || product.price) }}</span>
                  <span v-if="product.sale_price" class="text-sm text-gray-400 line-through">{{ formatCurrency(product.price) }}</span>
                </div>
              </div>
            </div>
          </div>

          <div v-else class="py-16 text-center" :style="{ color: themeColors.text || '#6b7280' }">
            <p>{{ hasActiveFilters ? 'No products match your filters.' : 'No products in this category.' }}</p>
            <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
              <template v-if="hasActiveFilters">
                <button type="button" class="font-semibold hover:underline" :style="{ color: themePrimary }" @click="clearFilters">Clear filters</button>
                <span>or</span>
              </template>
              <Link :href="storefrontUrl" class="font-semibold hover:underline" :style="{ color: themePrimary }">Back to store</Link>
            </div>
          </div>

          <StorefrontPagination
            v-if="lastPage > 1"
            :current-page="currentPage"
            :last-page="lastPage"
            :total="total"
            :per-page="productsPerPage"
            :accent-color="themeAccent"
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
