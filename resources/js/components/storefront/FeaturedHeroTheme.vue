<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ShoppingCart, Eye, Heart, Star, Search, Menu, X, ChevronLeft, ChevronRight, Grid3x3 } from 'lucide-vue-next'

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
  }
})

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

const getDefaultCustomSections = () => []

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
    custom_sections: getDefaultCustomSections(),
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
const customSectionsData = computed(() => themeSettings.value.custom_sections || getDefaultCustomSections())
const footerData = computed(() => themeSettings.value.footer || getDefaultFooter())

const emit = defineEmits(['quick-view', 'add-to-cart', 'toggle-wishlist', 'cart-click'])

const mobileMenuOpen = ref(false)
const categorySidebarOpen = ref(false)
const currentProductSlide = ref(0)

// Pagination state for each section
const featuredPage = ref(0)
const bestsellersPage = ref(0)
const newArrivalsPage = ref(0)
const topRatedPage = ref(0)
const itemsPerPage = 8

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

// Get default categories
const getDefaultCategories = () => [
  { name: 'Fashion Collection', icon: 'bi-bag', hasSub: true, active: false },
  { name: 'Electronics Item', icon: 'bi-tv', hasSub: true, active: true },
  { name: 'Home Applicance', icon: 'bi-house', hasSub: true, active: false },
  { name: 'Kitchen Item', icon: 'bi-egg-fried', hasSub: true, active: false },
  { name: 'Furniture', icon: 'bi-chair', hasSub: true, active: false },
  { name: 'Food', icon: 'bi-basket', hasSub: true, active: false },
  { name: 'Gadgets', icon: 'bi-watch', hasSub: true, active: false },
  { name: 'Toys and Games', icon: 'bi-controller', hasSub: true, active: false },
  { name: 'Health & beauty', icon: 'bi-gem', hasSub: true, active: false },
]

// Use categories from theme settings or defaults
const categories = computed(() => {
  if (themeSettings.value.sidebar_categories && Array.isArray(themeSettings.value.sidebar_categories)) {
    return themeSettings.value.sidebar_categories
  }
  return getDefaultCategories()
})

// Promotional banners - will be computed from theme settings

// Get products for each section, respecting theme_settings selections
const getAllProducts = computed(() => {
  return props.products || []
})

const getSectionProducts = (sectionName, defaultSort = null) => {
  const sectionProducts = themeSettings.value.section_products?.[sectionName]
  
  let products = getAllProducts.value
  
  // Filter by selected product IDs if available
  if (sectionProducts && Array.isArray(sectionProducts) && sectionProducts.length > 0) {
    const sectionIds = new Set(sectionProducts.map(id => String(id)))
    products = products.filter(p => sectionIds.has(String(p.id)))
  }
  
  // Apply default sorting if provided
  if (defaultSort) {
    products = defaultSort(products)
  }
  
  return products
}

const getProductHref = (product) => {
  return product?.slug ? `/products/${product.slug}` : '/products'
}

const getCustomSectionProducts = (section) => {
  const sectionProducts = section?.products || []
  let products = getAllProducts.value

  if (sectionProducts && Array.isArray(sectionProducts) && sectionProducts.length > 0) {
    const sectionIds = new Set(sectionProducts.map(id => String(id)))
    products = products.filter(p => sectionIds.has(String(p.id)))
  }

  return products
}

// Featured products
const allFeaturedProducts = computed(() => getSectionProducts('featured'))
const featuredProducts = computed(() => {
  const start = featuredPage.value * itemsPerPage
  return allFeaturedProducts.value.slice(start, start + itemsPerPage)
})
const hasMoreFeatured = computed(() => (featuredPage.value + 1) * itemsPerPage < allFeaturedProducts.value.length)

// Bestseller products
const allBestsellerProducts = computed(() => getSectionProducts('bestsellers'))
const bestsellerProducts = computed(() => {
  const start = bestsellersPage.value * itemsPerPage
  return allBestsellerProducts.value.slice(start, start + itemsPerPage)
})
const hasMoreBestsellers = computed(() => (bestsellersPage.value + 1) * itemsPerPage < allBestsellerProducts.value.length)

// New Arrivals products
const allNewArrivalProducts = computed(() => getSectionProducts('new_arrivals', (products) => [...products].sort((a, b) => new Date(b.created_at || 0) - new Date(a.created_at || 0))))
const newArrivalProducts = computed(() => {
  const start = newArrivalsPage.value * itemsPerPage
  return allNewArrivalProducts.value.slice(start, start + itemsPerPage)
})
const hasMoreNewArrivals = computed(() => (newArrivalsPage.value + 1) * itemsPerPage < allNewArrivalProducts.value.length)

