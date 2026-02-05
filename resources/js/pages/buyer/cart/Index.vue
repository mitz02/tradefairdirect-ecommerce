<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'
import axios from 'axios'

const page = usePage()

const props = defineProps({
  cartItems: { type: Array, default: () => [] },
  subtotal: { type: Number, default: 0 },
  addresses: { type: Array, default: () => [] },
  tax_percentage: { type: Number, default: 7.5 },
  selectedAddressId: { type: [Number, String], default: null },
  productsWithoutWeight: { type: Array, default: () => [] },
})

// Bank payment method images - these are in public/images folder
const bankImages = [
  '/images/bank.avif',
  '/images/bank1.avif',
  '/images/bank2.avif',
  '/images/bank3.avif',
]

const form = useForm({
  shipping_address_id: '',
  payment_method: 'wallet',
  coupon_code: '',
})

const couponCode = ref('')
const couponDiscount = ref(0)
const couponMessage = ref('')
const couponApplied = ref(false)
const appliedCoupon = ref(null)
const isApplyingCoupon = ref(false)

const selectedItems = ref([])
const calculatedShipping = ref(0)
const shippingDistance = ref(0)
const shippingEstimatedTime = ref(null)
const shippingError = ref(null)
const isCalculatingShipping = ref(false)

// Initialize selected items (use == for id match to handle number/string from API)
watch(() => props.cartItems, (newItems) => {
  if (newItems.length > 0 && selectedItems.value.length === 0) {
    selectedItems.value = newItems.map(item => item.id)
  } else {
    selectedItems.value = selectedItems.value.filter(id => newItems.some(item => item.id == id))
  }
}, { immediate: true })

const toggleSelectAll = () => {
  if (selectedItems.value.length === props.cartItems.length) {
    selectedItems.value = []
  } else {
    selectedItems.value = props.cartItems.map(item => item.id)
  }
}

const toggleItem = (itemId) => {
  const index = selectedItems.value.indexOf(itemId)
  if (index > -1) {
    selectedItems.value.splice(index, 1)
  } else {
    selectedItems.value.push(itemId)
  }
}

// Flash Sale Countdown Timer System - Initialize refs first
const nowMs = ref(Date.now())
let nowInterval = null

/**
 * Get flash sale end time for a cart item
 * @param {Object} item - Cart item
 * @returns {number|null} - End time in milliseconds or null
 */
