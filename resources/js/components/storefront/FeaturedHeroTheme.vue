<script setup>
import { computed, ref } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { ShoppingCart, Eye, Heart, Star, Search, Menu, X, ChevronLeft, ChevronRight, Grid3x3 } from 'lucide-vue-next'
import StorefrontPagination from '@/components/storefront/StorefrontPagination.vue'
import StorefrontBottomNav from '@/components/storefront/StorefrontBottomNav.vue'

const productUrl = (slug) => `/products/${slug}`

const page = usePage()

const props = defineProps({
  products: {
    type: Array,
    required: true
  },
  accentColor: {
    type: String,
    default: '#2563EB'
  },
  sections: {
    type: Object,
    default: () => ({})
  },
  vendor: {
    type: Object,
    required: true
  },
  stats: {
    type: Object,
    default: () => ({})
  },
  storefrontCategories: {
    type: Array,
    default: () => []
  },
  sidebarCategories: {
    type: Array,
    default: () => []
  },
  cartCount: {
    type: Number,
    default: 0
  },
  cartUrl: {
    type: String,
    default: '/guest/cart'
  }
})

const emit = defineEmits(['quick-view', 'add-to-cart', 'toggle-wishlist', 'cart-click'])

// Get theme settings from vendor or use defaults
const getDefaultHero = () => ({
  subtitle: 'Up to 70% of on Black Friday',
  title_line1: 'TRENDY',
  title_line2: 'FASHION',
  title_line3: 'COLLECTION',
  button_text: 'Buy Now',
  image: 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=800&h=800&fit=crop',
})

const getDefaultColors = () => ({
  primary: '#2563EB',
  secondary: '#1E40AF',
  accent: '#9333EA',
  background: '#F8FAFC',
  text: '#111827',
})

const getDefaultPromoBanners = () => [
  {
    title: 'Gadget Store',
    subtitle: '30% Sale',
    button: 'Buy Now',
    bgColor: 'bg-blue-600',
    textColor: 'text-white',
    image: 'https://images.unsplash.com/photo-1572569511254-d8f925fe2cbb?w=400&h=300&fit=crop'
  },
  {
    title: 'Bundle Package',
    subtitle: 'Save 30%',
    button: 'See All',
    bgColor: 'bg-white',
    textColor: 'text-gray-900',
    image: 'https://images.unsplash.com/photo-1513475382585-d06e58bcb0e0?w=400&h=300&fit=crop'
  },
  {
    title: 'Valentines Offer',
    subtitle: '30% Sale',
    button: 'Buy Now',
    bgColor: 'bg-white',
    textColor: 'text-gray-900',
    image: 'https://images.unsplash.com/photo-1515562141207-7a88fb7ce338?w=400&h=300&fit=crop'
  },
  {
    title: 'Relax Chair',
    subtitle: 'New Arrival',
    button: 'Buy Now',
    bgColor: 'bg-white',
    textColor: 'text-gray-900',
    image: 'https://images.unsplash.com/photo-1506439773649-6e0eb8cfb237?w=400&h=300&fit=crop'
  }
]

const getDefaultSections = () => ({
  featured_title: 'Featured Item',
  bestsellers_title: 'Bestsellers',
  bestsellers_subtitle: 'Our most popular products',
  new_arrivals_title: 'New Arrivals',
  new_arrivals_subtitle: 'Latest additions to our store',
  top_rated_title: 'Top Rated Products',
  top_rated_subtitle: 'Highest rated by customers',
  special_offer_title: 'Special Weekend Sale',
  special_offer_subtitle: 'Get up to 50% off on selected items. Limited time offer!',
  special_offer_button: 'Shop Now',
})

const getDefaultFooter = () => ({
  description: props.vendor.store_description || 'Your trusted online marketplace for quality products. Shop with confidence and enjoy the best deals.',
  address: '123 Shopping Street, City, Country',
  phone: '+1 (234) 567-8900',
  email: `support@${props.vendor.store_slug || 'store'}.com`,
  hours: 'Mon - Sat: 9:00 AM - 8:00 PM',
})


// Use theme settings from vendor or defaults
const themeSettings = computed(() => {
  if (props.vendor.theme_settings) {
    // Handle both object and string (JSON) formats
    let settings = props.vendor.theme_settings
    if (typeof settings === 'string') {
      try {
        settings = JSON.parse(settings)
      } catch (e) {
        settings = null
      }
    }
    
    if (settings && typeof settings === 'object' && Object.keys(settings).length > 0) {
      return settings
    }
  }
  return {
    hero: getDefaultHero(),
    promotional_banners: getDefaultPromoBanners(),
    sections: getDefaultSections(),
    footer: getDefaultFooter(),
  }
})

const getThemeImage = (image, fallback = null) => {
  if (!image || typeof image !== 'string') {
    return fallback
  }
  if (image.startsWith('http') || image.startsWith('/') || image.startsWith('data:')) {
    return image
  }
  return `/storage/${image}`
}

