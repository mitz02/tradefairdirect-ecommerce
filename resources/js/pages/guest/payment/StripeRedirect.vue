<script setup>
import { Head } from '@inertiajs/vue3'
import { onMounted } from 'vue'

const props = defineProps({
  redirectUrl: {
    type: String,
    required: true
  },
  orderIds: {
    type: Array,
    default: () => []
  }
})

onMounted(() => {
  // Automatically redirect to Stripe payment page
  if (props.redirectUrl) {
    window.location.href = props.redirectUrl
  }
})
</script>

<template>
  <Head title="Payment - Stripe Checkout" />
  
  <div class="min-h-screen bg-gradient-to-br from-gray-50 via-white to-orange-50/30 flex items-center justify-center p-4">
    <div class="max-w-2xl w-full">
      <div class="text-center mb-8">
        <div class="inline-block p-4 bg-orange-100 rounded-full mb-4">
          <svg class="w-16 h-16 text-orange-500 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
        </div>
        <h1 class="text-3xl font-bold text-gray-900 mb-2">Redirecting to Payment</h1>
        <p class="text-gray-600">You will be redirected to Stripe to complete your payment</p>
      </div>

      <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
        <div class="flex items-start gap-3">
          <svg class="w-5 h-5 text-blue-500 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
          </svg>
          <div>
            <h3 class="font-semibold text-blue-900 mb-1">Secure Payment</h3>
            <p class="text-sm text-blue-800">
              Your payment is processed securely by Stripe. You will be redirected to complete the payment.
              If you are not redirected automatically, 
              <a :href="redirectUrl" class="underline font-semibold">click here</a>.
            </p>
          </div>
        </div>
      </div>

      <div class="text-center">
        <a 
          :href="redirectUrl" 
          class="inline-block bg-orange-500 text-white px-8 py-3 rounded-lg font-semibold hover:bg-orange-600 transition-colors"
        >
          Continue to Payment
        </a>
      </div>
    </div>
  </div>
</template>
