<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'
import Dialog from '@/components/ui/dialog.vue'
import DialogContent from '@/components/ui/dialog-content.vue'
import DialogHeader from '@/components/ui/dialog-header.vue'
import DialogTitle from '@/components/ui/dialog-title.vue'
import CustomizerBannerRenderer from '@/components/banner/CustomizerBannerRenderer.vue'
import { collectFontValuesFromConfig, getGoogleFontsUrlForFontValues } from '@/lib/bannerFonts'
import { PLACEHOLDER_PRODUCT } from '@/lib/constants'

const page = usePage()
const logoSrc = computed(() => {
  const base = (import.meta?.env?.BASE_URL || '/')
  const normalized = base.endsWith('/') ? base : `${base}/`
  return `${normalized}images/logo2.png`
})

const props = defineProps({
  cartCount: { type: Number, default: 0 },
  cartItems: { type: Array, default: () => [] },
  cartSubtotal: { type: Number, default: 0 },
  favoriteCount: { type: Number, default: 0 },
  compareCount: { type: Number, default: 0 },
  categories: { type: Array, default: () => [] },
  departmentCategories: { type: Array, default: () => [] },
  heroSlides: { type: Array, default: () => [] },
  heroSideBanners: { type: Array, default: () => [] },
  heroMainSliderDimensions: {
    type: Object,
    default: () => ({ desktop: { width: 1200, height: 550 }, mobile: { width: 540, height: 360 } }),
  },
  jobsPreview: { type: Array, default: () => [] },
  logisticsAgentsPreview: { type: Array, default: () => [] },
  flashSales: { type: Array, default: () => [] },
  categoryProducts: { type: Array, default: () => [] },
  selectedCategorySlug: { type: String, default: null },
  homepagePromotions: { type: Array, default: () => [] },
  featuredProducts: { type: Array, default: () => [] },
  topProducts: { type: Array, default: () => [] },
  homepageSections: { type: Array, default: () => [] },
  sponsoredProducts: { type: Array, default: () => [] },
  recommendedProducts: { type: Array, default: () => [] },
})

const cartCount = ref(props.cartCount)
const wishlistCount = ref(props.favoriteCount)
const compareCount = ref(props.compareCount)
const cartDrawerOpen = ref(false)
const showCartSidebar = ref(false)
const cartHoverTimer = ref(null)
const isDesktop = ref(false)
const isTablet = ref(false)
const isMobileHeaderCollapsed = ref(false)
const heroMainRef = ref(null)
const heroMainSize = ref({ width: 0, height: 0 })

// Autocomplete search state
const searchQuery = ref('')
const searchSuggestions = ref([])
const showSuggestions = ref(false)
const selectedSuggestionIndex = ref(-1)
const isSearching = ref(false)
let searchDebounceTimer = null

const currentPath = computed(() => {
  // Inertia provides the current URL on the page object
  return String(page?.url || (typeof window !== 'undefined' ? window.location.pathname : '/'))
})

const updateIsDesktop = () => {
  isDesktop.value = window.innerWidth >= 1024
  isTablet.value = window.innerWidth >= 768 && window.innerWidth < 1024
}
const updateMobileHeaderCollapsed = () => {
  // Only collapse on mobile/tablet widths (mobile header is shown < md)
  if (window.innerWidth >= 768) {
    isMobileHeaderCollapsed.value = false
    return
  }
  isMobileHeaderCollapsed.value = window.scrollY > 64
}
// Google Auto Sign-In
const isAuthenticated = computed(() => {
  return !!page.props.auth?.user || !!page.props.auth?.buyer || !!page.props.admin?.user
})

const checkGoogleSignIn = () => {
  // Only check if user is not already authenticated
  if (isAuthenticated.value) {
    return
  }

  // Check if Google Identity Services is available
  if (typeof window.google === 'undefined' || !window.google.accounts) {
    // Load Google Identity Services script
    const script = document.createElement('script')
    script.src = 'https://accounts.google.com/gsi/client'
    script.async = true
    script.defer = true
    script.onload = () => {
      initializeGoogleSignIn()
    }
    document.head.appendChild(script)
  } else {
    initializeGoogleSignIn()
  }
}

const initializeGoogleSignIn = () => {
  if (typeof window.google === 'undefined' || !window.google.accounts) {
    return
  }

  // Get Google Client ID from page props or environment
  const googleClientId = page.props.googleClientId || import.meta.env.VITE_GOOGLE_CLIENT_ID || ''
  
  if (!googleClientId) {
    // Silently fail if Google Client ID is not configured
    return
  }

  // Initialize Google Identity Services with One Tap
  window.google.accounts.id.initialize({
    client_id: googleClientId,
    callback: handleGoogleCredentialResponse,
    auto_select: true, // Automatically select if user is signed in
    cancel_on_tap_outside: false,
    itp_support: true, // Support Intelligent Tracking Prevention
  })

  // Prompt One Tap - this will show if user is signed into Google
  window.google.accounts.id.prompt((notification) => {
    // Mark that we've attempted auto-sign-in
    sessionStorage.setItem('google_auto_signin_attempted', 'true')
    
    if (notification.isNotDisplayed()) {
      // One Tap is not displayed - user might not be signed in or has dismissed it before
      return
    }
    
    if (notification.isSkippedMoment() || notification.isDismissedMoment()) {
      // User skipped or dismissed - don't auto-login
      return
    }
    
    // If we get here, One Tap is displayed and user can interact
    // The callback will handle the actual sign-in when user clicks
  })
}

const handleGoogleCredentialResponse = (response) => {
  // User is signed into Google - automatically redirect to Google OAuth
  if (response.credential) {
    // Store that we're doing auto-sign-in
    sessionStorage.setItem('google_auto_signin', 'true')
    // Redirect to Google OAuth with auto_signin parameter
    window.location.href = '/buyer/auth/google?auto_signin=true'
  }
}

let heroMainResizeObserver = null
onMounted(() => {
  updateIsDesktop()
  updateMobileHeaderCollapsed()
  window.addEventListener('resize', updateIsDesktop)
  window.addEventListener('scroll', updateMobileHeaderCollapsed, { passive: true })
  // Load Google Fonts used by hero customizer banners so text/buttons use exact font from customizer
  const heroSlidesList = props.heroSlides || []
  const fontValues = new Set()
  heroSlidesList.forEach((s) => {
    if (s.type === 'customizer' && s.customizer_config) {
      collectFontValuesFromConfig(s.customizer_config).forEach((v) => fontValues.add(v))
    }
  })
  const fontUrl = getGoogleFontsUrlForFontValues([...fontValues])
  if (fontUrl) {
    const link = document.createElement('link')
    link.rel = 'stylesheet'
    link.href = fontUrl
    document.head.appendChild(link)
  }
  if (heroMainRef.value && typeof ResizeObserver !== 'undefined') {
    heroMainResizeObserver = new ResizeObserver((entries) => {
      const entry = entries[0]
      if (entry && entry.contentRect) {
        heroMainSize.value = { width: entry.contentRect.width, height: entry.contentRect.height }
      }
    })
    heroMainResizeObserver.observe(heroMainRef.value)
  } else if (heroMainRef.value) {
    heroMainSize.value = { width: heroMainRef.value.offsetWidth || 0, height: heroMainRef.value.offsetHeight || 0 }
  }
  setTimeout(() => {
    if (heroMainRef.value) {
      heroMainSize.value = { width: heroMainRef.value.offsetWidth || 0, height: heroMainRef.value.offsetHeight || 0 }
    }
  }, 100)
  setTimeout(() => {
    if (!isAuthenticated.value) {
      checkGoogleSignIn()
    }
  }, 1000)
})
onBeforeUnmount(() => {
  window.removeEventListener('resize', updateIsDesktop)
  window.removeEventListener('scroll', updateMobileHeaderCollapsed)
  if (heroMainResizeObserver && heroMainRef.value) {
    heroMainResizeObserver.disconnect()
    heroMainResizeObserver = null
  }
})

const cartItemsList = computed(() => (Array.isArray(props.cartItems) ? props.cartItems : []))
const cartSubtotalValue = computed(() => Number(props.cartSubtotal || 0))

const getCartImageUrl = (item) => {
  const variationImage = item?.variation?.image
  if (variationImage) {
    if (variationImage.startsWith('http') || variationImage.startsWith('/storage/')) return variationImage
    return `/storage/${variationImage}`
  }
  const images = item?.product?.images || []
  const first = Array.isArray(images) ? images[0] : images
  if (!first) return 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=80'
  if (typeof first === 'string') {
    if (first.startsWith('http') || first.startsWith('/storage/')) return first
    return `/storage/${first}`
  }
  if (typeof first === 'object' && first?.url) {
    const url = first.url
    if (url.startsWith('http') || url.startsWith('/storage/')) return url
    return `/storage/${url}`
  }
  return 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=80'
}

const handleCartClick = (e) => {
  if (!isDesktop.value) return
  e.preventDefault()
  cartDrawerOpen.value = true
}

// --------------------
// Dropdown state
// --------------------
const showAccountMenu = ref(false)
const showCategoriesMenu = ref(false)
const showLanguageMenu = ref(false)
const showJobsMenu = ref(false)

// Slider state for homepage sections
const sectionSliderIndex = ref({})
const featuredSliderIndex = ref(0)

// Calculate items per view for featured products slider
const featuredItemsPerView = computed(() => {
  if (isDesktop.value) return 4
  if (isTablet.value) return 2
  return 1
})

// Calculate max index for featured slider
const maxFeaturedSliderIndex = computed(() => {
  const total = props.featuredProducts?.length || 0
  return Math.max(0, Math.ceil(total / featuredItemsPerView.value) - 1)
})

const featuredSliderTransform = computed(() => {
  const pct = featuredSliderIndex.value * (100 / featuredItemsPerView.value)
  return `translateX(-${pct}%)`
})

const featuredItemWidth = computed(() => {
  const pct = 100 / featuredItemsPerView.value
  const gap = (featuredItemsPerView.value - 1) * 16 / featuredItemsPerView.value
  return `calc(${pct}% - ${gap}px)`
})
const showLogisticsMenu = ref(false)
const showMobileCategoriesMenu = ref(false)
const hoveredMenuCategoryKey = ref(null)

// Browsing history state
const browsingHistory = ref([])
const loadingHistory = ref(false)
const historyImagesLoaded = ref({})

// Small hover delays to avoid flicker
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

  if (name === 'categories') {
    const first = menuCategories.value?.[0]
    if (!hoveredMenuCategoryKey.value && first) hoveredMenuCategoryKey.value = first.key
  }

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
    // Pre-mark products with images as loading (will show immediately)
    browsingHistory.value.forEach(product => {
      if (product.image) {
        // Check if image is already cached/loaded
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

// Sidebar: notifications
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
  } catch (e) {
    console.error('Fetch notifications:', e)
  } finally {
    loadingNotifications.value = false
  }
}

// Sidebar: categories hover
const showSidebarCategories = ref(false)
let sidebarCategoriesTimer = null
const showSidebarCategoriesMenu = () => {
  if (sidebarCategoriesTimer) clearTimeout(sidebarCategoriesTimer)
  showSidebarCategories.value = true
}
const hideSidebarCategoriesMenu = () => {
  sidebarCategoriesTimer = setTimeout(() => { showSidebarCategories.value = false }, 180)
}

// Sidebar: history hover (latest 10)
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

// Sidebar: orders hover flyout
const showSidebarOrders = ref(false)
const orders = ref([])
const loadingOrders = ref(false)
let sidebarOrdersTimer = null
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
  } catch (e) {
    console.error('Fetch orders:', e)
  } finally {
    loadingOrders.value = false
  }
}
const showSidebarOrdersMenu = () => {
  if (sidebarOrdersTimer) clearTimeout(sidebarOrdersTimer)
  showSidebarOrders.value = true
  if (isAuthenticated.value && orders.value.length === 0) fetchOrders()
}
const hideSidebarOrdersMenu = () => {
  sidebarOrdersTimer = setTimeout(() => { showSidebarOrders.value = false }, 180)
}
const formatTime = (dateString) => {
  if (!dateString) return ''
  const d = new Date(dateString)
  const now = new Date()
  const diff = now - d
  const m = Math.floor(diff / 60000)
  const h = Math.floor(diff / 3600000)
  const day = Math.floor(diff / 86400000)
  if (m < 1) return 'Just now'
  if (m < 60) return `${m}m ago`
  if (h < 24) return `${h}h ago`
  if (day < 7) return `${day}d ago`
  return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
}
const getOrderStatusColor = (status) => {
  const map = {
    pending: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
    processing: 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
    picked: 'bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-300',
    shipped: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/20 dark:text-indigo-300',
    delivered: 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    completed: 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300',
    cancelled: 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
  }
  return map[status] || map.pending
}
const slugify = (s) => (s || '').toString().toLowerCase().replace(/\s+/g, '-').replace(/[^a-z0-9-]/g, '')
const onSidebarNotificationsEnter = () => {
  showSidebarNotifications.value = true
  if (isAuthenticated.value) fetchNotifications()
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

// --------------------
// Helpers
// --------------------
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
    return user.role || 'buyer' // Default to buyer if role is not set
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

const formatMoney = (amount) => {
  const n = Number(amount)
  if (Number.isNaN(n)) return String(amount ?? '')
  return `₦${n.toFixed(2)}`
}

// Format price for section products - never show 'single' or 'range' (backend metadata)
const formatSectionPrice = (p) => {
  if (!p) return ''
  const min = p.price_min ?? p.price ?? 0
  const max = p.price_max
  if (p.price_display === 'range' && max != null && max > min) {
    return `From ${formatMoney(min)}`
  }
  return formatMoney(min)
}

// --------------------
// Autocomplete Search
// --------------------
const fetchSearchSuggestions = async (query) => {
  const trimmed = (query || '').trim()
  if (trimmed.length < 2) {
    searchSuggestions.value = []
    showSuggestions.value = false
    isSearching.value = false
    return
  }
  
  // Clear previous timer
  if (searchDebounceTimer) {
    clearTimeout(searchDebounceTimer)
  }
  
  // Debounce the search
  searchDebounceTimer = setTimeout(async () => {
    isSearching.value = true
    try {
      const response = await fetch(`/products/autocomplete?q=${encodeURIComponent(trimmed)}`)
      if (response.ok) {
        const data = await response.json()
        searchSuggestions.value = data || []
        showSuggestions.value = data && data.length > 0
      } else {
        searchSuggestions.value = []
        showSuggestions.value = false
      }
    } catch (error) {
      console.error('Error fetching search suggestions:', error)
      searchSuggestions.value = []
      showSuggestions.value = false
    } finally {
      isSearching.value = false
    }
  }, 300) // 300ms debounce
}

const handleSearchInput = (event) => {
  const query = event.target.value
  searchQuery.value = query
  selectedSuggestionIndex.value = -1
  fetchSearchSuggestions(query)
}

const handleSearchBlur = () => {
  // Delay hiding suggestions to allow clicking on them
  setTimeout(() => {
    showSuggestions.value = false
  }, 200)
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
    if (selectedSuggestionIndex.value >= 0 && searchSuggestions.value[selectedSuggestionIndex.value]) {
      event.preventDefault()
      const suggestion = searchSuggestions.value[selectedSuggestionIndex.value]
      router.visit(`/products/${suggestion.slug}`)
      showSuggestions.value = false
    } else if (searchQuery.value.trim()) {
      event.preventDefault()
      router.visit(`/products?search=${encodeURIComponent(searchQuery.value)}`)
      showSuggestions.value = false
    }
  } else if (event.key === 'Escape') {
    showSuggestions.value = false
  }
}

const getImageUrl = (image) => {
  if (!image) return PLACEHOLDER_PRODUCT
  if (typeof image === 'string') {
    if (image.startsWith('http') || image.startsWith('/storage/') || image.startsWith('/')) {
      return image
    }
    return `/storage/${image}`
  }
  if (typeof image === 'object' && image?.url) {
    const url = image.url
    if (url.startsWith('http') || url.startsWith('/storage/') || url.startsWith('/')) {
      return url
    }
    return `/storage/${url}`
  }
  return PLACEHOLDER_PRODUCT
}

// --------------------
// Newsletter
// --------------------
const newsletterEmail = ref('')
const newsletterName = ref('')
const newsletterSubmitting = ref(false)
const newsletterSuccess = ref(false)
const newsletterError = ref('')

const subscribeNewsletter = async () => {
  if (!newsletterEmail.value) {
    newsletterError.value = 'Please enter your email address'
    return
  }

  newsletterSubmitting.value = true
  newsletterError.value = ''

  try {
    router.post(
      '/newsletter/subscribe',
      {
        email: newsletterEmail.value,
        name: newsletterName.value,
      },
      {
        preserveScroll: true,
        onSuccess: () => {
          newsletterSuccess.value = true
          newsletterEmail.value = ''
          newsletterName.value = ''
          setTimeout(() => {
            newsletterSuccess.value = false
          }, 4500)
        },
        onError: (errors) => {
          newsletterError.value = errors?.email?.[0] || 'Something went wrong. Please try again.'
        },
        onFinish: () => {
          newsletterSubmitting.value = false
        },
      },
    )
  } catch (e) {
    newsletterError.value = 'Something went wrong. Please try again.'
    newsletterSubmitting.value = false
  }
}

const formatNaira = (amount) => {
  const n = Number(amount)
  if (Number.isNaN(n)) return '₦0'
  return `₦${n.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 })}`
}

const logisticsCoverageLabel = (coverage) => {
  const c = String(coverage || '').toLowerCase()
  if (c === 'nationwide') return 'Nationwide'
  if (c === 'southwest') return 'Southwest'
  return 'Lagos Only'
}

const initials = (name) => {
  const parts = String(name || '')
    .trim()
    .split(/\s+/)
    .filter(Boolean)
  if (parts.length === 0) return 'JV'
  const first = parts[0]?.[0] || 'J'
  const last = parts.length > 1 ? parts[parts.length - 1]?.[0] : (parts[0]?.[1] || '')
  return `${first}${last}`.toUpperCase()
}

const JOBS_SEED = [
  { id: 1, title: 'Customer Support Specialist', company: 'PrimeMart', location: 'Lagos', type: 'Full-time', pay: 180000, logo: 'PM' },
  { id: 2, title: 'Frontend Developer (Vue)', company: 'TechNova Labs', location: 'Remote', type: 'Contract', pay: 450000, logo: 'TL' },
  { id: 3, title: 'Warehouse Supervisor', company: 'SwiftShip Logistics', location: 'Ibadan', type: 'Full-time', pay: 250000, logo: 'SL' },
  { id: 4, title: 'Sales Representative', company: 'OrangePeak Retail', location: 'Abuja', type: 'Full-time', pay: 200000, logo: 'OR' },
  { id: 5, title: 'Product Photographer', company: 'StudioBright', location: 'Lagos', type: 'Part-time', pay: 320000, logo: 'SB' },
  { id: 6, title: 'Social Media Manager', company: 'Glow & Co', location: 'Remote', type: 'Part-time', pay: 280000, logo: 'GC' },
  { id: 7, title: 'Dispatch Rider', company: 'QuickDrop', location: 'Lagos', type: 'Full-time', pay: 160000, logo: 'QD' },
  { id: 8, title: 'Inventory Clerk', company: 'CityHub Stores', location: 'Port Harcourt', type: 'Full-time', pay: 170000, logo: 'CS' },
]

const jobsList = computed(() => {
  const list = Array.isArray(props.jobsPreview) ? props.jobsPreview : []
  if (list.length > 0) {
    return list.map((j, idx) => {
      const title = j.title || j.job_title || 'Job'
      const company = j.company || j.vendor?.store_name || j.vendor?.name || 'Vendor'
      const location = j.location || j.city || (j.remote ? 'Remote' : 'Nigeria')
      const type = j.type || j.job_type || 'Full-time'
      
      // Get salary display - prefer salary_display from backend, otherwise calculate
      let payLabel = j.salary_display || 'Negotiable'
      if (!j.salary_display) {
        if (j.salary_min && j.salary_max) {
          if (j.salary_min === j.salary_max) {
            payLabel = formatNaira(j.salary_min)
          } else {
            payLabel = `${formatNaira(j.salary_min)} - ${formatNaira(j.salary_max)}`
          }
        } else if (j.salary_min) {
          payLabel = `${formatNaira(j.salary_min)}+`
        } else if (j.salary_max) {
          payLabel = `Up to ${formatNaira(j.salary_max)}`
        } else {
          const pay = Number(j.pay || j.salary || j.amount || 0)
          payLabel = pay ? formatNaira(pay) : (j.price || j.pay_label || 'Negotiable')
        }
      }
      
      // Get vendor logo if available
      const vendorLogo = j.vendor?.store_logo || null
      const logoText = initials(company)
      
      return {
        id: j.id ?? `db-${idx}`,
        title,
        company,
        location,
        type,
        payLabel,
        logoText,
        vendorLogo, // Add vendor logo URL
        applicants_count: j.applicants_count || j.applications_count || 0,
      }
    })
  }

  return JOBS_SEED.map((j) => ({
    ...j,
    payLabel: formatNaira(j.pay),
    logoText: j.logo || initials(j.company),
    vendorLogo: null,
  }))
})

const jobsMenuItems = computed(() => jobsList.value.slice(0, 6))
const jobsSectionItems = computed(() => jobsList.value.slice(0, 8))

const logisticsMenuItems = computed(() => {
  const list = Array.isArray(props.logisticsAgentsPreview) ? props.logisticsAgentsPreview : []
  return list.slice(0, 6).map((a) => ({
    id: a.id,
    name: a.name || 'Logistics Agent',
    coverage: logisticsCoverageLabel(a.delivery_coverage),
    rating: Number(a.average_rating || 0),
    online: !!a.is_online,
  }))
})

// --------------------
// Hero carousel data (vendor banner slots with fallback)
// --------------------
const heroSlides = computed(() => {
  const list = Array.isArray(props.heroSlides) ? props.heroSlides : []
  // Debug: Log banner data in development
  if (process.env.NODE_ENV === 'development' && list.length > 0) {
    console.log('Hero Slides Data:', list)
    list.forEach((slide, idx) => {
      if (slide.type === 'customizer') {
        console.log(`Slide ${idx} (Customizer):`, {
          hasConfig: !!slide.customizer_config,
          configKeys: slide.customizer_config ? Object.keys(slide.customizer_config) : [],
          textElements: slide.customizer_config?.textElements?.length || 0,
          buttons: slide.customizer_config?.buttons?.length || 0,
        })
      } else {
        console.log(`Slide ${idx} (Standard):`, {
          title: slide.title,
          subtitle: slide.subtitle,
          discount: slide.discount,
          buttonText: slide.buttonText,
        })
      }
    })
  }
  if (list.length > 0) return list
  // Default beautiful slides with online images
  return [
    {
      image: 'https://images.unsplash.com/photo-1607082349566-187342175e2f?auto=format&fit=crop&w=1600&q=90',
      image_mobile: 'https://images.unsplash.com/photo-1607082349566-187342175e2f?auto=format&fit=crop&w=800&q=90',
      title: 'Mega Sale',
      subtitle: 'Discover incredible deals on your favorite items!',
      discount: 'Up to 70% OFF',
      buttonText: 'Shop All Deals',
      buttonLink: '/products',
      buttonBg: '#F97316',
      buttonTextColor: '#FFFFFF',
      textPosition: 'left', // left, center, or right
      textAlign: 'left',
      animations: {
        title: 'slide-left', // slide-left, slide-right, slide-top, slide-bottom, fade-in
        discount: 'slide-right',
        subtitle: 'slide-bottom',
        button: 'slide-bottom',
      },
    },
    {
      image: 'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?auto=format&fit=crop&w=1600&q=90',
      image_mobile: 'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?auto=format&fit=crop&w=800&q=90',
      title: 'Fresh Arrivals',
      subtitle: 'New products added daily - Shop the latest trends!',
      discount: '50% OFF',
      buttonText: 'Explore Now',
      buttonLink: '/products',
      buttonBg: '#10B981',
      buttonTextColor: '#FFFFFF',
      textPosition: 'right', // left, center, or right
      textAlign: 'right',
      animations: {
        title: 'slide-right',
        discount: 'slide-left',
        subtitle: 'slide-top',
        button: 'slide-top',
      },
    },
    {
      image: 'https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?auto=format&fit=crop&w=1600&q=90',
      image_mobile: 'https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?auto=format&fit=crop&w=800&q=90',
      title: 'Flash Deals',
      subtitle: 'Limited time offers - Don\'t miss out!',
      discount: 'Up to 60% OFF',
      buttonText: 'Shop Now',
      buttonLink: '/products',
      buttonBg: '#EF4444',
      buttonTextColor: '#FFFFFF',
      textPosition: 'center', // left, center, or right
      textAlign: 'center',
      animations: {
        title: 'slide-top',
        discount: 'slide-bottom',
        subtitle: 'fade-in',
        button: 'slide-left',
      },
    },
  ]
})

// Always 2 slots: index 0 = Hero Right Side Top, index 1 = Hero Right Side Bottom
const heroSideBanners = computed(() => {
  const list = Array.isArray(props.heroSideBanners) ? props.heroSideBanners : []
  const fallbackTop = {
    image: 'https://images.unsplash.com/photo-1522335789203-aabd1fc54bc9?auto=format&fit=crop&w=1200&q=80',
    title: 'Beauty Picks',
    description: 'Glow up with trending cosmetics',
    buttonText: 'Shop Beauty',
    buttonLink: '/products?category=cosmetics',
  }
  const fallbackBottom = {
    image: 'https://images.unsplash.com/photo-1526170375885-4d8ecf77b99f?auto=format&fit=crop&w=1200&q=80',
    title: 'Daily Deals',
    description: 'Fresh discounts updated daily',
    buttonText: 'Explore Deals',
    buttonLink: '/products',
  }
  if (list.length >= 2) return list
  if (list.length === 1) return [list[0], null]
  return [fallbackTop, fallbackBottom]
})

const getHeroSlideImage = (slide) => {
  if (!slide) return null
  // For customizer banners, use mobile image if available and on mobile
  if (slide.type === 'customizer') {
    return (!isDesktop.value && slide.image_mobile) ? slide.image_mobile : slide.image
  }
  // For standard banners
  return (!isDesktop.value && slide.image_mobile) ? slide.image_mobile : slide.image
}

const heroSlideIndex = ref(0)
const heroSlideVisitKey = ref(0) // Incremented when slide changes so customizer animations re-run on the active slide
const isHeroSliderPaused = ref(false)
let heroCarouselInterval = null

const nextHeroSlide = () => {
  const len = heroSlides.value.length || 1
  heroSlideIndex.value = (heroSlideIndex.value + 1) % len
  heroSlideVisitKey.value += 1
}

