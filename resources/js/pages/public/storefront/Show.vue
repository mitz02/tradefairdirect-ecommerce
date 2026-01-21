<script setup>
import { computed, onMounted, ref } from 'vue'
import { Link, Head, router, usePage } from '@inertiajs/vue3'
import EcoFreshTheme from '@/components/storefront/EcoFreshTheme.vue'
import ModernCleanTheme from '@/components/storefront/ModernCleanTheme.vue'
import FeaturedHeroTheme from '@/components/storefront/FeaturedHeroTheme.vue'
import { Search, ChevronLeft, ChevronRight, X, ShoppingCart, Eye, Heart, Star, Package, Home, Briefcase } from 'lucide-vue-next'

const route = (name, params = {}) => {
  const routes = {
    'home': '/',
    'products.index': '/products',
    'product.show': (slug) => `/products/${slug}`,
    'storefront.show': (slug) => `/store/${slug}`,
    'vendor.products': (vendorSlug) => `/products?vendor=${vendorSlug}`
  }
  if (typeof routes[name] === 'function') {
    return routes[name](params)
  }
  return routes[name] || '#'
}

const props = defineProps({
  vendor: {
    type: Object,
    required: true
  },
  products: {
    type: Object,
    required: true
  },
  all_products: {
    type: Array,
    default: () => []
  },
  reviews: {
    type: Array,
    default: () => []
  },
  stats: {
    type: Object,
    default: () => ({
      average_rating: 0,
      total_reviews: 0,
      total_products: 0,
      total_orders: 0
    })
  },
  sections: {
    type: Object,
    default: () => ({
      featured: [],
      bestsellers: [],
      new_arrivals: [],
      by_category: {}
    })
  },
  seo: {
    type: Object,
    default: () => ({})
  },
  structured_data: {
    type: Object,
    default: () => ({})
  },
  location: {
    type: String,
    default: 'Nigeria'
  },
  use_dummy_products: {
    type: Boolean,
    default: false
  },
  banner_slides: {
    type: Array,
    default: () => []
  },
  search_query: {
    type: String,
    default: ''
  }
})

const page = usePage()
const isAuthenticated = computed(() => !!page.props.auth?.user || !!page.props.auth?.buyer || !!page.props.admin?.user)

const accentColor = computed(() => props.vendor.accent_color || '#F68B1E')

const logoSrc = computed(() => {
  if (props.vendor.store_logo) {
    return props.vendor.store_logo
  }
  const base = (import.meta?.env?.BASE_URL || '/')
  const normalized = base.endsWith('/') ? base : `${base}/`
  return `${normalized}images/logo2.png`
})

// Quick view modal state
const showQuickView = ref(false)
const selectedProduct = ref(null)
const isAddingToCart = ref(false)
const cartMessage = ref('')

// Banner slider state
const currentSlide = ref(0)
const bannerSlides = computed(() => props.banner_slides && props.banner_slides.length > 0 
  ? props.banner_slides 
  : [
      {
        image: 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=1920&h=1080&fit=crop',
        title: `Welcome to ${props.vendor.store_name}`,
        subtitle: props.vendor.store_description || 'Quality Products, Great Prices',
        link: null
      },
      {
        image: 'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=1920&h=1080&fit=crop',
        title: 'Special Offers',
        subtitle: 'Up to 50% off on selected items',
        link: '#featured'
      },
      {
        image: 'https://images.unsplash.com/photo-1556742502-ec7c0e9f34b1?w=1920&h=1080&fit=crop',
        title: 'New Arrivals',
        subtitle: 'Check out our newest products',
        link: '#new-arrivals'
      }
    ])

// Auto-rotate banner
let bannerInterval = null
onMounted(() => {
  if (bannerSlides.value.length > 1) {
    bannerInterval = setInterval(() => {
      currentSlide.value = (currentSlide.value + 1) % bannerSlides.value.length
    }, 5000)
  }
})

// Search state
const searchQuery = ref(props.search_query || '')
const searchSuggestions = ref([])
const showSuggestions = ref(false)
const isSearching = ref(false)
let searchDebounceTimer = null

const handleSearchInput = async (event) => {
  const query = event.target.value
  searchQuery.value = query
  showSuggestions.value = false
  
  if (query.length < 2) {
    searchSuggestions.value = []
    return
  }
  
  if (searchDebounceTimer) {
    clearTimeout(searchDebounceTimer)
  }
  
  searchDebounceTimer = setTimeout(async () => {
    isSearching.value = true
    try {
      const response = await fetch(`/store/${props.vendor.store_slug}/autocomplete?q=${encodeURIComponent(query)}`)
      if (response.ok) {
        const data = await response.json()
        searchSuggestions.value = data || []
        showSuggestions.value = data && data.length > 0
      }
    } catch (error) {
      console.error('Search error:', error)
    } finally {
      isSearching.value = false
    }
  }, 300)
}

const handleSearchSubmit = () => {
  if (searchQuery.value.trim()) {
    router.get(`/store/${props.vendor.store_slug}`, { search: searchQuery.value.trim() }, {
      preserveState: true,
      preserveScroll: false
    })
  }
}

const handleSearchBlur = () => {
  setTimeout(() => {
    showSuggestions.value = false
  }, 200)
}

const nextSlide = () => {
  currentSlide.value = (currentSlide.value + 1) % bannerSlides.value.length
}

const prevSlide = () => {
  currentSlide.value = currentSlide.value === 0 ? bannerSlides.value.length - 1 : currentSlide.value - 1
}

const goToSlide = (index) => {
  currentSlide.value = index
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

const categoryNames = {
  'electronics': 'Electronics',
  'fashion': 'Fashion & Apparel',
  'household': 'Household Items',
  'beauty': 'Beauty & Personal Care',
  'sports': 'Sports & Fitness',
  'general': 'All Products'
}

// Quick view and cart functions
const openQuickView = (product) => {
  selectedProduct.value = product
  showQuickView.value = true
  document.body.style.overflow = 'hidden'
}

const closeQuickView = () => {
  showQuickView.value = false
  document.body.style.overflow = 'auto'
  setTimeout(() => {
    selectedProduct.value = null
  }, 300)
}

const addToCart = (product) => {
  isAddingToCart.value = true
  cartMessage.value = ''

  const cartUrl = isAuthenticated.value ? '/buyer/cart' : '/guest/cart'

  router.post(cartUrl, {
    product_id: product.id,
    quantity: 1
  }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      cartMessage.value = `${product.name} added to cart!`
      setTimeout(() => {
        cartMessage.value = ''
      }, 3000)
    },
    onError: (errors) => {
      console.error('Add to cart error:', errors)
      cartMessage.value = errors.product?.[0] || 'Failed to add to cart'
    },
    onFinish: () => {
      isAddingToCart.value = false
    }
  })
}

const handleCartClick = () => {
  if (!isAuthenticated.value) {
    const redirect = encodeURIComponent(window.location.href)
    router.visit(`/buyer/register?redirect=${redirect}`)
    return
  }

  router.visit('/buyer/cart')
}

const getGuestWishlist = () => {
  try {
    const stored = localStorage.getItem('guest_wishlist')
    return stored ? JSON.parse(stored) : []
  } catch {
    return []
  }
}

