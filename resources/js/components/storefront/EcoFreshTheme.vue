<script setup>
import { computed, ref, onMounted } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { ShoppingCart, Eye, Heart, Star, Search, Menu, X, Clock, Phone, Truck, Shield, RotateCcw, ChevronLeft, ChevronRight } from 'lucide-vue-next'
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
    default: '#82C43C'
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
  cartCount: {
    type: Number,
    default: 0
  },
  cartUrl: {
    type: String,
    default: '/guest/cart'
  }
})

const emit = defineEmits(['quick-view', 'add-to-cart'])

const mobileMenuOpen = ref(false)
const activeFilter = ref('Show all')

// Vendor search
const searchQuery = ref('')
const searchSuggestions = ref([])
const showSuggestions = ref(false)
const isSearching = ref(false)
let searchDebounceTimer = null

const handleSearchInput = async (e) => {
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

// Get default theme settings
const getDefaultTopBar = () => ({
  address: '24-26 London, UK',
  order_tracking_text: 'Order Tracking',
  promo_text: '30% OFF - Free shipping for order over $30',
  background_color: '#2D5016',
})

const getDefaultColors = () => ({
  primary: '#82C43C',
  secondary: '#2D5016',
  accent: '#F68B1E',
  background: '#FFFFFF',
  text: '#1F2937',
})

const getDefaultHeader = () => ({
  navigation_items: [
    { label: 'Home', href: '/' },
    { label: 'Shop', href: '/products' },
    { label: 'Products', href: '/products' },
    { label: 'Categories', href: '/products' },
    { label: 'Pages', href: '/jobs' },
    { label: 'Contact', href: '#' },
  ],
})

const getDefaultHero = () => ({
  title_line1: 'Shopping Online Place',
  title_line2: 'Fresh Produce.',
  description: 'Discover the freshest organic produce delivered straight to your door. Quality ingredients for a healthier lifestyle.',
  button_text: 'Explore Products',
  image: 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=800&h=800&fit=crop',
  small_image: 'https://images.unsplash.com/photo-1592924357228-91a4daadcfea?w=100&h=100&fit=crop',
})

const getDefaultCategories = () => [
  { name: 'Pastries', image: 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=400&h=400&fit=crop', count: 12 },
  { name: 'Fresh Bakery', image: 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&h=400&fit=crop', count: 18 },
  { name: 'Drinks', image: 'https://images.unsplash.com/photo-1551024506-0bccd828d307?w=400&h=400&fit=crop', count: 24 },
  { name: 'Vegetable', image: 'https://images.unsplash.com/photo-1540420773420-3366772f4999?w=400&h=400&fit=crop', count: 30 },
  { name: 'Strawberry', image: 'https://images.unsplash.com/photo-1464965911861-746a04b4bca6?w=400&h=400&fit=crop', count: 25 },
  { name: 'Meat', image: 'https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?w=400&h=400&fit=crop', count: 18 },
]

const getDefaultPromoBanners = () => [
  {
    title: 'Home Delivery of Fresh Fruits & Vegetables.',
    button_text: 'Shop Now',
    image: 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=400&h=300&fit=crop',
    background_gradient_from: '#10B981',
    background_gradient_to: '#059669',
  },
  {
    title: 'Delicious Steaks From Our Top Chef.',
    button_text: 'Shop Now',
    image: 'https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?w=400&h=300&fit=crop',
    background_gradient_from: '#A855F7',
    background_gradient_to: '#EC4899',
  },
]

const getDefaultServiceFeatures = () => [
  { icon: 'Truck', title: 'Free Shipping', description: 'On orders over $30' },
  { icon: 'Phone', title: 'Helpline', description: '24/7 Support' },
  { icon: 'Shield', title: '24/7 Support', description: 'Always available' },
  { icon: 'RotateCcw', title: 'Returns', description: 'Easy returns' },
]

// Use theme settings from vendor or defaults
const themeSettings = computed(() => {
  if (props.vendor.theme_settings && typeof props.vendor.theme_settings === 'object') {
    return props.vendor.theme_settings
  }
  return {
    top_bar: getDefaultTopBar(),
    header: getDefaultHeader(),
    hero: getDefaultHero(),
    featured_categories: {
      title: 'Featured Categories',
      view_all_text: 'View All',
      categories: getDefaultCategories(),
    },
    promotional_banners: getDefaultPromoBanners(),
    featured_products: {
      title: 'Featured Products',
      badge_text: 'Best Seller',
      filter_tabs: ['Show all', 'Food', 'Fruits', 'Season', 'Meat', 'Health'],
    },
    deals_section: {
      title: "Don't Miss The Last Deals",
      badge_text: 'Deals Of The Day',
    },
    top_rated_section: { title: 'Top Rated' },
    best_seller_section: { title: 'Best Seller' },
    promotional_banner_mid: {
      title: 'Home Delivery of Fresh Fruits & Vegetables.',
      button_text: 'Shop Now',
      image: 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=400&h=300&fit=crop',
      background_gradient_from: '#10B981',
      background_gradient_to: '#059669',
    },
    trending_section: {
      title: 'Trending Products',
      promotional_banner: {
        badge_text: 'Up to 25% off',
        title: 'Look Autumn Giant 45 Heirloom & Organic Canadian.',
        button_text: 'Shop Collection',
        image: 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=600&h=400&fit=crop',
        background_gradient_from: '#10B981',
        background_gradient_to: '#059669',
      },
    },
    service_features: getDefaultServiceFeatures(),
    footer: {
      store_description: props.vendor.store_description || 'Your trusted source for fresh, organic produce delivered to your door.',
      useful_pages: [
        { label: 'Home', href: '/' },
        { label: 'Shop', href: '/products' },
        { label: 'Products', href: '/products' },
        { label: 'Jobs', href: '/jobs' },
        { label: 'About Us', href: '#' },
      ],
      help_center: [
        { label: 'FAQs', href: '#' },
        { label: 'Shipping Info', href: '#' },
        { label: 'Returns', href: '#' },
        { label: 'Privacy Policy', href: '#' },
        { label: 'Terms & Conditions', href: '#' },
      ],
      contacts: {
        address: '24-26 London, UK',
        email: `info@${props.vendor.store_slug || 'store'}.com`,
        phone: '+1 234 567 890',
      },
      social_links: {
        facebook: '#',
        twitter: '#',
        linkedin: '#',
        pinterest: '#',
      },
    },
  }
})

const topBarData = computed(() => themeSettings.value.top_bar || getDefaultTopBar())
const headerData = computed(() => themeSettings.value.header || getDefaultHeader())
const heroData = computed(() => themeSettings.value.hero || getDefaultHero())
const featuredCategoriesData = computed(() => themeSettings.value.featured_categories || { title: 'Featured Categories', view_all_text: 'View All', categories: getDefaultCategories() })
const categories = computed(() => featuredCategoriesData.value.categories || getDefaultCategories())
const filters = computed(() => themeSettings.value.featured_products?.filter_tabs || ['Show all', 'Food', 'Fruits', 'Season', 'Meat', 'Health'])
const promoBannersData = computed(() => themeSettings.value.promotional_banners || getDefaultPromoBanners())
const serviceFeaturesData = computed(() => themeSettings.value.service_features || getDefaultServiceFeatures())
const themeColors = computed(() => themeSettings.value.colors || getDefaultColors())
const themeStyle = computed(() => ({
  '--theme-primary': themeColors.value.primary,
  '--theme-secondary': themeColors.value.secondary,
  '--theme-accent': themeColors.value.accent,
  '--theme-background': themeColors.value.background,
  '--theme-text': themeColors.value.text,
  backgroundColor: themeColors.value.background,
  color: themeColors.value.text,
}))

const featuredBaseProducts = computed(() => {
  const list = props.sections?.latest
  return Array.isArray(list) && list.length > 0 ? list : props.products
})

const filteredProducts = computed(() => {
  if (activeFilter.value === 'Show all') {
    return featuredBaseProducts.value
  }
  // Filter logic can be enhanced based on product categories
  return featuredBaseProducts.value
})

// Deal products with countdown
const dealProducts = computed(() => featuredBaseProducts.value.slice(0, 2))

// Top rated products
const topRatedProducts = computed(() => {
  const list = props.sections?.top_rated
  if (Array.isArray(list) && list.length > 0) {
    return list.slice(0, 4)
  }
  return [...props.products].sort((a, b) => (b.average_rating || 0) - (a.average_rating || 0)).slice(0, 4)
})

// Best seller products
const bestSellerProducts = computed(() => {
  const list = props.sections?.bestsellers
  return Array.isArray(list) && list.length > 0 ? list.slice(0, 4) : props.products.slice(0, 4)
})

// Trending products
const trendingProducts = computed(() => {
  const list = props.sections?.new_arrivals
  return Array.isArray(list) && list.length > 0 ? list.slice(0, 3) : props.products.slice(4, 7)
})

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
function paginatedCustomProducts(custom, idx) {
  const list = custom?.products || []
  const per = productsPerPage.value
  const page = customSectionPages.value[idx] ?? 1
  return list.slice((page - 1) * per, page * per)
}
function customSectionLastPage(custom) {
  const list = custom?.products || []
  return Math.max(1, Math.ceil(list.length / productsPerPage.value))
}
function customSectionCurrentPage(idx) {
  return customSectionPages.value[idx] ?? 1
}

// Custom product sections
const customSections = computed(() => {
  const list = props.sections?.custom_sections
  return Array.isArray(list)
    ? list.map((section) => ({
      ...section,
      card_style: (section?.card_style || 'classic').toLowerCase(),
    }))
    : []
})

const getSectionCardStyle = (section) => {
  const style = section?.card_style
  return ['classic', 'overlay', 'minimal'].includes(style) ? style : 'classic'
}

const getSectionDisplayType = (section) => {
  const type = section?.display_type
  return ['2-column', '3-column', 'slider'].includes(type) ? type : '3-column'
}

// Slider state for product sections
const sectionSliders = ref({})

const initSectionSlider = (sectionIndex, products) => {
  if (!sectionSliders.value[sectionIndex]) {
    sectionSliders.value[sectionIndex] = {
      currentIndex: 0,
      itemsPerView: 4,
    }
  }
}

const getSectionGridClass = (displayType) => {
  switch (displayType) {
    case '2-column':
      return 'grid grid-cols-1 sm:grid-cols-2 gap-6'
    case '3-column':
      return 'grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-6'
    case 'slider':
      return 'relative'
    default:
      return 'grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-6'
  }
}

const slideSection = (sectionIndex, direction, totalProducts) => {
  if (!sectionSliders.value[sectionIndex]) {
    initSectionSlider(sectionIndex, [])
  }
  const slider = sectionSliders.value[sectionIndex]
  const itemsPerView = typeof window !== 'undefined' && window.innerWidth >= 1024 ? 4 : (window.innerWidth >= 768 ? 3 : 2)
  
  if (direction === 'next') {
    const maxIndex = Math.max(0, totalProducts - itemsPerView)
    slider.currentIndex = Math.min(slider.currentIndex + itemsPerView, maxIndex)
  } else {
    slider.currentIndex = Math.max(0, slider.currentIndex - itemsPerView)
  }
}

const canSlideNext = (sectionIndex, totalProducts) => {
  if (!sectionSliders.value[sectionIndex]) return false
  const slider = sectionSliders.value[sectionIndex]
  const itemsPerView = typeof window !== 'undefined' && window.innerWidth >= 1024 ? 4 : (window.innerWidth >= 768 ? 3 : 2)
  return slider.currentIndex + itemsPerView < totalProducts
}

const canSlidePrev = (sectionIndex) => {
  if (!sectionSliders.value[sectionIndex]) return false
  const slider = sectionSliders.value[sectionIndex]
  return slider.currentIndex > 0
}

const getSliderTransform = (sectionIndex) => {
  if (!sectionSliders.value[sectionIndex]) return 'translateX(0%)'
  const slider = sectionSliders.value[sectionIndex]
  const itemsPerView = typeof window !== 'undefined' && window.innerWidth >= 1024 ? 4 : (window.innerWidth >= 768 ? 3 : 2)
  const translatePercent = (slider.currentIndex / itemsPerView) * 100
  return `translateX(-${translatePercent}%)`
}


// Categories: prefer admin storefront_categories, else theme_settings featured_categories
const displayCategories = computed(() => {
  const fromStorefront = props.storefrontCategories
  if (Array.isArray(fromStorefront) && fromStorefront.length > 0) {
    return fromStorefront.map((c) => ({
      name: c.name,
      image: c.image || 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=400&h=400&fit=crop',
      count: c.products_count ?? 0,
      link: c.link || '/products',
    }))
  }
  const fromTheme = categories.value
  return (Array.isArray(fromTheme) ? fromTheme : []).map((c) => ({
    name: c.name,
    image: c.image || 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=400&h=400&fit=crop',
    count: c.count ?? 0,
    link: c.link || '/products',
  }))
})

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
  <div class="eco-fresh-theme bg-white" :style="themeStyle">
    <!-- Top Utility Bar -->
    <div class="text-white py-2 text-sm" :style="{ backgroundColor: topBarData.background_color || themeColors.secondary }">
      <div class="container mx-auto px-4 max-w-7xl">
        <div class="flex flex-wrap items-center justify-between gap-4">
          <div class="flex items-center gap-6">
            <span>{{ topBarData.address }}</span>
            <span>{{ topBarData.order_tracking_text }}</span>
          </div>
          <div class="flex items-center gap-4">
            <span class="font-semibold">{{ topBarData.promo_text }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Header -->
    <header class="bg-white border-b border-gray-200 z-50 shadow-sm">
      <div class="container mx-auto px-4 max-w-7xl">
        <div class="flex items-center justify-between py-4 gap-4">
          <!-- Logo -->
          <div class="flex items-center gap-2">
            <div class="w-10 h-10 rounded-lg flex items-center justify-center" :style="{ backgroundColor: themeColors.accent }">
              <ShoppingCart class="w-6 h-6 text-white" />
            </div>
            <span class="text-2xl font-bold" :style="{ color: themeColors.secondary }">{{ vendor.store_name || 'PureCart' }}</span>
          </div>

          <!-- Navigation - Desktop -->
          <nav class="hidden lg:flex items-center gap-6">
            <Link
              v-for="item in headerData.navigation_items"
              :key="item.label"
              :href="item.href"
              class="eco-nav-link text-gray-700 font-medium transition-colors"
            >
              {{ item.label }}
            </Link>
          </nav>

          <!-- Search & Actions -->
          <div class="flex items-center gap-3 flex-1 max-w-md justify-end">
            <!-- Vendor search -->
            <div class="hidden md:flex items-center gap-0 flex-1 relative">
              <input
                type="text"
                v-model="searchQuery"
                @input="handleSearchInput"
                @blur="handleSearchBlur"
                @keydown.enter="handleSearchSubmit"
                :placeholder="`Search in ${vendor.store_name || 'store'}...`"
                class="flex-1 w-full pl-4 pr-12 py-2 border border-gray-300 rounded-l-lg text-sm focus:outline-none focus:ring-2 focus:ring-offset-0"
                :style="{ '--tw-ring-color': themeColors.primary }"
              />
              <button
                type="button"
                @click="handleSearchSubmit"
                class="absolute right-0 top-0 bottom-0 text-white px-4 rounded-r-lg hover:opacity-90 transition-colors flex items-center justify-center"
                :style="{ backgroundColor: themeColors.primary }"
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
                      <p class="text-sm font-bold" :style="{ color: themeColors.primary }">{{ formatCurrency(s.price) }}</p>
                    </div>
                  </Link>
                  <button
                    type="button"
                    @click.stop="emit('add-to-cart', s); showSuggestions = false"
                    class="flex-shrink-0 p-2 rounded-lg text-white hover:opacity-90 transition-opacity"
                    :style="{ backgroundColor: themeColors.primary }"
                  >
                    <ShoppingCart class="w-4 h-4" />
                  </button>
                </div>
              </div>
            </div>

            <!-- Icons -->
            <div class="flex items-center gap-3">
              <button type="button" class="hidden md:flex relative p-2 hover:bg-gray-100 rounded-lg transition-colors">
                <Heart class="w-5 h-5 text-gray-700" />
              </button>
              <!-- Cart - Hidden on mobile (moved to bottom nav) -->
              <Link :href="cartUrl" class="hidden md:flex relative p-2 hover:bg-gray-100 rounded-lg transition-colors" title="Cart">
                <ShoppingCart class="w-5 h-5 text-gray-700" />
                <span class="absolute top-0 right-0 min-w-[1.25rem] h-5 px-1 bg-red-500 text-white text-xs font-bold rounded-full flex items-center justify-center">{{ cartCount }}</span>
              </Link>
              <!-- Account/Login/Logout -->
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
                    :style="{ backgroundColor: themeColors.primary || '#82C43C' }"
                  >
                    Register
                  </Link>
                </template>
              </div>
              <select class="hidden md:flex px-2 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                <option>English</option>
              </select>
            </div>

            <!-- Mobile Menu Button -->
            <button @click="mobileMenuOpen = !mobileMenuOpen" class="lg:hidden p-2">
              <Menu v-if="!mobileMenuOpen" class="w-6 h-6" />
              <X v-else class="w-6 h-6" />
            </button>
          </div>
        </div>

        <!-- Mobile Menu -->
        <div v-if="mobileMenuOpen" class="lg:hidden border-t border-gray-200 py-4">
          <nav class="flex flex-col gap-3">
            <Link
              v-for="item in headerData.navigation_items"
              :key="item.label"
              :href="item.href"
              class="eco-nav-link text-gray-700 font-medium"
            >
              {{ item.label }}
            </Link>
          </nav>
        </div>
      </div>
    </header>

    <!-- Hero Section -->
    <section class="bg-gradient-to-br from-green-50 via-white to-emerald-50 py-12 md:py-20 relative overflow-hidden">
      <div class="absolute inset-0 opacity-5">
        <div class="absolute top-20 left-10 w-32 h-32 bg-green-500 rounded-full blur-3xl"></div>
        <div class="absolute bottom-20 right-10 w-40 h-40 bg-emerald-500 rounded-full blur-3xl"></div>
      </div>
      <div class="container mx-auto px-4 max-w-7xl relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-center">
          <div>
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold text-gray-900 mb-6 leading-tight">
              {{ heroData.title_line1 }}<br/>
              <span :style="{ color: themeColors.primary }">{{ heroData.title_line2 }}</span>
            </h1>
            <p class="text-lg text-gray-600 mb-8">
              {{ heroData.description }}
            </p>
            <Link
              href="/products"
              class="inline-flex items-center gap-2 px-8 py-4 text-white font-semibold rounded-lg hover:opacity-90 transition-all transform hover:scale-105 shadow-lg"
              :style="{ backgroundColor: themeColors.primary }"
            >
              {{ heroData.button_text }} →
            </Link>
          </div>
          <div class="relative">
            <div class="relative z-10">
              <img
                :src="heroData.image"
                alt="Hero Banner"
                class="w-full h-auto rounded-2xl shadow-2xl"
              />
            </div>
            <div v-if="heroData.small_image" class="absolute -bottom-4 -left-4 w-20 h-20 bg-red-500 rounded-full flex items-center justify-center shadow-xl">
              <img :src="heroData.small_image" alt="Decorative" class="w-16 h-16 object-cover rounded-full" />
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Featured Categories -->
    <section v-if="displayCategories.length" class="py-12 bg-white">
      <div class="container mx-auto px-4 max-w-7xl">
        <div class="flex items-center justify-between mb-8">
          <h2 class="text-3xl font-bold text-gray-900">{{ featuredCategoriesData.title }}</h2>
          <Link
            href="/products"
            class="flex items-center gap-2 font-semibold hover:underline"
            :style="{ color: themeColors.primary }"
          >
            {{ featuredCategoriesData.view_all_text }}
            <span class="text-2xl">+</span>
          </Link>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-6">
          <Link
            v-for="(category, index) in displayCategories"
            :key="`category-${index}`"
            :href="category.link"
            class="group text-center block"
          >
            <div class="relative w-32 h-32 mx-auto mb-4 rounded-full overflow-hidden border-4 border-green-100 group-hover:border-[#82C43C] transition-all shadow-lg group-hover:shadow-xl">
              <img
                :src="category.image"
                :alt="category.name"
                class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300"
              />
            </div>
            <h3 class="font-semibold text-gray-900 mb-1">{{ category.name }}</h3>
            <p class="text-sm text-gray-500">{{ category.count }} Products</p>
          </Link>
        </div>
      </div>
    </section>

    <!-- Promotional Banners -->
    <section class="py-12 bg-gray-50">
      <div class="container mx-auto px-4 max-w-7xl">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Promotional Banners -->
          <div
            v-for="(banner, index) in promoBannersData"
            :key="index"
            class="rounded-2xl p-8 text-white relative overflow-hidden"
            :style="{
              background: `linear-gradient(to bottom right, ${banner.background_gradient_from || '#10B981'}, ${banner.background_gradient_to || '#059669'})`
            }"
          >
            <div class="relative z-10">
              <h3 class="text-2xl font-bold mb-4">{{ banner.title }}</h3>
              <img
                v-if="banner.image"
                :src="banner.image"
                :alt="banner.title"
                class="w-32 h-32 object-cover rounded-lg mb-4"
              />
              <Link
                href="/products"
                class="inline-flex items-center gap-2 px-6 py-3 bg-white font-semibold rounded-lg hover:bg-gray-100 transition-all"
                :style="{ color: banner.background_gradient_from || '#10B981' }"
              >
                {{ banner.button_text }} →
              </Link>
            </div>
            <div class="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full -mr-32 -mt-32"></div>
          </div>
        </div>
      </div>
    </section>

    <!-- Featured Products -->
    <section class="py-12 bg-white">
      <div class="container mx-auto px-4 max-w-7xl">
        <div class="flex items-center justify-between mb-8">
          <div class="flex items-center gap-4">
            <h2 class="text-3xl font-bold text-gray-900">{{ themeSettings.sections?.latest_title || themeSettings.sections?.featured_title || themeSettings.featured_products?.title || 'Latest Products' }}</h2>
            <span class="px-3 py-1 bg-red-100 text-red-600 text-sm font-semibold rounded-full">{{ themeSettings.featured_products?.badge_text || 'Best Seller' }}</span>
          </div>
        </div>

        <!-- Filter Tabs -->
        <div class="flex flex-wrap gap-3 mb-8">
          <button
            v-for="filter in filters"
            :key="filter"
            @click="activeFilter = filter"
            :class="[
              'px-6 py-2 rounded-lg font-medium transition-all',
              activeFilter === filter
                ? 'text-white shadow-lg'
                : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
            ]"
            :style="activeFilter === filter ? { backgroundColor: themeColors.primary } : {}"
          >
            {{ filter }}
          </button>
        </div>

        <!-- Products Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-6">
          <div
            v-for="product in filteredProducts.slice(0, 8)"
            :key="product.id"
            class="group relative bg-white rounded-xl border border-gray-200 hover:border-[#82C43C] hover:shadow-xl transition-all overflow-hidden"
          >
            <!-- Product Image -->
            <div class="relative aspect-square overflow-hidden bg-gray-100">
              <img
                :src="getProductImage(product)"
                :alt="product.name"
                class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
              />
              
              <!-- Badges -->
              <div class="absolute top-3 left-3 flex flex-col gap-2">
                <span
                  v-if="product.sale_price"
                  class="px-3 py-1 bg-red-500 text-white text-xs font-bold rounded-full"
                >
                  {{ Math.round(((product.price - product.sale_price) / product.price) * 100) }}%
                </span>
                <span
                  v-if="product.is_promoted"
                  class="px-3 py-1 bg-green-500 text-white text-xs font-bold rounded-full"
                >
                  New
                </span>
              </div>

              <!-- Quick Actions -->
              <div class="absolute top-3 right-3 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                <button
                  @click="$emit('quick-view', product)"
                  class="w-10 h-10 bg-white rounded-full shadow-lg flex items-center justify-center hover:bg-gray-100 transition-colors"
                >
                  <Eye class="w-5 h-5 text-gray-700" />
                </button>
                <button
                  @click="$emit('add-to-cart', product)"
                  :disabled="getStockStatus(product) === 'out_of_stock'"
                  class="w-10 h-10 rounded-full shadow-lg flex items-center justify-center hover:opacity-90 transition-colors disabled:opacity-50"
                  :style="{ backgroundColor: themeColors.primary }"
                >
                  <ShoppingCart class="w-5 h-5 text-white" />
                </button>
                <button class="w-10 h-10 bg-white rounded-full shadow-lg flex items-center justify-center hover:bg-gray-100 transition-colors">
                  <Heart class="w-5 h-5 text-gray-700" />
                </button>
              </div>
            </div>

            <!-- Product Info -->
            <div class="p-4">
              <h3 class="font-semibold text-gray-900 mb-2 line-clamp-2 min-h-[2.5rem]">{{ product.name }}</h3>
              <div class="flex items-center gap-1 mb-2">
                <Star
                  v-for="i in 5"
                  :key="i"
                  :class="[
                    'w-4 h-4',
                    i <= Math.round(product.average_rating || 4.5)
                      ? 'text-yellow-400 fill-yellow-400'
                      : 'text-gray-300 fill-gray-300'
                  ]"
                />
              </div>
              <div class="flex items-baseline gap-2">
                <span class="text-lg font-bold" :style="{ color: themeColors.primary }">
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
      </div>
    </section>

    <!-- Custom Sections -->
    <template v-for="(custom, idx) in customSections" :key="'custom-' + idx">
      <section v-if="custom.products && custom.products.length" :id="`eco-custom-${idx}`" class="py-12" :class="idx % 2 === 0 ? 'bg-white' : 'bg-gray-50'">
        <div class="container mx-auto px-4 max-w-7xl">
          <div class="mb-8">
            <h2 class="text-3xl font-bold text-gray-900">{{ custom.title || 'Section' }}</h2>
            <p v-if="custom.subtitle" class="text-gray-600 mt-2">{{ custom.subtitle }}</p>
          </div>
          <!-- 2-Column or 3-Column Display -->
          <div v-if="getSectionDisplayType(custom) !== 'slider'" :class="getSectionGridClass(getSectionDisplayType(custom))">
            <div v-for="product in (getSectionDisplayType(custom) === '2-column' ? custom.products.slice(0, 2) : (getSectionDisplayType(custom) === '3-column' ? custom.products.slice(0, 3) : paginatedCustomProducts(custom, idx)))" :key="product.id">
              <!-- Card style: classic -->
              <div
                v-if="getSectionCardStyle(custom) === 'classic'"
                class="group relative bg-white rounded-xl border border-gray-200 hover:border-[#82C43C] hover:shadow-xl transition-all overflow-hidden"
              >
                <div class="relative aspect-square overflow-hidden bg-gray-100">
                  <img
                    :src="getProductImage(product)"
                    :alt="product.name"
                    class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                  />
                  <div class="absolute top-3 left-3 flex flex-col gap-2">
                    <span
                      v-if="product.sale_price"
                      class="px-3 py-1 bg-red-500 text-white text-xs font-bold rounded-full"
                    >
                      {{ Math.round(((product.price - product.sale_price) / product.price) * 100) }}%
                    </span>
                    <span
                      v-if="product.is_promoted"
                      class="px-3 py-1 bg-green-500 text-white text-xs font-bold rounded-full"
                    >
                      New
                    </span>
                  </div>
                  <div class="absolute top-3 right-3 flex flex-col gap-2 opacity-0 group-hover:opacity-100 translate-y-2 group-hover:translate-y-0 transition-all duration-300 z-10">
                    <button
                      type="button"
                      @click.stop="$emit('quick-view', product)"
                      class="w-10 h-10 bg-white rounded-full shadow-lg hover:shadow-xl flex items-center justify-center text-gray-700 hover:scale-110 active:scale-95 transition-transform duration-200"
                      title="Quick View"
                    >
                      <Eye class="w-5 h-5" />
                    </button>
                    <button
                      type="button"
                      @click.stop="$emit('add-to-cart', product)"
                      :disabled="getStockStatus(product) === 'out_of_stock'"
                      class="w-10 h-10 rounded-full shadow-lg hover:shadow-xl flex items-center justify-center text-white hover:scale-110 active:scale-95 transition-transform duration-200 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100"
                      :style="{ backgroundColor: themeColors.primary }"
                      title="Add to Cart"
                    >
                      <ShoppingCart class="w-5 h-5" />
                    </button>
                    <button
                      type="button"
                      class="w-10 h-10 bg-white rounded-full shadow-lg hover:shadow-xl flex items-center justify-center text-gray-700 hover:scale-110 active:scale-95 transition-transform duration-200"
                      title="Wishlist"
                    >
                      <Heart class="w-5 h-5" />
                    </button>
                  </div>
                </div>
                <div class="p-4">
                  <h3 class="font-semibold text-gray-900 mb-2 line-clamp-2 min-h-[2.5rem]">{{ product.name }}</h3>
                  <div class="flex items-center gap-1 mb-2">
                    <Star
                      v-for="i in 5"
                      :key="i"
                      :class="[
                        'w-4 h-4',
                        i <= Math.round(product.average_rating || 4.5)
                          ? 'text-yellow-400 fill-yellow-400'
                          : 'text-gray-300 fill-gray-300'
                      ]"
                    />
                  </div>
                  <div class="flex items-baseline gap-2">
                    <span class="text-lg font-bold" :style="{ color: themeColors.primary }">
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
                v-else-if="getSectionCardStyle(custom) === 'overlay'"
                class="group relative rounded-xl overflow-hidden border border-gray-200 hover:shadow-xl transition-all bg-gray-900"
              >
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
                <div class="absolute top-3 right-3 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity z-10">
                  <button
                    type="button"
                    @click.stop="$emit('quick-view', product)"
                    class="w-9 h-9 bg-white rounded-full shadow-lg flex items-center justify-center text-gray-700"
                    title="Quick View"
                  >
                    <Eye class="w-4 h-4" />
                  </button>
                  <button
                    type="button"
                    @click.stop="$emit('add-to-cart', product)"
                    :disabled="getStockStatus(product) === 'out_of_stock'"
                    class="w-9 h-9 rounded-full shadow-lg flex items-center justify-center text-white hover:opacity-90 disabled:opacity-50"
                    :style="{ backgroundColor: themeColors.primary }"
                    title="Add to Cart"
                  >
                    <ShoppingCart class="w-4 h-4" />
                  </button>
                </div>
              </div>

              <!-- Card style: minimal -->
              <div
                v-else
                class="group bg-white rounded-xl border border-gray-200 overflow-hidden hover:border-[#82C43C] hover:shadow-md"
              >
                <div class="relative aspect-square overflow-hidden bg-gray-100">
                  <img
                    :src="getProductImage(product)"
                    :alt="product.name"
                    class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                  />
                </div>
                <div class="p-4">
                  <h3 class="font-semibold text-gray-900 mb-1 line-clamp-2 min-h-[2.5rem]">{{ product.name }}</h3>
                  <div class="flex items-baseline gap-2 mb-2">
                    <span v-if="product.sale_price" class="text-xs text-gray-400 line-through">{{ formatCurrency(product.price) }}</span>
                    <span class="text-base font-bold" :style="{ color: themeColors.primary }">
                      {{ formatCurrency(product.sale_price || product.price) }}
                    </span>
                  </div>
                  <div class="flex items-center gap-2">
                    <button
                      type="button"
                      class="px-3 py-1.5 rounded-full text-xs font-semibold border border-gray-200 hover:border-[#82C43C] hover:text-[#5AA62C]"
                      @click.stop="$emit('quick-view', product)"
                    >
                      Quick View
                    </button>
                    <button
                      type="button"
                      :disabled="getStockStatus(product) === 'out_of_stock'"
                      class="px-3 py-1.5 rounded-full text-xs font-semibold text-white hover:opacity-90 disabled:opacity-50"
                      :style="{ backgroundColor: themeColors.primary }"
                      @click.stop="$emit('add-to-cart', product)"
                    >
                      Add to cart
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <!-- Slider Display -->
          <div v-else-if="getSectionDisplayType(custom) === 'slider'" class="relative">
            <div class="overflow-hidden">
              <div 
                class="flex transition-transform duration-500 ease-in-out gap-6"
                :style="{ transform: getSliderTransform(idx) }"
              >
                <div 
                  v-for="product in custom.products" 
                  :key="product.id"
                  class="flex-shrink-0 w-full sm:w-1/2 md:w-1/3 lg:w-1/4"
                >
                  <!-- Card style: classic -->
                  <div
                    v-if="getSectionCardStyle(custom) === 'classic'"
                    class="group relative bg-white rounded-xl border border-gray-200 hover:border-[#82C43C] hover:shadow-xl transition-all overflow-hidden"
                  >
                    <div class="relative aspect-square overflow-hidden bg-gray-100">
                      <img
                        :src="getProductImage(product)"
                        :alt="product.name"
                        class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-300"
                      />
                      <div class="absolute top-3 right-3 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity z-10">
                        <button
                          type="button"
                          @click.stop="$emit('quick-view', product)"
                          class="w-10 h-10 bg-white rounded-full shadow-lg flex items-center justify-center text-gray-700"
                        >
                          <Eye class="w-5 h-5" />
                        </button>
                        <button
                          type="button"
                          @click.stop="$emit('add-to-cart', product)"
                          :disabled="getStockStatus(product) === 'out_of_stock'"
                          class="w-10 h-10 rounded-full shadow-lg flex items-center justify-center text-white hover:opacity-90 disabled:opacity-50"
                          :style="{ backgroundColor: themeColors.primary }"
                        >
                          <ShoppingCart class="w-5 h-5" />
                        </button>
                      </div>
                    </div>
                    <div class="p-4">
                      <h3 class="font-semibold text-gray-900 mb-2 line-clamp-2 min-h-[2.5rem]">{{ product.name }}</h3>
                      <div class="flex items-baseline gap-2 mb-2">
                        <span v-if="product.sale_price" class="text-xs text-gray-400 line-through">{{ formatCurrency(product.price) }}</span>
                        <span class="text-base font-bold" :style="{ color: themeColors.primary }">
                          {{ formatCurrency(product.sale_price || product.price) }}
                        </span>
                      </div>
                    </div>
                  </div>
                  <!-- Card style: overlay -->
                  <div
                    v-else-if="getSectionCardStyle(custom) === 'overlay'"
                    class="group relative rounded-xl overflow-hidden border border-gray-200 hover:border-[#82C43C] hover:shadow-xl bg-gray-900"
                  >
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
                  </div>
                  <!-- Card style: minimal -->
                  <div
                    v-else
                    class="group bg-white rounded-xl border border-gray-200 overflow-hidden hover:border-[#82C43C] hover:shadow-md"
                  >
                    <div class="relative aspect-square overflow-hidden bg-gray-100">
                      <img
                        :src="getProductImage(product)"
                        :alt="product.name"
                        class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                      />
                    </div>
                    <div class="p-4">
                      <h3 class="font-semibold text-gray-900 mb-1 line-clamp-2 min-h-[2.5rem]">{{ product.name }}</h3>
                      <div class="flex items-baseline gap-2 mb-2">
                        <span v-if="product.sale_price" class="text-xs text-gray-400 line-through">{{ formatCurrency(product.price) }}</span>
                        <span class="text-base font-bold" :style="{ color: themeColors.primary }">
                          {{ formatCurrency(product.sale_price || product.price) }}
                        </span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <!-- Slider Navigation -->
            <button
              v-if="canSlidePrev(idx)"
              @click="slideSection(idx, 'prev', custom.products.length)"
              class="absolute left-0 top-1/2 -translate-y-1/2 z-10 bg-white/90 hover:bg-white text-gray-900 p-2 rounded-full shadow-lg -ml-4"
              :style="{ backgroundColor: themeColors.primary + '20', color: themeColors.primary }"
            >
              <ChevronLeft class="h-5 w-5" />
            </button>
            <button
              v-if="canSlideNext(idx, custom.products.length)"
              @click="slideSection(idx, 'next', custom.products.length)"
              class="absolute right-0 top-1/2 -translate-y-1/2 z-10 bg-white/90 hover:bg-white text-gray-900 p-2 rounded-full shadow-lg -mr-4"
              :style="{ backgroundColor: themeColors.primary + '20', color: themeColors.primary }"
            >
              <ChevronRight class="h-5 w-5" />
            </button>
          </div>
        </div>
        <StorefrontPagination
          v-if="getSectionDisplayType(custom) !== 'slider' && getSectionDisplayType(custom) !== '2-column' && getSectionDisplayType(custom) !== '3-column' && customSectionLastPage(custom) > 1"
          :current-page="customSectionCurrentPage(idx)"
          :last-page="customSectionLastPage(custom)"
          :total="custom.products.length"
          :per-page="productsPerPage"
          :accent-color="accentColor"
          :scroll-target-id="`eco-custom-${idx}`"
          @page-change="(p) => setCustomSectionPage(idx, p)"
        />
      </section>
    </template>

    <!-- Deals Of The Day -->
    <section class="py-12 bg-gray-50">
      <div class="container mx-auto px-4 max-w-7xl">
        <div class="flex items-center justify-between mb-8">
          <div class="flex items-center gap-4">
            <h2 class="text-3xl font-bold text-gray-900">{{ themeSettings.deals_section?.title || "Don't Miss The Last Deals" }}</h2>
            <span class="px-3 py-1 bg-orange-100 text-orange-600 text-sm font-semibold rounded-full">{{ themeSettings.deals_section?.badge_text || 'Deals Of The Day' }}</span>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div
            v-for="(product, index) in dealProducts"
            :key="product.id"
            class="bg-white rounded-2xl p-6 border border-gray-200 hover:shadow-xl transition-all"
          >
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div class="relative">
                <img
                  :src="getProductImage(product)"
                  :alt="product.name"
                  class="w-full h-48 object-cover rounded-xl"
                />
              </div>
              <div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">{{ product.name }}</h3>
                <p class="text-gray-600 text-sm mb-4 line-clamp-2">{{ product.description || 'Fresh and organic product' }}</p>
                <div class="flex items-baseline gap-2 mb-4">
                  <span class="text-2xl font-bold" :style="{ color: themeColors.primary }">
                    {{ formatCurrency(product.sale_price || product.price) }}
                  </span>
                  <span
                    v-if="product.sale_price"
                    class="text-lg text-gray-400 line-through"
                  >
                    {{ formatCurrency(product.price) }}
                  </span>
                </div>
                <div class="flex items-center gap-2 mb-4">
                  <Clock class="w-4 h-4 text-gray-500" />
                  <div class="flex gap-2">
                    <div class="text-center">
                      <div class="bg-gray-900 text-white px-3 py-2 rounded-lg font-bold">05</div>
                      <div class="text-xs text-gray-500 mt-1">Days</div>
                    </div>
                    <div class="text-center">
                      <div class="bg-gray-900 text-white px-3 py-2 rounded-lg font-bold">23</div>
                      <div class="text-xs text-gray-500 mt-1">Hours</div>
                    </div>
                    <div class="text-center">
                      <div class="bg-gray-900 text-white px-3 py-2 rounded-lg font-bold">57</div>
                      <div class="text-xs text-gray-500 mt-1">Mins</div>
                    </div>
                    <div class="text-center">
                      <div class="bg-gray-900 text-white px-3 py-2 rounded-lg font-bold">33</div>
                      <div class="text-xs text-gray-500 mt-1">Secs</div>
                    </div>
                  </div>
                </div>
                <div class="text-sm text-gray-600">
                  Available: {{ product.stock_quantity || 32 }} - Sold: 47
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Top Rated / Best Seller Section -->
    <section class="py-12 bg-white">
      <div class="container mx-auto px-4 max-w-7xl">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- Top Rated -->
          <div>
            <h3 class="text-2xl font-bold text-gray-900 mb-6">{{ themeSettings.sections?.top_rated_title || themeSettings.top_rated_section?.title || 'Top Rated' }}</h3>
            <div class="space-y-4">
              <div
                v-for="product in topRatedProducts"
                :key="product.id"
                class="flex gap-4 p-3 rounded-lg hover:bg-gray-50 transition-colors"
              >
                <img
                  :src="getProductImage(product)"
                  :alt="product.name"
                  class="w-20 h-20 object-cover rounded-lg"
                />
                <div class="flex-1">
                  <h4 class="font-semibold text-gray-900 mb-1">{{ product.name }}</h4>
                  <div class="flex items-center gap-1 mb-1">
                    <Star
                      v-for="i in 5"
                      :key="i"
                      :class="[
                        'w-3 h-3',
                        i <= Math.round(product.average_rating || 4.5)
                          ? 'text-yellow-400 fill-yellow-400'
                          : 'text-gray-300 fill-gray-300'
                      ]"
                    />
                  </div>
                  <div class="text-lg font-bold" :style="{ color: themeColors.primary }">
                    {{ formatCurrency(product.sale_price || product.price) }}
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Promotional Banner -->
          <div
            class="rounded-2xl p-8 text-white relative overflow-hidden"
            :style="{
              background: `linear-gradient(to bottom right, ${themeSettings.promotional_banner_mid?.background_gradient_from || '#10B981'}, ${themeSettings.promotional_banner_mid?.background_gradient_to || '#059669'})`
            }"
          >
            <div class="relative z-10">
              <h3 class="text-2xl font-bold mb-4">{{ themeSettings.promotional_banner_mid?.title || 'Home Delivery of Fresh Fruits & Vegetables.' }}</h3>
              <img
                v-if="themeSettings.promotional_banner_mid?.image"
                :src="themeSettings.promotional_banner_mid.image"
                alt="Promotional Banner"
                class="w-full h-48 object-cover rounded-lg mb-4"
              />
              <Link
                href="/products"
                class="inline-flex items-center gap-2 px-6 py-3 bg-white font-semibold rounded-lg hover:bg-gray-100 transition-all"
                :style="{ color: themeSettings.promotional_banner_mid?.background_gradient_from || '#10B981' }"
              >
                {{ themeSettings.promotional_banner_mid?.button_text || 'Shop Now' }} →
              </Link>
            </div>
          </div>

          <!-- Best Seller -->
          <div>
            <h3 class="text-2xl font-bold text-gray-900 mb-6">{{ themeSettings.sections?.bestsellers_title || themeSettings.best_seller_section?.title || 'Best Seller' }}</h3>
            <div class="space-y-4">
              <div
                v-for="product in bestSellerProducts"
                :key="product.id"
                class="flex gap-4 p-3 rounded-lg hover:bg-gray-50 transition-colors"
              >
                <img
                  :src="getProductImage(product)"
                  :alt="product.name"
                  class="w-20 h-20 object-cover rounded-lg"
                />
                <div class="flex-1">
                  <h4 class="font-semibold text-gray-900 mb-1">{{ product.name }}</h4>
                  <div class="flex items-center gap-1 mb-1">
                    <Star
                      v-for="i in 5"
                      :key="i"
                      :class="[
                        'w-3 h-3',
                        i <= Math.round(product.average_rating || 4.5)
                          ? 'text-yellow-400 fill-yellow-400'
                          : 'text-gray-300 fill-gray-300'
                      ]"
                    />
                  </div>
                  <div class="text-lg font-bold" :style="{ color: themeColors.primary }">
                    {{ formatCurrency(product.sale_price || product.price) }}
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Trending Products / Promotional Banner -->
    <section class="py-12 bg-gray-50">
      <div class="container mx-auto px-4 max-w-7xl">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <!-- Promotional Banner -->
          <div
            class="rounded-2xl p-8 text-white relative overflow-hidden"
            :style="{
              background: `linear-gradient(to bottom right, ${themeSettings.trending_section?.promotional_banner?.background_gradient_from || '#10B981'}, ${themeSettings.trending_section?.promotional_banner?.background_gradient_to || '#059669'})`
            }"
          >
            <div class="relative z-10">
              <span v-if="themeSettings.trending_section?.promotional_banner?.badge_text" class="inline-block px-4 py-1 bg-white/20 text-white text-sm font-semibold rounded-full mb-4">{{ themeSettings.trending_section.promotional_banner.badge_text }}</span>
              <h3 class="text-3xl font-bold mb-4">{{ themeSettings.trending_section?.promotional_banner?.title || 'Look Autumn Giant 45 Heirloom & Organic Canadian.' }}</h3>
              <img
                v-if="themeSettings.trending_section?.promotional_banner?.image"
                :src="themeSettings.trending_section.promotional_banner.image"
                alt="Promotional Banner"
                class="w-full h-64 object-cover rounded-lg mb-4"
              />
              <Link
                href="/products"
                class="inline-flex items-center gap-2 px-6 py-3 bg-white font-semibold rounded-lg hover:bg-gray-100 transition-all"
                :style="{ color: themeSettings.trending_section?.promotional_banner?.background_gradient_from || '#10B981' }"
              >
                {{ themeSettings.trending_section?.promotional_banner?.button_text || 'Shop Collection' }} →
              </Link>
            </div>
          </div>

          <!-- Trending Products -->
          <div>
            <h3 class="text-2xl font-bold text-gray-900 mb-6">{{ themeSettings.trending_section?.title || 'Trending Products' }}</h3>
            <div class="grid grid-cols-1 gap-4">
              <div
                v-for="product in trendingProducts"
                :key="product.id"
                class="bg-white rounded-xl p-4 border border-gray-200 hover:shadow-lg transition-all"
              >
                <div class="flex gap-4">
                  <img
                    :src="getProductImage(product)"
                    :alt="product.name"
                    class="w-24 h-24 object-cover rounded-lg"
                  />
                  <div class="flex-1">
                    <div class="flex items-start justify-between mb-2">
                      <h4 class="font-semibold text-gray-900">{{ product.name }}</h4>
                      <span
                        v-if="product.sale_price"
                        class="px-2 py-1 bg-red-500 text-white text-xs font-bold rounded-full"
                      >
                        {{ Math.round(((product.price - product.sale_price) / product.price) * 100) }}%
                      </span>
                      <span
                        v-else-if="product.is_promoted"
                        class="px-2 py-1 bg-green-500 text-white text-xs font-bold rounded-full"
                      >
                        New
                      </span>
                    </div>
                    <div class="flex items-center gap-1 mb-2">
                      <Star
                        v-for="i in 5"
                        :key="i"
                        :class="[
                          'w-3 h-3',
                          i <= Math.round(product.average_rating || 4.5)
                            ? 'text-yellow-400 fill-yellow-400'
                            : 'text-gray-300 fill-gray-300'
                        ]"
                      />
                    </div>
                    <div class="text-lg font-bold" :style="{ color: themeColors.primary }">
                      {{ formatCurrency(product.sale_price || product.price) }}
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- All Products Section -->
    <section
      v-if="allProductsList.length > 0"
      id="eco-all-products"
      class="py-12 bg-white scroll-mt-4"
    >
      <div class="container mx-auto px-4 max-w-7xl">
        <div class="mb-8">
          <h2 class="text-3xl font-bold text-gray-900">{{ sections?.all_products_section?.title || 'All Products' }}</h2>
          <p class="text-gray-600 mt-2">Browse our complete catalog</p>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-6">
          <div
            v-for="product in allProductsPaginated"
            :key="product.id"
            class="group relative bg-white rounded-xl border border-gray-200 hover:border-[#82C43C] hover:shadow-xl transition-all overflow-hidden"
          >
            <div class="relative aspect-square overflow-hidden bg-gray-100">
              <img
                :src="getProductImage(product)"
                :alt="product.name"
                class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
              />
              <div class="absolute top-3 left-3 flex flex-col gap-2">
                <span
                  v-if="product.sale_price"
                  class="px-3 py-1 bg-red-500 text-white text-xs font-bold rounded-full"
                >
                  {{ Math.round(((product.price - product.sale_price) / product.price) * 100) }}%
                </span>
                <span
                  v-if="product.is_promoted"
                  class="px-3 py-1 bg-green-500 text-white text-xs font-bold rounded-full"
                >
                  New
                </span>
              </div>
              <div class="absolute top-3 right-3 flex flex-col gap-2 opacity-0 group-hover:opacity-100 translate-y-2 group-hover:translate-y-0 transition-all duration-300 z-10">
                <button
                  type="button"
                  @click.stop="$emit('quick-view', product)"
                  class="w-10 h-10 bg-white rounded-full shadow-lg hover:shadow-xl flex items-center justify-center text-gray-700 hover:scale-110 active:scale-95 transition-transform duration-200"
                  title="Quick View"
                >
                  <Eye class="w-5 h-5" />
                </button>
                <button
                  type="button"
                  @click.stop="$emit('add-to-cart', product)"
                  :disabled="getStockStatus(product) === 'out_of_stock'"
                  class="w-10 h-10 rounded-full shadow-lg hover:shadow-xl flex items-center justify-center text-white hover:scale-110 active:scale-95 transition-transform duration-200 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100"
                  :style="{ backgroundColor: themeColors.primary }"
                  title="Add to Cart"
                >
                  <ShoppingCart class="w-5 h-5" />
                </button>
                <button
                  type="button"
                  class="w-10 h-10 bg-white rounded-full shadow-lg hover:shadow-xl flex items-center justify-center text-gray-700 hover:scale-110 active:scale-95 transition-transform duration-200"
                  title="Wishlist"
                >
                  <Heart class="w-5 h-5" />
                </button>
              </div>
            </div>
            <div class="p-4">
              <h3 class="font-semibold text-gray-900 mb-2 line-clamp-2 min-h-[2.5rem]">{{ product.name }}</h3>
              <div class="flex items-center gap-1 mb-2">
                <Star
                  v-for="i in 5"
                  :key="i"
                  :class="[
                    'w-4 h-4',
                    i <= Math.round(product.average_rating || 4.5)
                      ? 'text-yellow-400 fill-yellow-400'
                      : 'text-gray-300 fill-gray-300'
                  ]"
                />
              </div>
              <div class="flex items-baseline gap-2">
                <span class="text-lg font-bold" :style="{ color: themeColors.primary }">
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
          scroll-target-id="eco-all-products"
          @page-change="setAllProductsPage"
        />
      </div>
    </section>

    <!-- Service Features -->
    <section class="py-12 bg-green-50">
      <div class="container mx-auto px-4 max-w-7xl">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
          <div
            v-for="(feature, index) in serviceFeaturesData"
            :key="index"
            class="text-center"
          >
            <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" :style="{ backgroundColor: themeColors.primary }">
              <component
                :is="feature.icon === 'Truck' ? Truck : feature.icon === 'Phone' ? Phone : feature.icon === 'Shield' ? Shield : feature.icon === 'RotateCcw' ? RotateCcw : Truck"
                class="w-8 h-8 text-white"
              />
            </div>
            <h4 class="font-semibold text-gray-900 mb-2">{{ feature.title }}</h4>
            <p class="text-sm text-gray-600">{{ feature.description }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Footer -->
    <footer class="text-white py-12 pb-20 md:pb-12" :style="{ backgroundColor: themeColors.secondary }">
      <div class="container mx-auto px-4 max-w-7xl">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
          <!-- Store Info -->
          <div>
            <div class="flex items-center gap-2 mb-4">
              <div class="w-10 h-10 rounded-lg flex items-center justify-center" :style="{ backgroundColor: themeColors.accent }">
                <ShoppingCart class="w-6 h-6 text-white" />
              </div>
              <span class="text-2xl font-bold">{{ vendor.store_name || 'PureCart' }}</span>
            </div>
            <p class="text-gray-300 text-sm mb-4">
              {{ themeSettings.footer?.store_description || 'Your trusted source for fresh, organic produce delivered to your door.' }}
            </p>
            <div class="flex gap-3">
              <a v-if="themeSettings.footer?.social_links?.facebook" :href="themeSettings.footer.social_links.facebook" class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center hover:bg-white/20 transition-colors">
                <span class="text-sm">f</span>
              </a>
              <a v-if="themeSettings.footer?.social_links?.twitter" :href="themeSettings.footer.social_links.twitter" class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center hover:bg-white/20 transition-colors">
                <span class="text-sm">t</span>
              </a>
              <a v-if="themeSettings.footer?.social_links?.linkedin" :href="themeSettings.footer.social_links.linkedin" class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center hover:bg-white/20 transition-colors">
                <span class="text-sm">in</span>
              </a>
              <a v-if="themeSettings.footer?.social_links?.pinterest" :href="themeSettings.footer.social_links.pinterest" class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center hover:bg-white/20 transition-colors">
                <span class="text-sm">p</span>
              </a>
            </div>
          </div>

          <!-- Useful Pages -->
          <div>
            <h4 class="font-bold text-lg mb-4">Useful Pages</h4>
            <ul class="space-y-2 text-gray-300 text-sm">
              <li v-for="(page, index) in themeSettings.footer?.useful_pages || []" :key="index">
                <Link :href="page.href" class="hover:text-white transition-colors">{{ page.label }}</Link>
              </li>
            </ul>
          </div>

          <!-- Help Center -->
          <div>
            <h4 class="font-bold text-lg mb-4">Help Center</h4>
            <ul class="space-y-2 text-gray-300 text-sm">
              <li v-for="(link, index) in themeSettings.footer?.help_center || []" :key="index">
                <Link :href="link.href" class="hover:text-white transition-colors">{{ link.label }}</Link>
              </li>
            </ul>
          </div>

          <!-- Contacts -->
          <div>
            <h4 class="font-bold text-lg mb-4">Contacts</h4>
            <ul class="space-y-2 text-gray-300 text-sm">
              <li v-if="themeSettings.footer?.contacts?.address">{{ themeSettings.footer.contacts.address }}</li>
              <li v-if="themeSettings.footer?.contacts?.email">Email: {{ themeSettings.footer.contacts.email }}</li>
              <li v-if="themeSettings.footer?.contacts?.phone">Phone: {{ themeSettings.footer.contacts.phone }}</li>
            </ul>
            <div class="mt-4">
              <h5 class="font-semibold mb-2">Download</h5>
              <div class="flex gap-2">
                <button class="px-4 py-2 bg-white/10 rounded-lg hover:bg-white/20 transition-colors text-sm">
                  App Store
                </button>
                <button class="px-4 py-2 bg-white/10 rounded-lg hover:bg-white/20 transition-colors text-sm">
                  Google Play
                </button>
              </div>
            </div>
          </div>
        </div>

        <div class="border-t border-white/20 pt-8 flex flex-col md:flex-row items-center justify-between gap-4">
          <p class="text-gray-300 text-sm">Copyright © {{ new Date().getFullYear() }} {{ vendor.store_name || 'PureCart' }}. All rights reserved.</p>
          <div class="flex gap-4">
            <span class="text-sm text-gray-300">Visa</span>
            <span class="text-sm text-gray-300">Mastercard</span>
            <span class="text-sm text-gray-300">Amex</span>
            <span class="text-sm text-gray-300">PayPal</span>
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
  </div>
</template>

<style scoped>
.eco-fresh-theme :deep(.eco-nav-link:hover) {
  color: var(--theme-primary);
}
</style>

<style scoped>
.eco-fresh-theme {
  font-family: 'Inter', sans-serif;
}
</style>
