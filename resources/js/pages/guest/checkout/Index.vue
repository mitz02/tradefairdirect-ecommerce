<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'
import { CreditCard, Truck, MapPin, User, Mail, Phone, Lock, CheckCircle2, ArrowLeft, Shield, CreditCard as CardIcon } from 'lucide-vue-next'
import MapboxLocationAutoMap from '@/components/maps/MapboxLocationAutoMap.vue'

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
  guestSession: {
    type: Object,
    default: () => ({})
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

// Form state
const form = ref({
  email: props.guestSession?.email || '',
  phone: props.guestSession?.phone || '',
  shipping_address: {
    first_name: '',
    street_address: '',
    closest_bus_stop: '',
    address_line_1: '', // area/landmark from Mapbox
    address_line_2: '',
    city: '',
    state: '',
    country: 'Nigeria',
    latitude: null,
    longitude: null,
  },
  billing_address: {
    first_name: '',
    address_line_1: '',
    city: '',
    state: '',
    country: 'Nigeria'
  },
  payment_method: 'flutterwave',
  coupon_code: ''
})

const useBillingAddress = ref(false)
const isSubmitting = ref(false)
const isMobileHeaderCollapsed = ref(false)
const currentStep = ref(1)
const showCouponInput = ref(false)

const updateMobileHeaderCollapsed = () => {
  if (window.innerWidth >= 768) {
    isMobileHeaderCollapsed.value = false
    return
  }
  isMobileHeaderCollapsed.value = window.scrollY > 64
}

const taxRate = computed(() => (props.tax_percentage ?? 7.5) / 100)
const tax = computed(() => props.subtotal * taxRate.value)
const shippingFee = ref(0)
const shippingDistance = ref(null)
const shippingEstimatedTime = ref(null)
const shippingLoading = ref(false)
const shippingError = ref(null)
const total = computed(() => props.subtotal + tax.value + shippingFee.value)
const hasProductsWithoutWeight = computed(() => (props.productsWithoutWeight || []).length > 0)

const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

const calculateShipping = async () => {
  const lat = form.value.shipping_address?.latitude
  const lng = form.value.shipping_address?.longitude
  if (lat == null || lng == null) {
    shippingFee.value = 0
    shippingDistance.value = null
    shippingEstimatedTime.value = null
    shippingError.value = null
    return
  }
  shippingLoading.value = true
  shippingError.value = null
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
      shippingDistance.value = data.distance_km != null ? Number(data.distance_km) : null
      shippingEstimatedTime.value = data.estimated_delivery_time || null
    } else {
      shippingError.value = data.error || data.message || 'Unable to calculate shipping'
      shippingFee.value = 0
      shippingDistance.value = null
      shippingEstimatedTime.value = null
    }
  } catch (e) {
    shippingError.value = 'Failed to calculate shipping. Please try again.'
    shippingFee.value = 0
    shippingDistance.value = null
    shippingEstimatedTime.value = null
  } finally {
    shippingLoading.value = false
  }
}

let shippingDebounce = null
watch(() => [form.value.shipping_address?.latitude, form.value.shipping_address?.longitude], () => {
  clearTimeout(shippingDebounce)
  shippingDebounce = setTimeout(calculateShipping, 400)
}, { deep: true })

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount)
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