const setGuestWishlist = (ids) => {
  localStorage.setItem('guest_wishlist', JSON.stringify(ids))
}

const toggleWishlist = (product) => {
  if (!isAuthenticated.value) {
    const ids = getGuestWishlist()
    const index = ids.indexOf(product.id)
    if (index > -1) {
      ids.splice(index, 1)
      cartMessage.value = `${product.name} removed from wishlist`
    } else {
      ids.push(product.id)
      cartMessage.value = `${product.name} added to wishlist`
    }
    setGuestWishlist(ids)
    setTimeout(() => {
      cartMessage.value = ''
    }, 3000)
    return
  }

  router.post('/buyer/favorites/toggle', {
    product_id: product.id
  }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      cartMessage.value = `${product.name} wishlist updated`
      setTimeout(() => {
        cartMessage.value = ''
      }, 3000)
    },
    onError: () => {
      cartMessage.value = 'Failed to update wishlist'
      setTimeout(() => {
        cartMessage.value = ''
      }, 3000)
    }
  })
}

const getStockStatus = (product) => {
  if (product.type === 'variable' && product.variations && product.variations.length > 0) {
    const totalStock = product.variations.reduce((total, variation) => total + (variation.stock_quantity || 0), 0)
    return totalStock > 0 ? 'in_stock' : 'out_of_stock'
  }
  return (product.stock_quantity || 0) > 0 ? 'in_stock' : 'out_of_stock'
}

// Inject structured data
onMounted(() => {
  if (props.structured_data && Object.keys(props.structured_data).length > 0) {
    if (props.structured_data.local_business) {
      const script = document.createElement('script')
      script.type = 'application/ld+json'
      script.text = JSON.stringify(props.structured_data.local_business)
      document.head.appendChild(script)
    }

    if (props.structured_data.products && props.structured_data.products.length > 0) {
      props.structured_data.products.forEach((productSchema, index) => {
        const script = document.createElement('script')
        script.type = 'application/ld+json'
        script.text = JSON.stringify(productSchema)
        script.id = `product-schema-${index}`
        document.head.appendChild(script)
      })
    }

    if (props.structured_data.breadcrumb) {
      const script = document.createElement('script')
      script.type = 'application/ld+json'
      script.text = JSON.stringify(props.structured_data.breadcrumb)
      document.head.appendChild(script)
    }
  }
})
</script>