// Top Rated products
const allTopRatedProducts = computed(() => getSectionProducts('top_rated', (products) => [...products].sort((a, b) => (b.average_rating || 0) - (a.average_rating || 0))))
const topRatedProducts = computed(() => {
  const start = topRatedPage.value * itemsPerPage
  return allTopRatedProducts.value.slice(start, start + itemsPerPage)
})
const hasMoreTopRated = computed(() => (topRatedPage.value + 1) * itemsPerPage < allTopRatedProducts.value.length)

const nextProductSlide = () => {
  if (currentProductSlide.value < Math.ceil(featuredProducts.value.length / 4) - 1) {
    currentProductSlide.value++
  }
}

const prevProductSlide = () => {
  if (currentProductSlide.value > 0) {
    currentProductSlide.value--
  }
}

// Pagination functions for sections
const nextFeatured = () => {
  if (hasMoreFeatured.value) {
    featuredPage.value++
  }
}

const nextBestsellers = () => {
  if (hasMoreBestsellers.value) {
    bestsellersPage.value++
  }
}

const nextNewArrivals = () => {
  if (hasMoreNewArrivals.value) {
    newArrivalsPage.value++
  }
}

const nextTopRated = () => {
  if (hasMoreTopRated.value) {
    topRatedPage.value++
  }
}
</script>