const handleSubmit = () => {
  if (isSubmitting.value) return
  if (hasProductsWithoutWeight.value) {
    toast.error('Some products in your cart do not have a weight set. Please remove them or ask the vendor to add weight.')
    return
  }

  // Basic validation
  if (!form.value.email || !form.value.phone) {
    toast.error('Please fill in all required contact information')
    return
  }
  
  if (!form.value.shipping_address.first_name || !form.value.shipping_address.street_address ||
      !form.value.shipping_address.closest_bus_stop ||
      !form.value.shipping_address.city || !form.value.shipping_address.state ||
      !form.value.shipping_address.country) {
    toast.error('Please fill in all required shipping address fields')
    return
  }
  if (form.value.shipping_address.latitude == null || form.value.shipping_address.longitude == null) {
    toast.error('Please select your delivery address from the suggestions (search and click a result)')
    return
  }
  if (shippingError.value) {
    toast.error(shippingError.value)
    return
  }
  
  if (!form.value.payment_method) {
    toast.error('Please select a payment method')
    return
  }
  
  isSubmitting.value = true
  
  const submitData = {
    ...form.value,
    billing_address: useBillingAddress.value ? form.value.billing_address : null
  }

  router.post('/guest/checkout', submitData, {
    onSuccess: (page) => {
      // Success - will redirect to payment page automatically
      // Don't show toast here as we're redirecting
    },
    onError: (errors) => {
      const errorMessage = errors.cart?.[0] ||
                          errors.message || 
                          errors.payment?.[0] || 
                          errors.email?.[0] || 
                          errors.phone?.[0] ||
                          errors.shipping_address?.[0] ||
                          'Please check your form and try again'
      toast.error(errorMessage)
      console.error('Checkout errors:', errors)
    },
    onFinish: () => {
      isSubmitting.value = false
    }
  })
}

onMounted(() => {
  updateMobileHeaderCollapsed()
  window.addEventListener('scroll', updateMobileHeaderCollapsed, { passive: true })
})

onBeforeUnmount(() => {
  window.removeEventListener('scroll', updateMobileHeaderCollapsed)
})
</script>

