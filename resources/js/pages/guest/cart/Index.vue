<script setup>
import Button from "@/components/ui/button.vue"
import { Head, router, Link, usePage } from '@inertiajs/vue3'
import { ShoppingCart, Trash2, Plus, Minus, UserPlus, LogIn, ShoppingBag, ArrowLeft, CheckCircle2, Eye } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import { computed, ref, onMounted, onBeforeUnmount } from 'vue'
import QuickViewModal from "@/components/products/QuickViewModal.vue"

const page = usePage()
const logoSrc = computed(() => {
  const base = (import.meta?.env?.BASE_URL || '/')
  const normalized = base.endsWith('/') ? base : `${base}/`
  return `${normalized}images/logo2.png`
})

const props = defineProps({
  cartItems: {
    type: Array,
    default: () => []
  },
  subtotal: {
    type: Number,
    default: 0
  },
  tax_percentage: {
    type: Number,
    default: 7.5
  },
  isGuest: {
    type: Boolean,
    default: true
  },
  featuredProducts: {
    type: Array,
    default: () => []
  },
  sponsoredProducts: {
    type: Array,
    default: () => []
  },
  productsWithoutWeight: {
    type: Array,
    default: () => []
  }
})

// Combine sponsored (first) + featured for "You May Also Like"
const youMayAlsoLikeProducts = computed(() => {
  const sponsored = (props.sponsoredProducts || []).map(p => ({
    ...p,
    price: p.price_min ?? p.price,
    is_sponsored: true,
    vendor: p.vendor && typeof p.vendor === 'object' ? p.vendor : { id: null, store_name: 'N/A' }
  }))
  const featured = (props.featuredProducts || []).map(p => ({
    ...p,
    is_sponsored: false,
    vendor: p.vendor && typeof p.vendor === 'object' ? p.vendor : { id: null, store_name: 'N/A' }
  }))
  const seen = new Set(sponsored.map(p => p.id))
  const filteredFeatured = featured.filter(p => !seen.has(p.id))
  return [...sponsored, ...filteredFeatured].slice(0, 12)
})

// Normalize featured products to ensure vendor is always an object (legacy)
const normalizedFeaturedProducts = computed(() => {
  return props.featuredProducts.map(product => ({
    ...product,
    vendor: product.vendor && typeof product.vendor === 'object' ? product.vendor : {
      id: null,
      store_name: 'N/A',
      store_slug: null,
      address: null
    }
  }))
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount)
}

const taxRate = computed(() => (props.tax_percentage ?? 7.5) / 100)
const tax = computed(() => props.subtotal * taxRate.value)
const shippingFee = ref(0)
const shippingLoading = ref(false)
const shippingError = ref(null)
const shipping = computed(() => shippingFee.value)
const total = computed(() => props.subtotal + tax.value + shippingFee.value)
const hasProductsWithoutWeight = computed(() => (props.productsWithoutWeight || []).length > 0)

const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

const calculateShipping = async (lat, lng) => {
  if (lat == null || lng == null || props.cartItems.length === 0) return
  shippingLoading.value = true
  try {
    const res = await fetch('/guest/shipping/calculate', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': getCsrfToken(),
      },
      body: JSON.stringify({ latitude: Number(lat), longitude: Number(lng) }),
      credentials: 'same-origin',
    })
    const data = await res.json()
    if (res.ok && data.success) {
      shippingFee.value = Number(data.shipping_fee) || 0
      shippingError.value = null
    } else {
      shippingError.value = data.error || 'Unable to calculate shipping'
      shippingFee.value = 0
    }
  } catch (_) {
    shippingFee.value = 0
    shippingError.value = 'Failed to calculate shipping'
  } finally {
    shippingLoading.value = false
  }
}

/** Try browser geolocation first (accurate). Fall back to IP-based location if denied/unavailable. */
const fetchApproximateLocationAndShipping = async () => {
  if (props.cartItems.length === 0) return
  const fallbackToIp = async () => {
    try {
      const res = await fetch('/guest/location/approximate', { credentials: 'same-origin' })
      const data = await res.json()
      if (data.success && data.latitude != null && data.longitude != null) {
        await calculateShipping(data.latitude, data.longitude)
      }
    } catch (_) {
      // Silently fail
    }
  }
  if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(
      async (pos) => {
        await calculateShipping(pos.coords.latitude, pos.coords.longitude)
      },
      () => fallbackToIp(),
      { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 }
    )
  } else {
    await fallbackToIp()
  }
}