<template>
  <!-- SEO Head -->
  <Head>
    <title>{{ seo.title || `${vendor.store_name} - Online Store` }}</title>
    <meta name="description" :content="seo.description || vendor.store_description" />
    <meta name="keywords" :content="seo.keywords || ''" />
    <link rel="canonical" :href="seo.canonical || ''" />
    
    <!-- Open Graph -->
    <meta property="og:title" :content="seo.og_title || seo.title" />
    <meta property="og:description" :content="seo.og_description || seo.description" />
    <meta property="og:image" :content="seo.og_image || ''" />
    <meta property="og:url" :content="seo.og_url || seo.canonical" />
    <meta property="og:type" :content="seo.og_type || 'website'" />
    
    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" :content="seo.title" />
    <meta name="twitter:description" :content="seo.description" />
    <meta name="twitter:image" :content="seo.og_image || ''" />
  </Head>

  <div 
    class="vendor-storefront min-h-screen"
    :class="{
      'bg-white dark:bg-gray-900': vendor.store_design === 'default',
      'bg-white': vendor.store_design === 'eco_fresh'
    }"
  >
      <!-- Vendor-Specific Header - Only for Default Theme -->
      <header 
        v-if="vendor.store_design !== 'eco_fresh' && vendor.store_design !== 'featured_hero'"
        class="vendor-brand-header sticky top-0 z-50 shadow-md bg-white dark:bg-gray-800 border-b-2 border-gray-200 dark:border-gray-700"
      >
        <div class="container mx-auto px-4 py-4 max-w-7xl">
          <div class="flex items-center justify-between gap-4">
            <!-- Vendor Logo & Name -->
            <div class="flex items-center gap-4">
              <div class="relative">
                <img 
                  :src="logoSrc" 
                  :alt="vendor.store_name"
                  class="h-14 w-14 object-cover rounded-xl border-2 border-orange-400 shadow-lg hover:shadow-xl transition-all hover:scale-105"
                />
                <div v-if="vendor.is_verified" class="absolute -bottom-1 -right-1 w-5 h-5 bg-green-500 border-2 border-white rounded-full flex items-center justify-center">
                  <svg class="w-3 h-3 text-white" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                  </svg>
                </div>
              </div>
              <div>
                <h1 class="text-xl md:text-2xl font-bold text-gray-900 dark:text-white leading-tight">
                  {{ vendor.store_name }}
                </h1>
                <div class="flex items-center gap-2 mt-1">
                  <span v-if="vendor.is_verified" class="text-xs font-semibold text-green-600 dark:text-green-400 flex items-center gap-1">
                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    Official Store
                  </span>
                  <span class="text-xs text-gray-500 dark:text-gray-400">•</span>
                  <span class="text-xs text-gray-600 dark:text-gray-400">{{ stats.total_products }}+ Products</span>
                  <span class="text-xs text-gray-500 dark:text-gray-400">•</span>
                  <span class="text-xs text-gray-600 dark:text-gray-400 flex items-center gap-1">
                    <Star class="w-3 h-3 text-yellow-400 fill-yellow-400" />
                    {{ stats.average_rating.toFixed(1) }}
                  </span>
                </div>
              </div>
            </div>

            <!-- Vendor-Specific Search Bar -->
            <div class="flex-1 max-w-2xl mx-4 relative hidden md:block">
              <div class="relative">
                <Search class="absolute left-4 top-1/2 transform -translate-y-1/2 h-5 w-5 text-gray-400" />
                <input
                  type="text"
                  v-model="searchQuery"
                  @input="handleSearchInput"
                  @blur="handleSearchBlur"
                  @keydown.enter="handleSearchSubmit"
                  :placeholder="`Search in ${vendor.store_name}...`"
                  class="w-full pl-12 pr-12 py-3 rounded-xl border-2 border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all font-medium"
                />
                <button
                  v-if="searchQuery"
                  @click="searchQuery = ''; searchSuggestions = []"
                  class="absolute right-4 top-1/2 transform -translate-y-1/2 p-1 hover:bg-gray-100 dark:hover:bg-gray-600 rounded-full transition"
                >
                  <X class="h-4 w-4 text-gray-500" />
                </button>
                <button
                  v-if="isSearching"
                  class="absolute right-4 top-1/2 transform -translate-y-1/2"
                >
                  <div class="animate-spin h-5 w-5 border-2 border-orange-500 border-t-transparent rounded-full"></div>
                </button>
              </div>
              
              <!-- Search Suggestions Dropdown -->
              <div 
                v-if="showSuggestions && searchSuggestions.length > 0" 
                class="absolute top-full left-0 right-0 mt-2 bg-white dark:bg-gray-800 rounded-xl shadow-2xl border-2 border-gray-200 dark:border-gray-600 z-50 max-h-96 overflow-y-auto"
              >
                <Link
                  v-for="suggestion in searchSuggestions"
                  :key="suggestion.id"
                  :href="route('product.show', suggestion.slug)"
                  class="flex items-center gap-4 p-4 hover:bg-orange-50 dark:hover:bg-gray-700 transition-colors border-b border-gray-100 dark:border-gray-700 last:border-b-0"
                >
                  <img 
                    :src="suggestion.image" 
                    :alt="suggestion.name"
                    class="w-16 h-16 object-cover rounded-lg border border-gray-200"
                  />
                  <div class="flex-1 min-w-0">
                    <h4 class="font-semibold text-gray-900 dark:text-white truncate">{{ suggestion.name }}</h4>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ suggestion.vendor }}</p>
                    <p class="text-lg font-bold mt-1 text-orange-600 dark:text-orange-400">
                      {{ formatCurrency(suggestion.price) }}
                    </p>
                  </div>
                </Link>
              </div>
            </div>

            <!-- Navigation Actions -->
            <nav class="flex items-center gap-2">
              <!-- Home -->
              <Link 
                :href="route('home')" 
                class="hidden lg:flex items-center gap-2 px-4 py-2.5 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-all font-medium"
                title="Go to Home"
              >
                <Home class="w-5 h-5" />
                <span>Home</span>
              </Link>

              <!-- All Vendor Products -->
              <Link 
                :href="route('vendor.products', vendor.store_slug)"
                class="hidden lg:flex items-center gap-2 px-4 py-2.5 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-all font-medium"
                title="View all products from this store"
              >
                <Package class="w-5 h-5" />
                <span>Products</span>
              </Link>

              <!-- Jobs -->
              <Link 
                href="/jobs" 
                class="flex items-center gap-2 px-4 py-2.5 bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white font-semibold rounded-lg transition-all shadow-md hover:shadow-lg transform hover:scale-105"
                title="View Job Listings"
              >
                <Briefcase class="w-5 h-5" />
                <span class="hidden sm:inline">Jobs</span>
              </Link>

              <!-- Cart -->
              <Link 
                href="/buyer/cart" 
                class="relative flex items-center gap-2 px-4 py-2.5 bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white font-semibold rounded-lg transition-all shadow-md hover:shadow-lg transform hover:scale-105"
                title="View Cart"
              >
                <ShoppingCart class="w-5 h-5" />
                <span class="hidden sm:inline">Cart</span>
                <span class="absolute -top-2 -right-2 w-6 h-6 bg-red-600 text-white text-xs font-bold rounded-full flex items-center justify-center border-2 border-white shadow-lg">
                  0
                </span>
              </Link>
            </nav>
          </div>
        </div>

        <!-- Mobile Search Bar -->
        <div class="md:hidden px-4 pb-3">
          <div class="relative">
            <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-5 w-5 text-gray-400" />
            <input
              type="text"
              v-model="searchQuery"
              @input="handleSearchInput"
              @blur="handleSearchBlur"
              @keydown.enter="handleSearchSubmit"
              :placeholder="`Search in ${vendor.store_name}...`"
              class="w-full pl-10 pr-10 py-2.5 rounded-lg border-2 border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all text-sm"
            />
            <button
              v-if="searchQuery"
              @click="searchQuery = ''; searchSuggestions = []"
              class="absolute right-3 top-1/2 transform -translate-y-1/2 p-1"
            >
              <X class="h-4 w-4 text-gray-500" />
            </button>
          </div>
        </div>
      </header>

      <!-- Banner Slider - Only for Default Theme -->
      <section 
        v-if="vendor.store_design !== 'eco_fresh' && vendor.store_design !== 'featured_hero'"
        class="vendor-banner-slider relative overflow-hidden h-[280px] md:h-[380px] lg:h-[420px]"
      >
        <div 
          v-for="(slide, index) in bannerSlides" 
          :key="index"
          :class="[
            'absolute inset-0 transition-opacity duration-1000',
            index === currentSlide ? 'opacity-100 z-10' : 'opacity-0 z-0'
          ]"
        >
          <div class="relative h-full">
            <img 
              :src="slide.image" 
              :alt="slide.title"
              class="w-full h-full object-cover"
            />
            <div class="absolute inset-0 bg-gradient-to-r from-black/70 via-black/50 to-transparent"></div>
            <div class="absolute inset-0 flex items-center">
              <div class="container mx-auto px-4 md:px-8">
                <div class="max-w-2xl text-white">
                  <h1 class="text-2xl md:text-4xl lg:text-5xl font-bold mb-3 drop-shadow-2xl">
                    {{ slide.title }}
                  </h1>
                  <p class="text-base md:text-xl lg:text-2xl mb-4 drop-shadow-lg">
                    {{ slide.subtitle }}
                  </p>
                  <Link 
                    v-if="slide.link"
                    :href="slide.link"
                    class="inline-block px-6 py-3 bg-gradient-to-r from-orange-500 to-red-500 text-white rounded-lg font-bold text-sm md:text-base hover:from-orange-600 hover:to-red-600 transition-all transform hover:scale-105 shadow-xl"
                  >
                    Shop Now →
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Slider Controls -->
        <button 
          v-if="bannerSlides.length > 1"
          @click="prevSlide"
          class="absolute left-4 top-1/2 transform -translate-y-1/2 z-20 bg-white/90 hover:bg-white text-gray-900 p-3 rounded-full shadow-lg transition-all hover:scale-110"
        >
          <ChevronLeft class="h-6 w-6" />
        </button>
        <button 
          v-if="bannerSlides.length > 1"
          @click="nextSlide"
          class="absolute right-4 top-1/2 transform -translate-y-1/2 z-20 bg-white/90 hover:bg-white text-gray-900 p-3 rounded-full shadow-lg transition-all hover:scale-110"
        >
          <ChevronRight class="h-6 w-6" />
        </button>
        
        <!-- Slider Indicators -->
        <div 
          v-if="bannerSlides.length > 1"
          class="absolute bottom-6 left-1/2 transform -translate-x-1/2 z-20 flex gap-2"
        >
          <button
            v-for="(slide, index) in bannerSlides"
            :key="index"
            @click="goToSlide(index)"
            :class="[
              'h-2 rounded-full transition-all',
              index === currentSlide 
                ? 'w-8 bg-white' 
                : 'w-2 bg-white/50 hover:bg-white/75'
            ]"
          />
        </div>
      </section>

      <!-- Store Stats - Only for Default Theme -->
      <section v-if="vendor.store_design !== 'eco_fresh' && vendor.store_design !== 'featured_hero'" class="bg-white dark:bg-gray-900 py-6">
        <div class="container mx-auto px-4 max-w-7xl">
          <div class="flex flex-wrap items-center justify-center gap-8 md:gap-12">
            <!-- Products Stat -->
            <div class="flex items-center gap-3">
              <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-orange-500 to-red-500 flex items-center justify-center shadow-lg">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
              </div>
              <div>
                <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ stats.total_products }}+</div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Products</div>
              </div>
            </div>

            <!-- Orders Stat -->
            <div class="flex items-center gap-3">
              <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-blue-500 to-cyan-500 flex items-center justify-center shadow-lg">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
              </div>
              <div>
                <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ stats.total_orders }}+</div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Orders</div>
              </div>
            </div>

            <!-- Rating Stat -->
            <div class="flex items-center gap-3">
              <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-yellow-400 to-orange-400 flex items-center justify-center shadow-lg">
                <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                  <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                </svg>
              </div>
              <div>
                <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ stats.average_rating.toFixed(1) }}</div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Rating</div>
              </div>
            </div>

            <!-- Reviews Stat -->
            <div class="flex items-center gap-3">
              <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-purple-500 to-pink-500 flex items-center justify-center shadow-lg">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                </svg>
              </div>
              <div>
                <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ stats.total_reviews }}</div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Reviews</div>
              </div>
            </div>

            <!-- Verified Badge -->
            <div v-if="vendor.is_verified" class="flex items-center gap-2 px-4 py-2 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-full">
              <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
              </svg>
              <span class="text-sm font-semibold text-green-700 dark:text-green-400">Verified Store</span>
            </div>
          </div>
        </div>
      </section>

      <!-- Featured Products Section - Only for Default Theme -->
      <section v-if="vendor.store_design !== 'eco_fresh' && vendor.store_design !== 'featured_hero' && sections.featured && sections.featured.length > 0" id="featured" class="container mx-auto px-4 py-8 max-w-7xl bg-white dark:bg-gray-900">
        <div class="flex items-center justify-between mb-8">
          <div>
            <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Featured Products</h2>
            <p class="text-gray-600 dark:text-gray-400">Handpicked favorites from our collection</p>
          </div>
          <Link 
            :href="route('vendor.products', vendor.store_slug)" 
            class="text-sm font-semibold hover:underline hidden md:block"
            :style="{ color: accentColor }"
          >
            View All →
          </Link>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-4">
          <div 
            v-for="product in sections.featured.slice(0, 18)" 
            :key="product.id"
            class="group bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden hover:border-orange-300 dark:hover:border-orange-500 transition-all hover:shadow-md"
          >
            <Link :href="route('product.show', product.slug)" class="block">
              <div class="relative aspect-square overflow-hidden bg-gray-100 dark:bg-gray-700">
                <img 
                  :src="getProductImage(product)" 
                  :alt="product.name"
                  class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                />
                <span v-if="product.is_promoted" class="absolute top-2 right-2 px-2 py-0.5 bg-red-500 text-white text-[10px] font-bold rounded shadow">
                  SALE
                </span>
              </div>
              <div class="p-3">
                <h3 class="font-normal text-gray-900 dark:text-white text-sm line-clamp-2 mb-2 min-h-[2.5rem] group-hover:text-orange-600 transition-colors">
                  {{ product.name }}
                </h3>
                <div class="flex items-baseline gap-1.5 mb-2">
                  <span class="text-base font-semibold" :style="{ color: accentColor }">
                    {{ formatCurrency(product.sale_price || product.price) }}
                  </span>
                  <span v-if="product.sale_price" class="text-xs text-gray-400 line-through">
                    {{ formatCurrency(product.price) }}
                  </span>
                </div>
                <div class="flex items-center gap-0.5">
                  <span 
                    v-for="i in 5" 
                    :key="i"
                    class="text-xs"
                    :class="i <= Math.round(product.average_rating || 4.5) ? 'text-yellow-400' : 'text-gray-300'"
                  >
                    ★
                  </span>
                  <span class="text-[10px] text-gray-500 ml-1">({{ product.total_reviews || 0 }})</span>
                </div>
              </div>
            </Link>
          </div>
        </div>
      </section>

      <!-- Bestsellers Section - Only for Default Theme -->
      <section v-if="vendor.store_design !== 'eco_fresh' && vendor.store_design !== 'featured_hero' && sections.bestsellers && sections.bestsellers.length > 0" id="bestsellers" class="container mx-auto px-4 py-8 max-w-7xl bg-white dark:bg-gray-900">
        <div class="flex items-center justify-between mb-8">
          <div>
            <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Bestsellers</h2>
            <p class="text-gray-600 dark:text-gray-400">Our most popular products</p>
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
          <div 
            v-for="product in sections.bestsellers.slice(0, 8)" 
            :key="product.id"
            class="bg-white dark:bg-gray-800 rounded-2xl shadow-md border border-gray-200 dark:border-gray-700 overflow-hidden hover:shadow-xl transition-all duration-300"
          >
            <Link :href="route('product.show', product.slug)" class="block">
              <div class="relative aspect-square overflow-hidden bg-gray-100 dark:bg-gray-700">
                <img 
                  :src="getProductImage(product)" 
                  :alt="product.name"
                  class="absolute inset-0 w-full h-full object-cover hover:scale-110 transition-transform duration-500"
                />
              </div>
              <div class="p-5">
                <h3 class="font-semibold text-gray-900 dark:text-white mb-2 line-clamp-2 min-h-[3rem]">
                  {{ product.name }}
                </h3>
                <div class="flex items-center gap-2 mb-2">
                  <span class="text-xl font-bold" :style="{ color: accentColor }">
                    {{ formatCurrency(product.sale_price || product.price) }}
                  </span>
                  <span v-if="product.sale_price" class="text-sm text-gray-500 line-through">
                    {{ formatCurrency(product.price) }}
                  </span>
                </div>
                <div class="flex items-center gap-1">
                  <span 
                    v-for="i in 5" 
                    :key="i"
                    class="text-sm"
                    :class="i <= Math.round(product.average_rating || 4.5) ? 'text-yellow-400' : 'text-gray-300'"
                  >
                    ★
                  </span>
                  <span class="text-xs text-gray-500 ml-1">({{ product.total_reviews || 0 }})</span>
                </div>
              </div>
            </Link>
          </div>
        </div>
      </section>

      <!-- Categories Section - Only for Default Theme -->
      <section v-if="vendor.store_design !== 'eco_fresh' && vendor.store_design !== 'featured_hero' && sections.by_category && Object.keys(sections.by_category).length > 0" class="container mx-auto px-4 py-8 max-w-7xl bg-white dark:bg-gray-900">
        <h2 class="text-3xl font-bold mb-8 text-gray-900 dark:text-white">Shop by Category</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <div 
            v-for="(categoryProducts, category) in sections.by_category" 
            :key="category"
            class="bg-white dark:from-gray-800 dark:to-gray-900 rounded-xl border border-gray-200 dark:border-gray-700 p-4 hover:border-orange-300 dark:hover:border-orange-500 transition-all hover:shadow-md"
          >
            <h3 class="text-lg font-bold mb-3 text-gray-900 dark:text-white">
              {{ categoryNames[category] || category }}
            </h3>
            <div class="grid grid-cols-2 gap-3">
              <div 
                v-for="product in categoryProducts.slice(0, 4)" 
                :key="product.id"
              >
                <Link :href="route('product.show', product.slug)" class="block group">
                  <div class="relative aspect-square overflow-hidden rounded-lg mb-2 bg-gray-100 dark:bg-gray-700">
                    <img 
                      :src="getProductImage(product)" 
                      :alt="product.name"
                      class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-300"
                    />
                  </div>
                  <p class="text-xs font-medium text-gray-900 dark:text-white line-clamp-2 mb-1 min-h-[2rem]">
                    {{ product.name }}
                  </p>
                  <p class="text-sm font-bold" :style="{ color: accentColor }">
                    {{ formatCurrency(product.sale_price || product.price) }}
                  </p>
                </Link>
              </div>
            </div>
            <Link 
              :href="`/store/${vendor.store_slug}?search=${category}`" 
              class="block mt-3 text-center text-xs font-semibold py-2 px-4 rounded-lg border border-orange-300 hover:bg-orange-50 dark:hover:bg-orange-900/20 transition-all"
              :style="{ color: accentColor }"
            >
              View All {{ categoryNames[category] || category }} →
            </Link>
          </div>
        </div>
      </section>

      <!-- New Arrivals Section - Only for Default Theme -->
      <section v-if="vendor.store_design !== 'eco_fresh' && vendor.store_design !== 'featured_hero' && sections.new_arrivals && sections.new_arrivals.length > 0" id="new-arrivals" class="container mx-auto px-4 py-8 max-w-7xl bg-white dark:bg-gray-900">
        <div class="flex items-center justify-between mb-8">
          <div>
            <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">New Arrivals</h2>
            <p class="text-gray-600 dark:text-gray-400">Latest additions to our store</p>
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
          <div 
            v-for="product in sections.new_arrivals.slice(0, 8)" 
            :key="product.id"
            class="bg-white dark:bg-gray-800 rounded-2xl shadow-md border border-gray-200 dark:border-gray-700 overflow-hidden hover:shadow-xl transition-all duration-300 relative"
          >
            <span class="absolute top-3 left-3 px-3 py-1 bg-green-500 text-white text-xs font-bold rounded-full z-10 shadow-lg">
              NEW
            </span>
            <Link :href="route('product.show', product.slug)" class="block">
              <div class="relative aspect-square overflow-hidden bg-gray-100 dark:bg-gray-700">
                <img 
                  :src="getProductImage(product)" 
                  :alt="product.name"
                  class="absolute inset-0 w-full h-full object-cover hover:scale-110 transition-transform duration-500"
                />
              </div>
              <div class="p-5">
                <h3 class="font-semibold text-gray-900 dark:text-white mb-2 line-clamp-2 min-h-[3rem]">
                  {{ product.name }}
                </h3>
                <div class="flex items-center gap-2 mb-2">
                  <span class="text-xl font-bold" :style="{ color: accentColor }">
                    {{ formatCurrency(product.sale_price || product.price) }}
                  </span>
                  <span v-if="product.sale_price" class="text-sm text-gray-500 line-through">
                    {{ formatCurrency(product.price) }}
                  </span>
                </div>
                <div class="flex items-center gap-1">
                  <span 
                    v-for="i in 5" 
                    :key="i"
                    class="text-sm"
                    :class="i <= Math.round(product.average_rating || 4.5) ? 'text-yellow-400' : 'text-gray-300'"
                  >
                    ★
                  </span>
                  <span class="text-xs text-gray-500 ml-1">({{ product.total_reviews || 0 }})</span>
                </div>
              </div>
            </Link>
          </div>
        </div>
      </section>

      <!-- Cart Message Toast - Global for all themes -->
      <div
        v-if="cartMessage"
        class="fixed top-4 right-4 z-50 bg-green-500 text-white px-6 py-4 rounded-lg shadow-2xl flex items-center gap-3 animate-fade-in"
      >
        <ShoppingCart class="w-5 h-5" />
        <span class="font-medium">{{ cartMessage }}</span>
      </div>

      <!-- All Products Section - Theme Based -->
      <section class="vendor-products">
        <!-- Eco Fresh Theme - Full Page Layout -->
        <div v-if="vendor.store_design === 'eco_fresh'">
          <EcoFreshTheme 
            :products="products.data || []"
            :accent-color="accentColor"
            :sections="sections"
            :vendor="vendor"
            :stats="stats"
            @quick-view="openQuickView"
            @add-to-cart="addToCart"
          />
        </div>

        <!-- Featured Hero Theme - Full Page Layout -->
        <div v-else-if="vendor.store_design === 'featured_hero'">
          <FeaturedHeroTheme 
            :products="all_products.length ? all_products : (products.data || [])"
            :accent-color="accentColor"
            :sections="sections"
            :vendor="vendor"
            :stats="stats"
            @quick-view="openQuickView"
            @add-to-cart="addToCart"
            @toggle-wishlist="toggleWishlist"
            @cart-click="handleCartClick"
          />
        </div>

        <!-- Modern Clean Theme -->
        <div v-else-if="vendor.store_design === 'default'">
          <ModernCleanTheme 
            :products="products.data || []"
            :accent-color="accentColor"
            :sections="sections"
            @quick-view="openQuickView"
            @add-to-cart="addToCart"
          />
        </div>

        <!-- Fallback Default Theme (for other theme types) -->
        <div v-else>
          <!-- Section Header -->
          <div class="text-center mb-8">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900 dark:text-white mb-3">
              All Products
            </h2>
            <p class="text-base text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">
              Browse our complete collection of quality products
            </p>
            <div v-if="searchQuery" class="mt-4 inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-orange-100 to-red-100 dark:from-orange-900/30 dark:to-red-900/30 rounded-full border border-orange-200 dark:border-orange-700">
              <Search class="w-4 h-4 text-orange-600 dark:text-orange-400" />
              <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                Results for "<span class="font-bold text-gray-900 dark:text-white">{{ searchQuery }}</span>"
              </span>
            </div>
          </div>

          <!-- Products Grid -->
          <div v-if="products.data && products.data.length > 0" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 md:gap-6">
          <div
            v-for="product in products.data"
            :key="product.id"
            class="group relative bg-white dark:bg-gray-800 rounded-2xl overflow-hidden shadow-sm hover:shadow-2xl transition-all duration-300 border border-gray-100 dark:border-gray-700 hover:border-orange-300 dark:hover:border-orange-500"
          >
            <!-- Product Image -->
            <div class="relative aspect-square overflow-hidden bg-gray-100 dark:bg-gray-700">
              <Link :href="route('product.show', product.slug)" class="block h-full">
                <img
                  :src="getProductImage(product)"
                  :alt="product.name"
                  class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                />
              </Link>

              <!-- Badges -->
              <div class="absolute top-3 left-3 flex flex-col gap-2">
                <span
                  v-if="product.sale_price"
                  class="px-3 py-1 bg-gradient-to-r from-red-500 to-pink-500 text-white text-xs font-bold rounded-full shadow-lg"
                >
                  SALE
                </span>
                <span
                  v-if="product.is_promoted"
                  class="px-3 py-1 bg-gradient-to-r from-yellow-400 to-orange-400 text-white text-xs font-bold rounded-full shadow-lg"
                >
                  HOT
                </span>
                <span
                  v-if="getStockStatus(product) === 'out_of_stock'"
                  class="px-3 py-1 bg-gray-900/80 text-white text-xs font-bold rounded-full"
                >
                  OUT OF STOCK
                </span>
              </div>

              <!-- Quick Actions - Show on Hover -->
              <div class="absolute top-3 right-3 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                <!-- Quick View -->
                <button
                  @click="openQuickView(product)"
                  class="w-10 h-10 bg-white dark:bg-gray-800 rounded-full shadow-lg hover:shadow-xl flex items-center justify-center text-gray-700 dark:text-gray-300 hover:text-orange-600 dark:hover:text-orange-400 hover:scale-110 transition-all"
                  title="Quick View"
                >
                  <Eye class="w-5 h-5" />
                </button>

                <!-- Add to Cart -->
                <button
                  @click="addToCart(product)"
                  :disabled="getStockStatus(product) === 'out_of_stock'"
                  class="w-10 h-10 bg-gradient-to-r from-orange-500 to-red-500 rounded-full shadow-lg hover:shadow-xl flex items-center justify-center text-white hover:scale-110 transition-all disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100"
                  title="Add to Cart"
                >
                  <ShoppingCart class="w-5 h-5" />
                </button>
              </div>

              <!-- Wishlist Button -->
              <button
                class="absolute bottom-3 right-3 w-9 h-9 bg-white/90 dark:bg-gray-800/90 backdrop-blur-sm rounded-full shadow-md hover:shadow-lg flex items-center justify-center text-gray-600 dark:text-gray-400 hover:text-red-500 dark:hover:text-red-400 transition-all opacity-0 group-hover:opacity-100"
                title="Add to Wishlist"
              >
                <Heart class="w-4 h-4" />
              </button>
            </div>

            <!-- Product Info -->
            <div class="p-4">
              <Link :href="route('product.show', product.slug)" class="block">
                <!-- Product Name -->
                <h3 class="font-medium text-gray-900 dark:text-white text-sm mb-2 line-clamp-2 min-h-[2.5rem] group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">
                  {{ product.name }}
                </h3>

                <!-- Rating -->
                <div class="flex items-center gap-1 mb-3">
                  <div class="flex">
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
                  <span class="text-xs text-gray-500 dark:text-gray-400">
                    ({{ product.total_reviews || 0 }})
                  </span>
                </div>

                <!-- Price -->
                <div class="flex items-baseline gap-2">
                  <span class="text-lg font-bold" :style="{ color: accentColor }">
                    {{ formatCurrency(product.sale_price || product.price) }}
                  </span>
                  <span
                    v-if="product.sale_price"
                    class="text-xs text-gray-400 dark:text-gray-500 line-through"
                  >
                    {{ formatCurrency(product.price) }}
                  </span>
                </div>
              </Link>
            </div>
          </div>
          </div>

          <!-- Empty State -->
          <div v-else class="text-center py-12">
          <div class="max-w-md mx-auto">
            <div class="w-32 h-32 mx-auto mb-6 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center">
              <svg class="w-16 h-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
              </svg>
            </div>
            <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">No products found</h3>
            <p v-if="searchQuery" class="text-gray-500 dark:text-gray-400">
              Try adjusting your search terms or browse all products
            </p>
            <p v-else class="text-gray-500 dark:text-gray-400">
              Check back soon for new products
            </p>
          </div>
          </div>
        </div>

        <!-- Pagination -->
        <div v-if="products.total > products.per_page" class="mt-8 flex justify-center">
          <div class="flex flex-wrap gap-2 justify-center">
            <Link
              v-for="page in Math.ceil(products.total / products.per_page)"
              :key="page"
              :href="`/store/${vendor.store_slug}?page=${page}${searchQuery ? '&search=' + searchQuery : ''}`"
              :class="[
                'min-w-[2.5rem] h-10 px-4 rounded-lg font-medium transition-all flex items-center justify-center',
                page === products.current_page
                  ? 'bg-gradient-to-r from-orange-500 to-red-500 text-white shadow-lg transform scale-105'
                  : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-orange-300 dark:hover:border-orange-500',
              ]"
            >
              {{ page }}
            </Link>
          </div>
        </div>
      </section>

      <!-- Quick View Modal - Global for all themes -->
      <Teleport to="body">
        <Transition name="modal">
          <div
            v-if="showQuickView && selectedProduct"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
            @click.self="closeQuickView"
          >
            <div class="relative bg-white dark:bg-gray-800 rounded-3xl shadow-2xl max-w-5xl w-full max-h-[90vh] overflow-y-auto">
              <!-- Close Button -->
              <button
                @click="closeQuickView"
                class="absolute top-4 right-4 z-10 w-10 h-10 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 rounded-full flex items-center justify-center transition-colors"
              >
                <X class="w-5 h-5 text-gray-600 dark:text-gray-300" />
              </button>

              <!-- Modal Content -->
              <div class="grid grid-cols-1 md:grid-cols-2 gap-8 p-8">
                <!-- Product Image -->
                <div class="relative">
                  <div class="aspect-square rounded-2xl overflow-hidden bg-gray-50 dark:bg-gray-700">
                    <img
                      :src="getProductImage(selectedProduct)"
                      :alt="selectedProduct.name"
                      class="w-full h-full object-cover"
                    />
                  </div>
                  
                  <!-- Badges -->
                  <div class="absolute top-4 left-4 flex flex-col gap-2">
                    <span
                      v-if="selectedProduct.sale_price"
                      class="px-4 py-2 bg-gradient-to-r from-red-500 to-pink-500 text-white text-sm font-bold rounded-full shadow-lg"
                    >
                      SALE
                    </span>
                    <span
                      v-if="selectedProduct.is_promoted"
                      class="px-4 py-2 bg-gradient-to-r from-yellow-400 to-orange-400 text-white text-sm font-bold rounded-full shadow-lg"
                    >
                      HOT DEAL
                    </span>
                  </div>
                </div>

                <!-- Product Details -->
                <div class="flex flex-col">
                  <h2 class="text-3xl font-bold text-gray-900 dark:text-white mb-4">
                    {{ selectedProduct.name }}
                  </h2>

                  <!-- Rating -->
                  <div class="flex items-center gap-3 mb-6">
                    <div class="flex">
                      <Star
                        v-for="i in 5"
                        :key="i"
                        :class="[
                          'w-5 h-5',
                          i <= Math.round(selectedProduct.average_rating || 4.5)
                            ? 'text-yellow-400 fill-yellow-400'
                            : 'text-gray-300 fill-gray-300'
                        ]"
                      />
                    </div>
                    <span class="text-sm text-gray-600 dark:text-gray-400">
                      {{ selectedProduct.average_rating?.toFixed(1) || '4.5' }} ({{ selectedProduct.total_reviews || 0 }} reviews)
                    </span>
                  </div>

                  <!-- Price -->
                  <div class="mb-6">
                    <div class="flex items-baseline gap-3 mb-2">
                      <span class="text-4xl font-bold" :style="{ color: accentColor }">
                        {{ formatCurrency(selectedProduct.sale_price || selectedProduct.price) }}
                      </span>
                      <span
                        v-if="selectedProduct.sale_price"
                        class="text-xl text-gray-400 dark:text-gray-500 line-through"
                      >
                        {{ formatCurrency(selectedProduct.price) }}
                      </span>
                    </div>
                    <span
                      v-if="selectedProduct.sale_price"
                      class="inline-block px-3 py-1 bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 text-sm font-semibold rounded-full"
                    >
                      Save {{ Math.round(((selectedProduct.price - selectedProduct.sale_price) / selectedProduct.price) * 100) }}%
                    </span>
                  </div>

                  <!-- Description -->
                  <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-3">Description</h3>
                    <p class="text-gray-600 dark:text-gray-400 leading-relaxed">
                      {{ selectedProduct.description || 'High-quality product with excellent features and durability. Perfect for your needs.' }}
                    </p>
                  </div>

                  <!-- Stock Status -->
                  <div class="mb-6">
                    <div
                      :class="[
                        'inline-flex items-center gap-2 px-4 py-2 rounded-full font-medium',
                        getStockStatus(selectedProduct) === 'in_stock'
                          ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400'
                          : 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400'
                      ]"
                    >
                      <span class="w-2 h-2 rounded-full" :class="getStockStatus(selectedProduct) === 'in_stock' ? 'bg-green-500' : 'bg-red-500'"></span>
                      {{ getStockStatus(selectedProduct) === 'in_stock' ? 'In Stock' : 'Out of Stock' }}
                    </div>
                  </div>

                  <!-- Action Buttons -->
                  <div class="flex gap-4 mt-auto">
                    <button
                      @click="addToCart(selectedProduct)"
                      :disabled="getStockStatus(selectedProduct) === 'out_of_stock' || isAddingToCart"
                      class="flex-1 px-8 py-4 bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white font-bold rounded-xl shadow-lg hover:shadow-xl transform hover:scale-105 transition-all disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none flex items-center justify-center gap-2"
                    >
                      <ShoppingCart class="w-5 h-5" />
                      {{ isAddingToCart ? 'Adding...' : 'Add to Cart' }}
                    </button>
                    <button
                      class="px-6 py-4 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 font-semibold rounded-xl transition-colors flex items-center justify-center"
                      title="Add to Wishlist"
                    >
                      <Heart class="w-5 h-5" />
                    </button>
                  </div>

                  <!-- View Full Details -->
                  <Link
                    :href="route('product.show', selectedProduct.slug)"
                    class="mt-4 text-center text-sm font-medium text-orange-600 dark:text-orange-400 hover:text-orange-700 dark:hover:text-orange-300 transition-colors"
                  >
                    View Full Details →
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </Transition>
      </Teleport>

      <!-- Vendor Information Section - Only for Default Theme -->
      <section v-if="vendor.store_design !== 'eco_fresh' && vendor.store_design !== 'featured_hero'" class="container mx-auto px-4 py-8 max-w-7xl bg-gray-50 dark:bg-gray-800 rounded-2xl my-6 border border-gray-200 dark:border-gray-700">
        <div class="max-w-5xl mx-auto">
          <div class="text-center mb-10">
            <h2 class="text-4xl font-bold mb-4 text-gray-900 dark:text-white">About {{ vendor.store_name }}</h2>
            <p class="text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">
              {{ vendor.store_description || 'Your trusted partner for quality products' }}
            </p>
          </div>
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 shadow-lg border-2 border-orange-100 dark:border-gray-700 hover:shadow-xl transition-all">
              <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-orange-500 to-red-500 flex items-center justify-center">
                  <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                  </svg>
                </div>
                <h3 class="text-xl font-bold text-gray-900 dark:text-white">Store Information</h3>
              </div>
              <div class="space-y-3 text-sm">
                <div class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700 rounded-lg">
                  <span class="text-gray-500 dark:text-gray-400 font-medium w-32">Location:</span>
                  <span class="text-gray-900 dark:text-white font-semibold">{{ location }}</span>
                </div>
                <div class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700 rounded-lg">
                  <span class="text-gray-500 dark:text-gray-400 font-medium w-32">Products:</span>
                  <span class="text-gray-900 dark:text-white font-semibold">{{ stats.total_products }}+</span>
                </div>
                <div class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700 rounded-lg">
                  <span class="text-gray-500 dark:text-gray-400 font-medium w-32">Orders:</span>
                  <span class="text-gray-900 dark:text-white font-semibold">{{ stats.total_orders }}+</span>
                </div>
                <div class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700 rounded-lg">
                  <span class="text-gray-500 dark:text-gray-400 font-medium w-32">Rating:</span>
                  <span class="text-gray-900 dark:text-white font-semibold">{{ stats.average_rating.toFixed(1) }} / 5.0</span>
                </div>
                <div v-if="vendor.is_verified" class="flex items-center gap-2 p-2 bg-green-50 dark:bg-green-900/20 rounded-lg">
                  <span class="text-gray-500 dark:text-gray-400 font-medium w-32">Status:</span>
                  <span class="text-green-600 dark:text-green-400 font-semibold flex items-center gap-1">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    Verified Store
                  </span>
                </div>
              </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 shadow-lg border-2 border-orange-100 dark:border-gray-700 hover:shadow-xl transition-all">
              <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-green-500 to-emerald-500 flex items-center justify-center">
                  <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                  </svg>
                </div>
                <h3 class="text-xl font-bold text-gray-900 dark:text-white">Why Shop With Us</h3>
              </div>
              <ul class="space-y-3">
                <li class="flex items-center gap-3 p-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                  <span class="w-6 h-6 rounded-full bg-green-100 dark:bg-green-900 flex items-center justify-center text-green-600 dark:text-green-400 flex-shrink-0">✓</span>
                  <span class="text-gray-700 dark:text-gray-300 text-sm">Quality products guaranteed</span>
                </li>
                <li class="flex items-center gap-3 p-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                  <span class="w-6 h-6 rounded-full bg-green-100 dark:bg-green-900 flex items-center justify-center text-green-600 dark:text-green-400 flex-shrink-0">✓</span>
                  <span class="text-gray-700 dark:text-gray-300 text-sm">Fast and reliable delivery</span>
                </li>
                <li class="flex items-center gap-3 p-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                  <span class="w-6 h-6 rounded-full bg-green-100 dark:bg-green-900 flex items-center justify-center text-green-600 dark:text-green-400 flex-shrink-0">✓</span>
                  <span class="text-gray-700 dark:text-gray-300 text-sm">Excellent customer service</span>
                </li>
                <li class="flex items-center gap-3 p-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                  <span class="w-6 h-6 rounded-full bg-green-100 dark:bg-green-900 flex items-center justify-center text-green-600 dark:text-green-400 flex-shrink-0">✓</span>
                  <span class="text-gray-700 dark:text-gray-300 text-sm">Secure payment options</span>
                </li>
                <li class="flex items-center gap-3 p-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                  <span class="w-6 h-6 rounded-full bg-green-100 dark:bg-green-900 flex items-center justify-center text-green-600 dark:text-green-400 flex-shrink-0">✓</span>
                  <span class="text-gray-700 dark:text-gray-300 text-sm">Easy returns and refunds</span>
                </li>
              </ul>
            </div>
          </div>
        </div>
      </section>

      <!-- FAQ Section - Only for Default Theme -->
      <section v-if="vendor.store_design !== 'eco_fresh' && vendor.store_design !== 'featured_hero'" class="container mx-auto px-4 py-8 max-w-7xl bg-white dark:bg-gray-900">
        <h2 class="text-3xl font-bold mb-8 text-gray-900 dark:text-white text-center">Frequently Asked Questions</h2>
        <div class="max-w-3xl mx-auto space-y-4">
          <details class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 hover:shadow-lg transition-shadow">
            <summary class="font-semibold text-gray-900 dark:text-white cursor-pointer flex items-center justify-between">
              <span>What are your delivery options?</span>
              <span class="text-gray-400">+</span>
            </summary>
            <p class="mt-4 text-gray-600 dark:text-gray-400">
              We offer standard delivery (3-5 business days) and express delivery (1-2 business days) to locations across {{ location }}. 
              Delivery fees vary based on location and order size. Free delivery is available for orders above ₦50,000.
            </p>
          </details>
          
          <details class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 hover:shadow-lg transition-shadow">
            <summary class="font-semibold text-gray-900 dark:text-white cursor-pointer flex items-center justify-between">
              <span>What payment methods do you accept?</span>
              <span class="text-gray-400">+</span>
            </summary>
            <p class="mt-4 text-gray-600 dark:text-gray-400">
              We accept all major payment methods including bank transfers, debit/credit cards, and mobile money. 
              All payments are processed securely through our encrypted payment gateway.
            </p>
          </details>
          
          <details class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 hover:shadow-lg transition-shadow">
            <summary class="font-semibold text-gray-900 dark:text-white cursor-pointer flex items-center justify-between">
              <span>What is your return policy?</span>
              <span class="text-gray-400">+</span>
            </summary>
            <p class="mt-4 text-gray-600 dark:text-gray-400">
              We offer a 7-day return policy for unused items in original packaging. Items must be in the same condition as received. 
              Refunds will be processed within 5-7 business days after we receive and inspect the returned item.
            </p>
          </details>
          
          <details class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 hover:shadow-lg transition-shadow">
            <summary class="font-semibold text-gray-900 dark:text-white cursor-pointer flex items-center justify-between">
              <span>How can I track my order?</span>
              <span class="text-gray-400">+</span>
            </summary>
            <p class="mt-4 text-gray-600 dark:text-gray-400">
              Once your order is shipped, you'll receive a tracking number via email and SMS. 
              You can use this tracking number on our website or the courier's website to track your package in real-time.
            </p>
          </details>
          
          <details class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 hover:shadow-lg transition-shadow">
            <summary class="font-semibold text-gray-900 dark:text-white cursor-pointer flex items-center justify-between">
              <span>Do you offer customer support?</span>
              <span class="text-gray-400">+</span>
            </summary>
            <p class="mt-4 text-gray-600 dark:text-gray-400">
              Yes! Our customer support team is available Monday to Friday, 9 AM to 6 PM. 
              You can reach us via email, phone, or live chat on our website. We're here to help with any questions or concerns.
            </p>
          </details>
        </div>
      </section>

      <!-- Testimonials/Reviews Section - Only for Default Theme -->
      <section v-if="vendor.store_design !== 'eco_fresh' && vendor.store_design !== 'featured_hero' && reviews && reviews.length > 0" class="container mx-auto px-4 py-8 max-w-7xl bg-white dark:bg-gray-900">
        <h2 class="text-3xl font-bold mb-8 text-gray-900 dark:text-white text-center">Customer Reviews</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <div 
            v-for="review in reviews.slice(0, 6)" 
            :key="review.id"
            class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 p-6 hover:shadow-xl transition-all"
          >
            <div class="flex items-center gap-2 mb-3">
              <div class="flex">
                <span 
                  v-for="i in 5" 
                  :key="i"
                  class="text-lg"
                  :class="i <= review.rating ? 'text-yellow-400' : 'text-gray-300'"
                >
                  ★
                </span>
              </div>
              <span v-if="review.is_verified_purchase" class="text-xs px-2 py-1 rounded-full bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200">
                Verified Purchase
              </span>
            </div>
            <h3 v-if="review.title" class="font-semibold text-gray-900 dark:text-white mb-2">
              {{ review.title }}
            </h3>
            <p class="text-gray-600 dark:text-gray-400 text-sm mb-3 line-clamp-3">
              {{ review.comment }}
            </p>
            <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
              <span>{{ review.buyer_name }}</span>
              <span>{{ review.created_at }}</span>
            </div>
            <p v-if="review.product_name" class="text-xs text-gray-400 dark:text-gray-500 mt-2">
              Product: {{ review.product_name }}
            </p>
          </div>
        </div>
      </section>

      <!-- Footer - Only for Default Theme -->
      <footer v-if="vendor.store_design !== 'eco_fresh' && vendor.store_design !== 'featured_hero'" class="vendor-footer mt-6 py-8 border-t border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
        <div class="container mx-auto px-4 max-w-7xl">
          <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-8">
            <div>
              <h3 class="font-bold text-lg mb-4 text-gray-900 dark:text-white">{{ vendor.store_name }}</h3>
              <p class="text-gray-600 dark:text-gray-400 text-sm">
                {{ vendor.store_description || 'Quality products for your everyday needs.' }}
              </p>
            </div>
            <div>
              <h3 class="font-bold text-lg mb-4 text-gray-900 dark:text-white">Quick Links</h3>
              <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">
                <li><Link :href="route('home')" class="hover:underline">Home</Link></li>
                <li><Link :href="route('products.index')" class="hover:underline">All Products</Link></li>
                <li><Link :href="`#featured`" class="hover:underline">Featured Products</Link></li>
              </ul>
            </div>
            <div>
              <h3 class="font-bold text-lg mb-4 text-gray-900 dark:text-white">Contact</h3>
              <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">
                <li>Location: {{ location }}</li>
                <li>Products: {{ stats.total_products }}+</li>
                <li>Rating: {{ stats.average_rating.toFixed(1) }} / 5.0</li>
              </ul>
            </div>
          </div>
          <div class="text-center text-gray-600 dark:text-gray-400 text-sm border-t border-gray-200 dark:border-gray-700 pt-8">
            <p>&copy; {{ new Date().getFullYear() }} {{ vendor.store_name }}. All rights reserved.</p>
          </div>
        </div>
      </footer>
  </div>
