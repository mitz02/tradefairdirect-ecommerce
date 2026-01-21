<script setup>
import { ref, computed, watch } from 'vue'
import { Link, router, Head } from '@inertiajs/vue3'
import MainLayout from '@/components/layout/MainLayout.vue'
import { 
  Filter, X, ChevronDown, Truck, MapPin, 
  Star, CheckCircle2, Clock, Phone, Mail, SlidersHorizontal,
  TrendingUp, Package, ArrowRight, Shield
} from 'lucide-vue-next'

const props = defineProps({
  logistics: {
    type: Object,
    required: true
  },
  coverageAreas: {
    type: Array,
    default: () => []
  },
  filters: {
    type: Object,
    default: () => ({})
  },
  cartCount: { type: Number, default: 0 },
  favoriteCount: { type: Number, default: 0 },
  compareCount: { type: Number, default: 0 },
  categories: { type: Array, default: () => [] },
  jobsPreview: { type: Array, default: () => [] },
  logisticsAgentsPreview: { type: Array, default: () => [] },
  favoriteIds: { type: Array, default: () => [] },
  compareIds: { type: Array, default: () => [] },
  searchType: { type: String, default: 'logistics' },
  searchPlaceholder: { type: String, default: 'Search logistics companies...' },
  searchRoute: { type: String, default: '/logistics' },
})

// Filter states
const selectedCoverage = ref(props.filters.coverage || '')
const minRating = ref(props.filters.min_rating || '')
const onlineOnly = ref(props.filters.online_only === '1' || props.filters.online_only === true)
const acceptingOrders = ref(props.filters.accepting_orders === '1' || props.filters.accepting_orders === true)
const sortBy = ref(props.filters.sort || 'rating_desc')

// Mobile filters
const showMobileFilters = ref(false)
const showCoverageFilters = ref(true)
const showRatingFilters = ref(true)

const applyFilters = () => {
  const params = {}
  
  if (props.filters.search) params.search = props.filters.search
  if (selectedCoverage.value) params.coverage = selectedCoverage.value
  if (minRating.value) params.min_rating = minRating.value
  if (onlineOnly.value) params.online_only = '1'
  if (acceptingOrders.value) params.accepting_orders = '1'
  if (sortBy.value !== 'rating_desc') params.sort = sortBy.value

  router.get('/logistics', params, {
    preserveState: true,
    preserveScroll: true,
    replace: true
  })
}

const clearFilters = () => {
  selectedCoverage.value = ''
  minRating.value = ''
  onlineOnly.value = false
  acceptingOrders.value = false
  sortBy.value = 'rating_desc'
  
  router.get('/logistics', {}, {
    preserveState: true,
    preserveScroll: true,
    replace: true
  })
}

const hasActiveFilters = computed(() => {
  return props.filters.search || selectedCoverage.value || minRating.value || onlineOnly.value || acceptingOrders.value || sortBy.value !== 'rating_desc'
})

const activeFiltersCount = computed(() => {
  let count = 0
  if (props.filters.search) count++
  if (selectedCoverage.value) count++
  if (minRating.value) count++
  if (onlineOnly.value) count++
  if (acceptingOrders.value) count++
  if (sortBy.value !== 'rating_desc') count++
  return count
})

// Watch for filter changes and apply with debounce
let filterTimeout
watch([selectedCoverage, minRating, onlineOnly, acceptingOrders, sortBy], () => {
  clearTimeout(filterTimeout)
  filterTimeout = setTimeout(() => {
    applyFilters()
  }, 300)
}, { deep: true })

const getCoverageLabel = (value) => {
  const area = props.coverageAreas.find(a => a.value === value)
  return area ? area.label : value
}

const formatRating = (rating) => {
  return rating ? rating.toFixed(1) : '0.0'
}
</script>