const updateQuantity = (index, newQuantity) => {
  if (newQuantity < 1) {
    removeItem(index)
    return
  }
  router.put(`/guest/cart/${index}`, {
    quantity: newQuantity
  }, {
    preserveScroll: true,
  })
}

const removeItem = (index) => {
  if (confirm('Remove this item from cart?')) {
    router.delete(`/guest/cart/${index}`, {
      preserveScroll: true,
    })
  }
}

const clearCart = () => {
  if (confirm('Clear entire cart?')) {
    router.post('/guest/cart/clear', {
      preserveScroll: true,
    })
  }
}

// Header state
const isMobileHeaderCollapsed = ref(false)
const searchQuery = ref('')
const searchSuggestions = ref([])
const showSuggestions = ref(false)
const selectedSuggestionIndex = ref(-1)
const isSearching = ref(false)
let searchDebounceTimer = null

const updateMobileHeaderCollapsed = () => {
  if (window.innerWidth >= 768) {
    isMobileHeaderCollapsed.value = false
    return
  }
  isMobileHeaderCollapsed.value = window.scrollY > 64
}

const fetchSearchSuggestions = async (query) => {
  if (query.length < 3) {
    searchSuggestions.value = []
    showSuggestions.value = false
    isSearching.value = false
    return
  }
  
  if (searchDebounceTimer) {
    clearTimeout(searchDebounceTimer)
  }
  
  searchDebounceTimer = setTimeout(async () => {
    isSearching.value = true
    try {
      const response = await fetch(`/products/autocomplete?q=${encodeURIComponent(query)}`)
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
  }, 300)
}

const handleSearchInput = (event) => {
  const query = event.target.value
  searchQuery.value = query
  selectedSuggestionIndex.value = -1
  fetchSearchSuggestions(query)
}

const handleSearchBlur = () => {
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
  if (!image) return '/placeholder-product.jpg'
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
  return '/placeholder-product.jpg'
}

const formatMoney = (amount) => {
  const n = Number(amount)
  if (Number.isNaN(n)) return String(amount ?? '')
  return `₦${n.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 })}`
}

const currentPath = computed(() => {
  return String(page?.url || (typeof window !== 'undefined' ? window.location.pathname : '/'))
})

const cartRoute = computed(() => '/guest/cart')

// Quick view modal state
const showQuickView = ref(false)
const quickViewProduct = ref(null)

const openQuickView = (product, e) => {
  if (e) {
    e.preventDefault()
    e.stopPropagation()
  }
  quickViewProduct.value = product
  showQuickView.value = true
}

const closeQuickView = () => {
  showQuickView.value = false
  setTimeout(() => {
    quickViewProduct.value = null
  }, 300)
}

const handleCartUpdated = () => {
  // Reload the page to update cart count and items
  router.reload({ only: ['cartItems', 'subtotal'] })
}

const addProductToCart = (product, e) => {
  e.preventDefault()
  e.stopPropagation()
  
  router.post('/guest/cart', {
    product_id: product.id,
    variation_id: null,
    quantity: 1
  }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      toast.success('Item added to cart!', {
        description: `${product.name} has been added to your cart`,
        duration: 3000,
      })
      // Reload the page to update cart count and items
      router.reload({ only: ['cartItems', 'subtotal'] })
    },
    onError: (errors) => {
      toast.error('Failed to add item to cart', {
        description: errors.product?.[0] || 'Please try again',
        duration: 3000,
      })
    }
  })
}

onMounted(() => {
  window.addEventListener('scroll', updateMobileHeaderCollapsed, { passive: true })
  fetchApproximateLocationAndShipping()
})

onBeforeUnmount(() => {
  window.removeEventListener('scroll', updateMobileHeaderCollapsed)
  if (searchDebounceTimer) {
    clearTimeout(searchDebounceTimer)
  }
})
</script>

