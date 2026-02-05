<script setup>
import { ref, computed, onMounted, watch, nextTick, onBeforeUnmount } from 'vue'
import { Link, router, Head, usePage } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'
import Dialog from '@/components/ui/dialog.vue'
import DialogContent from '@/components/ui/dialog-content.vue'
import DialogHeader from '@/components/ui/dialog-header.vue'
import DialogTitle from '@/components/ui/dialog-title.vue'

const props = defineProps({
  product: { type: Object, required: true },
  relatedProducts: { type: Array, default: () => [] },
  reviews: { type: Object, default: () => ({ data: [], links: [], meta: {} }) },
  averageRating: { type: Number, default: 0 },
  totalReviews: { type: Number, default: 0 },
  ratingDistribution: { type: Object, default: () => ({ 5: 0, 4: 0, 3: 0, 2: 0, 1: 0 }) },
  vendorAverageRating: { type: Number, default: 0 },
  vendorTotalRatings: { type: Number, default: 0 },
  inCart: { type: Boolean, default: false },
  cartQuantity: { type: Number, default: 0 },
  isFavorite: { type: Boolean, default: false },
  inCompare: { type: Boolean, default: false },
  cartCount: { type: Number, default: 0 },
  favoriteCount: { type: Number, default: 0 },
  compareCount: { type: Number, default: 0 },
  favoriteIds: { type: Array, default: () => [] },
  compareIds: { type: Array, default: () => [] },
  categories: { type: Array, default: () => [] },
})

const page = usePage()
const logoSrc = computed(() => {
  const base = (import.meta?.env?.BASE_URL || '/')
  const normalized = base.endsWith('/') ? base : `${base}/`
  return `${normalized}images/logo2.png`
})

const localIsFavorite = ref(props.isFavorite)
const localInCompare = ref(props.inCompare)
const localInCart = ref(props.inCart)
const selectedImageIndex = ref(0)
const quantity = ref(1)
const selectedVariation = ref(null)
const selectedAttributes = ref({})
const sizeType = ref('standard')
const activeTab = ref('description')

// Slider functionality
const sliderContainer = ref(null)
const isSliding = ref(false)
const slideStartX = ref(0)
const slideCurrentX = ref(0)
const slideOffset = ref(0)

const cartCount = ref(props.cartCount)
const wishlistCount = ref(props.favoriteCount)
const compareCountRef = ref(props.compareCount)
const isDesktop = ref(false)
const isMobileHeaderCollapsed = ref(false)

const currentPath = computed(() => String(page?.url || '/'))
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

const isAuthenticated = computed(() => {
  return !!page.props.auth?.user || !!page.props.admin?.user
})
const cartUrl = computed(() => (isAuthenticated.value ? '/buyer/cart' : '/guest/cart'))

// Sidebar: browsing history, notifications, categories, orders modal
const browsingHistory = ref([])
const loadingHistory = ref(false)
const fetchBrowsingHistory = async () => {
  if (!isAuthenticated.value || loadingHistory.value) return
  loadingHistory.value = true
  try {
    const res = await fetch('/buyer/history/today')
    const data = await res.json()
    browsingHistory.value = data.products || []
  } catch (e) { console.error('Fetch history:', e) }
  finally { loadingHistory.value = false }
}
const getMinPrice = (p) => {
  if (p?.price_data?.min != null) return p.price_data.min
  if (p?.type === 'variable' && p?.variations?.length) {
    const prices = p.variations.map(v => v.sale_price ?? v.price).filter(Boolean).sort((a, b) => a - b)
    return prices[0] ?? p.sale_price ?? p.price ?? 0
  }
  return p?.sale_price ?? p?.price ?? 0
}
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
const slugifyCat = (s) => (s || '').toString().toLowerCase().replace(/\s+/g, '-').replace(/[^a-z0-9-]/g, '')

const updateIsDesktop = () => { isDesktop.value = window.innerWidth >= 1024 }
const updateMobileHeaderCollapsed = () => {
  if (window.innerWidth >= 768) {
    isMobileHeaderCollapsed.value = false
    return
  }
  isMobileHeaderCollapsed.value = window.scrollY > 64
}

let countdownInterval = null

onMounted(() => {
  updateIsDesktop()
  updateMobileHeaderCollapsed()
  window.addEventListener('resize', updateIsDesktop)
  window.addEventListener('scroll', updateMobileHeaderCollapsed, { passive: true })
  
  // Start countdown timer (always start if flash sale exists)
  if (props.product.flash_sale) {
    countdownInterval = setInterval(() => {
      nowMs.value = Date.now()
    }, 1000)
  }
  
  // For variable products, set the variation with the lowest price as default
  if (props.product.type === 'variable' && props.product.variations && props.product.variations.length > 0) {
    // Find variation with lowest price (consider sale_price if available, otherwise price)
    const variationsWithPrices = props.product.variations
      .filter(v => v.stock_quantity > 0) // Only consider in-stock variations
      .map(v => ({
        variation: v,
        price: Number(v.sale_price && v.sale_price > 0 ? v.sale_price : v.price) || 0
      }))
      .sort((a, b) => a.price - b.price)
    
    if (variationsWithPrices.length > 0) {
      const cheapestVariation = variationsWithPrices[0].variation
      selectedVariation.value = cheapestVariation
      
      // Set the selected attributes based on the cheapest variation
      if (cheapestVariation.attributes) {
        selectedAttributes.value = { ...cheapestVariation.attributes }
      }
    }
  }
})

onBeforeUnmount(() => {
  window.removeEventListener('resize', updateIsDesktop)
  window.removeEventListener('scroll', updateMobileHeaderCollapsed)
  if (countdownInterval) {
    clearInterval(countdownInterval)
    countdownInterval = null
  }
})

// Dropdown state
const showAccountMenu = ref(false)
const showCategoriesMenu = ref(false)
const showMobileCategoriesMenu = ref(false)

const hoverCloseTimers = { account: null, categories: null }

const openMenu = (name) => {
  if (hoverCloseTimers[name]) {
    clearTimeout(hoverCloseTimers[name])
    hoverCloseTimers[name] = null
  }
  showAccountMenu.value = name === 'account'
  showCategoriesMenu.value = name === 'categories'
}

const scheduleCloseMenu = (name, delay = 140) => {
  if (hoverCloseTimers[name]) clearTimeout(hoverCloseTimers[name])
  hoverCloseTimers[name] = setTimeout(() => {
    if (name === 'account') showAccountMenu.value = false
    if (name === 'categories') showCategoriesMenu.value = false
    hoverCloseTimers[name] = null
  }, delay)
}

const closeAllMenus = () => {
  showAccountMenu.value = false
  showCategoriesMenu.value = false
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

const categoryIcon = (name) => {
  const n = String(name || '').toLowerCase()
  if (n.includes('elect')) return 'bi-tv'
  if (n.includes('fashion')) return 'bi-bag'
  if (n.includes('beauty')) return 'bi-stars'
  return 'bi-tag'
}

function slugify(s) {
  return String(s || '').toLowerCase().replace(/&/g, 'and').replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '')
}

const menuCategories = computed(() => {
  return (props.categories || []).slice(0, 12).map((c) => ({
    key: c.slug || slugify(c.name),
    name: c.name,
    icon: categoryIcon(c.name),
  }))
})

// Get all product images including variation images
const allProductImages = computed(() => {
  const imageSet = new Set()
  const imageList = []
  
  // Add main product images
  if (props.product.images && props.product.images.length > 0) {
    const mainImages = Array.isArray(props.product.images) ? props.product.images : [props.product.images]
    mainImages.forEach(img => {
      const imgUrl = typeof img === 'string' ? img : (img?.url || img?.path || img)
      if (imgUrl && !imageSet.has(imgUrl)) {
        imageSet.add(imgUrl)
        imageList.push(img)
      }
    })
  }
  
  // Add variation images
  if (props.product.variations && props.product.variations.length > 0) {
    props.product.variations.forEach(variation => {
      if (variation.image) {
        const imgUrl = typeof variation.image === 'string' ? variation.image : (variation.image?.url || variation.image?.path || variation.image)
        if (imgUrl && !imageSet.has(imgUrl)) {
          imageSet.add(imgUrl)
          imageList.push(variation.image)
        }
      }
    })
  }
  
  // If no images, return placeholder
  if (imageList.length === 0) {
    return ['https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=600&q=80']
  }
  
  return imageList
})

const images = computed(() => {
  return allProductImages.value
})

const getThumbnailImageUrl = (image) => {
  if (typeof image === 'string') {
    if (image.startsWith('http') || image.startsWith('/storage/') || image.startsWith('/')) return image
    return `/storage/${image}`
  }
  if (typeof image === 'object' && image !== null) {
    if (image.url) {
      const url = image.url
      if (url.startsWith('http') || url.startsWith('/storage/') || url.startsWith('/')) return url
      return `/storage/${url}`
    }
    if (image.path) {
      const path = image.path
      if (path.startsWith('http') || path.startsWith('/storage/') || path.startsWith('/')) return path
      return `/storage/${path}`
    }
  }
  return 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=600&q=80'
}

const currentImage = computed(() => {
  const img = images.value[selectedImageIndex.value] || images.value[0]
  return getThumbnailImageUrl(img)
})

const formatCurrency = (amount) => {
  const n = Number(amount)
  if (Number.isNaN(n)) return '₦0'
  return `₦${n.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 })}`
}

// Countdown timer for flash sales - MUST be declared before computed properties that use it
const nowMs = ref(Date.now())

/**
 * Get flash sale end time in milliseconds
 * @returns {number|null} - End time in milliseconds or null
 */
const getFlashSaleEndTime = () => {
  if (!props.product.flash_sale) return null
  
  // Priority 1: Use end_time_timestamp (already in milliseconds)
  if (props.product.flash_sale.end_time_timestamp) {
    const endTimeMs = Number(props.product.flash_sale.end_time_timestamp)
    if (!isNaN(endTimeMs) && endTimeMs > 0) {
      return endTimeMs
    }
  }
  
  // Priority 2: Parse end_time string to milliseconds
  if (props.product.flash_sale.end_time) {
    try {
      const endTime = new Date(props.product.flash_sale.end_time).getTime()
      if (!isNaN(endTime) && endTime > 0) {
        return endTime
      }
    } catch (e) {
      return null
    }
  }
  
  return null
}

/**
 * Check if flash sale has expired
 * @returns {boolean} - True if expired, false otherwise
 */
const isFlashSaleExpired = computed(() => {
  const endTime = getFlashSaleEndTime()
  if (!endTime || endTime <= 0) return true
  return endTime <= nowMs.value
})

/**
 * Check if flash sale has started
 * @returns {boolean} - True if started, false otherwise
 */
const isFlashSaleStarted = computed(() => {
  if (!props.product.flash_sale || !props.product.flash_sale.start_time) return true
  try {
    const startTime = new Date(props.product.flash_sale.start_time).getTime()
    if (!isNaN(startTime)) {
      return startTime <= nowMs.value
    }
  } catch (e) {
    // If we can't parse start_time, assume it's started
  }
  return true
})

// Check if product is on active flash sale (reactive time checking)
const isFlashSale = computed(() => {
  // Must have flash sale data
  if (!props.product.flash_sale) return false
  
  // Must have end time
  const endTime = getFlashSaleEndTime()
  if (!endTime) return false
  
  // Must have started
  if (!isFlashSaleStarted.value) return false
  
  // Must not be expired
  if (isFlashSaleExpired.value) return false
  
  // Must have flash sale price
  if (!props.product.flash_sale.flash_sale_price) return false
  
  return true
})

// PRICE CALCULATION - Flash sale price ALWAYS takes priority when active
const currentPrice = computed(() => {
  // PRIORITY 1: Flash sale price (ALWAYS use if active flash sale exists)
  if (isFlashSale.value && props.product.flash_sale?.flash_sale_price) {
    return Number(props.product.flash_sale.flash_sale_price) || 0
  }
  
  // PRIORITY 2: Variation price (for variable products)
  if (selectedVariation.value) {
    const varSalePrice = selectedVariation.value.sale_price
    const varPrice = selectedVariation.value.price
    if (varSalePrice && varSalePrice > 0) {
      return Number(varSalePrice)
    }
    return Number(varPrice) || 0
  }
  
  // PRIORITY 3: Regular product sale price
  if (props.product.sale_price && props.product.sale_price > 0) {
    return Number(props.product.sale_price)
  }
  
  // PRIORITY 4: Regular product price
  return Number(props.product.price) || 0
})