const prevHeroSlide = () => {
  const len = heroSlides.value.length || 1
  heroSlideIndex.value = (heroSlideIndex.value - 1 + len) % len
  heroSlideVisitKey.value += 1
}

const goToHeroSlide = (index) => {
  if (heroSlideIndex.value === index) return
  heroSlideIndex.value = index
  heroSlideVisitKey.value += 1
}

// Promotions slider
const promoIndex = ref(0)
const promoVisible = computed(() => (isDesktop.value ? 3 : 1))
const promoTotalPages = computed(() => {
  const list = props.homepagePromotions || []
  const v = promoVisible.value
  return v > 0 ? Math.ceil(list.length / v) : 1
})
const goPromoPrev = () => {
  promoIndex.value = (promoIndex.value - 1 + promoTotalPages.value) % promoTotalPages.value
}
const goPromoNext = () => {
  promoIndex.value = (promoIndex.value + 1) % promoTotalPages.value
}
const promoDotActive = (pageIndex) => promoIndex.value === pageIndex
const badgeColorClass = (color) => {
  const map = {
    'orange-500': 'bg-orange-500/90',
    'pink-500': 'bg-pink-500/90',
    'blue-500': 'bg-blue-500/90',
    'red-500': 'bg-red-500/90',
    'green-500': 'bg-green-500/90',
    'purple-500': 'bg-purple-500/90',
  }
  const key = (color || 'orange-500').replace(/^bg-/, '')
  return map[key] || 'bg-orange-500/90'
}

const pauseHeroSlider = () => {
  isHeroSliderPaused.value = true
  if (heroCarouselInterval) {
    clearInterval(heroCarouselInterval)
    heroCarouselInterval = null
  }
}

const resumeHeroSlider = () => {
  isHeroSliderPaused.value = false
  if (heroCarouselInterval) {
    clearInterval(heroCarouselInterval)
  }
  heroCarouselInterval = setInterval(() => {
    if (!isHeroSliderPaused.value) {
      nextHeroSlide()
    }
  }, 5000)
}

onMounted(() => {
  if (heroSlides.value.length > 1) {
    heroCarouselInterval = setInterval(() => {
      if (!isHeroSliderPaused.value) {
        nextHeroSlide()
      }
    }, 5000)
  }
})

onBeforeUnmount(() => {
  if (heroCarouselInterval) clearInterval(heroCarouselInterval)
})

// Hero main slider design dimensions (same as admin customizer / Main Hero Slider slot)
const heroDesignDimensions = computed(() => {
  const dims = props.heroMainSliderDimensions || { desktop: { width: 1200, height: 550 }, mobile: { width: 540, height: 360 } }
  return isDesktop.value ? (dims.desktop || { width: 1200, height: 550 }) : (dims.mobile || { width: 540, height: 360 })
})
// Scale so banner height fits exactly the left big banner container (width may overflow and is centered + clipped)
const heroBannerScale = computed(() => {
  const size = heroMainSize.value
  const d = heroDesignDimensions.value
  if (!d?.height || size.height <= 0) return 1
  return size.height / d.height
})

const activeHeroSlide = computed(() => {
  const base = heroSlides.value[heroSlideIndex.value] || heroSlides.value[0] || {}
  const image = (!isDesktop.value && base.image_mobile) ? base.image_mobile : base.image
  return { ...base, image }
})
const activeHeroDiscountParts = computed(() => {
  const raw = String(activeHeroSlide.value?.discount || '').trim()
  if (!raw) return { prefix: 'Up to', highlight: '70% OFF' }
  const lower = raw.toLowerCase()
  if (lower.startsWith('up to')) {
    const rest = raw.slice(5).trim()
    return { prefix: 'Up to', highlight: rest || raw }
  }
  return { prefix: 'Up to', highlight: raw }
})

// --------------------
// Flash sales + Top products (design-first placeholders)
// --------------------
// Flash Sale Countdown Timer System
// Handles multiple products, each with its own unique end_time
const nowMs = ref(Date.now())
let nowInterval = null

// Initialize countdown timer system
onMounted(() => {
  // Update current time every second for all countdowns
  nowInterval = setInterval(() => {
    nowMs.value = Date.now()
  }, 1000)
})

onBeforeUnmount(() => {
  if (nowInterval) {
    clearInterval(nowInterval)
    nowInterval = null
  }
})

/**
 * Format countdown timer for a flash sale product
 * @param {number} targetMs - End time in milliseconds
 * @returns {string} - Formatted countdown string (e.g., "02h 18m 27s") or "EXPIRED"
 */
const formatCountdown = (targetMs) => {
  if (!targetMs || targetMs <= 0) {
    return 'EXPIRED'
  }
  
  const currentTime = nowMs.value
  const delta = Math.max(0, targetMs - currentTime)
  
  // If time has passed, return EXPIRED
  if (delta <= 0) {
    return 'EXPIRED'
  }
  
  // Calculate hours, minutes, and seconds
  const totalSeconds = Math.floor(delta / 1000)
  const h = Math.floor(totalSeconds / 3600)
  const m = Math.floor((totalSeconds % 3600) / 60)
  const s = totalSeconds % 60
  
  // Format with leading zeros
  if (h > 0) {
    return `${String(h).padStart(2, '0')}h ${String(m).padStart(2, '0')}m ${String(s).padStart(2, '0')}s`
  }
  return `${String(m).padStart(2, '0')}m ${String(s).padStart(2, '0')}s`
}

/**
 * Check if a flash sale product has expired
 * @param {number} targetMs - End time in milliseconds
 * @returns {boolean} - True if expired, false otherwise
 */
const isExpired = (targetMs) => {
  if (!targetMs || targetMs <= 0) return true
  return targetMs <= nowMs.value
}

// Get all flash sales and their products from props
const flashSaleData = computed(() => {
  if (!props.flashSales || props.flashSales.length === 0) return null
  // Return the first flash sale for title/header, but we'll collect products from all
  return props.flashSales[0]
})

// Collect ALL approved flash sale products from ALL flash sales
const flashItems = computed(() => {
  if (!props.flashSales || props.flashSales.length === 0) return []
  
  const now = Date.now()
  const allProducts = []
  
  // Collect products from all flash sales
  props.flashSales.forEach(flashSale => {
    if (flashSale && flashSale.products && Array.isArray(flashSale.products)) {
      flashSale.products.forEach(product => {
        allProducts.push(product)
      })
    }
  })
  
  if (allProducts.length === 0) return []
  
  // Filter out expired products and map remaining products
  return allProducts
    .filter(product => {
      // Check if product has expired
      if (product.end_time_timestamp) {
        const endTime = Number(product.end_time_timestamp)
        if (!isNaN(endTime) && endTime > 0 && endTime <= now) {
          return false // Product has expired
        }
      } else if (product.end_time) {
        const endTime = new Date(product.end_time).getTime()
        if (!isNaN(endTime) && endTime > 0 && endTime <= now) {
          return false // Product has expired
        }
      }
      return true // Product is still active
    })
    .map(product => {
    // Get product image
    const image = product.images && product.images.length > 0 
      ? (typeof product.images[0] === 'string' 
          ? (product.images[0].startsWith('http') || product.images[0].startsWith('/') 
              ? product.images[0] 
              : `/storage/${product.images[0]}`)
          : (product.images[0]?.url 
              ? (product.images[0].url.startsWith('http') || product.images[0].url.startsWith('/')
                  ? product.images[0].url
                  : `/storage/${product.images[0].url}`)
              : PLACEHOLDER_PRODUCT))
      : PLACEHOLDER_PRODUCT
    
    // Calculate stock percentage
    const quantityAllocated = product.quantity_allocated || 0
    const quantityRemaining = product.quantity_remaining || 0
    const stockLeft = quantityAllocated > 0 
      ? (quantityRemaining / quantityAllocated) 
      : 0
    
    // Get prices - handle variable products
    let displayPrice = parseFloat(product.flash_sale_price || 0)
    let displayOriginalPrice = parseFloat(product.original_price || 0)
    
    if (product.type === 'variable' && product.price_display === 'range' && product.price_min) {
      displayPrice = parseFloat(product.price_min || product.flash_sale_price || 0)
      displayOriginalPrice = parseFloat(product.original_price || 0)
    }
    
    // Calculate discount percentage (use from backend if available, otherwise calculate)
    const discountPercent = product.discount_percentage 
      ? parseFloat(product.discount_percentage)
      : (displayOriginalPrice > 0 ? Math.round(((displayOriginalPrice - displayPrice) / displayOriginalPrice) * 100) : 0)
    
    // Get end time timestamp for this specific product - MUST be unique per product
    // Each product has its own end_time set by the vendor when creating the flash sale
    let endTimeMs = null
    
    // Priority 1: Use end_time_timestamp from backend (already in milliseconds, unique per product)
    if (product.end_time_timestamp) {
      endTimeMs = Number(product.end_time_timestamp)
      // Validate it's a valid number and positive
      if (isNaN(endTimeMs) || endTimeMs <= 0) {
        console.warn(`Invalid end_time_timestamp for product ${product.id}:`, product.end_time_timestamp)
        endTimeMs = null
      }
    }
    
    // Priority 2: Parse end_time ISO string if timestamp not available
    if (!endTimeMs && product.end_time) {
      try {
        const parsedDate = new Date(product.end_time)
        endTimeMs = parsedDate.getTime()
        // Validate the parsed date
        if (isNaN(endTimeMs) || endTimeMs <= 0) {
          console.warn(`Invalid end_time for product ${product.id}:`, product.end_time)
          endTimeMs = null
        }
      } catch (e) {
        console.warn(`Error parsing end_time for product ${product.id}:`, e)
        endTimeMs = null
      }
    }
    
    // Priority 3: Fallback (should not happen if vendor set end_time correctly)
    if (!endTimeMs || endTimeMs <= 0) {
      console.warn(`No valid end_time for product ${product.id} (${product.name}), using 24h fallback`)
      // Fallback: 24 hours from now (but this should not happen in production)
      endTimeMs = Date.now() + 24 * 60 * 60 * 1000
    }
    
    return {
      id: product.id,
      name: product.name,
      slug: product.slug,
      type: product.type || 'simple',
      price: displayPrice,
      oldPrice: displayOriginalPrice,
      stockLeft: Math.max(0, Math.min(1, stockLeft)),
      image: image,
      endsAtMs: endTimeMs, // UNIQUE end time for THIS specific product (from vendor's end_time setting)
      quantity_remaining: product.quantity_remaining || 0,
      quantity_allocated: product.quantity_allocated || 0,
      discount_percentage: discountPercent,
    }
  })
})

// Use top products from props (admin-set is_top_product)
const topProducts = computed(() => {
  if (props.topProducts && props.topProducts.length > 0) {
    return props.topProducts.map(p => ({
      id: p.id,
      name: p.name,
      slug: p.slug,
      price: p.price || p.price_min || 0,
      oldPrice: p.oldPrice || null,
      price_display: p.price_display || `₦${(p.price || p.price_min || 0).toLocaleString()}`,
      image: p.image || PLACEHOLDER_PRODUCT,
      rating: p.rating || 4.0,
      reviews: p.reviews || 0,
      vendor: p.vendor || {},
    }))
  }
  return []
})

// --------------------
// Browse by category (swipeable ribbon + filtered products)
// --------------------
// Use only categories from database (created by admin) with subcategories
const browseCategories = computed(() => {
  // Only use categories from database - no seed categories
  return (props.categories || [])
    .map((c) => ({ 
      key: c.slug || slugify(c.name), 
      slug: c.slug || slugify(c.name),
      name: c.name,
      icon: c.icon || null,
      id: c.id || null,
      subcategories: (c.subcategories || []).map((sub) => ({
        key: sub.slug || slugify(sub.name),
        slug: sub.slug || slugify(sub.name),
        name: sub.name,
        icon: null, // Subcategories don't have icons
        id: sub.id || null,
        parentId: c.id,
      }))
    }))
    .filter((c) => c.key && c.name)
})

// Initialize selected category from props or first category
const selectedBrowseCategory = ref(props.selectedCategorySlug || null)
const ensureSelectedBrowseCategory = () => {
  if (selectedBrowseCategory.value) return
  const first = browseCategories.value?.[0]
  if (first) selectedBrowseCategory.value = first.slug || first.key
}
ensureSelectedBrowseCategory()

// Handle category selection - load products on same page
const selectCategory = (category) => {
  const categorySlug = category.slug || category.key
  selectedBrowseCategory.value = categorySlug
  
  // Navigate to same page with category parameter (preserve scroll position)
  router.get('/', { category: categorySlug }, {
    preserveState: true,
    preserveScroll: true,
    only: ['categoryProducts', 'selectedCategorySlug'],
  })
}

// Get the selected category name
const getSelectedCategoryName = () => {
  if (!selectedBrowseCategory.value) return 'Category'
  const category = browseCategories.value.find(x => (x.slug || x.key) === selectedBrowseCategory.value)
  return category?.name || 'Category'
}

const categoryToProductTheme = (key) => {
  const k = String(key || '').toLowerCase()
  if (k.includes('electric products') || (k.includes('electric') && (k.includes('bike') || k.includes('car')))) return 'electric'
  if (k.includes('elect') || k.includes('gadget')) return 'electronics'
  if (k.includes('fashion')) return 'fashion'
  if (k.includes('shoe')) return 'shoes'
  if (k.includes('bag')) return 'bags'
  if (k.includes('cosmetic') || k.includes('makeup') || k.includes('beauty')) return 'beauty'
  if (k.includes('health')) return 'health'
  if (k.includes('home') || k.includes('living')) return 'home'
  if (k.includes('kitchen')) return 'kitchen'
  if (k.includes('groc') || k.includes('food')) return 'food'
  if (k.includes('baby') || k.includes('toy')) return 'kids'
  if (k.includes('sport')) return 'sports'
  if (k.includes('auto') || k.includes('motor')) return 'auto'
  if (k.includes('tool')) return 'tools'
  if (k.includes('jewel') || k.includes('watch')) return 'jewelry'
  if (k.includes('book') || k.includes('station')) return 'books'
  if (k.includes('pet')) return 'pets'
  if (k.includes('office')) return 'office'
  if (k.includes('digital')) return 'digital'
  return 'misc'
}

const THEME_IMAGES = {
  electric: [
    'https://images.unsplash.com/photo-1563720223185-11003d516935?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1558981403-c5f9891b6a4d?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1533473359331-0135ef1b58bf?auto=format&fit=crop&w=1200&q=80',
  ],
  electronics: [
    'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1527443154391-507e9dc6c5cc?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1526170375885-4d8ecf77b99f?auto=format&fit=crop&w=1200&q=80',
  ],
  fashion: [
    'https://images.unsplash.com/photo-1520975693411-bb0b6b85a6c0?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1520975983430-3dd1c7c7a7f0?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1512436991641-6745cdb1723f?auto=format&fit=crop&w=1200&q=80',
  ],
  shoes: [
    'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1528701800489-20be3c0ea49d?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1528701800489-20be3c0ea49d?auto=format&fit=crop&w=1200&q=80',
  ],
  bags: [
    'https://images.unsplash.com/photo-1526170375885-4d8ecf77b99f?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1520975682031-a4c3c4e31f4a?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1520975983430-3dd1c7c7a7f0?auto=format&fit=crop&w=1200&q=80',
  ],
  beauty: [
    'https://images.unsplash.com/photo-1522335789203-aabd1fc54bc9?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1526045612212-70caf35c14df?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1512496015851-a90fb38ba796?auto=format&fit=crop&w=1200&q=80',
  ],
  health: [
    'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1517832207067-4db24a2ae47c?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1519861155730-0b5fbf0dd889?auto=format&fit=crop&w=1200&q=80',
  ],
  home: [
    'https://images.unsplash.com/photo-1524758631624-e2822e304c36?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1505693314120-0d443867891c?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1505691938895-1758d7feb511?auto=format&fit=crop&w=1200&q=80',
  ],
  kitchen: [
    'https://images.unsplash.com/photo-1504754524776-8f4f37790ca0?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1529692236671-f1f6cf9683ba?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1556910103-1c02745aae4d?auto=format&fit=crop&w=1200&q=80',
  ],
  food: [
    'https://images.unsplash.com/photo-1540189549336-e6e99c3679fe?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1504754524776-8f4f37790ca0?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=1200&q=80',
  ],
  kids: [
    'https://images.unsplash.com/photo-1607082349566-1870fdc5b9a6?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1607082349566-1870fdc5b9a6?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1520975916090-3105956dac38?auto=format&fit=crop&w=1200&q=80',
  ],
  sports: [
    'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1526406915894-6c228685b79a?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1502904550040-7534597429ae?auto=format&fit=crop&w=1200&q=80',
  ],
  auto: [
    'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1489824904134-891ab64532f1?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1533473359331-0135ef1b58bf?auto=format&fit=crop&w=1200&q=80',
  ],
  tools: [
    'https://images.unsplash.com/photo-1581578731548-c64695cc6952?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1581091215367-59ab6f43f1a1?auto=format&fit=crop&w=1200&q=80',
  ],
  jewelry: [
    'https://images.unsplash.com/photo-1522312346375-d1a52e2b99b3?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1522312346375-d1a52e2b99b3?auto=format&fit=crop&w=1200&q=80',
  ],
  books: [
    'https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1519681393784-d120267933ba?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?auto=format&fit=crop&w=1200&q=80',
  ],
  pets: [
    'https://images.unsplash.com/photo-1518717758536-85ae29035b6d?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1530281700549-e82e7bf110d6?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1518717758536-85ae29035b6d?auto=format&fit=crop&w=1200&q=80',
  ],
  office: [
    'https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1521737604893-d14cc237f11d?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=1200&q=80',
  ],
  digital: [
    'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1516387938699-a93567ec168e?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=1200&q=80',
  ],
  misc: [
    'https://images.unsplash.com/photo-1512496015851-a90fb38ba796?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1512436991641-6745cdb1723f?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1524758631624-e2822e304c36?auto=format&fit=crop&w=1200&q=80',
  ],
}

const randomProductsForCategory = (cat) => {
  const theme = categoryToProductTheme(cat.key)
  const imgs = THEME_IMAGES[theme] || THEME_IMAGES.misc
  const baseNames = {
    electric: ['Electric Bike', 'Electric Scooter', 'Electric Car Charger', 'E‑Bike Helmet', 'EV Cable', 'E‑Bike Lock', 'Electric Hoverboard', 'EV Accessories'],
    electronics: ['Wireless Earbuds', 'Smart Watch', 'Gaming Mouse', 'Laptop Stand', 'Bluetooth Speaker', 'USB-C Hub', '4K Monitor', 'Power Bank'],
    fashion: ['Streetwear Hoodie', 'Classic Shirt', 'Denim Jeans', 'Summer Dress', 'Casual Tee', 'Blazer Jacket', 'Polo Shirt', 'Skirt'],
    shoes: ['Running Sneakers', 'Leather Loafers', 'Slide Sandals', 'Sport Shoes', 'Canvas Sneakers', 'Formal Shoes', 'Kids Sneakers', 'Women Heels'],
    bags: ['Leather Handbag', 'Travel Backpack', 'Wallet & Purse', 'Laptop Bag', 'Crossbody Bag', 'Duffel Bag', 'Mini Bag', 'Luggage Set'],
    beauty: ['Lipstick Set', 'Skincare Serum', 'Makeup Brush Kit', 'Perfume', 'Face Cleanser', 'Hair Oil', 'Body Lotion', 'Beauty Blender'],
    health: ['Dumbbell Set', 'Yoga Mat', 'Vitamin Pack', 'Fitness Band', 'Blood Pressure Monitor', 'First Aid Kit', 'Protein Powder', 'Smart Scale'],
    home: ['Modern Chair', 'Wall Art', 'Curtain Set', 'Table Lamp', 'Storage Box', 'Sofa Throw', 'Rug', 'Frame Set'],
    kitchen: ['Non-stick Pan', 'Knife Set', 'Air Fryer', 'Dinner Set', 'Food Storage', 'Baking Tray', 'Mixer', 'Utensil Kit'],
    food: ['Snack Pack', 'Organic Spices', 'Coffee Beans', 'Tea Selection', 'Cooking Oil', 'Breakfast Cereal', 'Beverage Mix', 'Seasoning Set'],
    kids: ['Building Blocks', 'Educational Toy', 'Baby Stroller', 'Diapers Pack', 'Baby Bottle', 'Toy Car', 'Doll Set', 'Kids Backpack'],
    sports: ['Sportswear Set', 'Camping Tent', 'Hiking Bag', 'Bike Helmet', 'Team Ball', 'Fitness Gloves', 'Water Bottle', 'Outdoor Lamp'],
    auto: ['Car Vacuum', 'Phone Holder', 'Car Charger', 'Seat Cover', 'Tool Kit', 'LED Headlight', 'Cleaning Wax', 'Tire Inflator'],
    tools: ['Cordless Drill', 'Hand Tool Set', 'Safety Gloves', 'Measuring Tape', 'Extension Cord', 'Wrench Set', 'Screwdriver Kit', 'Plier Set'],
    jewelry: ['Wrist Watch', 'Gold Necklace', 'Earrings', 'Bracelet', 'Ring Set', 'Men’s Chain', 'Women’s Set', 'Smart Watch'],
    books: ['Bestseller Book', 'Notebook Set', 'Planner', 'Office Pens', 'Art Kit', 'Stationery Pack', 'Craft Paper', 'Markers'],
    pets: ['Pet Food', 'Pet Toy', 'Grooming Brush', 'Pet Collar', 'Pet Bed', 'Treats', 'Shampoo', 'Pet Bowl'],
    office: ['Desk Organizer', 'Office Chair', 'Printer Paper', 'File Folder', 'Desk Lamp', 'Mouse Pad', 'Stapler', 'Notebook'],
    digital: ['Website Theme', 'Design Templates', 'Online Course', 'E-book Bundle', 'Software License', 'UI Kit', 'Stock Assets', 'Icon Pack'],
    misc: ['Gift Set', 'Seasonal Decor', 'Clearance Bundle', 'Wholesale Pack', 'Surprise Box', 'Daily Deal', 'Trending Item', 'Limited Offer'],
  }
  const names = baseNames[theme] || baseNames.misc
  const out = []
  for (let i = 0; i < 18; i++) {
    const base = names[i % names.length]
    const label = i >= names.length ? `${base} ${i - names.length + 2}` : base
    out.push({
      id: `${cat.key}-${i}`,
      name: label,
      price: (Math.round((19 + i * 6 + (cat.key.length % 7) * 3) * 100) / 100),
      image: imgs[i % imgs.length],
      rating: 4,
      reviews: 200 + i * 61,
    })
  }
  return out
}

const browseProducts = computed(() => {
  const map = {}
  browseCategories.value.forEach((c) => {
    map[c.key] = randomProductsForCategory(c)
  })
  return map
})

// Use real products from database if available, otherwise fallback to mock data
const visibleBrowseProducts = computed(() => {
  // If we have category products from database, use those
  if (props.categoryProducts && props.categoryProducts.length > 0) {
    return props.categoryProducts.map(p => ({
      id: p.id,
      name: p.name,
      slug: p.slug,
      price: p.price || p.price_min || 0,
      oldPrice: p.oldPrice || p.price_max || null,
      image: p.image || PLACEHOLDER_PRODUCT,
      rating: p.rating || 4.0,
      reviews: p.reviews || 0,
      vendor: p.vendor,
    }))
  }
  
  // Fallback to mock data
  ensureSelectedBrowseCategory()
  const key = selectedBrowseCategory.value
  return browseProducts.value[key] || []
})

// Product quick-view modal (for category cards)
const showProductModal = ref(false)
const modalProduct = ref(null)

const openProductModal = (product) => {
  modalProduct.value = product
  showProductModal.value = true
}
const closeProductModal = () => {
  showProductModal.value = false
  modalProduct.value = null
}

// Cart URL: guest/cart for guests, buyer/cart for authenticated buyers
const cartUrl = computed(() => (isAuthenticated.value ? '/buyer/cart' : '/guest/cart'))
// Checkout URL: guest/checkout for guests, buyer flow for authenticated
const checkoutUrl = computed(() => (isAuthenticated.value ? '/buyer/cart' : '/guest/checkout'))

const addToCartPreview = (product) => {
  if (!product || !product.id) {
    toast.error('Invalid product', { description: 'Product information is missing', duration: 3000 })
    return
  }

  const url = cartUrl.value
  const payload = {
    product_id: product.id,
    quantity: 1,
    ...(product.variation_id ? { variation_id: product.variation_id } : {}),
  }

  router.post(url, payload, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: (responsePage) => {
      const newCartCount = responsePage?.props?.cartCount ?? cartCount.value + 1
      cartCount.value = newCartCount
      router.reload({
        only: ['cartItems', 'cartSubtotal', 'cartCount'],
        preserveScroll: true,
        preserveState: true,
      })
      toast.success('Item added to cart!', {
        description: `${product.name || 'Product'} has been added to your cart`,
        duration: 3000,
      })
    },
    onError: (errors) => {
      toast.error('Failed to add item to cart', {
        description: errors?.product?.[0] || errors?.message || 'Please try again',
        duration: 3000,
      })
    },
  })
}

const addToWishlistPreview = (product) => {
  if (!product || !product.id) {
    toast.error('Invalid product', { description: 'Product information is missing', duration: 3000 })
    return
  }

  // Check authentication
  if (!isAuthenticated.value) {
    toast.error('Please login', { description: 'You need to be logged in to add items to wishlist', duration: 3000 })
    router.visit('/buyer/login')
    return
  }

  router.post('/buyer/favorites/toggle', {
    product_id: product.id
  }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: (responsePage) => {
      // Update wishlist count
      const newFavoriteCount = responsePage.props.favoriteCount ?? wishlistCount.value
      wishlistCount.value = newFavoriteCount
      
      // Check if product is now in favorites
      const favoriteIds = responsePage.props.favoriteIds || []
      const isFavorite = favoriteIds.includes(product.id)
      
      toast.success(isFavorite ? 'Added to wishlist!' : 'Removed from wishlist!', {
        description: `${product.name || 'Product'} ${isFavorite ? 'has been added to' : 'has been removed from'} your wishlist`,
        duration: 3000,
      })
    },
    onError: (errors) => {
      toast.error('Failed to update wishlist', {
        description: errors.product?.[0] || errors.message || 'Please try again',
        duration: 3000,
      })
    }
  })
}