<template>
  <Head title="Shopping Cart" />
  
  <div class="min-h-screen bg-white">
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
        <!-- Mobile Header -->
        <div class="imart-header-mobile md:hidden">
          <div class="imart-header-mobile-top">
            <div class="flex items-center gap-2">
              <Link href="/" class="imart-logo" aria-label="Home">
                <img :src="logoSrc" alt="Website Logo" class="imart-logo-img imart-logo-img--mobile" onerror="this.src='/images/logo2.png'; this.onerror=null;" />
              </Link>
            </div>
            <div class="flex items-center gap-2">
              <Link :href="cartRoute" class="imart-iconstack relative" aria-label="Cart">
                <span class="imart-iconchip relative">
                  <i class="bi bi-cart3"></i>
                  <span v-if="cartItems.length > 0" class="imart-badge imart-badge--cart">{{ cartItems.length }}</span>
                </span>
                <span class="imart-iconlbl">Cart</span>
              </Link>
            </div>
          </div>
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
                  <img :src="getImageUrl(suggestion.image)" :alt="suggestion.name" class="w-12 h-12 object-cover rounded" />
                  <div class="flex-1 min-w-0">
                    <div class="font-medium text-gray-900 truncate">{{ suggestion.name }}</div>
                    <div class="text-sm text-gray-500">{{ suggestion.vendor }}</div>
                  </div>
                  <div class="text-sm font-semibold text-[#F68B1E]">{{ formatMoney(suggestion.price) }}</div>
                </Link>
              </div>
            </div>
          </div>
        </div>

        <!-- Desktop Header -->
        <div class="imart-header-inner hidden md:grid">
          <div class="imart-header-left">
            <Link href="/" class="imart-logo" aria-label="Home">
              <img :src="logoSrc" alt="Website Logo" class="imart-logo-img" onerror="this.src='/images/logo2.png'; this.onerror=null;" />
            </Link>
            <nav class="hidden lg:flex items-center gap-6 text-[15px]">
              <Link href="/products" class="imart-navlink">Shop</Link>
              <Link href="/buyer/login" class="imart-navlink">Login</Link>
              <Link href="/buyer/register" class="imart-navlink">Register</Link>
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
                  <img :src="getImageUrl(suggestion.image)" :alt="suggestion.name" class="w-12 h-12 object-cover rounded" />
                  <div class="flex-1 min-w-0">
                    <div class="font-medium text-gray-900 truncate">{{ suggestion.name }}</div>
                    <div class="text-sm text-gray-500">{{ suggestion.vendor }}</div>
                  </div>
                  <div class="text-sm font-semibold text-[#F68B1E]">{{ formatMoney(suggestion.price) }}</div>
                </Link>
              </div>
            </div>
          </div>

          <div class="imart-header-right">
            <Link href="/products" class="imart-navlink hidden lg:inline">Shop</Link>
            <Link href="/buyer/login" class="imart-navlink hidden md:inline">Login</Link>
            <Link :href="cartRoute" class="imart-iconstack relative" aria-label="Cart">
              <span class="imart-iconchip relative">
                <i class="bi bi-cart3"></i>
                <span v-if="cartItems.length > 0" class="imart-badge imart-badge--cart">{{ cartItems.length }}</span>
              </span>
              <span class="imart-iconlbl">Cart</span>
            </Link>
          </div>
        </div>
      </div>
    </header>

    <!-- Cart Content -->
    <div class="imart-container py-8">
      <!-- Breadcrumb -->
      <div class="breadcrumb">
        <Link href="/" class="breadcrumb-link">
          <ArrowLeft class="breadcrumb-icon" />
          <span>Continue Shopping</span>
        </Link>
      </div>

      <!-- Page Header -->
      <div class="page-header">
        <div>
          <h1 class="page-title">Shopping Cart</h1>
          <p class="page-subtitle">{{ cartItems.length }} {{ cartItems.length === 1 ? 'item' : 'items' }} in your cart</p>
        </div>
        <div v-if="cartItems.length > 0" class="page-actions">
          <Button variant="outline" @click="clearCart" class="clear-btn">
            <Trash2 class="h-4 w-4 mr-2" />
            Clear Cart
          </Button>
        </div>
      </div>

      <div v-if="cartItems.length > 0" class="cart-grid">
        <!-- Cart Items -->
        <div class="cart-items-section">
          <div class="cart-items-list">
            <div
              v-for="(item, index) in cartItems"
              :key="item.id"
              class="cart-item-card"
            >
              <div class="cart-item-image-wrapper">
                <img
                  :src="getImageUrl(item.variation?.image || item.product?.images?.[0])"
                  :alt="item.product?.name"
                  class="cart-item-image"
                />
              </div>
              <div class="cart-item-details">
                <Link :href="`/products/${item.product?.slug}`" class="cart-item-name">
                  {{ item.product?.name }}
                </Link>
                <div class="cart-item-meta">
                  <span class="cart-item-vendor">
                    <i class="bi bi-shop"></i>
                    {{ item.product?.vendor?.store_name || 'N/A' }}
                  </span>
                  <span class="cart-item-sku">
                    <i class="bi bi-upc-scan"></i>
                    {{ item.variation?.sku || item.product?.sku || 'N/A' }}
                  </span>
                </div>
                <div class="cart-item-price-mobile">
                  <span class="price-total">{{ formatCurrency(item.total_price) }}</span>
                  <span class="price-unit">{{ formatCurrency(item.unit_price) }} each</span>
                </div>
                <div class="cart-item-controls">
                  <div class="quantity-controls">
                    <button
                      @click="updateQuantity(index, item.quantity - 1)"
                      class="quantity-btn"
                      aria-label="Decrease quantity"
                    >
                      <Minus class="h-4 w-4" />
                    </button>
                    <span class="quantity-value">{{ item.quantity }}</span>
                    <button
                      @click="updateQuantity(index, item.quantity + 1)"
                      class="quantity-btn"
                      aria-label="Increase quantity"
                    >
                      <Plus class="h-4 w-4" />
                    </button>
                  </div>
                  <button
                    @click="removeItem(index)"
                    class="remove-btn"
                    aria-label="Remove item"
                  >
                    <Trash2 class="h-4 w-4" />
                    <span class="remove-text">Remove</span>
                  </button>
                </div>
              </div>
              <div class="cart-item-price-desktop">
                <div class="price-total">{{ formatCurrency(item.total_price) }}</div>
                <div class="price-unit">{{ formatCurrency(item.unit_price) }} each</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Order Summary -->
        <div class="order-summary-section">
          <div class="order-summary-card">
            <div class="summary-header">
              <h2 class="summary-title">Order Summary</h2>
              <div class="summary-badge">
                <CheckCircle2 class="h-4 w-4" />
                <span>Secure Checkout</span>
              </div>
            </div>
            
            <div class="summary-content">
              <div class="summary-row">
                <span class="summary-label">Subtotal</span>
                <span class="summary-value">{{ formatCurrency(subtotal) }}</span>
              </div>
              <div class="summary-row">
                <span class="summary-label">Tax ({{ tax_percentage }}%)</span>
                <span class="summary-value">{{ formatCurrency(tax) }}</span>
              </div>
              <div class="summary-row">
                <span class="summary-label">Shipping</span>
                <span class="summary-value summary-value-shipping" :class="{ 'summary-value-free': shipping === 0 }">
                  {{ shippingLoading ? 'Calculating...' : formatCurrency(shipping) }}
                  <button
                    v-if="!shippingLoading && !hasProductsWithoutWeight"
                    type="button"
                    class="shipping-refresh-btn"
                    title="Use my precise location to recalculate"
                    @click="fetchApproximateLocationAndShipping"
                  >
                    ⟳
                  </button>
                </span>
              </div>
              <p v-if="shippingError" class="text-xs text-red-600 mt-1">{{ shippingError }}</p>
              <div class="summary-divider"></div>
              <div class="summary-row summary-row-total">
                <span class="summary-label-total">Total</span>
                <span class="summary-value-total">{{ formatCurrency(total) }}</span>
              </div>
            </div>

            <div v-if="hasProductsWithoutWeight" class="mb-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
              <p class="font-medium">Shipping cannot be calculated. The following product(s) do not have a weight set: {{ (productsWithoutWeight || []).join(', ') }}.</p>
              <p class="mt-1 text-amber-700">Please remove them from your cart or ask the vendor to add weight before checkout.</p>
            </div>

            <div class="summary-actions">
              <Link v-if="!hasProductsWithoutWeight" href="/guest/checkout" class="checkout-btn">
                <ShoppingBag class="h-5 w-5" />
                <span>Proceed to Checkout</span>
              </Link>
              <div v-else class="checkout-btn opacity-60 cursor-not-allowed pointer-events-none">
                <ShoppingBag class="h-5 w-5" />
                <span>Proceed to Checkout (fix products without weight first)</span>
              </div>
              <p class="checkout-note">
                <i class="bi bi-shield-check"></i>
                No account required. Continue as guest.
              </p>
              <div class="auth-options">
                <p class="auth-options-text">Already have an account?</p>
                <div class="auth-buttons">
                  <Link href="/buyer/login" class="auth-btn auth-btn-login">
                    <LogIn class="h-3 w-3" />
                    <span>Login</span>
                  </Link>
                  <Link href="/buyer/register" class="auth-btn auth-btn-register">
                    <UserPlus class="h-3 w-3" />
                    <span>Register</span>
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Empty Cart -->
      <div v-else class="empty-cart">
        <div class="empty-cart-content">
          <div class="empty-cart-icon">
            <ShoppingCart class="h-20 w-20" />
          </div>
          <h3 class="empty-cart-title">Your Cart is Empty</h3>
          <p class="empty-cart-text">Looks like you haven't added anything to your cart yet.</p>
          <Link href="/" class="empty-cart-btn">
            <ArrowLeft class="h-4 w-4" />
            <span>Start Shopping</span>
          </Link>
        </div>
      </div>

      <!-- Featured Products -->
      <section v-if="featuredProducts && featuredProducts.length > 0 && cartItems.length > 0" class="featured-section">
        <div class="featured-header">
          <h2 class="featured-title">You May Also Like</h2>
          <Link href="/products" class="featured-link">
            View All
            <i class="bi bi-arrow-right"></i>
          </Link>
        </div>
        <div class="featured-grid">
          <div 
            v-for="product in normalizedFeaturedProducts" 
            :key="product.id" 
            class="featured-card"
          >
            <Link :href="`/products/${product.slug || product.id}`" class="featured-card-link">
              <div class="featured-image-wrapper">
                <img 
                  :src="getImageUrl(product.image)" 
                  :alt="product.name" 
                  class="featured-image"
                />
                <!-- Hover Overlay with Actions -->
                <div class="featured-overlay">
                  <button
                    @click.stop="openQuickView(product, $event)"
                    class="featured-action-btn featured-quick-view-btn"
                    aria-label="Quick view"
                    title="Quick View"
                  >
                    <Eye class="h-5 w-5" />
                  </button>
                  <button
                    @click.stop="addProductToCart(product, $event)"
                    class="featured-action-btn featured-add-cart-btn"
                    aria-label="Add to cart"
                    title="Add to Cart"
                  >
                    <ShoppingBag class="h-5 w-5" />
                  </button>
                </div>
              </div>
              <div class="featured-content">
                <div class="featured-name flex items-center gap-2">
                  {{ product.name }}
                  <span v-if="product.is_sponsored" class="text-[10px] px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 font-medium">Sponsored</span>
                </div>
                <div class="featured-price">{{ formatCurrency(product.price_min ?? product.sale_price ?? product.price) }}</div>
                <div v-if="product.vendor && product.vendor.store_name" class="featured-vendor">
                  {{ product.vendor.store_name }}
                </div>
              </div>
            </Link>
          </div>
        </div>
        
        <!-- Quick View Modal -->
        <QuickViewModal
          v-if="showQuickView && quickViewProduct"
          :product-id="quickViewProduct.id"
          :product-slug="quickViewProduct.slug || quickViewProduct.id"
          @close="closeQuickView"
          @cart-updated="handleCartUpdated"
        />
      </section>
    </div>
  </div>
