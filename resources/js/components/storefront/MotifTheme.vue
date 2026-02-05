<script setup>
import { computed, ref, onMounted, onBeforeUnmount } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import {
  Search,
  ShoppingCart,
  Eye,
  Star,
  Menu,
  X,
  ChevronLeft,
  ChevronRight,
  Clock,
  Shield,
  Headphones,
  Truck,
} from 'lucide-vue-next'
import StorefrontBottomNav from '@/components/storefront/StorefrontBottomNav.vue'
import StorefrontPagination from '@/components/storefront/StorefrontPagination.vue'
import CustomizerBannerRenderer from '@/components/banner/CustomizerBannerRenderer.vue'

const productUrl = (slug) => `/products/${slug}`
const page = usePage()

const props = defineProps({
  products: { type: Array, required: true },
  accentColor: { type: String, default: '#EC4899' },
  sections: { type: Object, default: () => ({}) },
  vendor: { type: Object, required: true },
  motifHeroBanner: { type: Object, default: null },
  storefrontCategories: { type: Array, default: () => [] },
  sidebarCategories: { type: Array, default: () => [] },
  cartCount: { type: Number, default: 0 },
  cartUrl: { type: String, default: '/guest/cart' },
  stats: {
    type: Object,
    default: () => ({
      average_rating: 0,
      total_reviews: 0,
      total_products: 0,
      total_orders: 0,
    }),
  },
})

const emit = defineEmits(['quick-view', 'add-to-cart'])

// ——— URLs & auth ———
const storefrontUrl = computed(() =>
  props.vendor?.store_slug ? `/store/${props.vendor.store_slug}` : '/'
)
const logoSrc = computed(() => {
  if (props.vendor.store_logo) {
    return props.vendor.store_logo.startsWith('http') || props.vendor.store_logo.startsWith('/')
      ? props.vendor.store_logo
      : `/storage/${props.vendor.store_logo}`
  }
  return '/images/logo2.png'
})
const isAuthenticated = computed(() => {
  const auth = page.props?.auth
  return !!(auth?.buyer || auth?.vendor || auth?.admin || auth?.logistics)
})
const accountUrl = computed(() => {
  const auth = page.props?.auth
  const admin = page.props?.admin
  if (admin?.user) return '/admin/dashboard'
  if (auth?.vendor) return '/vendor/dashboard'
  if (auth?.buyer) return '/buyer/dashboard'
  if (auth?.logistics) return '/logistics/dashboard'
  return `/buyer/login?redirect=${encodeURIComponent(window.location.origin + storefrontUrl.value)}`
})
const loginUrl = computed(() => {
  const redirect = encodeURIComponent(window.location.origin + window.location.pathname)
  return `/buyer/login?redirect=${redirect}`
})
const favoriteCount = computed(() => page.props?.favoriteCount ?? 0)

// ——— Helpers ———
const formatCurrency = (amount) =>
  new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(amount || 0)
const getProductImage = (p) => {
  if (p?.images && Array.isArray(p.images) && p.images.length) {
    const first = p.images[0]
    if (typeof first === 'string')
      return first.startsWith('http') || first.startsWith('/') ? first : `/storage/${first}`
  }
  return 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=800&h=800&fit=crop'
}
const getStockStatus = (p) => ((p?.stock_quantity ?? 0) > 0 ? 'in_stock' : 'out_of_stock')

// ——— Hero slider (simple, reliable implementation) ———
const HERO_HEIGHT_MOBILE = 200
const HERO_HEIGHT_DESKTOP = 420

