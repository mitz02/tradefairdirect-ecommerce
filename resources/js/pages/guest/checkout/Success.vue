<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import { computed, onMounted } from 'vue'
import { CheckCircle, Package, Mail, Phone, MapPin, Calendar, ShoppingBag, ArrowRight } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

const props = defineProps({
  orders: {
    type: Array,
    default: () => []
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const formatDate = (date) => {
  if (!date) return ''
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}

const totalAmount = computed(() => {
  return props.orders.reduce((sum, order) => sum + (parseFloat(order.total) || 0), 0)
})

const getTrackingUrl = (order) => {
  if (!order.tracking_token || !order.guest_email) return null
  const params = new URLSearchParams({
    token: order.tracking_token,
    email: order.guest_email
  })
  return `/guest/orders/track?${params.toString()}`
}

const copyToClipboard = (text, label) => {
  navigator.clipboard.writeText(text).then(() => {
    toast.success(`${label} copied to clipboard!`)
  }).catch(() => {
    toast.error('Failed to copy')
  })
}

onMounted(() => {
  // Show success message if orders exist
  if (props.orders && props.orders.length > 0) {
    toast.success('Order placed successfully!')
  }
})
</script>

<template>
  <Head title="Order Confirmation" />
  
  <div class="min-h-screen bg-white">
    <!-- Header matching guest checkout -->
    <div class="imart-topbar">
      <div class="imart-container">
        <div class="flex items-center justify-between text-sm text-white/90">
          <div class="flex items-center gap-4">
            <span>Welcome to iMart</span>
            <span>Free shipping on orders over ₦50,000</span>
          </div>
          <div class="flex items-center gap-4">
            <a href="/help" class="hover:text-white transition">Help</a>
            <a href="/contact" class="hover:text-white transition">Contact</a>
          </div>
        </div>
      </div>
    </div>

    <header class="imart-header">
      <div class="imart-container">
        <div class="flex items-center justify-between py-4">
          <Link href="/" class="imart-logo">
            <span class="text-2xl font-bold text-white">iMart</span>
          </Link>
          
          <nav class="hidden md:flex items-center gap-6">
            <Link href="/" class="imart-navlink">Home</Link>
            <Link href="/products" class="imart-navlink">Products</Link>
            <Link href="/categories" class="imart-navlink">Categories</Link>
            <Link href="/about" class="imart-navlink">About</Link>
          </nav>

          <div class="flex items-center gap-4">
            <Link href="/guest/cart" class="imart-iconstack">
              <ShoppingBag class="h-5 w-5" />
              <span class="imart-badge">0</span>
            </Link>
          </div>
        </div>
      </div>
    </header>

    <!-- Success Content -->
    <div class="max-w-4xl mx-auto px-4 py-12">
      <!-- Success Header -->
      <div class="text-center mb-12">
        <div class="inline-flex items-center justify-center w-20 h-20 bg-green-100 rounded-full mb-6">
          <CheckCircle class="w-12 h-12 text-green-600" />
        </div>
        <h1 class="text-4xl font-bold text-gray-900 mb-3">Order Confirmed!</h1>
        <p class="text-lg text-gray-600">
          Thank you for your order. We've received your order and will begin processing it right away.
        </p>
      </div>

      <!-- Orders Summary -->
      <div v-if="orders && orders.length > 0" class="space-y-6 mb-8">
        <div 
          v-for="(order, index) in orders" 
          :key="order.id || index"
          class="bg-white border-2 border-gray-200 rounded-lg p-6 shadow-sm hover:shadow-md transition-shadow"
        >
          <!-- Order Header -->
          <div class="flex items-start justify-between mb-6 pb-6 border-b">
            <div>
              <h2 class="text-xl font-bold text-gray-900 mb-2">Order #{{ order.order_number }}</h2>
              <div class="flex items-center gap-4 text-sm text-gray-600">
                <span class="flex items-center gap-1">
                  <Calendar class="w-4 h-4" />
                  {{ formatDate(order.created_at) }}
                </span>
                <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full font-medium">
                  {{ order.status || 'Processing' }}
                </span>
                <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full font-medium">
                  {{ order.payment_status || 'Paid' }}
                </span>
              </div>
            </div>
            <div class="text-right">
              <p class="text-sm text-gray-600 mb-1">Total Amount</p>
              <p class="text-2xl font-bold text-orange-600">{{ formatCurrency(order.total) }}</p>
            </div>
          </div>

          <!-- Order Items -->
          <div v-if="order.items && order.items.length > 0" class="mb-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-3 uppercase">Order Items</h3>
            <div class="space-y-3">
              <div 
                v-for="(item, itemIndex) in order.items" 
                :key="itemIndex"
                class="flex items-center gap-4 p-3 bg-gray-50 rounded-lg"
              >
                <div class="flex-1">
                  <p class="font-medium text-gray-900">{{ item.product_name || 'Product' }}</p>
                  <p class="text-sm text-gray-600">
                    Quantity: {{ item.quantity }} × {{ formatCurrency(item.unit_price || item.price) }}
                  </p>
                </div>
                <p class="font-semibold text-gray-900">
                  {{ formatCurrency((item.unit_price || item.price) * item.quantity) }}
                </p>
              </div>
            </div>
          </div>

          <!-- Shipping Address -->
          <div v-if="order.shipping_address" class="mb-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-3 uppercase flex items-center gap-2">
              <MapPin class="w-4 h-4" />
              Shipping Address
            </h3>
            <div class="bg-gray-50 rounded-lg p-4">
              <p class="text-gray-900 font-medium mb-1">
                {{ order.shipping_address.first_name }} {{ order.shipping_address.last_name || '' }}
              </p>
              <p class="text-gray-600 text-sm">{{ order.shipping_address.address_line_1 }}</p>
              <p v-if="order.shipping_address.address_line_2" class="text-gray-600 text-sm">
                {{ order.shipping_address.address_line_2 }}
              </p>
              <p class="text-gray-600 text-sm">
                {{ order.shipping_address.city }}, {{ order.shipping_address.state }} {{ order.shipping_address.postal_code }}
              </p>
              <p class="text-gray-600 text-sm">{{ order.shipping_address.country }}</p>
            </div>
          </div>

          <!-- Order Info -->
          <div class="grid md:grid-cols-2 gap-4 mb-6">
            <div v-if="order.guest_email" class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
              <Mail class="w-5 h-5 text-gray-600" />
              <div class="flex-1">
                <p class="text-xs text-gray-600 mb-1">Email</p>
                <p class="text-sm font-medium text-gray-900">{{ order.guest_email }}</p>
              </div>
              <button
                @click="copyToClipboard(order.guest_email, 'Email')"
                class="text-xs text-orange-600 hover:text-orange-700 font-medium"
              >
                Copy
              </button>
            </div>
            <div v-if="order.guest_phone" class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
              <Phone class="w-5 h-5 text-gray-600" />
              <div class="flex-1">
                <p class="text-xs text-gray-600 mb-1">Phone</p>
                <p class="text-sm font-medium text-gray-900">{{ order.guest_phone }}</p>
              </div>
              <button
                @click="copyToClipboard(order.guest_phone, 'Phone')"
                class="text-xs text-orange-600 hover:text-orange-700 font-medium"
              >
                Copy
              </button>
            </div>
          </div>

          <!-- Tracking -->
          <div v-if="getTrackingUrl(order)" class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
            <div class="flex items-start gap-3">
              <Package class="w-5 h-5 text-blue-600 mt-0.5 flex-shrink-0" />
              <div class="flex-1">
                <h3 class="font-semibold text-blue-900 mb-1">Track Your Order</h3>
                <p class="text-sm text-blue-800 mb-3">
                  Use your tracking token and email to track your order status anytime.
                </p>
                <div class="flex flex-wrap gap-2">
                  <Link
                    :href="getTrackingUrl(order)"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm font-medium"
                  >
                    <Package class="w-4 h-4" />
                    Track Order
                  </Link>
                  <button
                    v-if="order.tracking_token"
                    @click="copyToClipboard(order.tracking_token, 'Tracking token')"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-white text-blue-600 border border-blue-300 rounded-lg hover:bg-blue-50 transition-colors text-sm font-medium"
                  >
                    Copy Tracking Token
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Order Summary -->
          <div class="border-t pt-4">
            <div class="space-y-2 text-sm">
              <div class="flex justify-between">
                <span class="text-gray-600">Subtotal</span>
                <span class="text-gray-900 font-medium">{{ formatCurrency(order.subtotal || order.total) }}</span>
              </div>
              <div v-if="order.shipping_cost" class="flex justify-between">
                <span class="text-gray-600">Shipping</span>
                <span class="text-gray-900 font-medium">{{ formatCurrency(order.shipping_cost) }}</span>
              </div>
              <div v-if="order.tax" class="flex justify-between">
                <span class="text-gray-600">Tax</span>
                <span class="text-gray-900 font-medium">{{ formatCurrency(order.tax) }}</span>
              </div>
              <div v-if="order.coupon_discount" class="flex justify-between text-green-600">
                <span>Discount</span>
                <span class="font-medium">-{{ formatCurrency(order.coupon_discount) }}</span>
              </div>
              <div class="flex justify-between pt-2 border-t font-bold text-lg">
                <span class="text-gray-900">Total</span>
                <span class="text-orange-600">{{ formatCurrency(order.total) }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Empty State -->
      <div v-else class="text-center py-12">
        <Package class="w-16 h-16 text-gray-400 mx-auto mb-4" />
        <h2 class="text-2xl font-bold text-gray-900 mb-2">No Orders Found</h2>
        <p class="text-gray-600 mb-6">It seems there are no orders to display.</p>
        <Link
          href="/guest/cart"
          class="inline-flex items-center gap-2 px-6 py-3 bg-orange-600 text-white rounded-lg hover:bg-orange-700 transition-colors font-medium"
        >
          <ShoppingBag class="w-5 h-5" />
          Continue Shopping
        </Link>
      </div>

      <!-- Total Summary -->
      <div v-if="orders && orders.length > 0" class="bg-gradient-to-r from-orange-50 to-orange-100 rounded-lg p-6 mb-8">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm text-gray-600 mb-1">Total Amount for All Orders</p>
            <p class="text-3xl font-bold text-orange-600">{{ formatCurrency(totalAmount) }}</p>
          </div>
          <div class="text-right">
            <p class="text-sm text-gray-600 mb-1">{{ orders.length }} Order{{ orders.length > 1 ? 's' : '' }}</p>
            <p class="text-lg font-semibold text-gray-900">Placed Successfully</p>
          </div>
        </div>
      </div>

      <!-- Next Steps -->
      <div v-if="orders && orders.length > 0" class="bg-white border-2 border-gray-200 rounded-lg p-6">
        <h3 class="text-lg font-bold text-gray-900 mb-4">What's Next?</h3>
        <div class="grid md:grid-cols-3 gap-4">
          <div class="text-center p-4">
            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-3">
              <Mail class="w-6 h-6 text-blue-600" />
            </div>
            <h4 class="font-semibold text-gray-900 mb-1">Confirmation Email</h4>
            <p class="text-sm text-gray-600">Check your email for order confirmation and tracking details.</p>
          </div>
          <div class="text-center p-4">
            <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
              <Package class="w-6 h-6 text-green-600" />
            </div>
            <h4 class="font-semibold text-gray-900 mb-1">Order Processing</h4>
            <p class="text-sm text-gray-600">We'll start processing your order and notify you of updates.</p>
          </div>
          <div class="text-center p-4">
            <div class="w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center mx-auto mb-3">
              <ShoppingBag class="w-6 h-6 text-orange-600" />
            </div>
            <h4 class="font-semibold text-gray-900 mb-1">Delivery</h4>
            <p class="text-sm text-gray-600">Your order will be delivered to your shipping address.</p>
          </div>
        </div>
      </div>

      <!-- Action Buttons -->
      <div v-if="orders && orders.length > 0" class="flex flex-col sm:flex-row gap-4 justify-center mt-8">
        <Link
          href="/"
          class="inline-flex items-center justify-center gap-2 px-8 py-3 bg-orange-600 text-white rounded-lg hover:bg-orange-700 transition-colors font-medium"
        >
          <ShoppingBag class="w-5 h-5" />
          Continue Shopping
        </Link>
        <Link
          v-if="orders[0] && getTrackingUrl(orders[0])"
          :href="getTrackingUrl(orders[0])"
          class="inline-flex items-center justify-center gap-2 px-8 py-3 bg-white text-orange-600 border-2 border-orange-600 rounded-lg hover:bg-orange-50 transition-colors font-medium"
        >
          <Package class="w-5 h-5" />
          Track Orders
        </Link>
      </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white mt-16 py-8">
      <div class="imart-container">
        <div class="text-center">
          <p class="text-gray-400">&copy; {{ new Date().getFullYear() }} iMart. All rights reserved.</p>
        </div>
      </div>
    </footer>
  </div>
</template>

<style scoped>
.imart-topbar {
  background: #1a1a1a;
  padding: 8px 0;
}

.imart-container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 16px;
}

.imart-header {
  background: linear-gradient(90deg, #ffb07a 0%, #ff7a62 38%, #ff6a5f 62%, #ff5c57 100%);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.imart-logo {
  font-size: 24px;
  font-weight: bold;
  color: white;
  text-decoration: none;
  transition: opacity 0.2s;
}

.imart-logo:hover {
  opacity: 0.9;
}

.imart-navlink {
  color: white;
  text-decoration: none;
  font-weight: 500;
  transition: opacity 0.2s;
  padding: 8px 12px;
  border-radius: 4px;
}

.imart-navlink:hover {
  opacity: 0.9;
  background: rgba(255, 255, 255, 0.1);
}

.imart-iconstack {
  position: relative;
  color: white;
  padding: 8px;
  border-radius: 8px;
  transition: background 0.2s;
}

.imart-iconstack:hover {
  background: rgba(255, 255, 255, 0.1);
}

.imart-badge {
  position: absolute;
  top: 0;
  right: 0;
  background: #ef4444;
  color: white;
  font-size: 10px;
  font-weight: bold;
  padding: 2px 6px;
  border-radius: 10px;
  min-width: 18px;
  text-align: center;
}

@media (max-width: 768px) {
  .imart-topbar .flex {
    flex-direction: column;
    gap: 8px;
    text-align: center;
  }

  .imart-header .flex {
    flex-wrap: wrap;
  }

  .imart-navlink {
    display: none;
  }
}
</style>