const addToComparePreview = (product) => {
  if (!product || !product.id) {
    toast.error('Invalid product', { description: 'Product information is missing', duration: 3000 })
    return
  }

  // Check authentication
  if (!isAuthenticated.value) {
    toast.error('Please login', { description: 'You need to be logged in to compare products', duration: 3000 })
    router.visit('/buyer/login')
    return
  }

  router.post('/buyer/compare/toggle', {
    product_id: product.id
  }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: (responsePage) => {
      // Update compare count
      const newCompareCount = responsePage.props.compareCount ?? compareCount.value
      compareCount.value = newCompareCount
      
      // Check if product is now in compare
      const compareIds = responsePage.props.compareIds || []
      const inCompare = compareIds.includes(product.id)
      
      toast.success(inCompare ? 'Added to compare!' : 'Removed from compare!', {
        description: `${product.name || 'Product'} ${inCompare ? 'has been added to' : 'has been removed from'} your compare list`,
        duration: 3000,
      })
    },
    onError: (errors) => {
      toast.error('Failed to update compare list', {
        description: errors.product?.[0] || errors.message || 'Please try again',
        duration: 3000,
      })
    }
  })
}

const catRibbonRef = ref(null)
const canScrollCatLeft = ref(false)
const canScrollCatRight = ref(false)

const updateCatScrollState = () => {
  const el = catRibbonRef.value
  if (!el) return
  canScrollCatLeft.value = el.scrollLeft > 0
  canScrollCatRight.value = el.scrollLeft + el.clientWidth < el.scrollWidth - 1
}

const scrollCats = async (dir) => {
  const el = catRibbonRef.value
  if (!el) return
  const amount = Math.max(220, Math.floor(el.clientWidth * 0.7))
  el.scrollBy({ left: dir * amount, behavior: 'smooth' })
  await nextTick()
  setTimeout(updateCatScrollState, 200)
}

onMounted(() => {
  nextTick(() => updateCatScrollState())
  window.addEventListener('resize', updateCatScrollState)
})
onBeforeUnmount(() => {
  window.removeEventListener('resize', updateCatScrollState)
})

const renderStars = (rating) => {
  const r = Math.max(0, Math.min(5, Number(rating) || 0))
  const full = Math.floor(r)
  const empty = 5 - full
  return { full, empty }
}