</template>

<style scoped>
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css');

/* Header Styles - Matching HomePage2.vue */
.imart-container {
  max-width: 1400px;
  width: 100%;
  margin: 0 auto;
  padding: 0 24px;
}

@media (max-width: 640px) {
  .imart-container {
    padding: 0 14px;
  }
}


.imart-topbar {
  background: #0b0b0b;
  color: #fff;
  font-size: 14px;
}

.imart-topbar-inner {
  display: grid;
  grid-template-columns: 1fr auto 1fr;
  gap: 12px;
  padding: 10px 0;
  align-items: center;
}

.imart-topbar-left,
.imart-topbar-center,
.imart-topbar-right {
  display: flex;
  align-items: center;
  gap: 12px;
}

.imart-topbar-center {
  justify-content: center;
}

.imart-topbar-right {
  justify-content: flex-end;
}

.imart-topbar-item {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  white-space: nowrap;
}

.imart-topbar-link {
  transition: color 180ms ease;
}

.imart-topbar-link:hover {
  color: #f97316;
}

.imart-topbar-sep {
  opacity: 0.55;
}

.imart-topbar-social {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 8px;
  background: rgba(255, 255, 255, 0.1);
  color: #fff;
  transition: all 180ms ease;
  margin-left: 6px;
}

.imart-topbar-social:hover {
  background: rgba(255, 255, 255, 0.18);
  color: #f97316;
  transform: translateY(-2px);
}

