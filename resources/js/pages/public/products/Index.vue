<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { Link, router, usePage, Head } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'
import { Toaster } from 'vue-sonner'
import ProductCard from '@/components/products/ProductCard.vue'
import Dialog from '@/components/ui/dialog.vue'
import DialogContent from '@/components/ui/dialog-content.vue'
import DialogHeader from '@/components/ui/dialog-header.vue'
import DialogTitle from '@/components/ui/dialog-title.vue'
import { 
  Grid3x3, List, SlidersHorizontal, X, ChevronDown, ChevronUp, 
  Star, Filter, Search, Sparkles, CheckCircle2, TrendingDown,
  Package, Store, Tag, DollarSign, Star as StarIcon
} from 'lucide-vue-next'
import BannerDesignPreview from '@/components/vendor/BannerDesignPreview.vue'
import { collectFontValuesFromConfig, getGoogleFontsUrlForFontValues } from '@/lib/bannerFonts'

const page = usePage()
const currentPath = computed(() => String(page?.url || '/'))
const isAuthenticated = computed(() => !!page.props.auth?.user || !!page.props.auth?.buyer || !!page.props.admin?.user)
const cartUrl = computed(() => (isAuthenticated.value ? '/buyer/cart' : '/guest/cart'))
const checkoutUrl = computed(() => (isAuthenticated.value ? '/buyer/cart' : '/guest/checkout'))
const logoSrc = computed(() => {
  const base = (import.meta?.env?.BASE_URL || '/')
  const normalized = base.endsWith('/') ? base : `${base}/`
  return `${normalized}images/logo2.png`
})

const props = defineProps({
  products: {
    type: Object,
    required: true
  },
  categories: {
    type: Array,
    default: () => []
  },
  vendors: {
    type: Array,
    default: () => []
  },
  brands: {
    type: Array,
    default: () => []
  },
  priceRange: {
    type: Object,
    default: () => ({ min: 0, max: 1000000 })
  },
  filters: {
    type: Object,
    default: () => ({})
  },
  cartCount: {
    type: Number,
    default: 0
  },
  favoriteCount: {
    type: Number,
    default: 0
  },
  favoriteIds: {
    type: Array,
    default: () => []
  },
  compareIds: {
    type: Array,
    default: () => []
  },
  productsPageBanners: {
    type: Array,
    default: () => []
  }
})

// View mode: 'grid' or 'list'
const viewMode = ref(localStorage.getItem('productsViewMode') || 'grid')

// Sidebar visibility (hidden by default)
const showSidebar = ref(false)

// Products page hero: only approved banners (admin or vendor, approved by admin) from backend – no fallback gradients
const bannerSlides = computed(() => {
  if (!props.productsPageBanners || props.productsPageBanners.length === 0) return []
  return props.productsPageBanners.map((banner, index) => ({
    ...banner,
    id: banner.id || index + 1,
    hasCustomizer: !!(banner.banner_config && Array.isArray(banner.banner_config?.textElements)),
  }))
})

// For products banner slider: mobile view when < 768px (use isDesktop: desktop = 1024+, so below that we use mobile banner on small screens)
const isMobileView = computed(() => !isDesktop.value)

// Products hero section: measure so we can scale banner to cover full width/height (desktop full viewport width)
const productsHeroRef = ref(null)
const productsHeroSize = ref({ width: 0, height: 0 })

// Scale customizer banner to COVER the full section (like object-fit: cover) so desktop gets full viewport width
function getProductsBannerScale(slide) {
  if (!slide) return 1
  const size = productsHeroSize.value
  const slotW = isMobileView.value ? (slide.slot_mobile_width || 540) : (slide.slot_desktop_width || 1200)
  const slotH = isMobileView.value ? (slide.slot_mobile_height || 240) : (slide.slot_desktop_height || 288)
  if (size.width <= 0 || size.height <= 0 || !slotW || !slotH) {
    const fallbackH = isMobileView.value ? 208 : 288
    return Math.min(1, fallbackH / slotH)
  }
  const scaleByWidth = size.width / slotW
  const scaleByHeight = size.height / slotH
  return Math.max(scaleByWidth, scaleByHeight)
}

const currentBannerSlide = ref(0)
let bannerInterval = null
let productsHeroResizeObserver = null

onMounted(() => {
  if (bannerSlides.value.length > 1) {
    bannerInterval = setInterval(() => {
      currentBannerSlide.value = (currentBannerSlide.value + 1) % bannerSlides.value.length
    }, 5000)
  }
  nextTick(() => {
    if (productsHeroRef.value && typeof ResizeObserver !== 'undefined') {
      productsHeroResizeObserver = new ResizeObserver((entries) => {
        for (const entry of entries) {
          if (entry.target === productsHeroRef.value) {
            const { width, height } = entry.contentRect
            productsHeroSize.value = { width, height }
            break
          }
        }
      })
      productsHeroResizeObserver.observe(productsHeroRef.value)
      productsHeroSize.value = {
        width: productsHeroRef.value.offsetWidth || 0,
        height: productsHeroRef.value.offsetHeight || 0,
      }
    }
  })
  // Load Google Fonts for customizer-built products page banners
  const banners = props.productsPageBanners || []
  const fontValues = new Set()
  banners.forEach((b) => {
    const config = b.banner_config || b.settings?.banner_config
    if (config) collectFontValuesFromConfig(config).forEach((v) => fontValues.add(v))
  })
  const url = getGoogleFontsUrlForFontValues([...fontValues])
  if (url) {
    let link = document.getElementById('products-page-banner-fonts')
    if (!link) {
      link = document.createElement('link')
      link.id = 'products-page-banner-fonts'
      link.rel = 'stylesheet'
      document.head.appendChild(link)
    }
    link.href = url
  }
  // Flash sale countdown timer
  nowInterval = setInterval(() => {
    nowMs.value = Date.now()
  }, 1000)
})

onBeforeUnmount(() => {
  if (bannerInterval) clearInterval(bannerInterval)
  if (productsHeroResizeObserver && productsHeroRef.value) {
    productsHeroResizeObserver.disconnect()
    productsHeroResizeObserver = null
  }
  if (nowInterval) {
    clearInterval(nowInterval)
    nowInterval = null
  }
})

// Mobile filters
const showMobileFilters = ref(false)
const showCategoryFilters = ref(true)
const showPriceFilters = ref(true)
const showVendorFilters = ref(false)
const showBrandFilters = ref(false)
const showRatingFilters = ref(true)

// Filter states
const searchQuery = ref(props.filters.search || '')
const searchSuggestions = ref([])
const showSuggestions = ref(false)
const selectedSuggestionIndex = ref(-1)
const isSearching = ref(false)
const hoveredProductId = ref(null)
const selectedCategory = ref(props.filters.category || '')
const minPrice = ref(props.filters.min_price || props.priceRange.min)
const maxPrice = ref(props.filters.max_price || props.priceRange.max)
const selectedVendor = ref(props.filters.vendor_id || '')
const selectedBrand = ref(props.filters.brand || '')
const selectedType = ref(props.filters.type || '')
const featuredOnly = ref(props.filters.featured === '1' || props.filters.featured === true)
const inStockOnly = ref(props.filters.in_stock === '1' || props.filters.in_stock === true)
const hasDiscountOnly = ref(props.filters.has_discount === '1' || props.filters.has_discount === true)
const minRating = ref(props.filters.min_rating || '')
const sortBy = ref(props.filters.sort || 'newest')
const perPage = ref(props.filters.per_page || 24)

// Price slider values
const priceSliderMin = ref(props.priceRange.min)
const priceSliderMax = ref(props.priceRange.max)
const priceSliderValues = ref([props.filters.min_price || props.priceRange.min, props.filters.max_price || props.priceRange.max])

// Local state
const cartCountLocal = ref(props.cartCount)
const favoriteIdsList = ref([...props.favoriteIds])
const compareIdsList = ref([...props.compareIds])

watch(() => props.cartCount, (newVal) => {
  cartCountLocal.value = newVal
})
watch(() => props.favoriteIds, (newVal) => {
  favoriteIdsList.value = [...newVal]
}, { deep: true })
watch(() => props.compareIds, (newVal) => {
  compareIdsList.value = [...newVal]
}, { deep: true })

// Watch price slider
watch(priceSliderValues, ([min, max]) => {
  minPrice.value = min
  maxPrice.value = max
}, { deep: true })

const setViewMode = (mode) => {
  viewMode.value = mode
  localStorage.setItem('productsViewMode', mode)
}

const applyFilters = () => {
  const params = {}
  
  if (searchQuery.value) params.search = searchQuery.value
  if (selectedCategory.value) params.category = selectedCategory.value
  if (minPrice.value && minPrice.value !== props.priceRange.min) params.min_price = minPrice.value
  if (maxPrice.value && maxPrice.value !== props.priceRange.max) params.max_price = maxPrice.value
  if (selectedVendor.value) params.vendor_id = selectedVendor.value
  if (selectedBrand.value) params.brand = selectedBrand.value
  if (selectedType.value) params.type = selectedType.value
  if (featuredOnly.value) params.featured = '1'
  if (inStockOnly.value) params.in_stock = '1'
  if (hasDiscountOnly.value) params.has_discount = '1'
  if (minRating.value) params.min_rating = minRating.value
  if (sortBy.value !== 'newest') params.sort = sortBy.value
  if (perPage.value !== 24) params.per_page = perPage.value

  router.get('/products', params, {
    preserveState: true,
    preserveScroll: true,
    replace: true
  })
}

const clearFilters = () => {
  searchQuery.value = ''
  selectedCategory.value = ''
  minPrice.value = props.priceRange.min
  maxPrice.value = props.priceRange.max
  priceSliderValues.value = [props.priceRange.min, props.priceRange.max]
  selectedVendor.value = ''
  selectedBrand.value = ''
  selectedType.value = ''
  featuredOnly.value = false
  inStockOnly.value = false
  hasDiscountOnly.value = false
  minRating.value = ''
  sortBy.value = 'newest'
  perPage.value = 24
  
  router.get('/products', {}, {
    preserveState: true,
    preserveScroll: true,
    replace: true
  })
}

const handleFavoriteToggle = (data) => {
  const { productId, isFavorite, favoriteIds, favoriteCount } = data
  if (favoriteIds && Array.isArray(favoriteIds)) {
    favoriteIdsList.value = [...favoriteIds]
  } else {
    if (isFavorite) {
      if (!favoriteIdsList.value.includes(productId)) {
        favoriteIdsList.value.push(productId)
      }
    } else {
      favoriteIdsList.value = favoriteIdsList.value.filter(id => id !== productId)
    }
  }
}

const handleCompareToggle = (data) => {
  const { productId, inCompare, compareIds } = data
  if (compareIds && Array.isArray(compareIds)) {
    compareIdsList.value = [...compareIds]
  } else {
    if (inCompare) {
      if (!compareIdsList.value.includes(productId)) {
        compareIdsList.value.push(productId)
      }
    } else {
      compareIdsList.value = compareIdsList.value.filter(id => id !== productId)
    }
  }
}

const addToCart = (product) => {
  const isAuth = page.props.auth?.user || page.props.auth?.buyer || page.props.admin?.user
  const cartUrl = isAuth ? '/buyer/cart' : '/guest/cart'
  
  router.post(cartUrl, {
    product_id: product.id,
    quantity: 1
  }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: (responsePage) => {
      const newCartCount = responsePage.props.cartCount || (responsePage.props.cartCount === 0 ? 0 : (responsePage.props.cartCount || 1))
      cartCountLocal.value = newCartCount
      
      toast.success('Item added to cart!', {
        description: `${product.name} has been added to your cart`,
        duration: 3000,
      })
    },
    onError: (errors) => {
      toast.error('Failed to add item to cart', {
        description: errors.product?.[0] || 'Please try again',
        duration: 3000,
      })
    }
  })
}

const hasActiveFilters = computed(() => {
  return searchQuery.value || selectedCategory.value || 
         (minPrice.value !== props.priceRange.min) || 
         (maxPrice.value !== props.priceRange.max) || 
         selectedVendor.value || selectedBrand.value || 
         selectedType.value || featuredOnly.value || 
         inStockOnly.value || hasDiscountOnly.value || 
         minRating.value || sortBy.value !== 'newest'
})

const activeFiltersCount = computed(() => {
  let count = 0
  if (searchQuery.value) count++
  if (selectedCategory.value) count++
  if (minPrice.value !== props.priceRange.min || maxPrice.value !== props.priceRange.max) count++
  if (selectedVendor.value) count++
  if (selectedBrand.value) count++
  if (selectedType.value) count++
  if (featuredOnly.value) count++
  if (inStockOnly.value) count++
  if (hasDiscountOnly.value) count++
  if (minRating.value) count++
  return count
})

// Watch for filter changes and apply with debounce
let filterTimeout
watch([searchQuery, selectedCategory, minPrice, maxPrice, selectedVendor, selectedBrand, selectedType, featuredOnly, inStockOnly, hasDiscountOnly, minRating, sortBy, perPage], () => {
  clearTimeout(filterTimeout)
  filterTimeout = setTimeout(() => {
    applyFilters()
  }, 500)
}, { deep: true })

const formatPrice = (price) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN',
    minimumFractionDigits: 0
  }).format(price)
}

// Autocomplete search - debounced, 2+ chars like standard ecommerce
let searchDebounceTimer = null
const fetchSearchSuggestions = async (query) => {
  const trimmed = (query || '').trim()
  if (trimmed.length < 2) {
    searchSuggestions.value = []
    showSuggestions.value = false
    isSearching.value = false
    return
  }
  
  if (searchDebounceTimer) clearTimeout(searchDebounceTimer)
  searchDebounceTimer = setTimeout(async () => {
    isSearching.value = true
    try {
      const response = await fetch(`/products/autocomplete?q=${encodeURIComponent(trimmed)}`)
      const data = await response.json()
      searchSuggestions.value = Array.isArray(data) ? data : []
      showSuggestions.value = searchSuggestions.value.length > 0
    } catch (error) {
      console.error('Error fetching search suggestions:', error)
      searchSuggestions.value = []
      showSuggestions.value = false
    } finally {
      isSearching.value = false
    }
  }, 250)
}

const handleSearchInput = (event) => {
  const query = event.target.value
  searchQuery.value = query
  fetchSearchSuggestions(query)
  selectedSuggestionIndex.value = -1
}

const selectSuggestion = (suggestion) => {
  showSuggestions.value = false
  if (suggestion?.slug) {
    router.visit(`/products/${suggestion.slug}`)
  } else {
    searchQuery.value = suggestion?.name ?? ''
    applyFilters()
  }
}

const handleSearchFocus = () => {
  showSuggestions.value = searchSuggestions.value.length > 0
}

