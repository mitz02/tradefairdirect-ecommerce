<script setup>
import { ref } from 'vue'
import { Link, router, Head, useForm } from '@inertiajs/vue3'
import { CreditCard, Wallet, Building2, CheckCircle } from 'lucide-vue-next'
import PublicHeader from '@/components/layout/PublicHeader.vue'

const props = defineProps({
  order: {
    type: Object,
    required: true
  },
  logisticsOrder: {
    type: Object,
    required: true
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
  }
})

const paymentForm = useForm({
  payment_method: 'wallet',
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const submitPayment = () => {
  paymentForm.post(`/buyer/orders/${props.order.id}/logistics/${props.logisticsOrder.id}/payment`, {
    preserveScroll: true,
    onSuccess: () => {
      // Redirect handled by controller
    },
    onError: (errors) => {
      if (errors.payment) {
        alert(errors.payment)
      }
    }
  })
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <Head :title="`Payment - Logistics Order #${logisticsOrder.order_number}`" />
    
    <PublicHeader
      :cart-count="cartCount"
      :favorite-count="favoriteCount"
      :favorite-ids="favoriteIds"
      :compare-ids="compareIds"
    />

    <div class="container mx-auto px-4 py-8">
      <div class="max-w-2xl mx-auto">
        <!-- Header -->
        <div class="text-center mb-8">
          <h1 class="text-3xl font-bold mb-2">Complete Payment</h1>
          <p class="text-gray-600">Pay for logistics services</p>
        </div>

        <!-- Order Summary -->
        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
          <h2 class="text-xl font-bold mb-4">Order Summary</h2>
          <div class="space-y-3">
            <div class="flex justify-between">
              <span class="text-gray-600">Order Number</span>
              <span class="font-semibold">{{ order.order_number }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-gray-600">Logistics Order</span>
              <span class="font-semibold">{{ logisticsOrder.order_number }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-gray-600">Logistics Agent</span>
              <span class="font-semibold">{{ logisticsOrder.logistics_name }}</span>
            </div>
            <div class="border-t pt-3 mt-3">
              <div class="flex justify-between mb-2">
                <span class="text-gray-600">Logistics Fee</span>
                <span>{{ formatCurrency(logisticsOrder.negotiated_price) }}</span>
              </div>
              <div class="flex justify-between text-sm text-gray-600 mb-2">
                <span>Platform Fee (10%)</span>
                <span>{{ formatCurrency(logisticsOrder.platform_fee) }}</span>
              </div>
              <div class="flex justify-between text-lg font-bold pt-2 border-t">
                <span>Total</span>
                <span class="text-orange-500">{{ formatCurrency(logisticsOrder.total) }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Payment Method -->
        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
          <h2 class="text-xl font-bold mb-4">Select Payment Method</h2>
          <div class="space-y-3">
            <label class="flex items-center p-4 border-2 rounded-lg cursor-pointer hover:bg-gray-50 transition-colors"
              :class="paymentForm.payment_method === 'wallet' ? 'border-orange-500 bg-orange-50' : 'border-gray-200'">
              <input
                v-model="paymentForm.payment_method"
                type="radio"
                value="wallet"
                class="mr-3"
              />
              <Wallet :size="24" class="mr-3 text-orange-500" />
              <div class="flex-1">
                <p class="font-semibold">Wallet</p>
                <p class="text-sm text-gray-600">Pay from your wallet balance</p>
              </div>
            </label>

            <label class="flex items-center p-4 border-2 rounded-lg cursor-pointer hover:bg-gray-50 transition-colors"
              :class="paymentForm.payment_method === 'bank_transfer' ? 'border-orange-500 bg-orange-50' : 'border-gray-200'">
              <input
                v-model="paymentForm.payment_method"
                type="radio"
                value="bank_transfer"
                class="mr-3"
              />
              <Building2 :size="24" class="mr-3 text-orange-500" />
              <div class="flex-1">
                <p class="font-semibold">Bank Transfer</p>
                <p class="text-sm text-gray-600">Transfer directly to our account</p>
              </div>
            </label>

            <label class="flex items-center p-4 border-2 rounded-lg cursor-pointer hover:bg-gray-50 transition-colors"
              :class="paymentForm.payment_method === 'card' ? 'border-orange-500 bg-orange-50' : 'border-gray-200'">
              <input
                v-model="paymentForm.payment_method"
                type="radio"
                value="card"
                class="mr-3"
              />
              <CreditCard :size="24" class="mr-3 text-orange-500" />
              <div class="flex-1">
                <p class="font-semibold">Debit/Credit Card</p>
                <p class="text-sm text-gray-600">Pay with your card</p>
              </div>
            </label>
          </div>
        </div>

        <!-- Payment Info -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
          <div class="flex items-start gap-3">
            <CheckCircle :size="20" class="text-blue-600 mt-0.5" />
            <div class="text-sm text-blue-800">
              <p class="font-semibold mb-1">Payment Protection</p>
              <p>Your payment will be held securely and released to the logistics agent only after you confirm delivery of your order.</p>
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="flex gap-4">
          <Link
            :href="`/buyer/orders/${order.id}`"
            class="flex-1 px-6 py-3 border border-gray-300 rounded-md hover:bg-gray-50 text-center"
          >
            Cancel
          </Link>
          <button
            @click="submitPayment"
            :disabled="paymentForm.processing"
            class="flex-1 px-6 py-3 bg-orange-500 text-white rounded-md hover:bg-orange-600 disabled:opacity-50"
          >
            {{ paymentForm.processing ? 'Processing...' : `Pay ${formatCurrency(logisticsOrder.total)}` }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