.imart-header {
  position: sticky;
  top: 0;
  z-index: 50;
  background: linear-gradient(90deg, #ffb07a 0%, #ff7a62 38%, #ff6a5f 62%, #ff5c57 100%);
  border-bottom: 1px solid rgba(0, 0, 0, 0.08);
}

.imart-header-inner {
  gap: 20px;
  align-items: center;
  padding: 14px 0;
  position: relative;
}

@media (min-width: 768px) {
  .imart-header-inner {
    display: grid;
    grid-template-columns: auto 1fr auto;
  }
}

.imart-header-mobile {
  display: none;
}

.imart-header-mobile-top {
  display: none;
}

.imart-header-mobile-searchrow {
  display: none;
}

.imart-search--mobile {
  width: 100%;
}

@media (max-width: 767px) {
  .imart-header-mobile {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 12px;
    padding: 12px 0;
  }
  .imart-header-mobile-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
  }
  .imart-header-mobile-searchrow {
    display: flex;
    justify-content: center;
  }
  .imart-search--mobile {
    width: calc(100vw - 28px);
    max-width: none;
  }
}

.imart-header.imart-mobile-collapsed .imart-header-mobile {
  gap: 0;
  padding: 10px 0;
}

.imart-header.imart-mobile-collapsed .imart-header-mobile-top {
  display: none;
}