const handleSearchBlur = () => {
  setTimeout(() => { showSuggestions.value = false }, 200)
}

const closeSuggestions = () => {
  showSuggestions.value = false
}

const handleSearchKeydown = (event) => {
  if (event.key === 'ArrowDown') {
    event.preventDefault()
    if (selectedSuggestionIndex.value < searchSuggestions.value.length - 1) {
      selectedSuggestionIndex.value++
    }
  } else if (event.key === 'ArrowUp') {
    event.preventDefault()
    if (selectedSuggestionIndex.value > 0) {
      selectedSuggestionIndex.value--
    }
  } else if (event.key === 'Enter') {
    event.preventDefault()
    if (selectedSuggestionIndex.value >= 0 && searchSuggestions.value[selectedSuggestionIndex.value]) {
      selectSuggestion(searchSuggestions.value[selectedSuggestionIndex.value])
    } else if (searchQuery.value.trim()) {
      applyFilters()
    }
  } else if (event.key === 'Escape') {
    showSuggestions.value = false
  }
}

// Check if product has active flash sale
const hasActiveFlashSale = (product) => {
  if (!product.flash_sale) return false
  
  const flashSale = product.flash_sale
  if (!flashSale.end_time_timestamp) return false
  
  const endTime = Number(flashSale.end_time_timestamp)
  if (!endTime || endTime <= 0) return false
  
  const now = Date.now()
  if (endTime <= now) return false
  
  if (flashSale.start_time) {
    try {
      const startTime = new Date(flashSale.start_time).getTime()
      if (!isNaN(startTime) && startTime > now) {
        return false
      }
    } catch (e) {
      // If we can't parse start_time, assume it's started
    }
  }
  
  return true
}

// Calculate discount percentage for all product types
const productUrl = (product) => (product?.sponsored_id ? `/go/sponsored/${product.sponsored_id}` : `/products/${product?.slug || ''}`)
const getDiscountPercentage = (product) => {
  // PRIORITY 1: Flash sale discount (ALWAYS use if active flash sale exists)
  if (hasActiveFlashSale(product) && product.flash_sale?.discount_percentage) {
    return Math.round(Number(product.flash_sale.discount_percentage) || 0)
  }
  
  // PRIORITY 2: For variable products - calculate discount based on original vs sale prices
  if (product.type === 'variable') {
    // Use original_price_min/max if available, otherwise fall back to price
    const originalMin = product.original_price_min || product.price
    const originalMax = product.original_price_max || product.price
    const saleMin = product.price_min
    const saleMax = product.price_max
    
    // Calculate discount based on the maximum discount (original_max vs sale_min)
    if (originalMax && saleMin && saleMin < originalMax) {
      return Math.round(((originalMax - saleMin) / originalMax) * 100)
    }
    // Also check if original_min exists and sale_min is less
    if (originalMin && saleMin && saleMin < originalMin) {
      return Math.round(((originalMin - saleMin) / originalMin) * 100)
    }
    return 0
  }
  
  // PRIORITY 3: For simple and virtual products
  if (product.sale_price && product.price && product.price > product.sale_price) {
    return Math.round(((product.price - product.sale_price) / product.price) * 100)
  }
  
  return 0
}

// Get price display for all product types (flash sale price takes priority)
const getPriceDisplay = (product) => {
  // PRIORITY 1: Flash sale price (ALWAYS use if active flash sale exists)
  if (hasActiveFlashSale(product) && product.flash_sale?.flash_sale_price) {
    return formatMoney(product.flash_sale.flash_sale_price)
  }
  
  // PRIORITY 2: For variable products
  if (product.type === 'variable') {
    if (product.price_min && product.price_max && product.price_min !== product.price_max) {
      return `From ${formatMoney(product.price_min)}`
    }
    return formatMoney(product.price_min || product.price)
  }
  
  // PRIORITY 3: For simple and virtual products
  return formatMoney(product.sale_price || product.price)
}

// Get original price display for all product types (flash sale original price takes priority)
const getOriginalPriceDisplay = (product) => {
  // PRIORITY 1: Flash sale original price (ALWAYS use if active flash sale exists)
  if (hasActiveFlashSale(product) && product.flash_sale?.original_price) {
    return formatMoney(product.flash_sale.original_price)
  }
  
  // PRIORITY 2: For variable products
  if (product.type === 'variable') {
    if (product.original_price_min && product.original_price_max && product.original_price_min !== product.original_price_max) {
      return `${formatMoney(product.original_price_min)} - ${formatMoney(product.original_price_max)}`
    }
    return formatMoney(product.original_price_min || product.price)
  }
  
  // PRIORITY 3: For simple and virtual products
  return product.price && product.sale_price && product.price > product.sale_price ? formatMoney(product.price) : null
}

const getShortDescription = (product) => {
  const raw = product?.short_description || ''
  const text = String(raw).replace(/<[^>]*>/g, '').replace(/\s+/g, ' ').trim()
  if (!text) return 'No description available.'
  return text.length > 200 ? `${text.slice(0, 200)}...` : text
}

// Get all unique variation values from all variations (e.g., "10kg, 5kg, 2kg")
const getAllVariationValues = (product) => {
  if (!product.variations || product.variations.length === 0) {
    return ''
  }
  
  // Collect all unique attribute values from all variations
  const allValues = new Set()
  product.variations.forEach(variation => {
    if (variation.attributes && Object.keys(variation.attributes).length > 0) {
      Object.values(variation.attributes).forEach(value => {
        allValues.add(value)
      })
    }
  })
  
  // Return as comma-separated string (e.g., "10kg, 5kg, 2kg")
  return Array.from(allValues).join(', ')
}

// Get actual stock quantity for product (handles both simple and variable products)
const getStockQuantity = (product) => {
  // For variable products, sum all variation stock quantities
  if (product.type === 'variable' && product.variations && product.variations.length > 0) {
    return product.variations.reduce((total, variation) => {
      const stock = Number(variation.stock_quantity) || 0
      return total + stock
    }, 0)
  }
  
  // For simple and virtual products, use the product's stock_quantity
  return Number(product.stock_quantity) || 0
}

const getSuggestionImageUrl = (image) => {
  if (!image) return '/placeholder-product.jpg'
  if (typeof image === 'string') {
    if (image.startsWith('http') || image.startsWith('/storage/') || image.startsWith('/')) return image
    return `/storage/${image}`
  }
  return '/placeholder-product.jpg'
}

const formatMoney = (amount) => {
  const n = Number(amount)
  if (Number.isNaN(n)) return String(amount ?? '')
  return `₦${n.toFixed(2)}`
}

// Flash sale countdown timer
const nowMs = ref(Date.now())
let nowInterval = null

const formatFlashSaleCountdown = (endTimeTimestamp) => {
  if (!endTimeTimestamp) return 'EXPIRED'
  
  const endTime = Number(endTimeTimestamp)
  if (!endTime || endTime <= 0) return 'EXPIRED'
  
  const currentTime = nowMs.value
  const delta = Math.max(0, endTime - currentTime)
  
  if (delta <= 0) return 'EXPIRED'
  
  const totalSeconds = Math.floor(delta / 1000)
  const h = Math.floor(totalSeconds / 3600)
  const m = Math.floor((totalSeconds % 3600) / 60)
  const s = totalSeconds % 60
  
  if (h > 0) {
    return `${String(h).padStart(2, '0')}h ${String(m).padStart(2, '0')}m ${String(s).padStart(2, '0')}s`
  }
  return `${String(m).padStart(2, '0')}m ${String(s).padStart(2, '0')}s`
}

// Header state (from HomePage2.vue)
const isDesktop = ref(false)
const isMobileHeaderCollapsed = ref(false)
const cartDrawerOpen = ref(false)

const updateIsDesktop = () => {
  isDesktop.value = window.innerWidth >= 1024
}
const updateMobileHeaderCollapsed = () => {
  if (window.innerWidth >= 768) {
    isMobileHeaderCollapsed.value = false
    return
  }
  isMobileHeaderCollapsed.value = window.scrollY > 64
}
onMounted(() => {
  updateIsDesktop()
  updateMobileHeaderCollapsed()
  window.addEventListener('resize', updateIsDesktop)
  window.addEventListener('scroll', updateMobileHeaderCollapsed, { passive: true })
})
onBeforeUnmount(() => {
  window.removeEventListener('resize', updateIsDesktop)
  window.removeEventListener('scroll', updateMobileHeaderCollapsed)
})

const handleCartClick = (e) => {
  if (!isDesktop.value) return
  e.preventDefault()
  cartDrawerOpen.value = true
}

// Dropdown state
const showAccountMenu = ref(false)
const showCategoriesMenu = ref(false)
const showLanguageMenu = ref(false)
const showJobsMenu = ref(false)
const showLogisticsMenu = ref(false)
const showMobileCategoriesMenu = ref(false)

// Browsing history state
const browsingHistory = ref([])
const loadingHistory = ref(false)
const historyImagesLoaded = ref({})

const hoverCloseTimers = {
  account: null,
  categories: null,
  language: null,
  jobs: null,
  logistics: null,
}

const openMenu = (name) => {
  if (hoverCloseTimers[name]) {
    clearTimeout(hoverCloseTimers[name])
    hoverCloseTimers[name] = null
  }
  showAccountMenu.value = name === 'account'
  showCategoriesMenu.value = name === 'categories'
  showLanguageMenu.value = name === 'language'
  showJobsMenu.value = name === 'jobs'
  showLogisticsMenu.value = name === 'logistics'

  // Fetch browsing history when account menu opens
  if (name === 'account' && isAuthenticated.value) {
    fetchBrowsingHistory()
  }
}