<template>
  <div class="min-h-screen bg-white">
    <Head title="Checkout - Guest" />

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
              <Link href="/guest/cart" class="imart-iconstack relative" aria-label="Cart">
                <span class="imart-iconchip relative">
                  <i class="bi bi-cart3"></i>
                  <span v-if="cartItems.length > 0" class="imart-badge imart-badge--cart">{{ cartItems.length }}</span>
                </span>
                <span class="imart-iconlbl">Cart</span>
              </Link>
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
              <Link href="/vendor/register" class="imart-navlink">Become a seller</Link>
            </nav>
          </div>

          <div class="imart-header-center">
            <div class="imart-search relative">
              <input 
                class="imart-search-input" 
                type="text" 
                placeholder="Search products, brands..." 
                @keydown.enter="router.visit(`/products?search=${encodeURIComponent($event.target.value)}`)"
              />
              <button 
                type="button" 
                class="imart-search-btn" 
                aria-label="Search"
                @click="router.visit(`/products?search=${encodeURIComponent(document.querySelector('.imart-search-input')?.value || '')}`)"
              >
                <i class="bi bi-search"></i>
              </button>
            </div>
          </div>

          <div class="imart-header-right">
            <Link href="/products" class="imart-navlink hidden lg:inline">Shop</Link>
            <Link href="/guest/cart" class="imart-iconstack relative" aria-label="Cart">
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

    <!-- Checkout Content -->
    <div class="imart-container py-8">
      <!-- Breadcrumb -->
      <div class="breadcrumb">
        <Link href="/guest/cart" class="breadcrumb-link">
          <ArrowLeft class="breadcrumb-icon" />
          <span>Back to Cart</span>
        </Link>
      </div>

      <!-- Page Header -->
      <div class="checkout-header">
        <div>
          <h1 class="checkout-title">Checkout</h1>
          <p class="checkout-subtitle">Complete your order as a guest</p>
        </div>
        <div class="security-badge">
          <Shield class="h-5 w-5" />
          <span>Secure Checkout</span>
        </div>
      </div>

      <!-- Products without weight error -->
      <div v-if="hasProductsWithoutWeight" class="mb-6 rounded-xl border-2 border-amber-200 bg-amber-50 dark:border-amber-800 dark:bg-amber-900/20 px-4 py-4">
        <p class="text-amber-800 dark:text-amber-200 font-medium">
          Shipping cannot be calculated. The following product(s) do not have a weight set: {{ (productsWithoutWeight || []).join(', ') }}.
        </p>
        <p class="text-sm text-amber-700 dark:text-amber-300 mt-1">
          Please remove them from your cart or ask the vendor to add weight to these products before checkout.
        </p>
        <Link href="/guest/cart" class="inline-block mt-3 text-sm font-semibold text-amber-700 dark:text-amber-300 hover:underline">
          Back to cart →
        </Link>
      </div>

      <div class="checkout-grid">
        <!-- Checkout Form -->
        <div class="checkout-form-section">
          <!-- Contact Information -->
          <div class="form-section">
            <div class="form-section-header">
              <div class="form-section-icon">
                <User class="h-5 w-5" />
              </div>
              <div>
                <h2 class="form-section-title">Contact Information</h2>
                <p class="form-section-subtitle">We'll use this to send order updates</p>
              </div>
            </div>
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label">
                  <Mail class="h-4 w-4" />
                  Email *
                </label>
                <input 
                  v-model="form.email" 
                  type="email" 
                  required
                  class="form-input"
                  placeholder="john@example.com"
                />
              </div>
              <div class="form-group">
                <label class="form-label">
                  <Phone class="h-4 w-4" />
                  Phone *
                </label>
                <input 
                  v-model="form.phone" 
                  type="tel" 
                  required
                  class="form-input"
                  placeholder="+234 801 234 5678"
                />
              </div>
            </div>
          </div>

          <!-- Shipping Address -->
          <div class="form-section">
            <div class="form-section-header">
              <div class="form-section-icon">
                <MapPin class="h-5 w-5" />
              </div>
              <div>
                <h2 class="form-section-title">Shipping Address</h2>
                <p class="form-section-subtitle">Where should we deliver your order?</p>
              </div>
            </div>
            <div class="form-grid">
              <div class="form-group form-group-full">
                <label class="form-label">Full Name *</label>
                <input 
                  v-model="form.shipping_address.first_name" 
                  type="text" 
                  required
                  class="form-input"
                  placeholder="John Doe"
                />
              </div>
              <div class="form-group form-group-full">
                <label class="form-label">Delivery Location (auto-detected – click arrow to mark on map)</label>
                <MapboxLocationAutoMap
                  :model-value="form.shipping_address"
                  @update:model-value="form.shipping_address = { ...form.shipping_address, ...$event }"
                />
              </div>
              <div class="form-group form-group-full">
                <label class="form-label">Street Address *</label>
                <input 
                  v-model="form.shipping_address.street_address" 
                  type="text"
                  required
                  class="form-input"
                  placeholder="e.g. 123 Main Street, Block 5"
                />
              </div>
              <div class="form-group form-group-full">
                <label class="form-label">Closest Bus Stop *</label>
                <input 
                  v-model="form.shipping_address.closest_bus_stop" 
                  type="text"
                  required
                  class="form-input"
                  placeholder="e.g. Bus stop near XYZ market"
                />
              </div>
              <div class="form-group">
                <label class="form-label">City *</label>
                <input 
                  v-model="form.shipping_address.city" 
                  type="text" 
                  required
                  class="form-input"
                  placeholder="Lagos"
                />
              </div>
              <div class="form-group">
                <label class="form-label">State *</label>
                <input 
                  v-model="form.shipping_address.state" 
                  type="text" 
                  required
                  class="form-input"
                  placeholder="Lagos"
                />
              </div>
              <div class="form-group">
                <label class="form-label">Country *</label>
                <input 
                  v-model="form.shipping_address.country" 
                  type="text" 
                  required
                  class="form-input"
                  placeholder="Nigeria"
                />
              </div>
            </div>
          </div>

          <!-- Billing Address -->
          <div class="form-section">
            <div class="form-section-header">
              <div class="form-section-icon">
                <CreditCard class="h-5 w-5" />
              </div>
              <div class="form-section-header-content">
                <div>
                  <h2 class="form-section-title">Billing Address</h2>
                  <p class="form-section-subtitle">For payment verification</p>
                </div>
                <label class="billing-toggle">
                  <input 
                    v-model="useBillingAddress" 
                    type="checkbox"
                    class="billing-toggle-input"
                  />
                  <span class="billing-toggle-label">Different from shipping</span>
                </label>
              </div>
            </div>
            <div v-if="useBillingAddress" class="form-grid">
              <div class="form-group form-group-full">
                <label class="form-label">Full Name</label>
                <input 
                  v-model="form.billing_address.first_name" 
                  type="text"
                  class="form-input"
                  placeholder="John Doe"
                />
              </div>
              <div class="form-group form-group-full">
                <label class="form-label">Address</label>
                <input 
                  v-model="form.billing_address.address_line_1" 
                  type="text"
                  class="form-input"
                  placeholder="Street address"
                />
              </div>
              <div class="form-group">
                <label class="form-label">City</label>
                <input 
                  v-model="form.billing_address.city" 
                  type="text"
                  class="form-input"
                />
              </div>
              <div class="form-group">
                <label class="form-label">State</label>
                <input 
                  v-model="form.billing_address.state" 
                  type="text"
                  class="form-input"
                />
              </div>
              <div class="form-group">
                <label class="form-label">Country</label>
                <input 
                  v-model="form.billing_address.country" 
                  type="text"
                  class="form-input"
                />
              </div>
            </div>
            <p v-else class="billing-same-text">
              <CheckCircle2 class="h-4 w-4" />
              Billing address will be the same as shipping address
            </p>
          </div>

          <!-- Payment Method -->
          <div class="form-section">
            <div class="form-section-header">
              <div class="form-section-icon">
                <Lock class="h-5 w-5" />
              </div>
              <div>
                <h2 class="form-section-title">Payment Method</h2>
                <p class="form-section-subtitle">Choose how you want to pay</p>
              </div>
            </div>
            <div class="payment-methods">
              <label class="payment-method" :class="{ 'payment-method-active': form.payment_method === 'flutterwave' }">
                <input 
                  v-model="form.payment_method" 
                  type="radio" 
                  value="flutterwave"
                  class="payment-method-input"
                />
                <div class="payment-method-content">
                  <div class="payment-method-icon">
                    <CardIcon class="h-6 w-6" />
                  </div>
                  <div class="payment-method-details">
                    <div class="payment-method-name">Flutterwave</div>
                    <div class="payment-method-desc">Pay securely with your card, bank transfer, or mobile money</div>
                  </div>
                  <div class="payment-method-check">
                    <CheckCircle2 class="h-5 w-5" />
                  </div>
                </div>
              </label>
              <label class="payment-method" :class="{ 'payment-method-active': form.payment_method === 'stripe' }">
                <input 
                  v-model="form.payment_method" 
                  type="radio" 
                  value="stripe"
                  class="payment-method-input"
                />
                <div class="payment-method-content">
                  <div class="payment-method-icon">
                    <CardIcon class="h-6 w-6" />
                  </div>
                  <div class="payment-method-details">
                    <div class="payment-method-name">Stripe</div>
                    <div class="payment-method-desc">Pay securely with your credit or debit card</div>
                  </div>
                  <div class="payment-method-check">
                    <CheckCircle2 class="h-5 w-5" />
                  </div>
                </div>
              </label>
            </div>
          </div>
        </div>

        <!-- Order Summary -->
        <div class="order-summary-section">
          <div class="order-summary-card">
            <div class="summary-header">
              <h2 class="summary-title">Order Summary</h2>
            </div>
            
            <div class="summary-items">
              <div v-for="item in cartItems" :key="item.product_id" class="summary-item">
                <img 
                  :src="getImageUrl(item.variation?.image || item.product?.images?.[0])" 
                  :alt="item.product?.name"
                  class="summary-item-image"
                />
                <div class="summary-item-details">
                  <div class="summary-item-name">{{ item.product?.name }}</div>
                  <div class="summary-item-meta">Qty: {{ item.quantity }}</div>
                </div>
                <div class="summary-item-price">{{ formatCurrency(item.total_price) }}</div>
              </div>
            </div>

            <div class="summary-divider"></div>

            <div class="summary-totals">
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
                <span class="summary-value">
                  <span v-if="shippingLoading">Calculating...</span>
                  <span v-else>{{ formatCurrency(shippingFee) }}</span>
                </span>
              </div>
              <div v-if="shippingDistance != null" class="summary-row text-sm text-gray-500">
                <span class="summary-label">Distance</span>
                <span class="summary-value">{{ shippingDistance }} km</span>
              </div>
              <div v-if="shippingEstimatedTime" class="summary-row text-sm text-gray-500">
                <span class="summary-label">Est. delivery</span>
                <span class="summary-value">{{ shippingEstimatedTime }}</span>
              </div>
              <div v-if="shippingError" class="summary-row text-sm text-red-600">
                <span class="summary-label"></span>
                <span class="summary-value">{{ shippingError }}</span>
              </div>
              <div class="summary-divider"></div>
              <div class="summary-row summary-row-total">
                <span class="summary-label-total">Total</span>
                <span class="summary-value-total">{{ formatCurrency(total) }}</span>
              </div>
            </div>

            <button 
              @click="handleSubmit"
              :disabled="isSubmitting || hasProductsWithoutWeight"
              class="checkout-submit-btn"
            >
              <Lock class="h-5 w-5" />
              <span v-if="!isSubmitting">Place Order Securely</span>
              <span v-else>Processing...</span>
            </button>
            
            <p class="checkout-guarantee">
              <Shield class="h-4 w-4" />
              <span>Your payment information is secure and encrypted</span>
            </p>

            <!-- Sponsored products strip -->
            <div v-if="sponsoredProducts && sponsoredProducts.length > 0" class="mt-6 pt-6 border-t border-gray-200">
              <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Sponsored</div>
              <div class="flex gap-2 overflow-x-auto pb-2 -mx-1">
                <Link 
                  v-for="p in sponsoredProducts.slice(0, 4)" 
                  :key="p.id" 
                  :href="p.sponsored_id ? `/go/sponsored/${p.sponsored_id}` : `/products/${p.slug || p.id}`"
                  class="flex-shrink-0 w-16 h-16 rounded-lg overflow-hidden border border-gray-200 hover:border-orange-400 transition-colors"
                >
                  <img :src="p.image || '/placeholder-product.jpg'" :alt="p.name" class="w-full h-full object-cover" />
                </Link>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css');