.imart-logo {
  display: inline-flex;
  align-items: center;
  gap: 10px;
}

.imart-logo-img {
  height: 46px;
  width: auto;
  object-fit: contain;
  filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
  transition: transform 0.2s ease;
}

.imart-logo:hover .imart-logo-img {
  transform: scale(1.05);
}

.imart-logo-img--mobile {
  height: 38px;
}

.imart-navlink {
  color: #121212;
  font-weight: 600;
}

.imart-navlink:hover {
  text-decoration: underline;
}

.imart-header-left {
  display: flex;
  align-items: center;
  gap: 18px;
}

.imart-header-right {
  display: flex;
  align-items: center;
  gap: 14px;
  justify-content: flex-end;
}

.imart-search {
  max-width: 720px;
  margin: 0 auto;
  position: relative;
}

.imart-search-input {
  width: 100%;
  height: 44px;
  border-radius: 9999px;
  padding: 0 50px 0 18px;
  outline: none;
  border: 1px solid rgba(0, 0, 0, 0.1);
  background: rgba(255, 255, 255, 0.85);
  transition: border-color 0.2s, box-shadow 0.2s;
}

.imart-search-input:focus {
  border-color: #f97316;
  box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.1);
  background: rgba(255, 255, 255, 0.95);
}

.imart-header-mobile .imart-search-input {
  height: 48px;
  font-size: 14px;
  padding-left: 18px;
  padding-right: 54px;
  background: rgba(255, 255, 255, 0.92);
  border: 1px solid rgba(0, 0, 0, 0.1);
}

.imart-search-btn {
  position: absolute;
  right: 8px;
  top: 50%;
  transform: translateY(-50%);
  width: 34px;
  height: 34px;
  border-radius: 9999px;
  background: rgba(255, 255, 255, 0.92);
  display: grid;
  place-items: center;
  transition: background-color 0.2s;
  cursor: pointer;
  border: none;
  color: #374151;
}

.imart-search-btn:hover {
  background: rgba(249, 115, 22, 0.1);
  color: #f97316;
}

.imart-header-mobile .imart-search-btn {
  width: 38px;
  height: 38px;
  right: 8px;
  background: rgba(255, 255, 255, 0.98);
  box-shadow: 0 10px 22px rgba(0, 0, 0, 0.12);
}

.imart-iconstack {
  display: inline-flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  text-decoration: none;
  color: inherit;
}

.imart-iconchip {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  background: rgba(255, 255, 255, 0.72);
  border: 1px solid rgba(0, 0, 0, 0.08);
  font-size: 18px;
  position: relative;
}

.imart-iconstack:hover .imart-iconchip {
  background: rgba(255, 255, 255, 0.86);
  border-color: rgba(249, 115, 22, 0.25);
  color: #f97316;
}

.imart-iconlbl {
  font-size: 11px;
  font-weight: 800;
  color: rgba(17, 24, 39, 0.92);
  line-height: 1;
}

.imart-badge {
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
  border: 2px solid rgba(255, 255, 255, 0.9);
  box-shadow: 0 10px 20px rgba(0, 0, 0, 0.18);
  animation: imart-badge-pop 420ms ease-out both;
}

@keyframes imart-badge-pop {
  from {
    transform: scale(0.82);
    opacity: 0.75;
  }
  to {
    transform: scale(1);
    opacity: 1;
  }
}

.imart-badge--cart {
  background: linear-gradient(135deg, #f97316, #ef4444);
}

/* Breadcrumb */
.breadcrumb {
  margin-bottom: 24px;
}

.breadcrumb-link {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: #6b7280;
  text-decoration: none;
  font-size: 14px;
  transition: color 0.2s;
}

.breadcrumb-link:hover {
  color: #f97316;
}

.breadcrumb-icon {
  width: 16px;
  height: 16px;
}

/* Page Header */
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 32px;
  gap: 16px;
}

.page-title {
  font-size: 32px;
  font-weight: 700;
  color: #111827;
  margin-bottom: 8px;
}