<template>
  <MainLayout
    :cart-count="cartCount"
    :favorite-count="favoriteCount"
    :compare-count="compareCount"
    :categories="categories"
    :jobs-preview="jobsPreview"
    :logistics-agents-preview="logisticsAgentsPreview"
    :search-type="searchType"
    :search-placeholder="searchPlaceholder"
    :search-route="searchRoute"
  >
    <Head title="Logistics Companies - Hire Delivery Services" />
    
    <div class="min-h-screen bg-gradient-to-br from-orange-50 via-white to-red-50 pb-12">
      <!-- Hero Section -->
      <section class="relative overflow-hidden bg-gradient-to-br from-orange-500 via-orange-600 to-red-500 py-10 md:py-12">
        <!-- Animated gradient overlay -->
        <div class="absolute inset-0 bg-gradient-to-r from-orange-600/50 via-transparent to-red-500/50 animate-pulse"></div>
        
        <!-- Decorative elements -->
        <div class="absolute top-0 right-0 w-48 h-48 bg-white/10 rounded-full blur-3xl -mr-24 -mt-24"></div>
        <div class="absolute bottom-0 left-0 w-64 h-64 bg-white/10 rounded-full blur-3xl -ml-32 -mb-32"></div>
        <div class="absolute top-1/2 left-1/2 w-32 h-32 bg-white/5 rounded-full blur-2xl -translate-x-1/2 -translate-y-1/2"></div>
        
        <div class="imart-container relative z-10">
          <div class="text-center text-white">
            <div class="flex items-center justify-center gap-3 mb-3">
              <div class="bg-white/25 backdrop-blur-md p-3 rounded-xl shadow-lg border border-white/20 transition-transform hover:scale-110">
                <Truck class="h-7 w-7 md:h-8 md:w-8" />
              </div>
              <h1 class="text-3xl md:text-4xl lg:text-5xl font-extrabold tracking-tight">Logistics Companies</h1>
            </div>
            <p class="text-sm md:text-base lg:text-lg text-orange-50/95 mb-4 max-w-xl mx-auto font-medium">
              Connect with trusted logistics partners for reliable delivery services
            </p>
            <div class="flex items-center justify-center">
              <div class="flex items-center gap-2 bg-white/25 backdrop-blur-md px-4 py-2 rounded-full border border-white/20 shadow-lg">
                <Shield class="h-4 w-4" />
                <span class="text-sm md:text-base font-semibold">{{ logistics.meta?.total || 0 }} Verified Companies</span>
              </div>
            </div>
          </div>
        </div>
      </section>

      <div class="imart-container -mt-6 md:-mt-8">
        <div class="flex flex-col lg:flex-row gap-6">
          <!-- Sidebar Filters -->
          <aside 
            :class="[
              'lg:w-80 flex-shrink-0 transition-all duration-300',
              showMobileFilters ? 'block' : 'hidden lg:block'
            ]"
          >
            <div class="bg-gradient-to-br from-orange-50 via-white to-red-50 rounded-2xl shadow-xl border-2 border-orange-100 sticky top-4 overflow-hidden relative">
              <!-- Decorative gradient overlay -->
              <div class="absolute top-0 right-0 w-32 h-32 bg-orange-200/20 rounded-full blur-3xl -mr-16 -mt-16"></div>
              <div class="absolute bottom-0 left-0 w-40 h-40 bg-red-200/20 rounded-full blur-3xl -ml-20 -mb-20"></div>
              
              <!-- Header -->
              <div class="relative px-6 pt-6 pb-4 border-b-2 border-orange-100/50 bg-white/60 backdrop-blur-sm">
                <div class="flex items-center justify-between">
                  <h2 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                    <div class="p-2 bg-gradient-to-br from-orange-400 to-red-500 rounded-lg shadow-md">
                      <SlidersHorizontal class="h-5 w-5 text-white" />
                    </div>
                    Filters
                  </h2>
                  <button
                    v-if="hasActiveFilters"
                    @click="clearFilters"
                    class="text-sm text-orange-600 hover:text-orange-700 font-semibold flex items-center gap-1 transition-colors bg-white/80 px-3 py-1.5 rounded-lg hover:bg-white shadow-sm"
                  >
                    <X class="h-4 w-4" />
                    Clear All
                  </button>
                </div>
              </div>

              <!-- Scrollable Content -->
              <div class="relative space-y-6 px-6 py-6">
                <!-- Coverage Area Filter -->
                <div class="bg-white/70 backdrop-blur-sm rounded-xl p-4 border border-orange-100/50">
                  <button
                    @click="showCoverageFilters = !showCoverageFilters"
                    class="w-full flex items-center justify-between text-base font-semibold text-gray-900 mb-3 hover:text-orange-600 transition-colors"
                  >
                    <span class="flex items-center gap-2">
                      <div class="p-1.5 bg-orange-100 rounded-lg">
                        <MapPin class="h-4 w-4 text-orange-600" />
                      </div>
                      Coverage Area
                    </span>
                    <ChevronDown :class="['h-5 w-5 transition-transform text-gray-500', showCoverageFilters ? 'rotate-180' : '']" />
                  </button>
                  <div v-show="showCoverageFilters" class="space-y-2 pl-2">
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="selectedCoverage"
                        type="radio"
                        value=""
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-600 transition-colors">All Areas</span>
                    </label>
                    <label
                      v-for="area in coverageAreas"
                      :key="area.value"
                      class="flex items-center cursor-pointer group"
                    >
                      <input
                        v-model="selectedCoverage"
                        type="radio"
                        :value="area.value"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-600 transition-colors">
                        {{ area.label }}
                      </span>
                    </label>
                  </div>
                </div>

                <!-- Rating Filter -->
                <div class="bg-white/70 backdrop-blur-sm rounded-xl p-4 border border-orange-100/50">
                  <button
                    @click="showRatingFilters = !showRatingFilters"
                    class="w-full flex items-center justify-between text-base font-semibold text-gray-900 mb-3 hover:text-orange-600 transition-colors"
                  >
                    <span class="flex items-center gap-2">
                      <div class="p-1.5 bg-yellow-100 rounded-lg">
                        <Star class="h-4 w-4 text-yellow-600" />
                      </div>
                      Minimum Rating
                    </span>
                    <ChevronDown :class="['h-5 w-5 transition-transform text-gray-500', showRatingFilters ? 'rotate-180' : '']" />
                  </button>
                  <div v-show="showRatingFilters" class="space-y-2 pl-2">
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="minRating"
                        type="radio"
                        value=""
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-600 transition-colors">Any Rating</span>
                    </label>
                    <label
                      v-for="rating in [4.5, 4.0, 3.5, 3.0]"
                      :key="rating"
                      class="flex items-center cursor-pointer group"
                    >
                      <input
                        v-model="minRating"
                        type="radio"
                        :value="rating.toString()"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-600 transition-colors flex items-center gap-1">
                        <Star class="h-4 w-4 fill-yellow-400 text-yellow-400" />
                        {{ rating }}+
                      </span>
                    </label>
                  </div>
                </div>

                <!-- Online Status & Accepting Orders -->
                <div class="bg-white/70 backdrop-blur-sm rounded-xl p-4 border border-orange-100/50 space-y-3">
                  <label class="flex items-center cursor-pointer group">
                    <input
                      v-model="onlineOnly"
                      type="checkbox"
                      class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer rounded"
                    />
                    <span class="text-sm text-gray-700 group-hover:text-orange-600 transition-colors font-medium">
                      Online Only
                    </span>
                  </label>
                  <label class="flex items-center cursor-pointer group">
                    <input
                      v-model="acceptingOrders"
                      type="checkbox"
                      class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer rounded"
                    />
                    <span class="text-sm text-gray-700 group-hover:text-orange-600 transition-colors font-medium">
                      Accepting Orders
                    </span>
                  </label>
                </div>

                <!-- Sort By -->
                <div class="bg-white/70 backdrop-blur-sm rounded-xl p-4 border border-orange-100/50">
                  <h3 class="text-base font-semibold text-gray-900 mb-3 flex items-center gap-2">
                    <div class="p-1.5 bg-orange-100 rounded-lg">
                      <SlidersHorizontal class="h-4 w-4 text-orange-600" />
                    </div>
                    Sort By
                  </h3>
                  <div class="space-y-2 pl-2">
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="sortBy"
                        type="radio"
                        value="rating_desc"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-600 transition-colors">Highest Rated</span>
                    </label>
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="sortBy"
                        type="radio"
                        value="success_rate_desc"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-600 transition-colors">Best Success Rate</span>
                    </label>
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="sortBy"
                        type="radio"
                        value="deliveries_desc"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-600 transition-colors">Most Deliveries</span>
                    </label>
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="sortBy"
                        type="radio"
                        value="newest"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-600 transition-colors">Newest</span>
                    </label>
                  </div>
                </div>
              </div>
            </div>
          </aside>

          <!-- Logistics Companies Grid -->
          <div class="flex-1">
            <!-- Results Header -->
            <div class="flex items-center justify-between mb-6">
              <div class="bg-white/70 backdrop-blur-sm rounded-xl px-5 py-4 border border-orange-100/50 shadow-sm">
                <h2 class="text-2xl md:text-3xl font-extrabold text-gray-900 flex items-center gap-2">
                  <div class="p-2 bg-gradient-to-br from-orange-400 to-red-500 rounded-lg">
                    <Truck class="h-5 w-5 text-white" />
                  </div>
                  Available Companies
                </h2>
                <p class="text-gray-600 mt-2 flex items-center gap-2">
                  <span>Showing {{ logistics.data?.length || 0 }} of {{ logistics.meta?.total || 0 }} companies</span>
                  <span v-if="activeFiltersCount > 0" class="inline-flex items-center gap-1 px-2.5 py-1 bg-orange-100 text-orange-700 rounded-full text-sm font-semibold border border-orange-200">
                    <Filter class="h-3 w-3" />
                    {{ activeFiltersCount }} filter{{ activeFiltersCount > 1 ? 's' : '' }}
                  </span>
                </p>
              </div>
              <button
                @click="showMobileFilters = !showMobileFilters"
                class="lg:hidden flex items-center gap-2 px-4 py-2.5 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-xl hover:from-orange-600 hover:to-orange-700 transition-all font-semibold shadow-md hover:shadow-lg"
              >
                <Filter class="h-5 w-5" />
                <span>Filters</span>
                <span v-if="activeFiltersCount > 0" class="bg-white text-orange-600 rounded-full px-2 py-0.5 text-xs font-bold border border-orange-200">
                  {{ activeFiltersCount }}
                </span>
              </button>
            </div>

            <div v-if="logistics.data && logistics.data.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div
                v-for="company in logistics.data"
                :key="company.id"
                class="bg-white rounded-2xl shadow-lg border-2 border-orange-100/50 p-6 hover:shadow-2xl hover:border-orange-200 transition-all duration-300 group relative overflow-hidden"
              >
                <!-- Decorative gradient overlay -->
                <div class="absolute top-0 right-0 w-24 h-24 bg-orange-200/10 rounded-full blur-2xl -mr-12 -mt-12"></div>
                <!-- Header -->
                <div class="flex items-start justify-between mb-4">
                  <div class="flex-1">
                    <div class="flex items-center gap-3 mb-2">
                      <h3 class="text-2xl font-bold text-gray-900 group-hover:text-orange-500 transition-colors">{{ company.name }}</h3>
                      <span v-if="company.is_online" class="flex items-center gap-1.5 text-green-600 text-sm bg-green-50 px-3 py-1 rounded-full">
                        <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
                        <span class="font-semibold">Online</span>
                      </span>
                      <span v-else class="flex items-center gap-1.5 text-gray-500 text-sm bg-gray-50 px-3 py-1 rounded-full">
                        <div class="w-2 h-2 bg-gray-400 rounded-full"></div>
                        <span>Offline</span>
                      </span>
                    </div>
                    
                    <div class="flex items-center gap-2 mb-3">
                      <div class="flex items-center">
                        <Star v-for="i in 5" :key="i" :class="[
                          'h-4 w-4',
                          i <= Math.round(company.rating) ? 'fill-yellow-400 text-yellow-400' : 'text-gray-300'
                        ]" />
                      </div>
                      <span class="text-base font-bold text-gray-900">{{ formatRating(company.rating) }}</span>
                      <span class="text-sm text-gray-500">({{ company.total_deliveries }} deliveries)</span>
                    </div>
                  </div>
                </div>

                <p class="text-gray-600 text-sm mb-4 line-clamp-2 leading-relaxed">
                  {{ company.description }}
                </p>

                <!-- Stats -->
                <div class="space-y-3 mb-4">
                  <div class="flex items-center gap-2 text-sm text-gray-600 bg-gradient-to-r from-orange-50 to-red-50 px-3 py-2 rounded-lg border border-orange-100">
                    <MapPin class="h-4 w-4 text-orange-600" />
                    <span class="font-semibold">{{ getCoverageLabel(company.coverage) }}</span>
                  </div>

                  <div class="grid grid-cols-2 gap-3">
                    <div class="bg-gradient-to-br from-orange-50 to-orange-100 px-4 py-3 rounded-lg border border-orange-100">
                      <div class="flex items-center gap-2 text-gray-700">
                        <TrendingUp class="h-4 w-4 text-orange-600" />
                        <div>
                          <div class="font-bold text-lg text-gray-900">{{ company.success_rate }}%</div>
                          <div class="text-xs text-gray-600">Success Rate</div>
                        </div>
                      </div>
                    </div>
                    <div class="bg-gradient-to-br from-red-50 to-red-100 px-4 py-3 rounded-lg border border-red-100">
                      <div class="flex items-center gap-2 text-gray-700">
                        <Package class="h-4 w-4 text-red-600" />
                        <div>
                          <div class="font-bold text-lg text-gray-900">{{ company.total_deliveries }}</div>
                          <div class="text-xs text-gray-600">Deliveries</div>
                        </div>
                      </div>
                    </div>
                  </div>

                  <div v-if="company.vehicles && company.vehicles.length > 0" class="flex flex-wrap gap-2">
                    <span
                      v-for="vehicle in company.vehicles"
                      :key="vehicle"
                      class="px-3 py-1.5 bg-orange-50 text-orange-700 text-xs font-semibold rounded-full border border-orange-200"
                    >
                      {{ vehicle }}
                    </span>
                  </div>
                </div>

                <!-- Contact Section -->
                <div class="border-t-2 border-gray-200 pt-4 mt-4 bg-gradient-to-br from-orange-50 via-white to-red-50 rounded-xl p-4 -mx-4 -mb-4 border border-orange-100">
                  <div class="flex flex-col gap-3 mb-3">
                    <div v-if="company.phone" class="flex items-center gap-2 text-sm text-gray-700">
                      <div class="p-1.5 bg-orange-100 rounded-lg">
                        <Phone class="h-4 w-4 text-orange-600" />
                      </div>
                      <a :href="`tel:${company.phone.replace(/\s/g, '')}`" class="font-semibold hover:text-orange-600 transition-colors">
                        {{ company.phone }}
                      </a>
                    </div>
                    <div v-if="company.email" class="flex items-center gap-2 text-sm text-gray-700">
                      <div class="p-1.5 bg-red-100 rounded-lg">
                        <Mail class="h-4 w-4 text-red-600" />
                      </div>
                      <a :href="`mailto:${company.email}`" class="font-semibold hover:text-red-600 transition-colors break-all">
                        {{ company.email }}
                      </a>
                    </div>
                  </div>
                  <div class="flex gap-2">
                    <a
                      v-if="company.phone"
                      :href="`tel:${company.phone.replace(/\s/g, '')}`"
                      class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg hover:from-orange-600 hover:to-orange-700 transition-all font-semibold shadow-md hover:shadow-lg"
                    >
                      <Phone class="h-4 w-4" />
                      Call Now
                    </a>
                    <a
                      v-if="company.email"
                      :href="`mailto:${company.email}`"
                      class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-white border-2 border-orange-500 text-orange-600 rounded-lg hover:bg-orange-50 transition-all font-semibold shadow-sm hover:shadow-md"
                    >
                      <Mail class="h-4 w-4" />
                      Email
                    </a>
                  </div>
                  <div v-if="!company.accepting_orders" class="mt-3">
                    <span class="inline-flex items-center gap-1.5 text-xs text-orange-700 bg-orange-50 px-3 py-1.5 rounded-lg border border-orange-200">
                      <Clock class="h-3 w-3" />
                      Currently not accepting new orders
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Pagination -->
            <div v-if="logistics.links && logistics.links.length > 3" class="flex justify-center mt-8">
              <div class="flex gap-2">
                <Link
                  v-for="(link, index) in logistics.links"
                  :key="index"
                  :href="link.url || '#'"
                  :class="[
                    'px-4 py-2 rounded-lg border transition-colors font-medium',
                    link.active 
                      ? 'bg-orange-500 text-white border-orange-500 shadow-md' 
                      : 'bg-white text-gray-700 border-gray-300 hover:bg-orange-50 hover:border-orange-300',
                    !link.url ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'
                  ]"
                  v-html="link.label"
                />
              </div>
            </div>

            <!-- Empty State -->
            <div v-else class="bg-gradient-to-br from-white via-orange-50/30 to-red-50/30 rounded-2xl shadow-xl border-2 border-orange-100 p-12 text-center relative overflow-hidden">
              <!-- Decorative elements -->
              <div class="absolute top-0 right-0 w-32 h-32 bg-orange-200/20 rounded-full blur-3xl -mr-16 -mt-16"></div>
              <div class="absolute bottom-0 left-0 w-40 h-40 bg-red-200/20 rounded-full blur-3xl -ml-20 -mb-20"></div>
              
              <div class="max-w-md mx-auto relative z-10">
                <div class="bg-gradient-to-br from-orange-100 to-red-100 w-20 h-20 rounded-2xl flex items-center justify-center mx-auto mb-4 border-2 border-orange-200 shadow-lg">
                  <Truck class="h-10 w-10 text-orange-600" />
                </div>
                <h3 class="text-2xl font-extrabold text-gray-900 mb-2">No logistics companies found</h3>
                <p class="text-gray-600 mb-6">
                  {{ hasActiveFilters ? 'Try adjusting your filters to see more results.' : 'Check back soon for available logistics companies.' }}
                </p>
                <button
                  v-if="hasActiveFilters"
                  @click="clearFilters"
                  class="px-6 py-3 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-xl hover:from-orange-600 hover:to-orange-700 transition-all font-semibold shadow-md hover:shadow-lg"
                >
                  Clear Filters
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </MainLayout>
</template>

<style scoped>
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css');

.custom-scrollbar::-webkit-scrollbar {
  width: 6px;
}

.custom-scrollbar::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 10px;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #f97316;
  border-radius: 10px;
}

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #ea580c;
}
</style>