const categoryIcon = (category) => {
  // Use icon from database if available (only for parent categories, not subcategories)
  if (category?.icon) {
    // Icon might already have 'bi-' prefix or might not
    const icon = String(category.icon)
    if (icon.startsWith('bi-')) {
      return icon
    }
    return `bi-${icon}`
  }
  // Fallback to name-based icon detection if no icon in database
  const n = String(category?.name || '').toLowerCase()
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

const subcategoryIcon = (label) => {
  const n = String(label || '').toLowerCase()
  if (n.includes('phone')) return 'bi-phone'
  if (n.includes('charger') || n.includes('cable')) return 'bi-plug'
  if (n.includes('power bank')) return 'bi-battery-charging'
  if (n.includes('laptop') || n.includes('computer')) return 'bi-laptop'
  if (n.includes('mouse')) return 'bi-mouse'
  if (n.includes('keyboard')) return 'bi-keyboard'
  if (n.includes('ssd') || n.includes('usb')) return 'bi-usb'
  if (n.includes('tablet')) return 'bi-tablet'
  if (n.includes('headphone') || n.includes('earbud') || n.includes('audio') || n.includes('speaker')) return 'bi-headphones'
  if (n.includes('smartwatch')) return 'bi-smartwatch'
  if (n.includes('smart home')) return 'bi-house-gear'
  if (n.includes('camera')) return 'bi-camera'
  if (n.includes('gaming')) return 'bi-controller'
  if (n.includes('dress') || n.includes('t-shirt') || n.includes('shirt') || n.includes('trouser') || n.includes('jean') || n.includes('hoodie') || n.includes('jacket') || n.includes('sweater')) return 'bi-bag'
  if (n.includes('native')) return 'bi-award'
  if (n.includes('underwear') || n.includes('lingerie')) return 'bi-heart'
  if (n.includes('shoe') || n.includes('sneaker') || n.includes('sandal') || n.includes('slipper')) return 'bi-shoe-print'
  if (n.includes('belt') || n.includes('cap') || n.includes('hat') || n.includes('sunglass') || n.includes('scarf') || n.includes('glove')) return 'bi-sunglasses'
  if (n.includes('skincare') || n.includes('haircare') || n.includes('makeup') || n.includes('fragrance') || n.includes('hygiene')) return 'bi-stars'
  if (n.includes('fitness')) return 'bi-activity'
  if (n.includes('vitamin') || n.includes('supplement')) return 'bi-capsule'
  if (n.includes('medical') || n.includes('monitor') || n.includes('first aid')) return 'bi-heart-pulse'
  if (n.includes('furniture')) return 'bi-house'
  if (n.includes('decor') || n.includes('wall art') || n.includes('frame')) return 'bi-image'
  if (n.includes('lighting')) return 'bi-lightbulb'
  if (n.includes('curtain') || n.includes('blind')) return 'bi-border-style'
  if (n.includes('storage')) return 'bi-box'
  if (n.includes('cookware') || n.includes('utensil') || n.includes('baking')) return 'bi-egg-fried'
  if (n.includes('appliance')) return 'bi-lightning'
  if (n.includes('dining')) return 'bi-cup-hot'
  if (n.includes('snack') || n.includes('beverage') || n.includes('spice') || n.includes('season')) return 'bi-basket'
  if (n.includes('toy') || n.includes('educational')) return 'bi-puzzle'
  if (n.includes('diaper') || n.includes('wipe') || n.includes('feeding') || n.includes('stroller') || n.includes('carrier')) return 'bi-baby'
  if (n.includes('outdoor') || n.includes('camp') || n.includes('hike')) return 'bi-tree'
  if (n.includes('bicycle')) return 'bi-bicycle'
  if (n.includes('car') || n.includes('motorbike') || n.includes('spare') || n.includes('repair')) return 'bi-car-front'
  if (n.includes('tool')) return 'bi-tools'
  if (n.includes('electrical') || n.includes('plumbing') || n.includes('building') || n.includes('safety')) return 'bi-wrench-adjustable'
  if (n.includes('necklace') || n.includes('earring') || n.includes('ring') || n.includes('bracelet') || n.includes('watch')) return 'bi-gem'
  if (n.includes('book') || n.includes('office') || n.includes('writing') || n.includes('paper') || n.includes('art') || n.includes('craft')) return 'bi-book'
  if (n.includes('pet')) return 'bi-paw'
  if (n.includes('printer') || n.includes('pos')) return 'bi-printer'
  if (n.includes('software') || n.includes('course') || n.includes('e-book') || n.includes('template') || n.includes('theme') || n.includes('asset')) return 'bi-cloud-download'
  return 'bi-chevron-right'
}

// Curated (max 12) to avoid duplicates/overlapping categories in the dropdown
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

const normalizeSeedSub = (sub) => {
  if (!sub) return []
  return sub.map((x) => {
    if (typeof x === 'string') return { type: 'item', label: x, icon: subcategoryIcon(x) }
    if (x && x.type === 'header') return { type: 'header', label: x.label, icon: 'bi-folder2-open' }
    return { type: 'item', label: String(x?.label ?? ''), icon: subcategoryIcon(x?.label) }
  })
}

const menuCategories = computed(() => {
  // Use only database categories with subcategories
  return (props.categories || []).map((c) => {
    const key = c.slug || slugify(c.name) || String(c.id)
    return {
      key,
      slug: c.slug || slugify(c.name),
      name: c.name,
      icon: categoryIcon({ icon: c.icon, name: c.name }),
      subcategories: (c.subcategories || []).map((sub) => ({
        key: sub.slug || slugify(sub.name),
        slug: sub.slug || slugify(sub.name),
        name: sub.name,
        icon: null, // Subcategories don't have icons
      }))
    }
  }).slice(0, 12) // Limit to 12 categories
})

// Get the currently hovered category for subcategory display
const hoveredCategory = computed(() => {
  if (!hoveredMenuCategoryKey.value) return null
  return menuCategories.value.find(c => c.key === hoveredMenuCategoryKey.value)
})

// Hover state for header menu subcategories (reuse existing hoveredMenuCategoryKey)
const menuHoverCloseTimer = ref(null)

const showMenuSubcategories = (categoryKey) => {
  if (menuHoverCloseTimer.value) {
    clearTimeout(menuHoverCloseTimer.value)
    menuHoverCloseTimer.value = null
  }
  hoveredMenuCategoryKey.value = categoryKey
  // Debug: Check if category has subcategories
  const category = menuCategories.value.find(c => c.key === categoryKey)
  if (category && category.subcategories) {
    console.log('Category:', category.name, 'Subcategories:', category.subcategories.length)
  }
}

const hideMenuSubcategories = (delay = 200) => {
  if (menuHoverCloseTimer.value) {
    clearTimeout(menuHoverCloseTimer.value)
  }
  menuHoverCloseTimer.value = setTimeout(() => {
    hoveredMenuCategoryKey.value = null
    menuHoverCloseTimer.value = null
  }, delay)
}
</script>

<template>
  <div class="min-h-screen imart-bg">
    <Head title="Homepage 2" />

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
          <button
            type="button"
            class="imart-sidebar-icon relative"
            aria-label="Notifications"
            title="Notifications"
            @mouseenter="onSidebarNotificationsEnter"
            @mouseleave="showSidebarNotifications = false"
          >
            <i class="bi bi-bell"></i>
            <span v-if="isAuthenticated && unreadNotificationCount > 0" class="imart-sidebar-badge">
              {{ unreadNotificationCount > 9 ? '9+' : unreadNotificationCount }}
            </span>
          </button>
          <div
            v-if="showSidebarNotifications && isAuthenticated"
            class="imart-sidebar-flyout"
            @mouseenter="showSidebarNotifications = true"
            @mouseleave="showSidebarNotifications = false"
          >
            <div class="imart-sidebar-flyout-header">
              <span class="font-bold text-gray-900">Notifications</span>
              <Link href="/buyer/notifications" class="text-sm text-orange-600 hover:text-orange-700">View all</Link>
            </div>
            <div v-if="loadingNotifications" class="p-4 text-center text-gray-500 text-sm">Loading...</div>
            <div v-else-if="notifications.length === 0" class="p-4 text-center text-gray-500 text-sm">No notifications</div>
            <div v-else class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
              <div
                v-for="n in notifications.slice(0, 5)"
                :key="n.id"
                class="p-3 hover:bg-gray-50 cursor-pointer text-left"
                @click="router.visit(n.link || '/buyer/notifications'); showSidebarNotifications = false"
              >
                <p class="text-sm font-medium text-gray-900 truncate">{{ n.title || n.message }}</p>
                <p class="text-xs text-gray-500 mt-0.5">{{ formatTime(n.created_at) }}</p>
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
            v-if="showSidebarCategories && (menuCategories?.length || 0) > 0"
            class="imart-sidebar-flyout imart-sidebar-flyout--wide"
            @mouseenter="showSidebarCategoriesMenu"
            @mouseleave="hideSidebarCategoriesMenu"
          >
            <div class="imart-sidebar-flyout-header">
              <span class="font-bold text-gray-900">Categories</span>
            </div>
            <div class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
              <Link
                v-for="c in menuCategories"
                :key="c.key"
                :href="`/products?category=${encodeURIComponent(c.slug || slugify(c.name) || c.key)}`"
                class="flex items-center gap-2 p-3 hover:bg-gray-50 text-gray-800 text-sm font-medium"
                @click="showSidebarCategories = false"
              >
                <i v-if="c.icon" class="bi text-gray-600" :class="c.icon"></i>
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
            @mouseenter="showSidebarHistoryMenu"
            @mouseleave="hideSidebarHistoryMenu"
          >
            <i class="bi bi-clock-history"></i>
          </button>
          <div
            v-if="showSidebarHistory"
            class="imart-sidebar-flyout imart-sidebar-flyout--wide"
            @mouseenter="showSidebarHistoryMenu"
            @mouseleave="hideSidebarHistoryMenu"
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
                v-for="p in browsingHistory.slice(0, 10)"
                :key="p.id"
                class="flex items-center gap-3 p-3 hover:bg-gray-50 cursor-pointer"
                @click="router.visit(`/products/${p.slug}`); showSidebarHistory = false"
              >
                <img :src="p.image || PLACEHOLDER_PRODUCT" :alt="p.name" class="w-12 h-12 object-cover rounded flex-shrink-0" />
                <div class="min-w-0 flex-1">
                  <p class="text-sm font-medium text-gray-900 truncate">{{ p.name }}</p>
                  <p class="text-xs text-orange-600 font-semibold">{{ formatCurrency(getMinPrice(p)) }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="relative">
          <button
            type="button"
            class="imart-sidebar-icon"
            aria-label="Orders"
            title="My orders"
            @mouseenter="showSidebarOrdersMenu"
            @mouseleave="hideSidebarOrdersMenu"
          >
            <i class="bi bi-bag-check"></i>
          </button>
          <div
            v-if="showSidebarOrders"
            class="imart-sidebar-flyout imart-sidebar-flyout--wide"
            @mouseenter="showSidebarOrdersMenu"
            @mouseleave="hideSidebarOrdersMenu"
          >
            <div class="imart-sidebar-flyout-header flex justify-between items-center">
              <span class="font-bold text-gray-900">My Orders</span>
              <Link v-if="isAuthenticated" href="/buyer/orders" class="text-sm text-orange-600 hover:text-orange-700">View all</Link>
            </div>
            <div v-if="!isAuthenticated" class="p-4 text-center text-gray-500 text-sm">
              <p class="mb-3">Log in to view your orders</p>
              <div class="flex gap-2 justify-center">
                <Link href="/buyer/login" class="px-3 py-1.5 bg-orange-600 text-white rounded-lg text-sm hover:bg-orange-700">Login</Link>
                <Link href="/buyer/register" class="px-3 py-1.5 border border-gray-300 rounded-lg text-sm hover:bg-gray-50">Register</Link>
              </div>
            </div>
            <div v-else-if="loadingOrders" class="p-4 text-center text-gray-500 text-sm">Loading orders...</div>
            <div v-else-if="orders.length === 0" class="p-4 text-center text-gray-500 text-sm">
              <i class="bi bi-bag-x text-2xl mb-2 block text-gray-400"></i>
              <p class="mb-2">No orders yet</p>
              <Link href="/products" class="text-sm text-orange-600 hover:text-orange-700">Browse products</Link>
            </div>
            <div v-else class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
              <div
                v-for="order in orders"
                :key="order.id"
                class="flex flex-col gap-2 p-3 hover:bg-gray-50 cursor-pointer"
                @click="router.visit(`/buyer/orders/${order.id}`); showSidebarOrders = false"
              >
                <div class="flex justify-between items-start">
                  <p class="font-semibold text-gray-900 text-sm">Order #{{ order.order_number }}</p>
                  <span :class="['px-2 py-0.5 rounded text-xs font-medium', getOrderStatusColor(order.status)]">
                    {{ String(order.status).replace(/_/g, ' ').toUpperCase() }}
                  </span>
                </div>
                <p class="text-xs text-gray-500">{{ new Date(order.created_at).toLocaleDateString() }}</p>
                <div class="flex justify-between text-xs">
                  <span class="text-gray-500">{{ order.vendor?.store_name || 'N/A' }}</span>
                  <span class="font-bold text-orange-600">{{ formatCurrency(order.total) }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>
        <button type="button" class="imart-sidebar-icon" aria-label="Messages" title="Messages">
          <i class="bi bi-chat-dots"></i>
        </button>
        <Link href="/contact" class="imart-sidebar-icon" aria-label="Help" title="Help">
          <i class="bi bi-question-circle"></i>
        </Link>
        <div class="imart-sidebar-divider"></div>
        <Link href="/jobs" class="imart-sidebar-icon" aria-label="Jobs" title="Jobs">
          <i class="bi bi-briefcase"></i>
        </Link>
      </div>
    </aside>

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
        <!-- Mobile: logo + big search only -->
        <div class="imart-header-mobile md:hidden">
          <!-- Row 1: toggle + logo + categories dropdown -->
          <div class="imart-header-mobile-top">
            <div class="flex items-center gap-2">
              <button
                type="button"
                class="imart-mobile-toggle"
                aria-label="Toggle categories"
                @click.stop="showMobileCategoriesMenu = !showMobileCategoriesMenu"
              >
                <i class="bi bi-list"></i>
              </button>
              <Link href="/" class="imart-logo" aria-label="Home">
                <img :src="logoSrc" alt="Website Logo" class="imart-logo-img imart-logo-img--mobile" onerror="this.src='/images/logo2.png'; this.onerror=null;" />
              </Link>
            </div>

            <div class="relative">
              <button
                type="button"
                class="imart-mobile-catbtn"
                @click.stop="showMobileCategoriesMenu = !showMobileCategoriesMenu"
                aria-label="Categories"
              >
                <i class="bi bi-grid mr-2"></i>
                <span>Categories</span>
                <i class="bi bi-chevron-down text-xs ml-2"></i>
              </button>
              <div v-if="showMobileCategoriesMenu" class="imart-mobile-catmenu">
                <div
                  v-for="c in menuCategories"
                  :key="c.key"
                  class="imart-mobile-catitem-wrapper"
                >
                  <Link
                    :href="`/?category=${encodeURIComponent(c.slug || c.key)}`"
                    class="imart-mobile-catitem"
                    @click="showMobileCategoriesMenu = false"
                  >
                    <i class="bi text-gray-800" :class="c.icon"></i>
                    <span class="truncate flex-1">{{ c.name }}</span>
                    <i v-if="c.subcategories && c.subcategories.length > 0" class="bi bi-chevron-right text-xs ml-2"></i>
                  </Link>
                  
                  <!-- Mobile Subcategories -->
                  <div v-if="c.subcategories && c.subcategories.length > 0" class="imart-mobile-subcat-list">
                    <Link
                      v-for="sub in c.subcategories"
                      :key="sub.key"
                      :href="`/?category=${encodeURIComponent(sub.slug || sub.key)}`"
                      class="imart-mobile-subcat-item"
                      @click="showMobileCategoriesMenu = false"
                    >
                      <i class="bi bi-chevron-right text-xs mr-2 text-gray-400"></i>
                      <span class="truncate">{{ sub.name }}</span>
                    </Link>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Row 2: big search (80% width) -->
          <div class="imart-header-mobile-searchrow">
            <div class="imart-search imart-search--mobile relative">
              <input 
                class="imart-search-input" 
                type="text" 
                placeholder="Search products, brands..." 
                v-model="searchQuery"
                @input="handleSearchInput"
                @keydown="handleSearchKeydown"
                @focus="showSuggestions = searchSuggestions.length > 0"
                @blur="handleSearchBlur"
              />
              <button 
                type="button" 
                class="imart-search-btn" 
                aria-label="Search"
                @click="searchQuery.trim() && router.visit(`/products?search=${encodeURIComponent(searchQuery)}`)"
              >
                <i v-if="!isSearching" class="bi bi-search"></i>
                <i v-else class="bi bi-arrow-repeat animate-spin"></i>
              </button>
              
              <!-- Autocomplete Suggestions -->
              <div v-if="showSuggestions && searchSuggestions.length > 0" class="absolute top-full left-0 right-0 mt-1 bg-white rounded-lg shadow-xl border border-gray-200 z-50 max-h-80 overflow-y-auto">
                <Link
                  v-for="(suggestion, index) in searchSuggestions"
                  :key="suggestion.id"
                  :href="`/products/${suggestion.slug}`"
                  :class="[
                    'flex items-center gap-3 p-3 hover:bg-gray-50 transition-colors border-b border-gray-100 last:border-0',
                    index === selectedSuggestionIndex && 'bg-gray-50'
                  ]"
                  @click="showSuggestions = false"
                >
                  <img :src="getImageUrl(suggestion.image)" :alt="suggestion.name" class="w-12 h-12 object-cover rounded flex-shrink-0" />
                  <div class="flex-1 min-w-0">
                    <div class="font-medium text-gray-900 truncate">{{ suggestion.name }}</div>
                    <div class="text-sm text-gray-500 truncate">{{ suggestion.vendor }}</div>
                  </div>
                  <div class="text-sm font-semibold text-[#F68B1E] flex-shrink-0">{{ formatMoney(suggestion.price) }}</div>
                </Link>
                <Link
                  :href="`/products?search=${encodeURIComponent(searchQuery)}`"
                  class="flex items-center justify-center gap-2 py-3 px-4 text-sm font-semibold text-[#F68B1E] hover:bg-amber-50 transition-colors border-t border-gray-100"
                  @click="showSuggestions = false"
                >
                  <i class="bi bi-search"></i>
                  View all results for "{{ searchQuery }}"
                </Link>
              </div>
            </div>
          </div>
        </div>

        <!-- Desktop -->
        <div class="imart-header-inner hidden md:grid">
          <div class="imart-header-left">
            <Link href="/" class="imart-logo" aria-label="Home">
              <img :src="logoSrc" alt="Website Logo" class="imart-logo-img" onerror="this.src='/images/logo2.png'; this.onerror=null;" />
            </Link>
            <nav class="hidden lg:flex items-center gap-6 text-[15px]">
              <div class="relative" style="height: auto; min-height: fit-content;">
                <button
                  type="button"
                  class="imart-navpill imart-navpill--cat inline-flex items-center gap-2"
                  @mouseenter="openMenu('categories')"
                  @click.stop="showCategoriesMenu = !showCategoriesMenu; showAccountMenu = false; showLanguageMenu = false"
                >
                  <i class="bi bi-grid-3x3-gap text-base"></i>
                  <span>Categories</span>
                  <i class="bi bi-chevron-down text-xs"></i>
                </button>
                <div
                  class="relative"
                  style="position: absolute; top: 100%; left: 0; width: max-content; height: 0; overflow: visible; z-index: 100;"
                  @mouseenter="openMenu('categories')"
                  @mouseleave="scheduleCloseMenu('categories')"
                >
                  <div v-if="showCategoriesMenu" class="imart-menu imart-megamenu" style="overflow: visible !important; position: absolute; top: 0; left: 0;">
                    <div class="imart-megamenu-inner" style="overflow: visible !important;">
                      <div class="imart-megamenu-left imart-megamenu-left--solo">
                        <div
                          v-for="(c, index) in menuCategories"
                          :key="c.key"
                          class="imart-megamenu-cat-wrapper"
                          @mouseenter="showMenuSubcategories(c.key)"
                          @mouseleave="hideMenuSubcategories()"
                        >
                          <Link
                            :href="`/?category=${encodeURIComponent(c.slug || c.key)}`"
                            class="imart-megamenu-cat"
                            :class="{ 'imart-megamenu-cat-hovered': hoveredMenuCategoryKey === c.key }"
                          >
                            <i class="bi text-gray-800" :class="c.icon"></i>
                            <span class="truncate flex-1">{{ c.name }}</span>
                            <i v-if="c.subcategories && c.subcategories.length > 0" class="bi bi-chevron-right text-xs ml-2"></i>
                          </Link>
                        </div>
                        <div
                          v-if="hoveredCategory && hoveredCategory.subcategories && hoveredCategory.subcategories.length > 0"
                          class="imart-megamenu-subcat"
                          @mouseenter.stop="showMenuSubcategories(hoveredMenuCategoryKey)"
                          @mouseleave.stop="hideMenuSubcategories(300)"
                        >
                            <div class="imart-megamenu-subcat-header">
                              <i class="bi mr-2 text-orange-500" :class="hoveredCategory.icon"></i>
                              <span class="font-bold text-gray-900">{{ hoveredCategory.name }}</span>
                              <span class="ml-2 text-xs text-gray-500 font-normal">({{ hoveredCategory.subcategories.length }})</span>
                            </div>
                            <div class="imart-megamenu-subcat-list">
                              <Link
                                v-for="sub in hoveredCategory.subcategories"
                                :key="sub.key"
                                :href="`/?category=${encodeURIComponent(sub.slug || sub.key)}`"
                                class="imart-megamenu-subcat-item"
                              >
                                <i class="bi bi-chevron-right text-xs mr-2 text-gray-300"></i>
                                <span class="whitespace-nowrap flex-1">{{ sub.name }}</span>
                              </Link>
                            </div>
                          </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div
                class="relative"
                @mouseenter="openMenu('jobs')"
                @mouseleave="scheduleCloseMenu('jobs')"
              >
                <Link href="/buyer/jobs" class="imart-navlink">Jobs</Link>
                <div v-if="showJobsMenu" class="imart-menu imart-menu-left imart-dd imart-jobs-dd">
                  <div class="imart-dd-header">
                    <i class="bi bi-briefcase mr-2"></i>
                    <div class="min-w-0">
                      <div class="font-bold leading-tight">Find your next job</div>
                      <div class="text-xs text-gray-600 font-semibold">Fresh listings from verified vendors</div>
                    </div>
                  </div>

                  <div v-if="jobsMenuItems.length === 0" class="imart-menu-empty">
                    <div class="font-semibold text-gray-900">No jobs right now</div>
                    <div class="text-sm text-gray-600 mt-1">Check back soon — new roles drop daily.</div>
                    <Link href="/buyer/jobs" class="imart-dd-btn mt-3 inline-flex">
                      Browse jobs <i class="bi bi-arrow-right ml-2"></i>
                    </Link>
                  </div>

                  <Link
                    v-for="job in jobsMenuItems"
                    :key="job.id"
                    href="/buyer/jobs"
                    class="imart-jobs-dd-row"
                  >
                    <div class="imart-joblogo">
                      <img 
                        v-if="job.vendorLogo" 
                        :src="job.vendorLogo" 
                        :alt="job.company"
                        class="w-full h-full object-cover"
                        style="border-radius: 12px;"
                      />
                      <span v-else>{{ job.logoText }}</span>
                    </div>
                    <div class="min-w-0">
                      <div class="imart-jobs-dd-title truncate">{{ job.title }}</div>
                      <div class="imart-jobs-dd-meta">
                        <span class="truncate">{{ job.company }}</span>
                        <span class="opacity-40">•</span>
                        <span class="truncate">{{ job.location }}</span>
                        <span class="opacity-40">•</span>
                        <span>{{ job.type }}</span>
                      </div>
                    </div>
                    <div class="imart-jobs-dd-right">
                      <div class="imart-jobs-dd-pay">{{ job.payLabel }}</div>
                      <div class="imart-jobs-dd-apply">View</div>
                    </div>
                  </Link>

                  <div class="imart-dd-footer">
                    <Link href="/buyer/jobs" class="imart-dd-btn">
                      See all jobs <i class="bi bi-arrow-right ml-2"></i>
                    </Link>
                  </div>
                </div>
              </div>
              <Link href="/vendor/register" class="imart-navlink">Become a seller</Link>
            </nav>
          </div>

          <div class="imart-header-center">
            <div class="imart-search relative">
              <input 
                class="imart-search-input" 
                type="text" 
                placeholder="Search products, brands..." 
                v-model="searchQuery"
                @input="handleSearchInput"
                @keydown="handleSearchKeydown"
                @focus="showSuggestions = searchSuggestions.length > 0"
                @blur="handleSearchBlur"
              />
              <button 
                type="button" 
                class="imart-search-btn" 
                aria-label="Search"
                @click="searchQuery.trim() && router.visit(`/products?search=${encodeURIComponent(searchQuery)}`)"
              >
                <i v-if="!isSearching" class="bi bi-search"></i>
                <i v-else class="bi bi-arrow-repeat animate-spin"></i>
              </button>
              
              <!-- Autocomplete Suggestions -->
              <div v-if="showSuggestions && searchSuggestions.length > 0" class="absolute top-full left-0 right-0 mt-1 bg-white rounded-lg shadow-xl border border-gray-200 z-50 max-h-80 overflow-y-auto">
                <Link
                  v-for="(suggestion, index) in searchSuggestions"
                  :key="suggestion.id"
                  :href="`/products/${suggestion.slug}`"
                  :class="[
                    'flex items-center gap-3 p-3 hover:bg-gray-50 transition-colors border-b border-gray-100 last:border-0',
                    index === selectedSuggestionIndex && 'bg-gray-50'
                  ]"
                  @click="showSuggestions = false"
                >
                  <img :src="getImageUrl(suggestion.image)" :alt="suggestion.name" class="w-12 h-12 object-cover rounded flex-shrink-0" />
                  <div class="flex-1 min-w-0">
                    <div class="font-medium text-gray-900 truncate">{{ suggestion.name }}</div>
                    <div class="text-sm text-gray-500 truncate">{{ suggestion.vendor }}</div>
                  </div>
                  <div class="text-sm font-semibold text-[#F68B1E] flex-shrink-0">{{ formatMoney(suggestion.price) }}</div>
                </Link>
                <Link
                  :href="`/products?search=${encodeURIComponent(searchQuery)}`"
                  class="flex items-center justify-center gap-2 py-3 px-4 text-sm font-semibold text-[#F68B1E] hover:bg-amber-50 transition-colors border-t border-gray-100"
                  @click="showSuggestions = false"
                >
                  <i class="bi bi-search"></i>
                  View all results for "{{ searchQuery }}"
                </Link>
              </div>
            </div>
          </div>

          <div class="imart-header-right">
            <Link href="/products" class="imart-navlink hidden lg:inline">Shop</Link>
            <Link href="/contact" class="imart-navlink hidden md:inline">Support</Link>
            <Link href="/buyer/jobs" class="imart-navlink hidden lg:inline">Jobs</Link>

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
                        <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">Browsing history</h3>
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
                                :src="product.image || PLACEHOLDER_PRODUCT" 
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
                              <p class="text-xs font-semibold text-orange-600 mt-0.5">
                                {{ formatCurrency(getMinPrice(product)) }}
                              </p>
                            </div>
                            <button 
                              @click.stop="addToCartPreview(product)"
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

                    <div class="px-4 py-3 text-sm text-orange-600 font-semibold border-t border-b border-black/5">
                      <i class="bi bi-exclamation-circle mr-2"></i>
                      You have 10 coupon(s) that will expire
                    </div>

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
            <div class="relative" @mouseenter="openCartSidebar" @mouseleave="closeCartSidebar">
              <Link :href="cartUrl" class="imart-iconstack relative" aria-label="Cart">
                <span class="imart-iconchip relative">
                  <i class="bi bi-cart3"></i>
                  <span v-if="cartCount > 0" class="imart-badge imart-badge--cart">{{ cartCount }}</span>
                </span>
                <span class="imart-iconlbl">Cart</span>
              </Link>
              
              <!-- Cart Sidebar (Hover) -->
              <div 
                v-if="showCartSidebar && cartItemsList.length > 0" 
                class="imart-cart-sidebar"
                @mouseenter="openCartSidebar"
                @mouseleave="closeCartSidebar"
              >
                <div class="imart-cart-sidebar-header">
                  <div class="flex items-center gap-2">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-orange-500 to-red-500 flex items-center justify-center">
                      <i class="bi bi-cart3 text-white text-lg"></i>
                    </div>
                    <div>
                      <div class="font-bold text-gray-900 text-sm">Shopping Cart</div>
                      <div class="text-xs text-gray-500">{{ cartItemsList.length }} {{ cartItemsList.length === 1 ? 'item' : 'items' }}</div>
                    </div>
                  </div>
                </div>
                
                <div class="imart-cart-sidebar-body">
                  <div class="space-y-3">
                    <div 
                      v-for="item in cartItemsList.slice(0, 5)" 
                      :key="item.id" 
                      class="imart-cart-sidebar-item group"
                    >
                      <Link :href="`/products/${item.product?.slug || item.product?.id}`" class="flex gap-3">
                        <div class="relative w-16 h-16 rounded-xl overflow-hidden bg-gray-100 flex-shrink-0 border-2 border-gray-200 group-hover:border-orange-400 transition-colors">
                          <img :src="getCartImageUrl(item)" :alt="item.product?.name" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300" />
                        </div>
                        <div class="flex-1 min-w-0">
                          <div class="font-bold text-gray-900 text-sm line-clamp-2 group-hover:text-orange-600 transition-colors">{{ item.product?.name || 'Item' }}</div>
                          <div class="text-xs text-gray-500 mt-1">Qty: {{ item.quantity }} × {{ formatMoney(item.unit_price) }}</div>
                          <div class="font-semibold text-orange-600 text-sm mt-1">{{ formatMoney(item.total_price) }}</div>
                        </div>
                      </Link>
                    </div>
                    <div v-if="cartItemsList.length > 5" class="text-center text-xs text-gray-500 py-2">
                      +{{ cartItemsList.length - 5 }} more items
                    </div>
                  </div>
                </div>
                
                <div class="imart-cart-sidebar-footer">
                  <div class="flex items-center justify-between mb-3 p-3 bg-gradient-to-r from-orange-50 to-red-50 rounded-xl border border-orange-200">
                    <span class="text-sm font-bold text-gray-700">Subtotal:</span>
                    <span class="text-lg font-bold text-transparent bg-clip-text bg-gradient-to-r from-orange-600 to-red-600">{{ formatMoney(cartSubtotalValue) }}</span>
                  </div>
                  <div class="grid grid-cols-1 gap-2">
                    <Link :href="cartUrl" class="imart-cart-sidebar-btn-primary">
                      View Cart <i class="bi bi-arrow-right ml-2"></i>
                    </Link>
                    <Link :href="checkoutUrl" class="imart-cart-sidebar-btn-secondary">
                      Checkout <i class="bi bi-credit-card ml-2"></i>
                    </Link>
                  </div>
                </div>
              </div>
              
              <!-- Empty Cart Sidebar -->
              <div 
                v-if="showCartSidebar && cartItemsList.length === 0" 
                class="imart-cart-sidebar imart-cart-sidebar-empty"
                @mouseenter="openCartSidebar"
                @mouseleave="closeCartSidebar"
              >
                <div class="flex flex-col items-center justify-center py-12">
                  <div class="w-20 h-20 rounded-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center mb-4">
                    <i class="bi bi-cart-x text-4xl text-gray-400"></i>
                  </div>
                  <div class="font-bold text-gray-900 text-lg mb-2">Your cart is empty</div>
                  <div class="text-sm text-gray-500 mb-6 text-center">Add some items to see them here</div>
                  <Link href="/products" class="imart-cart-sidebar-btn-primary">
                    Start Shopping <i class="bi bi-arrow-right ml-2"></i>
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </header>

    <!-- Hero -->
    <section class="imart-hero py-8 bg-gradient-to-br from-orange-300 to-red-300">
      <div class="imart-container">
        <div class="imart-hero-grid">
          <!-- Main (left / big banner) - design dimensions from admin Main Hero Slider slot -->
          <div
            ref="heroMainRef"
            class="imart-hero-main"
            @mouseenter="pauseHeroSlider"
            @mouseleave="resumeHeroSlider"
          >
            <!-- Navigation Arrows -->
            <button
              v-if="heroSlides.length > 1"
              @click="prevHeroSlide"
              class="imart-hero-nav imart-hero-nav-prev"
              aria-label="Previous slide"
            >
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-6 h-6">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
              </svg>
            </button>
            <button
              v-if="heroSlides.length > 1"
              @click="nextHeroSlide"
              class="imart-hero-nav imart-hero-nav-next"
              aria-label="Next slide"
            >
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-6 h-6">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
              </svg>
            </button>

            <!-- Slides: customizer banners use exact design dimensions + scale to fit (same as admin) -->
            <div
              v-for="(s, idx) in heroSlides"
              :key="`slide-${idx}`"
              class="imart-hero-slide"
              :class="{
                'imart-hero-slide-active': heroSlideIndex === idx,
                'imart-hero-slide-customizer': s.type === 'customizer',
              }"
              :style="s.type === 'customizer' ? { backgroundImage: 'none' } : (getHeroSlideImage(s) ? { backgroundImage: `url(${getHeroSlideImage(s)})` } : undefined)"
            >
              <!-- Customizer banner: design-frame at slot dimensions, scaled so height fits container exactly; re-mount on slide change so animations run -->
              <template v-if="s.type === 'customizer' && s.customizer_config">
                <div class="imart-hero-customizer-scale-wrapper">
                  <div
                    class="imart-hero-customizer-design-frame"
                    :style="{
                      width: heroDesignDimensions.width + 'px',
                      height: heroDesignDimensions.height + 'px',
                      minWidth: heroDesignDimensions.width + 'px',
                      minHeight: heroDesignDimensions.height + 'px',
                      transform: `scale(${heroBannerScale})`,
                    }"
                  >
                    <CustomizerBannerRenderer
                      :key="`slide-${idx}-${heroSlideIndex === idx ? heroSlideVisitKey : 0}`"
                      :config="s.customizer_config"
                      :background-image-url="getHeroSlideImage(s)"
                      :is-mobile="!isDesktop"
                      :products="s.products || []"
                      :vendor-store-slug="s.vendor_store_slug"
                      class="imart-hero-customizer-renderer"
                    />
                  </div>
                </div>
              </template>

              <!-- Standard banner (no customizer config) -->
              <template v-else>
                <div class="imart-hero-slide-overlay"></div>
                <div
                  class="imart-hero-main-inner"
                  :class="`imart-hero-text-${s.textPosition || 'center'}`"
                >
                  <div
                    class="imart-hero-main-content"
                    :class="`imart-hero-content-${s.textPosition || 'center'}`"
                  >
                    <div
                      v-if="s.title"
                      class="imart-hero-title"
                      :class="[
                        { 'imart-hero-animate': heroSlideIndex === idx },
                        `imart-hero-animate-${(s.animations && s.animations.title) ? s.animations.title : 'fade-in'}`,
                      ]"
                    >
                      {{ s.title }}
                    </div>
                    <div
                      v-if="s.discount"
                      class="imart-hero-discount"
                      :class="[
                        { 'imart-hero-animate': heroSlideIndex === idx },
                        `imart-hero-animate-${(s.animations && s.animations.discount) ? s.animations.discount : 'fade-in'}`,
                      ]"
                    >
                      <span>{{ idx === heroSlideIndex ? activeHeroDiscountParts.prefix : '' }}</span>
                      <span class="imart-hero-discount-em">
                        {{ idx === heroSlideIndex ? activeHeroDiscountParts.highlight : s.discount }}
                      </span>
                    </div>
                    <div
                      v-if="s.subtitle"
                      class="imart-hero-subtitle hidden md:block"
                      :class="[
                        { 'imart-hero-animate': heroSlideIndex === idx },
                        `imart-hero-animate-${(s.animations && s.animations.subtitle) ? s.animations.subtitle : 'fade-in'}`,
                      ]"
                    >
                      {{ s.subtitle }}
                    </div>
                    <Link
                      v-if="s.buttonText && s.buttonLink"
                      :href="s.buttonLink"
                      class="imart-hero-btn"
                      :class="[
                        { 'imart-hero-animate': heroSlideIndex === idx },
                        `imart-hero-animate-${(s.animations && s.animations.button) ? s.animations.button : 'fade-in'}`,
                      ]"
                      :style="{ backgroundColor: s.buttonBg || '#F97316', color: s.buttonTextColor || '#FFFFFF' }"
                    >
                      {{ s.buttonText }}
                    </Link>
                  </div>
                </div>
              </template>
            </div>

            <!-- dots -->
            <div class="imart-hero-dots" aria-label="Hero carousel pagination">
              <button
                v-for="(_, i) in heroSlides"
                :key="`dot-${i}`"
                type="button"
                class="imart-hero-dot"
                :class="{ 'imart-hero-dot-active': heroSlideIndex === i }"
                @click="goToHeroSlide(i)"
                aria-label="Go to slide"
              ></button>
            </div>
          </div>

          <!-- Side: slot 0 = Hero Right Side Top, slot 1 = Hero Right Side Bottom -->
          <div class="imart-hero-side">
            <div
              v-for="(b, i) in heroSideBanners"
              :key="i"
              class="imart-hero-sidecard"
              :style="b && b.type !== 'customizer' && b.image ? { backgroundImage: `url(${b.image})` } : (b && b.backgroundColor ? { backgroundColor: b.backgroundColor } : undefined)"
            >
              <!-- Customizer-built banner: exact design as in customizer -->
              <template v-if="b && b.type === 'customizer' && b.customizer_config">
                <div class="imart-hero-sidecard-customizer">
                  <CustomizerBannerRenderer
                    :config="b.customizer_config"
                    :background-image-url="b.image"
                    :is-mobile="!isDesktop"
                  />
                </div>
              </template>
              <!-- Standard banner or placeholder -->
              <template v-else-if="b">
                <div class="imart-hero-sidecard-inner">
                  <div v-if="b.title" class="imart-side-title">{{ b.title }}</div>
                  <div v-if="b.description" class="imart-side-desc">{{ b.description }}</div>
                  <Link v-if="b.buttonText && b.buttonLink" :href="b.buttonLink" class="imart-side-btn">
                    {{ b.buttonText }}
                  </Link>
                </div>
              </template>
              <!-- Empty slot placeholder -->
              <div v-else class="imart-hero-sidecard-inner imart-hero-sidecard-placeholder">
                <span class="text-white/70 text-sm">Banner slot {{ i === 0 ? 'Top' : 'Bottom' }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Sponsored Products - At top for maximum visibility -->
    <section v-if="(props.sponsoredProducts || []).length > 0" class="py-6 bg-gradient-to-br from-purple-50 to-pink-50">
      <div class="w-full" style="background-color: rgb(247,111,20);">
        <div class="imart-container">
          <div class="flex items-center justify-between py-3">
            <h2 class="text-lg md:text-xl font-bold text-white tracking-wide flex items-center gap-2">
              <i class="bi bi-star-fill"></i>
              Sponsored Products
            </h2>
            <Link href="/products?sponsored=1" class="text-white hover:text-orange-100 font-semibold text-sm transition-colors">View all →</Link>
          </div>
        </div>
      </div>
      <div class="imart-container pt-4">

          <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-4">
            <div
              v-for="p in props.sponsoredProducts.slice(0, 12)"
              :key="p.id"
              class="imart-top2-card group relative bg-gradient-to-br from-white via-purple-50/30 to-white rounded-2xl overflow-hidden border-2 border-purple-100 shadow-xl hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2"
            >
              <div class="imart-top2-imgwrap relative overflow-hidden w-full aspect-square">
                <img 
                  :src="p.image || PLACEHOLDER_PRODUCT" 
                  :alt="p.name" 
                  class="imart-top2-img w-full h-full group-hover:scale-110 transition-transform duration-500"
                  @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }"
                />
                <!-- Sponsored Badge -->
                <div class="absolute top-2 left-2 z-20 bg-gradient-to-r from-purple-600 to-pink-600 text-white px-2 py-1 rounded-lg text-xs font-bold flex items-center gap-1 shadow-lg">
                  <i class="bi bi-star-fill text-[10px]"></i>
                  <span>Sponsored</span>
                </div>
                <!-- Quick Actions Overlay -->
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-end justify-center gap-2 pb-4 z-20">
                  <button 
                    type="button" 
                    class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-gray-800 hover:text-purple-600 shadow-xl transform hover:scale-110 transition-all flex items-center justify-center" 
                    aria-label="Quick view"
                    @click.stop="openProductModal(p)"
                  >
                    <i class="bi bi-eye text-base"></i>
                  </button>
                  <button 
                    type="button" 
                    class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-gray-800 hover:text-purple-600 shadow-xl transform hover:scale-110 transition-all flex items-center justify-center" 
                    aria-label="Add to cart" 
                    @click.stop="addToCartPreview(p)"
                  >
                    <i class="bi bi-cart-plus text-base"></i>
                  </button>
                  <button 
                    type="button" 
                    class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-gray-800 hover:text-red-500 shadow-xl transform hover:scale-110 transition-all flex items-center justify-center" 
                    aria-label="Wishlist" 
                    @click.stop="addToWishlistPreview(p)"
                  >
                    <i class="bi bi-heart text-base"></i>
                  </button>
                </div>
              </div>
              <div class="p-4">
                <Link :href="p.sponsored_id ? `/go/sponsored/${p.sponsored_id}` : `/products/${p.slug || p.id}`" class="imart-top2-name group-hover:text-purple-600 transition-colors line-clamp-2">{{ p.name }}</Link>
                <div class="imart-top2-meta mt-2">
                  <div class="flex items-center gap-1">
                    <i class="bi bi-star-fill text-yellow-400 text-xs"></i>
                    <span class="text-xs font-bold">4.0</span>
                  </div>
                  <span class="text-gray-400">•</span>
                  <span class="text-xs">{{ (p.reviews || 0).toLocaleString() }} reviews</span>
                </div>
                <div class="imart-top2-bottom mt-3">
                  <div class="flex flex-col">
                    <div class="imart-top2-price">{{ formatMoney(p.price_min || p.price || 0) }}</div>
                    <div v-if="p.price_max && p.price_max > p.price_min" class="text-xs text-gray-400 mt-0.5">Up to {{ formatMoney(p.price_max) }}</div>
                  </div>
                  <button type="button" class="imart-top2-btn group-hover:scale-105 transition-transform" @click.stop="addToCartPreview(p)">Add</button>
                </div>
              </div>
            </div>
          </div>
        </div>
    </section>

    <!-- Flash Sales - Moved to appear immediately after hero -->
    <section v-if="flashItems && flashItems.length > 0" class="py-6 bg-white dark:bg-gray-900">
      <div class="w-full" style="background-color: rgb(247,111,20);">
        <div class="imart-container">
          <div class="flex items-center justify-between py-3">
            <div class="flex items-center gap-3">
              <div class="imart-flash-icon">
                <i class="bi bi-lightning-charge-fill text-white"></i>
              </div>
              <h2 class="text-lg md:text-xl font-bold text-white tracking-wide">
                {{ (flashSaleData && flashSaleData.title) ? flashSaleData.title : 'Flash Sales!' }}
              </h2>
            </div>
            <Link href="/products?flash_sale=1" class="text-white hover:text-orange-100 font-semibold text-sm transition-colors">View All Flash Deals →</Link>
          </div>
        </div>
      </div>
      <div class="imart-container pt-4">
        <p class="text-sm text-orange-700 dark:text-orange-400 mb-4">
          {{ flashItems.length }} {{ flashItems.length === 1 ? 'product' : 'products' }} on sale
        </p>

        <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-4">
          <div 
            v-for="p in flashItems" 
            :key="p.id"
            :data-product-id="p.id"
            :data-end="p.endsAtMs"
            class="group relative bg-gradient-to-br from-white to-red-50 dark:bg-gray-800 rounded-xl shadow-lg hover:shadow-2xl transition-all duration-300 overflow-hidden border-2 border-red-200 dark:border-gray-700 flash-sale-product transform hover:-translate-y-1"
          >
            <!-- Discount Percentage Badge -->
            <div class="absolute top-2 left-2 z-20 bg-red-600 text-white px-2 py-1 rounded text-xs font-bold flex items-center gap-1 shadow-lg">
              <i class="bi bi-tag-fill text-[10px]"></i>
              <span>{{ p.discount_percentage || Math.round(((p.oldPrice - p.price) / p.oldPrice) * 100) }}% OFF</span>
            </div>

            <Link :href="`/products/${p.slug}`" class="block">
              <!-- Product Image -->
              <div class="relative w-full aspect-square overflow-hidden bg-gray-100 dark:bg-gray-700">
                <img 
                  :src="p.image || PLACEHOLDER_PRODUCT" 
                  :alt="p.name" 
                  class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                  @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }"
                />
                <!-- Quick View Overlay -->
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-end justify-center gap-2 pb-4 z-20">
                  <button 
                    type="button" 
                    class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-gray-800 hover:text-orange-600 shadow-xl transform hover:scale-110 transition-all flex items-center justify-center" 
                    aria-label="Quick view"
                    @click.stop="openProductModal(p)"
                  >
                    <i class="bi bi-eye text-base"></i>
                  </button>
                  <button 
                    type="button" 
                    class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-gray-800 hover:text-orange-600 shadow-xl transform hover:scale-110 transition-all flex items-center justify-center" 
                    aria-label="Add to cart" 
                    @click.stop="addToCartPreview(p)"
                  >
                    <i class="bi bi-cart-plus text-base"></i>
                  </button>
                  <button 
                    type="button" 
                    class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-gray-800 hover:text-red-500 shadow-xl transform hover:scale-110 transition-all flex items-center justify-center" 
                    aria-label="Wishlist" 
                    @click.stop="addToWishlistPreview(p)"
                  >
                    <i class="bi bi-heart text-base"></i>
                  </button>
                </div>
              </div>

              <!-- Product Info -->
              <div class="p-3 space-y-2">
                <!-- Product Name -->
                <h3 class="font-medium text-gray-900 dark:text-white text-sm line-clamp-2 min-h-[2.5rem]">
                  {{ p.name }}
                </h3>

                <!-- Price -->
                <div class="flex items-baseline gap-2">
                  <div class="text-xl font-bold text-red-600 dark:text-red-500">
                    {{ formatMoney(p.price) }}
                  </div>
                  <div class="text-xs text-gray-500 dark:text-gray-400 line-through">
                    {{ formatMoney(p.oldPrice) }}
                  </div>
                </div>

                <!-- Stock Percentage -->
                <div class="text-xs text-gray-600 dark:text-gray-400">
                  {{ Math.round(p.stockLeft * 100) }}% Stock Left
                </div>

                <!-- Countdown Timer - Individual for each product (unique end time from vendor) -->
                <div 
                  v-if="p.endsAtMs" 
                  :data-end="p.endsAtMs"
                  :key="`countdown-${p.id}-${nowMs}`"
                  class="text-xs font-semibold"
                  :class="isExpired(p.endsAtMs) ? 'text-gray-500 dark:text-gray-400' : 'text-red-600 dark:text-red-400'"
                >
                  <span v-if="!isExpired(p.endsAtMs)">
                    Ends in: <span class="font-mono">{{ formatCountdown(p.endsAtMs) }}</span>
                  </span>
                  <span v-else class="font-semibold">
                    EXPIRED
                  </span>
                </div>

                <!-- Shop Now Button -->
                <button 
                  type="button" 
                  class="w-full py-2 px-4 bg-orange-500 hover:bg-orange-600 text-white font-semibold rounded transition-colors duration-200 text-sm"
                  @click.prevent="router.visit(`/products/${p.slug}`)"
                >
                  Shop Now
                </button>
              </div>
            </Link>
          </div>
        </div>
      </div>
    </section>

    <!-- Browse by Category -->
    <section class="py-6">
      <div class="w-full" style="background-color: rgb(247,111,20);">
        <div class="imart-container">
          <div class="flex items-center justify-between py-3">
            <h2 class="text-lg md:text-xl font-bold text-white tracking-wide">
              Shop by Category
            </h2>
            <div class="hidden md:flex items-center gap-2">
              <button
                type="button"
                class="imart-cat-arrow imart-cat-arrow-header"
                :class="{ 'imart-cat-arrow-disabled': !canScrollCatLeft }"
                :disabled="!canScrollCatLeft"
                @click="scrollCats(-1)"
                aria-label="Scroll categories left"
              >
                <i class="bi bi-chevron-left"></i>
              </button>
              <button
                type="button"
                class="imart-cat-arrow imart-cat-arrow-header"
                :class="{ 'imart-cat-arrow-disabled': !canScrollCatRight }"
                :disabled="!canScrollCatRight"
                @click="scrollCats(1)"
                aria-label="Scroll categories right"
              >
                <i class="bi bi-chevron-right"></i>
              </button>
            </div>
          </div>
        </div>
      </div>
      <div class="imart-container pt-4">
        <p class="text-sm text-gray-600 mb-4">Tap a category to filter products.</p>

        <div class="imart-catbar-wrap">
          <div class="imart-catbar-shadow imart-catbar-shadow-left" v-show="canScrollCatLeft"></div>
          <div class="imart-catbar-shadow imart-catbar-shadow-right" v-show="canScrollCatRight"></div>

          <div
            ref="catRibbonRef"
            class="imart-catbar"
            @scroll="updateCatScrollState"
          >
            <button
              v-for="c in browseCategories"
              :key="c.key"
              type="button"
              class="imart-cat-pill"
              :class="{ 'imart-cat-pill-active': selectedBrowseCategory === (c.slug || c.key) }"
              @click="selectCategory(c)"
            >
              <i class="bi mr-2" :class="categoryIcon(c)"></i>
              <span class="whitespace-nowrap">{{ c.name }}</span>
            </button>
          </div>
        </div>

        <div class="mt-4 bg-white/70 backdrop-blur rounded-2xl p-4 md:p-5 shadow-lg border border-black/5">
          <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-3">
              <div class="imart-section-badge">
                <i class="bi bi-grid-3x3-gap"></i>
              </div>
              <div>
                <div class="text-lg font-extrabold text-gray-900">
                  {{ getSelectedCategoryName() }} <span class="text-gray-500 font-normal">|</span> <span class="text-orange-600 font-semibold">Featured picks</span>
                </div>
              </div>
            </div>
            <Link 
              :href="`/products${selectedBrowseCategory ? '?category=' + encodeURIComponent(selectedBrowseCategory) : ''}`" 
              class="imart-viewall"
            >
              View all →
            </Link>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6 gap-4">
            <div
              v-for="p in visibleBrowseProducts"
              :key="p.id"
              class="imart-browse-card group"
              role="button"
              tabindex="0"
            >
              <div class="imart-browse-imgwrap relative overflow-hidden">
                <img :src="p.image" :alt="p.name" class="imart-browse-img group-hover:scale-110 transition-transform duration-500" />
                <div class="imart-browse-chip">Hot</div>
                <!-- Quick View Overlay -->
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-end justify-center gap-2 pb-4 z-20">
                  <button
                    type="button"
                    class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-gray-800 hover:text-orange-600 shadow-xl transform hover:scale-110 transition-all flex items-center justify-center"
                    aria-label="Quick view"
                    @click.stop="openProductModal(p)"
                  >
                    <i class="bi bi-eye text-base"></i>
                  </button>
                  <button
                    type="button"
                    class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-gray-800 hover:text-orange-600 shadow-xl transform hover:scale-110 transition-all flex items-center justify-center"
                    aria-label="Add to cart"
                    @click.stop="addToCartPreview(p)"
                  >
                    <i class="bi bi-cart-plus text-base"></i>
                  </button>
                  <button
                    type="button"
                    class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-gray-800 hover:text-red-500 shadow-xl transform hover:scale-110 transition-all flex items-center justify-center"
                    aria-label="Add to wishlist"
                    @click.stop="addToWishlistPreview(p)"
                  >
                    <i class="bi bi-heart text-base"></i>
                  </button>
                </div>
              </div>
              <div class="p-4">
                <Link :href="`/products/${p.slug || p.id}`" class="imart-browse-name group-hover:text-orange-600 transition-colors">{{ p.name }}</Link>
                <div class="flex items-center justify-between mt-3">
                  <div class="flex flex-col">
                    <div class="imart-browse-price">{{ formatMoney(p.price) }}</div>
                    <div v-if="p.oldPrice && p.oldPrice > p.price" class="text-xs text-gray-400 line-through mt-0.5">{{ formatMoney(p.oldPrice) }}</div>
                  </div>
                  <div class="text-xs text-gray-500 flex items-center gap-1">
                    <i class="bi bi-star-fill text-yellow-400"></i>
                    <span class="font-bold">{{ p.rating.toFixed(1) }}</span>
                  </div>
                </div>
                <button type="button" class="imart-browse-btn group-hover:scale-105 transition-transform" @click.stop="addToCartPreview(p)">Add to Cart</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Featured Products Section - Redesigned with Image Cards Slider -->
    <section v-if="(props.featuredProducts || []).length > 0" class="py-6 bg-gradient-to-br from-gray-50 to-gray-100">
      <div class="w-full" style="background-color: rgb(247,111,20);">
        <div class="imart-container">
          <div class="flex items-center justify-between py-3">
            <h2 class="text-lg md:text-xl font-bold text-white tracking-wide">
              Featured Products
            </h2>
            <Link href="/products?featured=1" class="text-white hover:text-orange-100 font-semibold text-sm transition-colors">View all →</Link>
          </div>
        </div>
      </div>
      <div class="imart-container pt-4">
        <div class="relative">
          <!-- Featured Products Slider -->
          <div class="overflow-hidden">
            <div 
              class="flex gap-4 transition-transform duration-500 ease-in-out"
              :style="{ transform: featuredSliderTransform }"
            >
              <div 
                v-for="(p, idx) in props.featuredProducts"
                :key="p.id"
                class="flex-shrink-0"
                :style="{ width: featuredItemWidth }"
              >
                <div
                  class="group relative rounded-2xl overflow-hidden shadow-lg hover:shadow-2xl transition-all duration-500 transform hover:-translate-y-2 cursor-pointer h-full imart-featured-product-card"
                  @click="router.visit(`/products/${p.slug || p.id}`)"
                >
                  <!-- Product Image as Card Background -->
                  <div class="relative w-full aspect-[4/5] overflow-hidden">
                    <img 
                      :src="p.image || PLACEHOLDER_PRODUCT" 
                      :alt="p.name" 
                      class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700"
                      @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }"
                    />
                    
                    <!-- Gradient Overlay for Text Readability -->
                    <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/50 to-black/20"></div>
                    
                    <!-- Featured Badge -->
                    <div 
                      class="absolute top-3 left-3 z-30 px-3 py-1.5 rounded-full font-bold text-xs uppercase tracking-wide shadow-xl text-white"
                      :class="{
                        'bg-gradient-to-r from-red-500 to-pink-500': idx % 6 === 0,
                        'bg-gradient-to-r from-blue-500 to-cyan-500': idx % 6 === 1,
                        'bg-gradient-to-r from-green-500 to-emerald-500': idx % 6 === 2,
                        'bg-gradient-to-r from-purple-500 to-indigo-500': idx % 6 === 3,
                        'bg-gradient-to-r from-orange-500 to-yellow-500': idx % 6 === 4,
                        'bg-gradient-to-r from-teal-500 to-blue-500': idx % 6 === 5,
                      }"
                    >
                      <i class="bi bi-star-fill mr-1"></i>
                      Featured
                    </div>

                    <!-- Arrow indicator - click to view -->
                    <div class="absolute top-3 right-3 z-30 w-9 h-9 rounded-full bg-white/20 backdrop-blur-sm flex items-center justify-center group-hover:bg-white/30 transition-colors">
                      <i class="bi bi-arrow-right text-white text-sm"></i>
                    </div>

                    <!-- Hover action icons - right side, top to bottom, animated -->
                    <div class="imart-featured-hover-actions absolute right-3 top-1/2 -translate-y-1/2 z-30 flex flex-col gap-2 opacity-0 translate-x-6 group-hover:opacity-100 group-hover:translate-x-0 transition-all duration-300 ease-out">
                      <button 
                        type="button" 
                        class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-gray-800 shadow-xl flex items-center justify-center transition-all hover:scale-110"
                        aria-label="Quick view"
                        @click.stop="openProductModal(p)"
                      >
                        <i class="bi bi-eye text-base"></i>
                      </button>
                      <button 
                        type="button" 
                        class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-orange-600 shadow-xl flex items-center justify-center transition-all hover:scale-110"
                        aria-label="Add to cart"
                        @click.stop="addToCartPreview(p)"
                      >
                        <i class="bi bi-cart-plus text-base"></i>
                      </button>
                      <button 
                        type="button" 
                        class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-red-500 shadow-xl flex items-center justify-center transition-all hover:scale-110"
                        aria-label="Wishlist"
                        @click.stop="addToWishlistPreview(p)"
                      >
                        <i class="bi bi-heart text-base"></i>
                      </button>
                    </div>

                    <!-- Product details - overlaid on image bottom -->
                    <div class="absolute bottom-0 left-0 right-0 p-4 z-20">
                      <h3 class="text-white font-bold text-sm md:text-base mb-2 line-clamp-2 drop-shadow-lg">
                        {{ p.name }}
                      </h3>
                      <div class="flex items-baseline gap-2 mb-2">
                        <span class="text-white font-extrabold text-lg md:text-xl drop-shadow-lg">
                          {{ formatMoney(p.price_min || p.price || 0) }}
                        </span>
                        <span v-if="p.price_max && p.price_max > p.price_min" class="text-white/70 text-xs line-through drop-shadow">
                          {{ formatMoney(p.price_max) }}
                        </span>
                      </div>
                      <div class="flex items-center gap-2">
                        <div class="flex items-center gap-1">
                          <i class="bi bi-star-fill text-yellow-400 text-xs drop-shadow-lg"></i>
                          <span class="text-white text-xs font-semibold drop-shadow-lg">4.0</span>
                        </div>
                        <span class="text-white/70 text-xs drop-shadow">•</span>
                        <span class="text-white/70 text-xs drop-shadow">{{ (p.reviews || 0).toLocaleString() }} reviews</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          <!-- Slider Navigation -->
          <button
            v-if="featuredSliderIndex > 0"
            @click="featuredSliderIndex = Math.max(0, featuredSliderIndex - 1)"
            class="absolute left-0 top-1/2 -translate-y-1/2 z-10 bg-white/90 hover:bg-white text-gray-900 p-3 rounded-full shadow-xl -ml-4 transition-all"
            aria-label="Previous"
          >
            <i class="bi bi-chevron-left text-xl"></i>
          </button>
          <button
            v-if="featuredSliderIndex < maxFeaturedSliderIndex"
            @click="featuredSliderIndex = Math.min(maxFeaturedSliderIndex, featuredSliderIndex + 1)"
            class="absolute right-0 top-1/2 -translate-y-1/2 z-10 bg-white/90 hover:bg-white text-gray-900 p-3 rounded-full shadow-xl -mr-4 transition-all"
            aria-label="Next"
          >
            <i class="bi bi-chevron-right text-xl"></i>
          </button>
        </div>
      </div>
    </section>

    <!-- Recommended for You (logged-in users only) -->
    <section v-if="(props.recommendedProducts || []).length > 0" class="py-6 bg-white">
      <div class="w-full" style="background-color: rgb(247,111,20);">
        <div class="imart-container">
          <div class="flex items-center justify-between py-3">
            <h2 class="text-lg md:text-xl font-bold text-white tracking-wide flex items-center gap-2">
              <i class="bi bi-heart-fill"></i>
              Recommended for You
            </h2>
            <Link href="/products" class="text-white hover:text-orange-100 font-semibold text-sm transition-colors">View all →</Link>
          </div>
        </div>
      </div>
      <div class="imart-container pt-4">
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-4">
          <div
            v-for="p in props.recommendedProducts.slice(0, 12)"
            :key="p.id"
            class="imart-top2-card group relative bg-white rounded-2xl overflow-hidden border border-gray-200 shadow-lg hover:shadow-xl transition-all duration-300"
          >
            <div class="imart-top2-imgwrap relative overflow-hidden w-full aspect-square">
              <img 
                :src="p.image || PLACEHOLDER_PRODUCT" 
                :alt="p.name" 
                class="imart-top2-img w-full h-full group-hover:scale-110 transition-transform duration-500"
                @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }"
              />
              <div v-if="p.is_sponsored" class="absolute top-2 left-2 z-20 bg-indigo-600 text-white px-2 py-0.5 rounded text-xs font-medium">Sponsored</div>
              <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-end justify-center gap-2 pb-4 z-20">
                <button type="button" class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-gray-800 shadow-xl flex items-center justify-center" @click.stop="openProductModal(p)"><i class="bi bi-eye text-base"></i></button>
                <button type="button" class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-orange-600 shadow-xl flex items-center justify-center" @click.stop="addToCartPreview(p)"><i class="bi bi-cart-plus text-base"></i></button>
                <button type="button" class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-red-500 shadow-xl flex items-center justify-center" @click.stop="addToWishlistPreview(p)"><i class="bi bi-heart text-base"></i></button>
              </div>
            </div>
            <div class="p-4">
              <Link :href="p.sponsored_id ? `/go/sponsored/${p.sponsored_id}` : `/products/${p.slug || p.id}`" class="imart-top2-name group-hover:text-orange-600 transition-colors line-clamp-2">{{ p.name }}</Link>
              <div class="imart-top2-bottom mt-3">
                <div class="imart-top2-price">{{ formatMoney(p.price_min || p.price || 0) }}</div>
                <button type="button" class="imart-top2-btn group-hover:scale-105 transition-transform" @click.stop="addToCartPreview(p)">Add</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Homepage Custom Sections (Admin-created) -->
    <template v-for="(section, sectionIdx) in (props.homepageSections || [])" :key="`homepage-section-${section.id || sectionIdx}`">
      <!-- Product Sections -->
      <section v-if="section.section_type === 'products' && (section.products || []).length > 0" class="py-6" :class="sectionIdx % 2 === 0 ? 'bg-white' : 'bg-gray-50'">
        <div class="w-full" style="background-color: rgb(247,111,20);">
          <div class="imart-container">
            <div class="flex items-center justify-between py-3">
              <h2 class="text-lg md:text-xl font-bold text-white tracking-wide flex items-center gap-2">
                {{ section.name || 'Featured Products' }}
                <template v-if="section.icon">
                  <span class="text-white/70 font-normal">|</span>
                  <i :class="section.icon" class="text-lg opacity-90"></i>
                </template>
              </h2>
              <Link v-if="section.slug" :href="`/products?section=${section.slug}`" class="text-white hover:text-orange-100 font-semibold text-sm transition-colors">View all →</Link>
            </div>
          </div>
        </div>
        <div class="imart-container pt-4">
            <!-- Trendy style (grid of cards) - same design as "Trending picks for you" -->
            <div v-if="(section.layout || 'trending') === 'trending'" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-4">
              <div
                v-for="p in section.products.slice(0, 12)"
                :key="p.id"
                class="imart-top2-card group relative bg-gradient-to-br from-white via-orange-50/30 to-white rounded-2xl overflow-hidden border-2 border-orange-100 shadow-xl hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2"
              >
                <div class="imart-top2-imgwrap relative overflow-hidden w-full aspect-square">
                  <img 
                    :src="p.image || PLACEHOLDER_PRODUCT" 
                    :alt="p.name" 
                    class="imart-top2-img w-full h-full group-hover:scale-110 transition-transform duration-500"
                    @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }"
                  />
                  <div v-if="p.sale_price != null && p.price != null && p.price > p.sale_price" class="absolute top-3 left-3 z-10">
                    <div class="bg-gradient-to-r from-red-500 to-orange-500 text-white px-2.5 py-1 rounded-lg text-xs font-black shadow-xl">
                      -{{ Math.round(((p.price - p.sale_price) / p.price) * 100) }}%
                    </div>
                  </div>
                  <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-end justify-center gap-2 pb-4 z-20">
                    <button type="button" class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-gray-800 hover:text-orange-600 shadow-xl transform hover:scale-110 transition-all flex items-center justify-center" aria-label="Quick view" @click.stop="openProductModal(p)">
                      <i class="bi bi-eye text-base"></i>
                    </button>
                    <button type="button" class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-gray-800 hover:text-orange-600 shadow-xl transform hover:scale-110 transition-all flex items-center justify-center" aria-label="Add to cart" @click.stop="addToCartPreview(p)">
                      <i class="bi bi-cart-plus text-base"></i>
                    </button>
                    <button type="button" class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-gray-800 hover:text-red-500 shadow-xl transform hover:scale-110 transition-all flex items-center justify-center" aria-label="Wishlist" @click.stop="addToWishlistPreview(p)">
                      <i class="bi bi-heart text-base"></i>
                    </button>
                  </div>
                </div>
                <div class="imart-top2-body">
                  <Link :href="`/products/${p.slug || p.id}`" class="imart-top2-name group-hover:text-orange-600 transition-colors">{{ p.name }}</Link>
                  <div class="imart-top2-meta">
                    <div class="flex items-center gap-1">
                      <i class="bi bi-star-fill text-yellow-400 text-xs"></i>
                      <span class="font-bold text-xs">{{ (p.rating || 4).toFixed(1) }}</span>
                    </div>
                    <span class="text-gray-400">•</span>
                    <span class="text-xs">{{ (p.reviews || 0).toLocaleString() }} reviews</span>
                  </div>
                  <div class="imart-top2-bottom">
                    <div class="flex flex-col">
                      <div class="imart-top2-price">{{ formatSectionPrice(p) }}</div>
                      <div v-if="p.price_max && p.price_max > (p.price_min || p.price)" class="text-xs text-gray-400 line-through mt-0.5">{{ formatMoney(p.price_max) }}</div>
                    </div>
                    <button type="button" class="imart-top2-btn group-hover:scale-105 transition-transform" @click.stop="addToCartPreview(p)">Add</button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Featured style (overlay cards) - details on image -->
            <div v-else class="grid grid-cols-2 lg:grid-cols-4 gap-4">
              <div
                v-for="p in section.products.slice(0, 12)"
                :key="p.id"
                class="imart-custom-section-card group relative rounded-2xl overflow-hidden aspect-square shadow-xl hover:shadow-2xl transition-all duration-300 cursor-pointer"
                @click="router.visit(`/products/${p.slug || p.id}`)"
              >
                <img 
                  :src="p.image || PLACEHOLDER_PRODUCT" 
                  :alt="p.name" 
                  class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                  @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }"
                />
                <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/40 to-transparent"></div>
                <div class="absolute top-3 right-3 z-30 w-9 h-9 rounded-full bg-white/20 backdrop-blur-sm flex items-center justify-center">
                  <i class="bi bi-arrow-right text-white text-sm"></i>
                </div>
                <div class="absolute inset-x-0 bottom-0 p-4 z-20">
                  <h3 class="text-white font-bold text-sm md:text-base mb-2 line-clamp-2 drop-shadow-lg">{{ p.name }}</h3>
                  <div class="flex items-baseline gap-2 mb-2">
                    <span class="text-orange-400 font-extrabold text-lg drop-shadow-lg">{{ formatSectionPrice(p) }}</span>
                    <span v-if="p.price_max && p.price_max > (p.price_min || p.price)" class="text-white/60 text-xs line-through">{{ formatMoney(p.price_max) }}</span>
                  </div>
                  <div class="flex items-center gap-2 mb-3">
                    <i class="bi bi-star-fill text-yellow-400 text-xs"></i>
                    <span class="text-white/90 text-xs font-medium">{{ (p.reviews || 0).toLocaleString() }} reviews</span>
                  </div>
                  <button 
                    type="button" 
                    class="imart-custom-add-btn w-full py-3 rounded-xl font-bold text-sm uppercase tracking-wider shadow-lg transition-all duration-300 hover:scale-[1.02] hover:shadow-xl"
                    @click.stop="addToCartPreview(p)"
                  >
                    <i class="bi bi-cart-plus-fill mr-2"></i>
                    Add to Cart
                  </button>
                </div>
              </div>
            </div>
          </div>
      </section>

      <!-- Advert Banner Sections (section.image or sectionBanners) -->
      <section v-if="section.section_type === 'advert_banner' && (section.image || (section.sectionBanners || []).length > 0)">
        <div class="imart-container">
          <!-- One Column: sectionBanners (single) or section.image -->
          <div v-if="section.advert_layout === 'one_column'" class="w-full">
            <template v-if="(section.sectionBanners || []).length > 0">
              <div v-for="banner in (section.sectionBanners || []).filter(b => b.position === 'single')" :key="banner.id" class="overflow-hidden rounded-2xl shadow-lg hover:shadow-xl transition-shadow duration-300">
                <Link v-if="banner.button_link" :href="banner.button_link" class="block">
                  <img 
                    :src="isDesktop ? (banner.desktop_image || section.image) : (banner.mobile_image || banner.desktop_image || section.image)" 
                    :alt="banner.title || section.name || 'Banner'"
                    class="w-full h-auto object-cover"
                    @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }"
                  />
                </Link>
                <template v-else>
                  <Link v-if="section.slug" :href="`/products?section=${section.slug}`" class="block">
                    <img 
                      :src="isDesktop ? (banner.desktop_image || section.image) : (banner.mobile_image || banner.desktop_image || section.image)" 
                      :alt="banner.title || section.name || 'Banner'"
                      class="w-full h-auto object-cover"
                      @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }"
                    />
                  </Link>
                  <img 
                    v-else
                    :src="isDesktop ? (banner.desktop_image || section.image) : (banner.mobile_image || banner.desktop_image || section.image)" 
                    :alt="banner.title || section.name || 'Banner'"
                    class="w-full h-auto object-cover"
                    @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }"
                  />
                </template>
              </div>
              <!-- Fallback to section.image if no single-position banner -->
              <div v-if="!(section.sectionBanners || []).some(b => b.position === 'single') && section.image" class="overflow-hidden rounded-2xl shadow-lg hover:shadow-xl transition-shadow duration-300">
                <Link v-if="section.slug" :href="`/products?section=${section.slug}`" class="block">
                  <img :src="section.image" :alt="section.name || 'Banner'" class="w-full h-auto object-cover" @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }" />
                </Link>
                <img v-else :src="section.image" :alt="section.name || 'Banner'" class="w-full h-auto object-cover" @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }" />
              </div>
            </template>
            <div v-else-if="section.image" class="overflow-hidden rounded-2xl shadow-lg hover:shadow-xl transition-shadow duration-300">
              <Link v-if="section.slug" :href="`/products?section=${section.slug}`" class="block">
                <img :src="section.image" :alt="section.name || 'Banner'" class="w-full h-auto object-cover" @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }" />
              </Link>
              <img v-else :src="section.image" :alt="section.name || 'Banner'" class="w-full h-auto object-cover" @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }" />
            </div>
          </div>
          
          <!-- Two Column: sectionBanners (left/right) or section.image (same in both) -->
          <div v-else-if="section.advert_layout === 'two_column'" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <template v-if="(section.sectionBanners || []).filter(b => b.position === 'left' || b.position === 'right').length > 0">
              <div 
                v-for="banner in [].concat(
                  (section.sectionBanners || []).filter(b => b.position === 'left'),
                  (section.sectionBanners || []).filter(b => b.position === 'right')
                )" 
                :key="banner.id" 
                class="rounded-2xl overflow-hidden shadow-lg hover:shadow-xl transition-shadow duration-300"
              >
                <Link v-if="banner.button_link" :href="banner.button_link" class="block">
                  <img 
                    :src="isDesktop ? (banner.desktop_image || section.image) : (banner.mobile_image || banner.desktop_image || section.image)" 
                    :alt="banner.title || section.name || 'Banner'"
                    class="w-full h-auto object-cover"
                    @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }"
                  />
                </Link>
                <template v-else>
                  <Link v-if="section.slug" :href="`/products?section=${section.slug}`" class="block">
                    <img 
                      :src="isDesktop ? (banner.desktop_image || section.image) : (banner.mobile_image || banner.desktop_image || section.image)" 
                      :alt="banner.title || section.name || 'Banner'"
                      class="w-full h-auto object-cover"
                      @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }"
                    />
                  </Link>
                  <img 
                    v-else
                    :src="isDesktop ? (banner.desktop_image || section.image) : (banner.mobile_image || banner.desktop_image || section.image)" 
                    :alt="banner.title || section.name || 'Banner'"
                    class="w-full h-auto object-cover"
                    @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }"
                  />
                </template>
              </div>
            </template>
            <template v-else-if="section.image">
              <div class="rounded-2xl overflow-hidden shadow-lg hover:shadow-xl transition-shadow duration-300">
                <Link v-if="section.slug" :href="`/products?section=${section.slug}`" class="block">
                  <img :src="section.image" :alt="section.name || 'Banner'" class="w-full h-auto object-cover" @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }" />
                </Link>
                <img v-else :src="section.image" :alt="section.name || 'Banner'" class="w-full h-auto object-cover" @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }" />
              </div>
              <div class="rounded-2xl overflow-hidden shadow-lg hover:shadow-xl transition-shadow duration-300">
                <Link v-if="section.slug" :href="`/products?section=${section.slug}`" class="block">
                  <img :src="section.image" :alt="section.name || 'Banner'" class="w-full h-auto object-cover" @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }" />
                </Link>
                <img v-else :src="section.image" :alt="section.name || 'Banner'" class="w-full h-auto object-cover" @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }" />
              </div>
            </template>
          </div>
        </div>
      </section>
    </template>

    <!-- Promotions slider (admin-created or vendor-paid-and-approved, activated) -->
    <section v-if="(homepagePromotions || []).length > 0" class="py-12 my-8">
      <div class="imart-container">
        <div class="imart-promotions-slider-wrap relative">
          <button
            v-if="(homepagePromotions || []).length > 1"
            type="button"
            class="imart-promotions-nav imart-promotions-prev"
            aria-label="Previous"
            @click="goPromoPrev"
          >
            <i class="bi bi-chevron-left"></i>
          </button>
          <button
            v-if="(homepagePromotions || []).length > 1"
            type="button"
            class="imart-promotions-nav imart-promotions-next"
            aria-label="Next"
            @click="goPromoNext"
          >
            <i class="bi bi-chevron-right"></i>
          </button>
          <div class="imart-promotions-track overflow-hidden">
            <div
              class="imart-promotions-inner flex gap-6 transition-transform duration-500 ease-out"
              :style="{
                width: `${((homepagePromotions || []).length / promoVisible) * 100}%`,
                transform: `translateX(-${promoIndex * (100 / promoTotalPages)}%)`,
              }"
            >
              <Link
                v-for="p in (homepagePromotions || [])"
                :key="p.id"
                :href="p.link_url || '/products'"
                class="imart-promo-card group flex-shrink-0"
                :style="{ minWidth: `${100 / promoVisible}%` }"
              >
                <div class="relative h-64 md:h-80 overflow-hidden rounded-2xl shadow-xl">
                  <img
                    v-if="p.image"
                    :src="p.image"
                    :alt="p.title"
                    class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                  />
                  <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/30 to-transparent"></div>
                  <div class="absolute bottom-0 left-0 right-0 p-6 text-white">
                    <div
                      v-if="p.badge_text"
                      class="inline-flex items-center gap-2 px-3 py-1 rounded-full backdrop-blur-sm text-sm font-bold mb-3"
                      :class="badgeColorClass(p.badge_color)"
                    >
                      <i class="bi bi-lightning-charge-fill"></i>
                      <span>{{ p.badge_text }}</span>
                    </div>
                    <h3 class="text-2xl md:text-3xl font-extrabold mb-2">{{ p.title }}</h3>
                    <p v-if="p.subtitle" class="text-white/90 text-sm mb-4">{{ p.subtitle }}</p>
                    <div class="inline-flex items-center gap-2 text-white font-bold hover:gap-3 transition-all">
                      {{ p.cta_text || 'Shop Now' }} <i class="bi bi-arrow-right"></i>
                    </div>
                  </div>
                </div>
              </Link>
            </div>
          </div>
          <div
            v-if="(homepagePromotions || []).length > 1"
            class="imart-promotions-dots flex justify-center gap-2 mt-4"
          >
            <button
              v-for="(_, i) in Math.ceil((homepagePromotions || []).length / promoVisible)"
              :key="i"
              type="button"
              class="w-2.5 h-2.5 rounded-full transition-all"
              :class="promoDotActive(i) ? 'bg-orange-500 scale-125' : 'bg-gray-300 hover:bg-gray-400'"
              :aria-label="`Go to slide ${i + 1}`"
              @click="promoIndex = i"
            />
          </div>
        </div>
      </div>
    </section>

    <!-- Product Quick View Modal -->
    <div
      v-if="showProductModal"
      class="imart-modal-backdrop"
      @click.self="closeProductModal"
      role="dialog"
      aria-modal="true"
    >
      <div class="imart-modal">
        <button type="button" class="imart-modal-close" @click="closeProductModal" aria-label="Close">
          <i class="bi bi-x-lg"></i>
        </button>

        <div class="imart-modal-grid">
          <div class="imart-modal-imgwrap">
            <img :src="modalProduct?.image" :alt="modalProduct?.name" class="imart-modal-img" />
          </div>

          <div class="imart-modal-body">
            <div class="imart-modal-title" style="font-family: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;">{{ modalProduct?.name }}</div>
            <div class="imart-modal-meta">
              <span class="flex items-center gap-2">
                <div class="flex items-center gap-1 bg-gradient-to-r from-yellow-50 to-orange-50 px-3 py-1.5 rounded-xl border border-yellow-200">
                  <i class="bi bi-star-fill text-yellow-500"></i>
                  <span class="font-black text-gray-900">{{ (modalProduct?.rating ?? 4).toFixed(1) }}</span>
                </div>
                <span class="text-gray-400">•</span>
                <span class="text-gray-600 font-semibold">{{ (modalProduct?.reviews ?? 250).toLocaleString() }} reviews</span>
              </span>
            </div>

            <div class="flex items-baseline gap-3 my-4">
              <div class="text-3xl font-black text-transparent bg-clip-text bg-gradient-to-r from-orange-600 to-red-600" style="font-family: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;">
                {{ formatMoney(modalProduct?.price ?? 0) }}
              </div>
              <div v-if="modalProduct?.oldPrice && modalProduct.oldPrice > modalProduct.price" class="text-lg text-gray-400 line-through font-semibold">
                {{ formatMoney(modalProduct.oldPrice) }}
              </div>
              <div v-if="modalProduct?.oldPrice && modalProduct.oldPrice > modalProduct.price" class="bg-gradient-to-r from-red-500 to-orange-500 text-white px-3 py-1 rounded-lg text-sm font-black">
                -{{ Math.round(((modalProduct.oldPrice - modalProduct.price) / modalProduct.oldPrice) * 100) }}% OFF
              </div>
            </div>
            <p class="imart-modal-desc text-gray-600 leading-relaxed">
              Premium quality pick from this category. Smooth delivery experience, great value, and trending right now.
            </p>

            <div class="imart-modal-actions">
              <button type="button" class="imart-modal-btn-primary group relative overflow-hidden" @click="addToCartPreview(modalProduct); closeProductModal()">
                <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover:translate-x-full transition-transform duration-1000"></div>
                <i class="bi bi-cart-plus mr-2 relative z-10"></i>
                <span class="relative z-10">Add to Cart</span>
              </button>
              <div class="grid grid-cols-2 gap-2">
                <button type="button" class="imart-modal-btn" @click="addToWishlistPreview(modalProduct)">
                  <i class="bi bi-heart mr-2"></i>
                  Wishlist
                </button>
                <button type="button" class="imart-modal-btn" @click="addToComparePreview(modalProduct)">
                  <i class="bi bi-arrow-left-right mr-2"></i>
                  Compare
                </button>
              </div>
            </div>

            <Link :href="`/products/${modalProduct?.slug || modalProduct?.id}`" class="block mt-4 text-center text-orange-600 hover:text-orange-700 font-bold text-sm transition-colors">
              View Full Details →
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Top Products -->
    <section class="py-6 bg-gradient-to-br from-orange-300 to-red-300">
      <div class="w-full" style="background-color: rgb(247,111,20);">
        <div class="imart-container">
          <div class="flex items-center justify-between py-3">
            <h2 class="text-lg md:text-xl font-bold text-white tracking-wide">
              Trending picks for you
            </h2>
            <Link href="/products" class="text-white hover:text-orange-100 font-semibold text-sm transition-colors">View all →</Link>
          </div>
        </div>
      </div>
      <div class="imart-container pt-4">

          <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-4">
            <div v-for="(p, idx) in topProducts" :key="idx" class="imart-top2-card group relative bg-gradient-to-br from-white via-orange-50/30 to-white rounded-2xl overflow-hidden border-2 border-orange-100 shadow-xl hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2">
              <div class="imart-top2-imgwrap relative overflow-hidden w-full aspect-square">
                <img :src="p.image" :alt="p.name" class="imart-top2-img w-full h-full group-hover:scale-110 transition-transform duration-500" />
                <!-- Discount Badge -->
                <div v-if="p.oldPrice && p.oldPrice > p.price" class="absolute top-3 left-3 z-10">
                  <div class="bg-gradient-to-r from-red-500 to-orange-500 text-white px-2.5 py-1 rounded-lg text-xs font-black shadow-xl">
                    -{{ Math.round(((p.oldPrice - p.price) / p.oldPrice) * 100) }}%
                  </div>
                </div>
                <!-- Quick Actions Overlay (Bottom) -->
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-end justify-center gap-2 pb-4 z-20">
                  <button 
                    type="button" 
                    class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-gray-800 hover:text-orange-600 shadow-xl transform hover:scale-110 transition-all flex items-center justify-center" 
                    aria-label="Quick view"
                    @click.stop="openProductModal(p)"
                  >
                    <i class="bi bi-eye text-base"></i>
                  </button>
                  <button 
                    type="button" 
                    class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-gray-800 hover:text-orange-600 shadow-xl transform hover:scale-110 transition-all flex items-center justify-center" 
                    aria-label="Add to cart" 
                    @click.stop="addToCartPreview(p)"
                  >
                    <i class="bi bi-cart-plus text-base"></i>
                  </button>
                  <button 
                    type="button" 
                    class="w-10 h-10 rounded-xl bg-white/95 hover:bg-white text-gray-800 hover:text-red-500 shadow-xl transform hover:scale-110 transition-all flex items-center justify-center" 
                    aria-label="Wishlist" 
                    @click.stop="addToWishlistPreview(p)"
                  >
                    <i class="bi bi-heart text-base"></i>
                  </button>
                </div>
              </div>
              <div class="imart-top2-body">
                <Link :href="`/products/${p.slug || p.id}`" class="imart-top2-name group-hover:text-orange-600 transition-colors">{{ p.name }}</Link>
                <div class="imart-top2-meta">
                  <div class="flex items-center gap-1">
                    <i class="bi bi-star-fill text-yellow-400 text-xs"></i>
                    <span class="font-bold text-xs">{{ p.rating.toFixed(1) }}</span>
                  </div>
                  <span class="text-gray-400">•</span>
                  <span class="text-xs">{{ p.reviews.toLocaleString() }} reviews</span>
                </div>
                <div class="imart-top2-bottom">
                  <div class="flex flex-col">
                    <div class="imart-top2-price">{{ formatMoney(p.price) }}</div>
                    <div v-if="p.oldPrice && p.oldPrice > p.price" class="text-xs text-gray-400 line-through mt-0.5">{{ formatMoney(p.oldPrice) }}</div>
                  </div>
                  <button type="button" class="imart-top2-btn group-hover:scale-105 transition-transform" @click.stop="addToCartPreview(p)">Add</button>
                </div>
              </div>
            </div>
          </div>
        </div>
    </section>

    <!-- Jobs -->
    <section class="py-6 bg-gradient-to-br from-white via-orange-50 to-red-50">
      <div class="w-full" style="background-color: rgb(247,111,20);">
        <div class="imart-container">
          <div class="flex items-center justify-between py-3">
            <h2 class="text-lg md:text-xl font-bold text-white tracking-wide">
              Work with top vendors
            </h2>
            <Link href="/buyer/jobs" class="text-white hover:text-orange-100 font-semibold text-sm transition-colors">Browse jobs →</Link>
          </div>
        </div>
      </div>
      <div class="imart-container pt-4">
        <div class="text-sm text-gray-700 mb-4">Apply fast. Get paid. Start today.</div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <Link
            v-for="job in jobsSectionItems"
            :key="job.id"
            :href="`/jobs/${job.id}`"
            class="imart-jobcard"
          >
            <div class="imart-jobcard-left">
              <div class="imart-joblogo imart-joblogo-lg">
                <img 
                  v-if="job.vendorLogo" 
                  :src="job.vendorLogo" 
                  :alt="job.company"
                  class="w-full h-full object-cover"
                  style="border-radius: 14px;"
                />
                <span v-else>{{ job.logoText }}</span>
              </div>
              <div class="min-w-0 flex-1">
                <div class="imart-jobcard-company truncate mb-1">{{ job.company }}</div>
                <div class="imart-jobcard-meta flex items-center gap-3 flex-wrap">
                  <span class="inline-flex items-center gap-1.5 text-sm text-gray-600">
                    <i class="bi bi-geo-alt text-orange-500"></i>
                    <span class="truncate">{{ job.location }}</span>
                  </span>
                  <span class="opacity-30">•</span>
                  <span class="inline-flex items-center gap-1.5 text-sm text-gray-900 font-medium truncate">
                    <span class="truncate">{{ job.title }}</span>
                  </span>
                  <span class="opacity-30">•</span>
                  <span class="inline-flex items-center gap-1.5 text-sm text-gray-600">
                    <i class="bi bi-people text-orange-500"></i>
                    <span>{{ job.applicants_count || 0 }} applicant{{ (job.applicants_count || 0) !== 1 ? 's' : '' }}</span>
                  </span>
                </div>
              </div>
            </div>

            <div class="imart-jobcard-right">
              <div class="imart-jobcard-pay">{{ job.payLabel }}</div>
              <div class="imart-jobcard-cta">
                View <i class="bi bi-arrow-right ml-2"></i>
              </div>
            </div>
          </Link>
        </div>
      </div>
    </section>

    <!-- Newsletter -->
    <section class="my-12">
      <div class="imart-container">
        <div class="relative overflow-hidden rounded-2xl shadow-xl">
          <div class="absolute inset-0 bg-gradient-to-r from-orange-600 via-orange-500 to-red-500"></div>
          <div class="absolute -top-24 -right-24 h-72 w-72 rounded-full bg-white/15 blur-2xl"></div>
          <div class="absolute -bottom-28 -left-28 h-80 w-80 rounded-full bg-white/10 blur-2xl"></div>

          <div class="relative px-6 py-10 md:px-10 md:py-12">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
              <div class="text-white">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 border border-white/20 text-sm font-semibold">
                  <i class="bi bi-envelope-paper-heart"></i>
                  <span>Newsletter</span>
                </div>
                <h3 class="mt-4 text-3xl md:text-4xl font-extrabold tracking-tight">
                  Get exclusive deals in your inbox
                </h3>
                <p class="mt-3 text-white/90 text-base md:text-lg">
                  New arrivals, flash deals, and special coupons — delivered weekly. No spam.
                </p>

                <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm text-white/95">
                  <div class="flex items-center gap-2">
                    <i class="bi bi-check-circle-fill text-white"></i>
                    <span>Early access to promos</span>
                  </div>
                  <div class="flex items-center gap-2">
                    <i class="bi bi-check-circle-fill text-white"></i>
                    <span>Member-only coupons</span>
                  </div>
                  <div class="flex items-center gap-2">
                    <i class="bi bi-check-circle-fill text-white"></i>
                    <span>Trending picks curated</span>
                  </div>
                  <div class="flex items-center gap-2">
                    <i class="bi bi-check-circle-fill text-white"></i>
                    <span>Unsubscribe anytime</span>
                  </div>
                </div>
              </div>

              <div class="bg-white/95 rounded-2xl p-6 md:p-7 shadow-lg border border-white/40">
                <form @submit.prevent="subscribeNewsletter" class="space-y-3">
                  <div v-if="newsletterSuccess" class="rounded-xl bg-green-50 border border-green-200 px-4 py-3 text-green-800 text-sm flex items-center gap-2">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>Subscribed! Watch your inbox for updates.</span>
                  </div>

                  <div v-if="newsletterError" class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-red-800 text-sm flex items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>{{ newsletterError }}</span>
                  </div>

                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                      <label class="text-xs font-semibold text-gray-700">Name (optional)</label>
                      <input
                        v-model="newsletterName"
                        type="text"
                        placeholder="Your name"
                        class="mt-1 w-full rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400"
                      />
                    </div>
                    <div>
                      <label class="text-xs font-semibold text-gray-700">Email</label>
                      <input
                        v-model="newsletterEmail"
                        type="email"
                        required
                        placeholder="you@example.com"
                        class="mt-1 w-full rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400"
                      />
                    </div>
                  </div>

                  <button
                    type="submit"
                    :disabled="newsletterSubmitting"
                    class="w-full rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-extrabold py-3 transition-colors disabled:opacity-60 disabled:cursor-not-allowed flex items-center justify-center gap-2"
                  >
                    <span v-if="!newsletterSubmitting">Subscribe</span>
                    <span v-else class="flex items-center gap-2">
                      <span class="imart-spinner">
                        <span></span>
                        <span></span>
                        <span></span>
                      </span>
                      Subscribing…
                    </span>
                  </button>

                  <p class="text-xs text-gray-500 flex items-center gap-2">
                    <i class="bi bi-shield-lock"></i>
                    We respect your privacy. Unsubscribe anytime.
                  </p>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Footer -->
    <footer class="imart-footer mt-14 bg-gray-900 text-gray-200">
      <div class="imart-container py-16 md:py-20">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">
          <div>
            <div class="flex items-center gap-3">
              <img :src="logoSrc" alt="Website Logo" class="h-10 w-auto object-contain" />
              <span class="text-sm text-gray-400">Online marketplace</span>
            </div>
            <p class="mt-4 text-sm text-gray-400 leading-relaxed">
              Shop smarter with curated deals, trusted sellers, and fast delivery options — all in one place.
            </p>
            <div class="mt-5 flex items-center gap-4 text-xl">
              <a href="#" class="text-gray-300 hover:text-white"><i class="bi bi-facebook"></i></a>
              <a href="#" class="text-gray-300 hover:text-white"><i class="bi bi-instagram"></i></a>
              <a href="#" class="text-gray-300 hover:text-white"><i class="bi bi-twitter-x"></i></a>
              <a href="#" class="text-gray-300 hover:text-white"><i class="bi bi-youtube"></i></a>
            </div>
          </div>

          <div>
            <h4 class="text-white font-extrabold tracking-tight mb-3">Company</h4>
            <div class="space-y-2 text-sm">
              <Link href="/about" class="footer-link">About us</Link>
              <Link href="/contact" class="footer-link">Contact</Link>
              <Link href="#" class="footer-link">Careers</Link>
              <Link href="#" class="footer-link">Terms &amp; Conditions</Link>
              <Link href="#" class="footer-link">Privacy Policy</Link>
            </div>
          </div>

          <div>
            <h4 class="text-white font-bold tracking-tight mb-3">Customer Service</h4>
            <div class="space-y-2 text-sm">
              <Link href="#" class="footer-link">Help Center</Link>
              <Link href="#" class="footer-link">Returns &amp; Refunds</Link>
              <Link href="#" class="footer-link">Shipping Info</Link>
              <Link href="#" class="footer-link">Track Order</Link>
              <Link href="#" class="footer-link">Support</Link>
            </div>
          </div>

          <div>
            <h4 class="text-white font-bold tracking-tight mb-3">Quick Links</h4>
            <div class="space-y-2 text-sm">
              <Link href="/products" class="footer-link">Shop all</Link>
              <Link href="/" class="footer-link">Flash Deals</Link>
              <Link href="/buyer/jobs" class="footer-link">Jobs</Link>
              <Link href="/vendor/register" class="footer-link">Become a seller</Link>
              <Link href="/logistics/register" class="footer-link">Hire logistics agent</Link>
            </div>
          </div>
        </div>

        <div class="mt-12 pt-10 border-t border-white/10 flex flex-col md:flex-row items-center justify-between gap-3">
          <p class="text-xs text-gray-500">
            © {{ new Date().getFullYear() }}. All rights reserved.
          </p>
          <div class="flex items-center gap-3 text-xs text-gray-500">
            <span class="flex items-center gap-2"><i class="bi bi-lock"></i> Secure checkout</span>
            <span class="opacity-40">|</span>
            <span class="flex items-center gap-2"><i class="bi bi-truck"></i> Fast delivery</span>
          </div>
        </div>
      </div>
    </footer>

    <!-- Cart Drawer (desktop) -->
    <div
      v-if="cartDrawerOpen"
      class="imart-drawer-backdrop"
      @click.self="cartDrawerOpen = false"
      role="dialog"
      aria-modal="true"
    >
      <div class="imart-drawer">
        <div class="imart-drawer-header">
          <div class="flex items-center gap-2">
            <i class="bi bi-cart3 text-orange-500"></i>
            <span class="font-bold text-gray-900">Your Cart</span>
            <span class="text-sm text-gray-500">({{ cartItemsList.length }})</span>
          </div>
          <button type="button" class="imart-drawer-close" @click="cartDrawerOpen = false" aria-label="Close cart">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <div class="imart-drawer-body">
          <div v-if="cartItemsList.length === 0" class="imart-drawer-empty">
            <div class="imart-empty-icon"><i class="bi bi-bag"></i></div>
            <div class="font-bold text-gray-900">Your cart is empty</div>
            <div class="text-sm text-gray-600 mt-1">Add some items to see them here.</div>
            <Link href="/products" class="imart-drawer-cta">
              Start shopping <i class="bi bi-arrow-right ml-2"></i>
            </Link>
          </div>

          <div v-else class="space-y-3">
            <div v-for="item in cartItemsList" :key="item.id" class="imart-cart-row">
              <img :src="getCartImageUrl(item)" :alt="item.product?.name" class="imart-cart-img" />
              <div class="min-w-0">
                <div class="imart-cart-name">{{ item.product?.name || 'Item' }}</div>
                <div class="imart-cart-meta">
                  <span class="text-gray-600">Qty: {{ item.quantity }}</span>
                  <span class="opacity-40">•</span>
                  <span class="text-gray-600">{{ formatMoney(item.unit_price) }}</span>
                </div>
              </div>
              <div class="imart-cart-total">{{ formatMoney(item.total_price) }}</div>
            </div>
          </div>
        </div>

        <div class="imart-drawer-footer">
          <div class="flex items-center justify-between">
            <span class="text-sm text-gray-600">Subtotal</span>
            <span class="font-bold text-gray-900">{{ formatMoney(cartSubtotalValue) }}</span>
          </div>
          <div class="grid grid-cols-1 gap-2 mt-3">
            <Link :href="cartUrl" class="imart-drawer-btn">
              View Cart <i class="bi bi-arrow-right ml-2"></i>
            </Link>
            <Link href="/products" class="imart-drawer-btn-secondary">
              Continue Shopping
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Mobile Bottom Navigation -->
    <nav class="imart-bottomnav md:hidden" aria-label="Bottom navigation">
      <Link
        href="/"
        class="imart-bottomnav-item"
        :class="{ 'imart-bottomnav-item-active': currentPath === '/' || currentPath.startsWith('/homepage2') }"
      >
        <i class="bi bi-house-door-fill"></i>
        <span>Home</span>
      </Link>
      <Link
        href="/jobs"
        class="imart-bottomnav-item"
        :class="{ 'imart-bottomnav-item-active': currentPath.startsWith('/jobs') }"
      >
        <i class="bi bi-briefcase-fill"></i>
        <span>Jobs</span>
      </Link>
      <Link
        href="/products"
        class="imart-bottomnav-item"
        :class="{ 'imart-bottomnav-item-active': currentPath.startsWith('/products') }"
      >
        <i class="bi bi-search-heart-fill"></i>
        <span>Search</span>
      </Link>
      <Link
        href="/buyer/profile"
        class="imart-bottomnav-item"
        :class="{ 'imart-bottomnav-item-active': currentPath.startsWith('/buyer/profile') }"
      >
        <i class="bi bi-person-circle"></i>
        <span>Account</span>
      </Link>
      <Link
        :href="cartUrl"
        class="imart-bottomnav-item imart-bottomnav-cart"
        :class="{ 'imart-bottomnav-item-active': currentPath.startsWith('/guest/cart') || currentPath.startsWith('/buyer/cart') }"
      >
        <i class="bi bi-cart-check-fill"></i>
        <span>Cart</span>
        <span v-if="cartCount > 0" class="imart-bottomnav-badge">{{ cartCount }}</span>
      </Link>
    </nav>
  </div>