.page-subtitle {
  font-size: 16px;
  color: #6b7280;
}

.page-actions {
  display: flex;
  gap: 12px;
}

.clear-btn {
  display: flex;
  align-items: center;
}

/* Cart Grid */
.cart-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 24px;
}

@media (min-width: 1024px) {
  .cart-grid {
    grid-template-columns: 1fr 400px;
  }
}

/* Cart Items */
.cart-items-section {
  display: flex;
  flex-direction: column;
}

.cart-items-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.cart-item-card {
  display: grid;
  grid-template-columns: 120px 1fr auto;
  gap: 20px;
  padding: 20px;
  background: white;
  border-radius: 16px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
  transition: all 0.2s;
}

.cart-item-card:hover {
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

@media (max-width: 768px) {
  .cart-item-card {
    grid-template-columns: 100px 1fr;
    gap: 16px;
  }
}

.cart-item-image-wrapper {
  width: 120px;
  height: 120px;
  border-radius: 12px;
  overflow: hidden;
  background: #f3f4f6;
}

@media (max-width: 768px) {
  .cart-item-image-wrapper {
    width: 100px;
    height: 100px;
  }
}

.cart-item-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.cart-item-details {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.cart-item-name {
  font-size: 18px;
  font-weight: 600;
  color: #111827;
  text-decoration: none;
  transition: color 0.2s;
}

.cart-item-name:hover {
  color: #f97316;
}

.cart-item-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
  font-size: 13px;
  color: #6b7280;
}

.cart-item-vendor,
.cart-item-sku {
  display: flex;
  align-items: center;
  gap: 6px;
}

.cart-item-price-mobile {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

@media (min-width: 769px) {
  .cart-item-price-mobile {
    display: none;
  }
}

.cart-item-controls {
  display: flex;
  align-items: center;
  gap: 16px;
  margin-top: auto;
}

.quantity-controls {
  display: flex;
  align-items: center;
  gap: 12px;
  background: #f9fafb;
  border-radius: 10px;
  padding: 4px;
}

.quantity-btn {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  border: none;
  background: white;
  color: #374151;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.2s;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
}

.quantity-btn:hover {
  background: #f97316;
  color: white;
}

.quantity-value {
  min-width: 32px;
  text-align: center;
  font-weight: 600;
  color: #111827;
}

.remove-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 8px 12px;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  background: white;
  color: #ef4444;
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s;
}

.remove-btn:hover {
  background: #fef2f2;
  border-color: #ef4444;
}

.remove-text {
  display: none;
}

@media (min-width: 640px) {
  .remove-text {
    display: inline;
  }
}

.cart-item-price-desktop {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 4px;
}

@media (max-width: 768px) {
  .cart-item-price-desktop {
    display: none;
  }
}

.price-total {
  font-size: 20px;
  font-weight: 700;
  color: #f97316;
}

.price-unit {
  font-size: 13px;
  color: #6b7280;
}

/* Order Summary */
.order-summary-section {
  position: sticky;
  top: 100px;
  height: fit-content;
}

.order-summary-card {
  background: white;
  border-radius: 16px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  padding: 24px;
}

.summary-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
  padding-bottom: 16px;
  border-bottom: 2px solid #f3f4f6;
}

.summary-title {
  font-size: 20px;
  font-weight: 700;
  color: #111827;
}

.summary-badge {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 6px 12px;
  background: #f0fdf4;
  color: #16a34a;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 600;
}

.summary-content {
  display: flex;
  flex-direction: column;
  gap: 16px;
  margin-bottom: 24px;
}

.summary-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.summary-label {
  font-size: 15px;
  color: #6b7280;
}

.summary-value {
  font-size: 15px;
  font-weight: 600;
  color: #111827;
}

.summary-value-free {
  color: #16a34a;
}