</template>

<style scoped>
.vendor-storefront {
  min-height: 100vh;
  background-color: #ffffff;
}

.dark .vendor-storefront {
  background-color: #111827;
}

.vendor-brand-header {
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
}

.vendor-banner-slider {
  position: relative;
}

/* Banner Slider Animations */
@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateX(20px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

.vendor-banner-slider > div[style*="opacity-100"] {
  animation: slideIn 1s ease-out;
}

/* Responsive adjustments */
@media (max-width: 640px) {
  .vendor-banner-slider {
    height: 300px;
  }
  
  .vendor-banner-slider h1 {
    font-size: 2rem;
  }
  
  .vendor-banner-slider p {
    font-size: 1rem;
  }
}

/* Smooth scrolling */
html {
  scroll-behavior: smooth;
}

/* Modal transitions */
.modal-enter-active,
.modal-leave-active {
  transition: opacity 0.3s ease;
}

.modal-enter-from,
.modal-leave-to {
  opacity: 0;
}

.modal-enter-active > div,
.modal-leave-active > div {
  transition: transform 0.3s ease;
}

.modal-enter-from > div,
.modal-leave-to > div {
  transform: scale(0.9);
}

/* Toast animation */
@keyframes fade-in {
  from {
    opacity: 0;
    transform: translateY(-20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.animate-fade-in {
  animation: fade-in 0.3s ease-out;
}

/* Product card hover effects */
.vendor-products .group:hover {
  transform: translateY(-4px);
}

/* Wishlist button animation */
@keyframes heart-beat {
  0%, 100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.1);
  }
}

.vendor-products .group:hover button[title="Add to Wishlist"]:hover {
  animation: heart-beat 0.5s ease-in-out;
}
</style>