// ORIGINAL PRICE CALCULATION - Flash sale original price takes priority when active
const originalPrice = computed(() => {
  // PRIORITY 1: Flash sale original price (ALWAYS use if active flash sale exists)
  if (isFlashSale.value && props.product.flash_sale?.original_price) {
    return Number(props.product.flash_sale.original_price) || 0
  }
  
  // PRIORITY 2: Variation price (for variable products)
  if (selectedVariation.value) {
    return Number(selectedVariation.value.price) || 0
  }
  
  // PRIORITY 3: Regular product price
  return Number(props.product.price) || 0
})

// DISCOUNT PERCENTAGE - Flash sale discount takes priority when active
const discountPercentage = computed(() => {
  // PRIORITY 1: Flash sale discount percentage (ALWAYS use if active flash sale exists)
  if (isFlashSale.value && props.product.flash_sale?.discount_percentage) {
    return Math.round(Number(props.product.flash_sale.discount_percentage) || 0)
  }
  
  // PRIORITY 2: Calculate discount from current price vs original price
  const current = currentPrice.value
  const original = originalPrice.value
  if (original > current && original > 0) {
    return Math.round(((original - current) / original) * 100)
  }
  
  return 0
})

const currentSKU = computed(() => selectedVariation.value?.sku || props.product.sku)

const addToCart = () => {
  // Validate variable products
  if (props.product.type === 'variable' && !selectedVariation.value) {
    toast.error('Please select all options before adding to cart.')
    return
  }
  
  // Check stock availability
  const stockQty = selectedVariation.value?.stock_quantity ?? props.product.stock_quantity
  if (stockQty <= 0) {
    toast.error('This product is out of stock.')
    return
  }
  
  // Check flash sale quantity if applicable
  if (isFlashSale.value && props.product.flash_sale) {
    const remaining = props.product.flash_sale.quantity_remaining
    if (remaining <= 0) {
      toast.error('Flash sale quantity has been exhausted.')
      return
    }
    if (quantity.value > remaining) {
      toast.error(`Only ${remaining} item(s) available in flash sale.`)
      return
    }
  }
  
  // Check if quantity exceeds stock
  if (quantity.value > stockQty) {
    toast.error(`Only ${stockQty} item(s) available.`)
    return
  }
  
  router.post(cartUrl.value, {
    product_id: props.product.id,
    variation_id: selectedVariation.value?.id || null,
    quantity: quantity.value,
    flash_sale_product_id: isFlashSale.value ? props.product.flash_sale?.id : null
  }, {
    preserveScroll: true,
    onSuccess: () => {
      localInCart.value = true
      nextTick(() => {
        toast.success('Added to cart!', { 
          description: `${props.product.name} added successfully${isFlashSale.value ? ' (Flash Sale)' : ''}`, 
          duration: 3000 
        })
      })
    },
    onError: (errors) => {
      nextTick(() => {
        toast.error('Failed to add to cart', { 
          description: errors.product?.[0] || errors.message || 'Please try again', 
          duration: 3000 
        })
      })
    }
  })
}

const toggleFavorite = () => {
  router.post('/buyer/favorites/toggle', { product_id: props.product.id }, {
    preserveScroll: true,
    onSuccess: () => {
      localIsFavorite.value = !localIsFavorite.value
      toast.success(localIsFavorite.value ? 'Added to favorites' : 'Removed from favorites')
    }
  })
}

const toggleCompare = () => {
  router.post('/buyer/compare/toggle', { product_id: props.product.id }, {
    preserveScroll: true,
    onSuccess: () => {
      localInCompare.value = !localInCompare.value
      toast.success(localInCompare.value ? 'Added to compare' : 'Removed from compare')
    }
  })
}

const increaseQuantity = () => {
  const maxStock = selectedVariation.value?.stock_quantity || props.product.stock_quantity
  if (quantity.value < maxStock) quantity.value++
}

const decreaseQuantity = () => {
  if (quantity.value > 1) quantity.value--
}

const renderStars = (rating) => {
  const r = Math.max(0, Math.min(5, Number(rating) || 0))
  const full = Math.floor(r)
  const empty = 5 - full
  return { full, empty }
}

const selectAttribute = (attrName, attrValue) => {
  selectedAttributes.value[attrName] = attrValue
  selectedAttributes.value = { ...selectedAttributes.value }
}

const findVariationByAttributes = (attributes) => {
  if (!props.product.variations || props.product.variations.length === 0) return null
  return props.product.variations.find(variation => {
    const variationAttrs = variation.attributes || {}
    return Object.keys(attributes).every(key => variationAttrs[key] === attributes[key]) && Object.keys(variationAttrs).length === Object.keys(attributes).length
  })
}

const getAvailableValuesForAttribute = (attrName) => {
  if (!props.product.variations) return []
  const otherSelectedAttrs = { ...selectedAttributes.value }
  delete otherSelectedAttrs[attrName]
  const availableValues = new Set()
  props.product.variations.forEach(variation => {
    if (variation.stock_quantity <= 0) return
    const variationAttrs = variation.attributes || {}
    if (Object.keys(otherSelectedAttrs).length > 0) {
      const matchesOtherAttrs = Object.keys(otherSelectedAttrs).every(key => variationAttrs[key] === otherSelectedAttrs[key])
      if (!matchesOtherAttrs) return
    }
    if (variationAttrs[attrName]) availableValues.add(variationAttrs[attrName])
  })
  return Array.from(availableValues)
}

watch(selectedAttributes, (newAttrs) => {
  const allAttributesSelected = props.product.attributes ? Object.keys(props.product.attributes).every(key => newAttrs[key]) : false
  if (allAttributesSelected && Object.keys(newAttrs).length > 0) {
    selectedVariation.value = findVariationByAttributes(newAttrs)
    if (selectedVariation.value) {
      // Find the index of the variation's image in the images array
      const variationImage = selectedVariation.value.image
      if (variationImage) {
        const imgUrl = getThumbnailImageUrl(variationImage)
        const imageIndex = images.value.findIndex(img => {
          const currentImgUrl = getThumbnailImageUrl(img)
          return currentImgUrl === imgUrl
        })
        if (imageIndex !== -1) {
          selectedImageIndex.value = imageIndex
        }
      }
      const maxStock = selectedVariation.value.stock_quantity
      if (quantity.value > maxStock) quantity.value = Math.max(1, maxStock)
    }
  } else {
    selectedVariation.value = null
  }
}, { deep: true })

// Safe rating data - ensure we always have valid values for display
const productRating = computed(() => Number(props.averageRating) || 0)
const productReviewCount = computed(() => Number(props.totalReviews) || 0)
const storeRating = computed(() => Number(props.vendorAverageRating) || 0)
const storeRatingCount = computed(() => Number(props.vendorTotalRatings) || 0)
const reviewsList = computed(() => props.reviews?.data ?? [])
const ratingDistribution = computed(() => {
  const dist = props.ratingDistribution || {}
  return { 5: dist[5] ?? 0, 4: dist[4] ?? 0, 3: dist[3] ?? 0, 2: dist[2] ?? 0, 1: dist[1] ?? 0 }
})

const getRatingPercentage = (rating) => {
  const total = productReviewCount.value
  if (total === 0) return 0
  return ((ratingDistribution.value[rating] ?? 0) / total) * 100
}

// Get variation image for a specific attribute value
const getVariationImageForAttribute = (attrName, attrValue) => {
  if (!props.product.variations) return null
  const variation = props.product.variations.find(v => {
    const attrs = v.attributes || {}
    return attrs[attrName] === attrValue && v.image
  })
  if (variation && variation.image) {
    return getThumbnailImageUrl(variation.image)
  }
  return null
}

// Get color value for display
const getColorValue = (colorName) => {
  const colorMap = {
    'red': '#ef4444',
    'blue': '#3b82f6',
    'green': '#10b981',
    'yellow': '#fbbf24',
    'black': '#000000',
    'white': '#ffffff',
    'gray': '#6b7280',
    'brown': '#92400e',
    'pink': '#ec4899',
    'purple': '#a855f7',
    'orange': '#f97316',
    'khaki': '#f0e68c',
  }
  return colorMap[colorName?.toLowerCase()] || '#e5e7eb'
}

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

// Slider navigation functions
const goToImage = (index) => {
  if (index >= 0 && index < images.value.length) {
    selectedImageIndex.value = index
  }
}

const nextImage = () => {
  if (selectedImageIndex.value < images.value.length - 1) {
    selectedImageIndex.value++
  } else {
    selectedImageIndex.value = 0
  }
}

const prevImage = () => {
  if (selectedImageIndex.value > 0) {
    selectedImageIndex.value--
  } else {
    selectedImageIndex.value = images.value.length - 1
  }
}

// Touch/swipe handlers for slider
const handleSlideStart = (e) => {
  isSliding.value = true
  slideStartX.value = e.touches ? e.touches[0].clientX : e.clientX
  slideOffset.value = 0
}

const handleSlideMove = (e) => {
  if (!isSliding.value) return
  slideCurrentX.value = e.touches ? e.touches[0].clientX : e.clientX
  slideOffset.value = slideCurrentX.value - slideStartX.value
}

const handleSlideEnd = () => {
  if (!isSliding.value) return
  
  const threshold = 50
  if (Math.abs(slideOffset.value) > threshold) {
    if (slideOffset.value > 0) {
      prevImage()
    } else {
      nextImage()
    }
  }
  
  isSliding.value = false
  slideOffset.value = 0
}

// Watch for image changes to update variation if needed
watch(() => selectedImageIndex.value, (newIndex) => {
  // If the selected image matches a variation image, update the selected variation
  if (images.value[newIndex]) {
    const currentImg = getThumbnailImageUrl(images.value[newIndex])
    
    // Check if this image belongs to a variation
    if (props.product.variations && props.product.variations.length > 0) {
      const matchingVariation = props.product.variations.find(v => {
        if (!v.image) return false
        const varImg = getThumbnailImageUrl(v.image)
        return varImg === currentImg
      })
      
      if (matchingVariation) {
        selectedVariation.value = matchingVariation
        if (matchingVariation.attributes) {
          selectedAttributes.value = { ...matchingVariation.attributes }
        }
      }
    }
  }
})

</script>