const getFlashSaleEndTime = (item) => {
  // Check if product has flash sale data
  const flashSale = item.product?.flash_sale
  if (!flashSale) return null
  
  // Priority 1: Use end_time_timestamp (already in milliseconds)
  if (flashSale.end_time_timestamp) {
    return flashSale.end_time_timestamp
  }
  
  // Priority 2: Parse end_time string to milliseconds
  if (flashSale.end_time) {
    try {
      const endTime = new Date(flashSale.end_time).getTime()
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
 * Check if a flash sale product has expired
 * @param {number} targetMs - End time in milliseconds
 * @returns {boolean} - True if expired, false otherwise
 */
const isFlashSaleExpired = (targetMs) => {
  if (!targetMs || targetMs <= 0) return true
  return targetMs <= nowMs.value
}

/**
 * Check if a cart item is part of a flash sale
 * @param {Object} item - Cart item
 * @returns {boolean} - True if item has active flash sale
 */
const hasFlashSale = (item) => {
  const endTime = getFlashSaleEndTime(item)
  return endTime !== null && !isFlashSaleExpired(endTime)
}

// Improved price calculations for variable products, flash sales, and sale prices
const getSalePrice = (item) => {
  // Flash sale price takes priority
  const flashSale = item.product?.flash_sale
  if (flashSale && hasFlashSale(item)) {
    return flashSale.flash_sale_price || 0
  }
  
  // For variable products: use variation price if available
  if (item.variation) {
    // Use variation sale_price if valid and less than price, otherwise use variation price
    const varSalePrice = item.variation.sale_price
    const varPrice = item.variation.price || 0
    if (varSalePrice && varSalePrice > 0 && varSalePrice < varPrice) {
      return varSalePrice
    }
    return varPrice
  }
  
  // For simple products: use product sale_price if valid and less than price, otherwise use product price
  const productSalePrice = item.product?.sale_price
  const productPrice = item.product?.price || 0
  if (productSalePrice && productSalePrice > 0 && productSalePrice < productPrice) {
    return productSalePrice
  }
  return productPrice
}

const getOriginalPrice = (item) => {
  // Flash sale original price takes priority
  const flashSale = item.product?.flash_sale
  if (flashSale && hasFlashSale(item)) {
    return flashSale.original_price || 0
  }
  
  // For variable products: use variation price
  if (item.variation) {
    return item.variation.price || 0
  }
  
  // For simple products: use product price
  return item.product?.price || 0
}

const getDiscountPercent = (item) => {
  const original = getOriginalPrice(item)
  const sale = getSalePrice(item)
  if (original > sale && original > 0) {
    return Math.round(((original - sale) / original) * 100)
  }
  return 0
}

const getStockStatus = (item) => {
  // For variable products, check variation stock, otherwise check product stock
  const stock = item.variation?.stock_quantity ?? item.product?.stock_quantity ?? 0
  const manageStock = item.variation?.manage_stock !== false && item.product?.manage_stock !== false
  if (manageStock) {
    if (stock === 0) return 'OUT OF STOCK'
    if (stock === 1) return 'ONLY 1 LEFT'
    if (stock <= 5) return 'ALMOST SOLD OUT'
  }
  return null
}

const getVariationInfo = (item) => {
  if (item.variation) {
    const attrs = item.variation.attributes || {}
    const parts = Object.entries(attrs).map(([key, value]) => `${value}`)
    return parts.join(' / ') || 'Standard'
  }
  return 'Standard'
}

const itemsTotal = computed(() => {
  const calculated = selectedItems.value.reduce((sum, itemId) => {
    const item = props.cartItems.find(i => i.id == itemId)
    if (!item) return sum
    const price = getSalePrice(item)
    return sum + (price * item.quantity)
  }, 0)
  if (calculated > 0) return calculated
  if (selectedItems.value.length > 0 && props.cartItems.length > 0) return props.subtotal ?? 0
  return 0
})

const itemsDiscount = computed(() => {
  return selectedItems.value.reduce((sum, itemId) => {
    const item = props.cartItems.find(i => i.id == itemId)
    if (!item) return sum
    const original = getOriginalPrice(item)
    const sale = getSalePrice(item)
    const discount = Math.max(0, original - sale)
    return sum + (discount * item.quantity)
  }, 0)
})

const taxRate = computed(() => (props.tax_percentage ?? 7.5) / 100)
const tax = computed(() => (itemsTotal.value - couponDiscount.value) * taxRate.value)
const shipping = computed(() => calculatedShipping.value)
const total = computed(() => (itemsTotal.value - couponDiscount.value) + tax.value + shipping.value)

// Calculate shipping using address coordinates vs Shipping Settings (shop location) from admin dashboard
const calculateShippingCost = async (latitude, longitude) => {
  if (!latitude || !longitude || selectedItems.value.length === 0) {
    calculatedShipping.value = 0
    shippingDistance.value = 0
    shippingEstimatedTime.value = null
    shippingError.value = null
    return
  }

  isCalculatingShipping.value = true
  shippingError.value = null
  try {
    const response = await axios.post('/buyer/cart/calculate-shipping', {
      latitude,
      longitude,
    })

    if (response.data?.success) {
      calculatedShipping.value = response.data.shipping_cost ?? 0
      shippingDistance.value = response.data.distance_km ?? 0
      shippingEstimatedTime.value = response.data.estimated_delivery_time ?? null
    } else {
      shippingError.value = response.data?.error ?? 'Unable to calculate shipping'
      calculatedShipping.value = 0
      shippingDistance.value = 0
      shippingEstimatedTime.value = null
    }
  } catch (error) {
    const errMsg = error.response?.data?.error ?? error.response?.data?.message ?? 'Unable to calculate shipping'
    shippingError.value = errMsg
    calculatedShipping.value = 0
    shippingDistance.value = 0
    shippingEstimatedTime.value = null
    if (error.response?.status === 422) {
      toast.error(errMsg)
    }
  } finally {
    isCalculatingShipping.value = false
  }
}

const addresses = computed(() => props.addresses || [])

// Watch for selected items changes to recalculate shipping
watch(() => selectedItems.value, (newItems, oldItems) => {
  if (newItems.length !== oldItems?.length && newItems.length > 0) {
    const aid = form.shipping_address_id
    const addr = addresses.value.find(a => a.id == aid)
    if (addr?.latitude && addr?.longitude) {
      calculateShippingCost(addr.latitude, addr.longitude)
    }
  } else if (newItems.length === 0) {
    calculatedShipping.value = 0
    shippingDistance.value = 0
    shippingError.value = null
  }
}, { immediate: false })

// Watch for address selection changes
watch(() => form.shipping_address_id, (newAddressId) => {
  if (newAddressId) {
    const addr = addresses.value.find(a => a.id == newAddressId)
    if (addr?.latitude && addr?.longitude) {
      calculateShippingCost(addr.latitude, addr.longitude)
    } else {
      calculatedShipping.value = 0
      shippingDistance.value = 0
      shippingError.value = addr ? 'This address has no location coordinates. Please edit it and set the location on the map.' : null
    }
  } else {
    calculatedShipping.value = 0
    shippingDistance.value = 0
    shippingError.value = null
  }
})

// Auto-select default address and calculate shipping when cart loads
onMounted(() => {
  const addrs = props.addresses || []
  if (addrs.length > 0) {
    // Prefer newly added address from checkout flow
    if (props.selectedAddressId && addrs.some(a => a.id == props.selectedAddressId)) {
      form.shipping_address_id = String(props.selectedAddressId)
    } else if (!form.shipping_address_id) {
      const defaultAddr = addrs.find(a => a.is_default)
      const addrToSelect = defaultAddr ?? addrs[0]
      form.shipping_address_id = String(addrToSelect.id)
    }
  }
  // Trigger calculation if we have address + items (watch may not fire on initial form set)
  if (form.shipping_address_id && selectedItems.value.length > 0) {
    const addr = addrs.find(a => a.id == form.shipping_address_id)
    if (addr?.latitude && addr?.longitude) {
      calculateShippingCost(addr.latitude, addr.longitude)
    }
  }
})

const formatCurrency = (amount) => {
  const n = Number(amount)
  if (Number.isNaN(n)) return '₦0'
  return `₦${n.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 })}`
}

const getProductImage = (item) => {
  const img = item?.variation?.image || item?.product?.images?.[0]
  if (!img) return '/placeholder-product.jpg'
  if (typeof img === 'string') {
    if (img.startsWith('http') || img.startsWith('/storage/')) return img
    return `/storage/${img}`
  }
  if (typeof img === 'object' && img !== null && img.url) {
    const url = img.url
    if (url.startsWith('http') || url.startsWith('/storage/')) return url
    return `/storage/${url}`
  }
  return '/placeholder-product.jpg'
}

const updateQuantity = (cartId, newQuantity) => {
  if (newQuantity < 1) {
    removeItem(cartId)
    return
  }
  router.put(`/buyer/cart/${cartId}`, { quantity: newQuantity }, { preserveScroll: true })
}

const removeItem = (cartId) => {
  if (confirm('Remove this item from cart?')) {
    router.delete(`/buyer/cart/${cartId}`, { preserveScroll: true })
  }
}

const applyCoupon = async () => {
  if (!couponCode.value.trim()) {
    couponMessage.value = 'Please enter a coupon code'
    return
  }
  isApplyingCoupon.value = true
  couponMessage.value = ''
  try {
    const response = await axios.post('/buyer/cart/validate-coupon', { code: couponCode.value.trim() })
    if (response.data.valid) {
      couponDiscount.value = response.data.discount
      couponApplied.value = true
      appliedCoupon.value = response.data.coupon
      couponMessage.value = response.data.message
      form.coupon_code = couponCode.value.trim()
      toast.success('Coupon applied successfully!')
    } else {
      couponDiscount.value = 0
      couponApplied.value = false
      appliedCoupon.value = null
      couponMessage.value = response.data.message
      form.coupon_code = ''
    }
  } catch (error) {
    couponMessage.value = error.response?.data?.message || 'Failed to validate coupon'
    couponDiscount.value = 0
    couponApplied.value = false
    appliedCoupon.value = null
    form.coupon_code = ''
  } finally {
    isApplyingCoupon.value = false
  }
}

const removeCoupon = () => {
  couponCode.value = ''
  couponDiscount.value = 0
  couponApplied.value = false
  appliedCoupon.value = null
  couponMessage.value = ''
  form.coupon_code = ''
}

const hasProductsWithoutWeight = computed(() => (props.productsWithoutWeight || []).length > 0)

const checkout = () => {
  if (hasProductsWithoutWeight.value) {
    toast.error('Some products in your cart do not have a weight set. Please remove them or ask the vendor to add weight.')
    return
  }
  if (!form.shipping_address_id) {
    toast.error('Please select a shipping address')
    return
  }
  if (selectedItems.value.length === 0) {
    toast.error('Please select at least one item')
    return
  }
  form.post('/buyer/cart/checkout', { preserveScroll: true })
}

// Logo source
const logoSrc = computed(() => {
  const base = (import.meta?.env?.BASE_URL || '/')
  const normalized = base.endsWith('/') ? base : `${base}/`
  return `${normalized}images/logo2.png`
})

// Search state
const searchQuery = ref('')

// Handle search - redirect to products page
const handleSearch = () => {
  if (searchQuery.value.trim()) {
    router.visit(`/products?search=${encodeURIComponent(searchQuery.value.trim())}`)
  } else {
    router.visit('/products')
  }
}

const handleSearchKeydown = (event) => {
  if (event.key === 'Enter') {
    event.preventDefault()
    handleSearch()
  }
}

// Initialize countdown timer system
onMounted(() => {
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
</script>

<template>
  <div style="background: #ffffff; min-height: 100vh;">
    <Head title="Shopping Cart - tradefair-direct.ng" />

    <!-- Header matching homepage2.vue style -->
    <header class="imart-header" data-imart-menu-root="true">
      <div class="imart-container">
        <div class="imart-header-inner hidden md:grid">
          <div class="imart-header-left">
            <Link href="/" class="imart-logo" aria-label="Home">
              <img :src="logoSrc" alt="Website Logo" class="imart-logo-img" />
            </Link>
          </div>

          <div class="imart-header-center">
            <div class="imart-search relative">
              <input 
                class="imart-search-input" 
                type="text" 
                placeholder="Search products, brands..." 
                v-model="searchQuery"
                @keydown="handleSearchKeydown"
              />
              <button 
                type="button" 
                class="imart-search-btn" 
                aria-label="Search"
                @click="handleSearch"
              >
                <i class="bi bi-search"></i>
              </button>
            </div>
          </div>

          <div class="imart-header-right">
            <Link href="/products" class="imart-navlink">Shop</Link>
            <Link href="/buyer/cart" class="imart-iconstack">
              <span class="imart-iconchip relative">
                <i class="bi bi-cart3"></i>
                <span v-if="props.cartItems.length > 0" class="imart-badge imart-badge--cart">{{ props.cartItems.length }}</span>
              </span>
              <span class="imart-iconlbl">Cart</span>
            </Link>
            <Link href="/buyer/dashboard" class="imart-iconstack">
              <span class="imart-iconchip">
                <i class="bi bi-person"></i>
              </span>
              <span class="imart-iconlbl">Account</span>
            </Link>
          </div>
        </div>

        <!-- Mobile header -->
        <div class="imart-header-mobile md:hidden">
          <div class="imart-header-mobile-top">
            <Link href="/" class="imart-logo">
              <img :src="logoSrc" alt="Website Logo" class="imart-logo-img imart-logo-img--mobile" />
            </Link>
            <div class="flex items-center gap-3">
              <Link href="/buyer/cart" class="relative text-2xl text-gray-800">
                <i class="bi bi-cart3"></i>
                <span v-if="props.cartItems.length > 0" class="absolute -top-2 -right-2 bg-orange-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
                  {{ props.cartItems.length }}
                </span>
              </Link>
              <Link href="/buyer/dashboard" class="text-2xl text-gray-800">
                <i class="bi bi-person"></i>
              </Link>
            </div>
          </div>
        </div>
      </div>
    </header>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <div v-if="props.cartItems.length > 0" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-8 space-y-3">
          <div class="bg-white border border-gray-200 rounded-lg px-5 py-3 flex items-center gap-3 shadow-sm">
            <input 
              type="checkbox" 
              :checked="selectedItems.length === props.cartItems.length && props.cartItems.length > 0"
              @change="toggleSelectAll"
              class="w-5 h-5 text-orange-600 border-gray-300 rounded focus:ring-orange-500 cursor-pointer"
            />
            <label class="text-sm font-semibold text-gray-900 cursor-pointer">
              Select all ({{ props.cartItems.length }})
            </label>
          </div>

          <div
            v-for="item in props.cartItems"
            :key="item.id"
            class="bg-white border border-gray-200 rounded-lg p-5 hover:shadow-lg transition-all duration-200"
          >
            <div class="flex gap-4">
              <div class="flex items-start pt-2">
                <input 
                  type="checkbox" 
                  :checked="selectedItems.includes(item.id)"
                  @change="toggleItem(item.id)"
                  class="w-5 h-5 text-orange-600 border-gray-300 rounded focus:ring-orange-500 cursor-pointer"
                />
              </div>

              <Link :href="`/products/${item.product?.slug}`" class="relative w-32 h-32 flex-shrink-0 rounded-lg overflow-hidden border border-gray-200 group">
                <img :src="getProductImage(item)" :alt="item.product?.name" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200" />
                <div v-if="getDiscountPercent(item) > 0" class="absolute top-2 left-2 bg-orange-600 text-white text-xs font-bold px-2 py-1 rounded shadow-lg z-10">
                  -{{ getDiscountPercent(item) }}%
                </div>
                <div v-if="getStockStatus(item)" class="absolute top-2 right-2 bg-red-500 text-white text-xs font-bold px-2 py-1 rounded shadow-lg z-10">
                  {{ getStockStatus(item) }}
                </div>
                <div v-if="hasFlashSale(item)" class="absolute bottom-2 left-2 right-2 bg-red-600 text-white text-xs font-bold px-2 py-1.5 rounded shadow-lg z-10">
                  <div class="flex items-center justify-center gap-1">
                    <i class="bi bi-lightning-charge-fill"></i>
                    <span>{{ formatCountdown(getFlashSaleEndTime(item)) }}</span>
                  </div>
                </div>
              </Link>

              <div class="flex-1 min-w-0">
                <Link :href="`/products/${item.product?.slug}`" class="block mb-2">
                  <h3 class="text-sm font-semibold text-gray-900 line-clamp-2 hover:text-orange-600 transition-colors leading-snug">
                    {{ item.product?.name }}
                  </h3>
                </Link>
                <p class="text-xs text-gray-600 mb-2 font-medium">
                  {{ getVariationInfo(item) }}
                </p>
                
                <!-- Rating -->
                <div v-if="item.product?.average_rating && item.product.average_rating > 0" class="flex items-center gap-1 mb-3">
                  <div class="flex items-center">
                    <i
                      v-for="i in 5"
                      :key="i"
                      :class="[
                        'bi text-xs',
                        i <= Math.round(item.product.average_rating)
                          ? 'bi-star-fill text-yellow-400'
                          : 'bi-star text-gray-300'
                      ]"
                    ></i>
                  </div>
                  <span class="text-xs text-gray-600">
                    {{ item.product.average_rating.toFixed(1) }} ({{ item.product.total_reviews || 0 }})
                  </span>
                </div>
                
                <div class="flex items-baseline gap-2 mb-3">
                  <span class="text-lg font-bold text-orange-600">
                    {{ formatCurrency(getSalePrice(item)) }}
                  </span>
                  <span v-if="getOriginalPrice(item) > getSalePrice(item)" class="text-sm text-gray-400 line-through">
                    {{ formatCurrency(getOriginalPrice(item)) }}
                  </span>
                  <span v-if="getDiscountPercent(item) > 0" class="text-xs font-bold text-red-600 bg-red-50 px-1.5 py-0.5 rounded">
                    -{{ getDiscountPercent(item) }}%
                  </span>
                </div>
                <div class="flex items-center gap-2">
                  <label class="text-xs text-gray-600 font-medium">Qty</label>
                  <select 
                    :value="item.quantity"
                    @change="updateQuantity(item.id, parseInt($event.target.value))"
                    class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:ring-2 focus:ring-orange-500 focus:border-orange-500 bg-white cursor-pointer"
                  >
                    <option v-for="n in 10" :key="n" :value="n">{{ n }}</option>
                  </select>
                </div>
              </div>

              <button 
                type="button" 
                @click="removeItem(item.id)" 
                class="text-gray-400 hover:text-red-600 transition-colors p-2 self-start"
                title="Remove item"
              >
                <i class="bi bi-x-lg text-xl"></i>
              </button>
            </div>
          </div>
        </div>

        <div class="lg:col-span-4">
          <div class="bg-white border border-gray-200 rounded-lg shadow-lg sticky top-24">
            <div class="px-5 py-4 border-b border-gray-200 bg-gray-50">
              <h2 class="text-lg font-bold text-gray-900">Order Summary</h2>
              
              <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                  <span class="text-gray-600">Subtotal</span>
                  <span class="font-semibold">{{ formatCurrency(itemsTotal - couponDiscount) }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600">Tax ({{ tax_percentage }}%)</span>
                  <span class="font-semibold">{{ formatCurrency(tax) }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600">
                    Shipping
                    <span v-if="shippingDistance > 0" class="text-xs text-gray-500">({{ shippingDistance.toFixed(1) }} km)</span>
                    <span v-if="shippingEstimatedTime" class="text-xs text-gray-500 block">Est. {{ shippingEstimatedTime }}</span>
                    <span v-if="isCalculatingShipping" class="ml-1 text-xs text-orange-600">Calculating...</span>
                  </span>
                  <span class="font-semibold">
                    {{ isCalculatingShipping ? '...' : formatCurrency(shipping) }}
                  </span>
                </div>
                <p v-if="shippingError" class="text-xs text-red-600 flex items-center gap-1">
                  <i class="bi bi-exclamation-triangle"></i>
                  {{ shippingError }}
                </p>
                <div v-if="couponDiscount > 0" class="flex justify-between text-green-600">
                  <span>Coupon Discount</span>
                  <span class="font-semibold">-{{ formatCurrency(couponDiscount) }}</span>
                </div>
              </div>
            </div>

            <div class="px-5 py-5 space-y-4">
              <div class="flex justify-between text-sm">
                <span class="text-gray-600">Item(s) total:</span>
                <span class="font-semibold text-gray-900">{{ formatCurrency(itemsTotal.value) }}</span>
              </div>

              <div v-if="itemsDiscount.value > 0 || couponDiscount > 0" class="flex justify-between text-sm">
                <span class="text-gray-600">Item(s) discount:</span>
                <span class="font-semibold text-green-600">-{{ formatCurrency(itemsDiscount.value + couponDiscount) }}</span>
              </div>

              <div class="flex justify-between text-sm">
                <span class="text-gray-600">
                  Tax ({{ tax_percentage }}%):
                </span>
                <span class="font-semibold text-gray-900">{{ formatCurrency(tax) }}</span>
              </div>

              <div class="flex justify-between text-sm">
                <span class="text-gray-600">
                  Shipping
                  <span v-if="shippingDistance > 0" class="text-xs text-gray-500">({{ shippingDistance.toFixed(1) }} km)</span>
                  <span v-if="shippingEstimatedTime" class="text-xs text-gray-500 block">Est. {{ shippingEstimatedTime }}</span>
                  <span v-if="isCalculatingShipping" class="ml-1 text-xs text-orange-600">Calculating...</span>
                </span>
                <span class="font-semibold text-gray-900">
                  {{ isCalculatingShipping ? '...' : formatCurrency(shipping) }}
                </span>
              </div>
              <p v-if="shippingError" class="text-xs text-red-600 flex items-center gap-1">
                <i class="bi bi-exclamation-triangle"></i>
                {{ shippingError }}
              </p>

              <div class="flex justify-between items-center pt-4 border-t-2 border-gray-300">
                <div>
                  <span class="text-lg font-bold text-gray-900 block">Total</span>
                  <span v-if="itemsDiscount.value > 0 || couponDiscount > 0" class="inline-block mt-1 px-2 py-0.5 bg-green-100 text-green-700 text-xs font-bold rounded">
                    Best savings applied
                  </span>
                </div>
                <div class="text-right">
                  <div class="text-2xl font-bold text-orange-600">{{ formatCurrency(total) }}</div>
                </div>
              </div>

              <div v-if="form.errors.cart" class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
                {{ Array.isArray(form.errors.cart) ? form.errors.cart[0] : form.errors.cart }}
              </div>
              <div v-if="hasProductsWithoutWeight" class="mb-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                <p class="font-medium">Shipping cannot be calculated. The following product(s) do not have a weight set: {{ (productsWithoutWeight || []).join(', ') }}.</p>
                <p class="mt-1 text-amber-700">Please remove them from your cart or ask the vendor to add weight.</p>
              </div>
              <button 
                type="button"
                @click="checkout"
                :disabled="form.processing || hasProductsWithoutWeight || !form.shipping_address_id || selectedItems.length === 0 || !!shippingError || isCalculatingShipping"
                class="w-full bg-gradient-to-r from-[#F68B1E] to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white font-bold py-3 px-6 rounded-xl transition-all duration-200 shadow-lg hover:shadow-xl disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
              >
                <i class="bi bi-credit-card-2-front-fill text-lg"></i>
                <span>{{ form.processing ? 'Processing...' : 'Checkout' }}</span>
              </button>

              <p class="text-xs text-gray-500 text-center leading-relaxed">
                Item availability and pricing are not guaranteed until payment is final.
              </p>


              <div class="border-t border-gray-200 pt-4">
                <label class="block text-sm font-semibold text-gray-900 mb-2">
                  <i class="bi bi-ticket-perforated mr-2 text-orange-600"></i>
                  Have a Coupon Code?
                </label>
                <div v-if="!couponApplied" class="flex gap-2">
                  <input
                    v-model="couponCode"
                    type="text"
                    placeholder="Enter coupon code"
                    class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 focus:border-orange-500 bg-white"
                    @keyup.enter="applyCoupon"
                  />
                  <button 
                    type="button" 
                    @click="applyCoupon" 
                    :disabled="isApplyingCoupon || !couponCode.trim()"
                    class="bg-orange-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-orange-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                  >
                    {{ isApplyingCoupon ? 'Applying...' : 'Apply' }}
                  </button>
                </div>
                <div v-else class="bg-green-50 border border-green-200 rounded-lg p-3 flex items-center justify-between">
                  <div>
                    <p class="text-sm font-semibold text-green-800">{{ appliedCoupon?.code }}</p>
                    <p class="text-xs text-green-600">{{ formatCurrency(couponDiscount) }} discount applied</p>
                  </div>
                  <button @click="removeCoupon" class="text-green-600 hover:text-green-800 transition-colors p-1">
                    <i class="bi bi-x-lg"></i>
                  </button>
                </div>
                <p v-if="couponMessage && !couponApplied" class="text-xs text-red-600 mt-1">{{ couponMessage }}</p>
              </div>

              <div class="border-t border-gray-200 pt-4">
                <label class="block text-sm font-semibold text-gray-900 mb-2">
                  <i class="bi bi-geo-alt mr-2"></i>
                  Shipping Address
                </label>
                <select 
                  v-model="form.shipping_address_id" 
                  class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-orange-500 focus:border-orange-500 bg-white"
                  required
                >
                  <option value="">Select delivery address</option>
                  <option v-for="addr in addresses" :key="addr.id" :value="addr.id">
                    {{ addr.label || 'Address' }} – {{ addr.address_line_1 }}, {{ addr.city }}
                  </option>
                </select>
                <p v-if="form.errors.shipping_address_id" class="text-xs text-red-600 mt-1">{{ form.errors.shipping_address_id }}</p>
                <p v-if="shippingError" class="text-xs text-red-600 mt-1 flex items-center gap-1">
                  <i class="bi bi-exclamation-triangle"></i>
                  {{ shippingError }}
                </p>
                <Link 
                  href="/buyer/addresses/create?return_to=checkout" 
                  class="inline-flex items-center gap-1.5 mt-2 text-sm text-orange-600 hover:text-orange-700 font-medium"
                >
                  <i class="bi bi-plus-circle"></i>
                  Add new address
                </Link>
              </div>

              <div class="border-t border-gray-200 pt-4">
                <label class="block text-sm font-semibold text-gray-900 mb-2">
                  <i class="bi bi-credit-card mr-2"></i>
                  Payment Method
                </label>
                <select 
                  v-model="form.payment_method" 
                  class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-orange-500 focus:border-orange-500 bg-white"
                  required
                >
                  <option value="wallet">Wallet</option>
                  <option value="card">Card (Flutterwave)</option>
                  <option value="stripe">Card (Stripe)</option>
                  <option value="bank_transfer">Bank Transfer</option>
                </select>
                <p class="text-xs text-gray-500 mt-1">
                  <span v-if="form.payment_method === 'card'">Secure payment via Flutterwave</span>
                  <span v-else-if="form.payment_method === 'stripe'">Secure payment via Stripe (USD)</span>
                  <span v-else-if="form.payment_method === 'wallet'">Pay using your wallet balance</span>
                  <span v-else>Direct bank transfer</span>
                </p>
              </div>

              <div class="border-t border-gray-200 pt-4">
                <p class="text-xs text-gray-600 mb-4 leading-relaxed">
                  TradFair Direct.Ng is committed to protecting your payment information. We follow PCI DSS standards, use strong encryption, and perform regular reviews of its system to protect your privacy.
                </p>
                
                <div class="mb-4">
                  <p class="text-xs font-semibold text-gray-700 mb-3"> Payment methods:</p>
                  <div class="flex flex-wrap gap-2">
                    <span
                      v-for="(img, index) in bankImages"
                      :key="index"
                      class="bg-white px-2.5 py-1.5 rounded shadow-sm"
                    >
                      <img :src="img" :alt="`Payment method ${index + 1}`" class="h-6 w-auto" />
                    </span>
                  </div>
                </div>

                

                <div class="flex items-center gap-2 mt-4 bg-green-50 border border-green-200 rounded-lg p-3">
                  <i class="bi bi-shield-lock text-green-600 text-lg"></i>
                  <span class="text-xs text-green-800 font-semibold">Secure privacy</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div v-else class="text-center py-20 px-4">
        <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-gray-100 mb-6">
          <i class="bi bi-cart-x text-5xl text-gray-400"></i>
        </div>
        <h3 class="text-2xl font-bold text-gray-900 mb-2">Your Cart is Empty</h3>
        <p class="text-gray-600 mb-8">Add some products to get started!</p>
        <Link href="/" class="inline-flex items-center justify-center px-6 py-3 bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white font-bold rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl">
          <i class="bi bi-arrow-left mr-2"></i>
          Continue Shopping
        </Link>
      </div>
    </div>
  </div>
</template>

<style scoped>
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css');

/* Header styles matching homepage2.vue */
.imart-container{
  max-width: 1400px;
  margin: 0 auto;
  padding: 0 24px;
}
@media (max-width: 640px){
  .imart-container{ padding: 0 14px; }
}

.imart-header{
  position: sticky;
  top: 0;
  z-index: 50;
  background: linear-gradient(90deg, #ffb07a 0%, #ff7a62 38%, #ff6a5f 62%, #ff5c57 100%);
  border-bottom: 1px solid rgba(0,0,0,.08);
  min-height: fit-content;
  height: auto;
}
.imart-header-inner{
  gap: 20px;
  align-items: center;
  padding: 14px 0;
  position: relative;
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
@media (max-width: 767px){
  .imart-header-mobile{
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 12px;
    padding: 12px 0;
  }
  .imart-header-mobile-top{
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
  }
}
.imart-logo{
  display: inline-flex;
  align-items: center;
  gap: 10px;
}
.imart-logo-img{
  height: 46px;
  width: auto;
  object-fit: contain;
}
.imart-logo-img--mobile{
  height: 38px;
}
.imart-navlink{
  color: #121212;
  font-weight: 600;
}
.imart-navlink:hover{ text-decoration: underline; }
.imart-header-left{ 
  display:flex; 
  align-items:center; 
  gap:18px; 
  position: relative;
  z-index: 1;
}
.imart-header-center{
  display: flex;
  justify-content: center;
  align-items: center;
}
.imart-header-right{ 
  display:flex; 
  align-items:center; 
  gap:14px; 
  justify-content:flex-end; 
  position: relative;
  z-index: 1;
}
.imart-search{
  max-width: 720px;
  margin: 0 auto;
  position: relative;
  width: 100%;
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
  border: none;
  color: #374151;
}
.imart-search-btn:hover{
  background: rgba(249, 115, 22, 0.1);
  color: #f97316;
}
.imart-iconstack{
  display: inline-flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  text-decoration: none;
  color: inherit;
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
  position: relative;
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
</style>