/* Container */
.checkout-container {
  max-width: 1400px;
  margin: 0 auto;
  padding: 24px;
}

@media (max-width: 640px) {
  .checkout-container {
    padding: 16px;
  }
}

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

/* Checkout Header */
.checkout-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 32px;
  gap: 16px;
}

.checkout-title {
  font-size: 32px;
  font-weight: 700;
  color: #111827;
  margin-bottom: 8px;
}

.checkout-subtitle {
  font-size: 16px;
  color: #6b7280;
}

.security-badge {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 16px;
  background: #f0fdf4;
  color: #16a34a;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 600;
}

/* Checkout Grid */
.checkout-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 24px;
}

@media (min-width: 1024px) {
  .checkout-grid {
    grid-template-columns: 1fr 420px;
  }
}

/* Form Section */
.checkout-form-section {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.form-section {
  background: white;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.form-section-header {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  margin-bottom: 24px;
}

.form-section-header-content {
  flex: 1;
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
}

.form-section-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 48px;
  height: 48px;
  border-radius: 12px;
  background: linear-gradient(135deg, #fef3c7, #fde68a);
  color: #f97316;
}

.form-section-title {
  font-size: 20px;
  font-weight: 700;
  color: #111827;
  margin-bottom: 4px;
}

.form-section-subtitle {
  font-size: 14px;
  color: #6b7280;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 16px;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.form-group-full {
  grid-column: 1 / -1;
}

.form-label {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 14px;
  font-weight: 600;
  color: #374151;
}

.form-input {
  width: 100%;
  padding: 12px 16px;
  border: 2px solid #e5e7eb;
  border-radius: 10px;
  background: #f9fafb;
  font-size: 15px;
  transition: all 0.2s;
}

.form-input:focus {
  outline: none;
  border-color: #f97316;
  background: white;
  box-shadow: 0 0 0 4px rgba(249, 115, 22, 0.1);
}

@media (max-width: 768px) {
  .form-grid {
    grid-template-columns: 1fr;
  }
}

/* Billing Toggle */
.billing-toggle {
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
}

.billing-toggle-input {
  width: 18px;
  height: 18px;
  accent-color: #f97316;
  cursor: pointer;
}

.billing-toggle-label {
  font-size: 14px;
  font-weight: 500;
  color: #374151;
  cursor: pointer;
}

.billing-same-text {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 16px;
  background: #f0fdf4;
  color: #16a34a;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 500;
}

/* Payment Methods */
.payment-methods {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.payment-method {
  position: relative;
  cursor: pointer;
}

.payment-method-input {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}

.payment-method-content {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 20px;
  border: 2px solid #e5e7eb;
  border-radius: 12px;
  background: #f9fafb;
  transition: all 0.2s;
}

.payment-method:hover .payment-method-content {
  border-color: #f97316;
  background: #fff7ed;
}

.payment-method-active .payment-method-content {
  border-color: #f97316;
  background: #fff7ed;
  box-shadow: 0 0 0 4px rgba(249, 115, 22, 0.1);
}

.payment-method-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 48px;
  height: 48px;
  border-radius: 10px;
  background: white;
  color: #f97316;
}

.payment-method-details {
  flex: 1;
}

.payment-method-name {
  font-size: 16px;
  font-weight: 600;
  color: #111827;
  margin-bottom: 4px;
}

.payment-method-desc {
  font-size: 14px;
  color: #6b7280;
}

.payment-method-check {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: white;
  color: #f97316;
  opacity: 0;
  transition: opacity 0.2s;
}

.payment-method-active .payment-method-check {
  opacity: 1;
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
  margin-bottom: 24px;
  padding-bottom: 16px;
  border-bottom: 2px solid #f3f4f6;
}

.summary-title {
  font-size: 20px;
  font-weight: 700;
  color: #111827;
}

.summary-items {
  display: flex;
  flex-direction: column;
  gap: 16px;
  margin-bottom: 24px;
  max-height: 300px;
  overflow-y: auto;
}

.summary-item {
  display: flex;
  align-items: center;
  gap: 12px;
}

.summary-item-image {
  width: 60px;
  height: 60px;
  border-radius: 8px;
  object-fit: cover;
  background: #f3f4f6;
}

.summary-item-details {
  flex: 1;
  min-width: 0;
}

.summary-item-name {
  font-size: 14px;
  font-weight: 500;
  color: #111827;
  margin-bottom: 4px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.summary-item-meta {
  font-size: 12px;
  color: #6b7280;
}

.summary-item-price {
  font-size: 14px;
  font-weight: 600;
  color: #111827;
}

.summary-divider {
  height: 1px;
  background: #e5e7eb;
  margin: 16px 0;
}

.summary-totals {
  display: flex;
  flex-direction: column;
  gap: 12px;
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

.checkout-submit-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  width: 100%;
  padding: 16px;
  background: linear-gradient(135deg, #f97316, #ea580c);
  color: white;
  border: none;
  border-radius: 12px;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
  box-shadow: 0 4px 12px rgba(249, 115, 22, 0.3);
}

.checkout-submit-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(249, 115, 22, 0.4);
}

.checkout-submit-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.checkout-guarantee {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  margin-top: 16px;
  padding-top: 16px;
  border-top: 1px solid #e5e7eb;
  font-size: 12px;
  color: #6b7280;
}
</style>