</template>

<style scoped>
:global(.animate-fade-in-up){
  animation: imart-fade-in-up 600ms ease-out both;
}
@keyframes imart-fade-in-up{
  from { opacity: 0; transform: translateY(12px); }
  to { opacity: 1; transform: translateY(0); }
}

.imart-spinner{
  width: 24px;
  height: 24px;
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
}

.imart-spinner span {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: linear-gradient(135deg, rgba(255, 255, 255, 1), rgba(255, 255, 255, 0.8));
  display: inline-block;
  animation: imart-pulse 1.4s ease-in-out infinite;
  box-shadow: 0 0 8px rgba(255, 255, 255, 0.5);
}

.imart-spinner span:nth-child(1) {
  animation-delay: 0s;
}

.imart-spinner span:nth-child(2) {
  animation-delay: 0.2s;
}

.imart-spinner span:nth-child(3) {
  animation-delay: 0.4s;
}

@keyframes imart-pulse {
  0%, 80%, 100% {
    transform: scale(0.6);
    opacity: 0.5;
  }
  40% {
    transform: scale(1.2);
    opacity: 1;
  }
}

/* Footer Styles */
.imart-footer {
  padding-top: 3.5rem;
  padding-bottom: 3.5rem;
}

@media (min-width: 768px) {
  .imart-footer {
    padding-top: 5rem;
    padding-bottom: 5rem;
  }
}