const fetchBrowsingHistory = async () => {
  if (!isAuthenticated.value || loadingHistory.value) return
  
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

// Sidebar: notifications, categories, history, orders modal
const showSidebarNotifications = ref(false)
const notifications = ref([])
const unreadNotificationCount = ref(0)
const loadingNotifications = ref(false)
const fetchNotifications = async () => {
  if (!isAuthenticated.value || loadingNotifications.value) return
  loadingNotifications.value = true
  try {
    const res = await fetch('/buyer/notifications?limit=10', {
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    })
    if (res.ok) {
      const data = await res.json()
      notifications.value = data.notifications || []
      unreadNotificationCount.value = data.unreadCount ?? 0
    }
  } catch (e) { console.error('Fetch notifications:', e) }
  finally { loadingNotifications.value = false }
}
const onSidebarNotificationsEnter = () => {
  showSidebarNotifications.value = true
  if (isAuthenticated.value) fetchNotifications()
}
const showSidebarCategories = ref(false)
let sidebarCategoriesTimer = null
const showSidebarCategoriesMenu = () => {
  if (sidebarCategoriesTimer) clearTimeout(sidebarCategoriesTimer)
  showSidebarCategories.value = true
}
const hideSidebarCategoriesMenu = () => {
  sidebarCategoriesTimer = setTimeout(() => { showSidebarCategories.value = false }, 180)
}
const showSidebarHistory = ref(false)
let sidebarHistoryTimer = null
const showSidebarHistoryMenu = () => {
  if (sidebarHistoryTimer) clearTimeout(sidebarHistoryTimer)
  if (isAuthenticated.value && browsingHistory.value.length === 0) fetchBrowsingHistory()
  showSidebarHistory.value = true
}
const hideSidebarHistoryMenu = () => {
  sidebarHistoryTimer = setTimeout(() => { showSidebarHistory.value = false }, 180)
}
const showOrdersModal = ref(false)
const orders = ref([])
const loadingOrders = ref(false)
const fetchOrders = async () => {
  if (!isAuthenticated.value || loadingOrders.value) return
  loadingOrders.value = true
  try {
    const res = await fetch('/buyer/orders?limit=20', {
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    })
    if (res.ok) {
      const data = await res.json()
      orders.value = data.orders || []
    }
  } catch (e) { console.error('Fetch orders:', e) }
  finally { loadingOrders.value = false }
}
const openOrdersModal = () => {
  showOrdersModal.value = true
  if (isAuthenticated.value && orders.value.length === 0) fetchOrders()
}
const setOrdersModalOpen = (v) => { showOrdersModal.value = !!v }
const formatTime = (dateString) => {
  if (!dateString) return ''
  const d = new Date(dateString), now = new Date(), diff = now - d
  const m = Math.floor(diff / 60000), h = Math.floor(diff / 3600000), day = Math.floor(diff / 86400000)
  if (m < 1) return 'Just now'
  if (m < 60) return `${m}m ago`
  if (h < 24) return `${h}h ago`
  if (day < 7) return `${day}d ago`
  return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
}
const getOrderStatusColor = (status) => {
  const map = { pending: 'bg-yellow-100 text-yellow-800', processing: 'bg-blue-100 text-blue-800', picked: 'bg-purple-100 text-purple-800', shipped: 'bg-indigo-100 text-indigo-800', delivered: 'bg-green-100 text-green-800', completed: 'bg-gray-100 text-gray-800', cancelled: 'bg-red-100 text-red-800' }
  return map[status] || map.pending
}

const formatCurrency = (amount) => {
  const n = Number(amount)
  if (Number.isNaN(n)) return '₦0'
  return `₦${n.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 })}`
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

const scheduleCloseMenu = (name, delay = 140) => {
  if (hoverCloseTimers[name]) clearTimeout(hoverCloseTimers[name])
  hoverCloseTimers[name] = setTimeout(() => {
    if (name === 'account') showAccountMenu.value = false
    if (name === 'categories') showCategoriesMenu.value = false
    if (name === 'language') showLanguageMenu.value = false
    if (name === 'jobs') showJobsMenu.value = false
    if (name === 'logistics') showLogisticsMenu.value = false
    hoverCloseTimers[name] = null
  }, delay)
}

const closeAllMenus = () => {
  showAccountMenu.value = false
  showCategoriesMenu.value = false
  showLanguageMenu.value = false
  showJobsMenu.value = false
  showLogisticsMenu.value = false
  showMobileCategoriesMenu.value = false
}

const onDocClick = (e) => {
  const el = e.target
  if (!(el instanceof Element)) return
  if (el.closest('[data-imart-menu-root="true"]')) return
  closeAllMenus()
}

let notificationsPollInterval = null
onMounted(() => {
  document.addEventListener('click', onDocClick)
  if (isAuthenticated.value) {
    fetchNotifications()
    notificationsPollInterval = setInterval(fetchNotifications, 60000)
  }
})
onBeforeUnmount(() => {
  document.removeEventListener('click', onDocClick)
  Object.values(hoverCloseTimers).forEach((t) => t && clearTimeout(t))
  if (sidebarCategoriesTimer) clearTimeout(sidebarCategoriesTimer)
  if (sidebarHistoryTimer) clearTimeout(sidebarHistoryTimer)
  if (notificationsPollInterval) clearInterval(notificationsPollInterval)
})

const userName = computed(() => page?.props?.auth?.user?.name || null)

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

// Get logout route based on role
const logoutRoute = computed(() => {
  switch (userRole.value) {
    case 'admin': return '/admin/logout'
    case 'vendor': return '/vendor/logout'
    case 'logistics': return '/logistics/logout'
    case 'buyer': return '/buyer/logout'
    default: return '/buyer/logout'
  }
})

function slugify(s) {
  return String(s || '')
    .toLowerCase()
    .replace(/&/g, 'and')
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/(^-|-$)/g, '')
}

const categoryIcon = (name) => {
  const n = String(name || '').toLowerCase()
  if (n.includes('electric products') || (n.includes('electric') && (n.includes('bike') || n.includes('car')))) return 'bi-lightning-charge'
  if (n.includes('elect')) return 'bi-tv'
  if (n.includes('home') || n.includes('kitchen')) return 'bi-house'
  if (n.includes('fashion') || n.includes('cloth')) return 'bi-bag'
  if (n.includes('beauty')) return 'bi-stars'
  if (n.includes('sport') || n.includes('outdoor')) return 'bi-bicycle'
  if (n.includes('toy') || n.includes('game')) return 'bi-controller'
  if (n.includes('phone')) return 'bi-phone'
  if (n.includes('computer') || n.includes('laptop')) return 'bi-laptop'
  if (n.includes('shoe') || n.includes('foot')) return 'bi-shoe-print'
  if (n.includes('bag')) return 'bi-handbag'
  if (n.includes('health')) return 'bi-heart-pulse'
  if (n.includes('groc') || n.includes('food')) return 'bi-basket'
  if (n.includes('baby') || n.includes('kid')) return 'bi-balloon'
  if (n.includes('auto') || n.includes('motor') || n.includes('car')) return 'bi-car-front'
  if (n.includes('tool') || n.includes('improv')) return 'bi-tools'
  if (n.includes('jewel') || n.includes('watch')) return 'bi-gem'
  if (n.includes('book') || n.includes('media') || n.includes('station')) return 'bi-book'
  if (n.includes('pet')) return 'bi-paw'
  if (n.includes('office') || n.includes('business')) return 'bi-briefcase'
  if (n.includes('digital') || n.includes('software')) return 'bi-cloud-download'
  if (n.includes('misc') || n.includes('gift')) return 'bi-gift'
  return 'bi-tag'
}

const CATEGORY_SEED = [
  { name: 'Electronics & Gadgets', sub: [] },
  { name: 'Fashion & Apparel', sub: [] },
  { name: 'Shoes & Footwear', sub: [] },
  { name: 'Bags & Accessories', sub: [] },
  { name: 'Cosmetics & Makeup', sub: [] },
  { name: 'Electric Products', sub: [] },
  { name: 'Beauty & Personal Care', sub: [] },
  { name: 'Health & Wellness', sub: [] },
  { name: 'Home & Living', sub: [] },
  { name: 'Kitchen & Dining', sub: [] },
  { name: 'Groceries & Food', sub: [] },
  { name: 'Baby, Kids & Toys', sub: [] },
  { name: 'Sports, Outdoor & Auto', sub: [] },
]

const menuCategories = computed(() => {
  const categoryGroupKey = (name) => {
    const n = String(name || '').toLowerCase()
    if (n.includes('electric products') || (n.includes('electric') && (n.includes('bike') || n.includes('car')))) return 'electric'
    if (n.includes('elect') || n.includes('gadget') || n.includes('phone') || n.includes('computer')) return 'electronics'
    if (n.includes('fashion') || n.includes('apparel') || n.includes('cloth')) return 'fashion'
    if (n.includes('shoe') || n.includes('footwear')) return 'shoes'
    if (n.includes('bag') || n.includes('accessor')) return 'bags'
    if (n.includes('cosmetic') || n.includes('makeup')) return 'cosmetics'
    if (n.includes('beauty') || n.includes('personal care') || n.includes('hygiene') || n.includes('skincare') || n.includes('hair')) return 'beauty'
    if (n.includes('health') || n.includes('wellness') || n.includes('fitness')) return 'health'
    if (n.includes('home') || n.includes('living') || n.includes('furniture') || n.includes('decor')) return 'home'
    if (n.includes('kitchen') || n.includes('dining') || n.includes('cookware') || n.includes('appliance')) return 'kitchen'
    if (n.includes('groc') || n.includes('food') || n.includes('snack') || n.includes('beverage')) return 'groceries'
    if (n.includes('baby') || n.includes('kid') || n.includes('toy')) return 'kids'
    if (n.includes('sport') || n.includes('outdoor') || n.includes('auto') || n.includes('motor') || n.includes('car') || n.includes('tool')) return 'sport_auto'
    return slugify(name)
  }

  const dbCats = (props.categories || []).map((c) => {
    const key = c.slug || slugify(c.name) || String(c.id)
    return { key, name: c.name, icon: categoryIcon(c.name), group: categoryGroupKey(c.name) }
  })

  const seeded = CATEGORY_SEED.map((c) => ({
    key: slugify(c.name),
    name: c.name,
    icon: categoryIcon(c.name),
    group: categoryGroupKey(c.name),
  }))

  const combined = [...dbCats, ...seeded]
  const seen = new Set()
  const seenGroups = new Set()
  const deduped = []
  for (const c of combined) {
    const n = String(c?.name || '').trim().toLowerCase()
    if (!n) continue
    if (c.group && seenGroups.has(c.group)) continue
    if (seen.has(n)) continue
    seen.add(n)
    if (c.group) seenGroups.add(c.group)
    deduped.push(c)
    if (deduped.length >= 12) break
  }

  return deduped
})

const jobsMenuItems = computed(() => [])
const logisticsMenuItems = computed(() => [])

const wishlistCount = ref(props.favoriteCount)
const compareCount = ref(compareIdsList.value.length)

watch(() => props.favoriteCount, (newVal) => {
  wishlistCount.value = newVal
})
watch(compareIdsList, () => {
  compareCount.value = compareIdsList.value.length
}, { deep: true })
</script>

<template>
  <div class="min-h-screen products-page-root" style="background: linear-gradient(180deg, #fefefe 0%, #fafafa 50%, #f5f5f5 100%);">
    <Head title="All Products - Shop" />
    <Toaster position="top-right" richColors />

    <!-- Fixed Sidebar -->
    <aside class="imart-sidebar hidden lg:flex">
      <div class="imart-sidebar-inner">
        <Link href="/" class="imart-sidebar-icon" aria-label="Home" title="Home">
          <i class="bi bi-house-door"></i>
        </Link>
        <Link href="/products" class="imart-sidebar-icon" aria-label="Search" title="Search">
          <i class="bi bi-search"></i>
        </Link>
        <div class="relative">
          <button type="button" class="imart-sidebar-icon relative" aria-label="Notifications" title="Notifications" @mouseenter="onSidebarNotificationsEnter" @mouseleave="showSidebarNotifications = false">
            <i class="bi bi-bell"></i>
            <span v-if="isAuthenticated && unreadNotificationCount > 0" class="imart-sidebar-badge">{{ unreadNotificationCount > 9 ? '9+' : unreadNotificationCount }}</span>
          </button>
          <div v-if="showSidebarNotifications && isAuthenticated" class="imart-sidebar-flyout" @mouseenter="showSidebarNotifications = true" @mouseleave="showSidebarNotifications = false">
            <div class="imart-sidebar-flyout-header">
              <span class="font-bold text-gray-900">Notifications</span>
              <Link href="/buyer/notifications" class="text-sm text-orange-600 hover:text-orange-700">View all</Link>
            </div>
            <div v-if="loadingNotifications" class="p-4 text-center text-gray-500 text-sm">Loading...</div>
            <div v-else-if="notifications.length === 0" class="p-4 text-center text-gray-500 text-sm">No notifications</div>
            <div v-else class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
              <div v-for="n in notifications.slice(0, 5)" :key="n.id" class="p-3 hover:bg-gray-50 cursor-pointer text-left" @click="router.visit(n.link || '/buyer/notifications'); showSidebarNotifications = false">
                <p class="text-sm font-medium text-gray-900 truncate">{{ n.title || n.message }}</p>
                <p class="text-xs text-gray-500 mt-0.5">{{ formatTime(n.created_at) }}</p>
              </div>
            </div>
          </div>
        </div>
        <div class="relative">
          <button type="button" class="imart-sidebar-icon" aria-label="Categories" title="Categories" @mouseenter="showSidebarCategoriesMenu" @mouseleave="hideSidebarCategoriesMenu">
            <i class="bi bi-grid-3x3-gap"></i>
          </button>
          <div v-if="showSidebarCategories && (menuCategories?.length || 0) > 0" class="imart-sidebar-flyout imart-sidebar-flyout--wide" @mouseenter="showSidebarCategoriesMenu" @mouseleave="hideSidebarCategoriesMenu">
            <div class="imart-sidebar-flyout-header"><span class="font-bold text-gray-900">Categories</span></div>
            <div class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
              <Link v-for="c in menuCategories" :key="c.key" :href="`/products?category=${encodeURIComponent(c.slug || slugify(c.name) || c.key)}`" class="flex items-center gap-2 p-3 hover:bg-gray-50 text-gray-800 text-sm font-medium" @click="showSidebarCategories = false">
                <i v-if="c.icon" class="bi text-gray-600" :class="c.icon"></i>
                <span class="truncate">{{ c.name }}</span>
              </Link>
            </div>
          </div>
        </div>
        <div class="relative">
          <button type="button" class="imart-sidebar-icon" aria-label="History" title="Recently viewed" @mouseenter="showSidebarHistoryMenu" @mouseleave="hideSidebarHistoryMenu">
            <i class="bi bi-clock-history"></i>
          </button>
          <div v-if="showSidebarHistory" class="imart-sidebar-flyout imart-sidebar-flyout--wide" @mouseenter="showSidebarHistoryMenu" @mouseleave="hideSidebarHistoryMenu">
            <div class="imart-sidebar-flyout-header flex justify-between items-center">
              <span class="font-bold text-gray-900">Recently viewed</span>
              <Link v-if="isAuthenticated" href="/buyer/history" class="text-sm text-orange-600 hover:text-orange-700">View all</Link>
            </div>
            <div v-if="!isAuthenticated" class="p-4 text-center text-gray-500 text-sm">Log in to see your history</div>
            <div v-else-if="loadingHistory" class="p-4 text-center text-gray-500 text-sm">Loading...</div>
            <div v-else-if="browsingHistory.length === 0" class="p-4 text-center text-gray-500 text-sm">No recent views</div>
            <div v-else class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
              <div v-for="p in browsingHistory.slice(0, 10)" :key="p.id" class="flex items-center gap-3 p-3 hover:bg-gray-50 cursor-pointer" @click="router.visit(`/products/${p.slug}`); showSidebarHistory = false">
                <img :src="p.image || '/placeholder-product.jpg'" :alt="p.name" class="w-12 h-12 object-cover rounded flex-shrink-0" />
                <div class="min-w-0 flex-1">
                  <p class="text-sm font-medium text-gray-900 truncate">{{ p.name }}</p>
                  <p class="text-xs text-orange-600 font-semibold">{{ formatCurrency(getMinPrice(p)) }}</p>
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
        <Link href="/contact" class="imart-sidebar-icon" aria-label="Help" title="Help">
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
          <Link href="/products" class="inline-block px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700">Browse products</Link>
        </div>
        <div v-else class="space-y-4">
          <div v-for="order in orders" :key="order.id" class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow cursor-pointer" @click="router.visit(`/buyer/orders/${order.id}`)">
            <div class="flex justify-between items-start mb-3">
              <div>
                <p class="font-semibold text-gray-900">Order #{{ order.order_number }}</p>
                <p class="text-sm text-gray-500">{{ new Date(order.created_at).toLocaleDateString() }}</p>
              </div>
              <span :class="['px-3 py-1 rounded-full text-xs font-medium', getOrderStatusColor(order.status)]">{{ String(order.status).replace(/_/g, ' ').toUpperCase() }}</span>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
              <div><p class="text-gray-500">Vendor</p><p class="font-medium text-gray-900">{{ order.vendor?.store_name || 'N/A' }}</p></div>
              <div><p class="text-gray-500">Items</p><p class="font-medium text-gray-900">{{ order.items?.length || 0 }} item(s)</p></div>
              <div><p class="text-gray-500">Total</p><p class="font-bold text-orange-600">{{ formatCurrency(order.total) }}</p></div>
            </div>
          </div>
          <div class="pt-4 border-t border-gray-200 text-center">
            <Link href="/buyer/orders" class="inline-block px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700" @click="setOrdersModalOpen(false)">View all orders</Link>
          </div>
        </div>
      </DialogContent>
    </Dialog>

    <!-- Top black strip -->
    <div class="imart-topbar hidden md:block">
      <div class="imart-container">
        <div class="imart-topbar-inner">
          <div class="imart-topbar-left">
            <a href="mailto:support@imart.com" class="imart-topbar-item imart-topbar-link">
              <i class="bi bi-envelope"></i>
              <span>support@imart.com</span>
            </a>
            <span class="imart-topbar-sep">|</span>
            <a href="tel:+2348012345678" class="imart-topbar-item imart-topbar-link">
              <i class="bi bi-telephone"></i>
              <span>+234 801 234 5678</span>
            </a>
          </div>

          <div class="imart-topbar-center">
            <span class="imart-topbar-item">
              <i class="bi bi-truck"></i>
              <span>Free shipping on orders over ₦10,000</span>
            </span>
          </div>

          <div class="imart-topbar-right">
            <span class="imart-topbar-item" style="margin-right: 8px;">Follow us:</span>
            <a href="#" class="imart-topbar-social" aria-label="Facebook" title="Facebook">
              <i class="bi bi-facebook"></i>
            </a>
            <a href="#" class="imart-topbar-social" aria-label="Instagram" title="Instagram">
              <i class="bi bi-instagram"></i>
            </a>
            <a href="#" class="imart-topbar-social" aria-label="Twitter" title="Twitter">
              <i class="bi bi-twitter-x"></i>
            </a>
            <a href="#" class="imart-topbar-social" aria-label="WhatsApp" title="WhatsApp">
              <i class="bi bi-whatsapp"></i>
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Header -->
    <header class="imart-header" :class="{ 'imart-mobile-collapsed': isMobileHeaderCollapsed }" data-imart-menu-root="true">
      <div class="imart-container">
        <!-- Mobile: logo + search; right = filter (no categories, no toggle left of logo) -->
        <div class="imart-header-mobile md:hidden">
          <div class="imart-header-mobile-top">
            <Link href="/" class="imart-logo" aria-label="Home">
              <img :src="logoSrc" alt="Website Logo" class="imart-logo-img imart-logo-img--mobile" />
            </Link>
            <button
              type="button"
              class="imart-mobile-filter-btn"
              aria-label="Open filters"
              @click="showSidebar = !showSidebar"
            >
              <SlidersHorizontal class="h-5 w-5" />
              <span v-if="activeFiltersCount > 0" class="imart-mobile-filter-badge">{{ activeFiltersCount }}</span>
            </button>
          </div>

          <!-- Row 2: big search (80% width) -->
          <div class="imart-header-mobile-searchrow">
            <div class="imart-search imart-search--mobile relative">
              <input 
                v-model="searchQuery" 
                @input="handleSearchInput"
                @keydown="handleSearchKeydown"
                @focus="handleSearchFocus"
                @blur="handleSearchBlur"
                class="imart-search-input" 
                type="text" 
                placeholder="Search products, brands..." 
              />
              <button type="button" class="imart-search-btn" aria-label="Search" @click="applyFilters">
                <i class="bi bi-search"></i>
              </button>
              <!-- Loading Indicator -->
              <div v-if="isSearching" class="absolute top-full left-0 right-0 mt-1 bg-white rounded-lg shadow-xl border border-gray-200 z-50 p-3">
                <div class="flex items-center justify-center gap-2 text-gray-600">
                  <div class="w-4 h-4 border-2 border-[#F68B1E] border-t-transparent rounded-full animate-spin"></div>
                  <span class="text-sm">Searching...</span>
                </div>
              </div>
              <!-- Autocomplete Suggestions -->
              <div v-else-if="showSuggestions && searchSuggestions.length > 0" class="absolute top-full left-0 right-0 mt-1 bg-white rounded-lg shadow-xl border border-gray-200 z-50 max-h-80 overflow-y-auto">
                <Link
                  v-for="(suggestion, index) in searchSuggestions"
                  :key="suggestion.id"
                  :href="`/products/${suggestion.slug}`"
                  :class="[
                    'flex items-center gap-3 p-3 hover:bg-gray-50 transition-colors cursor-pointer border-b border-gray-100 last:border-0',
                    index === selectedSuggestionIndex && 'bg-gray-50'
                  ]"
                  @click="closeSuggestions"
                >
                  <img :src="getSuggestionImageUrl(suggestion.image)" :alt="suggestion.name" class="w-12 h-12 object-cover rounded flex-shrink-0" />
                  <div class="flex-1 min-w-0">
                    <div class="font-medium text-gray-900 truncate">{{ suggestion.name }}</div>
                    <div class="text-sm text-gray-500 truncate">{{ suggestion.vendor }}</div>
                  </div>
                  <div class="text-sm font-semibold text-[#F68B1E] flex-shrink-0">{{ formatMoney(suggestion.price) }}</div>
                </Link>
                <Link
                  :href="`/products?search=${encodeURIComponent(searchQuery)}`"
                  class="flex items-center justify-center gap-2 py-3 px-4 text-sm font-semibold text-[#F68B1E] hover:bg-amber-50 transition-colors border-t border-gray-100"
                  @click="closeSuggestions"
                >
                  <i class="bi bi-search"></i>
                  View all results for "{{ searchQuery }}"
                </Link>
              </div>
            </div>
          </div>
        </div>

        <!-- Desktop: logo + search + filter (no categories in header) -->
        <div class="imart-header-inner hidden md:grid">
          <div class="imart-header-left">
            <Link href="/" class="imart-logo" aria-label="Home">
              <img :src="logoSrc" alt="Website Logo" class="imart-logo-img" />
            </Link>
            <nav class="hidden lg:flex items-center gap-6 text-[15px]">
              <Link href="/buyer/jobs" class="imart-navlink">Jobs</Link>
              <Link href="/vendor/register" class="imart-navlink">Become a seller</Link>
            </nav>
          </div>

          <div class="imart-header-center">
            <div class="imart-search relative">
              <input 
                v-model="searchQuery" 
                @input="handleSearchInput"
                @keydown="handleSearchKeydown"
                @focus="handleSearchFocus"
                @blur="handleSearchBlur"
                @keyup.enter="applyFilters"
                class="imart-search-input" 
                type="text" 
                placeholder="Search products, brands..." 
              />
              <button type="button" class="imart-search-btn" aria-label="Search" @click="applyFilters">
                <i class="bi bi-search"></i>
              </button>
              <!-- Loading Indicator -->
              <div v-if="isSearching" class="absolute top-full left-0 right-0 mt-1 bg-white rounded-lg shadow-xl border border-gray-200 z-50 p-3">
                <div class="flex items-center justify-center gap-2 text-gray-600">
                  <div class="w-4 h-4 border-2 border-[#F68B1E] border-t-transparent rounded-full animate-spin"></div>
                  <span class="text-sm">Searching...</span>
                </div>
              </div>
              <!-- Autocomplete Suggestions -->
              <div v-else-if="showSuggestions && searchSuggestions.length > 0" class="absolute top-full left-0 right-0 mt-1 bg-white rounded-lg shadow-xl border border-gray-200 z-50 max-h-80 overflow-y-auto">
                <Link
                  v-for="(suggestion, index) in searchSuggestions"
                  :key="suggestion.id"
                  :href="`/products/${suggestion.slug}`"
                  :class="[
                    'flex items-center gap-3 p-3 hover:bg-gray-50 transition-colors cursor-pointer border-b border-gray-100 last:border-0',
                    index === selectedSuggestionIndex && 'bg-gray-50'
                  ]"
                  @click="closeSuggestions"
                >
                  <img :src="getSuggestionImageUrl(suggestion.image)" :alt="suggestion.name" class="w-12 h-12 object-cover rounded flex-shrink-0" />
                  <div class="flex-1 min-w-0">
                    <div class="font-medium text-gray-900 truncate">{{ suggestion.name }}</div>
                    <div class="text-sm text-gray-500 truncate">{{ suggestion.vendor }}</div>
                  </div>
                  <div class="text-sm font-semibold text-[#F68B1E] flex-shrink-0">{{ formatMoney(suggestion.price) }}</div>
                </Link>
                <Link
                  :href="`/products?search=${encodeURIComponent(searchQuery)}`"
                  class="flex items-center justify-center gap-2 py-3 px-4 text-sm font-semibold text-[#F68B1E] hover:bg-amber-50 transition-colors border-t border-gray-100"
                  @click="closeSuggestions"
                >
                  <i class="bi bi-search"></i>
                  View all results for "{{ searchQuery }}"
                </Link>
              </div>
            </div>
          </div>

          <div class="imart-header-right">
            <button
              type="button"
              class="imart-header-filter-btn"
              aria-label="Open filters"
              @click="showSidebar = !showSidebar"
            >
              <SlidersHorizontal class="h-5 w-5" />
              <span v-if="activeFiltersCount > 0" class="imart-header-filter-badge">{{ activeFiltersCount }}</span>
            </button>
            <Link href="/contact" class="imart-navlink hidden md:inline">Support</Link>

            <!-- account -->
            <div class="relative">
              <button
                type="button"
                class="imart-iconstack"
                @mouseenter="openMenu('account')"
                @click.stop="showAccountMenu = !showAccountMenu; showCategoriesMenu = false; showLanguageMenu = false"
                aria-label="Account"
              >
                <span class="imart-iconchip">
                  <i class="bi bi-person"></i>
                </span>
                <span class="imart-iconlbl">Account</span>
              </button>
              <div
                class="relative"
                @mouseenter="openMenu('account')"
                @mouseleave="scheduleCloseMenu('account')"
              >
                <div v-if="showAccountMenu" class="flex gap-0 items-start" style="position: absolute; right: 0; top: 100%; margin-top: 8px; z-index: 1000;">
                  <!-- Browsing History Sidebar (Left) -->
                  <div 
                    v-if="isAuthenticated && browsingHistory.length > 0" 
                    class="w-80 bg-white dark:bg-gray-800 rounded-lg shadow-2xl border-2 border-orange-100 dark:border-gray-700 overflow-hidden flex flex-col"
                    style="border-top-right-radius: 0; border-bottom-right-radius: 0; border-right: none;"
                    @mouseenter="openMenu('account')"
                    @mouseleave="scheduleCloseMenu('account')"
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
                    <div class="overflow-y-auto flex-1" style="max-height: 500px;">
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
                                <i class="bi bi-image text-gray-400 text-xs"></i>
                              </div>
                            </div>
                            <div class="flex-1 min-w-0">
                              <p class="text-xs font-bold text-gray-900 dark:text-gray-100 truncate group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">{{ product.name }}</p>
                              <p class="text-xs font-extrabold text-orange-600 mt-0.5">
                                {{ formatCurrency(getMinPrice(product)) }}
                              </p>
                            </div>
                            <button 
                              @click.stop="addToCart(product)"
                              class="p-2 hover:bg-orange-100 dark:hover:bg-gray-600 rounded-lg transition-colors flex-shrink-0 opacity-0 group-hover:opacity-100"
                              title="Add to cart"
                            >
                              <i class="bi bi-cart3 text-orange-600 text-sm"></i>
                            </button>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <!-- Account Menu (Right) -->
                  <div class="imart-menu imart-menu-wide" :class="{ 'rounded-l-none': isAuthenticated && browsingHistory.length > 0 }" style="position: relative; z-index: 10;">
                  <!-- Not Logged In -->
                  <template v-if="!isAuthenticated">
                    <div class="imart-menu-header">
                      <div class="font-semibold text-gray-900">Account</div>
                    </div>
                    <Link href="/buyer/login" class="imart-menu-link">
                      <i class="bi bi-box-arrow-in-right mr-2 text-gray-700"></i> Login
                    </Link>
                    <Link href="/buyer/register" class="imart-menu-link">
                      <i class="bi bi-person-plus mr-2 text-gray-700"></i> Register
                    </Link>
                  </template>

                  <!-- Buyer Menu -->
                  <template v-else-if="userRole === 'buyer'">
                    <div class="imart-menu-header">
                      <div class="font-semibold text-gray-900">{{ userName || 'Account' }}</div>
                    </div>
                    <Link href="/buyer/orders" class="imart-menu-link">
                      <i class="bi bi-box-seam mr-2 text-gray-700"></i> Your orders
                    </Link>
                    <Link href="/buyer/ratings" class="imart-menu-link">
                      <i class="bi bi-star-half mr-2 text-gray-700"></i> Your reviews
                    </Link>
                    <Link href="/buyer/settings" class="imart-menu-link">
                      <i class="bi bi-person-badge mr-2 text-gray-700"></i> Your profile
                    </Link>
                    <Link :href="cartUrl" class="imart-menu-link">
                      <i class="bi bi-ticket-perforated mr-2 text-gray-700"></i> Coupons &amp; offers
                    </Link>
                    <Link href="/buyer/wallet" class="imart-menu-link">
                      <i class="bi bi-credit-card mr-2 text-gray-700"></i> Credit balance
                    </Link>
                    <Link href="/" class="imart-menu-link">
                      <i class="bi bi-heart mr-2 text-gray-700"></i> Followed stores
                    </Link>
                    <Link href="/buyer/compare" class="imart-menu-link">
                      <span class="flex items-center justify-between">
                        <span class="inline-flex items-center">
                          <i class="bi bi-arrow-left-right mr-2 text-gray-700"></i> Compare
                        </span>
                        <span v-if="compareCount > 0" class="imart-pillbadge">{{ compareCount }}</span>
                      </span>
                    </Link>
                    <Link href="/buyer/history" class="imart-menu-link">
                      <i class="bi bi-clock-history mr-2 text-gray-700"></i> Browsing history
                    </Link>
                    <Link href="/buyer/addresses" class="imart-menu-link">
                      <i class="bi bi-geo-alt mr-2 text-gray-700"></i> Addresses
                    </Link>
                    <Link href="/buyer/settings/privacy" class="imart-menu-link">
                      <i class="bi bi-shield-lock mr-2 text-gray-700"></i> Account security
                    </Link>
                    <Link href="/buyer/settings/privacy" class="imart-menu-link">
                      <i class="bi bi-key mr-2 text-gray-700"></i> Permissions
                    </Link>
                    <Link href="/buyer/notifications" class="imart-menu-link">
                      <i class="bi bi-bell mr-2 text-gray-700"></i> Notifications
                    </Link>
                    <div class="border-t border-black/5 mt-2"></div>
                    <button @click="router.post(logoutRoute)" class="imart-menu-link text-red-600 hover:text-red-700 w-full text-left">
                      <i class="bi bi-box-arrow-right mr-2"></i> Sign out
                    </button>
                  </template>

                  <!-- Vendor Menu -->
                  <template v-else-if="userRole === 'vendor'">
                    <div class="imart-menu-header">
                      <div class="font-semibold text-gray-900">{{ userName || 'Vendor Account' }}</div>
                    </div>
                    <Link href="/vendor" class="imart-menu-link">
                      <i class="bi bi-speedometer2 mr-2 text-gray-700"></i> Dashboard
                    </Link>
                    <Link href="/vendor/products" class="imart-menu-link">
                      <i class="bi bi-box-seam mr-2 text-gray-700"></i> Products
                    </Link>
                    <Link href="/vendor/orders" class="imart-menu-link">
                      <i class="bi bi-cart-check mr-2 text-gray-700"></i> Orders
                    </Link>
                    <Link href="/vendor/analytics" class="imart-menu-link">
                      <i class="bi bi-graph-up mr-2 text-gray-700"></i> Analytics
                    </Link>
                    <Link href="/vendor/profile" class="imart-menu-link">
                      <i class="bi bi-person-badge mr-2 text-gray-700"></i> Profile Settings
                    </Link>
                    <Link href="/vendor/messages/support-tickets" class="imart-menu-link">
                      <i class="bi bi-headset mr-2 text-gray-700"></i> Support
                    </Link>
                    <div class="border-t border-black/5 mt-2"></div>
                    <div class="px-4 py-2 bg-orange-50 dark:bg-orange-900/20 border-b border-black/5">
                      <p class="text-xs font-semibold text-orange-700 dark:text-orange-300 mb-2">Shop as Buyer</p>
                    </div>
                    <Link :href="cartUrl" class="imart-menu-link">
                      <i class="bi bi-cart3 mr-2 text-orange-600"></i> My Cart
                    </Link>
                    <Link href="/buyer/orders" class="imart-menu-link">
                      <i class="bi bi-bag-check mr-2 text-orange-600"></i> My Purchases
                    </Link>
                    <Link href="/buyer/favorites" class="imart-menu-link">
                      <i class="bi bi-heart mr-2 text-orange-600"></i> My Wishlist
                    </Link>
                    <div class="border-t border-black/5 mt-2"></div>
                    <button @click="router.post(logoutRoute)" class="imart-menu-link text-red-600 hover:text-red-700 w-full text-left">
                      <i class="bi bi-box-arrow-right mr-2"></i> Sign out
                    </button>
                  </template>

                  <!-- Admin Menu -->
                  <template v-else-if="userRole === 'admin'">
                    <div class="imart-menu-header">
                      <div class="font-semibold text-gray-900">{{ userName || 'Admin Account' }}</div>
                    </div>
                    <Link href="/admin" class="imart-menu-link">
                      <i class="bi bi-speedometer2 mr-2 text-gray-700"></i> Dashboard
                    </Link>
                    <Link href="/admin/products" class="imart-menu-link">
                      <i class="bi bi-box-seam mr-2 text-gray-700"></i> Products
                    </Link>
                    <Link href="/admin/orders" class="imart-menu-link">
                      <i class="bi bi-cart-check mr-2 text-gray-700"></i> Orders
                    </Link>
                    <Link href="/admin/vendors" class="imart-menu-link">
                      <i class="bi bi-shop mr-2 text-gray-700"></i> Vendors
                    </Link>
                    <Link href="/admin/buyers" class="imart-menu-link">
                      <i class="bi bi-people mr-2 text-gray-700"></i> Buyers
                    </Link>
                    <Link href="/admin/settings" class="imart-menu-link">
                      <i class="bi bi-gear mr-2 text-gray-700"></i> Settings
                    </Link>
                    <div class="border-t border-black/5 mt-2"></div>
                    <button @click="router.post(logoutRoute)" class="imart-menu-link text-red-600 hover:text-red-700 w-full text-left">
                      <i class="bi bi-box-arrow-right mr-2"></i> Sign out
                    </button>
                  </template>

                  <!-- Logistics Menu -->
                  <template v-else-if="userRole === 'logistics'">
                    <div class="imart-menu-header">
                      <div class="font-semibold text-gray-900">{{ userName || 'Logistics Account' }}</div>
                    </div>
                    <Link href="/logistics" class="imart-menu-link">
                      <i class="bi bi-speedometer2 mr-2 text-gray-700"></i> Dashboard
                    </Link>
                    <Link href="/logistics/orders" class="imart-menu-link">
                      <i class="bi bi-truck mr-2 text-gray-700"></i> Orders
                    </Link>
                    <Link href="/logistics/disputes" class="imart-menu-link">
                      <i class="bi bi-exclamation-triangle mr-2 text-gray-700"></i> Disputes
                    </Link>
                    <Link href="/logistics/settings" class="imart-menu-link">
                      <i class="bi bi-gear mr-2 text-gray-700"></i> Settings
                    </Link>
                    <div class="border-t border-black/5 mt-2"></div>
                    <div class="px-4 py-2 bg-orange-50 dark:bg-orange-900/20 border-b border-black/5">
                      <p class="text-xs font-semibold text-orange-700 dark:text-orange-300 mb-2">Shop as Buyer</p>
                    </div>
                    <Link :href="cartUrl" class="imart-menu-link">
                      <i class="bi bi-cart3 mr-2 text-orange-600"></i> My Cart
                    </Link>
                    <Link href="/buyer/orders" class="imart-menu-link">
                      <i class="bi bi-bag-check mr-2 text-orange-600"></i> My Purchases
                    </Link>
                    <Link href="/buyer/favorites" class="imart-menu-link">
                      <i class="bi bi-heart mr-2 text-orange-600"></i> My Wishlist
                    </Link>
                    <div class="border-t border-black/5 mt-2"></div>
                    <button @click="router.post(logoutRoute)" class="imart-menu-link text-red-600 hover:text-red-700 w-full text-left">
                      <i class="bi bi-box-arrow-right mr-2"></i> Sign out
                    </button>
                  </template>
                  </div>
                </div>
              </div>
            </div>

            <!-- Wishlist -->
            <Link href="/buyer/favorites" class="imart-iconstack" aria-label="Wishlist">
              <span class="imart-iconchip relative">
                <i class="bi bi-heart"></i>
                <span v-if="wishlistCount > 0" class="imart-badge imart-badge--wish">{{ wishlistCount }}</span>
              </span>
              <span class="imart-iconlbl">Wishlist</span>
            </Link>

            <!-- cart -->
            <Link :href="cartUrl" class="imart-iconstack relative" aria-label="Cart" @click="handleCartClick">
              <span class="imart-iconchip relative">
                <i class="bi bi-cart3"></i>
                <span v-if="cartCountLocal > 0" class="imart-badge imart-badge--cart">{{ cartCountLocal }}</span>
              </span>
              <span class="imart-iconlbl">Cart</span>
            </Link>
          </div>
        </div>
      </div>
    </header>

    <!-- Products page hero: approved banners only (admin or vendor, approved by admin). Full viewport width on desktop. -->
    <section
      v-if="bannerSlides.length > 0"
      ref="productsHeroRef"
      class="relative overflow-hidden w-full h-52 md:h-60 lg:h-72 bg-gray-100"
    >
      <div
        v-for="(slide, index) in bannerSlides"
        :key="slide.id"
        :class="[
          'absolute inset-0 transition-opacity duration-700',
          currentBannerSlide === index ? 'opacity-100 z-10' : 'opacity-0 z-0'
        ]"
      >
        <!-- Customizer-built banner: scale to cover full section width and height -->
        <template v-if="slide.hasCustomizer && slide.banner_config">
          <div class="w-full h-full flex items-center justify-center overflow-hidden bg-gray-100">
            <div
              class="h-full w-full flex items-center justify-center overflow-hidden"
              style="min-width: 0; min-height: 0;"
            >
              <div
                class="flex-shrink-0 origin-center"
                :style="{
                  width: isMobileView ? slide.slot_mobile_width + 'px' : slide.slot_desktop_width + 'px',
                  height: isMobileView ? slide.slot_mobile_height + 'px' : slide.slot_desktop_height + 'px',
                  transform: `scale(${getProductsBannerScale(slide)})`,
                }"
              >
                <BannerDesignPreview
                  :config="slide.banner_config"
                  :background-image-url="isMobileView ? (slide.mobile_image || slide.desktop_image) : slide.desktop_image"
                  :background-color="isMobileView ? (slide.backgroundColorMobile || slide.backgroundColor) : slide.backgroundColor"
                  :mode="isMobileView ? 'mobile' : 'desktop'"
                  :width="(isMobileView ? slide.slot_mobile_width : slide.slot_desktop_width) + 'px'"
                  :height="(isMobileView ? slide.slot_mobile_height : slide.slot_desktop_height) + 'px'"
                  class="rounded-none border-0 shadow-none block"
                />
              </div>
            </div>
          </div>
        </template>
        <!-- Image-only banner -->
        <template v-else>
          <Link :href="slide.button_link || '/products'" class="block w-full h-full">
            <img
              :src="slide.desktop_image"
              :alt="slide.title || 'Banner'"
              class="hidden md:block w-full h-full object-cover"
            />
            <img
              :src="slide.mobile_image || slide.desktop_image"
              :alt="slide.title || 'Banner'"
              class="md:hidden w-full h-full object-cover"
            />
          </Link>
        </template>
      </div>
      <!-- Slider dots -->
      <div v-if="bannerSlides.length > 1" class="absolute bottom-2 left-1/2 -translate-x-1/2 z-20 flex gap-2">
        <button
          v-for="(slide, idx) in bannerSlides"
          :key="`dot-${slide.id}`"
          @click="currentBannerSlide = idx"
          :class="[
            'w-2 h-2 rounded-full transition-all duration-300',
            currentBannerSlide === idx ? 'bg-white w-8 shadow-lg' : 'bg-white/50 hover:bg-white/75'
          ]"
          :aria-label="`Go to slide ${idx + 1}`"
        />
      </div>
    </section>

    <!-- Toolbar - Full Width Background -->
    <div class="w-full py-2" style="background: linear-gradient(135deg, #fff5f0 0%, #ffe8d6 25%, #ffddd0 50%, #ffe8d6 75%, #fff5f0 100%);">
      <div class="relative overflow-hidden rounded-2xl mb-4 p-2 mx-auto px-6 lg:px-8" style="max-width: 1400px;">
        <!-- Decorative Background Pattern -->
        <div class="absolute inset-0 opacity-30">
          <div class="absolute top-0 left-0 w-64 h-64 bg-orange-200 rounded-full blur-3xl -translate-x-1/2 -translate-y-1/2"></div>
          <div class="absolute bottom-0 right-0 w-80 h-80 bg-red-200 rounded-full blur-3xl translate-x-1/2 translate-y-1/2"></div>
          <div class="absolute top-1/2 left-1/2 w-72 h-72 bg-yellow-200 rounded-full blur-3xl -translate-x-1/2 -translate-y-1/2"></div>
        </div>
        
        <div class="relative z-10 flex flex-row flex-nowrap items-center justify-start gap-3 sm:gap-4 px-4 lg:px-6 overflow-x-auto min-h-[44px]">
          <!-- View + Sort + Show in one line; labels hidden below md so it fits -->
          <div class="flex items-center gap-2 sm:gap-3 flex-shrink-0">
            <span class="text-xs font-bold text-gray-800 whitespace-nowrap hidden md:inline">View:</span>
            <div class="flex gap-1.5 bg-white/90 backdrop-blur-sm p-1 rounded-xl border border-orange-200/60">
              <button
                @click="setViewMode('grid')"
                :class="[
                  'px-2 sm:px-3 py-1.5 rounded-lg transition-all duration-300 font-semibold text-xs flex items-center gap-1.5 whitespace-nowrap',
                  viewMode === 'grid' 
                    ? 'bg-gradient-to-r from-orange-500 to-red-500 text-white transform scale-105' 
                    : 'text-gray-700 hover:text-orange-600 hover:bg-orange-50/50'
                ]"
              >
                <Grid3x3 class="h-3.5 w-3.5" />
                <span class="hidden sm:inline">Grid</span>
              </button>
              <button
                @click="setViewMode('list')"
                :class="[
                  'px-2 sm:px-3 py-1.5 rounded-lg transition-all duration-300 font-semibold text-xs flex items-center gap-1.5 whitespace-nowrap',
                  viewMode === 'list' 
                    ? 'bg-gradient-to-r from-orange-500 to-red-500 text-white transform scale-105' 
                    : 'text-gray-700 hover:text-orange-600 hover:bg-orange-50/50'
                ]"
              >
                <List class="h-3.5 w-3.5" />
                <span class="hidden sm:inline">List</span>
              </button>
            </div>
          </div>

          <div class="flex items-center gap-2 sm:gap-3 flex-shrink-0">
            <span class="text-xs font-bold text-gray-800 whitespace-nowrap hidden md:inline">Sort:</span>
            <select
              v-model="sortBy"
              class="px-2 sm:px-3 py-1.5 rounded-lg text-xs font-semibold bg-white/90 backdrop-blur-sm border border-orange-200/60 text-gray-800 focus:ring-2 focus:ring-orange-400 focus:border-orange-400 min-w-[100px] sm:min-w-[140px] transition-all hover:bg-white hover:border-orange-300 flex-shrink-0"
              title="Sort by"
            >
              <option value="newest">Newest First</option>
              <option value="price_low">Price: Low to High</option>
              <option value="price_high">Price: High to Low</option>
              <option value="name_asc">Name: A to Z</option>
              <option value="name_desc">Name: Z to A</option>
              <option value="rating">Highest Rated</option>
            </select>
          </div>

          <div class="flex items-center gap-2 sm:gap-3 flex-shrink-0">
            <span class="text-xs font-bold text-gray-800 whitespace-nowrap hidden md:inline">Show:</span>
            <select
              v-model="perPage"
              class="px-2 sm:px-3 py-1.5 rounded-lg text-xs font-semibold bg-white/90 backdrop-blur-sm border border-orange-200/60 text-gray-800 focus:ring-2 focus:ring-orange-400 focus:border-orange-400 transition-all hover:bg-white hover:border-orange-300 flex-shrink-0"
              title="Show per page"
            >
              <option value="12">12</option>
              <option value="24">24</option>
              <option value="48">48</option>
              <option value="96">96</option>
            </select>
          </div>
        </div>
      </div>
    </div>

    <div class="imart-container py-4">
      <div class="flex flex-col lg:flex-row gap-6 relative">
        <!-- Desktop Backdrop Overlay -->
        <div 
          v-if="showSidebar"
          @click="showSidebar = false"
          class="fixed inset-0 bg-black/30 z-40"
        ></div>
        
        <!-- Sidebar Filters - Right Side Modal -->
        <aside 
          :class="[
            'fixed top-0 right-0 h-full w-full md:w-96 z-50 bg-white shadow-2xl transform transition-transform duration-300 ease-in-out overflow-y-auto',
            showSidebar ? 'translate-x-0' : 'translate-x-full'
          ]"
        >
          <div class="bg-gradient-to-br from-white via-orange-50/30 to-red-50/30 h-full p-6">
            <!-- Header -->
            <div class="flex items-center justify-between mb-6 pb-4 border-b-2 border-orange-100 sticky top-0 bg-white/95 backdrop-blur-sm z-10 -mx-6 px-6">
              <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-orange-500 via-orange-600 to-red-500 flex items-center justify-center shadow-lg shadow-orange-500/30">
                  <SlidersHorizontal class="h-6 w-6 text-white" />
                </div>
                <div>
                  <h2 class="text-lg font-black text-gray-900 leading-tight">Filters</h2>
                  <p v-if="activeFiltersCount > 0" class="text-xs text-orange-600 font-semibold mt-0.5">
                    {{ activeFiltersCount }} active
                  </p>
                </div>
              </div>
              <div class="flex items-center gap-2">
                <button
                  v-if="hasActiveFilters"
                  @click="clearFilters"
                  class="text-xs text-orange-600 hover:text-red-600 font-bold flex items-center gap-1.5 px-3 py-1.5 rounded-lg hover:bg-orange-50 transition-all"
                >
                  <X class="h-4 w-4" />
                  Clear
                </button>
                <!-- Close button -->
                <button
                  @click="showSidebar = false"
                  class="flex items-center justify-center w-10 h-10 rounded-lg hover:bg-orange-50 text-gray-600 hover:text-orange-600 transition-all"
                  aria-label="Close filters"
                >
                  <X class="h-5 w-5" />
                </button>
              </div>
            </div>

            <div class="space-y-3 overflow-y-auto custom-scrollbar" style="max-height: calc(100vh - 180px);">
              <!-- Category Filter -->
              <div class="bg-gradient-to-br from-white to-orange-50/40 rounded-xl p-4 border-2 border-orange-100/60 shadow-md hover:shadow-lg hover:border-orange-200 transition-all duration-200">
                <button
                  @click="showCategoryFilters = !showCategoryFilters"
                  class="w-full flex items-center justify-between text-sm font-bold text-gray-900 mb-0 hover:text-orange-600 transition-colors"
                >
                  <span class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-orange-100 flex items-center justify-center">
                      <Tag class="h-4 w-4 text-orange-600" />
                    </div>
                    <span>Category</span>
                  </span>
                  <ChevronDown :class="['h-4 w-4 text-gray-400 transition-transform duration-200', showCategoryFilters ? 'rotate-180' : '']" />
                </button>
                <div v-show="showCategoryFilters" class="mt-3 pt-3 border-t border-orange-100 space-y-1.5">
                  <label class="flex items-center cursor-pointer group px-2 py-1.5 rounded-lg hover:bg-orange-50 transition-colors">
                    <input
                      v-model="selectedCategory"
                      type="radio"
                      value=""
                      class="mr-2.5 w-4 h-4 text-orange-600 focus:ring-orange-500 cursor-pointer"
                    />
                    <span class="text-sm font-medium text-gray-700 group-hover:text-orange-600 transition-colors">All Categories</span>
                  </label>
                  <label
                    v-for="category in categories"
                    :key="category.id"
                    class="flex items-center cursor-pointer group px-2 py-1.5 rounded-lg hover:bg-orange-50 transition-colors"
                  >
                    <input
                      v-model="selectedCategory"
                      type="radio"
                      :value="category.id"
                      class="mr-2.5 w-4 h-4 text-orange-600 focus:ring-orange-500 cursor-pointer"
                    />
                    <span class="text-sm font-medium text-gray-700 group-hover:text-orange-600 transition-colors flex-1">
                      {{ category.name }}
                    </span>
                    <span class="text-xs font-semibold text-gray-400 ml-2 bg-gray-100 px-1.5 py-0.5 rounded">{{ category.products_count }}</span>
                  </label>
                </div>
              </div>

              <!-- Price Range -->
              <div class="bg-gradient-to-br from-white to-green-50/40 rounded-xl p-4 border-2 border-green-100/60 shadow-md hover:shadow-lg hover:border-green-200 transition-all duration-200">
                <button
                  @click="showPriceFilters = !showPriceFilters"
                  class="w-full flex items-center justify-between text-sm font-bold text-gray-900 mb-0 hover:text-orange-600 transition-colors"
                >
                  <span class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-green-100 flex items-center justify-center">
                      <DollarSign class="h-4 w-4 text-green-600" />
                    </div>
                    <span>Price Range</span>
                  </span>
                  <ChevronDown :class="['h-4 w-4 text-gray-400 transition-transform duration-200', showPriceFilters ? 'rotate-180' : '']" />
                </button>
                <div v-show="showPriceFilters" class="mt-3 pt-3 border-t border-orange-100 space-y-3">
                  <div class="flex gap-2">
                    <div class="flex-1">
                      <label class="block text-xs font-semibold text-gray-600 mb-1.5">Min Price</label>
                      <input
                        v-model.number="minPrice"
                        type="number"
                        :min="priceRange.min"
                        :max="priceRange.max"
                        class="w-full px-3 py-2 border-2 border-gray-200 rounded-lg text-sm font-medium focus:ring-2 focus:ring-orange-500 focus:border-orange-500 bg-white"
                        placeholder="₦0"
                      />
                    </div>
                    <div class="flex-1">
                      <label class="block text-xs font-semibold text-gray-600 mb-1.5">Max Price</label>
                      <input
                        v-model.number="maxPrice"
                        type="number"
                        :min="priceRange.min"
                        :max="priceRange.max"
                        class="w-full px-3 py-2 border-2 border-gray-200 rounded-lg text-sm font-medium focus:ring-2 focus:ring-orange-500 focus:border-orange-500 bg-white"
                        placeholder="₦0"
                      />
                    </div>
                  </div>
                  <div class="bg-orange-50 border border-orange-200 rounded-lg px-3 py-2 text-center">
                    <span class="text-xs font-bold text-orange-700">
                      {{ formatPrice(minPrice) }} - {{ formatPrice(maxPrice) }}
                    </span>
                  </div>
                </div>
              </div>

              <!-- Rating Filter -->
              <div class="bg-gradient-to-br from-white to-yellow-50/40 rounded-xl p-4 border-2 border-yellow-100/60 shadow-md hover:shadow-lg hover:border-yellow-200 transition-all duration-200">
                <button
                  @click="showRatingFilters = !showRatingFilters"
                  class="w-full flex items-center justify-between text-sm font-bold text-gray-900 mb-0 hover:text-orange-600 transition-colors"
                >
                  <span class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-yellow-100 flex items-center justify-center">
                      <StarIcon class="h-4 w-4 text-yellow-600" />
                    </div>
                    <span>Rating</span>
                  </span>
                  <ChevronDown :class="['h-4 w-4 text-gray-400 transition-transform duration-200', showRatingFilters ? 'rotate-180' : '']" />
                </button>
                <div v-show="showRatingFilters" class="mt-3 pt-3 border-t border-orange-100 space-y-1.5">
                  <label class="flex items-center cursor-pointer group px-2 py-1.5 rounded-lg hover:bg-orange-50 transition-colors">
                    <input
                      v-model="minRating"
                      type="radio"
                      value=""
                      class="mr-2.5 w-4 h-4 text-orange-600 focus:ring-orange-500 cursor-pointer"
                    />
                    <span class="text-sm font-medium text-gray-700 group-hover:text-orange-600 transition-colors">Any Rating</span>
                  </label>
                  <label
                    v-for="rating in [4, 3, 2, 1]"
                    :key="rating"
                    class="flex items-center cursor-pointer group px-2 py-1.5 rounded-lg hover:bg-orange-50 transition-colors"
                  >
                    <input
                      v-model="minRating"
                      type="radio"
                      :value="rating"
                      class="mr-2.5 w-4 h-4 text-orange-600 focus:ring-orange-500 cursor-pointer"
                    />
                    <div class="flex items-center gap-1.5">
                      <Star v-for="i in 5" :key="i" :class="['h-3.5 w-3.5', i <= rating ? 'fill-yellow-400 text-yellow-400' : 'text-gray-300']" />
                      <span class="text-sm font-medium text-gray-700 group-hover:text-orange-600 transition-colors ml-1">& Up</span>
                    </div>
                  </label>
                </div>
              </div>

              <!-- Quick Filters -->
              <div class="bg-gradient-to-br from-white to-orange-50/40 rounded-xl p-4 border-2 border-orange-100/60 shadow-md hover:shadow-lg hover:border-orange-200 transition-all duration-200">
                <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Quick Filters</h3>
                <div class="space-y-2">
                  <!-- Availability Filter -->
                  <label class="flex items-center cursor-pointer group p-2.5 rounded-lg hover:bg-orange-50 transition-colors border border-transparent hover:border-orange-200">
                    <input
                      v-model="inStockOnly"
                      type="checkbox"
                      class="mr-2.5 w-4 h-4 text-orange-600 focus:ring-orange-500 cursor-pointer rounded"
                    />
                    <div class="flex items-center gap-2 flex-1">
                      <Package class="h-4 w-4 text-gray-500" />
                      <span class="text-sm font-semibold text-gray-700 group-hover:text-orange-600 transition-colors">In Stock Only</span>
                    </div>
                  </label>

                  <!-- Discount Filter -->
                  <label class="flex items-center cursor-pointer group p-2.5 rounded-lg hover:bg-orange-50 transition-colors border border-transparent hover:border-orange-200">
                    <input
                      v-model="hasDiscountOnly"
                      type="checkbox"
                      class="mr-2.5 w-4 h-4 text-orange-600 focus:ring-orange-500 cursor-pointer rounded"
                    />
                    <div class="flex items-center gap-2 flex-1">
                      <TrendingDown class="h-4 w-4 text-green-500" />
                      <span class="text-sm font-semibold text-gray-700 group-hover:text-orange-600 transition-colors">On Sale</span>
                    </div>
                  </label>

                  <!-- Featured Filter -->
                  <label class="flex items-center cursor-pointer group p-2.5 rounded-lg hover:bg-orange-50 transition-colors border border-transparent hover:border-orange-200">
                    <input
                      v-model="featuredOnly"
                      type="checkbox"
                      class="mr-2.5 w-4 h-4 text-orange-600 focus:ring-orange-500 cursor-pointer rounded"
                    />
                    <div class="flex items-center gap-2 flex-1">
                      <Sparkles class="h-4 w-4 text-yellow-500" />
                      <span class="text-sm font-semibold text-gray-700 group-hover:text-orange-600 transition-colors">Featured Only</span>
                    </div>
                  </label>
                </div>
              </div>

              <!-- Brand Filter -->
              <div v-if="brands.length > 0" class="bg-gradient-to-br from-white to-blue-50/40 rounded-xl p-4 border-2 border-blue-100/60 shadow-md hover:shadow-lg hover:border-blue-200 transition-all duration-200">
                <button
                  @click="showBrandFilters = !showBrandFilters"
                  class="w-full flex items-center justify-between text-sm font-bold text-gray-900 mb-0 hover:text-orange-600 transition-colors"
                >
                  <span class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center">
                      <Store class="h-4 w-4 text-blue-600" />
                    </div>
                    <span>Brand</span>
                  </span>
                  <ChevronDown :class="['h-4 w-4 text-gray-400 transition-transform duration-200', showBrandFilters ? 'rotate-180' : '']" />
                </button>
                <div v-show="showBrandFilters" class="mt-3 pt-3 border-t border-orange-100 space-y-1.5 max-h-48 overflow-y-auto">
                  <label class="flex items-center cursor-pointer group px-2 py-1.5 rounded-lg hover:bg-orange-50 transition-colors">
                    <input
                      v-model="selectedBrand"
                      type="radio"
                      value=""
                      class="mr-2.5 w-4 h-4 text-orange-600 focus:ring-orange-500 cursor-pointer"
                    />
                    <span class="text-sm font-medium text-gray-700 group-hover:text-orange-600 transition-colors">All Brands</span>
                  </label>
                  <label
                    v-for="brand in brands.slice(0, 20)"
                    :key="brand"
                    class="flex items-center cursor-pointer group px-2 py-1.5 rounded-lg hover:bg-orange-50 transition-colors"
                  >
                    <input
                      v-model="selectedBrand"
                      type="radio"
                      :value="brand"
                      class="mr-2.5 w-4 h-4 text-orange-600 focus:ring-orange-500 cursor-pointer"
                    />
                    <span class="text-sm font-medium text-gray-700 group-hover:text-orange-600 transition-colors">{{ brand }}</span>
                  </label>
                </div>
              </div>

              <!-- Vendor Filter -->
              <div v-if="vendors.length > 0" class="bg-gradient-to-br from-white to-purple-50/40 rounded-xl p-4 border-2 border-purple-100/60 shadow-md hover:shadow-lg hover:border-purple-200 transition-all duration-200">
                <button
                  @click="showVendorFilters = !showVendorFilters"
                  class="w-full flex items-center justify-between text-sm font-bold text-gray-900 mb-0 hover:text-orange-600 transition-colors"
                >
                  <span class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-purple-100 flex items-center justify-center">
                      <Store class="h-4 w-4 text-purple-600" />
                    </div>
                    <span>Vendor</span>
                  </span>
                  <ChevronDown :class="['h-4 w-4 text-gray-400 transition-transform duration-200', showVendorFilters ? 'rotate-180' : '']" />
                </button>
                <div v-show="showVendorFilters" class="mt-3 pt-3 border-t border-orange-100 space-y-1.5 max-h-48 overflow-y-auto">
                  <label class="flex items-center cursor-pointer group px-2 py-1.5 rounded-lg hover:bg-orange-50 transition-colors">
                    <input
                      v-model="selectedVendor"
                      type="radio"
                      value=""
                      class="mr-2.5 w-4 h-4 text-orange-600 focus:ring-orange-500 cursor-pointer"
                    />
                    <span class="text-sm font-medium text-gray-700 group-hover:text-orange-600 transition-colors">All Vendors</span>
                  </label>
                  <label
                    v-for="vendor in vendors.slice(0, 20)"
                    :key="vendor.id"
                    class="flex items-center cursor-pointer group px-2 py-1.5 rounded-lg hover:bg-orange-50 transition-colors"
                  >
                    <input
                      v-model="selectedVendor"
                      type="radio"
                      :value="vendor.id"
                      class="mr-2.5 w-4 h-4 text-orange-600 focus:ring-orange-500 cursor-pointer"
                    />
                    <span class="text-sm font-medium text-gray-700 group-hover:text-orange-600 transition-colors">{{ vendor.store_name }}</span>
                  </label>
                </div>
              </div>

              <!-- Product Type -->
              <div class="bg-gradient-to-br from-white to-indigo-50/40 rounded-xl p-4 border-2 border-indigo-100/60 shadow-md hover:shadow-lg hover:border-indigo-200 transition-all duration-200">
                <label class="block text-sm font-bold text-gray-900 mb-3 flex items-center gap-2.5">
                  <div class="w-8 h-8 rounded-lg bg-indigo-100 flex items-center justify-center">
                    <Package class="h-4 w-4 text-indigo-600" />
                  </div>
                  <span>Product Type</span>
                </label>
                <select
                  v-model="selectedType"
                  class="w-full px-3 py-2.5 border-2 border-gray-200 rounded-lg text-sm font-medium focus:ring-2 focus:ring-orange-500 focus:border-orange-500 bg-white hover:border-orange-300 transition-colors"
                >
                  <option value="">All Types</option>
                  <option value="simple">Simple</option>
                  <option value="variable">Variable</option>
                  <option value="virtual">Virtual</option>
                </select>
              </div>
            </div>
          </div>
        </aside>

        <!-- Main Content -->
        <div class="w-full">
          <!-- Products Grid/List -->
          <div v-if="products.data && products.data.length > 0">
            <div
              v-if="viewMode === 'grid'"
              class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-4"
            >
              <div 
                v-for="product in products.data"
                :key="product.id"
                class="group relative bg-white dark:bg-gray-800 rounded-lg shadow-md hover:shadow-xl transition-all duration-300 overflow-hidden border border-gray-200 dark:border-gray-700"
              >
                <Link :href="productUrl(product)" class="block">
                  <!-- Product Image -->
                  <div 
                    class="relative overflow-hidden bg-gray-100 dark:bg-gray-700 aspect-square"
                    @mouseenter="hoveredProductId = product.id"
                    @mouseleave="hoveredProductId = null"
                  >
                    <img 
                      :src="product.images && product.images.length > 0 ? (product.images[0].startsWith('http') || product.images[0].startsWith('/storage/') ? product.images[0] : `/storage/${product.images[0]}`) : '/placeholder-product.jpg'"
                      :alt="product.name" 
                      class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                    />
                    <div v-if="product.is_promoted" class="absolute top-2 left-2 z-20 bg-[#F68B1E] text-white px-2 py-1 rounded text-xs font-medium flex items-center gap-1 shadow-md">
                      <i class="bi bi-star-fill text-[10px]"></i>
                      <span>PROMOTED</span>
                    </div>
                    <div v-if="product.is_sponsored" class="absolute top-2 z-20 text-white px-2 py-1 rounded text-xs font-medium flex items-center gap-1 shadow-md bg-indigo-600" :class="product.is_promoted ? 'left-2 mt-6' : 'left-2'">
                      <i class="bi bi-megaphone-fill text-[10px]"></i>
                      <span>ADS</span>
                    </div>
                    <div v-if="getDiscountPercentage(product) > 0" class="absolute top-2 right-2 z-20 bg-red-600 text-white px-2 py-1 rounded text-xs font-medium flex items-center gap-1 shadow-md">
                      <i class="bi bi-tag-fill text-[10px]"></i>
                      <span>{{ getDiscountPercentage(product) }}% OFF</span>
                    </div>
                    <!-- Variable Product Variations Badge -->
                    <div 
                      v-if="product.type === 'variable' && product.variations && product.variations.length > 0 && hoveredProductId === product.id"
                      class="absolute bottom-0 left-0 right-0 z-30 bg-black/80 backdrop-blur-sm text-white px-3 py-1.5 text-xs font-medium transition-all duration-200"
                    >
                      <div class="text-center text-white/90">
                        {{ getAllVariationValues(product) }}
                      </div>
                    </div>
                  </div>

                  <!-- Product Info -->
                  <div class="p-3 space-y-2">
                    <!-- Product Name -->
                    <h3 class="font-normal text-gray-900 dark:text-white text-sm line-clamp-2 min-h-[2.5rem]">
                      {{ product.name }}
                    </h3>

                    <!-- Vendor Name -->
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                      {{ product.vendor?.store_name || 'N/A' }}
                    </p>

                    <!-- Rating -->
                    <div v-if="product.average_rating && product.average_rating > 0" class="flex items-center gap-1 mb-1">
                      <div class="flex items-center">
                        <Star
                          v-for="i in 5"
                          :key="i"
                          :class="[
                            'h-3 w-3',
                            i <= Math.round(product.average_rating)
                              ? 'text-yellow-400 fill-yellow-400'
                              : 'text-gray-300'
                          ]"
                        />
                      </div>
                      <span class="text-xs text-gray-600 dark:text-gray-400">
                        {{ product.average_rating.toFixed(1) }} ({{ product.total_reviews || 0 }})
                      </span>
                    </div>

                    <!-- Price -->
                    <div class="flex items-baseline gap-2">
                      <div class="text-lg font-semibold text-red-600 dark:text-red-500">
                        {{ getPriceDisplay(product) }}
                      </div>
                      <div v-if="getOriginalPriceDisplay(product)" class="text-xs text-gray-500 dark:text-gray-400 line-through">
                        {{ getOriginalPriceDisplay(product) }}
                      </div>
                    </div>

                    <!-- Stock Status -->
                    <div v-if="getStockQuantity(product) <= 0" class="text-xs text-red-500 font-medium">
                      Out of Stock
                    </div>
                    <div v-else-if="getStockQuantity(product) < 10" class="text-xs text-orange-500 font-normal">
                      Only {{ getStockQuantity(product) }} left!
                    </div>
                  </div>
                </Link>
              </div>
            </div>

            <div v-else class="space-y-6">
              <div
                v-for="product in products.data"
                :key="product.id"
                class="group relative bg-white rounded-2xl border border-gray-200 hover:border-orange-300 shadow-sm hover:shadow-md transition-all duration-300 overflow-hidden"
              >
                <div class="p-6 flex flex-col lg:flex-row gap-6">
                  <!-- Product Image -->
                  <Link :href="productUrl(product)" class="flex-shrink-0">
                    <div class="relative w-full lg:w-80 h-64 lg:h-80 overflow-hidden rounded-xl bg-gray-100 group-hover:scale-105 transition-transform duration-300">
                      <img
                        :src="product.images && product.images.length > 0 ? (product.images[0].startsWith('http') || product.images[0].startsWith('/storage/') ? product.images[0] : `/storage/${product.images[0]}`) : '/placeholder-product.jpg'"
                        :alt="product.name"
                        class="w-full h-full object-cover"
                      />
                      <!-- Badges -->
                      <div class="absolute top-3 left-3 flex flex-col gap-2">
                        <div v-if="product.is_promoted" class="bg-gradient-to-r from-orange-500 to-red-500 text-white px-2.5 py-1 rounded-md text-xs font-medium flex items-center gap-1 shadow-md">
                          <i class="bi bi-star-fill text-xs"></i>
                          <span>PROMOTED</span>
                        </div>
                        <div v-if="product.is_sponsored" class="bg-indigo-600 text-white px-2.5 py-1 rounded-md text-xs font-medium flex items-center gap-1 shadow-md">
                          <i class="bi bi-megaphone-fill text-xs"></i>
                          <span>ADS</span>
                        </div>
                        <div v-if="getDiscountPercentage(product) > 0" class="bg-red-600 text-white px-2.5 py-1 rounded-md text-xs font-medium flex items-center gap-1 shadow-md">
                          <i class="bi bi-tag-fill text-xs"></i>
                          <span>{{ getDiscountPercentage(product) }}% OFF</span>
                        </div>
                      </div>
                      <!-- Flash Sale Timer -->
                      <div v-if="hasActiveFlashSale(product) && product.flash_sale?.end_time_timestamp" class="absolute bottom-3 left-3 right-3 bg-black/80 backdrop-blur-sm rounded-lg px-2.5 py-1.5">
                        <div class="flex items-center justify-between text-white">
                          <div class="flex items-center gap-1.5">
                            <i class="bi bi-clock-fill text-orange-400 text-xs"></i>
                            <span class="text-xs font-normal">Ends in:</span>
                          </div>
                          <span class="text-xs font-mono font-medium text-orange-400">
                            {{ formatFlashSaleCountdown(product.flash_sale.end_time_timestamp) }}
                          </span>
                        </div>
                      </div>
                    </div>
                  </Link>
                  
                  <!-- Product Details -->
                  <div class="flex-1 flex flex-col justify-between">
                    <div>
                      <!-- Product Name & Vendor -->
                      <div class="mb-3">
                        <Link :href="productUrl(product)" class="block">
                          <h3 class="text-xl lg:text-2xl font-semibold text-gray-900 mb-2 hover:text-orange-600 transition-colors line-clamp-2">
                            {{ product.name }}
                          </h3>
                        </Link>
                        <div class="flex items-center gap-3 text-sm text-gray-600">
                          <div class="flex items-center gap-1.5">
                            <i class="bi bi-shop text-orange-500 text-xs"></i>
                            <span class="font-normal">{{ product.vendor?.store_name || 'N/A' }}</span>
                          </div>
                          <span v-if="product.rating" class="flex items-center gap-1">
                            <i class="bi bi-star-fill text-yellow-400 text-xs"></i>
                            <span class="font-medium">{{ product.rating.toFixed(1) }}</span>
                            <span class="text-gray-400">({{ product.reviews_count || 0 }})</span>
                          </span>
                        </div>
                      </div>
                      
                      <!-- Short Description -->
                      <p class="text-gray-600 mb-4 line-clamp-3 text-sm leading-relaxed">
                        {{ getShortDescription(product) }}
                      </p>
                      
                      <!-- Price Section -->
                      <div class="mb-4 flex flex-wrap items-center gap-3">
                        <div class="flex items-baseline gap-2">
                          <span class="text-xl font-semibold text-gray-900">
                            {{ getPriceDisplay(product) }}
                          </span>
                          <span v-if="getOriginalPriceDisplay(product)" class="text-sm text-gray-400 line-through">
                            {{ getOriginalPriceDisplay(product) }}
                          </span>
                        </div>
                        <span
                          v-if="getDiscountPercentage(product) > 0"
                          class="px-2.5 py-1 text-xs font-semibold text-orange-700 bg-orange-100 rounded-full"
                        >
                          Save {{ getDiscountPercentage(product) }}%
                        </span>
                      </div>
                      
                      <!-- Variations (if variable) -->
                      <div v-if="product.type === 'variable' && product.variations && product.variations.length > 0" class="mb-4">
                        <div class="flex items-center gap-2 mb-2">
                          <i class="bi bi-list-ul text-orange-600 text-sm"></i>
                          <span class="text-sm font-medium text-gray-700">Available Options:</span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                          <span 
                            v-for="(value, idx) in getAllVariationValues(product).split(', ').slice(0, 5)" 
                            :key="idx"
                            class="px-2.5 py-1 bg-white border border-orange-200 rounded-lg text-xs font-normal text-gray-700 hover:border-orange-400 hover:bg-orange-50 transition-all"
                          >
                            {{ value }}
                          </span>
                          <span v-if="getAllVariationValues(product).split(', ').length > 5" class="px-2.5 py-1 bg-orange-100 border border-orange-300 rounded-lg text-xs font-medium text-orange-700">
                            +{{ getAllVariationValues(product).split(', ').length - 5 }} more
                          </span>
                        </div>
                      </div>
                      
                      <!-- Price Section removed for list view -->
                      
                      <!-- Stock Status -->
                      <div class="mb-4 flex items-center gap-4 flex-wrap">
                        <div v-if="getStockQuantity(product) <= 0" class="flex items-center gap-1.5 px-2.5 py-1 bg-red-100 border border-red-300 rounded-md">
                          <i class="bi bi-x-circle text-red-600 text-sm"></i>
                          <span class="text-xs font-medium text-red-600">Out of Stock</span>
                        </div>
                        <div v-else-if="getStockQuantity(product) < 10" class="flex items-center gap-1.5 px-2.5 py-1 bg-orange-100 border border-orange-300 rounded-md">
                          <i class="bi bi-exclamation-triangle text-orange-600 text-sm"></i>
                          <span class="text-xs font-medium text-orange-600">Only {{ getStockQuantity(product) }} left!</span>
                        </div>
                        <div v-else class="flex items-center gap-1.5 px-2.5 py-1 bg-green-100 border border-green-300 rounded-md">
                          <i class="bi bi-check-circle text-green-600 text-sm"></i>
                          <span class="text-xs font-medium text-green-600">In Stock</span>
                        </div>
                      </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-gray-100">
                      <button
                        @click="addToCart(product)"
                        :disabled="getStockQuantity(product) <= 0"
                        class="px-3 py-2 bg-orange-500 text-white text-sm font-medium rounded-md hover:bg-orange-600 transition-all shadow-sm disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2 whitespace-nowrap"
                      >
                        <i class="bi bi-cart-plus"></i>
                        <span>Add to Cart</span>
                      </button>
                      <Link
                        :href="productUrl(product)"
                        class="px-3 py-2 border border-orange-500 text-orange-600 text-sm font-medium rounded-md hover:bg-orange-500 hover:text-white transition-all flex items-center justify-center gap-2 whitespace-nowrap"
                      >
                        <i class="bi bi-eye"></i>
                        <span>View Details</span>
                      </Link>
                      <button
                        @click="handleFavoriteToggle({ productId: product.id, isFavorite: favoriteIdsList.includes(product.id) })"
                        class="px-3 py-2 border border-gray-300 text-gray-600 rounded-md hover:border-red-400 hover:text-red-500 hover:bg-red-50 transition-all"
                        :class="{ 'border-red-400 text-red-500 bg-red-50': favoriteIdsList.includes(product.id) }"
                      >
                        <i class="bi" :class="favoriteIdsList.includes(product.id) ? 'bi-heart-fill' : 'bi-heart'"></i>
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Pagination -->
            <div v-if="products.links && products.links.length > 3" class="mt-8 flex justify-center">
              <div class="flex gap-2 flex-wrap justify-center">
                <Link
                  v-for="link in products.links"
                  :key="link.label"
                  :href="link.url || '#'"
                  :class="[
                    'px-3 py-1.5 rounded-lg border font-normal transition-all text-sm',
                    link.active
                      ? 'bg-[#F68B1E] text-white border-[#F68B1E] shadow-md'
                      : 'bg-white text-gray-700 border-gray-300 hover:border-[#F68B1E] hover:text-[#F68B1E]',
                    !link.url && 'opacity-50 cursor-not-allowed hover:border-gray-300 hover:text-gray-700'
                  ]"
                  v-html="link.label"
                />
              </div>
            </div>
          </div>

          <div v-else class="bg-white rounded-2xl shadow-lg p-16 text-center border border-gray-100">
            <div class="max-w-md mx-auto">
              <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <Package class="h-12 w-12 text-gray-400" />
              </div>
              <h3 class="text-2xl font-bold text-gray-900 mb-2">No products found</h3>
              <p class="text-gray-600 mb-6">Try adjusting your filters to find what you're looking for.</p>
              <button
                @click="clearFilters"
                class="px-6 py-3 bg-[#F68B1E] text-white rounded-lg hover:bg-[#E67A00] transition-colors font-semibold shadow-md"
              >
                Clear all filters
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Mobile Bottom Navigation -->
    <nav class="imart-bottomnav md:hidden" aria-label="Bottom navigation">
      <Link href="/" class="imart-bottomnav-item" :class="{ 'imart-bottomnav-item-active': currentPath === '/' || currentPath.startsWith('/homepage2') }">
        <i class="bi bi-house-door-fill"></i>
        <span>Home</span>
      </Link>
      <Link href="/jobs" class="imart-bottomnav-item" :class="{ 'imart-bottomnav-item-active': currentPath.startsWith('/jobs') }">
        <i class="bi bi-briefcase-fill"></i>
        <span>Jobs</span>
      </Link>
      <Link href="/products" class="imart-bottomnav-item" :class="{ 'imart-bottomnav-item-active': currentPath.startsWith('/products') }">
        <i class="bi bi-search-heart-fill"></i>
        <span>Search</span>
      </Link>
      <Link href="/buyer/profile" class="imart-bottomnav-item" :class="{ 'imart-bottomnav-item-active': currentPath.startsWith('/buyer/profile') }">
        <i class="bi bi-person-circle"></i>
        <span>Account</span>
      </Link>
      <Link :href="cartUrl" class="imart-bottomnav-item imart-bottomnav-cart" :class="{ 'imart-bottomnav-item-active': currentPath.startsWith('/guest/cart') || currentPath.startsWith('/buyer/cart') }">
        <i class="bi bi-cart-check-fill"></i>
        <span>Cart</span>
        <span v-if="cartCountLocal > 0" class="imart-bottomnav-badge">{{ cartCountLocal }}</span>
      </Link>
    </nav>
  </div>
