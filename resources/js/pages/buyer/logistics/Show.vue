<script setup>
import { ref } from 'vue'
import { Link, router, Head, useForm } from '@inertiajs/vue3'
import { Star, MapPin, Truck, Phone, Mail, CheckCircle, MessageSquare, CreditCard } from 'lucide-vue-next'
import PublicHeader from '@/components/layout/PublicHeader.vue'

const props = defineProps({
  order: {
    type: Object,
    required: true
  },
  logistics: {
    type: Object,
    required: true
  },
  estimated_distance: {
    type: Number,
    default: 0
  },
  estimated_price: {
    type: Number,
    default: 0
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

const showNegotiationForm = ref(false)
const proposedPrice = ref(props.estimated_price)
const negotiationNotes = ref('')

const negotiationForm = useForm({
  proposed_price: props.estimated_price,
  notes: '',
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const callLogistics = () => {
  window.location.href = `tel:${props.logistics.phone}`
}

const submitNegotiation = () => {
  negotiationForm.proposed_price = proposedPrice.value
  negotiationForm.notes = negotiationNotes.value
  
  negotiationForm.post(`/buyer/orders/${props.order.id}/logistics/${props.logistics.id}/negotiate`, {
    preserveScroll: true,
    onSuccess: () => {
      showNegotiationForm.value = false
      alert('Price negotiation sent successfully!')
    }
  })
}

const selectAndPay = (vehicleId = null) => {
  router.post(`/buyer/orders/${props.order.id}/logistics/${props.logistics.id}/select`, {
    vehicle_id: vehicleId,
    agreed_price: proposedPrice.value || props.estimated_price
  })
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <Head :title="`${logistics.name} - Logistics Details`" />
    
    <PublicHeader
      :cart-count="cartCount"
      :favorite-count="favoriteCount"
      :favorite-ids="favoriteIds"
      :compare-ids="compareIds"
    />

    <div class="container mx-auto px-4 py-8">
      <!-- Back Button -->
      <Link
        :href="`/buyer/orders/${order.id}/select-logistics`"
        class="inline-flex items-center gap-2 text-gray-600 hover:text-orange-500 mb-6"
      >
        ← Back to Logistics List
      </Link>

      <div class="grid lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Profile Card -->
          <div class="bg-white rounded-lg shadow-sm p-6">
            <div class="flex items-start gap-6">
              <img
                :src="logistics.profile_photo ? `/storage/${logistics.profile_photo}` : '/placeholder-avatar.jpg'"
                :alt="logistics.name"
                class="w-24 h-24 rounded-full object-cover border-2 border-gray-200"
              />
              <div class="flex-1">
                <h1 class="text-3xl font-bold mb-2">{{ logistics.name }}</h1>
                <div class="flex items-center gap-4 mb-4">
                  <div class="flex items-center gap-1">
                    <Star v-for="i in 5" :key="i" :size="20" :fill="i <= Math.round(logistics.average_rating) ? '#F68B1E' : 'none'" class="text-orange-500" />
                  </div>
                  <span class="text-lg font-semibold">
  {{ Number(logistics.average_rating || 0).toFixed(1) }}
</span>

                  <span class="text-gray-600">({{ logistics.completed_deliveries }} deliveries)</span>
                  <span v-if="logistics.is_online" class="flex items-center gap-1 text-green-600">
                    <span class="w-2 h-2 bg-green-500 rounded-full"></span>
                    Online
                  </span>
                </div>
                <div class="flex items-center gap-6 text-gray-600">
                  <button @click="callLogistics" class="flex items-center gap-2 hover:text-orange-500">
                    <Phone :size="18" />
                    {{ logistics.phone }}
                  </button>
                  <a :href="`mailto:${logistics.email}`" class="flex items-center gap-2 hover:text-orange-500">
                    <Mail :size="18" />
                    {{ logistics.email }}
                  </a>
                </div>
              </div>
            </div>
          </div>

          <!-- Stats Card -->
          <div class="bg-white rounded-lg shadow-sm p-6">
            <h2 class="text-xl font-bold mb-4">Performance Statistics</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
              <div>
                <p class="text-sm text-gray-600 mb-1">Total Deliveries</p>
                <p class="text-2xl font-bold">{{ logistics.total_deliveries }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-600 mb-1">Completed</p>
                <p class="text-2xl font-bold text-green-600">{{ logistics.completed_deliveries }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-600 mb-1">Success Rate</p>
                <p class="text-2xl font-bold">{{ logistics.success_rate }}%</p>
              </div>
              <div>
                <p class="text-sm text-gray-600 mb-1">Cancelled</p>
                <p class="text-2xl font-bold text-red-600">{{ logistics.cancelled_deliveries }}</p>
              </div>
            </div>
          </div>

          <!-- Vehicles Card -->
          <div class="bg-white rounded-lg shadow-sm p-6">
            <h2 class="text-xl font-bold mb-4">Available Vehicles</h2>
            <div class="grid md:grid-cols-2 gap-4">
              <div
                v-for="vehicle in logistics.vehicles"
                :key="vehicle.id"
                class="border border-gray-200 rounded-lg p-4 hover:border-orange-500 transition-colors"
              >
                <div class="flex items-start justify-between mb-2">
                  <div>
                    <h3 class="font-semibold">{{ vehicle.make }} {{ vehicle.model }}</h3>
                    <p class="text-sm text-gray-600">{{ vehicle.vehicle_type }} • {{ vehicle.year }}</p>
                  </div>
                  <span class="px-2 py-1 bg-green-100 text-green-800 text-xs rounded">Approved</span>
                </div>
                <div class="text-sm text-gray-600 space-y-1">
                  <p>Plate: {{ vehicle.plate_number }}</p>
                  <p>Max Weight: {{ vehicle.max_weight_kg }} kg</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Reviews Card -->
          <div v-if="logistics.recent_ratings.length > 0" class="bg-white rounded-lg shadow-sm p-6">
            <h2 class="text-xl font-bold mb-4">Recent Reviews</h2>
            <div class="space-y-4">
              <div
                v-for="rating in logistics.recent_ratings"
                :key="rating.id"
                class="border-b pb-4 last:border-b-0"
              >
                <div class="flex items-start justify-between mb-2">
                  <div>
                    <p class="font-semibold">{{ rating.buyer_name }}</p>
                    <div class="flex items-center gap-1 mt-1">
                      <Star v-for="i in 5" :key="i" :size="14" :fill="i <= rating.rating ? '#F68B1E' : 'none'" class="text-orange-500" />
                    </div>
                  </div>
                  <span class="text-sm text-gray-500">{{ new Date(rating.created_at).toLocaleDateString() }}</span>
                </div>
                <p v-if="rating.review" class="text-gray-700 mt-2">{{ rating.review }}</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
          <!-- Order Summary -->
          <div class="bg-white rounded-lg shadow-sm p-6">
            <h2 class="text-xl font-bold mb-4">Order Details</h2>
            <div class="space-y-3">
              <div>
                <p class="text-sm text-gray-600">Order Number</p>
                <p class="font-semibold">{{ order.order_number }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-600">Delivery Address</p>
                <p class="text-sm">{{ order.shipping_address.address_line_1 }}, {{ order.shipping_address.city }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-600">Estimated Distance</p>
                <p class="font-semibold">{{ estimated_distance }} km</p>
              </div>
            </div>
          </div>

          <!-- Price Negotiation -->
          <div class="bg-white rounded-lg shadow-sm p-6">
            <h2 class="text-xl font-bold mb-4">Pricing</h2>
            <div class="space-y-4">
              <div>
                <p class="text-sm text-gray-600 mb-1">Estimated Price</p>
                <p class="text-2xl font-bold text-orange-500">{{ formatCurrency(estimated_price) }}</p>
              </div>

              <div v-if="!showNegotiationForm">
                <button
                  @click="showNegotiationForm = true"
                  class="w-full px-4 py-2 border border-gray-300 rounded-md hover:bg-gray-50 flex items-center justify-center gap-2"
                >
                  <MessageSquare :size="16" />
                  Negotiate Price
                </button>
              </div>

              <div v-else class="space-y-3">
                <div>
                  <label class="block text-sm font-medium mb-1">Proposed Price (₦)</label>
                  <input
                    v-model.number="proposedPrice"
                    type="number"
                    min="0"
                    step="0.01"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500"
                  />
                </div>
                <div>
                  <label class="block text-sm font-medium mb-1">Notes (Optional)</label>
                  <textarea
                    v-model="negotiationNotes"
                    rows="3"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500"
                    placeholder="Add any notes for the logistics agent..."
                  ></textarea>
                </div>
                <div class="flex gap-2">
                  <button
                    @click="submitNegotiation"
                    :disabled="negotiationForm.processing"
                    class="flex-1 px-4 py-2 bg-orange-500 text-white rounded-md hover:bg-orange-600 disabled:opacity-50"
                  >
                    {{ negotiationForm.processing ? 'Sending...' : 'Send Proposal' }}
                  </button>
                  <button
                    @click="showNegotiationForm = false"
                    class="px-4 py-2 border border-gray-300 rounded-md hover:bg-gray-50"
                  >
                    Cancel
                  </button>
                </div>
              </div>

              <div class="pt-4 border-t">
                <button
                  @click="selectAndPay()"
                  class="w-full px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 flex items-center justify-center gap-2"
                >
                  <CreditCard :size="18" />
                  Select & Pay {{ formatCurrency(proposedPrice || estimated_price) }}
                </button>
                <p class="text-xs text-gray-500 mt-2 text-center">
                  You'll be redirected to payment after selection
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