.summary-value-shipping {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.shipping-refresh-btn {
  padding: 2px 6px;
  font-size: 14px;
  border: none;
  border-radius: 4px;
  background: #f3f4f6;
  color: #6b7280;
  cursor: pointer;
  transition: all 0.2s;
}
.shipping-refresh-btn:hover {
  background: #e5e7eb;
  color: #f97316;
}

.summary-divider {
  height: 1px;
  background: #e5e7eb;
  margin: 8px 0;
}

.summary-row-total {
  margin-top: 8px;
}

.summary-label-total {
  font-size: 18px;
  font-weight: 700;
  color: #111827;
}

.summary-value-total {
  font-size: 24px;
  font-weight: 700;
  color: #f97316;
}

.summary-actions {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.checkout-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  width: 100%;
  padding: 16px;
  background: linear-gradient(135deg, #f97316, #ea580c);
  color: white;
  border-radius: 12px;
  font-size: 16px;
  font-weight: 600;
  text-decoration: none;
  transition: all 0.2s;
  box-shadow: 0 4px 12px rgba(249, 115, 22, 0.3);
}

.checkout-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(249, 115, 22, 0.4);
}

.checkout-note {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  font-size: 12px;
  color: #6b7280;
  text-align: center;
}

.auth-options {
  padding-top: 16px;
  border-top: 1px solid #e5e7eb;
}

.auth-options-text {
  font-size: 13px;
  color: #6b7280;
  text-align: center;
  margin-bottom: 12px;
}

.auth-buttons {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
}

.auth-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 10px;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 500;
  text-decoration: none;
  transition: all 0.2s;
}

.auth-btn-login {
  border: 1px solid #e5e7eb;
  background: white;
  color: #374151;
}

.auth-btn-login:hover {
  background: #f9fafb;
  border-color: #d1d5db;
}

.auth-btn-register {
  background: #f3f4f6;
  color: #111827;
}

.auth-btn-register:hover {
  background: #e5e7eb;
}

/* Empty Cart */
.empty-cart {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 500px;
  padding: 48px;
}

.empty-cart-content {
  text-align: center;
  max-width: 400px;
}

.empty-cart-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 120px;
  height: 120px;
  border-radius: 50%;
  background: #f3f4f6;
  color: #9ca3af;
  margin-bottom: 24px;
}

.empty-cart-title {
  font-size: 24px;
  font-weight: 700;
  color: #111827;
  margin-bottom: 8px;
}

.empty-cart-text {
  font-size: 16px;
  color: #6b7280;
  margin-bottom: 24px;
}

.empty-cart-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 14px 28px;
  background: linear-gradient(135deg, #f97316, #ea580c);
  color: white;
  border-radius: 12px;
  font-weight: 600;
  text-decoration: none;
  transition: all 0.2s;
  box-shadow: 0 4px 12px rgba(249, 115, 22, 0.3);
}

.empty-cart-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(249, 115, 22, 0.4);
}

/* Featured Section */
.featured-section {
  margin-top: 64px;
  padding-top: 48px;
  border-top: 1px solid #e5e7eb;
}

.featured-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
}

.featured-title {
  font-size: 24px;
  font-weight: 700;
  color: #111827;
}

.featured-link {
  display: flex;
  align-items: center;
  gap: 6px;
  color: #f97316;
  font-weight: 600;
  text-decoration: none;
  transition: gap 0.2s;
}

.featured-link:hover {
  gap: 10px;
}

.featured-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 16px;
}

@media (min-width: 640px) {
  .featured-grid {
    grid-template-columns: repeat(3, 1fr);
  }
}

@media (min-width: 1024px) {
  .featured-grid {
    grid-template-columns: repeat(5, 1fr);
  }
}

.featured-card {
  background: white;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
  transition: all 0.2s;
  position: relative;
  display: flex;
  flex-direction: column;
}

.featured-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
}

.featured-card-link {
  text-decoration: none;
  display: flex;
  flex-direction: column;
  flex: 1;
  color: inherit;
}

.featured-image-wrapper {
  width: 100%;
  aspect-ratio: 1;
  overflow: hidden;
  background: #f3f4f6;
  position: relative;
}

.featured-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.3s;
}

.featured-card:hover .featured-image {
  transform: scale(1.05);
}

.featured-overlay {
  position: absolute;
  inset: 0;
  background: rgba(0, 0, 0, 0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  opacity: 0;
  transition: opacity 0.3s ease;
  backdrop-filter: blur(2px);
}

.featured-card:hover .featured-overlay {
  opacity: 1;
}

.featured-action-btn {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  border: none;
  background: white;
  color: #374151;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.2s;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

.featured-action-btn:hover {
  background: #f97316;
  color: white;
  transform: scale(1.1);
  box-shadow: 0 4px 12px rgba(249, 115, 22, 0.4);
}

.featured-quick-view-btn:hover {
  background: #3b82f6;
  color: white;
}

.featured-content {
  padding: 12px;
}

.featured-name {
  font-size: 14px;
  font-weight: 500;
  color: #111827;
  margin-bottom: 8px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.featured-price {
  font-size: 16px;
  font-weight: 700;
  color: #f97316;
  margin-bottom: 4px;
}

.featured-vendor {
  font-size: 12px;
  color: #6b7280;
}

</style>
