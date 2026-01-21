<script setup>
import { ref, computed } from 'vue'
import { Link, router, Head } from '@inertiajs/vue3'
import { Search, Star, MapPin, Truck, Phone, Filter, X } from 'lucide-vue-next'
import PublicHeader from '@/components/layout/PublicHeader.vue'

const props = defineProps({
  order: {
    type: Object,
    required: true
  },
  logistics: {
    type: Array,
    default: () => []
  },
  filters: {
    type: Object,
    default: () => ({
      search: '',
      min_rating: null,
      vehicle_type: '',
      delivery_coverage: '',
    })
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

const searchQuery = ref(props.filters.search)
const minRating = ref(props.filters.min_rating)
const vehicleType = ref(props.filters.vehicle_type)
const deliveryCoverage = ref(props.filters.delivery_coverage)
const showFilters = ref(false)

const vehicleTypes = ['motorcycle', 'car', 'van', 'truck', 'bicycle']
const coverageTypes = [
  { value: 'lagos_only', label: 'Lagos Only' },
  { value: 'southwest', label: 'Southwest' },
  { value: 'nationwide', label: 'Nationwide' }
]

const filteredLogistics = computed(() => {
  let filtered = [...props.logistics]

  if (searchQuery.value) {
    const search = searchQuery.value.toLowerCase()
    filtered = filtered.filter(log => 
      log.name.toLowerCase().includes(search) ||
      log.phone.includes(search)
    )
  }

  if (minRating.value) {
    filtered = filtered.filter(log => log.average_rating >= minRating.value)
  }

  if (vehicleType.value) {
    filtered = filtered.filter(log => 
      log.vehicles.some(v => v.vehicle_type === vehicleType.value)
    )
  }

  if (deliveryCoverage.value) {
    filtered = filtered.filter(log => log.delivery_coverage === deliveryCoverage.value)
  }

  return filtered
})

const applyFilters = () => {
  router.get(`/buyer/orders/${props.order.id}/select-logistics`, {
    search: searchQuery.value || null,
    min_rating: minRating.value || null,
    vehicle_type: vehicleType.value || null,
    delivery_coverage: deliveryCoverage.value || null,
  }, {
    preserveState: true,
    preserveScroll: true,
  })
}

const clearFilters = () => {
  searchQuery.value = ''
  minRating.value = null
  vehicleType.value = ''
  deliveryCoverage.value = ''
  applyFilters()
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const callLogistics = (phone) => {
  window.location.href = `tel:${phone}`
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <Head :title="`Select Logistics - Order #${order.order_number}`" />
    
    <PublicHeader
      :cart-count="cartCount"
      :favorite-count="favoriteCount"
      :favorite-ids="favoriteIds"
      :compare-ids="compareIds"
    />

    <div class="container mx-auto px-4 py-8">
      <!-- Order Summary -->
      <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
        <h2 class="text-2xl font-bold mb-4">Order Summary</h2>
        <div class="grid md:grid-cols-2 gap-6">
          <div>
            <p class="text-sm text-gray-600 mb-1">Order Number</p>
            <p class="font-semibold">{{ order.order_number }}</p>
          </div>
          <div>
            <p class="text-sm text-gray-600 mb-1">Order Total</p>
            <p class="text-2xl font-bold text-orange-500">{{ formatCurrency(order.total) }}</p>
          </div>
          <div class="md:col-span-2">
            <p class="text-sm text-gray-600 mb-1">Delivery Address</p>
            <p class="font-medium">
              {{ order.shipping_address.address_line_1 }}, 
              {{ order.shipping_address.city }}, 
              {{ order.shipping_address.state }}
            </p>
          </div>
        </div>
      </div>

      <!-- Search and Filters -->
      <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
        <div class="flex flex-col md:flex-row gap-4">
          <!-- Search -->
          <div class="flex-1 relative">
            <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" :size="20" />
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Search by name or phone..."
              class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500"
              @keyup.enter="applyFilters"
            />
          </div>
          
          <!-- Filter Toggle -->
          <button
            @click="showFilters = !showFilters"
            class="px-4 py-2 border border-gray-300 rounded-md hover:bg-gray-50 flex items-center gap-2"
          >
            <Filter :size="20" />
            Filters
          </button>
        </div>

        <!-- Filter Panel -->
        <div v-if="showFilters" class="mt-4 pt-4 border-t grid md:grid-cols-3 gap-4">
          <div>
            <label class="block text-sm font-medium mb-2">Minimum Rating</label>
            <select v-model="minRating" class="w-full px-3 py-2 border border-gray-300 rounded-md">
              <option :value="null">Any Rating</option>
              <option :value="4">4+ Stars</option>
              <option :value="4.5">4.5+ Stars</option>
              <option :value="5">5 Stars</option>
            </select>
          </div>
          
          <div>
            <label class="block text-sm font-medium mb-2">Vehicle Type</label>
            <select v-model="vehicleType" class="w-full px-3 py-2 border border-gray-300 rounded-md">
              <option value="">All Types</option>
              <option v-for="type in vehicleTypes" :key="type" :value="type">
                {{ type.charAt(0).toUpperCase() + type.slice(1) }}
              </option>
            </select>
          </div>
          
          <div>
            <label class="block text-sm font-medium mb-2">Coverage Area</label>
            <select v-model="deliveryCoverage" class="w-full px-3 py-2 border border-gray-300 rounded-md">
              <option value="">All Areas</option>
              <option v-for="coverage in coverageTypes" :key="coverage.value" :value="coverage.value">
                {{ coverage.label }}
              </option>
            </select>
          </div>
          
          <div class="md:col-span-3 flex gap-2">
            <button
              @click="applyFilters"
              class="px-4 py-2 bg-orange-500 text-white rounded-md hover:bg-orange-600"
            >
              Apply Filters
            </button>
            <button
              @click="clearFilters"
              class="px-4 py-2 border border-gray-300 rounded-md hover:bg-gray-50 flex items-center gap-2"
            >
              <X :size="16" />
              Clear
            </button>
          </div>
        </div>
      </div>

      <!-- Logistics List -->
      <div v-if="filteredLogistics.length > 0" class="space-y-4">
        <div
          v-for="logistic in filteredLogistics"
          :key="logistic.id"
          class="bg-white rounded-lg shadow-sm p-6 hover:shadow-md transition-shadow"
        >
          <div class="flex flex-col md:flex-row gap-6">
            <!-- Profile Section -->
            <div class="flex items-start gap-4">
              <div class="relative">
                <img
                  :src="logistic.profile_photo ? `/storage/${logistic.profile_photo}` : '/placeholder-avatar.jpg'"
                  :alt="logistic.name"
                  class="w-20 h-20 rounded-full object-cover border-2"
                  :class="logistic.is_online ? 'border-green-500' : 'border-gray-300'"
                />
                <!-- Online/Offline Indicator Badge -->
                <span 
                  class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full border-2 border-white flex items-center justify-center"
                  :class="logistic.is_online ? 'bg-green-500' : 'bg-gray-400'"
                  :title="logistic.is_online ? 'Online' : 'Offline'"
                >
                  <span 
                    v-if="logistic.is_online" 
                    class="w-2 h-2 bg-white rounded-full animate-pulse"
                  ></span>
                  <span 
                    v-else 
                    class="w-2 h-2 bg-white rounded-full"
                  ></span>
                </span>
              </div>
              <div>
                <div class="flex items-center gap-2 mb-1">
                  <h3 class="text-xl font-bold">{{ logistic.name }}</h3>
                  <!-- Online/Offline Status Badge -->
                  <span 
                    class="px-2 py-0.5 text-xs font-semibold rounded-full"
                    :class="logistic.is_online ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600'"
                  >
                    {{ logistic.is_online ? '● Online' : '○ Offline' }}
                  </span>
                </div>
                <div class="flex items-center gap-2 mb-2">
                  <div class="flex items-center gap-1">
                    <Star v-for="i in 5" :key="i" :size="16" :fill="i <= Math.round(logistic.average_rating) ? '#F68B1E' : 'none'" class="text-orange-500" />
                  </div>
                  <span class="text-sm text-gray-600">{{ (logistic.average_rating || 0).toFixed(1) }}</span>
                  <span class="text-sm text-gray-400">({{ logistic.completed_deliveries || 0 }} deliveries)</span>
                </div>
                <div class="flex items-center gap-4 text-sm text-gray-600 flex-wrap">
                  <span class="flex items-center gap-1">
                    <MapPin :size="14" />
                    {{ logistic.delivery_coverage ? logistic.delivery_coverage.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase()) : 'N/A' }}
                  </span>
                  <!-- Additional Status Badges -->
                  <span v-if="!logistic.accepting_orders" class="text-xs text-orange-600 bg-orange-50 px-2 py-1 rounded">
                    Not Accepting Orders
                  </span>
                  <span v-if="!logistic.has_kyc" class="text-xs text-yellow-600 bg-yellow-50 px-2 py-1 rounded">
                    KYC Pending
                  </span>
                </div>
              </div>
            </div>

            <!-- Stats Section -->
            <div class="flex-1 grid grid-cols-2 md:grid-cols-4 gap-4">
              <div>
                <p class="text-sm text-gray-600">Success Rate</p>
                <p class="text-lg font-semibold">{{ logistic.success_rate }}%</p>
              </div>
              <div>
                <p class="text-sm text-gray-600">Distance</p>
                <p class="text-lg font-semibold">{{ logistic.estimated_distance_km }} km</p>
              </div>
              <div>
                <p class="text-sm text-gray-600">Est. Price</p>
                <p class="text-lg font-semibold text-orange-500">{{ formatCurrency(logistic.estimated_price) }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-600">Vehicles</p>
                <div class="flex flex-wrap gap-1">
                  <span
                    v-for="vehicle in logistic.vehicles.slice(0, 2)"
                    :key="vehicle.id"
                    class="px-2 py-1 bg-gray-100 text-xs rounded"
                  >
                    {{ vehicle.vehicle_type }}
                  </span>
                  <span v-if="logistic.vehicles.length > 2" class="px-2 py-1 bg-gray-100 text-xs rounded">
                    +{{ logistic.vehicles.length - 2 }}
                  </span>
                </div>
              </div>
            </div>

            <!-- Actions -->
            <div class="flex flex-col gap-2">
              <button
                @click="callLogistics(logistic.phone)"
                class="px-4 py-2 border border-gray-300 rounded-md hover:bg-gray-50 flex items-center justify-center gap-2"
              >
                <Phone :size="16" />
                Call
              </button>
              <Link
                :href="`/buyer/orders/${order.id}/logistics/${logistic.id}`"
                class="px-4 py-2 bg-orange-500 text-white rounded-md hover:bg-orange-600 text-center"
              >
                View Details
              </Link>
            </div>
          </div>
        </div>
      </div>

      <!-- No Results -->
      <div v-else class="bg-white rounded-lg shadow-sm p-12 text-center">
        <Truck :size="48" class="mx-auto text-gray-400 mb-4" />
        <h3 class="text-xl font-semibold mb-2">No Logistics Found</h3>
        <p class="text-gray-600 mb-4">Try adjusting your filters or search criteria.</p>
        <button
          @click="clearFilters"
          class="px-4 py-2 bg-orange-500 text-white rounded-md hover:bg-orange-600"
        >
          Clear Filters
        </button>
      </div>
    </div>
  </div>
</template>