</template>

<style scoped>
/* Custom Scrollbar for Filter Sidebar */
.custom-scrollbar::-webkit-scrollbar {
  width: 8px;
}

.custom-scrollbar::-webkit-scrollbar-track {
  background: rgba(249, 115, 22, 0.05);
  border-radius: 10px;
  margin: 4px 0;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
  background: linear-gradient(180deg, #f97316, #ef4444);
  border-radius: 10px;
  border: 2px solid transparent;
  background-clip: padding-box;
}

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: linear-gradient(180deg, #ea580c, #dc2626);
  background-clip: padding-box;
}

/* HomePage2.vue Header Styles */
.imart-container{
  max-width: 1400px;
  margin: 0 auto;
  padding: 0 24px;
}
@media (max-width: 640px){
  .imart-container{ padding: 0 14px; }
  .imart-bg{ padding-bottom: calc(92px + env(safe-area-inset-bottom)); }
}
@media (max-width: 767px){
  .products-page-root{ padding-bottom: calc(88px + env(safe-area-inset-bottom)); }
}

.imart-bg{
  background: linear-gradient(180deg, #fff6ef 0%, #ffe2d7 10%, #ffb787 55%, #ffb6a7 100%);
}

/* Mobile bottom nav */
.imart-bottomnav{
  display: none;
  font-family: 'Plus Jakarta Sans', 'DM Sans', 'Inter', system-ui, sans-serif;
}
@media (max-width: 767px){
  .imart-bottomnav{
    position: fixed;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 95;
    background: rgba(255,255,255,.96);
    backdrop-filter: blur(12px);
    border-top: 1px solid rgba(0,0,0,.08);
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    padding: 8px 6px 10px;
    padding-bottom: calc(10px + env(safe-area-inset-bottom));
    box-shadow: 0 -4px 20px rgba(0,0,0,.06);
  }
}
.imart-bottomnav-item{
  display: grid;
  place-items: center;
  gap: 2px;
  color: #4b5563;
  font-weight: 600;
  font-size: 11px;
  font-family: inherit;
  letter-spacing: 0.01em;
  position: relative;
  text-decoration: none;
  transition: color 0.2s ease;
}
.imart-bottomnav-item i{
  font-size: 20px;
  color: #374151;
  transition: color 0.2s ease, transform 0.2s ease;
}
.imart-bottomnav-item-active{ color: #ea580c; }
.imart-bottomnav-item-active i{ color: #ea580c; }
.imart-bottomnav-item:hover{ color: #ea580c; }
.imart-bottomnav-item:hover i{ color: #ea580c; transform: scale(1.05); }
.imart-bottomnav-badge{
  position: absolute;
  top: -4px;
  right: calc(50% - 22px);
  min-width: 18px;
  height: 18px;
  border-radius: 9999px;
  padding: 0 6px;
  background: linear-gradient(135deg, #f97316, #ef4444);
  color: #fff;
  font-size: 10px;
  font-weight: 700;
  font-family: inherit;
  display: grid;
  place-items: center;
  border: 2px solid rgba(255,255,255,.96);
  box-shadow: 0 2px 8px rgba(249,115,22,.4);
}

.imart-topbar{
  background: #0b0b0b;
  color: #fff;
  font-size: 13px;
}
.imart-topbar-inner{
  display: grid;
  grid-template-columns: 1fr auto 1fr;
  gap: 10px;
  padding: 6px 0;
  align-items: center;
}
.imart-topbar-left,.imart-topbar-center,.imart-topbar-right{ display:flex; align-items:center; gap:12px; }
.imart-topbar-center{ justify-content:center; }
.imart-topbar-right{ justify-content:flex-end; }
.imart-topbar-item{ display:inline-flex; align-items:center; gap:10px; white-space:nowrap; }
.imart-topbar-link{ transition: color 180ms ease; }
.imart-topbar-link:hover{ color: #f97316; }
.imart-topbar-sep{ opacity:.55; }
.imart-topbar-social{
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 8px;
  background: rgba(255,255,255,.10);
  color: #fff;
  transition: all 180ms ease;
  margin-left: 6px;
}
.imart-topbar-social:hover{
  background: rgba(255,255,255,.18);
  color: #f97316;
  transform: translateY(-2px);
}

.imart-header{
  position: relative;
  z-index: 50;
  background: linear-gradient(90deg, #ffb07a 0%, #ff7a62 38%, #ff6a5f 62%, #ff5c57 100%);
  border-bottom: 1px solid rgba(0,0,0,.08);
}
@media (max-width: 767px){
  .imart-header{ position: relative; top: auto; }
}
.imart-mobile-filter-btn{
  width: 40px;
  height: 40px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(255,255,255,.7);
  border: 1px solid rgba(0,0,0,.1);
  color: #374151;
  position: relative;
  flex-shrink: 0;
}
.imart-mobile-filter-btn:hover{ background: rgba(255,255,255,.95); color: #f97316; }
.imart-mobile-filter-badge{
  position: absolute;
  top: -4px;
  right: -4px;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  border-radius: 999px;
  background: #dc2626;
  color: #fff;
  font-size: 11px;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}
.imart-header-filter-btn{
  width: 42px;
  height: 42px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(255,255,255,.7);
  border: 1px solid rgba(0,0,0,.1);
  color: #374151;
  position: relative;
}
.imart-header-filter-btn:hover{ background: rgba(255,255,255,.95); color: #f97316; }
.imart-header-filter-badge{
  position: absolute;
  top: -2px;
  right: -2px;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  border-radius: 999px;
  background: #dc2626;
  color: #fff;
  font-size: 11px;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}
.imart-header-inner{
  gap: 14px;
  align-items: center;
  padding: 8px 0;
}
@media (min-width: 768px){
  .imart-header-inner{
    display: grid;
    grid-template-columns: auto 1fr auto;
  }
}
.imart-header-mobile{
  display: none;
}
.imart-header-mobile-top{ display: none; }
.imart-header-mobile-searchrow{ display: none; }
.imart-search--mobile{ width: 100%; }

@media (max-width: 767px){
  .imart-header-mobile{
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 8px;
    padding: 8px 0;
  }
  .imart-header-mobile-top{
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
  }
  .imart-header-mobile-searchrow{
    display: flex;
    justify-content: center;
  }
  .imart-search--mobile{
    width: calc(100vw - 28px);
    max-width: none;
  }
}
.imart-header.imart-mobile-collapsed .imart-header-mobile{
  gap: 0;
  padding: 6px 0;
}
.imart-header.imart-mobile-collapsed .imart-header-mobile-top{
  display: none;
}
.imart-logo-img--mobile{
  height: 34px;
}
.imart-mobile-toggle{
  width: 38px;
  height: 38px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  background: rgba(255,255,255,.72);
  border: 1px solid rgba(0,0,0,.10);
  font-size: 20px;
}
.imart-mobile-catbtn{
  height: 38px;
  padding: 0 10px;
  border-radius: 12px;
  display: inline-flex;
  align-items: center;
  background: rgba(255,255,255,.55);
  border: 1px solid rgba(0,0,0,.08);
  font-weight: 700;
  color: rgba(17, 24, 39, .75);
  white-space: nowrap;
}
.imart-mobile-catmenu{
  position: absolute;
  top: calc(100% + 10px);
  right: 0;
  width: min(360px, calc(100vw - 28px));
  max-height: 60vh;
  overflow: auto;
  background: rgba(255,255,255,.94);
  border: 1px solid rgba(0,0,0,.08);
  border-radius: 14px;
  box-shadow: 0 22px 56px rgba(0,0,0,.18);
  padding: 8px;
  z-index: 60;
}
.imart-mobile-catitem{
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 10px;
  border-radius: 12px;
  font-weight: 600;
  font-size: 14px;
  color: #374151;
}
.imart-mobile-catitem:hover{
  background: #fff3ee;
  color: #f97316;
}
.imart-header-mobile .imart-search-input{
  height: 48px;
  font-size: 14px;
  padding-left: 18px;
  padding-right: 54px;
  background: rgba(255,255,255,.92);
  border: 1px solid rgba(0,0,0,.10);
}
.imart-header-mobile .imart-search-btn{
  width: 38px;
  height: 38px;
  right: 8px;
  background: rgba(255,255,255,.98);
  box-shadow: 0 10px 22px rgba(0,0,0,.12);
}
.imart-logo{
  display: inline-flex;
  align-items: center;
  gap: 10px;
}
.imart-logo-img{
  height: 40px;
  width: auto;
  object-fit: contain;
}
.imart-navlink{
  color: #121212;
  font-weight: 600;
}
.imart-navlink:hover{ text-decoration: underline; }
.imart-navpill{
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  background: rgba(255,255,255,.75);
  border-radius: 10px;
  font-weight: 700;
}
.imart-search{
  max-width: 720px;
  margin: 0 auto;
  position: relative;
}
.imart-search-input{
  width: 100%;
  height: 44px;
  border-radius: 9999px;
  padding: 0 50px 0 18px;
  outline: none;
  border: 1px solid rgba(0,0,0,.1);
  background: rgba(255,255,255,.85);
}
.imart-search-btn{
  position: absolute;
  right: 8px;
  top: 50%;
  transform: translateY(-50%);
  width: 34px;
  height: 34px;
  border-radius: 9999px;
  background: rgba(255,255,255,.92);
  display: grid;
  place-items: center;
}
.imart-iconbtn{
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  background: rgba(255,255,255,.72);
  border: 1px solid rgba(0,0,0,.08);
  font-size: 18px;
}
.imart-iconstack{
  display: inline-flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
}
.imart-iconchip{
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  background: rgba(255,255,255,.72);
  border: 1px solid rgba(0,0,0,.08);
  font-size: 18px;
}
.imart-iconstack:hover .imart-iconchip{
  background: rgba(255,255,255,.86);
  border-color: rgba(249,115,22,.25);
  color: #f97316;
}
.imart-iconlbl{
  font-size: 11px;
  font-weight: 800;
  color: rgba(17, 24, 39, .92);
  line-height: 1;
}
.imart-badge{
  position: absolute;
  top: -8px;
  right: -8px;
  min-width: 22px;
  height: 22px;
  border-radius: 9999px;
  padding: 0 6px;
  background: linear-gradient(135deg, #f97316, #ef4444);
  color: #fff;
  font-size: 12px;
  font-weight: 900;
  display: grid;
  place-items: center;
  border: 2px solid rgba(255,255,255,.9);
  box-shadow: 0 10px 20px rgba(0,0,0,.18);
  animation: imart-badge-pop 420ms ease-out both;
}
@keyframes imart-badge-pop{
  from { transform: scale(.82); opacity: .75; }
  to { transform: scale(1); opacity: 1; }
}
.imart-badge--cart{
  background: linear-gradient(135deg, #f97316, #ef4444);
}
.imart-badge--wish{
  background: linear-gradient(135deg, #fb7185, #ef4444);
}
.imart-pillbadge{
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 22px;
  height: 22px;
  padding: 0 8px;
  border-radius: 9999px;
  background: rgba(17,24,39,.92);
  color: #fff;
  font-size: 12px;
  font-weight: 900;
  border: 1px solid rgba(0,0,0,.10);
}
.imart-header-left{ display:flex; align-items:center; gap:18px; }
.imart-header-right{ display:flex; align-items:center; gap:14px; justify-content:flex-end; }

.imart-menu{
  position: absolute;
  top: calc(100% + 10px);
  left: 0;
  background: #fff;
  border-radius: 10px;
  min-width: 240px;
  box-shadow: 0 18px 40px rgba(0,0,0,.18);
  border: 1px solid rgba(0,0,0,.08);
  overflow: hidden;
}
.imart-megamenu{
  width: 360px;
  max-width: calc(100vw - 48px);
  min-width: 360px;
}
.imart-megamenu-inner{
  display: grid;
  grid-template-columns: 1fr;
  max-height: none;
}
.imart-megamenu-left{
  background: #fff;
  overflow: hidden;
}
.imart-megamenu-left--solo{ border-right: 0; }
.imart-megamenu-cat{
  width: 100%;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  font-weight: 600;
  font-size: 14px;
  color: #6b7280;
  background: #fff;
}
.imart-megamenu-cat:hover{
  background: #fff3ee;
  color: #f97316;
}
@media (max-width: 1024px){
  .imart-megamenu{ min-width: 360px; }
}
@media (max-width: 860px){
  .imart-megamenu{ min-width: 0; width: calc(100vw - 48px); }
  .imart-megamenu-inner{ grid-template-columns: 1fr; }
  .imart-megamenu-left{ max-height: none; }
}
.imart-menu-wide{ min-width: 320px; left: auto; right: 0; }
.imart-menu-left{ left: 0; right: auto; }
.imart-menu-header{
  padding: 12px 14px;
  border-bottom: 1px solid rgba(0,0,0,.06);
}
.imart-menu-link{
  display:block;
  padding: 10px 14px;
  font-weight: 500;
  color: #6b7280;
}
.imart-menu-link:hover{
  background: #fff3ee;
  color: #f97316;
}

/* Fixed Sidebar */
.imart-sidebar{
  position: fixed;
  left: 0;
  top: 0;
  bottom: 0;
  width: 80px;
  z-index: 100;
  background: linear-gradient(180deg, rgba(255,255,255,0.98) 0%, rgba(255,255,255,0.95) 100%);
  backdrop-filter: blur(20px) saturate(180%);
  border-right: 1px solid rgba(249,115,22,0.12);
  box-shadow: 4px 0 32px rgba(0,0,0,0.12), 0 0 0 1px rgba(255,255,255,0.5) inset;
  padding: 24px 0;
  display: none;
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
  width: 50px;
  height: 50px;
  border-radius: 16px;
  display: grid;
  place-items: center;
  background: linear-gradient(135deg, rgba(255,255,255,0.95), rgba(255,255,255,0.90));
  border: 1px solid rgba(249,115,22,0.15);
  color: #374151;
  font-size: 22px;
  transition: all 250ms cubic-bezier(0.4, 0, 0.2, 1);
  box-shadow: 0 4px 12px rgba(0,0,0,0.08), 0 2px 4px rgba(0,0,0,0.04);
  position: relative;
  cursor: pointer;
  text-decoration: none;
}
.imart-sidebar-icon:hover{
  background: linear-gradient(135deg, rgba(249,115,22,0.15), rgba(239,68,68,0.12));
  border-color: rgba(249,115,22,.35);
  color: #f97316;
  transform: translateX(6px) scale(1.08);
  box-shadow: 0 12px 28px rgba(249,115,22,.3), 0 4px 8px rgba(0,0,0,0.1);
}
.imart-sidebar-icon:active{
  transform: translateX(6px) scale(0.96);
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

@media (min-width: 1024px){
  .imart-sidebar{
    display: flex;
  }
  .imart-container{
    margin-left: 80px;
  }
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