<template>
  <div class="min-h-screen imart-bg">
    <Head :title="`${product.name} - tradefair-direct.ng`" />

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
              <Link v-for="c in menuCategories" :key="c.key" :href="`/products?category=${encodeURIComponent(c.key)}`" class="flex items-center gap-2 p-3 hover:bg-gray-50 text-gray-800 text-sm font-medium" @click="showSidebarCategories = false">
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
        <!-- Mobile -->
        <div class="imart-header-mobile md:hidden">
          <div class="imart-header-mobile-top">
            <div class="flex items-center gap-2">
              <button type="button" class="imart-mobile-toggle" @click.stop="showMobileCategoriesMenu = !showMobileCategoriesMenu">
                <i class="bi bi-list"></i>
              </button>
              <Link href="/" class="imart-logo">
                <img :src="logoSrc" alt="iMart Logo" class="imart-logo-img imart-logo-img--mobile" />
              </Link>
            </div>
            <div class="relative">
              <button type="button" class="imart-mobile-catbtn" @click.stop="showMobileCategoriesMenu = !showMobileCategoriesMenu">
                <i class="bi bi-grid mr-2"></i>
                <span>Categories</span>
                <i class="bi bi-chevron-down text-xs ml-2"></i>
              </button>
              <div v-if="showMobileCategoriesMenu" class="imart-mobile-catmenu">
                <Link v-for="c in menuCategories" :key="c.key" :href="`/products?category=${encodeURIComponent(c.key)}`" class="imart-mobile-catitem" @click="showMobileCategoriesMenu = false">
                  <i class="bi text-gray-800" :class="c.icon"></i>
                  <span class="truncate">{{ c.name }}</span>
                </Link>
              </div>
            </div>
          </div>
          <div class="imart-header-mobile-searchrow">
            <div class="imart-search imart-search--mobile">
              <input class="imart-search-input" type="text" placeholder="Search products, brands..." />
              <button type="button" class="imart-search-btn">
                <i class="bi bi-search"></i>
              </button>
            </div>
          </div>
        </div>

        <!-- Desktop -->
        <div class="imart-header-inner hidden md:grid">
          <div class="imart-header-left">
            <Link href="/" class="imart-logo">
              <img :src="logoSrc" alt="iMart Logo" class="imart-logo-img" />
            </Link>
            <nav class="hidden lg:flex items-center gap-6 text-[15px]">
              <div class="relative">
                <button type="button" class="imart-navpill imart-navpill--cat inline-flex items-center gap-2" @mouseenter="openMenu('categories')" @click.stop="showCategoriesMenu = !showCategoriesMenu">
                  <i class="bi bi-grid-3x3-gap text-base"></i>
                  <span>Categories</span>
                  <i class="bi bi-chevron-down text-xs"></i>
                </button>
                <div class="relative" @mouseenter="openMenu('categories')" @mouseleave="scheduleCloseMenu('categories')">
                  <div v-if="showCategoriesMenu" class="imart-menu imart-megamenu">
                    <div class="imart-megamenu-inner">
                      <div class="imart-megamenu-left imart-megamenu-left--solo">
                        <Link v-for="c in menuCategories" :key="c.key" :href="`/products?category=${encodeURIComponent(c.key)}`" class="imart-megamenu-cat">
                          <i class="bi text-gray-800" :class="c.icon"></i>
                          <span class="truncate">{{ c.name }}</span>
                        </Link>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <Link href="/buyer/jobs" class="imart-navlink">Jobs</Link>
              <Link href="/vendor/register" class="imart-navlink">Become a seller</Link>
            </nav>
          </div>
              
          <div class="imart-header-center">
            <div class="imart-search">
              <input class="imart-search-input" type="text" placeholder="Search products, brands..." />
              <button type="button" class="imart-search-btn">
                <i class="bi bi-search"></i>
              </button>
            </div>
          </div>
            
          <div class="imart-header-right">
            <Link href="/contact" class="imart-navlink hidden md:inline">Support</Link>
            <div class="relative">
              <button type="button" class="imart-iconstack" @mouseenter="openMenu('account')" @click.stop="showAccountMenu = !showAccountMenu">
                <span class="imart-iconchip">
                  <i class="bi bi-person"></i>
              </span>
                <span class="imart-iconlbl">Account</span>
              </button>
              <div class="relative" @mouseenter="openMenu('account')" @mouseleave="scheduleCloseMenu('account')">
                <div v-if="showAccountMenu" class="imart-menu imart-menu-wide">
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
                    <Link href="/buyer/settings" class="imart-menu-link">
                      <i class="bi bi-person-badge mr-2 text-gray-700"></i> Your profile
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
                    <div class="border-t border-black/5 mt-2"></div>
                    <button @click="router.post(logoutRoute)" class="imart-menu-link text-red-600 hover:text-red-700 w-full text-left">
                      <i class="bi bi-box-arrow-right mr-2"></i> Sign out
                    </button>
                  </template>
                </div>
              </div>
            </div>
            <Link href="/buyer/favorites" class="imart-iconstack">
              <span class="imart-iconchip relative">
                <i class="bi bi-heart"></i>
                <span v-if="wishlistCount > 0" class="imart-badge imart-badge--wish">{{ wishlistCount }}</span>
              </span>
              <span class="imart-iconlbl">Wishlist</span>
            </Link>
            <Link :href="cartUrl" class="imart-iconbtn relative">
              <i class="bi bi-cart3"></i>
              <span v-if="cartCount > 0" class="imart-badge imart-badge--cart">{{ cartCount }}</span>
            </Link>
          </div>
        </div>
      </div>
    </header>

    <!-- Breadcrumb -->
    <div class="bg-white border-b border-gray-200 py-3">
      <div class="imart-container">
        <nav class="flex items-center gap-2 text-sm text-gray-600">
          <Link href="/" class="hover:text-[#F68B1E] transition-colors">Home</Link>
          <i class="bi bi-chevron-right text-xs text-gray-400"></i>
          <Link v-if="product.categories && product.categories.length > 0" :href="`/products?category=${product.categories[0].id}`" class="hover:text-[#F68B1E] transition-colors">
            {{ product.categories[0].name }}
          </Link>
          <template v-else>
            <Link href="/products" class="hover:text-[#F68B1E] transition-colors">Products</Link>
          </template>
          <i class="bi bi-chevron-right text-xs text-gray-400"></i>
          <span class="text-gray-900 font-medium line-clamp-1">{{ product.name }}</span>
        </nav>
      </div>
    </div>

    <!-- Product Content -->
    <section class="py-4 sm:py-6 lg:py-8 bg-gray-50">
      <div class="imart-container px-4 sm:px-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 lg:gap-8">
          <!-- Left: Thumbnails Gallery (Vertical Stack) -->
          <div class="lg:col-span-1 order-2 lg:order-1">
            <div class="flex lg:flex-col gap-2 sm:gap-3 overflow-x-auto lg:overflow-x-visible lg:overflow-y-auto pb-2 lg:pb-0 scrollbar-hide lg:max-h-[600px]">
              <button
                v-for="(image, index) in images"
                :key="index"
                @click.stop="goToImage(index)"
                :class="[
                  'flex-shrink-0 w-16 h-16 sm:w-20 sm:h-20 lg:w-20 lg:h-20 rounded-xl border-2 overflow-hidden transition-all transform hover:scale-105 active:scale-95',
                  selectedImageIndex === index ? 'border-[#F68B1E] shadow-lg ring-2 ring-[#F68B1E] ring-offset-2' : 'border-gray-200 hover:border-gray-300 shadow-sm'
                ]"
              >
                <img
                  :src="getThumbnailImageUrl(image)"
                  :alt="`${product.name} ${index + 1}`"
                  class="w-full h-full object-cover"
                />
              </button>
            </div>
          </div>

          <!-- Center-Left: Main Image Slider -->
          <div class="lg:col-span-5 order-1 lg:order-2 relative">
            <div 
              ref="sliderContainer"
              class="relative rounded-3xl overflow-hidden shadow-2xl aspect-square bg-white cursor-grab active:cursor-grabbing ring-1 ring-gray-200/60"
              @touchstart.prevent="handleSlideStart"
              @touchmove.prevent="handleSlideMove"
              @touchend.prevent="handleSlideEnd"
              @mousedown.prevent="handleSlideStart"
              @mousemove.prevent="handleSlideMove"
              @mouseup.prevent="handleSlideEnd"
              @mouseleave.prevent="handleSlideEnd"
              @click.stop
            >
              <!-- Slider Wrapper -->
              <div 
                class="relative w-full h-full flex transition-transform duration-300 ease-out"
                :style="{ 
                  transform: `translateX(calc(-${selectedImageIndex * 100}% + ${slideOffset}px))`,
                  transition: isSliding ? 'none' : 'transform 0.3s ease-out'
                }"
              >
                <div
                  v-for="(image, index) in images"
                  :key="index"
                  class="min-w-full h-full relative flex-shrink-0"
                >
                  <img
                    :src="getThumbnailImageUrl(image)"
                    :alt="`${product.name} ${index + 1}`"
                    class="w-full h-full object-cover select-none"
                    draggable="false"
                  />
                </div>
              </div>
              
              <!-- Discount Badge -->
              <div v-if="discountPercentage > 0" class="absolute top-3 right-3 sm:top-4 sm:right-4 z-10">
                <div class="absolute inset-0 bg-gradient-to-r from-red-500 to-orange-500 rounded-2xl blur-md opacity-60 animate-pulse"></div>
                <div class="relative bg-gradient-to-br from-red-500 via-red-600 to-orange-600 text-white px-3 py-1.5 sm:px-4 sm:py-2 rounded-2xl text-xs sm:text-sm font-black flex items-center gap-1.5 shadow-2xl backdrop-blur-sm transform hover:scale-105 transition-transform" style="font-family: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;">
                  <i class="bi bi-lightning-charge-fill text-sm sm:text-base"></i>
                  <span class="tracking-wide">{{ discountPercentage }}% OFF</span>
                </div>
              </div>
              
              <!-- Slider Navigation Arrows -->
              <button
                v-if="images.length > 1"
                @click.stop="prevImage"
                class="absolute left-2 sm:left-4 top-1/2 -translate-y-1/2 bg-white/95 hover:bg-white rounded-full p-2 sm:p-3 shadow-xl transition-all z-10 hover:scale-110 active:scale-95"
                aria-label="Previous image"
              >
                <i class="bi bi-chevron-left text-lg sm:text-xl"></i>
              </button>
              <button
                v-if="images.length > 1"
                @click.stop="nextImage"
                class="absolute right-2 sm:right-4 top-1/2 -translate-y-1/2 bg-white/95 hover:bg-white rounded-full p-2 sm:p-3 shadow-xl transition-all z-10 hover:scale-110 active:scale-95"
                aria-label="Next image"
              >
                <i class="bi bi-chevron-right text-lg sm:text-xl"></i>
              </button>
              
              <!-- Slider Pagination Dots -->
              <div v-if="images.length > 1" class="absolute bottom-4 left-1/2 -translate-x-1/2 flex gap-2 z-10">
                <button
                  v-for="(image, index) in images"
                  :key="index"
                  @click.stop="goToImage(index)"
                  :class="[
                    'w-2 h-2 rounded-full transition-all',
                    selectedImageIndex === index ? 'bg-[#F68B1E] w-6' : 'bg-white/60 hover:bg-white/80'
                  ]"
                  :aria-label="`Go to image ${index + 1}`"
                />
              </div>
            </div>
          </div>

          <!-- Right: Product Info -->
          <div class="lg:col-span-6 order-3">
            <!-- Product Title -->
            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-gray-900 mb-3 leading-tight tracking-tight" style="font-family: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;">
              {{ product.name }}
            </h1>
            <div v-if="product.is_sponsored" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-indigo-100 text-indigo-700 text-sm font-semibold mb-4 shadow-sm">
              <i class="bi bi-megaphone-fill"></i>
              <span>SPONSORED</span>
            </div>

            <!-- Unified Ratings: Product + Vendor -->
            <div class="mb-6 flex flex-col sm:flex-row gap-4">
              <!-- Product Rating Card -->
              <div class="flex-1 group relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-50 via-orange-50 to-yellow-50 p-5 border border-amber-200/60 shadow-sm hover:shadow-lg transition-all duration-300">
                <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/30 to-transparent -translate-x-full group-hover:translate-x-full transition-transform duration-700"></div>
                <div class="relative flex items-center gap-4">
                  <div class="flex-shrink-0 w-16 h-16 rounded-2xl bg-white/80 flex items-center justify-center shadow-inner border border-amber-200/50">
                    <span class="text-2xl font-black text-transparent bg-clip-text bg-gradient-to-r from-amber-600 to-orange-600">{{ props.totalReviews > 0 ? props.averageRating.toFixed(1) : '—' }}</span>
                  </div>
                  <div class="flex-1 min-w-0">
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-700/80 mb-1">Product Rating</p>
                    <div class="flex items-center gap-1.5 mb-1">
                      <i v-for="i in 5" :key="`pr-${i}`" :class="['bi text-lg', i <= (props.totalReviews > 0 ? Math.round(props.averageRating) : 0) ? 'bi-star-fill text-amber-500' : 'bi-star text-amber-200']"></i>
                    </div>
                    <p class="text-sm font-semibold text-gray-700">{{ props.totalReviews }} {{ props.totalReviews === 1 ? 'review' : 'reviews' }}</p>
                    <Link 
                      v-if="props.totalReviews > 0"
                      href="#reviews" 
                      @click="activeTab = 'reviews'; setTimeout(() => { document.getElementById('reviews')?.scrollIntoView({ behavior: 'smooth', block: 'start' }) }, 100)"
                      class="inline-flex items-center gap-1 text-xs font-bold text-amber-600 hover:text-amber-700 mt-1 transition-colors"
                    >
                      View reviews <i class="bi bi-arrow-right text-[10px]"></i>
                    </Link>
                  </div>
                </div>
              </div>

              <!-- Vendor/Store Rating Card -->
              <div v-if="product.vendor?.store_name" class="flex-1 group relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-50 via-violet-50 to-blue-50 p-5 border border-indigo-200/60 shadow-sm hover:shadow-lg transition-all duration-300">
                <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/30 to-transparent -translate-x-full group-hover:translate-x-full transition-transform duration-700 delay-100"></div>
                <div class="relative flex items-center gap-4">
                  <div class="flex-shrink-0 w-16 h-16 rounded-2xl bg-white/80 flex items-center justify-center shadow-inner border border-indigo-200/50">
                    <span class="text-2xl font-black text-transparent bg-clip-text bg-gradient-to-r from-indigo-600 to-violet-600">{{ vendorTotalRatings > 0 ? vendorAverageRating.toFixed(1) : '—' }}</span>
                  </div>
                  <div class="flex-1 min-w-0">
                    <p class="text-xs font-bold uppercase tracking-wider text-indigo-700/80 mb-1">Store Rating</p>
                    <div class="flex items-center gap-1.5 mb-1">
                      <i v-for="i in 5" :key="`vr-${i}`" :class="['bi text-lg', i <= (vendorTotalRatings > 0 ? Math.round(vendorAverageRating) : 0) ? 'bi-star-fill text-indigo-500' : 'bi-star text-indigo-200']"></i>
                    </div>
                    <p class="text-sm font-semibold text-gray-700 truncate">{{ product.vendor.store_name }}</p>
                    <p class="text-xs text-gray-600">{{ vendorTotalRatings }} {{ vendorTotalRatings === 1 ? 'rating' : 'ratings' }}</p>
                    <Link 
                      v-if="product.vendor?.store_slug"
                      :href="`/store/${product.vendor.store_slug}`"
                      class="inline-flex items-center gap-1 text-xs font-bold text-indigo-600 hover:text-indigo-700 mt-1 transition-colors"
                    >
                      Visit store <i class="bi bi-box-arrow-up-right text-[10px]"></i>
                    </Link>
                  </div>
                </div>
              </div>
            </div>

            <!-- Pricing -->
            <div class="mb-6 pb-6 border-b border-gray-200/80">
              <div class="inline-block p-4 rounded-2xl bg-gradient-to-br from-gray-50 to-amber-50/50 border border-amber-100">
                <div class="flex items-baseline gap-4 flex-wrap">
                  <div class="flex flex-col">
                    <div class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-red-600 via-orange-500 to-amber-600 tracking-tight drop-shadow-sm" style="font-family: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;">
                      {{ formatCurrency(currentPrice) }}
                    </div>
                    <div v-if="originalPrice > currentPrice" class="text-lg sm:text-xl text-gray-400 line-through mt-1 font-semibold">
                      {{ formatCurrency(originalPrice) }}
                    </div>
                  </div>
                </div>
              </div>
              <!-- Flash Sale Countdown -->
              <div v-if="isFlashSale && product.flash_sale" class="mt-4 p-4 bg-gradient-to-r from-red-50 via-orange-50 to-red-50 rounded-2xl border-2 border-red-200 shadow-lg">
                <div class="text-xs sm:text-sm text-gray-700 mb-2 font-semibold uppercase tracking-wide">Flash Sale ends in:</div>
                <div class="text-xl sm:text-2xl font-black text-transparent bg-clip-text bg-gradient-to-r from-red-600 to-orange-600" style="font-family: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;">
                  {{ formatCountdown(getFlashSaleEndTime()) }}
                </div>
              </div>
            </div>

            <!-- Short Description -->
            <div v-if="product.short_description" class="mb-6">
              <div class="text-gray-700 leading-relaxed text-sm sm:text-base" style="font-family: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;" v-html="product.short_description"></div>
            </div>

            <!-- Shipping & Benefits -->
            <div class="mb-6 space-y-2">
              <div class="flex items-center gap-2 text-sm text-green-600 bg-green-50 px-3 py-2 rounded-lg">
                <i class="bi bi-check-circle-fill"></i>
                <span class="font-medium">Free shipping</span>
              </div>
              <div class="flex items-center gap-2 text-sm text-blue-600 bg-blue-50 px-3 py-2 rounded-lg">
                <i class="bi bi-shield-check"></i>
                <span class="font-medium">Secure payment</span>
              </div>
            </div>

            <!-- Color Selection (for variable products) -->
            <div v-if="product.type === 'variable' && product.attributes && Object.keys(product.attributes).length > 0">
              <div v-for="(attrConfig, attrName) in product.attributes" :key="attrName" class="mb-5">
                <label class="block text-sm font-semibold text-gray-900 mb-2">
                  {{ attrName.charAt(0).toUpperCase() + attrName.slice(1) }}: 
                  <span v-if="selectedAttributes[attrName]" class="text-[#F68B1E] font-normal">{{ selectedAttributes[attrName] }}</span>
                </label>
                <!-- Color selection with thumbnails -->
                <div v-if="attrName.toLowerCase() === 'color'" class="flex gap-3 flex-wrap">
                  <div
                    v-for="value in getAvailableValuesForAttribute(attrName)"
                    :key="value"
                    class="relative"
                  >
                    <button
                      @click="selectAttribute(attrName, value)"
                      :class="[
                        'relative w-20 h-20 rounded-lg border-2 overflow-hidden transition-all',
                        selectedAttributes[attrName] === value ? 'border-black ring-2 ring-black' : 'border-gray-300 hover:border-gray-400'
                      ]"
                    >
                      <img
                        v-if="getVariationImageForAttribute(attrName, value)"
                        :src="getVariationImageForAttribute(attrName, value)"
                        :alt="value"
                        class="w-full h-full object-cover"
                      />
                      <div v-else class="w-full h-full flex items-center justify-center text-xs font-medium" :style="{ backgroundColor: getColorValue(value) }">
                        {{ value }}
                      </div>
                    </button>
                    <div class="text-xs text-center mt-1 text-gray-600">{{ value }}</div>
                  </div>
                </div>
                <!-- Size selection with circular buttons -->
                <div v-else-if="attrName.toLowerCase() === 'size'" class="space-y-3">
                  <div class="flex items-center gap-3">
                    <span class="text-sm font-semibold text-gray-900">Size</span>
                    <div class="flex gap-2">
                      <button 
                        class="px-3 py-1 text-xs border border-gray-300 rounded hover:bg-gray-50 transition-colors"
                        :class="sizeType === 'standard' ? 'bg-gray-100 border-gray-400' : ''"
                        @click="sizeType = 'standard'"
                      >
                        Standard
                      </button>
                      <button 
                        class="px-3 py-1 text-xs border border-gray-300 rounded hover:bg-gray-50 transition-colors"
                        :class="sizeType === 'uk' ? 'bg-gray-100 border-gray-400' : ''"
                        @click="sizeType = 'uk'"
                      >
                        UK
                      </button>
                    </div>
                  </div>
                  <div class="flex gap-2 flex-wrap">
                    <button
                      v-for="value in getAvailableValuesForAttribute(attrName)"
                      :key="value"
                      @click="selectAttribute(attrName, value)"
                      :class="[
                        'w-12 h-12 rounded-full border-2 text-sm font-medium transition-all flex items-center justify-center',
                        selectedAttributes[attrName] === value
                          ? 'border-[#F68B1E] bg-[#F68B1E] text-white'
                          : 'border-gray-300 text-gray-700 hover:border-gray-400'
                      ]"
                    >
                      {{ value }}
                    </button>
                  </div>
                </div>
                <!-- Other attributes with buttons -->
                <div v-else class="flex gap-2 flex-wrap">
                  <button
                    v-for="value in getAvailableValuesForAttribute(attrName)"
                    :key="value"
                    @click="selectAttribute(attrName, value)"
                    :class="[
                      'px-4 py-2 rounded-lg border-2 text-sm font-medium transition-all',
                      selectedAttributes[attrName] === value
                        ? 'border-[#F68B1E] bg-[#F68B1E] text-white'
                        : 'border-gray-300 text-gray-700 hover:border-gray-400'
                    ]"
                  >
                    {{ value }}
                  </button>
                </div>
              </div>
              <div v-if="!selectedVariation && product.type === 'variable'" class="mb-4 p-3 bg-yellow-50 border border-yellow-200 rounded-lg text-sm text-yellow-800">
                <i class="bi bi-info-circle mr-2"></i>
                Please select all options
              </div>
            </div>

            <!-- Stock Status -->
            <div class="mb-5">
              <div v-if="product.type === 'variable' && !selectedVariation" class="text-sm text-gray-600">
                Select options to check availability
              </div>
              <div v-else class="flex items-center gap-2">
                <i :class="(selectedVariation?.stock_quantity ?? product.stock_quantity) > 0 ? 'bi bi-check-circle-fill text-green-600' : 'bi bi-x-circle-fill text-red-600'"></i>
                <span class="text-sm font-medium" :class="(selectedVariation?.stock_quantity ?? product.stock_quantity) > 0 ? 'text-green-600' : 'text-red-600'">
                  {{ (selectedVariation?.stock_quantity ?? product.stock_quantity) > 0 ? 'In Stock' : 'Out of Stock' }}
                  <span v-if="(selectedVariation?.stock_quantity ?? product.stock_quantity) > 0" class="text-gray-600">
                    ({{ selectedVariation?.stock_quantity ?? product.stock_quantity }} available)
                  </span>
                </span>
              </div>
            </div>

            <!-- Quantity -->
            <div class="mb-5">
              <label class="block text-sm font-semibold text-gray-900 mb-2">Quantity</label>
              <div class="flex items-center gap-3">
                <button
                  @click="decreaseQuantity"
                  :disabled="quantity <= 1"
                  class="w-10 h-10 rounded-lg border border-gray-300 flex items-center justify-center hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  <i class="bi bi-dash"></i>
                </button>
                <input
                  v-model.number="quantity"
                  type="number"
                  min="1"
                  :max="selectedVariation?.stock_quantity ?? product.stock_quantity"
                  class="w-20 h-10 text-center border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#F68B1E] focus:border-[#F68B1E]"
                />
                <button
                  @click="increaseQuantity"
                  :disabled="quantity >= (selectedVariation?.stock_quantity ?? product.stock_quantity)"
                  class="w-10 h-10 rounded-lg border border-gray-300 flex items-center justify-center hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  <i class="bi bi-plus"></i>
                </button>
              </div>
            </div>

            <!-- Add to Cart Button -->
            <div class="mb-5">
              <button
                @click="addToCart"
                :disabled="(product.type === 'variable' && !selectedVariation) || (selectedVariation?.stock_quantity ?? product.stock_quantity) <= 0"
                class="w-full relative overflow-hidden bg-gradient-to-r from-[#F68B1E] via-[#E67A00] to-[#F68B1E] hover:from-[#E67A00] hover:via-[#D66A00] hover:to-[#E67A00] text-white font-black py-5 px-6 rounded-2xl text-base sm:text-lg transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-3 shadow-2xl hover:shadow-orange-500/50 transform hover:scale-[1.02] active:scale-[0.98] group"
                style="font-family: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;"
              >
                <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover:translate-x-full transition-transform duration-1000"></div>
                <span v-if="discountPercentage > 0" class="relative z-10 text-sm sm:text-base font-black bg-white/20 px-3 py-1 rounded-lg backdrop-blur-sm">
                  -{{ discountPercentage }}% now!
                </span>
                <i class="bi bi-cart-plus text-xl sm:text-2xl relative z-10"></i>
                <span class="relative z-10 tracking-wide">{{ inCart ? 'Update Cart' : 'Add to Cart' }}</span>
              </button>
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-3">
              <button
                @click="toggleFavorite"
                :class="[
                  'flex-1 py-3.5 px-4 rounded-xl border-2 flex items-center justify-center gap-2 transition-all font-bold shadow-md hover:shadow-lg transform hover:scale-[1.02] active:scale-[0.98]',
                  localIsFavorite
                    ? 'border-red-500 bg-gradient-to-br from-red-50 to-pink-50 text-red-600 shadow-red-200/50'
                    : 'border-gray-300 text-gray-700 hover:border-red-300 hover:bg-red-50/50'
                ]"
                style="font-family: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;"
              >
                <i :class="localIsFavorite ? 'bi bi-heart-fill text-xl text-red-600' : 'bi bi-heart text-xl'"></i>
                <span class="text-sm font-bold hidden sm:inline tracking-wide">Wishlist</span>
              </button>
              <button
                @click="toggleCompare"
                :class="[
                  'flex-1 py-3.5 px-4 rounded-xl border-2 flex items-center justify-center gap-2 transition-all font-bold shadow-md hover:shadow-lg transform hover:scale-[1.02] active:scale-[0.98]',
                  localInCompare
                    ? 'border-blue-500 bg-gradient-to-br from-blue-50 to-cyan-50 text-blue-600 shadow-blue-200/50'
                    : 'border-gray-300 text-gray-700 hover:border-blue-300 hover:bg-blue-50/50'
                ]"
                style="font-family: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;"
              >
                <i class="bi bi-arrow-left-right text-xl"></i>
                <span class="text-sm font-bold hidden sm:inline tracking-wide">Compare</span>
              </button>
            </div>
          </div>

          <!-- Product Details Tabs (Below main content) -->
          <div class="lg:col-span-12 order-4 mt-10">
          <div class="bg-white/80 backdrop-blur-sm rounded-3xl shadow-xl border border-gray-200/60 overflow-hidden">
            <div class="flex gap-1 p-2 bg-gray-100/80 border-b border-gray-200/60 overflow-x-auto">
              <button
                @click="activeTab = 'description'"
                :class="['px-6 py-3.5 rounded-xl font-bold text-sm transition-all duration-200 whitespace-nowrap', activeTab === 'description' ? 'bg-white text-[#F68B1E] shadow-md' : 'text-gray-600 hover:text-gray-900 hover:bg-white/50']"
              >
                <i class="bi bi-file-text mr-2"></i>Description
              </button>
              <button
                @click="activeTab = 'specifications'"
                :class="['px-6 py-3.5 rounded-xl font-bold text-sm transition-all duration-200 whitespace-nowrap', activeTab === 'specifications' ? 'bg-white text-[#F68B1E] shadow-md' : 'text-gray-600 hover:text-gray-900 hover:bg-white/50']"
              >
                <i class="bi bi-list-check mr-2"></i>Specifications
              </button>
              <button
                @click="activeTab = 'reviews'"
                :class="['px-6 py-3.5 rounded-xl font-bold text-sm transition-all duration-200 whitespace-nowrap flex items-center gap-2', activeTab === 'reviews' ? 'bg-white text-[#F68B1E] shadow-md' : 'text-gray-600 hover:text-gray-900 hover:bg-white/50']"
              >
                <i class="bi bi-star-fill"></i>Reviews ({{ props.totalReviews }})
                <span v-if="vendorTotalRatings > 0" class="text-[10px] font-normal text-gray-500">+ Store</span>
              </button>
            </div>

            <!-- Tab Content -->
            <div class="tab-content p-6 sm:p-8">
              <!-- Description -->
              <div v-if="activeTab === 'description'" class="prose prose-lg max-w-none">
                <div 
                  v-if="product.description || product.short_description" 
                  class="text-gray-700 prose-headings:text-gray-900 prose-p:text-gray-700 prose-strong:text-gray-900 prose-a:text-[#F68B1E] prose-a:no-underline hover:prose-a:underline"
                  v-html="product.description || product.short_description"
                ></div>
                <div v-else class="text-gray-500 italic">
                  No description available.
                </div>
              </div>

              <!-- Specifications -->
              <div v-if="activeTab === 'specifications'" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="flex justify-between py-3 border-b border-gray-200">
                  <span class="font-medium text-gray-700">SKU</span>
                  <span class="text-gray-900">{{ currentSKU }}</span>
                </div>
                <div class="flex justify-between py-3 border-b border-gray-200">
                  <span class="font-medium text-gray-700">Category</span>
                  <span class="text-gray-900">{{ product.categories?.[0]?.name || 'N/A' }}</span>
                </div>
                <div class="flex justify-between py-3 border-b border-gray-200">
                  <span class="font-medium text-gray-700">Stock</span>
                  <span class="text-gray-900">{{ selectedVariation?.stock_quantity ?? product.stock_quantity ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between py-3 border-b border-gray-200">
                  <span class="font-medium text-gray-700">Vendor</span>
                  <span class="text-gray-900">{{ product.vendor?.store_name || 'N/A' }}</span>
                </div>
                <div v-if="product.type" class="flex justify-between py-3 border-b border-gray-200">
                  <span class="font-medium text-gray-700">Type</span>
                  <span class="text-gray-900 capitalize">{{ product.type }}</span>
                </div>
                <div v-if="product.is_virtual" class="flex justify-between py-3 border-b border-gray-200">
                  <span class="font-medium text-gray-700">Product Type</span>
                  <span class="text-gray-900">Virtual Product</span>
                </div>
              </div>

              <!-- Reviews -->
              <div v-if="activeTab === 'reviews'" id="reviews">
                <!-- Ratings Overview: Store + Product side by side -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-10">
                  <!-- Store Rating Card -->
                  <div v-if="product.vendor?.store_name" class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-500 via-violet-500 to-purple-600 p-6 text-white shadow-xl">
                    <div class="absolute top-0 right-0 w-32 h-32 bg-white/10 rounded-full -translate-y-1/2 translate-x-1/2"></div>
                    <div class="relative">
                      <div class="flex items-center gap-2 mb-2">
                        <i class="bi bi-shop-window text-2xl"></i>
                        <h3 class="text-lg font-bold">Store Rating</h3>
                      </div>
                      <p class="text-white/90 text-sm mb-3">{{ product.vendor.store_name }}</p>
                      <div class="flex items-baseline gap-2 mb-2">
                        <span class="text-4xl font-black">{{ vendorTotalRatings > 0 ? vendorAverageRating.toFixed(1) : '—' }}</span>
                        <span class="text-white/70">/ 5</span>
                      </div>
                      <div class="flex items-center gap-1 mb-2">
                        <i v-for="i in 5" :key="`vs-${i}`" :class="['bi', i <= (vendorTotalRatings > 0 ? Math.round(vendorAverageRating) : 0) ? 'bi-star-fill text-amber-300' : 'bi-star text-white/40']"></i>
                      </div>
                      <p class="text-sm text-white/80">{{ vendorTotalRatings }} {{ vendorTotalRatings === 1 ? 'customer rating' : 'customer ratings' }}</p>
                    </div>
                  </div>

                  <!-- Product Rating Summary -->
                  <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-500 via-orange-500 to-rose-500 p-6 text-white shadow-xl">
                    <div class="absolute bottom-0 left-0 w-32 h-32 bg-white/10 rounded-full translate-y-1/2 -translate-x-1/2"></div>
                    <div class="relative">
                      <div class="flex items-center gap-2 mb-2">
                        <i class="bi bi-box-seam text-2xl"></i>
                        <h3 class="text-lg font-bold">Product Rating</h3>
                      </div>
                      <p class="text-white/90 text-sm mb-3">Customer reviews for this product</p>
                      <div class="flex items-baseline gap-2 mb-2">
                        <span class="text-4xl font-black">{{ props.totalReviews > 0 ? props.averageRating.toFixed(1) : '—' }}</span>
                        <span class="text-white/70">/ 5</span>
                      </div>
                      <div class="flex items-center gap-1 mb-2">
                        <i v-for="i in 5" :key="`ps-${i}`" :class="['bi', i <= (props.totalReviews > 0 ? Math.round(props.averageRating) : 0) ? 'bi-star-fill text-amber-200' : 'bi-star text-white/40']"></i>
                      </div>
                      <p class="text-sm text-white/80">{{ props.totalReviews }} {{ props.totalReviews === 1 ? 'review' : 'reviews' }}</p>
                    </div>
                  </div>
                </div>

                <!-- Product Rating Distribution (bar chart) -->
                <div v-if="props.totalReviews > 0" class="mb-10 p-6 rounded-2xl bg-gray-50/80 border border-gray-200/60">
                  <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="bi bi-bar-chart-fill text-amber-500"></i>
                    Rating Breakdown
                  </h3>
                  <div class="space-y-4">
                    <div v-for="rating in [5, 4, 3, 2, 1]" :key="rating" class="flex items-center gap-4">
                      <span class="text-sm font-bold text-gray-700 w-16 flex items-center gap-1">
                        {{ rating }} <i class="bi bi-star-fill text-amber-500 text-xs"></i>
                      </span>
                      <div class="flex-1 h-4 bg-gray-200 rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-amber-400 to-orange-500 rounded-full transition-all duration-700" :style="{ width: `${getRatingPercentage(rating)}%` }"></div>
                      </div>
                      <span class="text-sm font-bold text-gray-600 w-12 text-right">{{ ratingDistribution[rating] ?? 0 }}</span>
                    </div>
                  </div>
                </div>

                <!-- Reviews List -->
                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                  <i class="bi bi-chat-quote-fill text-amber-500"></i>
                  Customer Reviews
                </h3>
                <div v-if="reviewsList.length > 0" class="space-y-6">
                  <div v-for="review in reviewsList" :key="review.id" class="group bg-white rounded-2xl p-6 border border-gray-200/80 hover:border-amber-200 hover:shadow-lg transition-all duration-300">
                    <div class="flex items-start gap-4">
                      <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 text-white flex items-center justify-center font-black text-xl shadow-md flex-shrink-0 group-hover:scale-105 transition-transform">
                        {{ (review.buyer?.name || 'A').charAt(0).toUpperCase() }}
                      </div>
                      <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between mb-3 flex-wrap gap-2">
                          <div class="flex-1 min-w-0">
                            <div class="font-bold text-gray-900 mb-1" style="font-family: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;">{{ review.buyer?.name || 'Anonymous' }}</div>
                            <div class="flex items-center gap-2 flex-wrap">
                              <div class="flex items-center gap-0.5">
                                <i v-for="i in review.rating" :key="`r-${i}`" class="bi bi-star-fill text-yellow-500 text-sm"></i>
                                <i v-for="i in (5 - review.rating)" :key="`re-${i}`" class="bi bi-star text-gray-300 text-sm"></i>
                              </div>
                              <span v-if="review.is_verified_purchase" class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded-lg flex items-center gap-1 font-semibold">
                                <i class="bi bi-check-circle-fill"></i>
                                Verified Purchase
                              </span>
                            </div>
                          </div>
                          <span class="text-sm text-gray-500 font-medium whitespace-nowrap">{{ new Date(review.created_at).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }) }}</span>
                        </div>
                        <h4 v-if="review.title" class="font-bold text-gray-900 mb-2 text-lg" style="font-family: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;">{{ review.title }}</h4>
                        <p v-if="review.comment" class="text-gray-700 leading-relaxed whitespace-pre-wrap">{{ review.comment }}</p>
                        <!-- Review Images -->
                        <div v-if="review.images && review.images.length > 0" class="mt-4 flex flex-wrap gap-3">
                          <img
                            v-for="(image, imgIndex) in review.images"
                            :key="imgIndex"
                            :src="image.startsWith('http') || image.startsWith('/storage/') ? image : `/storage/${image}`"
                            :alt="`Review image ${imgIndex + 1}`"
                            class="w-24 h-24 sm:w-32 sm:h-32 object-cover rounded-xl border-2 border-gray-200 cursor-pointer hover:opacity-80 hover:border-[#F68B1E] transition-all shadow-md"
                            @click="window.open(image.startsWith('http') || image.startsWith('/storage/') ? image : `/storage/${image}`, '_blank')"
                          />
                        </div>
                      </div>
                    </div>
                  </div>
                  
                  <!-- Pagination -->
                  <div v-if="props.reviews?.links && props.reviews.links.length > 3" class="mt-8 flex justify-center">
                    <div class="flex gap-2 flex-wrap justify-center">
                      <Link
                        v-for="link in props.reviews.links"
                        :key="link.label"
                        :href="link.url || '#'"
                        @click="(e) => { if (!link.url) e.preventDefault() }"
                        :class="[
                          'px-4 py-2 rounded-xl border-2 font-bold transition-all shadow-md',
                          link.url ? 'hover:shadow-lg cursor-pointer' : 'opacity-50 cursor-not-allowed pointer-events-none',
                          link.active
                            ? 'bg-gradient-to-r from-[#F68B1E] to-orange-600 text-white border-[#F68B1E]'
                            : 'bg-white text-gray-700 border-gray-300 hover:border-[#F68B1E] hover:text-[#F68B1E]'
                        ]"
                        v-html="link.label"
                      />
                    </div>
                  </div>
                </div>

                <!-- No Reviews -->
                <div v-else class="text-center py-20 rounded-2xl bg-gradient-to-br from-gray-50 to-amber-50/30 border-2 border-dashed border-amber-200/60">
                  <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-amber-100/80 mb-4">
                    <i class="bi bi-chat-quote text-4xl text-amber-500"></i>
                  </div>
                  <h4 class="text-2xl font-bold text-gray-900 mb-2" style="font-family: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;">No Reviews Yet</h4>
                  <p class="text-gray-600 font-medium max-w-md mx-auto">Be the first to share your experience with this product!</p>
                </div>
              </div>
            </div>
          </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Floating Action Buttons -->
    <div class="fixed bottom-6 right-6 z-50 flex flex-col gap-3">
      <button
        class="w-14 h-14 bg-white rounded-full shadow-lg flex items-center justify-center text-gray-700 hover:bg-gray-50 transition-all border border-gray-200 hover:scale-110 active:scale-95"
        title="Messages"
      >
        <i class="bi bi-chat-dots text-xl"></i>
      </button>
      <button
        class="w-14 h-14 bg-white rounded-full shadow-lg flex items-center justify-center text-gray-700 hover:bg-gray-50 transition-all border border-gray-200 hover:scale-110 active:scale-95"
        title="Feedback"
      >
        <i class="bi bi-chat-left-text text-xl"></i>
      </button>
    </div>

    <!-- Related Products -->
    <section v-if="relatedProducts.length > 0" class="py-8 bg-gray-50">
      <div class="imart-container">
        <div class="flex items-center justify-between mb-6">
          <h2 class="text-2xl font-bold text-gray-900">Related Products</h2>
          <Link href="/products" class="text-[#F68B1E] font-semibold hover:underline flex items-center gap-2">
            View All <i class="bi bi-arrow-right"></i>
          </Link>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-4">
          <Link v-for="p in relatedProducts" :key="p.id" :href="p.sponsored_id ? `/go/sponsored/${p.sponsored_id}` : `/products/${p.slug || p.id}`" class="bg-white rounded-lg shadow-md hover:shadow-xl transition-all overflow-hidden border border-gray-200 group relative">
            <div class="aspect-square overflow-hidden bg-gray-100 relative">
              <img :src="p.image || getThumbnailImageUrl(p.images?.[0])" :alt="p.name" class="w-full h-full object-cover group-hover:scale-105 transition-transform" />
              <div v-if="p.is_sponsored" class="absolute top-2 left-2 z-10 bg-indigo-600 text-white px-2 py-0.5 rounded text-xs font-medium flex items-center gap-1">
                <i class="bi bi-megaphone-fill text-[10px]"></i> Sponsored
              </div>
            </div>
            <div class="p-3">
              <div class="font-medium text-sm text-gray-900 line-clamp-2 mb-2">{{ p.name }}</div>
              <div class="text-lg font-bold text-[#F68B1E]">{{ formatCurrency(p.price_min ?? p.sale_price ?? p.price) }}</div>
            </div>
          </Link>
        </div>
      </div>
    </section>

    <!-- Footer -->
    <footer class="imart-footer mt-14 bg-gray-900 text-gray-200">
      <div class="imart-container py-16 md:py-20">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">
          <div>
            <div class="flex items-center gap-3">
              <img :src="logoSrc" alt="iMart Logo" class="h-10 w-auto object-contain" />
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
              <Link href="#" class="footer-link">Terms &amp; Conditions</Link>
              <Link href="#" class="footer-link">Privacy Policy</Link>
    </div>
          </div>
          <div>
            <h4 class="text-white font-extrabold tracking-tight mb-3">Customer Service</h4>
            <div class="space-y-2 text-sm">
              <Link href="#" class="footer-link">Help Center</Link>
              <Link href="#" class="footer-link">Returns &amp; Refunds</Link>
              <Link href="#" class="footer-link">Shipping Info</Link>
              <Link href="#" class="footer-link">Track Order</Link>
            </div>
          </div>
          <div>
            <h4 class="text-white font-extrabold tracking-tight mb-3">Quick Links</h4>
            <div class="space-y-2 text-sm">
              <Link href="/products" class="footer-link">Shop all</Link>
              <Link href="/buyer/jobs" class="footer-link">Jobs</Link>
              <Link href="/vendor/register" class="footer-link">Become a seller</Link>
              <Link href="/logistics/register" class="footer-link">Hire logistics agent</Link>
            </div>
          </div>
        </div>
        <div class="mt-12 pt-10 border-t border-white/10 flex flex-col md:flex-row items-center justify-between gap-3">
          <p class="text-xs text-gray-500">© {{ new Date().getFullYear() }}. All rights reserved.</p>
          <div class="flex items-center gap-3 text-xs text-gray-500">
            <span class="flex items-center gap-2"><i class="bi bi-lock"></i> Secure checkout</span>
            <span class="opacity-40">|</span>
            <span class="flex items-center gap-2"><i class="bi bi-truck"></i> Fast delivery</span>
          </div>
        </div>
      </div>
    </footer>

    <!-- Mobile Bottom Navigation -->
    <nav class="imart-bottomnav md:hidden">
      <Link href="/" class="imart-bottomnav-item">
        <i class="bi bi-house"></i>
        <span>Home</span>
      </Link>
      <Link href="/buyer/jobs" class="imart-bottomnav-item">
        <i class="bi bi-briefcase"></i>
        <span>Jobs</span>
      </Link>
      <Link href="/buyer/profile" class="imart-bottomnav-item">
        <i class="bi bi-person"></i>
        <span>Account</span>
      </Link>
      <Link :href="cartUrl" class="imart-bottomnav-item">
        <i class="bi bi-cart3"></i>
        <span>Cart</span>
        <span v-if="cartCount > 0" class="imart-bottomnav-badge">{{ cartCount }}</span>
      </Link>
    </nav>
  </div>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Poppins:wght@400;500;600;700;800;900&display=swap');
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css');