const heroData = computed(() => themeSettings.value.hero || getDefaultHero())
const heroImageSrc = computed(() => getThemeImage(heroData.value.image, getDefaultHero().image))
const themeColors = computed(() => themeSettings.value.colors || getDefaultColors())
const headerBackground = computed(() => {
  const h = themeSettings.value?.header
  return (h && typeof h.background === 'string' && h.background) || themeColors.value.background || '#FFFFFF'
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
const themeStyle = computed(() => ({
  '--theme-primary': themeColors.value.primary,
  '--theme-secondary': themeColors.value.secondary,
  '--theme-accent': themeColors.value.accent,
  '--theme-background': themeColors.value.background,
  '--theme-text': themeColors.value.text,
  backgroundColor: themeColors.value.background,
  color: themeColors.value.text,
}))
const promoBannersData = computed(() => {
  const banners = themeSettings.value.promotional_banners || getDefaultPromoBanners()
  return banners.map(banner => ({
    title: banner.title || '',
    subtitle: banner.subtitle || '',
    button: banner.button || '',
    bgColor: banner.bg_color ? `bg-[${banner.bg_color}]` : (banner.bgColor || 'bg-blue-600'),
    textColor: banner.text_color ? `text-[${banner.text_color}]` : (banner.textColor || 'text-white'),
    image: getThemeImage(
      banner.image,
      'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=400&h=300&fit=crop'
    ),
    bg_color: banner.bg_color,
    text_color: banner.text_color,
  }))
})
const sectionsData = computed(() => themeSettings.value.sections || getDefaultSections())
const footerData = computed(() => themeSettings.value.footer || getDefaultFooter())
const customSections = computed(() => {
  const list = props.sections?.custom_sections
  return Array.isArray(list)
    ? list.map((section) => ({
      ...section,
      card_style: (section?.card_style || 'classic').toLowerCase(),
    }))
    : []
})
const customSectionsWithProducts = computed(() =>
  customSections.value.filter(section => Array.isArray(section.products) && section.products.length > 0)
)
// Note: Backend already filters by active status, but we keep this for safety

const productsPerPage = computed(() =>
  Math.max(4, Math.min(48, Number(props.sections?.products_per_page) || 12))
)
const allProductsPage = ref(1)
const customSectionPages = ref({})

const allProductsList = computed(() =>
  props.sections?.all_products_section?.products ?? props.products ?? []
)
const allProductsPaginated = computed(() => {
  const per = productsPerPage.value
  const page = allProductsPage.value
  const list = allProductsList.value
  return list.slice((page - 1) * per, page * per)
})
const allProductsLastPage = computed(() =>
  Math.max(1, Math.ceil(allProductsList.value.length / productsPerPage.value))
)
function setCustomSectionPage(idx, page) {
  customSectionPages.value = { ...customSectionPages.value, [idx]: page }
}
function setAllProductsPage(p) {
  allProductsPage.value = p
}
function paginatedCustomProducts(section, index) {
  const list = section?.products || []
  const per = productsPerPage.value
  const page = customSectionPages.value[index] ?? 1
  return list.slice((page - 1) * per, page * per)
}
function customSectionLastPage(section) {
  const list = section?.products || []
  return Math.max(1, Math.ceil(list.length / productsPerPage.value))
}
function customSectionCurrentPage(index) {
  return customSectionPages.value[index] ?? 1
}

const mobileMenuOpen = ref(false)
const categorySidebarOpen = ref(false)
const showAllCategoriesModal = ref(false)

// Vendor search
const searchQuery = ref('')
const searchSuggestions = ref([])
const showSuggestions = ref(false)
const isSearching = ref(false)
let searchDebounceTimer = null

const handleSearchInput = (e) => {
  const query = e.target.value
  searchQuery.value = query
  showSuggestions.value = false
  if (query.length < 2) {
    searchSuggestions.value = []
    return
  }
  if (searchDebounceTimer) clearTimeout(searchDebounceTimer)
  searchDebounceTimer = setTimeout(async () => {
    isSearching.value = true
    try {
      const res = await fetch(`/store/${props.vendor.store_slug}/autocomplete?q=${encodeURIComponent(query)}`)
      if (res.ok) {
        const data = await res.json()
        searchSuggestions.value = data || []
        showSuggestions.value = (data && data.length) > 0
      }
    } catch (err) {
      console.error('Search error:', err)
    } finally {
      isSearching.value = false
    }
  }, 300)
}

const handleSearchSubmit = () => {
  if (searchQuery.value.trim()) {
    router.get(`/store/${props.vendor.store_slug}`, { search: searchQuery.value.trim() }, { preserveState: true, preserveScroll: false })
    showSuggestions.value = false
  }
}

const handleSearchBlur = () => {
  setTimeout(() => { showSuggestions.value = false }, 200)
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const getProductImage = (product) => {
  if (product.images && Array.isArray(product.images) && product.images.length > 0) {
    const firstImage = product.images[0]
    if (typeof firstImage === 'string') {
      return firstImage.startsWith('http') || firstImage.startsWith('/') ? firstImage : `/storage/${firstImage}`
    }
  }
  return 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=800&h=800&fit=crop'
}

const getStockStatus = (product) => {
  if (product.type === 'variable' && product.variations && product.variations.length > 0) {
    const totalStock = product.variations.reduce((total, variation) => total + (variation.stock_quantity || 0), 0)
    return totalStock > 0 ? 'in_stock' : 'out_of_stock'
  }
  return (product.stock_quantity || 0) > 0 ? 'in_stock' : 'out_of_stock'
}

// Sidebar categories: includes "All Products" section and all custom sections from backend
const displaySidebarCategories = computed(() => {
  const categories = []
  
  // Get sidebar categories from props (backend already includes "All Products" and active sections)
  const sidebarCats = props.sidebarCategories || []
  
  sidebarCats.forEach((cat) => {
    // Ensure icon is properly formatted - backend already includes 'bi-' prefix
    let icon = cat.icon || 'bi-bag'
    // Make sure it has 'bi-' prefix
    if (!icon.startsWith('bi-')) {
      icon = `bi-${icon}`
    }
    
    categories.push({
      name: cat.name || 'Category',
      icon: icon,
      link: cat.link || `${storefrontUrl.value}/category/${cat.slug || 'category'}`,
      active: false,
      hasSub: false,
      id: cat.id || `cat-${categories.length}`,
      slug: cat.slug || 'category'
    })
  })
  
  return categories
})

// Limit sidebar to 10 categories, rest go to modal
const sidebarCategoriesLimited = computed(() => {
  return displaySidebarCategories.value.slice(0, 10)
})

const remainingCategories = computed(() => {
  return displaySidebarCategories.value.slice(10)
})

const hasMoreCategories = computed(() => {
  return displaySidebarCategories.value.length > 10
})

// Promotional banners - will be computed from theme settings

// Get products for each section, respecting theme_settings selections
const getAllProducts = computed(() => {
  return props.products || []
})

const getProductHref = (product) => {
  return product?.slug ? `/products/${product.slug}` : '/products'
}

const getSectionCardStyle = (section) => {
  const style = section?.card_style
  return ['classic', 'overlay', 'minimal'].includes(style) ? style : 'classic'
}

// Account: dashboard by role, or buyer login with redirect back to this storefront
const storefrontUrl = computed(() => {
  const slug = props.vendor?.store_slug
  return slug ? `/store/${slug}` : '/'
})

const accountUrl = computed(() => {
  const auth = page.props?.auth
  const admin = page.props?.admin
  if (admin?.user) return '/admin/dashboard'
  if (auth?.vendor) return '/vendor/dashboard'
  if (auth?.buyer) return '/buyer/dashboard'
  if (auth?.logistics) return '/logistics/dashboard'
  const redirect = encodeURIComponent(window.location.origin + storefrontUrl.value)
  return `/buyer/login?redirect=${redirect}`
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

</script>

<template>
  <div class="featured-hero-theme bg-white" :style="themeStyle">
    <!-- Header -->
    <header class="border-b border-gray-200 z-50 shadow-sm" :style="{ backgroundColor: headerBackground }">
      <div class="container mx-auto px-4 max-w-7xl">
        <!-- Top Header Bar -->
        <div class="flex items-center justify-between py-3 gap-4">
          <!-- Logo: mobile = store/site logo, desktop = store name -->
          <div class="flex items-center gap-2 min-w-0">
            <Link :href="storefrontUrl" class="md:hidden flex-shrink-0" aria-label="Store home">
              <img
                :src="mobileLogoSrc"
                alt="Store logo"
                class="h-9 w-auto object-contain"
                onerror="this.src='/images/logo2.png'; this.onerror=null;"
              />
            </Link>
            <Link :href="storefrontUrl" class="hidden md:inline-block text-2xl font-bold text-gray-900 truncate">{{ vendor.store_name || 'Store' }}</Link>
          </div>

          <!-- Search Bar - Center (Vendor search) -->
          <div class="hidden md:flex items-center gap-0 flex-1 max-w-2xl mx-8 relative">
            <input
              type="text"
              v-model="searchQuery"
              @input="handleSearchInput"
              @blur="handleSearchBlur"
              @keydown.enter="handleSearchSubmit"
              :placeholder="`Search in ${vendor.store_name || 'store'}...`"
              class="flex-1 w-full pl-4 pr-12 py-2.5 border border-gray-300 rounded-l-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
            />
            <button
              type="button"
              @click="handleSearchSubmit"
              class="absolute right-0 top-0 bottom-0 bg-blue-600 text-white px-4 py-2.5 rounded-r-lg hover:bg-blue-700 transition-colors flex items-center justify-center"
            >
              <Search class="w-4 h-4" />
            </button>
            <!-- Search suggestions -->
            <div
              v-if="showSuggestions && searchSuggestions.length > 0"
              class="absolute top-full left-0 right-0 mt-1 bg-white rounded-xl shadow-xl border border-gray-200 z-50 max-h-80 overflow-y-auto"
            >
              <div
                v-for="s in searchSuggestions"
                :key="s.id"
                class="flex items-center gap-3 p-3 hover:bg-gray-50 border-b border-gray-100 last:border-b-0"
              >
                <Link :href="productUrl(s.slug)" class="flex items-center gap-3 flex-1 min-w-0">
                  <img :src="s.image" :alt="s.name" class="w-12 h-12 object-cover rounded-lg border border-gray-200" />
                  <div class="flex-1 min-w-0">
                    <h4 class="font-semibold text-gray-900 text-sm truncate">{{ s.name }}</h4>
                    <p class="text-sm font-bold text-blue-600">{{ formatCurrency(s.price) }}</p>
                  </div>
                </Link>
                <button
                  type="button"
                  @click.stop="emit('add-to-cart', s); showSuggestions = false"
                  class="flex-shrink-0 p-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
                >
                  <ShoppingCart class="w-4 h-4" />
                </button>
              </div>
            </div>
          </div>

          <!-- Right Icons -->
          <div class="flex items-center gap-3">
            <Link
              href="/buyer/favorites"
              class="hidden md:flex relative p-2 hover:bg-gray-100 rounded-lg transition-colors"
            >
              <Heart class="w-5 h-5 text-gray-700" />
            </Link>
            <button type="button" class="hidden md:flex relative p-2 hover:bg-gray-100 rounded-lg transition-colors">
              <Grid3x3 class="w-5 h-5 text-gray-700" />
            </button>
            <!-- Cart - Hidden on mobile (moved to bottom nav) -->
            <Link
              :href="cartUrl"
              class="hidden md:flex relative p-2 hover:bg-gray-100 rounded-lg transition-colors"
              title="Cart"
            >
              <ShoppingCart class="w-5 h-5 text-gray-700" />
              <span class="absolute top-0 right-0 min-w-[1.25rem] h-5 px-1 bg-red-500 text-white text-xs font-bold rounded-full flex items-center justify-center">{{ cartCount }}</span>
            </Link>
            <!-- Account/Login/Logout - Hidden on mobile (moved to bottom nav) -->
            <div class="hidden md:flex items-center gap-2">
              <template v-if="isAuthenticated">
                <Link
                  :href="accountUrl"
                  class="px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg transition-colors"
                >
                  Account
                </Link>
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
                  class="px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg transition-colors"
                >
                  Login
                </Link>
                <Link
                  :href="registerUrl"
                  class="px-3 py-2 text-sm font-medium text-white rounded-lg transition-colors"
                  :style="{ backgroundColor: themeColors.primary || '#2563EB' }"
                >
                  Register
                </Link>
              </template>
            </div>
            <button @click="mobileMenuOpen = !mobileMenuOpen" class="lg:hidden p-2">
              <Menu v-if="!mobileMenuOpen" class="w-6 h-6" />
              <X v-else class="w-6 h-6" />
            </button>
          </div>
        </div>

        <!-- Navigation Bar -->
        <div class="hidden lg:flex items-center justify-between py-3 border-t border-gray-200" :style="{ backgroundColor: headerBackground }">
          <button 
            @click="categorySidebarOpen = !categorySidebarOpen"
            class="flex items-center gap-2 px-6 py-3 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors"
          >
            <i class="bi bi-list"></i>
            Browse Categories
          </button>
          <nav class="flex items-center gap-6">
            <Link href="/" class="text-gray-700 hover:text-blue-600 font-medium transition-colors">Home</Link>
            <Link href="/jobs" class="text-gray-700 hover:text-blue-600 font-medium transition-colors">Jobs</Link>
            <Link href="/products" class="text-gray-700 hover:text-blue-600 font-medium transition-colors">Products</Link>
            <Link href="#" class="text-gray-700 hover:text-blue-600 font-medium transition-colors">Contact us</Link>
          </nav>
        </div>

        <!-- Mobile Search -->
        <div class="md:hidden pb-3">
          <div class="flex items-center gap-0 relative">
            <input
              type="text"
              v-model="searchQuery"
              @input="handleSearchInput"
              @blur="handleSearchBlur"
              @keydown.enter="handleSearchSubmit"
              :placeholder="`Search in ${vendor.store_name || 'store'}...`"
              class="flex-1 w-full pl-3 pr-10 py-2 border border-gray-300 rounded-l-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            />
            <button
              type="button"
              @click="handleSearchSubmit"
              class="absolute right-0 top-0 bottom-0 bg-blue-600 text-white px-3 py-2 rounded-r-lg flex items-center justify-center"
            >
              <Search class="w-4 h-4" />
            </button>
            <div
              v-if="showSuggestions && searchSuggestions.length > 0"
              class="absolute top-full left-0 right-0 mt-1 bg-white rounded-xl shadow-xl border border-gray-200 z-50 max-h-64 overflow-y-auto"
            >
              <div
                v-for="s in searchSuggestions"
                :key="s.id"
                class="flex items-center gap-3 p-3 hover:bg-gray-50 border-b border-gray-100 last:border-b-0"
              >
                <Link :href="productUrl(s.slug)" class="flex items-center gap-3 flex-1 min-w-0">
                  <img :src="s.image" :alt="s.name" class="w-12 h-12 object-cover rounded-lg border border-gray-200" />
                  <div class="flex-1 min-w-0">
                    <h4 class="font-semibold text-gray-900 text-sm truncate">{{ s.name }}</h4>
                    <p class="text-sm font-bold text-blue-600">{{ formatCurrency(s.price) }}</p>
                  </div>
                </Link>
                <button
                  type="button"
                  @click.stop="emit('add-to-cart', s); showSuggestions = false"
                  class="flex-shrink-0 p-2 bg-blue-600 text-white rounded-lg"
                >
                  <ShoppingCart class="w-4 h-4" />
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </header>

    <!-- Main Content with Sidebar -->
    <div class="container mx-auto px-4 max-w-7xl py-6">
      <div class="flex gap-6">
        <!-- Left Sidebar - Categories (Sticky) -->
        <aside 
          :class="[
            'w-64 flex-shrink-0 transition-all duration-300 self-start',
            categorySidebarOpen ? 'block' : 'hidden lg:block'
          ]"
          style="position: sticky; top: 100px;"
        >
          <div class="bg-white border border-gray-200 rounded-lg shadow-sm">
            <div class="p-3 border-b border-gray-200">
              <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-700 mb-2">Categories</h3>
            </div>
            <nav class="p-2">
              <div v-if="displaySidebarCategories.length === 0" class="p-4 text-center text-gray-500 text-sm">
                No categories available
              </div>
              <template v-else>
                <Link
                  v-for="(category, index) in sidebarCategoriesLimited"
                  :key="`category-${category.id || index}`"
                  :href="category.link"
                  :class="[
                    'flex items-center justify-between p-3 rounded-lg mb-1 transition-all duration-200',
                    category.active 
                      ? 'bg-blue-50 text-blue-600 font-medium shadow-sm' 
                      : 'text-gray-700 hover:bg-gray-50 hover:text-blue-600'
                  ]"
                >
                  <div class="flex items-center gap-3 flex-1 min-w-0">
                    <i 
                      :class="category.icon || 'bi-bag'" 
                      class="text-lg flex-shrink-0" 
                      style="min-width: 20px; width: 20px; text-align: center;"
                    ></i>
                    <span class="font-medium truncate">{{ category.name || 'Category' }}</span>
                  </div>
                  <i v-if="category.hasSub" class="bi bi-chevron-right text-gray-400 text-sm flex-shrink-0 ml-2"></i>
                </Link>
                <button
                  v-if="hasMoreCategories"
                  @click="showAllCategoriesModal = true"
                  class="flex items-center justify-center gap-2 p-3 rounded-lg mt-2 text-blue-600 font-semibold hover:bg-blue-50 transition-colors border-t border-gray-200 pt-3 w-full"
                >
                  <i class="bi bi-grid-3x3 text-lg"></i>
                  <span>View All Categories ({{ displaySidebarCategories.length }})</span>
                </button>
                <Link
                  v-else
                  :href="storefrontUrl"
                  class="flex items-center justify-center gap-2 p-3 rounded-lg mt-2 text-blue-600 font-semibold hover:bg-blue-50 transition-colors border-t border-gray-200 pt-3"
                >
                  <i class="bi bi-house text-lg"></i>
                  <span>View All</span>
                </Link>
              </template>
            </nav>
          </div>

          <!-- Service Highlights -->
          <div class="mt-6 space-y-3">
            <div class="flex items-start gap-3 p-4 bg-white border border-gray-200 rounded-lg">
              <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                <i class="bi bi-truck text-blue-600 text-xl"></i>
              </div>
              <div>
                <h4 class="font-semibold text-gray-900 mb-1">Free Shipping</h4>
                <p class="text-sm text-gray-600">Minimum order $90</p>
              </div>
            </div>
            <div class="flex items-start gap-3 p-4 bg-white border border-gray-200 rounded-lg">
              <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                <i class="bi bi-headset text-blue-600 text-xl"></i>
              </div>
              <div>
                <h4 class="font-semibold text-gray-900 mb-1">24/7 Support</h4>
                <p class="text-sm text-gray-600">Contact us 24 Hours</p>
              </div>
            </div>
            <div class="flex items-start gap-3 p-4 bg-white border border-gray-200 rounded-lg">
              <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                <i class="bi bi-percent text-blue-600 text-xl"></i>
              </div>
              <div>
                <h4 class="font-semibold text-gray-900 mb-1">Best Prices & offers</h4>
                <p class="text-sm text-gray-600">Order $100 or more</p>
              </div>
            </div>
            <div class="flex items-start gap-3 p-4 bg-white border border-gray-200 rounded-lg">
              <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                <i class="bi bi-arrow-counterclockwise text-blue-600 text-xl"></i>
              </div>
              <div>
                <h4 class="font-semibold text-gray-900 mb-1">Easy Returns</h4>
                <p class="text-sm text-gray-600">Within 30 Days</p>
              </div>
            </div>
          </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1">
          <!-- Hero Banner -->
          <section
            class="bg-gradient-to-br from-blue-50 via-white to-purple-50 rounded-2xl p-8 md:p-12 mb-6 relative overflow-hidden"
            :style="{ backgroundColor: themeColors.background }"
          >
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-center relative z-10">
              <div>
                <p class="text-gray-600 text-sm mb-2">{{ heroData.subtitle }}</p>
                <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold text-gray-900 mb-6 leading-tight">
                  <span class="text-blue-600">{{ heroData.title_line1 }}</span><br/>
                  {{ heroData.title_line2 }}<br/>
                  <span class="text-blue-600">{{ heroData.title_line3 }}</span>
                </h1>
                <Link
                  href="/products"
                  class="inline-flex items-center gap-2 px-8 py-4 bg-blue-600 text-white font-bold rounded-lg hover:bg-blue-700 transition-all transform hover:scale-105 shadow-lg"
                >
                  {{ heroData.button_text }}
                </Link>
              </div>
              <div class="relative">
                <img
                  :src="heroImageSrc"
                  alt="Hero Banner"
                  class="w-full h-auto rounded-xl shadow-2xl"
                />
              </div>
            </div>
            <div class="absolute top-0 right-0 w-64 h-64 bg-blue-200/20 rounded-full blur-3xl -mr-32 -mt-32"></div>
          </section>

          <!-- Promotional Banners -->
          <section class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div
              v-for="(banner, index) in promoBannersData"
              :key="index"
              class="rounded-xl p-4 relative overflow-hidden"
              :style="{
                backgroundColor: banner.bg_color || (banner.bgColor === 'bg-white' ? '#FFFFFF' : '#2563EB'),
                color: banner.text_color || (banner.textColor || '#FFFFFF')
              }"
            >
              <div class="relative z-10">
                <h3 class="font-bold text-lg mb-1">{{ banner.title }}</h3>
                <p class="text-sm mb-3 opacity-90">{{ banner.subtitle }}</p>
                <Link
                  href="/products"
                  :class="[
                    'inline-block px-4 py-2 rounded-lg font-semibold text-sm transition-all',
                    !banner.bg_color || banner.bg_color === '#FFFFFF' || banner.bgColor === 'bg-white'
                      ? 'bg-blue-600 text-white hover:bg-blue-700' 
                      : 'bg-white text-blue-600 hover:bg-gray-100'
                  ]"
                >
                  {{ banner.button }}
                </Link>
              </div>
              <img
                :src="banner.image"
                :alt="banner.title"
                class="absolute bottom-0 right-0 w-24 h-24 object-cover opacity-20"
              />
            </div>
          </section>

          <!-- Custom Sections -->
          <template v-for="(section, index) in customSectionsWithProducts" :key="'custom-' + index">
            <section :id="`featured-custom-${index}`" class="mb-8">
              <div class="flex items-center justify-between mb-6">
                <div>
                  <h2 class="text-2xl font-bold text-gray-900">{{ section.title || `Section ${index + 1}` }}</h2>
                  <p v-if="section.subtitle" class="text-gray-600 text-sm mt-1">{{ section.subtitle }}</p>
                </div>
              </div>
              <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div v-for="product in paginatedCustomProducts(section, index)" :key="product.id">
                  <!-- Card style: classic -->
                  <div
                    v-if="getSectionCardStyle(section) === 'classic'"
                    class="group relative bg-white border border-gray-200 rounded-lg overflow-hidden hover:shadow-xl transition-all duration-300"
                  >
                    <div class="relative aspect-square overflow-hidden bg-gray-100">
                      <Link :href="getProductHref(product)" class="block absolute inset-0 z-0">
                        <img
                          :src="getProductImage(product)"
                          :alt="product.name"
                          class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                        />
                      </Link>
                      <div class="absolute top-2 right-2 flex flex-col gap-2 opacity-0 group-hover:opacity-100 translate-y-2 group-hover:translate-y-0 transition-all duration-300 z-10">
                        <button
                          type="button"
                          @click.stop="$emit('quick-view', product)"
                          class="w-10 h-10 bg-white rounded-full shadow-lg hover:shadow-xl flex items-center justify-center text-gray-700 hover:text-blue-600 hover:scale-110 active:scale-95 transition-transform duration-200"
                          title="Quick View"
                        >
                          <Eye class="w-5 h-5" />
                        </button>
                        <button
                          type="button"
                          @click.stop="$emit('add-to-cart', product)"
                          :disabled="getStockStatus(product) === 'out_of_stock'"
                          class="w-10 h-10 bg-blue-600 hover:bg-blue-700 rounded-full shadow-lg hover:shadow-xl flex items-center justify-center text-white hover:scale-110 active:scale-95 transition-transform duration-200 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100"
                          title="Add to Cart"
                        >
                          <ShoppingCart class="w-5 h-5" />
                        </button>
                      </div>
                    </div>
                    <div class="p-4">
                      <Link :href="getProductHref(product)" class="block">
                        <h3 class="font-semibold text-sm text-gray-900 mb-2 line-clamp-2 min-h-[2.5rem]">
                          {{ product.name }}
                        </h3>
                      </Link>
                      <div class="flex items-center gap-1 mb-2">
                        <Star
                          v-for="i in 5"
                          :key="i"
                          :class="[
                            'w-3 h-3',
                            i <= Math.round(product.average_rating || 5)
                              ? 'text-yellow-400 fill-yellow-400'
                              : 'text-gray-300 fill-gray-300'
                          ]"
                        />
                        <span class="text-xs text-gray-500 ml-1">({{ product.total_reviews || 0 }})</span>
                      </div>
                      <div class="flex items-baseline gap-2">
                        <span class="text-lg font-bold text-blue-600">
                          {{ formatCurrency(product.sale_price || product.price) }}
                        </span>
                        <span
                          v-if="product.sale_price"
                          class="text-sm text-gray-400 line-through"
                        >
                          {{ formatCurrency(product.price) }}
                        </span>
                      </div>
                    </div>
                  </div>

                  <!-- Card style: image with text overlay -->
                  <div
                    v-else-if="getSectionCardStyle(section) === 'overlay'"
                    class="group relative rounded-lg overflow-hidden border border-gray-200 hover:shadow-xl transition-all duration-300 bg-gray-900"
                  >
                    <Link :href="getProductHref(product)" class="block">
                      <div class="relative aspect-square">
                        <img
                          :src="getProductImage(product)"
                          :alt="product.name"
                          class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                        />
                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>
                        <div class="absolute bottom-0 left-0 right-0 p-4 text-white">
                          <h3 class="font-semibold text-sm line-clamp-2 mb-1">{{ product.name }}</h3>
                          <div class="flex items-center gap-2">
                            <span v-if="product.sale_price" class="text-xs text-gray-200 line-through">{{ formatCurrency(product.price) }}</span>
                            <span class="text-lg font-bold">{{ formatCurrency(product.sale_price || product.price) }}</span>
                          </div>
                        </div>
                      </div>
                    </Link>
                    <div class="absolute top-2 right-2 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity z-10">
                      <button
                        type="button"
                        @click.stop="$emit('quick-view', product)"
                        class="w-9 h-9 bg-white rounded-full shadow-lg flex items-center justify-center text-gray-700 hover:text-blue-600"
                        title="Quick View"
                      >
                        <Eye class="w-4 h-4" />
                      </button>
                      <button
                        type="button"
                        @click.stop="$emit('add-to-cart', product)"
                        :disabled="getStockStatus(product) === 'out_of_stock'"
                        class="w-9 h-9 rounded-full shadow-lg flex items-center justify-center text-white hover:opacity-90 disabled:opacity-50"
                        :style="{ backgroundColor: themeColors.primary || accentColor }"
                        title="Add to Cart"
                      >
                        <ShoppingCart class="w-4 h-4" />
                      </button>
                    </div>
                  </div>

                  <!-- Card style: minimal -->
                  <div
                    v-else
                    class="group bg-white rounded-lg border border-gray-200 overflow-hidden hover:border-blue-300 hover:shadow-md"
                  >
                    <Link :href="getProductHref(product)" class="block">
                      <div class="relative aspect-square overflow-hidden bg-gray-100">
                        <img
                          :src="getProductImage(product)"
                          :alt="product.name"
                          class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                        />
                      </div>
                    </Link>
                    <div class="p-4">
                      <Link :href="getProductHref(product)" class="block">
                        <h3 class="font-semibold text-sm text-gray-900 mb-1 line-clamp-2 min-h-[2.5rem]">
                          {{ product.name }}
                        </h3>
                      </Link>
                      <div class="flex items-baseline gap-2 mb-2">
                        <span v-if="product.sale_price" class="text-xs text-gray-400 line-through">{{ formatCurrency(product.price) }}</span>
                        <span class="text-base font-bold" :style="{ color: themeColors.primary || accentColor }">
                          {{ formatCurrency(product.sale_price || product.price) }}
                        </span>
                      </div>
                      <div class="flex items-center gap-2">
                        <button
                          type="button"
                          class="px-3 py-1.5 rounded-full text-xs font-semibold border border-gray-200 hover:border-blue-300 hover:text-blue-600"
                          @click.stop="$emit('quick-view', product)"
                        >
                          Quick View
                        </button>
                        <button
                          type="button"
                          :disabled="getStockStatus(product) === 'out_of_stock'"
                          class="px-3 py-1.5 rounded-full text-xs font-semibold text-white hover:opacity-90 disabled:opacity-50"
                          :style="{ backgroundColor: themeColors.primary || accentColor }"
                          @click.stop="$emit('add-to-cart', product)"
                        >
                          Add to cart
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <StorefrontPagination
                v-if="customSectionLastPage(section) > 1"
                :current-page="customSectionCurrentPage(index)"
                :last-page="customSectionLastPage(section)"
                :total="section.products.length"
                :per-page="productsPerPage"
                :accent-color="accentColor"
                :scroll-target-id="`featured-custom-${index}`"
                @page-change="(p) => setCustomSectionPage(index, p)"
              />
            </section>
          </template>

          <!-- All Products Section -->
          <section
            v-if="allProductsList.length > 0"
            id="featured-all-products"
            class="mb-8 scroll-mt-4"
          >
            <div class="flex items-center justify-between mb-6">
              <h2 class="text-2xl font-bold text-gray-900">
                {{ sections?.all_products_section?.title || 'All Products' }}
              </h2>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
              <div
                v-for="product in allProductsPaginated"
                :key="product.id"
                class="group relative bg-white border border-gray-200 rounded-lg overflow-hidden hover:shadow-xl transition-all duration-300"
              >
                <div class="relative aspect-square overflow-hidden bg-gray-100">
                  <Link :href="getProductHref(product)" class="block absolute inset-0 z-0">
                    <img
                      :src="getProductImage(product)"
                      :alt="product.name"
                      class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                    />
                  </Link>
                  <div class="absolute top-2 right-2 flex flex-col gap-2 opacity-0 group-hover:opacity-100 translate-y-2 group-hover:translate-y-0 transition-all duration-300 z-10">
                    <button
                      type="button"
                      @click.stop="$emit('quick-view', product)"
                      class="w-10 h-10 bg-white rounded-full shadow-lg hover:shadow-xl flex items-center justify-center text-gray-700 hover:text-blue-600 hover:scale-110 active:scale-95 transition-transform duration-200"
                      title="Quick View"
                    >
                      <Eye class="w-5 h-5" />
                    </button>
                    <button
                      type="button"
                      @click.stop="$emit('add-to-cart', product)"
                      :disabled="getStockStatus(product) === 'out_of_stock'"
                      class="w-10 h-10 bg-blue-600 hover:bg-blue-700 rounded-full shadow-lg hover:shadow-xl flex items-center justify-center text-white hover:scale-110 active:scale-95 transition-transform duration-200 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100"
                      title="Add to Cart"
                    >
                      <ShoppingCart class="w-5 h-5" />
                    </button>
                  </div>
                </div>
                <div class="p-4">
                  <Link :href="getProductHref(product)" class="block">
                    <h3 class="font-semibold text-sm text-gray-900 mb-2 line-clamp-2 min-h-[2.5rem]">
                      {{ product.name }}
                    </h3>
                  </Link>
                  <div class="flex items-center gap-1 mb-2">
                    <Star
                      v-for="i in 5"
                      :key="i"
                      :class="[
                        'w-3 h-3',
                        i <= Math.round(product.average_rating || 5)
                          ? 'text-yellow-400 fill-yellow-400'
                          : 'text-gray-300 fill-gray-300'
                      ]"
                    />
                    <span class="text-xs text-gray-500 ml-1">({{ product.total_reviews || 0 }})</span>
                  </div>
                  <div class="flex items-baseline gap-2">
                    <span class="text-lg font-bold text-blue-600">
                      {{ formatCurrency(product.sale_price || product.price) }}
                    </span>
                    <span
                      v-if="product.sale_price"
                      class="text-sm text-gray-400 line-through"
                    >
                      {{ formatCurrency(product.price) }}
                    </span>
                  </div>
                </div>
              </div>
            </div>
            <StorefrontPagination
              v-if="allProductsLastPage > 1"
              :current-page="allProductsPage"
              :last-page="allProductsLastPage"
              :total="allProductsList.length"
              :per-page="productsPerPage"
              :accent-color="accentColor"
              scroll-target-id="featured-all-products"
              @page-change="setAllProductsPage"
            />
          </section>

          <!-- Special Offers Banner -->
          <section class="mb-8">
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-2xl p-8 md:p-12 text-white relative overflow-hidden">
              <div class="relative z-10">
                <h2 class="text-3xl md:text-4xl font-bold mb-4">{{ sectionsData.special_offer_title }}</h2>
                <p class="text-lg mb-6 opacity-90">{{ sectionsData.special_offer_subtitle }}</p>
                <Link
                  href="/products"
                  class="inline-flex items-center gap-2 px-8 py-4 bg-white text-blue-600 font-bold rounded-lg hover:bg-gray-100 transition-all transform hover:scale-105 shadow-lg"
                >
                  {{ sectionsData.special_offer_button }}
                  <i class="bi bi-arrow-right"></i>
                </Link>
              </div>
              <div class="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full -mr-32 -mt-32"></div>
            </div>
          </section>
        </div>
      </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-900 text-gray-300 mt-12 pb-20 md:pb-12">
      <div class="container mx-auto px-4 max-w-7xl py-12">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-8">
          <!-- About Section -->
          <div>
            <h3 class="text-white text-xl font-bold mb-4">{{ vendor.store_name || 'minago' }}</h3>
            <p class="text-sm mb-4 leading-relaxed">
              {{ footerData.description }}
            </p>
            <div class="flex gap-3">
              <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-blue-600 transition-colors">
                <i class="bi bi-facebook"></i>
              </a>
              <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-blue-600 transition-colors">
                <i class="bi bi-twitter"></i>
              </a>
              <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-blue-600 transition-colors">
                <i class="bi bi-instagram"></i>
              </a>
              <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-blue-600 transition-colors">
                <i class="bi bi-youtube"></i>
              </a>
            </div>
          </div>

          <!-- Quick Links -->
          <div>
            <h3 class="text-white text-lg font-semibold mb-4">Quick Links</h3>
            <ul class="space-y-2 text-sm">
              <li>
                <Link href="/" class="hover:text-white transition-colors">Home</Link>
              </li>
              <li>
                <Link href="/products" class="hover:text-white transition-colors">All Products</Link>
              </li>
              <li>
                <Link href="/products" class="hover:text-white transition-colors">Categories</Link>
              </li>
              <li>
                <Link href="/jobs" class="hover:text-white transition-colors">Jobs</Link>
              </li>
              <li>
                <Link href="#" class="hover:text-white transition-colors">About Us</Link>
              </li>
              <li>
                <Link href="#" class="hover:text-white transition-colors">Contact</Link>
              </li>
            </ul>
          </div>

          <!-- Customer Service -->
          <div>
            <h3 class="text-white text-lg font-semibold mb-4">Customer Service</h3>
            <ul class="space-y-2 text-sm">
              <li>
                <Link href="#" class="hover:text-white transition-colors">Help Center</Link>
              </li>
              <li>
                <Link href="#" class="hover:text-white transition-colors">Track Your Order</Link>
              </li>
              <li>
                <Link href="#" class="hover:text-white transition-colors">Returns & Exchanges</Link>
              </li>
              <li>
                <Link href="#" class="hover:text-white transition-colors">Shipping Info</Link>
              </li>
              <li>
                <Link href="#" class="hover:text-white transition-colors">FAQs</Link>
              </li>
              <li>
                <Link href="#" class="hover:text-white transition-colors">Privacy Policy</Link>
              </li>
            </ul>
          </div>

          <!-- Contact Info -->
          <div>
            <h3 class="text-white text-lg font-semibold mb-4">Contact Us</h3>
            <ul class="space-y-3 text-sm">
              <li class="flex items-start gap-2">
                <i class="bi bi-geo-alt text-blue-500 mt-1"></i>
                <span>{{ footerData.address }}</span>
              </li>
              <li class="flex items-start gap-2">
                <i class="bi bi-telephone text-blue-500 mt-1"></i>
                <span>{{ footerData.phone }}</span>
              </li>
              <li class="flex items-start gap-2">
                <i class="bi bi-envelope text-blue-500 mt-1"></i>
                <span>{{ footerData.email }}</span>
              </li>
              <li class="flex items-start gap-2">
                <i class="bi bi-clock text-blue-500 mt-1"></i>
                <span>{{ footerData.hours }}</span>
              </li>
            </ul>
          </div>
        </div>

        <!-- Bottom Bar -->
        <div class="border-t border-gray-800 pt-8">
          <div class="flex flex-col md:flex-row justify-between items-center gap-4">
            <p class="text-sm text-center md:text-left">
              &copy; {{ new Date().getFullYear() }} {{ vendor.store_name || 'minago' }}. All rights reserved.
            </p>
            <div class="flex items-center gap-4 text-sm">
              <span>We Accept:</span>
              <div class="flex gap-2">
                <i class="bi bi-credit-card text-2xl"></i>
                <i class="bi bi-paypal text-2xl"></i>
                <i class="bi bi-wallet2 text-2xl"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
    </footer>

    <!-- Mobile Bottom Navigation -->
    <StorefrontBottomNav
      :cart-count="cartCount"
      :cart-url="cartUrl"
      :account-url="accountUrl"
      :storefront-url="storefrontUrl"
      :accent-color="themeColors.primary || accentColor"
      :favorite-count="favoriteCount"
    />

    <!-- All Categories Modal -->
    <div
      v-if="showAllCategoriesModal"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm"
      @click.self="showAllCategoriesModal = false"
    >
      <div class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full mx-4 max-h-[90vh] overflow-hidden flex flex-col">
        <!-- Modal Header -->
        <div class="flex items-center justify-between p-6 border-b border-gray-200">
          <h2 class="text-2xl font-bold text-gray-900">All Categories</h2>
          <button
            @click="showAllCategoriesModal = false"
            class="p-2 rounded-lg hover:bg-gray-100 transition-colors"
          >
            <i class="bi bi-x-lg text-gray-600 text-xl"></i>
          </button>
        </div>

        <!-- Modal Content -->
        <div class="flex-1 overflow-y-auto p-6">
          <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            <Link
              v-for="(category, index) in displaySidebarCategories"
              :key="`modal-category-${category.id || index}`"
              :href="category.link"
              @click="showAllCategoriesModal = false"
              class="flex flex-col items-center justify-center p-4 rounded-xl border-2 border-gray-200 hover:border-blue-500 hover:bg-blue-50 transition-all duration-200 group"
            >
              <div class="w-16 h-16 rounded-full bg-blue-100 group-hover:bg-blue-200 flex items-center justify-center mb-3 transition-colors">
                <i :class="`${category.icon || 'bi-bag'} text-2xl text-blue-600`"></i>
              </div>
              <span class="font-semibold text-gray-900 text-center group-hover:text-blue-600 transition-colors">
                {{ category.name || 'Category' }}
              </span>
            </Link>
          </div>
        </div>

        <!-- Modal Footer -->
        <div class="p-6 border-t border-gray-200">
          <div class="text-center text-sm text-gray-600">
            <span class="font-semibold">{{ displaySidebarCategories.length }}</span> categories available
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.featured-hero-theme :deep(.text-blue-600),
.featured-hero-theme :deep(.text-blue-500) {
  color: var(--theme-primary);
}

.featured-hero-theme :deep(.text-blue-700) {
  color: var(--theme-secondary);
}

.featured-hero-theme :deep(.bg-blue-600) {
  background-color: var(--theme-primary);
}

.featured-hero-theme :deep(.bg-blue-700),
.featured-hero-theme :deep(.hover\:bg-blue-700:hover) {
  background-color: var(--theme-secondary);
}

.featured-hero-theme :deep(.hover\:text-blue-600:hover) {
  color: var(--theme-primary);
}

.featured-hero-theme :deep(.hover\:text-blue-700:hover) {
  color: var(--theme-secondary);
}
</style>

<style scoped>
.featured-hero-theme {
  font-family: 'Inter', sans-serif;
}
</style>