:global(.footer-link){
  color: rgba(209, 213, 219, 0.9);
  display: inline-block;
}
:global(.footer-link:hover){
  color: #fff;
  text-decoration: underline;
  text-underline-offset: 3px;
}

.imart-catbar-wrap{
  position: relative;
}
.imart-catbar{
  display: flex;
  gap: 10px;
  overflow-x: auto;
  padding: 6px 4px 10px;
  scrollbar-width: none;
}
.imart-catbar::-webkit-scrollbar{ display: none; }
.imart-catbar-shadow{
  position: absolute;
  top: 0;
  bottom: 0;
  width: 40px;
  pointer-events: none;
  z-index: 2;
}
.imart-catbar-shadow-left{
  left: 0;
  background: linear-gradient(90deg, rgba(255,255,255,0.95), rgba(255,255,255,0));
}
.imart-catbar-shadow-right{
  right: 0;
  background: linear-gradient(270deg, rgba(255,255,255,0.95), rgba(255,255,255,0));
}
.imart-cat-pill-wrapper{
  position: relative;
  display: inline-block;
}
.imart-cat-pill{
  display: inline-flex;
  align-items: center;
  height: 44px;
  padding: 0 14px;
  border-radius: 9999px;
  border: 1px solid rgba(0,0,0,.08);
  background: rgba(255,255,255,.75);
  color: #374151;
  font-weight: 700;
  transition: background 150ms ease, transform 150ms ease, border-color 150ms ease, color 150ms ease;
  white-space: nowrap;
}
.imart-cat-pill:hover{
  transform: translateY(-1px);
  background: rgba(255,243,238,0.95);
  border-color: rgba(249,115,22,.25);
  color: #f97316;
}
.imart-cat-pill-active{
  background: linear-gradient(135deg, rgba(249,115,22,0.95), rgba(239,68,68,0.92));
  color: #fff;
  border-color: rgba(249,115,22,.4);
}
.imart-cat-pill-active i{ color: #fff; }

/* Subcategory Dropdown for Category Pills */
.imart-subcat-dropdown{
  position: absolute;
  top: calc(100% + 8px);
  left: 0;
  min-width: 240px;
  max-width: 320px;
  background: #fff;
  border-radius: 14px;
  box-shadow: 0 18px 40px rgba(0,0,0,.18);
  border: 1px solid rgba(0,0,0,.08);
  z-index: 50;
  overflow: hidden;
  animation: imart-fade-in-up 200ms ease-out;
}
.imart-subcat-header{
  padding: 12px 16px;
  background: rgba(249,115,22,.06);
  border-bottom: 1px solid rgba(0,0,0,.06);
  display: flex;
  align-items: center;
  font-size: 14px;
  color: #111827;
}
.imart-subcat-list{
  max-height: 400px;
  overflow-y: auto;
  padding: 8px;
}
.imart-subcat-item{
  width: 100%;
  padding: 10px 14px;
  text-align: left;
  border-radius: 10px;
  font-weight: 600;
  font-size: 14px;
  color: #6b7280;
  background: transparent;
  transition: all 150ms ease;
  border: none;
  cursor: pointer;
}
.imart-subcat-item:hover{
  background: rgba(255,243,238,0.95);
  color: #f97316;
  transform: translateX(4px);
}
.imart-subcat-item-active{
  background: linear-gradient(135deg, rgba(249,115,22,0.12), rgba(239,68,68,0.10));
  color: #f97316;
  font-weight: 700;
}

.imart-cat-arrow{
  width: 40px;
  height: 40px;
  border-radius: 12px;
  border: 1px solid rgba(0,0,0,.08);
  background: rgba(255,255,255,.8);
  display: grid;
  place-items: center;
  box-shadow: 0 10px 18px rgba(0,0,0,.08);
}
.imart-cat-arrow:hover{ background: rgba(255,243,238,0.95); color: #f97316; }
.imart-cat-arrow-header {
  background: rgba(255,255,255,0.2);
  border-color: rgba(255,255,255,0.35);
  color: white;
  box-shadow: 0 2px 8px rgba(0,0,0,.1);
}
.imart-cat-arrow-header:hover {
  background: rgba(255,255,255,0.9);
  color: rgb(247,111,20);
}
.imart-cat-arrow-header.imart-cat-arrow-disabled {
  background: rgba(255,255,255,0.12);
  color: rgba(255,255,255,0.6);
}
.imart-cat-arrow-disabled{
  opacity: 0.45;
  cursor: not-allowed;
}
.imart-section-badge{
  width: 44px;
  height: 44px;
  border-radius: 14px;
  display: grid;
  place-items: center;
  color: #f97316;
  background: rgba(249,115,22,.10);
  border: 1px solid rgba(249,115,22,.18);
}

/* Featured overlay cards (admin custom sections, layout=featured) */
.imart-featured-overlay-card {
  position: relative;
  background: #1a1a1a;
}
.imart-featured-add-btn {
  padding: 8px 16px;
  border-radius: 12px;
  font-weight: 700;
  font-size: 13px;
  background: linear-gradient(135deg, rgb(249,115,22), rgb(234,88,12));
  color: white;
  box-shadow: 0 4px 14px rgba(249,115,22,.4);
  transition: all 200ms ease;
}
.imart-featured-add-btn:hover {
  transform: scale(1.05);
  box-shadow: 0 6px 20px rgba(249,115,22,.5);
}
.imart-featured-actions button {
  transition: transform 200ms ease, box-shadow 200ms ease;
}
.imart-featured-actions button:nth-child(1) { transition-delay: 0ms; }
.imart-featured-actions button:nth-child(2) { transition-delay: 30ms; }
.imart-featured-actions button:nth-child(3) { transition-delay: 60ms; }

/* Featured product cards - hover icons right side, staggered */
.imart-featured-hover-actions button {
  transition: transform 200ms ease, opacity 200ms ease;
}
.imart-featured-hover-actions button:nth-child(1) { transition-delay: 0ms; }
.imart-featured-hover-actions button:nth-child(2) { transition-delay: 50ms; }
.imart-featured-hover-actions button:nth-child(3) { transition-delay: 100ms; }

/* Custom section cards - fancy add to cart */
.imart-custom-add-btn {
  background: linear-gradient(135deg, rgb(249,115,22), rgb(234,88,12));
  color: white;
  border: none;
  box-shadow: 0 4px 20px rgba(249,115,22,.45), inset 0 1px 0 rgba(255,255,255,.2);
}
.imart-custom-add-btn:hover {
  box-shadow: 0 6px 28px rgba(249,115,22,.55), inset 0 1px 0 rgba(255,255,255,.25);
}
.imart-custom-section-card:hover {
  transform: translateY(-4px);
}

.imart-browse-card{
  background: linear-gradient(to bottom, #ffffff 0%, #fef3e7 100%);
  border-radius: 20px;
  overflow: hidden;
  border: 2px solid rgba(249,115,22,.15);
  box-shadow: 0 8px 24px rgba(249,115,22,.12), 0 2px 8px rgba(0,0,0,.08);
  transition: all 300ms cubic-bezier(0.4, 0, 0.2, 1);
  position: relative;
}
.imart-browse-card::before {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: 20px;
  padding: 2px;
  background: linear-gradient(135deg, rgba(249,115,22,.2), rgba(239,68,68,.1));
  -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
  -webkit-mask-composite: xor;
  mask-composite: exclude;
  opacity: 0;
  transition: opacity 300ms;
}
.imart-browse-card:hover::before {
  opacity: 1;
}
.imart-browse-card:hover{
  transform: translateY(-6px) scale(1.02);
  box-shadow: 0 20px 48px rgba(249,115,22,.2), 0 8px 16px rgba(0,0,0,.12);
  border-color: rgba(249,115,22,.3);
}
.imart-browse-imgwrap{
  position: relative;
  width: 100%;
  aspect-ratio: 1;
  background: #f8fafc;
  overflow: hidden;
}
.imart-browse-img{
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}
.imart-browse-chip{
  position: absolute;
  top: 10px;
  left: 10px;
  padding: 6px 10px;
  border-radius: 9999px;
  font-size: 12px;
  font-weight: 900;
  color: #fff;
  background: rgba(249,115,22,.95);
  box-shadow: 0 10px 18px rgba(249,115,22,.25);
}
.imart-browse-actions{
  position: absolute;
  top: 10px;
  right: 10px;
  display: flex;
  gap: 8px;
  opacity: 0;
  transform: translateY(-4px);
  transition: opacity 140ms ease, transform 140ms ease;
}
.imart-browse-card:hover .imart-browse-actions{
  opacity: 1;
  transform: translateY(0);
}
.imart-browse-action{
  width: 38px;
  height: 38px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  background: rgba(255,255,255,.92);
  border: 1px solid rgba(0,0,0,.08);
  color: #111827;
  box-shadow: 0 12px 22px rgba(0,0,0,.12);
}
.imart-browse-action:hover{
  background: rgba(255,243,238,0.95);
  color: #f97316;
  border-color: rgba(249,115,22,.25);
}
.imart-browse-name{
  font-weight: 600;
  color: #111827;
  font-size: 16px;
  line-height: 1.3;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  min-height: 38px;
}
.imart-browse-price{
  font-weight: 700;
  color: #f97316;
  font-size: 20px;
}
.imart-browse-btn{
  margin-top: 12px;
  width: 100%;
  height: 40px;
  border-radius: 12px;
  background: #f97316;
  color: #fff;
  font-weight: 600;
}
.imart-browse-btn:hover{ background: #ea580c; }

.imart-modal-backdrop{
  position: fixed;
  inset: 0;
  z-index: 80;
  background: rgba(17,24,39,.55);
  backdrop-filter: blur(6px);
  display: grid;
  place-items: center;
  padding: 18px;
}
.imart-modal{
  width: min(920px, 96vw);
  background: #fff;
  border-radius: 18px;
  box-shadow: 0 24px 60px rgba(0,0,0,.30);
  border: 1px solid rgba(255,255,255,.4);
  overflow: hidden;
  position: relative;
}
.imart-modal-close{
  position: absolute;
  top: 14px;
  right: 14px;
  width: 40px;
  height: 40px;
  border-radius: 12px;
  background: rgba(255,255,255,.9);
  border: 1px solid rgba(0,0,0,.08);
  display: grid;
  place-items: center;
  color: #111827;
  z-index: 2;
}
.imart-modal-close:hover{
  background: rgba(255,243,238,0.95);
  color: #f97316;
}
.imart-modal-grid{
  display: grid;
  grid-template-columns: 1.1fr 1fr;
}
@media (max-width: 860px){
  .imart-modal-grid{ grid-template-columns: 1fr; }
}
.imart-modal-imgwrap{
  background: #0b0b0b;
  min-height: 360px;
}
.imart-modal-img{
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.imart-modal-body{
  padding: 22px 22px 20px;
}
.imart-modal-title{
  font-size: 24px;
  font-weight: 700;
  color: #111827;
  line-height: 1.2;
}
.imart-modal-meta{
  margin-top: 10px;
  font-size: 14px;
  color: #6b7280;
  font-weight: 400;
}
.imart-modal-price{
  margin-top: 12px;
  font-size: 28px;
  font-weight: 700;
  color: #f97316;
}
.imart-modal-desc{
  margin-top: 10px;
  color: #4b5563;
  line-height: 1.6;
  font-size: 14px;
  font-weight: 400;
}
.imart-modal-actions{
  margin-top: 16px;
  display: grid;
  grid-template-columns: 1fr;
  gap: 10px;
}
.imart-modal-btn-primary{
  height: 44px;
  border-radius: 14px;
  background: linear-gradient(135deg, #f97316, #ef4444);
  color: #fff;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.imart-modal-btn-primary:hover{ filter: brightness(0.98); }
.imart-modal-btn{
  height: 44px;
  border-radius: 14px;
  border: 1px solid rgba(0,0,0,.10);
  background: rgba(249,115,22,.06);
  color: #111827;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.imart-modal-btn:hover{
  background: rgba(249,115,22,.10);
  border-color: rgba(249,115,22,.25);
  color: #f97316;
}
.imart-modal-note{
  margin-top: 14px;
  padding: 10px 12px;
  border-radius: 14px;
  background: rgba(249,115,22,.08);
  border: 1px solid rgba(249,115,22,.16);
  color: #7c2d12;
  font-size: 12px;
  display: flex;
  align-items: center;
}

.imart-drawer-backdrop{
  position: fixed;
  inset: 0;
  z-index: 90;
  background: rgba(17,24,39,.45);
  backdrop-filter: blur(6px);
}
.imart-drawer{
  position: absolute;
  top: 0;
  right: 0;
  height: 100%;
  width: min(420px, 92vw);
  background: #fff;
  box-shadow: -20px 0 60px rgba(0,0,0,.25);
  display: flex;
  flex-direction: column;
}
.imart-drawer-header{
  padding: 16px 16px 14px;
  border-bottom: 1px solid rgba(0,0,0,.06);
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.imart-drawer-close{
  width: 40px;
  height: 40px;
  border-radius: 12px;
  border: 1px solid rgba(0,0,0,.08);
  background: rgba(255,255,255,.9);
  display: grid;
  place-items: center;
}
.imart-drawer-close:hover{
  background: rgba(255,243,238,0.95);
  color: #f97316;
}
.imart-drawer-body{
  padding: 14px 16px;
  overflow: auto;
  flex: 1;
}
.imart-drawer-footer{
  padding: 14px 16px 16px;
  border-top: 1px solid rgba(0,0,0,.06);
  background: rgba(249,115,22,.04);
}
.imart-cart-row{
  display: grid;
  grid-template-columns: 62px 1fr auto;
  gap: 12px;
  padding: 10px;
  border: 1px solid rgba(0,0,0,.06);
  border-radius: 14px;
  background: #fff;
}
.imart-cart-img{
  width: 62px;
  height: 62px;
  border-radius: 12px;
  object-fit: cover;
  background: #f3f4f6;
}
.imart-cart-name{
  font-weight: 900;
  color: #111827;
  font-size: 14px;
  line-height: 1.2;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.imart-cart-meta{
  margin-top: 6px;
  display: flex;
  gap: 8px;
  font-size: 12px;
  color: #6b7280;
  align-items: center;
}
.imart-cart-total{
  font-weight: 900;
  color: #f97316;
  align-self: center;
}
.imart-drawer-btn{
  height: 44px;
  border-radius: 14px;
  background: linear-gradient(135deg, #f97316, #ef4444);
  color: #fff;
  font-weight: 900;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.imart-drawer-btn-secondary{
  height: 44px;
  border-radius: 14px;
  background: rgba(255,255,255,.9);
  border: 1px solid rgba(0,0,0,.10);
  color: #111827;
  font-weight: 900;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.imart-drawer-btn-secondary:hover{
  background: rgba(255,243,238,0.95);
  color: #f97316;
  border-color: rgba(249,115,22,.25);
}
.imart-drawer-empty{
  height: 100%;
  display: grid;
  place-items: center;
  text-align: center;
  padding: 22px 12px;
}
.imart-empty-icon{
  width: 58px;
  height: 58px;
  border-radius: 18px;
  display: grid;
  place-items: center;
  background: rgba(249,115,22,.10);
  border: 1px solid rgba(249,115,22,.16);
  color: #f97316;
  font-size: 22px;
  margin: 0 auto 10px;
}
.imart-drawer-cta{
  margin-top: 12px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 40px;
  padding: 0 14px;
  border-radius: 12px;
  background: #f97316;
  color: #fff;
  font-weight: 900;
}
.imart-drawer-cta:hover{ background: #ea580c; }

.imart-container{
  max-width: 1400px;
  width: 100%;
  margin: 0 auto;
  padding: 0 24px;
}
/* Section shell for nicer spacing on colored backgrounds */
.imart-section-shell{
  background: rgba(255,255,255,.85);
  backdrop-filter: blur(10px);
  border: 2px solid rgba(249,115,22,.12);
  border-radius: 24px;
  padding: 20px 20px 24px;
  box-shadow: 0 8px 32px rgba(249,115,22,.08), 0 2px 8px rgba(0,0,0,.04), 0 18px 40px rgba(0,0,0,.06);
}
@media (min-width: 768px){
  .imart-section-shell{ padding: 20px 20px 22px; }
}
@media (max-width: 640px){
  .imart-container{ padding: 0 14px; }
  .imart-bg{ padding-bottom: calc(92px + env(safe-area-inset-bottom)); } /* space for bottom nav */
}

.imart-bg{
  background: linear-gradient(180deg, #ffffff 0%, #fff8f5 5%, #ffe8d9 15%, #ffd4b8 40%, #ffc5a3 70%, #ffb6a7 100%);
  min-height: 100vh;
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
.imart-topbar-link{ 
  transition: color 180ms ease;
}
.imart-topbar-link:hover{
  color: #f97316;
}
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
  position: sticky;
  top: 0;
  z-index: 50;
  background: linear-gradient(90deg, #ffb07a 0%, #ff7a62 38%, #ff6a5f 62%, #ff5c57 100%);
  border-bottom: 1px solid rgba(0,0,0,.08);
}
.imart-header-inner{
  gap: 14px;
  align-items: center;
  padding: 8px 0;
  /* Ensure inner doesn't expand beyond header */
  position: relative;
}
@media (min-width: 768px){
  .imart-header-inner{
    display: grid;
    grid-template-columns: auto 1fr auto;
  }
}
.imart-header-mobile{
  display: none; /* never show on desktop */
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
    /* near full-width search on mobile (>= ~90vw in practice, respecting container padding) */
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
.imart-mobile-catitem-wrapper{
  border-bottom: 1px solid rgba(0,0,0,.05);
}
.imart-mobile-catitem-wrapper:last-child{
  border-bottom: none;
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
.imart-mobile-subcat-list{
  padding-left: 20px;
  padding-bottom: 8px;
  background: rgba(249,115,22,.02);
}
.imart-mobile-subcat-item{
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 10px;
  border-radius: 8px;
  font-weight: 500;
  font-size: 13px;
  color: #6b7280;
}
.imart-mobile-subcat-item:hover{
  background: rgba(255,243,238,0.95);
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
  filter: drop-shadow(0 2px 4px rgba(0,0,0,.1));
  transition: transform 0.2s ease;
}
.imart-logo:hover .imart-logo-img{
  transform: scale(1.05);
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
  transition: border-color 0.2s, box-shadow 0.2s;
}
.imart-search-input:focus{
  border-color: #f97316;
  box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.1);
  background: rgba(255,255,255,.95);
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
  transition: background-color 0.2s;
  cursor: pointer;
}
.imart-search-btn:hover{
  background: rgba(249, 115, 22, 0.1);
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
.imart-langbtn{
  display: inline-flex;
  align-items: center;
  gap: 10px;
  height: 44px;
  padding: 0 14px;
  border-radius: 12px;
  background: rgba(255,255,255,.55);
  border: 2px solid rgba(0,0,0,.85);
  font-weight: 700;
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
.imart-header-left{ 
  display:flex; 
  align-items:center; 
  gap:18px; 
  position: relative; /* For absolutely positioned dropdowns */
  z-index: 1;
}
.imart-header-right{ 
  display:flex; 
  align-items:center; 
  gap:14px; 
  justify-content:flex-end; 
  position: relative; /* For absolutely positioned dropdowns */
  z-index: 1;
}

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
  /* Ensure menu doesn't affect parent height */
  z-index: 100;
  /* Remove from document flow completely */
  pointer-events: auto;
}
.imart-megamenu{
  width: 360px; /* no extra empty right width */
  max-width: calc(100vw - 48px);
  min-width: 360px;
  position: relative;
}
/* Override overflow for megamenu to show subcategories */
.imart-menu.imart-megamenu {
  overflow: visible !important;
}
.imart-menu.imart-megamenu .imart-megamenu-inner {
  overflow: visible !important;
}
.imart-menu.imart-megamenu .imart-megamenu-left {
  overflow: visible !important;
}
.imart-megamenu-inner{
  display: grid;
  grid-template-columns: 1fr;
  max-height: none; /* fit content */
  overflow: visible; /* Allow subcategories to show outside */
  position: relative;
}
.imart-megamenu-left{
  background: #fff;
  overflow: visible; /* Allow subcategories to show outside */
  position: relative; /* For subcategory dropdown positioning */
  /* Ensure it doesn't affect parent layout - subcategory is absolutely positioned */
  height: auto;
  min-height: fit-content;
  max-height: none;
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
  transition: all 150ms ease;
  position: relative;
  z-index: 1;
}
.imart-megamenu-cat:hover,
.imart-megamenu-cat-hovered{
  background: #fff3ee;
  color: #f97316;
  z-index: 2;
}
.imart-megamenu-cat-wrapper{
  /* Remove relative positioning to prevent affecting layout */
}
.imart-megamenu-subcat{
  position: absolute;
  left: 100%;
  top: 0 !important; /* Always start from the top of the category menu */
  margin-left: 8px;
  min-width: 280px;
  max-width: 380px;
  width: max-content;
  background: #fff;
  border-radius: 16px;
  box-shadow: 0 20px 50px rgba(0,0,0,.25), 0 0 0 1px rgba(0,0,0,.08);
  border: 1px solid rgba(0,0,0,.08);
  z-index: 200 !important;
  overflow: hidden;
  animation: imart-subcat-slide-in 250ms cubic-bezier(0.16, 1, 0.3, 1);
  transform-origin: left center;
  white-space: nowrap;
  /* Ensure it doesn't affect parent layout */
  pointer-events: auto;
}
@keyframes imart-subcat-slide-in {
  from {
    opacity: 0;
    transform: translateX(-10px) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateX(0) scale(1);
  }
}
.imart-megamenu-subcat-header{
  padding: 14px 18px;
  background: linear-gradient(135deg, rgba(249,115,22,.08), rgba(239,68,68,.06));
  border-bottom: 1px solid rgba(0,0,0,.08);
  display: flex;
  align-items: center;
  font-size: 14px;
  font-weight: 700;
  color: #111827;
}
.imart-megamenu-subcat-list{
  max-height: 480px;
  overflow-y: auto;
  padding: 6px;
  scrollbar-width: thin;
  scrollbar-color: rgba(249, 115, 22, 0.3) transparent;
}
.imart-megamenu-subcat-list::-webkit-scrollbar {
  width: 6px;
}
.imart-megamenu-subcat-list::-webkit-scrollbar-track {
  background: transparent;
}
.imart-megamenu-subcat-list::-webkit-scrollbar-thumb {
  background: rgba(249, 115, 22, 0.3);
  border-radius: 3px;
}
.imart-megamenu-subcat-list::-webkit-scrollbar-thumb:hover {
  background: rgba(249, 115, 22, 0.5);
}
.imart-megamenu-subcat-item{
  display: flex;
  align-items: center;
  width: 100%;
  padding: 10px 14px;
  text-align: left;
  border-radius: 10px;
  font-weight: 500;
  font-size: 13.5px;
  color: #4b5563;
  background: transparent;
  transition: all 150ms ease;
  text-decoration: none;
  cursor: pointer;
  margin-bottom: 2px;
}
.imart-megamenu-subcat-item:hover{
  background: linear-gradient(90deg, rgba(255,243,238,0.95), rgba(255,243,238,0.85));
  color: #f97316;
  transform: translateX(6px);
  font-weight: 600;
  text-decoration: none;
}
.imart-megamenu-subcat-item i{
  transition: transform 150ms ease;
}
.imart-megamenu-subcat-item:hover i{
  transform: translateX(2px);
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
.imart-dd{ min-width: 420px; }
.imart-dd-header{
  padding: 12px 14px;
  font-weight: 800;
  color: #111827;
  border-bottom: 1px solid rgba(0,0,0,.06);
  display: flex;
  align-items: center;
}
.imart-dd-row{
  display: flex;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 14px;
  border-bottom: 1px solid rgba(0,0,0,.05);
}
.imart-dd-row:hover{ background: #fff3ee; }
.imart-dd-row--static:hover{ background: #fff; }
.imart-dd-row-left{ min-width: 0; }
.imart-dd-title{
  display: flex;
  align-items: center;
  gap: 6px;
  font-weight: 700;
  color: #111827;
}
.imart-dd-meta{
  margin-top: 4px;
  display: flex;
  align-items: center;
  color: #6b7280;
  font-size: 12px;
}
.imart-dd-right{
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  justify-content: center;
  flex-shrink: 0;
}
.imart-dd-price{
  font-weight: 800;
  color: #f97316;
}
.imart-dd-morehint{
  font-size: 12px;
  color: #9ca3af;
  margin-top: 2px;
}
.imart-dd-footer{
  padding: 12px 14px;
  display: flex;
  justify-content: flex-end;
  background: rgba(249,115,22,.06);
}
.imart-dd-btn{
  display: inline-flex;
  align-items: center;
  height: 36px;
  padding: 0 14px;
  border-radius: 10px;
  font-weight: 800;
  color: #fff;
  background: #f97316;
}
.imart-dd-btn:hover{ background: #ea580c; }
.imart-dot-online{
  width: 8px;
  height: 8px;
  border-radius: 9999px;
  background: #22c55e;
  margin-left: 8px;
  box-shadow: 0 0 0 3px rgba(34,197,94,.15);
}
@media (max-width: 1024px){
  .imart-dd{ min-width: 360px; }
}
.imart-menu-item{
  width: 100%;
  text-align: left;
  padding: 10px 14px;
  font-weight: 600;
  background: #fff;
}
.imart-menu-item:hover{ background: #fff3ee; }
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
.imart-menu-header{
  padding: 12px 14px;
  border-bottom: 1px solid rgba(0,0,0,.06);
}
.imart-menu-divider{ height: 1px; background: rgba(0,0,0,.06); margin: 6px 0; }

/* Jobs dropdown + Jobs section */
.imart-joblogo{
  width: 34px;
  height: 34px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  background: linear-gradient(135deg, rgba(249,115,22,.22), rgba(239,68,68,.18));
  border: 1px solid rgba(0,0,0,.06);
  color: rgba(17,24,39,.92);
  font-weight: 900;
  font-size: 12px;
  flex: 0 0 auto;
}
.imart-joblogo-lg{
  width: 44px;
  height: 44px;
  border-radius: 14px;
  font-size: 13px;
}
.imart-jobs-dd{
  min-width: 520px;
}
.imart-jobs-dd-row{
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  border-bottom: 1px solid rgba(0,0,0,.05);
  transition: background 140ms ease;
}
.imart-jobs-dd-row:hover{
  background: #fff3ee;
}
.imart-jobs-dd-title{
  font-weight: 900;
  color: #111827;
  font-size: 14px;
  line-height: 1.2;
}
.imart-jobs-dd-meta{
  margin-top: 3px;
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  color: #6b7280;
  font-weight: 600;
}
.imart-jobs-dd-right{
  margin-left: auto;
  text-align: right;
}
.imart-jobs-dd-pay{
  font-weight: 900;
  color: #f97316;
  font-size: 13px;
  line-height: 1.1;
}
.imart-jobs-dd-apply{
  margin-top: 4px;
  font-size: 12px;
  font-weight: 900;
  color: #111827;
  opacity: .75;
}
@media (max-width: 860px){
  .imart-jobs-dd{ min-width: 0; width: calc(100vw - 48px); }
}

.imart-jobcard{
  background: rgba(255,255,255,.88);
  border: 1px solid rgba(0,0,0,.06);
  border-radius: 16px;
  padding: 14px 14px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  box-shadow: 0 12px 28px rgba(0,0,0,.10);
  transition: transform 160ms ease, box-shadow 160ms ease;
}
.imart-jobcard:hover{
  transform: translateY(-2px);
  box-shadow: 0 18px 44px rgba(0,0,0,.14);
}
.imart-jobcard-left{
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}
.imart-jobcard-title{
  font-weight: 900;
  color: #111827;
  font-size: 15px;
  line-height: 1.2;
}
.imart-jobcard-company{
  font-size: 13px;
  color: #6b7280;
  font-weight: 700;
  margin-top: 2px;
}
.imart-jobcard-meta{
  margin-top: 8px;
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 12px;
  color: #6b7280;
  font-weight: 700;
}
.imart-jobtag{
  display: inline-flex;
  align-items: center;
  height: 22px;
  padding: 0 8px;
  border-radius: 9999px;
  background: rgba(249,115,22,.12);
  color: rgba(249,115,22,.95);
  border: 1px solid rgba(249,115,22,.18);
  font-weight: 900;
  font-size: 12px;
}
.imart-jobcard-right{
  text-align: right;
  flex: 0 0 auto;
}
.imart-jobcard-pay{
  font-weight: 900;
  color: #f97316;
  font-size: 16px;
  line-height: 1;
}
.imart-jobcard-cta{
  margin-top: 8px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 34px;
  padding: 0 12px;
  border-radius: 12px;
  background: linear-gradient(135deg, #f97316, #ef4444);
  color: #fff;
  font-weight: 900;
  font-size: 12px;
}
.imart-menu-empty{ padding: 12px 14px; color: #6b7280; font-size: 14px; }

.imart-hero{
  padding: 28px 0 14px;
}
.imart-hero-grid{
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 18px;
}
@media (max-width: 1024px){
  .imart-hero-grid{ grid-template-columns: 1fr; }
}
.imart-hero-main{
  border-radius: 14px;
  background: rgba(141, 96, 74, .82);
  box-shadow: 0 18px 40px rgba(0,0,0,.18);
  overflow: hidden;
  min-height: 420px;
  position: relative;
  background-size: cover;
  background-position: center;
}
@media (max-width: 640px){
  .imart-hero-main{ 
    min-height: 220px; /* Increased to ensure button fits */
    height: 220px; /* Fixed height */
    overflow: hidden; /* Prevent overflow */
  }
  .imart-hero-main-inner{ 
    padding: 10px 12px 50px 12px !important; /* Extra bottom padding (50px) to account for dots + button */
    align-content: flex-start !important; /* Align content to top */
    align-items: flex-start !important;
    justify-content: flex-start !important;
  }
  .imart-hero-main-inner.imart-hero-text-left,
  .imart-hero-main-inner.imart-hero-text-right,
  .imart-hero-main-inner.imart-hero-text-center{
    padding-left: 12px !important;
    padding-right: 12px !important;
    padding-top: 10px !important;
    padding-bottom: 50px !important; /* Space for button and dots */
    place-items: flex-start !important;
    align-content: flex-start !important;
  }
  .imart-hero-title{ 
    font-size: 13px !important; /* Enforced smaller size */
    line-height: 1.2 !important; 
    font-weight: 800;
    margin-bottom: 4px !important;
    max-width: 100% !important;
    word-wrap: break-word;
    overflow-wrap: break-word;
  }
  .imart-hero-discount{ 
    font-size: 11px !important; 
    line-height: 1.1 !important; 
    margin-top: 4px !important;
  }
  .imart-hero-discount-em{ 
    margin-left: 3px; 
    font-size: 11px !important;
  }
  .imart-hero-subtitle{ 
    display: none !important; /* Hidden on mobile */
    height: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
  }
  .imart-hero-btn{ 
    height: 24px !important; 
    padding: 0 10px !important; 
    font-size: 9px !important; 
    margin-top: 6px !important; 
    font-weight: 700;
    min-height: 24px;
    max-height: 24px;
    line-height: 1;
    white-space: nowrap;
  }
  .imart-hero-main-content{ 
    max-width: 100% !important; 
    width: 100% !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 0 !important;
    align-items: center !important;
  }
  .imart-hero-main-content.imart-hero-content-left,
  .imart-hero-main-content.imart-hero-content-right,
  .imart-hero-main-content.imart-hero-content-center{
    max-width: 100% !important;
    margin-left: 0 !important;
    margin-right: 0 !important;
    text-align: center !important; /* Center all text on mobile */
    align-items: center !important;
  }
  /* Ensure dots don't overlap content */
  .imart-hero-dots{
    bottom: 8px !important;
    padding: 4px 10px !important;
    gap: 6px !important;
  }
}
.imart-hero-slide{
  position: absolute;
  inset: 0;
  opacity: 0;
  transition: opacity 600ms cubic-bezier(0.4, 0, 0.2, 1), transform 1000ms cubic-bezier(0.22, 1, 0.36, 1);
  background-size: cover;
  background-position: center;
  transform: scale(1.05);
  z-index: 1;
}
.imart-hero-slide-active{
  opacity: 1;
  transform: scale(1);
  z-index: 2;
}
/* Ensure content in active slide is visible - override all animation states */
.imart-hero-slide-active .imart-hero-title,
.imart-hero-slide-active .imart-hero-discount,
.imart-hero-slide-active .imart-hero-subtitle,
.imart-hero-slide-active .imart-hero-btn,
.imart-hero-slide-active .imart-hero-title.imart-hero-animate-slide-left,
.imart-hero-slide-active .imart-hero-title.imart-hero-animate-slide-right,
.imart-hero-slide-active .imart-hero-title.imart-hero-animate-slide-top,
.imart-hero-slide-active .imart-hero-title.imart-hero-animate-slide-bottom,
.imart-hero-slide-active .imart-hero-title.imart-hero-animate-fade-in,
.imart-hero-slide-active .imart-hero-discount.imart-hero-animate-slide-left,
.imart-hero-slide-active .imart-hero-discount.imart-hero-animate-slide-right,
.imart-hero-slide-active .imart-hero-discount.imart-hero-animate-slide-top,
.imart-hero-slide-active .imart-hero-discount.imart-hero-animate-slide-bottom,
.imart-hero-slide-active .imart-hero-discount.imart-hero-animate-fade-in,
.imart-hero-slide-active .imart-hero-subtitle.imart-hero-animate-slide-left,
.imart-hero-slide-active .imart-hero-subtitle.imart-hero-animate-slide-right,
.imart-hero-slide-active .imart-hero-subtitle.imart-hero-animate-slide-top,
.imart-hero-slide-active .imart-hero-subtitle.imart-hero-animate-slide-bottom,
.imart-hero-slide-active .imart-hero-subtitle.imart-hero-animate-fade-in,
.imart-hero-slide-active .imart-hero-btn.imart-hero-animate-slide-left,
.imart-hero-slide-active .imart-hero-btn.imart-hero-animate-slide-right,
.imart-hero-slide-active .imart-hero-btn.imart-hero-animate-slide-top,
.imart-hero-slide-active .imart-hero-btn.imart-hero-animate-slide-bottom,
.imart-hero-slide-active .imart-hero-btn.imart-hero-animate-fade-in{
  opacity: 1 !important;
  visibility: visible !important;
  transform: translate(0, 0) scale(1) !important;
}
/* Customizer banners - no transform interference, ensure proper rendering */
.imart-hero-slide-customizer{
  transform: none !important;
  background-size: unset !important;
  background-position: unset !important;
  background-image: none !important;
  overflow: visible !important;
}

.imart-hero-slide-customizer.imart-hero-slide-active{
  transform: none !important;
  opacity: 1 !important;
  z-index: 2 !important;
}

/* Customizer banner: scale wrapper fills slide, design frame at slot dimensions, scaled to fit */
.imart-hero-customizer-scale-wrapper {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  z-index: 10;
}
.imart-hero-customizer-design-frame {
  flex-shrink: 0;
  transform-origin: center center;
  position: relative;
}
.imart-hero-customizer-renderer {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  min-width: 100%;
  min-height: 100%;
}

/* Prevent parent slide styles from interfering with customizer content */
.imart-hero-slide-customizer {
  background-image: none !important;
}

/* Ensure customizer banner content is always visible */
.imart-hero-slide-customizer .customizer-banner-container {
  visibility: visible !important;
  opacity: 1 !important;
  display: block !important;
}

.imart-hero-slide-customizer .customizer-text-element,
.imart-hero-slide-customizer .customizer-button-wrapper {
  visibility: visible !important;
  opacity: 1 !important;
  display: block !important;
}

.imart-hero-slide-customizer .customizer-text-content {
  visibility: visible !important;
  opacity: 1 !important;
  display: inline-block !important;
}
.imart-hero-slide-overlay{
  position: absolute;
  inset: 0;
  background: linear-gradient(135deg, rgba(0,0,0,0.4) 0%, rgba(0,0,0,0.2) 50%, rgba(0,0,0,0.3) 100%);
  z-index: 1;
}
.imart-hero-main-inner{
  position: relative;
  z-index: 2;
}
.imart-hero-main-content{
  position: relative;
  z-index: 3;
}
.imart-hero-nav{
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  z-index: 10;
  width: 48px;
  height: 48px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.95);
  border: none;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
  color: #1f2937;
}
.imart-hero-nav:hover{
  background: rgba(255, 255, 255, 1);
  transform: translateY(-50%) scale(1.1);
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.25);
}
.imart-hero-nav:active{
  transform: translateY(-50%) scale(0.95);
}
.imart-hero-nav-prev{
  left: 20px;
}
.imart-hero-nav-next{
  right: 20px;
}
.imart-hero-nav svg{
  width: 24px;
  height: 24px;
  stroke-width: 2.5;
}
@media (max-width: 768px){
  .imart-hero-nav{
    width: 40px;
    height: 40px;
  }
  .imart-hero-nav svg{
    width: 20px;
    height: 20px;
  }
  .imart-hero-nav-prev{
    left: 12px;
  }
  .imart-hero-nav-next{
    right: 12px;
  }
}
.imart-hero-dots{
  position: absolute;
  left: 50%;
  bottom: 20px;
  transform: translateX(-50%);
  display: flex;
  gap: 10px;
  z-index: 10;
  padding: 8px 16px;
  background: rgba(0, 0, 0, 0.3);
  backdrop-filter: blur(8px);
  border-radius: 9999px;
}
.imart-hero-dot{
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: rgba(255,255,255,.6);
  border: 2px solid rgba(255,255,255,.8);
  cursor: pointer;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  padding: 0;
}
.imart-hero-dot:hover{
  background: rgba(255,255,255,.9);
  transform: scale(1.2);
}
.imart-hero-dot-active{
  background: rgba(249,115,22,1);
  border-color: rgba(249,115,22,1);
  width: 24px;
  border-radius: 9999px;
  transform: scale(1);
}
.imart-hero-main-inner{
  position: absolute;
  inset: 0;
  display: grid;
  place-items: center;
  padding: 28px;
  z-index: 2;
}
/* Left-aligned text positioning */
.imart-hero-main-inner.imart-hero-text-left{
  place-items: start;
  align-content: center;
  padding-left: 48px;
}
@media (max-width: 768px){
  .imart-hero-main-inner.imart-hero-text-left{
    padding-left: 16px;
    padding-right: 16px;
  }
  .imart-hero-main-inner.imart-hero-text-right{
    padding-right: 16px;
    padding-left: 16px;
  }
  .imart-hero-main-inner.imart-hero-text-center{
    padding-left: 16px;
    padding-right: 16px;
  }
}
/* Right-aligned text positioning */
.imart-hero-main-inner.imart-hero-text-right{
  place-items: end;
  align-content: center;
  padding-right: 48px;
}
/* Center-aligned text positioning (default) */
.imart-hero-main-inner.imart-hero-text-center{
  place-items: center;
}
.imart-hero-main-content{
  text-align: center;
  color: #fff;
  max-width: 520px;
  text-shadow: 0 10px 22px rgba(0,0,0,.28);
}
/* Left-aligned content */
.imart-hero-main-content.imart-hero-content-left{
  text-align: left;
  max-width: 480px;
  margin-right: auto;
}
/* Right-aligned content */
.imart-hero-main-content.imart-hero-content-right{
  text-align: right;
  max-width: 480px;
  margin-left: auto;
}
/* Center-aligned content (default) */
.imart-hero-main-content.imart-hero-content-center{
  text-align: center;
  margin: 0 auto;
}
/* Mobile adjustments for all text positions */
@media (max-width: 640px){
  .imart-hero-main-content.imart-hero-content-left,
  .imart-hero-main-content.imart-hero-content-right,
  .imart-hero-main-content.imart-hero-content-center{
    text-align: center; /* Center all text on mobile for better fit */
    max-width: 100%;
    margin-left: 0;
    margin-right: 0;
  }
}
.imart-hero-title{
  font-size: 66px;
  line-height: 1;
  font-weight: 900;
  letter-spacing: -0.02em;
  opacity: 0;
  transform: translateY(20px);
  transition: opacity 900ms cubic-bezier(0.34, 1.56, 0.64, 1) 200ms, transform 900ms cubic-bezier(0.34, 1.56, 0.64, 1) 200ms;
}
.imart-hero-discount{
  font-size: 52px;
  line-height: 1.05;
  font-weight: 900;
  margin-top: 6px;
  opacity: 0;
  transform: translateY(20px);
  transition: opacity 900ms cubic-bezier(0.34, 1.56, 0.64, 1) 300ms, transform 900ms cubic-bezier(0.34, 1.56, 0.64, 1) 300ms;
}
.imart-hero-discount-em{
  color: #ff7a1a;
  margin-left: 14px;
  text-shadow: 0 10px 22px rgba(0,0,0,.28);
}
.imart-hero-subtitle{
  font-size: 20px;
  opacity: 0;
  margin-top: 14px;
  transform: translateY(20px);
  transition: opacity 900ms cubic-bezier(0.34, 1.56, 0.64, 1) 400ms, transform 900ms cubic-bezier(0.34, 1.56, 0.64, 1) 400ms;
}
.imart-hero-btn{
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 52px;
  padding: 0 28px;
  border-radius: 9999px;
  font-weight: 800;
  font-size: 18px;
  margin-top: 18px;
  box-shadow: 0 10px 18px rgba(0,0,0,.22);
  opacity: 0;
  transform: translateY(20px);
  transition: opacity 900ms cubic-bezier(0.34, 1.56, 0.64, 1) 500ms, transform 900ms cubic-bezier(0.34, 1.56, 0.64, 1) 500ms;
  cursor: pointer;
}
.imart-hero-btn:hover{
  transform: translateY(-2px) scale(1.02) !important;
  box-shadow: 0 12px 24px rgba(0,0,0,.3);
}

/* Animation base states - reset transforms based on animation type */
.imart-hero-title.imart-hero-animate-slide-left,
.imart-hero-discount.imart-hero-animate-slide-left,
.imart-hero-subtitle.imart-hero-animate-slide-left,
.imart-hero-btn.imart-hero-animate-slide-left{
  opacity: 0 !important;
  transform: translateX(-100px) !important;
}
.imart-hero-title.imart-hero-animate-slide-right,
.imart-hero-discount.imart-hero-animate-slide-right,
.imart-hero-subtitle.imart-hero-animate-slide-right,
.imart-hero-btn.imart-hero-animate-slide-right{
  opacity: 0 !important;
  transform: translateX(100px) !important;
}
.imart-hero-title.imart-hero-animate-slide-top,
.imart-hero-discount.imart-hero-animate-slide-top,
.imart-hero-subtitle.imart-hero-animate-slide-top,
.imart-hero-btn.imart-hero-animate-slide-top{
  opacity: 0 !important;
  transform: translateY(-80px) !important;
}
.imart-hero-title.imart-hero-animate-slide-bottom,
.imart-hero-discount.imart-hero-animate-slide-bottom,
.imart-hero-subtitle.imart-hero-animate-slide-bottom,
.imart-hero-btn.imart-hero-animate-slide-bottom{
  opacity: 0 !important;
  transform: translateY(80px) !important;
}
.imart-hero-title.imart-hero-animate-fade-in,
.imart-hero-discount.imart-hero-animate-fade-in,
.imart-hero-subtitle.imart-hero-animate-fade-in,
.imart-hero-btn.imart-hero-animate-fade-in{
  opacity: 0 !important;
  transform: scale(0.9) !important;
}

/* Active state - when slide is active, animate to final position */
/* Make this more specific to override animation classes */
.imart-hero-title.imart-hero-animate,
.imart-hero-discount.imart-hero-animate,
.imart-hero-subtitle.imart-hero-animate,
.imart-hero-btn.imart-hero-animate,
.imart-hero-title.imart-hero-animate-slide-left.imart-hero-animate,
.imart-hero-title.imart-hero-animate-slide-right.imart-hero-animate,
.imart-hero-title.imart-hero-animate-slide-top.imart-hero-animate,
.imart-hero-title.imart-hero-animate-slide-bottom.imart-hero-animate,
.imart-hero-title.imart-hero-animate-fade-in.imart-hero-animate,
.imart-hero-discount.imart-hero-animate-slide-left.imart-hero-animate,
.imart-hero-discount.imart-hero-animate-slide-right.imart-hero-animate,
.imart-hero-discount.imart-hero-animate-slide-top.imart-hero-animate,
.imart-hero-discount.imart-hero-animate-slide-bottom.imart-hero-animate,
.imart-hero-discount.imart-hero-animate-fade-in.imart-hero-animate,
.imart-hero-subtitle.imart-hero-animate-slide-left.imart-hero-animate,
.imart-hero-subtitle.imart-hero-animate-slide-right.imart-hero-animate,
.imart-hero-subtitle.imart-hero-animate-slide-top.imart-hero-animate,
.imart-hero-subtitle.imart-hero-animate-slide-bottom.imart-hero-animate,
.imart-hero-subtitle.imart-hero-animate-fade-in.imart-hero-animate,
.imart-hero-btn.imart-hero-animate-slide-left.imart-hero-animate,
.imart-hero-btn.imart-hero-animate-slide-right.imart-hero-animate,
.imart-hero-btn.imart-hero-animate-slide-top.imart-hero-animate,
.imart-hero-btn.imart-hero-animate-slide-bottom.imart-hero-animate,
.imart-hero-btn.imart-hero-animate-fade-in.imart-hero-animate{
  opacity: 1 !important;
  transform: translate(0, 0) scale(1) !important;
}
.imart-hero-side{
  display: none; /* Hidden on mobile by default */
}
@media (min-width: 768px){
  .imart-hero-side{
    display: grid;
    grid-template-rows: 1fr 1fr;
    gap: 18px;
  }
}
.imart-hero-sidecard{
  border-radius: 14px;
  background: rgba(141, 96, 74, .78);
  box-shadow: 0 18px 40px rgba(0,0,0,.18);
  overflow: hidden;
  min-height: 200px;
  position: relative;
  background-size: cover;
  background-position: center;
}
.imart-hero-sidecard::before{
  content: "";
  position: absolute;
  inset: 0;
  pointer-events: none;
  /* very light overlay using site concept (orange -> red) */
  background: linear-gradient(135deg, rgba(249, 115, 22, 0.18), rgba(239, 68, 68, 0.10));
}
.imart-hero-sidecard-customizer{
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  z-index: 1;
}
.imart-hero-sidecard-inner{
  position: absolute;
  inset: 0;
  padding: 26px;
  color: #fff;
  text-shadow: 0 10px 22px rgba(0,0,0,.28);
  z-index: 1;
}
.imart-hero-sidecard-placeholder{
  display: flex;
  align-items: center;
  justify-content: center;
}
.imart-side-title{
  font-size: 32px;
  font-weight: 900;
}
.imart-side-desc{
  margin-top: 6px;
  font-size: 16px;
  opacity: .95;
}
.imart-side-btn{
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 44px;
  padding: 0 22px;
  border-radius: 10px;
  background: rgba(255,255,255,.92);
  margin-top: 16px;
  font-weight: 800;
  border: 1px solid rgba(255,255,255,.25);
  color: #ff6a3d;
}

.imart-flash-icon{
  width: 48px;
  height: 48px;
  border-radius: 12px;
  background: rgba(255,255,255,.6);
  display: grid;
  place-items: center;
  color: #ff6a3d;
  border: 1px solid rgba(0,0,0,.08);
}
.imart-viewall{
  font-weight: 800;
  color: #f97316;
  transition: all 200ms ease;
  display: inline-flex;
  align-items: center;
  gap: 4px;
}
.imart-viewall:hover{
  color: #ea580c;
  transform: translateX(4px);
  text-decoration: underline;
  text-underline-offset: 3px;
}

.imart-flash-card{
  position: relative;
  background: #fff;
  border-radius: 14px;
  box-shadow: 0 10px 22px rgba(0,0,0,.12);
  overflow: hidden;
}
.imart-sale-pill{
  position: absolute;
  top: 12px;
  left: 12px;
  z-index: 2;
  background: #dc2626;
  color: #fff;
  border-radius: 9999px;
  padding: 6px 12px;
  font-weight: 900;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
}
.imart-flash-imgwrap{
  height: 170px;
  background: #fff;
  display: grid;
  place-items: center;
}
.imart-img{
  width: 100%;
  height: 100%;
  object-fit: contain;
}
.imart-flash-body{ padding: 14px 14px 16px; }
.imart-flash-name{ font-weight: 900; font-size: 20px; margin-top: 4px; }
.imart-price{ font-weight: 900; font-size: 34px; color: #dc2626; line-height: 1; }
.imart-oldprice{ color: #6b7280; text-decoration: line-through; font-size: 14px; padding-bottom: 6px; }
.imart-progress{
  height: 8px;
  width: 100%;
  background: #fecaca;
  border-radius: 9999px;
  overflow: hidden;
}
.imart-progress-bar{
  height: 100%;
  background: linear-gradient(90deg, #f97316 0%, #ff7a1a 100%);
  border-radius: 9999px;
}
.imart-ends{ color: #dc2626; font-weight: 900; }
.imart-shopbtn{
  margin-top: 14px;
  width: 100%;
  height: 46px;
  border-radius: 10px;
  background: #f97316;
  color: #fff;
  font-weight: 900;
  box-shadow: 0 10px 18px rgba(249,115,22,.25);
}

.imart-top-card{
  background: #fff;
  border-radius: 14px;
  box-shadow: 0 10px 22px rgba(0,0,0,.12);
  overflow: hidden;
}
.imart-top-imgwrap{
  height: 210px;
  background: #fff;
  display: grid;
  place-items: center;
}
.imart-top-body{ padding: 14px 14px 16px; }
.imart-top-name{
  font-weight: 800;
  font-size: 18px;
  line-height: 1.2;
  margin-top: 4px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.imart-rating{ margin-top: 12px; display:flex; align-items:center; gap:4px; }
.imart-top-price{ margin-top: 12px; font-weight: 900; font-size: 34px; color: #f97316; line-height: 1; }
.imart-addbtn{
  margin-top: 14px;
  width: 100%;
  height: 46px;
  border-radius: 10px;
  background: #f97316;
  color: #fff;
  font-weight: 900;
}

/* New Top Products cards */
.imart-top2-card{
  background: linear-gradient(to bottom, rgba(255,255,255,1) 0%, rgba(255,247,237,.6) 100%);
  border: 2px solid rgba(249,115,22,.2);
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 12px 32px rgba(249,115,22,.15), 0 4px 12px rgba(0,0,0,.08);
  transition: all 300ms cubic-bezier(0.4, 0, 0.2, 1);
  position: relative;
}
.imart-top2-card::after {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(90deg, #f97316, #ea580c, #dc2626, #ea580c, #f97316);
  background-size: 200% 100%;
  animation: shimmer 3s ease infinite;
  opacity: 0;
  transition: opacity 300ms;
}
.imart-top2-card:hover::after {
  opacity: 1;
}
@keyframes shimmer {
  0%, 100% { background-position: 0% 50%; }
  50% { background-position: 100% 50%; }
}
.imart-top2-card:hover{
  transform: translateY(-8px) scale(1.02);
  box-shadow: 0 24px 56px rgba(249,115,22,.25), 0 8px 20px rgba(0,0,0,.12);
  border-color: rgba(249,115,22,.4);
}
.imart-top2-imgwrap{
  position: relative;
  width: 100%;
  aspect-ratio: 1;
  background: #fff;
  overflow: hidden;
}
.imart-top2-img{
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}
.imart-top2-actions{
  position: absolute;
  top: 10px;
  right: 10px;
  display: flex;
  gap: 8px;
  opacity: 0;
  transform: translateY(-4px);
  transition: opacity 140ms ease, transform 140ms ease;
}
.imart-top2-card:hover .imart-top2-actions{
  opacity: 1;
  transform: translateY(0);
}
.imart-top2-action{
  width: 36px;
  height: 36px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  background: rgba(255,255,255,.94);
  border: 1px solid rgba(0,0,0,.08);
  box-shadow: 0 14px 24px rgba(0,0,0,.12);
}
.imart-top2-action:hover{
  background: rgba(255,243,238,0.96);
  color: #f97316;
  border-color: rgba(249,115,22,.25);
}
.imart-top2-body{ padding: 10px 12px 12px; }
.imart-top2-card{
  border-color: rgba(0,0,0,.05);
}
.imart-top2-imgwrap{
  background: linear-gradient(180deg, rgba(255,255,255,1) 0%, rgba(255,247,237,.95) 100%);
}
.imart-top2-name{
  font-weight: 600;
  color: #111827;
  font-size: 14px;
  line-height: 1.3;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  min-height: 36px;
}
.imart-top2-meta{
  margin-top: 6px;
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  color: #6b7280;
  font-weight: 400;
}
.imart-top2-bottom{
  margin-top: 10px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}
.imart-top2-price{
  font-weight: 700;
  color: #f97316;
  font-size: 18px;
  line-height: 1;
}
.imart-top2-btn{
  height: 34px;
  padding: 0 12px;
  border-radius: 12px;
  background: linear-gradient(135deg, #f97316, #ef4444);
  color: #fff;
  font-weight: 600;
  font-size: 12px;
}
.imart-top2-btn:hover{ filter: brightness(0.98); }

/* Mobile bottom nav */
.imart-bottomnav{
  display: none; /* never show on desktop */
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
.imart-bottomnav-item-active{
  color: #ea580c;
}
.imart-bottomnav-item-active i{
  color: #ea580c;
}
.imart-bottomnav-item:hover{
  color: #ea580c;
}
.imart-bottomnav-item:hover i{
  color: #ea580c;
  transform: scale(1.05);
}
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
.imart-sidebar-divider{
  width: 32px;
  height: 1px;
  background: linear-gradient(90deg, rgba(249,115,22,.15), rgba(239,68,68,.15));
  margin: 4px 0;
}
.imart-sidebar-badge{
  position: absolute;
  top: -4px;
  right: -4px;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  border-radius: 9999px;
  background: linear-gradient(135deg, #f97316, #ef4444);
  color: #fff;
  font-size: 11px;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 2px solid #fff;
  box-shadow: 0 2px 8px rgba(0,0,0,.15);
}
.imart-sidebar-flyout{
  position: absolute;
  left: calc(100% + 8px);
  top: 0;
  width: 320px;
  max-width: min(320px, calc(100vw - 100px));
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 18px 40px rgba(0,0,0,.18);
  border: 1px solid rgba(0,0,0,.08);
  z-index: 200;
  overflow: hidden;
}
.imart-sidebar-flyout--wide{
  width: 280px;
  max-width: min(280px, calc(100vw - 100px));
}
.imart-sidebar-flyout-header{
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px 14px;
  border-bottom: 1px solid rgba(0,0,0,.08);
  background: rgba(255,255,255,.95);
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

/* Beautiful Custom Scrollbar Styling */
:global(body) {
  scrollbar-width: thin;
  scrollbar-color: rgba(249, 115, 22, 0.7) rgba(249, 115, 22, 0.1);
}

:global(body::-webkit-scrollbar) {
  width: 12px;
  height: 12px;
}

:global(body::-webkit-scrollbar-track) {
  background: linear-gradient(180deg, rgba(249, 115, 22, 0.05) 0%, rgba(239, 68, 68, 0.05) 100%);
  border-radius: 12px;
  border: 1px solid rgba(249, 115, 22, 0.08);
  box-shadow: inset 0 0 6px rgba(0, 0, 0, 0.03);
}

:global(body::-webkit-scrollbar-thumb) {
  background: linear-gradient(180deg, 
    rgba(249, 115, 22, 0.9) 0%, 
    rgba(249, 115, 22, 0.8) 50%,
    rgba(239, 68, 68, 0.9) 100%);
  border-radius: 12px;
  border: 2px solid rgba(255, 255, 255, 0.2);
  box-shadow: 
    0 2px 4px rgba(249, 115, 22, 0.3),
    inset 0 1px 0 rgba(255, 255, 255, 0.3),
    inset 0 -1px 0 rgba(0, 0, 0, 0.1);
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  position: relative;
}

:global(body::-webkit-scrollbar-thumb::before) {
  content: '';
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  width: 4px;
  height: 4px;
  background: rgba(255, 255, 255, 0.5);
  border-radius: 50%;
}

:global(body::-webkit-scrollbar-thumb:hover) {
  background: linear-gradient(180deg, 
    rgba(249, 115, 22, 1) 0%, 
    rgba(249, 115, 22, 0.95) 50%,
    rgba(239, 68, 68, 1) 100%);
  box-shadow: 
    0 4px 8px rgba(249, 115, 22, 0.4),
    inset 0 1px 0 rgba(255, 255, 255, 0.4),
    inset 0 -1px 0 rgba(0, 0, 0, 0.1);
  border-color: rgba(255, 255, 255, 0.3);
}

:global(body::-webkit-scrollbar-thumb:active) {
  background: linear-gradient(180deg, 
    rgba(239, 68, 68, 1) 0%, 
    rgba(249, 115, 22, 1) 50%,
    rgba(249, 115, 22, 0.95) 100%);
  box-shadow: 
    0 2px 4px rgba(249, 115, 22, 0.5),
    inset 0 2px 4px rgba(0, 0, 0, 0.2);
}

/* Browsing History Animation */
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

/* Scrollbar for scrollable containers */
:global(.imart-drawer-body),
:global(.imart-mobile-catmenu) {
  scrollbar-width: thin;
  scrollbar-color: rgba(249, 115, 22, 0.6) rgba(249, 115, 22, 0.1);
}

:global(.imart-drawer-body::-webkit-scrollbar),
:global(.imart-mobile-catmenu::-webkit-scrollbar) {
  width: 10px;
  height: 10px;
}

:global(.imart-drawer-body::-webkit-scrollbar-track),
:global(.imart-mobile-catmenu::-webkit-scrollbar-track) {
  background: linear-gradient(180deg, rgba(249, 115, 22, 0.04) 0%, rgba(239, 68, 68, 0.04) 100%);
  border-radius: 10px;
  border: 1px solid rgba(249, 115, 22, 0.06);
}

:global(.imart-drawer-body::-webkit-scrollbar-thumb),
:global(.imart-mobile-catmenu::-webkit-scrollbar-thumb) {
  background: linear-gradient(180deg, 
    rgba(249, 115, 22, 0.8) 0%, 
    rgba(239, 68, 68, 0.8) 100%);
  border-radius: 10px;
  border: 2px solid rgba(255, 255, 255, 0.15);
  box-shadow: 
    0 2px 4px rgba(249, 115, 22, 0.25),
    inset 0 1px 0 rgba(255, 255, 255, 0.2);
  transition: all 0.3s ease;
}

:global(.imart-drawer-body::-webkit-scrollbar-thumb:hover),
:global(.imart-mobile-catmenu::-webkit-scrollbar-thumb:hover) {
  background: linear-gradient(180deg, 
    rgba(249, 115, 22, 0.95) 0%, 
    rgba(239, 68, 68, 0.95) 100%);
  box-shadow: 
    0 3px 6px rgba(249, 115, 22, 0.35),
    inset 0 1px 0 rgba(255, 255, 255, 0.3);
  border-color: rgba(255, 255, 255, 0.25);
}

/* Autocomplete dropdown styling */
.imart-search .absolute{
  animation: fadeInDown 0.2s ease-out;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
  border: 1px solid rgba(0, 0, 0, 0.1);
}

.imart-search .absolute .flex {
  transition: background-color 0.15s ease;
}

.imart-search .absolute .flex:hover {
  background-color: #f9fafb;
}

.imart-search .absolute img {
  border-radius: 8px;
  object-fit: cover;
}

@keyframes fadeInDown {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
</style>