.imart-bg{ background: linear-gradient(180deg, #fefaf7 0%, #fff5f0 50%, #fff0eb 100%); }
.imart-container{ max-width: 1400px; margin: 0 auto; padding: 0 24px; }
@media (max-width: 640px){ 
  .imart-container{ padding: 0 14px; } 
  .imart-bg{ padding-bottom: calc(92px + env(safe-area-inset-bottom)); }
}

/* Sidebar, Topbar, Header, Footer - Same as Cart Page */
.imart-sidebar{ position: fixed; left: 0; top: 0; bottom: 0; width: 70px; z-index: 100; background: rgba(255,255,255,.85); backdrop-filter: blur(12px); border-right: 1px solid rgba(0,0,0,.08); box-shadow: 4px 0 24px rgba(0,0,0,.08); padding: 20px 0; display: none; flex-direction: column; align-items: center; }
.imart-sidebar-inner{ display: flex; flex-direction: column; align-items: center; gap: 12px; width: 100%; padding: 0 12px; }
.imart-sidebar-icon{ width: 46px; height: 46px; border-radius: 14px; display: grid; place-items: center; background: rgba(255,255,255,.80); border: 1px solid rgba(0,0,0,.06); color: #374151; font-size: 20px; transition: all 180ms ease; box-shadow: 0 4px 12px rgba(0,0,0,.06); }
.imart-sidebar-icon:hover{ background: linear-gradient(135deg, rgba(249,115,22,0.12), rgba(239,68,68,0.10)); border-color: rgba(249,115,22,.25); color: #f97316; transform: translateX(4px) scale(1.05); box-shadow: 0 8px 20px rgba(249,115,22,.25); }
.imart-sidebar-divider{ width: 32px; height: 1px; background: linear-gradient(90deg, rgba(249,115,22,.15), rgba(239,68,68,.15)); margin: 4px 0; }
.imart-sidebar-badge{ position: absolute; top: -4px; right: -4px; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 9999px; background: linear-gradient(135deg, #f97316, #ef4444); color: #fff; font-size: 11px; font-weight: 800; display: flex; align-items: center; justify-content: center; border: 2px solid #fff; box-shadow: 0 2px 8px rgba(0,0,0,.15); }
.imart-sidebar-flyout{ position: absolute; left: calc(100% + 8px); top: 0; width: 320px; max-width: min(320px, calc(100vw - 100px)); background: #fff; border-radius: 12px; box-shadow: 0 18px 40px rgba(0,0,0,.18); border: 1px solid rgba(0,0,0,.08); z-index: 200; overflow: hidden; }
.imart-sidebar-flyout--wide{ width: 280px; max-width: min(280px, calc(100vw - 100px)); }
.imart-sidebar-flyout-header{ display: flex; align-items: center; justify-content: space-between; padding: 12px 14px; border-bottom: 1px solid rgba(0,0,0,.08); background: rgba(255,255,255,.95); }
@media (min-width: 1024px){ .imart-sidebar{ display: flex; } .imart-container{ margin-left: 70px; } }

.imart-topbar{ background: #0b0b0b; color: #fff; font-size: 13px; }
.imart-topbar-inner{ display: grid; grid-template-columns: 1fr auto 1fr; gap: 10px; padding: 6px 0; align-items: center; }
.imart-topbar-left,.imart-topbar-center,.imart-topbar-right{ display:flex; align-items:center; gap:12px; }
.imart-topbar-center{ justify-content:center; }
.imart-topbar-right{ justify-content:flex-end; }
.imart-topbar-item{ display:inline-flex; align-items:center; gap:10px; white-space:nowrap; }
.imart-topbar-link{ transition: color 180ms ease; }
.imart-topbar-link:hover{ color: #f97316; }
.imart-topbar-sep{ opacity:.55; }
.imart-topbar-social{ display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 8px; background: rgba(255,255,255,.10); color: #fff; transition: all 180ms ease; margin-left: 6px; }
.imart-topbar-social:hover{ background: rgba(255,255,255,.18); color: #f97316; transform: translateY(-2px); }

.imart-header{ position: sticky; top: 0; z-index: 50; background: linear-gradient(90deg, #ffb07a 0%, #ff7a62 38%, #ff6a5f 62%, #ff5c57 100%); border-bottom: 1px solid rgba(0,0,0,.08); }
.imart-header-inner{ gap: 14px; align-items: center; padding: 8px 0; }
@media (min-width: 768px){ .imart-header-inner{ display: grid; grid-template-columns: auto 1fr auto; } }
.imart-header-mobile{ display: none; }
.imart-header-mobile-top{ display: none; }
.imart-header-mobile-searchrow{ display: none; }
.imart-search--mobile{ width: 100%; }
@media (max-width: 767px){
  .imart-header-mobile{ display: flex; flex-direction: column; align-items: stretch; gap: 8px; padding: 8px 0; }
  .imart-header-mobile-top{ display: flex; align-items: center; justify-content: space-between; gap: 10px; }
  .imart-header-mobile-searchrow{ display: flex; justify-content: center; }
  .imart-search--mobile{ width: calc(100vw - 28px); max-width: none; }
}
.imart-header.imart-mobile-collapsed .imart-header-mobile{ gap: 0; padding: 6px 0; }
.imart-header.imart-mobile-collapsed .imart-header-mobile-top{ display: none; }
.imart-logo{ display: inline-flex; align-items: center; gap: 10px; }
.imart-logo-img{ height: 40px; width: auto; object-fit: contain; }
.imart-logo-img--mobile{ height: 34px; }
.imart-mobile-toggle{ width: 38px; height: 38px; border-radius: 12px; display: grid; place-items: center; background: rgba(255,255,255,.72); border: 1px solid rgba(0,0,0,.10); font-size: 20px; }
.imart-mobile-catbtn{ height: 38px; padding: 0 10px; border-radius: 12px; display: inline-flex; align-items: center; background: rgba(255,255,255,.55); border: 1px solid rgba(0,0,0,.08); font-weight: 700; color: rgba(17, 24, 39, .75); white-space: nowrap; }
.imart-mobile-catmenu{ position: absolute; top: calc(100% + 10px); right: 0; width: min(360px, calc(100vw - 28px)); max-height: 60vh; overflow: auto; background: rgba(255,255,255,.94); border: 1px solid rgba(0,0,0,.08); border-radius: 14px; box-shadow: 0 22px 56px rgba(0,0,0,.18); padding: 8px; z-index: 60; }
.imart-mobile-catitem{ display: flex; align-items: center; gap: 10px; padding: 10px 10px; border-radius: 12px; font-weight: 600; font-size: 14px; color: #374151; }
.imart-mobile-catitem:hover{ background: #fff3ee; color: #f97316; }
.imart-header-mobile .imart-search-input{ height: 48px; font-size: 14px; padding-left: 18px; padding-right: 54px; background: rgba(255,255,255,.92); border: 1px solid rgba(0,0,0,.10); }
.imart-header-mobile .imart-search-btn{ width: 38px; height: 38px; right: 8px; background: rgba(255,255,255,.98); box-shadow: 0 10px 22px rgba(0,0,0,.12); }
.imart-navlink{ color: #121212; font-weight: 600; }
.imart-navlink:hover{ text-decoration: underline; }
.imart-navpill{ display: inline-flex; align-items: center; gap: 8px; padding: 10px 14px; background: rgba(255,255,255,.75); border-radius: 10px; font-weight: 700; }
.imart-search{ max-width: 720px; margin: 0 auto; position: relative; }
.imart-search-input{ width: 100%; height: 44px; border-radius: 9999px; padding: 0 50px 0 18px; outline: none; border: 1px solid rgba(0,0,0,.1); background: rgba(255,255,255,.85); }
.imart-search-btn{ position: absolute; right: 8px; top: 50%; transform: translateY(-50%); width: 34px; height: 34px; border-radius: 9999px; background: rgba(255,255,255,.92); display: grid; place-items: center; }
.imart-iconbtn{ width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; background: rgba(255,255,255,.72); border: 1px solid rgba(0,0,0,.08); font-size: 18px; }
.imart-iconstack{ display: inline-flex; flex-direction: column; align-items: center; gap: 4px; }
.imart-iconchip{ width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; background: rgba(255,255,255,.72); border: 1px solid rgba(0,0,0,.08); font-size: 18px; }
.imart-iconstack:hover .imart-iconchip{ background: rgba(255,255,255,.86); border-color: rgba(249,115,22,.25); color: #f97316; }
.imart-iconlbl{ font-size: 11px; font-weight: 800; color: rgba(17, 24, 39, .92); line-height: 1; }
.imart-badge{ position: absolute; top: -8px; right: -8px; min-width: 22px; height: 22px; border-radius: 9999px; padding: 0 6px; background: linear-gradient(135deg, #f97316, #ef4444); color: #fff; font-size: 12px; font-weight: 900; display: grid; place-items: center; border: 2px solid rgba(255,255,255,.9); box-shadow: 0 10px 20px rgba(0,0,0,.18); }
.imart-badge--cart{ background: linear-gradient(135deg, #f97316, #ef4444); }
.imart-badge--wish{ background: linear-gradient(135deg, #fb7185, #ef4444); }
.imart-header-left{ display:flex; align-items:center; gap:18px; }
.imart-header-right{ display:flex; align-items:center; gap:14px; justify-content:flex-end; }

.imart-menu{ position: absolute; top: calc(100% + 10px); left: 0; background: #fff; border-radius: 10px; min-width: 240px; box-shadow: 0 18px 40px rgba(0,0,0,.18); border: 1px solid rgba(0,0,0,.08); overflow: hidden; }
.imart-megamenu{ width: 360px; max-width: calc(100vw - 48px); min-width: 360px; }
.imart-megamenu-inner{ display: grid; grid-template-columns: 1fr; max-height: none; }
.imart-megamenu-left{ background: #fff; overflow: hidden; }
.imart-megamenu-left--solo{ border-right: 0; }
.imart-megamenu-cat{ width: 100%; display: flex; align-items: center; gap: 10px; padding: 10px 12px; font-weight: 600; font-size: 14px; color: #6b7280; background: #fff; }
.imart-megamenu-cat:hover{ background: #fff3ee; color: #f97316; }
.imart-menu-wide{ min-width: 320px; left: auto; right: 0; }
.imart-menu-header{ padding: 12px 14px; border-bottom: 1px solid rgba(0,0,0,.06); }
.imart-menu-link{ display:block; padding: 10px 14px; font-weight: 500; color: #6b7280; }
.imart-menu-link:hover{ background: #fff3ee; color: #f97316; }

/* Breadcrumb */
.breadcrumb-section{ background: rgba(255,255,255,.60); padding: 10px 0; border-bottom: 1px solid rgba(249,115,22,.08); }
.breadcrumb-nav{ display: flex; align-items: center; gap: 6px; font-size: 12px; }
.breadcrumb-link{ color: #9ca3af; font-weight: 500; transition: color 160ms ease; }
.breadcrumb-link:hover{ color: #f97316; }
.breadcrumb-sep{ font-size: 10px; color: #d1d5db; }
.breadcrumb-current{ color: #6b7280; font-weight: 600; }

/* Product Layout - Sidebar + Content */
.product-layout{ display: grid; grid-template-columns: 1fr 380px; gap: 24px; margin-bottom: 24px; }
@media (max-width: 1200px){ .product-layout{ grid-template-columns: 1fr 340px; gap: 20px; } }
@media (max-width: 1024px){ .product-layout{ grid-template-columns: 1fr; } }

/* Right Sidebar - Static Product Info */
.product-sidebar{ }
.sidebar-sticky{ position: sticky; top: 100px; background: #fff; border-radius: 12px; border: 1px solid rgba(249,115,22,.12); padding: 24px; box-shadow: 0 2px 8px rgba(249,115,22,.06); max-height: calc(100vh - 120px); overflow-y: auto; }
@media (max-width: 1024px){ 
  .sidebar-sticky{ 
    position: relative; 
    top: 0; 
    max-height: none; 
    padding: 20px; 
    margin-bottom: 20px;
  } 
}
.sidebar-sticky::-webkit-scrollbar{ width: 3px; }
.sidebar-sticky::-webkit-scrollbar-thumb{ background: rgba(249,115,22,.20); border-radius: 9999px; }

.sidebar-section{ padding: 18px 0; border-bottom: 1px solid #f3f4f6; }
.sidebar-section:first-child{ padding-top: 0; }
.sidebar-section:last-child{ border-bottom: none; padding-bottom: 0; }
@media (max-width: 640px){ .sidebar-section{ padding: 16px 0; } }

.sidebar-title{ font-size: 22px; font-weight: 700; color: #1f2937; line-height: 1.3; margin-bottom: 12px; letter-spacing: -0.01em; }
@media (max-width: 640px){ .sidebar-title{ font-size: 19px; } }
.sidebar-meta{ display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
.sidebar-rating{ display: flex; align-items: center; gap: 4px; }
.star-icon{ color: #f97316; font-size: 14px; }
.rating-text{ font-size: 14px; font-weight: 600; color: #374151; margin-left: 4px; }
.review-count{ font-size: 13px; color: #9ca3af; font-weight: 500; }
.sidebar-sku{ font-size: 13px; color: #9ca3af; font-weight: 500; display: flex; align-items: center; gap: 6px; }

.sidebar-label{ font-size: 12px; font-weight: 600; color: #9ca3af; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 10px; }
.sidebar-label-sm{ font-size: 11px; font-weight: 600; color: #9ca3af; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; }

.sidebar-price-wrap{ display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 8px; }
.sidebar-current-price{ font-size: 30px; font-weight: 700; color: #f97316; line-height: 1; }
@media (max-width: 640px){ .sidebar-current-price{ font-size: 25px; } }
.sidebar-original-price{ font-size: 17px; color: #d1d5db; text-decoration: line-through; }
@media (max-width: 640px){ .sidebar-original-price{ font-size: 15px; } }
.sidebar-discount-badge{ background: linear-gradient(135deg, #f97316, #ef4444); color: #fff; padding: 5px 10px; border-radius: 6px; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; }

.sidebar-desc{ font-size: 13px; color: #6b7280; line-height: 1.6; }

.sidebar-attribute{ margin-bottom: 14px; }
.sidebar-attribute:last-child{ margin-bottom: 0; }
.sidebar-selected{ color: #f97316; margin-left: 6px; font-weight: 600; }
.sidebar-options{ display: flex; gap: 6px; flex-wrap: wrap; }
.sidebar-option-btn{ padding: 7px 14px; border-radius: 7px; border: 1.5px solid #e5e7eb; background: #fff; font-weight: 600; font-size: 13px; color: #6b7280; transition: all 160ms ease; }
.sidebar-option-btn:hover{ border-color: #f97316; color: #f97316; }
.sidebar-option-btn.active{ background: #f97316; color: #fff; border-color: #f97316; }
.sidebar-warning{ background: #fef3c7; border: 1px solid #fde68a; border-radius: 7px; padding: 8px 10px; color: #92400e; font-weight: 500; font-size: 12px; display: flex; align-items: center; gap: 6px; margin-top: 10px; }

.sidebar-stock{ display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 7px; font-weight: 600; font-size: 12px; margin-bottom: 12px; }
.sidebar-stock.in-stock{ background: #ecfdf5; color: #059669; }
.sidebar-stock.out-of-stock{ background: #fef2f2; color: #dc2626; }
.sidebar-stock.pending{ background: #fef3c7; color: #d97706; }
.stock-qty{ font-weight: 500; color: inherit; opacity: 0.8; }

.sidebar-quantity{ margin-top: 12px; }
.sidebar-qty-control{ display: flex; align-items: center; border: 1.5px solid #e5e7eb; border-radius: 7px; overflow: hidden; background: #fff; }
.sidebar-qty-btn{ width: 36px; height: 36px; display: grid; place-items: center; background: #fafafa; border: none; color: #6b7280; font-size: 14px; font-weight: 600; transition: all 160ms ease; }
.sidebar-qty-btn:hover:not(:disabled){ background: #f3f4f6; color: #f97316; }
.sidebar-qty-btn:disabled{ opacity: 0.4; cursor: not-allowed; }
.sidebar-qty-input{ width: 55px; text-align: center; border: none; outline: none; font-weight: 600; font-size: 14px; color: #374151; }

.sidebar-btn-primary{ width: 100%; height: 45px; border-radius: 8px; background: linear-gradient(135deg, #f97316, #ef4444); color: #fff; font-weight: 700; font-size: 14px; display: flex; align-items: center; justify-content: center; gap: 6px; transition: all 180ms ease; margin-bottom: 10px; border: none; }
.sidebar-btn-primary:hover:not(:disabled){ transform: translateY(-1px); box-shadow: 0 4px 12px rgba(249,115,22,.25); }
.sidebar-btn-primary:disabled{ opacity: 0.5; cursor: not-allowed; }

.sidebar-actions-grid{ display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
.sidebar-btn-secondary{ height: 40px; border-radius: 7px; border: 1.5px solid #e5e7eb; background: #fff; color: #6b7280; font-weight: 600; font-size: 12px; display: flex; align-items: center; justify-content: center; gap: 5px; transition: all 160ms ease; }
.sidebar-btn-secondary:hover{ border-color: #f97316; color: #f97316; }
.sidebar-btn-secondary.active{ background: #fff7ed; border-color: #f97316; color: #f97316; }

.sidebar-features{ display: flex; flex-direction: column; gap: 10px; }
.sidebar-feature{ display: flex; align-items: center; gap: 8px; font-size: 12px; color: #6b7280; font-weight: 500; }
.sidebar-feature i{ font-size: 16px; color: #f97316; }

.sidebar-vendor{ }
.sidebar-vendor-label{ font-size: 13px; color: #9ca3af; font-weight: 500; display: flex; align-items: center; gap: 8px; margin-bottom: 8px; }
.sidebar-vendor-name{ font-size: 15px; color: #f97316; font-weight: 700; display: flex; align-items: center; justify-content: space-between; transition: color 160ms ease; }
.sidebar-vendor-name:hover{ color: #ea580c; }
.sidebar-vendor-name-static{ font-size: 15px; color: #374151; font-weight: 700; }

/* Right Content Area */
.product-content{ }

.content-images{ background: #fff; border-radius: 12px; border: 1px solid rgba(249,115,22,.12); padding: 24px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(249,115,22,.06); }
@media (max-width: 640px){ .content-images{ padding: 16px; } }
.content-main-image{ position: relative; background: transparent; border-radius: 0; padding: 0; margin-bottom: 16px; }
.main-img{ width: 100%; height: auto; max-height: 360px; object-fit: contain; }
@media (max-width: 640px){ .main-img{ max-height: 260px; } }
.content-discount-badge{ position: absolute; top: 12px; left: 12px; background: linear-gradient(135deg, #f97316, #ef4444); color: #fff; padding: 6px 12px; border-radius: 8px; font-weight: 700; font-size: 12px; display: flex; align-items: center; gap: 5px; box-shadow: 0 3px 10px rgba(249,115,22,.25); z-index: 3; }

/* Image Navigation Arrows */
.image-nav-btn{ position: absolute; top: 50%; transform: translateY(-50%); width: 44px; height: 44px; border-radius: 50%; background: rgba(255,255,255,.92); border: 1px solid rgba(0,0,0,.08); display: grid; place-items: center; color: #374151; font-size: 20px; transition: all 180ms ease; box-shadow: 0 4px 12px rgba(0,0,0,.12); z-index: 10; }
.image-nav-btn:hover{ background: #fff; color: #f97316; border-color: rgba(249,115,22,.30); transform: translateY(-50%) scale(1.08); box-shadow: 0 6px 18px rgba(249,115,22,.25); }
.image-nav-prev{ left: 12px; }
.image-nav-next{ right: 12px; }
@media (max-width: 640px){ .image-nav-btn{ width: 38px; height: 38px; font-size: 18px; } .image-nav-prev{ left: 8px; } .image-nav-next{ right: 8px; } }

.content-thumbnails{ display: flex; gap: 10px; overflow-x: auto; padding-bottom: 6px; }
.content-thumbnails::-webkit-scrollbar{ height: 3px; }
.content-thumbnails::-webkit-scrollbar-thumb{ background: rgba(249,115,22,.20); border-radius: 9999px; }
.content-thumb{ flex-shrink: 0; width: 80px; height: 80px; border-radius: 8px; border: 2px solid rgba(249,115,22,.12); overflow: hidden; background: #fff; transition: all 160ms ease; }
.content-thumb:hover{ border-color: rgba(249,115,22,.30); }
.content-thumb.active{ border-color: #f97316; box-shadow: 0 0 0 2px rgba(249,115,22,.15); }
.content-thumb-img{ width: 100%; height: 100%; object-fit: cover; }

/* Content Tabs */
.content-tabs{ background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 8px rgba(249,115,22,.06); border: 1px solid rgba(249,115,22,.12); margin-bottom: 20px; }
.tabs-header{ display: flex; gap: 3px; background: #fafafa; border-bottom: 1px solid #f3f4f6; padding: 5px; }
.tab-btn{ flex: 1; padding: 10px 16px; border-radius: 7px; font-weight: 600; font-size: 13px; color: #9ca3af; transition: all 160ms ease; }
.tab-btn:hover{ background: #fff; color: #6b7280; }
.tab-btn.active{ background: #fff; color: #f97316; box-shadow: 0 1px 2px rgba(0,0,0,.06); }
.tabs-content{ padding: 24px; }
@media (max-width: 640px){ .tabs-content{ padding: 18px; } }
.tab-panel{ }
.tab-title{ font-size: 18px; font-weight: 700; color: #374151; margin-bottom: 16px; }
@media (max-width: 640px){ .tab-title{ font-size: 16px; } }
.tab-text{ color: #6b7280; line-height: 1.7; white-space: pre-line; font-size: 14px; }

.specs-grid{ display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; }
.spec-row{ display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6; }
.spec-label{ font-weight: 500; color: #9ca3af; font-size: 13px; }
.spec-value{ font-weight: 600; color: #374151; font-size: 13px; }

/* Reviews */
.reviews-summary{ display: grid; grid-template-columns: auto 1fr; gap: 32px; margin-bottom: 24px; padding-bottom: 24px; border-bottom: 1px solid #f3f4f6; }
@media (max-width: 768px){ .reviews-summary{ grid-template-columns: 1fr; gap: 20px; } }
.rating-overview{ background: #fff7ed; border-radius: 12px; padding: 28px; text-align: center; border: 1px solid #fed7aa; }
.average-rating{ font-size: 48px; font-weight: 700; color: #374151; line-height: 1; margin-bottom: 12px; }
.rating-stars{ display: flex; justify-content: center; gap: 3px; margin-bottom: 10px; }
.rating-count{ font-size: 12px; color: #9ca3af; font-weight: 500; }

.rating-distribution{ display: flex; flex-direction: column; gap: 12px; }
.rating-bar-row{ display: flex; align-items: center; gap: 10px; }
.rating-num{ font-size: 12px; font-weight: 600; color: #6b7280; min-width: 45px; display: flex; align-items: center; gap: 3px; }
.rating-bar-bg{ flex: 1; height: 8px; background: #f3f4f6; border-radius: 9999px; overflow: hidden; }
.rating-bar-fill{ height: 100%; background: linear-gradient(90deg, #f97316, #ef4444); border-radius: 9999px; transition: width 600ms ease; }
.rating-count-num{ min-width: 35px; text-align: right; font-size: 12px; font-weight: 600; color: #9ca3af; }

.reviews-list{ display: flex; flex-direction: column; gap: 14px; }
.review-card{ background: #fafafa; border-radius: 10px; padding: 18px; border: 1px solid #f3f4f6; display: flex; gap: 14px; }
.review-avatar{ width: 44px; height: 44px; border-radius: 10px; background: linear-gradient(135deg, #f97316, #ef4444); color: #fff; display: grid; place-items: center; font-weight: 700; font-size: 16px; flex-shrink: 0; }
.review-content{ flex: 1; min-width: 0; }
.review-header{ display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; gap: 10px; }
.reviewer-name{ font-weight: 600; color: #374151; font-size: 14px; margin-bottom: 6px; }
.review-stars{ display: flex; align-items: center; gap: 5px; }
.verified-badge{ background: #ecfdf5; color: #059669; padding: 3px 8px; border-radius: 5px; font-size: 10px; font-weight: 600; display: inline-flex; align-items: center; gap: 3px; }
.review-date{ font-size: 12px; color: #9ca3af; font-weight: 500; }
.review-text{ color: #6b7280; line-height: 1.6; font-size: 13px; }

.no-reviews{ text-align: center; padding: 48px 20px; background: #fafafa; border-radius: 10px; }
.no-reviews-icon{ font-size: 48px; color: #e5e7eb; margin-bottom: 12px; }
.no-reviews-title{ font-size: 18px; font-weight: 700; color: #374151; margin-bottom: 6px; }
.no-reviews-text{ color: #9ca3af; font-size: 13px; }

/* Related Products */
.related-section{ }
.section-header{ display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.section-title{ font-size: 20px; font-weight: 700; color: #374151; }
.section-link{ color: #f97316; font-weight: 600; font-size: 13px; display: flex; align-items: center; }
.section-link:hover{ text-decoration: underline; }
.related-grid{ display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 14px; }
@media (max-width: 640px){ .related-grid{ grid-template-columns: repeat(2, 1fr); gap: 12px; } }
.related-card{ background: #fff; border-radius: 10px; overflow: hidden; border: 1px solid rgba(249,115,22,.12); transition: all 160ms ease; }
.related-card:hover{ transform: translateY(-2px); box-shadow: 0 3px 12px rgba(249,115,22,.12); }
.related-img-wrap{ height: 160px; background: #fafafa; overflow: hidden; }
.related-img{ width: 100%; height: 100%; object-fit: cover; }
.related-info{ padding: 12px; }
.related-name{ font-weight: 600; font-size: 13px; color: #374151; margin-bottom: 8px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.4; }
.related-price{ font-weight: 700; font-size: 15px; color: #f97316; }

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

:global(.footer-link){ color: rgba(209, 213, 219, 0.9); display: inline-block; }
:global(.footer-link:hover){ color: #fff; text-decoration: underline; text-underline-offset: 3px; }

/* Mobile Bottom Nav */
.imart-bottomnav{ display: none; }
@media (max-width: 767px){
  .imart-bottomnav{ position: fixed; left: 0; right: 0; bottom: 0; z-index: 95; background: rgba(255,255,255,.92); backdrop-filter: blur(10px); border-top: 1px solid rgba(0,0,0,.08); display: grid; grid-template-columns: repeat(4, 1fr); padding: 10px 10px 12px; padding-bottom: calc(12px + env(safe-area-inset-bottom)); }
}
.imart-bottomnav-item{ display: grid; place-items: center; gap: 4px; color: #374151; font-weight: 800; font-size: 11px; position: relative; }
.imart-bottomnav-item i{ font-size: 18px; color: #111827; }
.imart-bottomnav-badge{ position: absolute; top: -2px; right: 26%; min-width: 18px; height: 18px; border-radius: 9999px; padding: 0 6px; background: linear-gradient(135deg, #f97316, #ef4444); color: #fff; font-size: 11px; font-weight: 900; display: grid; place-items: center; border: 2px solid rgba(255,255,255,.92); box-shadow: 0 10px 20px rgba(0,0,0,.18); }

/* Mobile Responsive Enhancements */
@media (max-width: 640px) {
  .scrollbar-hide {
    -ms-overflow-style: none;
    scrollbar-width: none;
  }
  .scrollbar-hide::-webkit-scrollbar {
    display: none;
  }
}

/* Slider Styles */
@media (min-width: 1024px) {
  .scrollbar-hide::-webkit-scrollbar {
    width: 4px;
  }
  .scrollbar-hide::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
  }
  .scrollbar-hide::-webkit-scrollbar-thumb {
    background: #F68B1E;
    border-radius: 10px;
  }
  .scrollbar-hide::-webkit-scrollbar-thumb:hover {
    background: #E67A00;
  }
}

/* Description Prose Styles */
.prose {
  color: #374151;
}

.prose p {
  margin-bottom: 1rem;
  line-height: 1.75;
}

.prose strong {
  font-weight: 700;
  color: #111827;
}

.prose h1, .prose h2, .prose h3, .prose h4 {
  font-weight: 700;
  color: #111827;
  margin-top: 1.5rem;
  margin-bottom: 1rem;
}

.prose h1 {
  font-size: 2rem;
}

.prose h2 {
  font-size: 1.5rem;
}

.prose h3 {
  font-size: 1.25rem;
}

.prose ul, .prose ol {
  margin: 1rem 0;
  padding-left: 1.5rem;
}

.prose li {
  margin: 0.5rem 0;
  line-height: 1.75;
}

.prose a {
  color: #F68B1E;
  text-decoration: underline;
  transition: color 0.2s;
}

.prose a:hover {
  color: #E67A00;
}

.prose img {
  max-width: 100%;
  height: auto;
  border-radius: 0.5rem;
  margin: 1rem 0;
}

.prose blockquote {
  border-left: 4px solid #F68B1E;
  padding-left: 1rem;
  margin: 1rem 0;
  font-style: italic;
  color: #6B7280;
}
</style>