const defaultSlides = [
  { image: 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=1200&h=500&fit=crop', title: 'Welcome', subtitle: 'Shop the latest', link: '#products', btn: 'Explore' },
  { image: 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=1200&h=500&fit=crop', title: 'New Collection', subtitle: 'Now available', link: '#products', btn: 'Shop Now' },
  { image: 'https://images.unsplash.com/photo-1472851294608-062f824d29cc?w=1200&h=500&fit=crop', title: 'Summer Sale', subtitle: 'Up to 70% off', link: '#products', btn: 'View Deals' },
]

// When motif_hero_banner is active (customizer), use it instead of image slides
const useCustomizerHero = computed(() => {
  const b = props.motifHeroBanner
  if (!b || !b.banner_config) return false
  const cfg = b.banner_config
  return (cfg.textElements?.length > 0) || (cfg.buttons?.length > 0) || cfg.background_image || cfg.background_color
})

const customizerConfig = computed(() => {
  const b = props.motifHeroBanner
  return b?.banner_config || b?.settings?.banner_config || {}
})

const heroSlides = computed(() => {
  const raw = props.sections?.hero_slides || props.vendor?.theme_settings?.hero_slides || []
  if (!Array.isArray(raw) || raw.length === 0) return defaultSlides
  return raw.map((s) => {
    const img = (s.image && (String(s.image).startsWith('http') || String(s.image).startsWith('/'))) ? s.image : (s.image ? `/storage/${s.image}` : defaultSlides[0].image)
    const imgMobile = (s.image_mobile && (String(s.image_mobile).startsWith('http') || String(s.image_mobile).startsWith('/'))) ? s.image_mobile : (s.image_mobile ? `/storage/${s.image_mobile}` : null)
    return {
      image: img,
      image_mobile: imgMobile || img,
      title: s.title_line1 || s.title || 'Welcome',
      subtitle: s.title_line2 || s.discount || s.subtitle || '',
      link: s.link || '#products',
      btn: s.button_text || 'Explore',
    }
  })
})

const heroIndex = ref(0)
let heroTimer = null

const showHeroSlide = (idx) => {
  if (idx >= 0 && idx < heroSlides.value.length) heroIndex.value = idx
}

const heroPrev = () => {
  heroIndex.value = heroIndex.value <= 0 ? heroSlides.value.length - 1 : heroIndex.value - 1
}

const heroNext = () => {
  heroIndex.value = (heroIndex.value + 1) % heroSlides.value.length
}

const startHeroTimer = () => {
  if (heroTimer) clearInterval(heroTimer)
  if (heroSlides.value.length <= 1) return
  heroTimer = setInterval(() => {
    heroIndex.value = (heroIndex.value + 1) % heroSlides.value.length
  }, 5000)
}

onMounted(() => {
  startHeroTimer()
  customSections.value.forEach((section, index) => {
    if (getSectionDisplayType(section) === 'slider' && section.products?.length) {
      initSectionSlider(index, section.products)
    }
  })
})

onBeforeUnmount(() => {
  if (heroTimer) {
    clearInterval(heroTimer)
    heroTimer = null
  }
})

// ——— Hot deals ———
const hotDeals = computed(() => {
  const raw = props.sections?.hot_deals || []
  const deals = Array.isArray(raw) ? raw : []
  return deals
    .filter((d) => d.product_slug)
    .slice(0, 10)
    .map((d) => ({
      ...d,
      image: d.product_image || d.image || 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=400&h=300&fit=crop',
      title: d.title || d.product_name || 'Hot Deal',
      button_text: d.button_text || 'Shop Now',
      bg_color: d.bg_color || '#EF4444',
    }))
})

// ——— Search ———
const searchQuery = ref('')
const searchSuggestions = ref([])
const showSuggestions = ref(false)
const isSearching = ref(false)
let searchDebounce = null
const handleSearchInput = () => {
  showSuggestions.value = false
  if (searchQuery.value.length < 2) {
    searchSuggestions.value = []
    return
  }
  if (searchDebounce) clearTimeout(searchDebounce)
  searchDebounce = setTimeout(async () => {
    isSearching.value = true
    try {
      const res = await fetch(
        `/store/${props.vendor.store_slug}/autocomplete?q=${encodeURIComponent(searchQuery.value)}`
      )
      if (res.ok) {
        const data = await res.json()
        searchSuggestions.value = data || []
        showSuggestions.value = (data && data.length) > 0
      }
    } catch (_) {}
    finally {
      isSearching.value = false
    }
  }, 300)
}
const handleSearchSubmit = () => {
  if (searchQuery.value.trim())
    router.get(`/store/${props.vendor.store_slug}`, { search: searchQuery.value.trim() }, { preserveState: true })
}
const handleSearchBlur = () => {
  setTimeout(() => (showSuggestions.value = false), 200)
}

// ——— Mobile menu & categories ———
const mobileMenuOpen = ref(false)
const categoriesMenuOpen = ref(false)
const getCategoryLink = (cat) => {
  if (cat.link) return cat.link
  if (cat.slug && props.vendor.store_slug) return `/store/${props.vendor.store_slug}/category/${cat.slug}`
  return '/products'
}
const headerCategories = computed(() => {
  const categories = props.sidebarCategories?.length ? props.sidebarCategories : []
  if (!Array.isArray(categories) || !categories.length) return []
  return categories
    .filter((cat) => cat.id === 'all-products' || cat.section_id)
    .map((cat) => ({ ...cat, link: getCategoryLink(cat) }))
})

// ——— Custom sections & products ———
const customSections = computed(() => {
  const list = props.sections?.custom_sections || []
  return list
    .filter((s) => s.active !== false && s.products && s.products.length > 0)
    .map((s) => ({
      ...s,
      card_style: (s?.card_style || 'classic').toLowerCase(),
    }))
})
const sidebarProducts = computed(() => props.products.slice(0, 2))
const themeBackground = computed(() => props.vendor?.theme_settings?.colors?.background || '#FFFFFF')
const headerBackground = computed(() => props.vendor?.theme_settings?.header?.background || '#FFFFFF')
const headerBackgroundImage = computed(() => {
  const u = props.vendor?.theme_settings?.header?.background_image
  return u && typeof u === 'string' ? u : null
})
const headerStyle = computed(() => {
  const style = { backgroundColor: headerBackground.value }
  if (headerBackgroundImage.value) {
    style.backgroundImage = `url(${headerBackgroundImage.value})`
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
  return 0.299 * r + 0.587 * g + 0.114 * b < 0.5
})

const productsPerPage = computed(() =>
  Math.max(4, Math.min(48, Number(props.sections?.products_per_page) || 12))
)
const currentPage = ref(1)
const paginatedProducts = computed(() => {
  const from = (currentPage.value - 1) * productsPerPage.value
  return props.products.slice(from, from + productsPerPage.value)
})
const lastPage = computed(() => Math.max(1, Math.ceil(props.products.length / productsPerPage.value)))
const onPageChange = (p) => {
  currentPage.value = p
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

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
      itemsPerView: 4, // Default items per view for slider
    }
  }
}

const getSectionGridClass = (displayType) => {
  switch (displayType) {
    case '2-column':
      return 'grid grid-cols-1 sm:grid-cols-2 gap-5 md:gap-6'
    case '3-column':
      return 'grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-5 md:gap-6'
    case 'slider':
      return 'relative'
    default:
      return 'grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-5 md:gap-6'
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
</script>

<template>
  <div class="motif-theme bg-white min-h-screen relative" :style="{ backgroundColor: themeBackground }">
    <!-- Decorative background -->
    <div class="fixed inset-0 pointer-events-none z-0">
      <div class="absolute top-20 left-10 w-32 h-32 bg-pink-200/30 rounded-full blur-2xl"></div>
      <div class="absolute top-10 right-20 w-40 h-40 bg-cyan-200/30 rounded-full blur-2xl"></div>
      <div class="absolute bottom-20 left-16 w-36 h-36 bg-cyan-200/30 rounded-full blur-2xl"></div>
    </div>

    <!-- Top bar -->
    <div class="relative z-10 border-b border-gray-200/50 py-2" :style="headerStyle">
      <div class="container mx-auto px-4 max-w-7xl">
        <div
          class="flex items-center justify-end gap-6 text-xs md:text-sm"
          :class="isHeaderDark ? 'text-gray-200' : 'text-gray-500'"
        >
          <Link href="/buyer/favorites" class="hover:opacity-80">WISHLIST</Link>
          <Link :href="cartUrl" class="hover:opacity-80">MY CART</Link>
          <Link v-if="!isAuthenticated" :href="loginUrl" class="hover:opacity-80">LOGIN</Link>
          <Link v-else :href="accountUrl" class="hover:opacity-80">ACCOUNT</Link>
        </div>
      </div>
    </div>

    <!-- Header -->
    <header class="relative z-50 border-b-2 border-gray-200/50 sticky top-0 shadow-md" :style="headerStyle">
      <div class="container mx-auto px-4 max-w-7xl">
        <div class="flex items-center justify-between gap-4 py-3">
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
          <div class="flex-1 max-w-2xl mx-4 relative hidden md:block">
            <div class="relative">
              <Search class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" />
              <input
                v-model="searchQuery"
                type="text"
                placeholder="Search products..."
                class="w-full pl-12 pr-14 py-2.5 rounded-lg border-2 border-gray-200 bg-gray-50 text-gray-900 focus:outline-none focus:ring-2 focus:ring-pink-400 text-sm"
                @input="handleSearchInput"
                @blur="handleSearchBlur"
                @keydown.enter="handleSearchSubmit"
              />
              <button
                type="button"
                class="absolute right-2 top-1/2 -translate-y-1/2 px-4 py-1.5 bg-gradient-to-r from-blue-400 to-blue-500 hover:from-blue-500 hover:to-blue-600 rounded-lg text-white text-xs font-semibold"
                @click="handleSearchSubmit"
              >
                <Search class="w-4 h-4 mr-1" />
                Search
              </button>
            </div>
            <div
              v-if="showSuggestions && searchSuggestions.length"
              class="absolute top-full left-0 right-0 mt-2 bg-white rounded-xl shadow-2xl border-2 border-gray-200 z-[60] max-h-96 overflow-y-auto"
            >
              <div
                v-for="s in searchSuggestions"
                :key="s.id"
                class="flex items-center gap-3 p-3 hover:bg-pink-50 border-b border-gray-100 last:border-b-0"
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
                  class="p-2 rounded-lg text-white hover:scale-110"
                  :style="{ backgroundColor: accentColor }"
                  @click.stop="emit('add-to-cart', s); showSuggestions = false"
                >
                  <ShoppingCart class="w-4 h-4" />
                </button>
              </div>
            </div>
          </div>
          <div class="flex items-center gap-3">
            <Link :href="cartUrl" class="relative flex items-center justify-center w-11 h-11 rounded-full bg-gradient-to-br from-cyan-300 to-cyan-400 shadow-md">
              <ShoppingCart class="w-5 h-5 text-cyan-800" />
              <span
                v-if="cartCount > 0"
                class="absolute -top-1 -right-1 min-w-[20px] h-[20px] px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center border-2 border-white"
              >
                {{ cartCount > 99 ? '99+' : cartCount }}
              </span>
            </Link>
            <button class="md:hidden p-2 rounded-lg hover:bg-gray-100" @click="mobileMenuOpen = !mobileMenuOpen">
              <Menu v-if="!mobileMenuOpen" class="w-6 h-6" :class="isHeaderDark ? 'text-white' : 'text-gray-700'" />
              <X v-else class="w-6 h-6" :class="isHeaderDark ? 'text-white' : 'text-gray-700'" />
            </button>
          </div>
        </div>
        <div class="md:hidden pb-3">
          <div class="relative">
            <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" />
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Search products..."
              class="w-full pl-10 pr-12 py-2.5 rounded-lg border-2 border-gray-200 bg-gray-50 text-gray-900 focus:ring-2 focus:ring-pink-400 text-sm"
              @input="handleSearchInput"
              @blur="handleSearchBlur"
              @keydown.enter="handleSearchSubmit"
            />
            <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 px-3 py-1 rounded-lg text-white text-xs font-semibold" :style="{ backgroundColor: accentColor }" @click="handleSearchSubmit">
              Search
            </button>
          </div>
        </div>
        <nav class="hidden md:flex items-center gap-4 pb-3 border-t border-gray-100 pt-3">
          <div class="relative z-[60]">
            <button
              @click="categoriesMenuOpen = !categoriesMenuOpen"
              class="flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-pink-500 to-pink-600 text-white rounded-lg font-semibold uppercase text-xs"
            >
              <Menu class="w-4 h-4" />
              CATEGORIES
            </button>
            <div v-if="categoriesMenuOpen" class="absolute top-full left-0 mt-2 w-72 bg-white rounded-lg shadow-2xl border-2 border-gray-200 z-[70] py-2 max-h-96 overflow-y-auto" @click.stop>
              <Link v-for="cat in headerCategories" :key="cat.id" :href="cat.link" class="block px-4 py-2.5 text-sm text-gray-700 hover:bg-pink-50 hover:text-pink-600" @click="categoriesMenuOpen = false">
                {{ cat.name }}
              </Link>
            </div>
          </div>
          <div class="flex-1 flex items-center gap-3 overflow-x-auto scrollbar-hide pb-1">
            <Link v-for="cat in headerCategories" :key="cat.id" :href="cat.link" class="text-gray-700 hover:text-pink-600 font-semibold uppercase text-xs whitespace-nowrap flex-shrink-0">
              {{ cat.name }}
            </Link>
          </div>
        </nav>
      </div>
    </header>

    <!-- Hero Slider -->
    <section class="motif-hero relative z-10 overflow-hidden">
      <div class="motif-hero-inner relative w-full h-full">
        <!-- Customizer banner (when activated) -->
        <div
          v-if="useCustomizerHero"
          class="absolute inset-0 w-full h-full z-10"
        >
          <CustomizerBannerRenderer
            :config="customizerConfig"
            :is-mobile="false"
            class="motif-hero-customizer-desktop hidden md:block"
          />
          <CustomizerBannerRenderer
            :config="customizerConfig"
            :is-mobile="true"
            class="motif-hero-customizer-mobile md:hidden"
          />
        </div>
        <!-- Image slider (uploaded slides or MOTIF_HERO image banners) -->
        <template v-else v-for="(slide, idx) in heroSlides" :key="'hero-' + idx">
          <div
            :class="[
              'motif-hero-slide absolute inset-0 w-full h-full transition-opacity duration-500',
              idx === heroIndex ? 'opacity-100 z-10' : 'opacity-0 z-0 pointer-events-none'
            ]"
          >
            <picture>
              <source media="(max-width: 767px)" :srcset="slide.image_mobile" />
              <img :src="slide.image" :alt="slide.title" class="w-full h-full object-cover" />
            </picture>
            <div class="absolute inset-0 bg-gradient-to-r from-black/50 to-transparent" />
            <div class="absolute inset-0 flex items-center">
              <div class="container mx-auto px-4 md:px-8 max-w-7xl">
                <div class="max-w-xl text-white">
                  <h1 class="text-2xl md:text-4xl lg:text-5xl font-bold mb-2 drop-shadow-lg">{{ slide.title }}</h1>
                  <p v-if="slide.subtitle" class="text-lg md:text-2xl font-semibold mb-4 drop-shadow-lg">{{ slide.subtitle }}</p>
                  <Link :href="slide.link" class="inline-block px-6 py-3 bg-white text-gray-900 rounded-lg font-bold hover:bg-gray-100 shadow-xl transition">
                    {{ slide.btn }}
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </template>
        <button v-if="!useCustomizerHero && heroSlides.length > 1" @click="heroPrev" class="absolute left-2 md:left-4 top-1/2 -translate-y-1/2 z-20 w-10 h-10 md:w-12 md:h-12 flex items-center justify-center rounded-full bg-white/90 hover:bg-white text-gray-900 shadow-lg">
          <ChevronLeft class="w-5 h-5 md:w-6 md:h-6" />
        </button>
        <button v-if="!useCustomizerHero && heroSlides.length > 1" @click="heroNext" class="absolute right-2 md:right-4 top-1/2 -translate-y-1/2 z-20 w-10 h-10 md:w-12 md:h-12 flex items-center justify-center rounded-full bg-white/90 hover:bg-white text-gray-900 shadow-lg">
          <ChevronRight class="w-5 h-5 md:w-6 md:h-6" />
        </button>
        <div v-if="!useCustomizerHero && heroSlides.length > 1" class="absolute bottom-4 left-1/2 -translate-x-1/2 z-20 flex gap-2">
          <button
            v-for="(_, idx) in heroSlides"
            :key="idx"
            @click="showHeroSlide(idx)"
            :class="['h-2 rounded-full transition-all', idx === heroIndex ? 'w-8 bg-white' : 'w-2 bg-white/60 hover:bg-white/80']"
          />
        </div>
      </div>
    </section>

    <!-- Hot Deals -->
    <section v-if="hotDeals.length > 0" class="relative z-10 py-8" :style="{ backgroundColor: themeBackground }">
      <div class="container mx-auto px-4 max-w-7xl">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
          <Link
            v-for="(deal, index) in hotDeals"
            :key="'deal-' + index"
            :href="productUrl(deal.product_slug)"
            class="relative rounded-lg overflow-hidden shadow-lg hover:shadow-xl block group"
            :style="{ backgroundColor: deal.bg_color || '#EF4444' }"
          >
            <div class="relative h-52 md:h-56">
              <img :src="deal.image" :alt="deal.title" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" />
              <div class="absolute inset-0 bg-black/30"></div>
              <div class="absolute top-3 left-3">
                <span class="px-3 py-1 bg-red-600 text-white text-xs font-bold rounded">HOT DEALS</span>
              </div>
              <div class="absolute bottom-4 left-4 right-4 text-white">
                <h3 class="text-lg md:text-xl font-bold mb-2 line-clamp-2">{{ deal.title }}</h3>
                <span class="inline-block px-6 py-2 bg-white text-gray-900 rounded-lg font-semibold hover:bg-gray-100">{{ deal.button_text || 'Shop Now' }}</span>
              </div>
            </div>
          </Link>
        </div>
      </div>
    </section>

    <!-- Main content -->
    <div class="relative z-10 container mx-auto px-4 max-w-7xl py-8">
      <div class="flex flex-col lg:flex-row gap-8">
        <main class="flex-1 min-w-0">
          <template v-for="(section, sectionIndex) in customSections" :key="section.id || sectionIndex">
            <section :id="`section-${sectionIndex}`" class="mb-12">
              <div class="flex items-center justify-between mb-6">
                <div>
                  <h2 class="text-2xl md:text-3xl font-bold text-gray-900">{{ section.title }}</h2>
                  <p v-if="section.subtitle" class="text-gray-600 text-sm mt-1">{{ section.subtitle }}</p>
                </div>
                <Link v-if="section.slug" :href="`${storefrontUrl}/category/${section.slug}`" class="text-sm font-semibold hover:underline" :style="{ color: accentColor }">VIEW ALL +</Link>
              </div>
              <!-- 2-Column or 3-Column Display -->
              <div v-if="section.products?.length && getSectionDisplayType(section) !== 'slider'" :class="getSectionGridClass(getSectionDisplayType(section))">
                <div v-for="product in section.products" :key="product.id">
                  <!-- Card style: classic -->
                  <div
                    v-if="getSectionCardStyle(section) === 'classic'"
                    class="group bg-white rounded-xl border-2 border-gray-200 overflow-hidden hover:border-pink-300 hover:shadow-xl"
                  >
                    <div class="relative aspect-square overflow-hidden bg-gray-100">
                      <Link :href="productUrl(product.slug)" class="block h-full">
                        <img :src="getProductImage(product)" :alt="product.name" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-300" />
                      </Link>
                      <div class="absolute top-3 right-3 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity z-10">
                        <button type="button" class="w-10 h-10 bg-white/95 rounded-full shadow-lg flex items-center justify-center text-gray-700 hover:text-pink-600" @click.stop="emit('quick-view', product)">
                          <Eye class="w-5 h-5" />
                        </button>
                        <button type="button" :disabled="getStockStatus(product) === 'out_of_stock'" class="w-10 h-10 rounded-full shadow-lg flex items-center justify-center text-white hover:opacity-90 disabled:opacity-50" :style="{ backgroundColor: accentColor }" @click.stop="emit('add-to-cart', product)">
                          <ShoppingCart class="w-5 h-5" />
                        </button>
                      </div>
                    </div>
                    <div class="p-5">
                      <Link :href="productUrl(product.slug)" class="block">
                        <h3 class="font-semibold text-gray-900 text-base mb-2 line-clamp-2 min-h-[3rem] group-hover:text-pink-600">{{ product.name }}</h3>
                      </Link>
                      <div class="flex items-baseline gap-2 mb-2">
                        <span v-if="product.sale_price" class="text-sm text-gray-400 line-through">{{ formatCurrency(product.price) }}</span>
                        <span class="text-lg font-bold" :style="{ color: accentColor }">{{ formatCurrency(product.sale_price || product.price) }}</span>
                      </div>
                      <div class="flex items-center gap-1">
                        <Star v-for="i in 5" :key="i" :class="['w-4 h-4', i <= Math.round(product.average_rating || 5) ? 'text-yellow-400 fill-yellow-400' : 'text-gray-300 fill-gray-300']" />
                      </div>
                    </div>
                  </div>

                  <!-- Card style: image with text overlay -->
                  <div
                    v-else-if="getSectionCardStyle(section) === 'overlay'"
                    class="group relative rounded-xl overflow-hidden border-2 border-gray-200 hover:border-pink-300 hover:shadow-xl bg-gray-900"
                  >
                    <Link :href="productUrl(product.slug)" class="block">
                      <div class="relative aspect-square">
                        <img :src="getProductImage(product)" :alt="product.name" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" />
                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>
                        <div class="absolute bottom-0 left-0 right-0 p-4 text-white">
                          <h3 class="font-semibold text-base line-clamp-2 mb-1">{{ product.name }}</h3>
                          <div class="flex items-center gap-2">
                            <span v-if="product.sale_price" class="text-xs text-gray-200 line-through">{{ formatCurrency(product.price) }}</span>
                            <span class="text-lg font-bold">{{ formatCurrency(product.sale_price || product.price) }}</span>
                          </div>
                        </div>
                      </div>
                    </Link>
                    <div class="absolute top-3 right-3 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity z-10">
                      <button type="button" class="w-9 h-9 bg-white/95 rounded-full shadow-lg flex items-center justify-center text-gray-700 hover:text-pink-600" @click.stop="emit('quick-view', product)">
                        <Eye class="w-4 h-4" />
                      </button>
                      <button type="button" :disabled="getStockStatus(product) === 'out_of_stock'" class="w-9 h-9 rounded-full shadow-lg flex items-center justify-center text-white hover:opacity-90 disabled:opacity-50" :style="{ backgroundColor: accentColor }" @click.stop="emit('add-to-cart', product)">
                        <ShoppingCart class="w-4 h-4" />
                      </button>
                    </div>
                  </div>

                  <!-- Card style: minimal -->
                  <div
                    v-else
                    class="group bg-white rounded-xl border border-gray-200 overflow-hidden hover:border-pink-300 hover:shadow-md"
                  >
                    <Link :href="productUrl(product.slug)" class="block">
                      <div class="relative aspect-square overflow-hidden bg-gray-100">
                        <img :src="getProductImage(product)" :alt="product.name" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" />
                      </div>
                    </Link>
                    <div class="p-4">
                      <Link :href="productUrl(product.slug)" class="block">
                        <h3 class="font-semibold text-gray-900 text-sm mb-1 line-clamp-2 min-h-[2.5rem] group-hover:text-pink-600">{{ product.name }}</h3>
                      </Link>
                      <div class="flex items-baseline gap-2 mb-2">
                        <span v-if="product.sale_price" class="text-xs text-gray-400 line-through">{{ formatCurrency(product.price) }}</span>
                        <span class="text-base font-bold" :style="{ color: accentColor }">{{ formatCurrency(product.sale_price || product.price) }}</span>
                      </div>
                      <div class="flex items-center gap-2">
                        <button type="button" class="px-3 py-1.5 rounded-full text-xs font-semibold border border-gray-200 hover:border-pink-300 hover:text-pink-600" @click.stop="emit('quick-view', product)">
                          Quick View
                        </button>
                        <button type="button" :disabled="getStockStatus(product) === 'out_of_stock'" class="px-3 py-1.5 rounded-full text-xs font-semibold text-white hover:opacity-90 disabled:opacity-50" :style="{ backgroundColor: accentColor }" @click.stop="emit('add-to-cart', product)">
                          Add to cart
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <!-- Slider Display -->
              <div v-else-if="section.products?.length && getSectionDisplayType(section) === 'slider'" class="relative">
                <div class="overflow-hidden">
                  <div 
                    class="flex transition-transform duration-500 ease-in-out gap-5 md:gap-6"
                    :style="{ transform: getSliderTransform(sectionIndex) }"
                  >
                    <div 
                      v-for="product in section.products" 
                      :key="product.id"
                      class="flex-shrink-0 w-full sm:w-1/2 md:w-1/3 lg:w-1/4"
                    >
                      <!-- Card style: classic -->
                      <div
                        v-if="getSectionCardStyle(section) === 'classic'"
                        class="group bg-white rounded-xl border-2 border-gray-200 overflow-hidden hover:border-pink-300 hover:shadow-xl"
                      >
                        <div class="relative aspect-square overflow-hidden bg-gray-100">
                          <Link :href="productUrl(product.slug)" class="block h-full">
                            <img :src="getProductImage(product)" :alt="product.name" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-300" />
                          </Link>
                          <div class="absolute top-3 right-3 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity z-10">
                            <button type="button" class="w-10 h-10 bg-white/95 rounded-full shadow-lg flex items-center justify-center text-gray-700 hover:text-pink-600" @click.stop="emit('quick-view', product)">
                              <Eye class="w-5 h-5" />
                            </button>
                            <button type="button" :disabled="getStockStatus(product) === 'out_of_stock'" class="w-10 h-10 rounded-full shadow-lg flex items-center justify-center text-white hover:opacity-90 disabled:opacity-50" :style="{ backgroundColor: accentColor }" @click.stop="emit('add-to-cart', product)">
                              <ShoppingCart class="w-5 h-5" />
                            </button>
                          </div>
                        </div>
                        <div class="p-5">
                          <Link :href="productUrl(product.slug)" class="block">
                            <h3 class="font-semibold text-gray-900 text-base mb-2 line-clamp-2 min-h-[3rem] group-hover:text-pink-600">{{ product.name }}</h3>
                          </Link>
                          <div class="flex items-baseline gap-2 mb-2">
                            <span v-if="product.sale_price" class="text-sm text-gray-400 line-through">{{ formatCurrency(product.price) }}</span>
                            <span class="text-lg font-bold" :style="{ color: accentColor }">{{ formatCurrency(product.sale_price || product.price) }}</span>
                          </div>
                          <div class="flex items-center gap-1">
                            <Star v-for="i in 5" :key="i" :class="['w-4 h-4', i <= Math.round(product.average_rating || 5) ? 'text-yellow-400 fill-yellow-400' : 'text-gray-300 fill-gray-300']" />
                          </div>
                        </div>
                      </div>

                      <!-- Card style: overlay -->
                      <div
                        v-else-if="getSectionCardStyle(section) === 'overlay'"
                        class="group relative rounded-xl overflow-hidden border-2 border-gray-200 hover:border-pink-300 hover:shadow-xl bg-gray-900"
                      >
                        <Link :href="productUrl(product.slug)" class="block">
                          <div class="relative aspect-square">
                            <img :src="getProductImage(product)" :alt="product.name" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" />
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>
                            <div class="absolute bottom-0 left-0 right-0 p-4 text-white">
                              <h3 class="font-semibold text-base line-clamp-2 mb-1">{{ product.name }}</h3>
                              <div class="flex items-center gap-2">
                                <span v-if="product.sale_price" class="text-xs text-gray-200 line-through">{{ formatCurrency(product.price) }}</span>
                                <span class="text-lg font-bold">{{ formatCurrency(product.sale_price || product.price) }}</span>
                              </div>
                            </div>
                          </div>
                        </Link>
                        <div class="absolute top-3 right-3 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity z-10">
                          <button type="button" class="w-9 h-9 bg-white/95 rounded-full shadow-lg flex items-center justify-center text-gray-700 hover:text-pink-600" @click.stop="emit('quick-view', product)">
                            <Eye class="w-4 h-4" />
                          </button>
                          <button type="button" :disabled="getStockStatus(product) === 'out_of_stock'" class="w-9 h-9 rounded-full shadow-lg flex items-center justify-center text-white hover:opacity-90 disabled:opacity-50" :style="{ backgroundColor: accentColor }" @click.stop="emit('add-to-cart', product)">
                            <ShoppingCart class="w-4 h-4" />
                          </button>
                        </div>
                      </div>

                      <!-- Card style: minimal -->
                      <div
                        v-else
                        class="group bg-white rounded-xl border border-gray-200 overflow-hidden hover:border-pink-300 hover:shadow-md"
                      >
                        <Link :href="productUrl(product.slug)" class="block">
                          <div class="relative aspect-square overflow-hidden bg-gray-100">
                            <img :src="getProductImage(product)" :alt="product.name" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" />
                          </div>
                        </Link>
                        <div class="p-4">
                          <Link :href="productUrl(product.slug)" class="block">
                            <h3 class="font-semibold text-gray-900 text-sm mb-1 line-clamp-2 min-h-[2.5rem] group-hover:text-pink-600">{{ product.name }}</h3>
                          </Link>
                          <div class="flex items-baseline gap-2 mb-2">
                            <span v-if="product.sale_price" class="text-xs text-gray-400 line-through">{{ formatCurrency(product.price) }}</span>
                            <span class="text-base font-bold" :style="{ color: accentColor }">{{ formatCurrency(product.sale_price || product.price) }}</span>
                          </div>
                          <div class="flex items-center gap-2">
                            <button type="button" class="px-3 py-1.5 rounded-full text-xs font-semibold border border-gray-200 hover:border-pink-300 hover:text-pink-600" @click.stop="emit('quick-view', product)">
                              Quick View
                            </button>
                            <button type="button" :disabled="getStockStatus(product) === 'out_of_stock'" class="px-3 py-1.5 rounded-full text-xs font-semibold text-white hover:opacity-90 disabled:opacity-50" :style="{ backgroundColor: accentColor }" @click.stop="emit('add-to-cart', product)">
                              Add to cart
                            </button>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <!-- Slider Navigation -->
                <button
                  v-if="canSlidePrev(sectionIndex)"
                  @click="slideSection(sectionIndex, 'prev', section.products.length)"
                  class="absolute left-0 top-1/2 -translate-y-1/2 z-10 bg-white/90 hover:bg-white text-gray-900 p-2 rounded-full shadow-lg -ml-4"
                  :style="{ backgroundColor: accentColor + '20', color: accentColor }"
                >
                  <ChevronLeft class="h-5 w-5" />
                </button>
                <button
                  v-if="canSlideNext(sectionIndex, section.products.length)"
                  @click="slideSection(sectionIndex, 'next', section.products.length)"
                  class="absolute right-0 top-1/2 -translate-y-1/2 z-10 bg-white/90 hover:bg-white text-gray-900 p-2 rounded-full shadow-lg -mr-4"
                  :style="{ backgroundColor: accentColor + '20', color: accentColor }"
                >
                  <ChevronRight class="h-5 w-5" />
                </button>
              </div>
              <div v-else class="text-center py-12 text-gray-500">No products in this section.</div>
            </section>
          </template>
          <div v-if="customSections.length === 0" class="text-center py-12 text-gray-500">No product sections available.</div>

          <section id="all-products" class="mb-12">
            <div class="flex items-center justify-between mb-6">
              <div>
                <h2 class="text-2xl md:text-3xl font-bold text-gray-900">{{ sections.all_products_title || 'ALL PRODUCTS' }}</h2>
                <p class="text-gray-600 text-sm mt-1">Browse our complete collection</p>
              </div>
            </div>
            <div v-if="paginatedProducts.length" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-5 md:gap-6">
              <div v-for="product in paginatedProducts" :key="product.id" class="group bg-white rounded-xl border-2 border-gray-200 overflow-hidden hover:border-pink-300 hover:shadow-xl">
                <div class="relative aspect-square overflow-hidden bg-gray-100">
                  <Link :href="productUrl(product.slug)" class="block h-full">
                    <img :src="getProductImage(product)" :alt="product.name" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-300" />
                  </Link>
                  <div class="absolute top-3 right-3 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity z-10">
                    <button type="button" class="w-10 h-10 bg-white/95 rounded-full shadow-lg flex items-center justify-center text-gray-700 hover:text-pink-600" @click.stop="emit('quick-view', product)">
                      <Eye class="w-5 h-5" />
                    </button>
                    <button type="button" :disabled="getStockStatus(product) === 'out_of_stock'" class="w-10 h-10 rounded-full shadow-lg flex items-center justify-center text-white hover:opacity-90 disabled:opacity-50" :style="{ backgroundColor: accentColor }" @click.stop="emit('add-to-cart', product)">
                      <ShoppingCart class="w-5 h-5" />
                    </button>
                  </div>
                </div>
                <div class="p-5">
                  <Link :href="productUrl(product.slug)" class="block">
                    <h3 class="font-semibold text-gray-900 text-base mb-2 line-clamp-2 min-h-[3rem] group-hover:text-pink-600">{{ product.name }}</h3>
                  </Link>
                  <div class="flex items-baseline gap-2 mb-2">
                    <span v-if="product.sale_price" class="text-sm text-gray-400 line-through">{{ formatCurrency(product.price) }}</span>
                    <span class="text-lg font-bold" :style="{ color: accentColor }">{{ formatCurrency(product.sale_price || product.price) }}</span>
                  </div>
                  <div class="flex items-center gap-1">
                    <Star v-for="i in 5" :key="i" :class="['w-4 h-4', i <= Math.round(product.average_rating || 5) ? 'text-yellow-400 fill-yellow-400' : 'text-gray-300 fill-gray-300']" />
                  </div>
                </div>
              </div>
            </div>
            <div v-else class="text-center py-12 text-gray-500">No products found.</div>
            <StorefrontPagination v-if="lastPage > 1" :current-page="currentPage" :last-page="lastPage" :total="products.length" :per-page="productsPerPage" :accent-color="accentColor" scroll-target-id="all-products" @page-change="onPageChange" />
          </section>
        </main>

        <aside class="lg:w-72 xl:w-80 flex-shrink-0 hidden lg:block">
          <div class="sticky top-24 space-y-6">
            <div class="bg-gradient-to-br from-white to-gray-50 rounded-xl border-2 border-gray-200 p-5 shadow-lg">
              <div class="flex items-center gap-2 mb-4 pb-3 border-b-2 border-gray-200">
                <Star class="w-5 h-5 text-yellow-400 fill-yellow-400" />
                <h3 class="text-lg font-bold text-gray-900">VENDOR RATING</h3>
              </div>
              <div class="space-y-3">
                <div class="flex items-center justify-between">
                  <span class="text-3xl font-bold text-gray-900">{{ stats.average_rating?.toFixed(1) || '0.0' }}</span>
                  <div class="flex items-center gap-1">
                    <Star v-for="i in 5" :key="i" :class="['w-5 h-5', i <= Math.round(stats.average_rating || 0) ? 'text-yellow-400 fill-yellow-400' : 'text-gray-300 fill-gray-300']" />
                  </div>
                </div>
                <p class="text-sm text-gray-600">Based on {{ stats.total_reviews || 0 }} reviews</p>
                <div class="pt-2 border-t border-gray-200 space-y-2 text-sm">
                  <div class="flex justify-between"><span class="text-gray-600">Total Products</span><span class="font-bold text-gray-900">{{ stats.total_products || 0 }}</span></div>
                  <div class="flex justify-between"><span class="text-gray-600">Total Orders</span><span class="font-bold text-gray-900">{{ stats.total_orders || 0 }}</span></div>
                </div>
              </div>
            </div>
            <div class="bg-gradient-to-br from-white to-gray-50 rounded-xl border-2 border-gray-200 p-5 shadow-lg">
              <div class="flex items-center gap-2 mb-4 pb-3 border-b-2 border-gray-200">
                <div class="w-3 h-3 rounded-full bg-cyan-400"></div>
                <h3 class="text-lg font-bold text-gray-900 ml-2">FEATURED PRODUCTS</h3>
              </div>
              <div class="space-y-4">
                <div v-for="product in sidebarProducts" :key="product.id" class="flex items-start gap-3 p-2 rounded-lg hover:bg-white group">
                  <Link :href="productUrl(product.slug)" class="flex-shrink-0">
                    <img :src="getProductImage(product)" :alt="product.name" class="w-20 h-20 object-cover rounded-lg border-2 border-gray-200 group-hover:border-pink-400" />
                  </Link>
                  <div class="flex-1 min-w-0">
                    <Link :href="productUrl(product.slug)">
                      <h4 class="font-semibold text-gray-900 text-sm mb-1 line-clamp-2 hover:text-pink-600 min-h-[2.5rem]">{{ product.name }}</h4>
                    </Link>
                    <div class="flex items-baseline gap-2 mb-1">
                      <span v-if="product.sale_price" class="text-xs text-gray-400 line-through">{{ formatCurrency(product.price) }}</span>
                      <span class="text-sm font-bold" :style="{ color: accentColor }">{{ formatCurrency(product.sale_price || product.price) }}</span>
                    </div>
                    <div class="flex items-center gap-1">
                      <Star v-for="i in 5" :key="i" :class="['w-2.5 h-2.5', i <= Math.round(product.average_rating || 5) ? 'text-yellow-400 fill-yellow-400' : 'text-gray-300 fill-gray-300']" />
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="bg-gradient-to-br from-white to-gray-50 rounded-xl border-2 border-gray-200 p-5 shadow-lg">
              <h3 class="text-lg font-bold text-gray-900 mb-4 pb-3 border-b-2 border-gray-200">STORE INFO</h3>
              <div class="space-y-3 text-sm">
                <div class="flex items-start gap-3 p-2 rounded-lg bg-white"><Clock class="w-5 h-5 text-pink-500 flex-shrink-0 mt-0.5" /><div><p class="font-semibold text-gray-900">24/7 Support</p><p class="text-gray-600 text-xs">Always available</p></div></div>
                <div class="flex items-start gap-3 p-2 rounded-lg bg-white"><Truck class="w-5 h-5 text-blue-500 flex-shrink-0 mt-0.5" /><div><p class="font-semibold text-gray-900">Fast Delivery</p><p class="text-gray-600 text-xs">Quick shipping</p></div></div>
                <div class="flex items-start gap-3 p-2 rounded-lg bg-white"><Shield class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5" /><div><p class="font-semibold text-gray-900">Secure Payment</p><p class="text-gray-600 text-xs">Safe transactions</p></div></div>
                <div class="flex items-start gap-3 p-2 rounded-lg bg-white"><Headphones class="w-5 h-5 text-purple-500 flex-shrink-0 mt-0.5" /><div><p class="font-semibold text-gray-900">Customer Care</p><p class="text-gray-600 text-xs">Dedicated support</p></div></div>
              </div>
            </div>
            <div class="bg-gradient-to-br from-white to-gray-50 rounded-xl border-2 border-gray-200 p-5 shadow-lg">
              <h3 class="text-lg font-bold text-gray-900 mb-4 pb-3 border-b-2 border-gray-200">OPENING TIME</h3>
              <div class="space-y-3 text-sm">
                <div class="flex justify-between items-center p-2 rounded-lg bg-white"><span class="text-gray-600 font-medium">Mon - Fri</span><span class="font-bold text-gray-900">09:00 - 21:00</span></div>
                <div class="flex justify-between items-center p-2 rounded-lg bg-white"><span class="text-gray-600 font-medium">Sat - Sun</span><span class="font-bold text-gray-900">09:00 - 22:00</span></div>
              </div>
            </div>
          </div>
        </aside>
      </div>
    </div>

    <footer class="relative z-10 bg-gradient-to-br from-gray-900 via-gray-800 to-gray-900 text-white mt-16 border-t-4 border-pink-500">
      <div class="container mx-auto px-4 max-w-7xl py-12">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
          <div>
            <div class="flex items-center gap-2 mb-4">
              <img :src="logoSrc" :alt="vendor.store_name" class="h-10 object-contain" style="filter: brightness(0) invert(1);" onerror="this.src='/images/logo2.png'; this.onerror=null;" />
              <h3 class="text-xl font-bold">{{ vendor.store_name }}</h3>
            </div>
            <p class="text-gray-300 text-sm mb-4">{{ vendor.store_description || 'Your trusted online store.' }}</p>
          </div>
          <div>
            <h4 class="text-lg font-bold mb-4 text-pink-400">QUICK LINKS</h4>
            <ul class="space-y-2 text-sm">
              <li><Link href="/" class="text-gray-300 hover:text-pink-400">Home</Link></li>
              <li><Link :href="storefrontUrl" class="text-gray-300 hover:text-pink-400">Shop</Link></li>
              <li><Link :href="cartUrl" class="text-gray-300 hover:text-pink-400">Cart</Link></li>
              <li><Link href="/buyer/favorites" class="text-gray-300 hover:text-pink-400">Wishlist</Link></li>
            </ul>
          </div>
          <div>
            <h4 class="text-lg font-bold mb-4 text-pink-400">CUSTOMER SERVICE</h4>
            <ul class="space-y-2 text-sm">
              <li><a href="#" class="text-gray-300 hover:text-pink-400">About Us</a></li>
              <li><a href="#" class="text-gray-300 hover:text-pink-400">Contact</a></li>
              <li><a href="#" class="text-gray-300 hover:text-pink-400">FAQs</a></li>
            </ul>
          </div>
          <div>
            <h4 class="text-lg font-bold mb-4 text-pink-400">CONTACT</h4>
            <ul class="space-y-3 text-sm text-gray-300">
              <li>{{ vendor.store_address || '123 Shopping Street' }}</li>
              <li>{{ vendor.store_phone || '+1 (234) 567-8900' }}</li>
              <li>{{ vendor.store_email || 'support@store.com' }}</li>
            </ul>
          </div>
        </div>
        <div class="border-t border-gray-700 mt-8 pt-8 flex flex-col md:flex-row items-center justify-between gap-4">
          <p class="text-gray-400 text-sm">&copy; {{ new Date().getFullYear() }} {{ vendor.store_name }}. All rights reserved.</p>
          <div class="flex gap-6 text-sm">
            <a href="#" class="text-gray-400 hover:text-pink-400">Privacy</a>
            <a href="#" class="text-gray-400 hover:text-pink-400">Terms</a>
          </div>
        </div>
      </div>
    </footer>

    <StorefrontBottomNav :cart-count="cartCount" :cart-url="cartUrl" :account-url="accountUrl" :storefront-url="storefrontUrl" :accent-color="accentColor" :favorite-count="favoriteCount" />
  </div>
</template>

<style scoped>
.motif-theme {
  position: relative;
}
.motif-hero {
  height: 200px;
}
.motif-hero-inner {
  height: 100%;
}
@media (min-width: 768px) {
  .motif-hero {
    height: 420px;
  }
}
.motif-hero-customizer-desktop,
.motif-hero-customizer-mobile {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
}
.scrollbar-hide {
  -ms-overflow-style: none;
  scrollbar-width: none;
}
.scrollbar-hide::-webkit-scrollbar {
  display: none;
}
</style>