<template>
  <div class="featured-hero-theme bg-white" :style="themeStyle">
    <!-- Header -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-50 shadow-sm">
      <div class="container mx-auto px-4 max-w-7xl">
        <!-- Top Header Bar -->
        <div class="flex items-center justify-between py-3 gap-4">
          <!-- Logo -->
          <div class="flex items-center gap-2">
            <span class="text-2xl font-bold text-gray-900">{{ vendor.store_name || 'minago' }}</span>
          </div>

          <!-- Search Bar - Center -->
          <div class="hidden md:flex items-center gap-0 flex-1 max-w-2xl mx-8">
            <select class="px-4 py-2.5 border border-gray-300 rounded-l-lg text-sm bg-gray-50 font-medium text-gray-700 focus:outline-none focus:border-blue-500">
              <option>All Categories</option>
            </select>
            <div class="flex-1 relative">
              <input
                type="text"
                placeholder="Search for Products"
                class="w-full px-4 py-2.5 border border-gray-300 border-l-0 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
              />
              <button class="absolute right-2 top-1/2 -translate-y-1/2 bg-blue-600 text-white px-4 py-2.5 rounded-r-lg hover:bg-blue-700 transition-colors">
                <Search class="w-4 h-4" />
              </button>
            </div>
          </div>

          <!-- Right Icons -->
          <div class="flex items-center gap-3">
            <Link
              href="/buyer/favorites"
              class="relative p-2 hover:bg-gray-100 rounded-lg transition-colors"
            >
              <Heart class="w-5 h-5 text-gray-700" />
            </Link>
            <button class="relative p-2 hover:bg-gray-100 rounded-lg transition-colors">
              <Grid3x3 class="w-5 h-5 text-gray-700" />
            </button>
            <button
              type="button"
              class="relative p-2 hover:bg-gray-100 rounded-lg transition-colors"
              @click="$emit('cart-click')"
            >
              <ShoppingCart class="w-5 h-5 text-gray-700" />
              <span class="absolute top-0 right-0 w-4 h-4 bg-red-500 text-white text-xs rounded-full flex items-center justify-center">0</span>
            </button>
            <button class="px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg transition-colors">
              Account
            </button>
            <button class="px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg transition-colors">
              $20.00
            </button>
            <button @click="mobileMenuOpen = !mobileMenuOpen" class="lg:hidden p-2">
              <Menu v-if="!mobileMenuOpen" class="w-6 h-6" />
              <X v-else class="w-6 h-6" />
            </button>
          </div>
        </div>

        <!-- Navigation Bar -->
        <div class="hidden lg:flex items-center justify-between py-3 border-t border-gray-200 bg-gray-50">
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
          <div class="flex items-center gap-0">
            <select class="px-3 py-2 border border-gray-300 rounded-l-lg text-sm bg-gray-50">
              <option>All Categories</option>
            </select>
            <div class="flex-1 relative">
              <input
                type="text"
                placeholder="Search for Products"
                class="w-full px-3 py-2 border border-gray-300 border-l-0 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
              <button class="absolute right-2 top-1/2 -translate-y-1/2 bg-blue-600 text-white px-3 py-2 rounded-r-lg">
                <Search class="w-4 h-4" />
              </button>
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
            <nav class="p-2">
              <Link
                v-for="(category, index) in categories"
                :key="`category-${index}`"
                href="#"
                :class="[
                  'flex items-center justify-between p-3 rounded-lg mb-1 transition-colors',
                  category.active 
                    ? 'bg-blue-50 text-blue-600 font-medium' 
                    : 'text-gray-700 hover:bg-gray-50'
                ]"
              >
                <div class="flex items-center gap-3">
                  <i :class="`bi ${category.icon || 'bi-bag'} text-lg`"></i>
                  <span>{{ category.name || 'Category' }}</span>
                </div>
                <i v-if="category.hasSub" class="bi bi-chevron-right text-gray-400"></i>
              </Link>
              <Link
                href="#"
                class="flex items-center justify-center gap-2 p-3 rounded-lg mt-2 text-blue-600 font-semibold hover:bg-blue-50 transition-colors"
              >
                <span>View All Categories</span>
                <span class="text-xl">+</span>
              </Link>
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

          <!-- Featured Products -->
          <section class="mb-8">
            <div class="flex items-center justify-between mb-6">
              <h2 class="text-2xl font-bold text-gray-900">{{ sectionsData.featured_title }}</h2>
              <div class="flex items-center gap-2">
                <button
                  @click="prevProductSlide"
                  :disabled="currentProductSlide === 0"
                  class="w-10 h-10 bg-gray-100 hover:bg-gray-200 rounded-full flex items-center justify-center transition-colors disabled:opacity-50"
                >
                  <ChevronLeft class="w-5 h-5" />
                </button>
                <button
                  @click="nextProductSlide"
                  :disabled="currentProductSlide >= Math.ceil(featuredProducts.length / 4) - 1"
                  class="w-10 h-10 bg-gray-100 hover:bg-gray-200 rounded-full flex items-center justify-center transition-colors disabled:opacity-50"
                >
                  <ChevronRight class="w-5 h-5" />
                </button>
              </div>
            </div>

            <div class="relative overflow-hidden">
              <div 
                class="flex transition-transform duration-500"
                :style="{ transform: `translateX(-${currentProductSlide * 100}%)` }"
              >
                <div
                  v-for="(chunk, chunkIndex) in Array(Math.ceil(featuredProducts.length / 4))"
                  :key="chunkIndex"
                  class="w-full grid grid-cols-2 md:grid-cols-4 gap-4 flex-shrink-0"
                >
                  <div
                    v-for="product in featuredProducts.slice(chunkIndex * 4, (chunkIndex + 1) * 4)"
                    :key="product.id"
                    class="group bg-white border border-gray-200 rounded-lg overflow-hidden hover:shadow-xl transition-all"
                  >
                    <!-- Product Image -->
                    <Link :href="getProductHref(product)" class="block relative aspect-square overflow-hidden bg-gray-100">
                      <img
                        :src="getProductImage(product)"
                        :alt="product.name"
                        class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                      />
                      
                      <!-- Discount Badge -->
                      <div class="absolute top-2 left-2">
                        <span class="px-2 py-1 bg-red-600 text-white text-xs font-bold rounded">-50%</span>
                      </div>

                      <!-- Quick Actions -->
                      <div class="absolute top-2 right-2 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                        <button
                          @click.stop="$emit('quick-view', product)"
                          class="w-8 h-8 bg-white rounded-full shadow-lg flex items-center justify-center hover:bg-gray-100 transition-colors"
                        >
                          <Eye class="w-4 h-4 text-gray-700" />
                        </button>
                        <button
                          @click.stop="$emit('add-to-cart', product)"
                          :disabled="getStockStatus(product) === 'out_of_stock'"
                          class="w-8 h-8 bg-blue-600 rounded-full shadow-lg flex items-center justify-center hover:bg-blue-700 transition-colors disabled:opacity-50"
                        >
                          <ShoppingCart class="w-4 h-4 text-white" />
                        </button>
                        <button
                          class="w-8 h-8 bg-white rounded-full shadow-lg flex items-center justify-center hover:bg-gray-100 transition-colors"
                          @click.stop="$emit('toggle-wishlist', product)"
                        >
                          <Heart class="w-4 h-4 text-gray-700" />
                        </button>
                      </div>
                    </Link>

                    <!-- Product Info -->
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
                        <span class="text-xs text-gray-500 ml-1">(35)</span>
                      </div>
                      <div class="flex items-baseline gap-2 mb-2">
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
                      <p class="text-xs text-green-600 font-semibold">Stock Available</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </section>

          <!-- Bestsellers Section -->
          <section class="mb-8">
            <div class="flex items-center justify-between mb-6">
              <div>
                <h2 class="text-2xl font-bold text-gray-900">{{ sectionsData.bestsellers_title }}</h2>
                <p class="text-gray-600 text-sm mt-1">{{ sectionsData.bestsellers_subtitle }}</p>
              </div>
              <button
                v-if="hasMoreBestsellers"
                @click="nextBestsellers"
                class="text-blue-600 hover:text-blue-700 font-semibold text-sm flex items-center gap-1"
              >
                Show More <ChevronRight class="w-4 h-4" />
              </button>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
              <div
                v-for="product in bestsellerProducts.slice(0, 8)"
                :key="product.id"
                class="group bg-white border border-gray-200 rounded-lg overflow-hidden hover:shadow-xl transition-all"
              >
                <Link :href="getProductHref(product)" class="block relative aspect-square overflow-hidden bg-gray-100">
                  <img
                    :src="getProductImage(product)"
                    :alt="product.name"
                    class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                  />
                  <div class="absolute top-2 left-2">
                    <span class="px-2 py-1 bg-orange-500 text-white text-xs font-bold rounded">HOT</span>
                  </div>
                </Link>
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
          </section>

          <!-- New Arrivals Section -->
          <section class="mb-8">
            <div class="flex items-center justify-between mb-6">
              <div>
                <h2 class="text-2xl font-bold text-gray-900">{{ sectionsData.new_arrivals_title }}</h2>
                <p class="text-gray-600 text-sm mt-1">{{ sectionsData.new_arrivals_subtitle }}</p>
              </div>
              <button
                v-if="hasMoreNewArrivals"
                @click="nextNewArrivals"
                class="text-blue-600 hover:text-blue-700 font-semibold text-sm flex items-center gap-1"
              >
                Show More <ChevronRight class="w-4 h-4" />
              </button>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
              <div
                v-for="product in newArrivalProducts.slice(0, 8)"
                :key="product.id"
                class="group bg-white border border-gray-200 rounded-lg overflow-hidden hover:shadow-xl transition-all"
              >
                <Link :href="getProductHref(product)" class="block relative aspect-square overflow-hidden bg-gray-100">
                  <img
                    :src="getProductImage(product)"
                    :alt="product.name"
                    class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                  />
                  <div class="absolute top-2 left-2">
                    <span class="px-2 py-1 bg-green-500 text-white text-xs font-bold rounded">NEW</span>
                  </div>
                </Link>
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
          </section>

          <!-- Top Rated Section -->
          <section class="mb-8">
            <div class="flex items-center justify-between mb-6">
              <div>
                <h2 class="text-2xl font-bold text-gray-900">{{ sectionsData.top_rated_title }}</h2>
                <p class="text-gray-600 text-sm mt-1">{{ sectionsData.top_rated_subtitle }}</p>
              </div>
              <button
                v-if="hasMoreTopRated"
                @click="nextTopRated"
                class="text-blue-600 hover:text-blue-700 font-semibold text-sm flex items-center gap-1"
              >
                Show More <ChevronRight class="w-4 h-4" />
              </button>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
              <div
                v-for="product in topRatedProducts.slice(0, 8)"
                :key="product.id"
                class="group bg-white border border-gray-200 rounded-lg overflow-hidden hover:shadow-xl transition-all"
              >
                <Link :href="getProductHref(product)" class="block relative aspect-square overflow-hidden bg-gray-100">
                  <img
                    :src="getProductImage(product)"
                    :alt="product.name"
                    class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                  />
                  <div class="absolute top-2 left-2">
                    <span class="px-2 py-1 bg-yellow-500 text-white text-xs font-bold rounded">
                      <i class="bi bi-star-fill text-xs"></i> TOP
                    </span>
                  </div>
                </Link>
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
          </section>

          <!-- Custom Sections -->
          <section v-for="(section, index) in customSectionsData" :key="index" class="mb-8">
            <div class="flex items-center justify-between mb-6">
              <div>
                <h2 class="text-2xl font-bold text-gray-900">{{ section.title || `Section ${index + 1}` }}</h2>
                <p v-if="section.subtitle" class="text-gray-600 text-sm mt-1">{{ section.subtitle }}</p>
              </div>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
              <div
                v-for="product in getCustomSectionProducts(section).slice(0, 8)"
                :key="product.id"
                class="group bg-white border border-gray-200 rounded-lg overflow-hidden hover:shadow-xl transition-all"
              >
                <Link :href="getProductHref(product)" class="block relative aspect-square overflow-hidden bg-gray-100">
                  <img
                    :src="getProductImage(product)"
                    :alt="product.name"
                    class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                  />
                </Link>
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
    <footer class="bg-gray-900 text-gray-300 mt-12">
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

