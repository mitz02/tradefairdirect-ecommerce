<script setup>
import { Head } from '@inertiajs/vue3'
import BuyerDashboardLayout from '@/components/layout/buyer/BuyerDashboardLayout.vue'
import { onMounted } from 'vue'

const props = defineProps({
  paymentUrl: {
    type: String,
    required: true
  },
  orders: {
    type: Array,
    default: () => []
  },
  totalAmount: {
    type: Number,
    required: true
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

onMounted(() => {
  // Automatically redirect to Flutterwave payment page
  if (props.paymentUrl) {
    window.location.href = props.paymentUrl
  }
})
</script>

<template>
  <BuyerDashboardLayout>
    <Head title="Payment - Flutterwave Checkout" />
    
    <div class="p-4 lg:p-6">
      <div class="max-w-2xl mx-auto">
        <div class="text-center mb-8">
          <div class="inline-block p-4 bg-orange-100 rounded-full mb-4">
            <svg class="w-16 h-16 text-orange-500 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
          </div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Redirecting to Payment</h1>
          <p class="text-gray-600 dark:text-gray-400">You will be redirected to Flutterwave to complete your payment</p>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6 mb-6">
          <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">Order Summary</h2>
          
          <div class="space-y-3 mb-4">
            <div v-for="order in orders" :key="order.id" class="border-b pb-3 last:border-b-0">
              <div class="flex justify-between items-start">
                <div>
                  <p class="font-semibold text-gray-900 dark:text-white">{{ order.order_number }}</p>
                  <p class="text-sm text-gray-600 dark:text-gray-400">{{ order.items?.length || 0 }} item(s)</p>
                </div>
                <p class="font-semibold text-orange-500">{{ formatCurrency(order.total) }}</p>
              </div>
            </div>
          </div>

          <div class="border-t pt-4">
            <div class="flex justify-between items-center">
              <span class="text-lg font-semibold text-gray-900 dark:text-white">Total Amount</span>
              <span class="text-2xl font-bold text-orange-500">{{ formatCurrency(totalAmount) }}</span>
            </div>
          </div>
        </div>

        <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4 mb-6">
          <div class="flex items-start gap-3">
            <svg class="w-5 h-5 text-blue-500 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
            </svg>
            <div>
              <h3 class="font-semibold text-blue-900 dark:text-blue-100 mb-1">Secure Payment</h3>
              <p class="text-sm text-blue-800 dark:text-blue-200">
                Your payment is processed securely by Flutterwave. You will be redirected to complete the payment.
                If you are not redirected automatically, 
                <a :href="paymentUrl" class="underline font-semibold">click here</a>.
              </p>
            </div>
          </div>
        </div>

        <div class="text-center">
          <a 
            :href="paymentUrl" 
            class="inline-block bg-orange-500 text-white px-8 py-3 rounded-lg font-semibold hover:bg-orange-600 transition-colors"
          >
            Continue to Payment
          </a>
        </div>
      </div>
    </div>
  </BuyerDashboardLayout>
</template>

