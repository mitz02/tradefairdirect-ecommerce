<script setup>
import { computed, ref, watch, onMounted, nextTick } from 'vue'
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import { Store, Users, Truck, Package, ShoppingCart, DollarSign, TrendingUp, Clock, CheckCircle, XCircle, Calendar, Filter, ArrowUpRight, Car, Eye, FileCheck, Shield, Briefcase } from 'lucide-vue-next'
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router, useForm } from '@inertiajs/vue3'
// Removed Chart.js - using SVG charts instead

const props = defineProps({
  stats: {
    type: Object,
    default: () => ({})
  },
  recentActivities: {
    type: Object,
    default: () => ({})
  },
  salesData: {
    type: Array,
    default: () => []
  },
  topProducts: {
    type: Array,
    default: () => []
  },
  topVendors: {
    type: Array,
    default: () => []
  },
  logisticsMetrics: {
    type: Object,
    default: () => ({})
  },
  monthlyData: {
    type: Array,
    default: () => []
  },
  revenueChartData: {
    type: Array,
    default: () => []
  },
  dateFilter: {
    type: String,
    default: 'week'
  },
  startDate: {
    type: String,
    default: null
  },
  endDate: {
    type: String,
    default: null
  }
})

const dateFilter = ref(props.dateFilter)
const customStartDate = ref(props.startDate)
const customEndDate = ref(props.endDate)
const showCustomDatePicker = ref(props.dateFilter === 'custom')

// Watch for prop changes
watch(() => props.dateFilter, (newVal) => {
  dateFilter.value = newVal
  revenueChartFilter.value = newVal
  showCustomDatePicker.value = newVal === 'custom'
})

watch(() => props.startDate, (newVal) => {
  customStartDate.value = newVal
})

watch(() => props.endDate, (newVal) => {
  customEndDate.value = newVal
})

const filterForm = useForm({
  date_filter: props.dateFilter,
  start_date: props.startDate,
  end_date: props.endDate,
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const approveProduct = (productId) => {
  router.post(`/admin/products/${productId}/approve`, {}, {
    preserveScroll: true,
  })
}

const rejectProduct = (productId) => {
  if (confirm('Are you sure you want to reject this product?')) {
    router.post(`/admin/products/${productId}/reject`, {}, {
      preserveScroll: true,
    })
  }
}

const approveVehicle = (vehicleId) => {
  router.post(`/admin/vehicles/${vehicleId}/approve`, {}, {
    preserveScroll: true,
  })
}

const rejectVehicle = (vehicleId) => {
  const reason = prompt('Please provide a reason for rejecting this vehicle (optional):')
  router.post(`/admin/vehicles/${vehicleId}/reject`, {
    rejection_reason: reason || null
  }, {
    preserveScroll: true,
  })
}

const getImageUrl = (path) => {
  if (!path) return null
  if (path.startsWith('http')) return path
  return `/storage/${path}`
}

const applyDateFilter = (filter) => {
  dateFilter.value = filter
  showCustomDatePicker.value = filter === 'custom'
  
  if (filter === 'custom') {
    return // Wait for custom dates to be set
  }
  
  filterForm.date_filter = filter
  filterForm.start_date = null
  filterForm.end_date = null
  
  router.get('/admin/dashboard', filterForm.data(), {
    preserveState: true,
    preserveScroll: true,
    only: ['salesData', 'topVendors', 'topProducts', 'dateFilter', 'startDate', 'endDate'],
  })
}

const applyCustomDateFilter = () => {
  if (!customStartDate.value || !customEndDate.value) {
    alert('Please select both start and end dates')
    return
  }
  
  if (new Date(customStartDate.value) > new Date(customEndDate.value)) {
    alert('Start date cannot be after end date')
    return
  }
  
  filterForm.date_filter = 'custom'
  filterForm.start_date = customStartDate.value
  filterForm.end_date = customEndDate.value
  
  router.get('/admin/dashboard', filterForm.data(), {
    preserveState: true,
    preserveScroll: true,
    only: ['salesData', 'topVendors', 'topProducts', 'dateFilter', 'startDate', 'endDate'],
  })
}

const applyRevenueChartFilter = (filter) => {
  revenueChartFilter.value = filter
  showCustomDatePicker.value = filter === 'custom'
  
  if (filter === 'custom') {
    return // Wait for custom dates to be set
  }
  
  filterForm.date_filter = filter
  filterForm.start_date = null
  filterForm.end_date = null
  
  router.get('/admin/dashboard', filterForm.data(), {
    preserveState: true,
    preserveScroll: true,
    only: ['revenueChartData', 'dateFilter', 'startDate', 'endDate'],
  })
}

const applyCustomRevenueFilter = () => {
  if (!customStartDate.value || !customEndDate.value) {
    alert('Please select both start and end dates')
    return
  }
  
  if (new Date(customStartDate.value) > new Date(customEndDate.value)) {
    alert('Start date cannot be after end date')
    return
  }
  
  filterForm.date_filter = 'custom'
  filterForm.start_date = customStartDate.value
  filterForm.end_date = customEndDate.value
  
  router.get('/admin/dashboard', filterForm.data(), {
    preserveState: true,
    preserveScroll: true,
    only: ['revenueChartData', 'dateFilter', 'startDate', 'endDate'],
  })
}

// Initialize with default values to prevent undefined errors
const salesData = computed(() => Array.isArray(props.salesData) ? props.salesData : [])
const topVendors = computed(() => Array.isArray(props.topVendors) ? props.topVendors : [])

// Monthly data for charts
const monthlyData = computed(() => props.monthlyData || [])
const maxRevenue = computed(() => Math.max(...monthlyData.value.map(d => d.revenue), 1))
const maxOrders = computed(() => Math.max(...monthlyData.value.map(d => d.orders), 1))

// Revenue chart data (filtered)
const revenueChartData = computed(() => props.revenueChartData || [])
const revenueChartFilter = ref(props.dateFilter || 'week')
const maxRevenueChart = computed(() => {
  const revenues = revenueChartData.value.map(d => d.revenue || 0)
  return Math.max(...revenues, 1)
})

// Default empty chart data structure
const emptySalesChartData = {
  labels: [],
  datasets: [
    {
      label: 'Sales Revenue',
      data: [],
      borderColor: '#F68B1E',
      backgroundColor: 'rgba(246, 139, 30, 0.1)',
      tension: 0.4,
      fill: true,
      pointRadius: 5,
      pointHoverRadius: 7,
      pointBackgroundColor: '#F68B1E',
      pointBorderColor: '#fff',
      pointBorderWidth: 2,
      borderWidth: 3,
    }
  ]
}

// Charts now use SVG instead of Chart.js
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-3 sm:p-4 lg:p-5 xl:p-6 min-h-screen">
      <!-- Breadcrumbs -->
      <div class="mb-4 flex items-center justify-between">
        <div class="text-sm text-gray-600 dark:text-gray-400">
          <span class="font-medium text-gray-900 dark:text-white">tradefair-direct.ng</span> > Admin Dashboard
        </div>
      </div>

      <!-- Header -->
      <div class="mb-4 sm:mb-6">
        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-gray-900 dark:text-gray-50 mb-1">Dashboard Overview</h1>
        <p class="text-sm sm:text-base text-gray-600 dark:text-gray-400">Welcome back! Here's your platform overview</p>
      </div>

      <!-- Top Stats Cards - 3 Bigger Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        <!-- Total Revenue -->
        <Card class="relative overflow-hidden border border-gray-200 dark:border-gray-700 shadow-lg hover:shadow-xl transition-all duration-300 bg-white dark:bg-gray-800 rounded-xl group transform hover:scale-[1.02]">
          <div class="absolute top-0 right-0 w-32 h-32 bg-indigo-100/30 dark:bg-indigo-900/10 rounded-full blur-2xl -mr-16 -mt-16 group-hover:bg-indigo-100/50 transition-colors"></div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-3 pt-4 px-4 relative z-10">
            <CardTitle class="text-base font-semibold text-gray-700 dark:text-gray-300">Total Revenue</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
              <DollarSign class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="px-4 pb-4 relative z-10">
            <div class="text-4xl font-extrabold text-gray-900 dark:text-white mb-1">
              {{ formatCurrency(stats.total_revenue || 0) }}
            </div>
            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">All time revenue</p>
          </CardContent>
        </Card>

        <!-- Total Orders -->
        <Card class="relative overflow-hidden border border-gray-200 dark:border-gray-700 shadow-lg hover:shadow-xl transition-all duration-300 bg-white dark:bg-gray-800 rounded-xl group transform hover:scale-[1.02]">
          <div class="absolute top-0 right-0 w-32 h-32 bg-emerald-100/30 dark:bg-emerald-900/10 rounded-full blur-2xl -mr-16 -mt-16 group-hover:bg-emerald-100/50 transition-colors"></div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-3 pt-4 px-4 relative z-10">
            <CardTitle class="text-base font-semibold text-gray-700 dark:text-gray-300">Total Orders</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
              <ShoppingCart class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="px-4 pb-4 relative z-10">
            <div class="text-4xl font-extrabold text-gray-900 dark:text-white mb-1">
              {{ stats.total_orders || 0 }}
            </div>
            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">All orders</p>
          </CardContent>
        </Card>

        <!-- Total Vendors -->
        <Card class="relative overflow-hidden border border-gray-200 dark:border-gray-700 shadow-lg hover:shadow-xl transition-all duration-300 bg-white dark:bg-gray-800 rounded-xl group transform hover:scale-[1.02]">
          <div class="absolute top-0 right-0 w-32 h-32 bg-amber-100/30 dark:bg-amber-900/10 rounded-full blur-2xl -mr-16 -mt-16 group-hover:bg-amber-100/50 transition-colors"></div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-3 pt-4 px-4 relative z-10">
            <CardTitle class="text-base font-semibold text-gray-700 dark:text-gray-300">Total Vendors</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
              <Store class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="px-4 pb-4 relative z-10">
            <div class="text-4xl font-extrabold text-gray-900 dark:text-white mb-1">
              {{ stats.total_vendors || 0 }}
            </div>
            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Active vendors</p>
          </CardContent>
        </Card>
      </div>

      <!-- Bottom Stats Cards - Compact Design -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-8">
        <!-- Total Buyers -->
        <Card class="relative overflow-hidden border-l-4 border-indigo-500 border border-gray-200 dark:border-gray-700 shadow-md hover:shadow-lg transition-all duration-300 bg-white dark:bg-gray-800 rounded-lg group cursor-pointer">
          <CardContent class="p-4">
            <div class="flex items-center gap-3">
              <div class="h-10 w-10 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-sm flex-shrink-0">
                <Users class="h-5 w-5 text-white" />
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-0.5">Total Buyers</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white truncate">
                  {{ stats.total_buyers || 0 }}
                </p>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Total Logistics -->
        <Card class="relative overflow-hidden border-l-4 border-emerald-500 border border-gray-200 dark:border-gray-700 shadow-md hover:shadow-lg transition-all duration-300 bg-white dark:bg-gray-800 rounded-lg group cursor-pointer">
          <CardContent class="p-4">
            <div class="flex items-center gap-3">
              <div class="h-10 w-10 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shadow-sm flex-shrink-0">
                <Truck class="h-5 w-5 text-white" />
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-0.5">Total Logistics</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white truncate">
                  {{ stats.total_logistics || 0 }}
                </p>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Total Products -->
        <Card class="relative overflow-hidden border-l-4 border-amber-500 border border-gray-200 dark:border-gray-700 shadow-md hover:shadow-lg transition-all duration-300 bg-white dark:bg-gray-800 rounded-lg group cursor-pointer">
          <CardContent class="p-4">
            <div class="flex items-center gap-3">
              <div class="h-10 w-10 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center shadow-sm flex-shrink-0">
                <Package class="h-5 w-5 text-white" />
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-0.5">Total Products</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white truncate">
                  {{ stats.total_products || 0 }}
                </p>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Pending Vehicles Approval -->
        <Card class="relative overflow-hidden border-l-4 border-rose-500 border border-gray-200 dark:border-gray-700 shadow-md hover:shadow-lg transition-all duration-300 bg-white dark:bg-gray-800 rounded-lg group cursor-pointer" @click="router.visit('/admin/logistics')">
          <CardContent class="p-4">
            <div class="flex items-center gap-3">
              <div class="h-10 w-10 rounded-lg bg-gradient-to-br from-rose-500 to-pink-600 flex items-center justify-center shadow-sm flex-shrink-0">
                <Car class="h-5 w-5 text-white" />
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-0.5">Pending Vehicles</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white truncate">
                  {{ stats.pending_vehicles_count || 0 }}
                </p>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Pending Vendor KYC -->
        <Card class="relative overflow-hidden border-l-4 border-indigo-500 border border-gray-200 dark:border-gray-700 shadow-md hover:shadow-lg transition-all duration-300 bg-white dark:bg-gray-800 rounded-lg group cursor-pointer" @click="router.visit('/admin/kyc/vendors')">
          <CardContent class="p-4">
            <div class="flex items-center gap-3">
              <div class="h-10 w-10 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-sm flex-shrink-0">
                <FileCheck class="h-5 w-5 text-white" />
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-0.5">Vendor KYC</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white truncate">
                  {{ stats.pending_vendor_kyc_count || 0 }}
                </p>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Pending Logistics KYC -->
        <Card class="relative overflow-hidden border-l-4 border-emerald-500 border border-gray-200 dark:border-gray-700 shadow-md hover:shadow-lg transition-all duration-300 bg-white dark:bg-gray-800 rounded-lg group cursor-pointer" @click="router.visit('/admin/kyc/logistics')">
          <CardContent class="p-4">
            <div class="flex items-center gap-3">
              <div class="h-10 w-10 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shadow-sm flex-shrink-0">
                <Shield class="h-5 w-5 text-white" />
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-0.5">Logistics KYC</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white truncate">
                  {{ stats.pending_logistics_kyc_count || 0 }}
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Revenue Chart - Full Width Bar Chart -->
      <Card class="border border-gray-200 dark:border-gray-700 shadow-lg bg-white dark:bg-gray-800 rounded-xl mb-8">
        <CardHeader class="pb-4">
          <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
              <CardTitle class="text-xl font-bold text-gray-900 dark:text-white mb-1">Revenue Analytics</CardTitle>
              <p class="text-sm text-gray-600 dark:text-gray-400">Track your platform revenue over time</p>
            </div>
            <div class="flex items-center gap-2">
              <Filter class="h-4 w-4 text-gray-500 dark:text-gray-400" />
              <div class="flex items-center gap-1 flex-wrap">
                <Button
                  @click="applyRevenueChartFilter('today')"
                  :variant="revenueChartFilter === 'today' ? 'default' : 'outline'"
                  size="sm"
                  class="text-xs"
                >
                  Today
                </Button>
                <Button
                  @click="applyRevenueChartFilter('week')"
                  :variant="revenueChartFilter === 'week' ? 'default' : 'outline'"
                  size="sm"
                  class="text-xs"
                >
                  Last Week
                </Button>
                <Button
                  @click="applyRevenueChartFilter('month')"
                  :variant="revenueChartFilter === 'month' ? 'default' : 'outline'"
                  size="sm"
                  class="text-xs"
                >
                  Last Month
                </Button>
                <Button
                  @click="applyRevenueChartFilter('custom')"
                  :variant="revenueChartFilter === 'custom' ? 'default' : 'outline'"
                  size="sm"
                  class="text-xs"
                >
                  <Calendar class="h-3 w-3 mr-1" />
                  Custom
                </Button>
              </div>
            </div>
          </div>
          <!-- Custom Date Picker -->
          <div v-if="showCustomDatePicker && revenueChartFilter === 'custom'" class="mt-4 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg flex items-center gap-2">
            <Input
              v-model="customStartDate"
              type="date"
              placeholder="Start Date"
              class="flex-1"
            />
            <span class="text-gray-500 dark:text-gray-400">to</span>
            <Input
              v-model="customEndDate"
              type="date"
              placeholder="End Date"
              class="flex-1"
            />
            <Button
              @click="applyCustomRevenueFilter"
              size="sm"
              :disabled="!customStartDate || !customEndDate"
            >
              Apply
            </Button>
          </div>
        </CardHeader>
        <CardContent>
          <div v-if="revenueChartData.length === 0" class="h-96 flex items-center justify-center text-gray-500 dark:text-gray-400">
            <div class="text-center">
              <DollarSign class="h-16 w-16 mx-auto mb-4 text-gray-400 dark:text-gray-500" />
              <p class="text-lg font-semibold">No revenue data available</p>
              <p class="text-sm mt-1">Select a different time period to view revenue data</p>
            </div>
          </div>
          <div v-else class="relative">
            <!-- Bar Chart Container -->
            <div class="h-96 relative overflow-x-auto">
              <div class="flex items-end justify-between h-full gap-2 px-4 pb-12 min-w-full" style="min-width: max-content;">
                <div
                  v-for="(data, i) in revenueChartData"
                  :key="i"
                  class="flex flex-col items-center group relative flex-1"
                  :style="{ 
                    minWidth: revenueChartData.length > 30 ? '20px' : revenueChartData.length > 15 ? '30px' : '40px',
                    maxWidth: revenueChartData.length <= 10 ? '80px' : '60px'
                  }"
                >
                  <!-- Bar -->
                  <div
                    class="w-full rounded-t-lg transition-all duration-300 hover:opacity-90 cursor-pointer relative shadow-md hover:shadow-xl"
                    :style="{
                      height: `${Math.max((data.revenue || 0) / maxRevenueChart * 100, 2)}%`,
                      background: 'linear-gradient(to top, #3B82F6, #6366F1, #8B5CF6)',
                      minHeight: data.revenue > 0 ? '4px' : '0',
                      maxHeight: '100%'
                    }"
                    :title="`${data.label}: ${formatCurrency(data.revenue || 0)}`"
                  >
                    <!-- Hover tooltip -->
                    <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-3 py-2 bg-gray-900 dark:bg-gray-800 text-white text-xs rounded-lg opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap z-20 pointer-events-none shadow-xl">
                      <div class="font-bold mb-1">{{ data.label }}</div>
                      <div class="text-blue-300">{{ formatCurrency(data.revenue || 0) }}</div>
                      <div class="text-gray-400 text-xs mt-0.5">{{ data.orders || 0 }} orders</div>
                      <div class="absolute top-full left-1/2 transform -translate-x-1/2 border-4 border-transparent border-t-gray-900 dark:border-t-gray-800"></div>
                    </div>
                  </div>
                  <!-- Date Label -->
                  <div 
                    class="mt-3 text-xs text-gray-600 dark:text-gray-400 text-center font-medium whitespace-nowrap" 
                    :style="{ 
                      transform: revenueChartData.length > 20 ? 'rotate(-90deg)' : 'rotate(-45deg)',
                      transformOrigin: 'top left',
                      marginLeft: revenueChartData.length > 20 ? '0.5rem' : '0',
                      marginTop: revenueChartData.length > 20 ? '1rem' : '0.5rem',
                      width: revenueChartData.length > 20 ? '60px' : 'auto'
                    }"
                  >
                    {{ data.label }}
                  </div>
                </div>
              </div>
              
              <!-- Y-axis grid lines -->
              <div class="absolute inset-0 pointer-events-none pl-16 pr-4">
                <div
                  v-for="(_, i) in 5"
                  :key="i"
                  class="absolute left-16 right-4 border-t border-gray-200 dark:border-gray-700"
                  :style="{ bottom: `${(i / 4) * 100}%` }"
                ></div>
              </div>
              
              <!-- Y-axis labels -->
              <div class="absolute left-0 top-0 bottom-12 flex flex-col justify-between text-xs text-gray-600 dark:text-gray-400 pr-2 w-16">
                <span class="text-right font-semibold">{{ formatCurrency(maxRevenueChart) }}</span>
                <span class="text-right font-semibold">{{ formatCurrency(maxRevenueChart * 0.75) }}</span>
                <span class="text-right font-semibold">{{ formatCurrency(maxRevenueChart * 0.5) }}</span>
                <span class="text-right font-semibold">{{ formatCurrency(maxRevenueChart * 0.25) }}</span>
                <span class="text-right font-semibold">₦0</span>
              </div>
            </div>
            
            <!-- Summary Stats -->
            <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
              <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="flex items-center gap-3 p-4 bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 rounded-lg border border-blue-200 dark:border-blue-700">
                  <div class="h-12 w-12 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center shadow-md">
                    <DollarSign class="h-6 w-6 text-white" />
                  </div>
                  <div>
                    <p class="text-xs font-medium text-gray-600 dark:text-gray-400">Total Revenue</p>
                    <p class="text-lg font-bold text-gray-900 dark:text-white">
                      {{ formatCurrency(revenueChartData.reduce((sum, d) => sum + (d.revenue || 0), 0)) }}
                    </p>
                  </div>
                </div>
                <div class="flex items-center gap-3 p-4 bg-gradient-to-r from-emerald-50 to-teal-50 dark:from-emerald-900/20 dark:to-teal-900/20 rounded-lg border border-emerald-200 dark:border-emerald-700">
                  <div class="h-12 w-12 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shadow-md">
                    <ShoppingCart class="h-6 w-6 text-white" />
                  </div>
                  <div>
                    <p class="text-xs font-medium text-gray-600 dark:text-gray-400">Total Orders</p>
                    <p class="text-lg font-bold text-gray-900 dark:text-white">
                      {{ revenueChartData.reduce((sum, d) => sum + (d.orders || 0), 0).toLocaleString() }}
                    </p>
                  </div>
                </div>
                <div class="flex items-center gap-3 p-4 bg-gradient-to-r from-amber-50 to-orange-50 dark:from-amber-900/20 dark:to-orange-900/20 rounded-lg border border-amber-200 dark:border-amber-700">
                  <div class="h-12 w-12 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center shadow-md">
                    <TrendingUp class="h-6 w-6 text-white" />
                  </div>
                  <div>
                    <p class="text-xs font-medium text-gray-600 dark:text-gray-400">Average per Period</p>
                    <p class="text-lg font-bold text-gray-900 dark:text-white">
                      {{ formatCurrency(revenueChartData.length > 0 ? revenueChartData.reduce((sum, d) => sum + (d.revenue || 0), 0) / revenueChartData.length : 0) }}
                    </p>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Legend -->
            <div class="flex items-center gap-4 mt-6 pt-4 border-t border-gray-200 dark:border-gray-700">
              <div class="flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-blue-100 to-indigo-100 dark:from-blue-900/30 dark:to-indigo-900/30 rounded-lg border border-blue-200 dark:border-blue-700">
                <div class="w-4 h-4 rounded-full bg-gradient-to-r from-blue-500 via-indigo-500 to-purple-500 shadow-sm"></div>
                <span class="text-sm text-gray-700 dark:text-gray-300 font-bold">Revenue</span>
              </div>
              <div class="flex items-center gap-2 ml-auto text-sm text-gray-600 dark:text-gray-400">
                <TrendingUp class="h-4 w-4 text-blue-600 dark:text-blue-400" />
                <span class="font-semibold">
                  Period: {{ revenueChartFilter === 'today' ? 'Today' : revenueChartFilter === 'week' ? 'Last 7 Days' : revenueChartFilter === 'month' ? 'Last 30 Days' : 'Custom Range' }}
                </span>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Orders Overview Donut -->
      <Card class="border border-gray-200 dark:border-gray-700 shadow-lg bg-white dark:bg-gray-800 rounded-xl mb-8">
        <CardHeader>
          <CardTitle class="text-gray-900 dark:text-white">Orders Overview</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="flex items-center justify-center h-64">
            <div class="relative w-48 h-48">
              <!-- Donut Chart -->
              <svg class="w-full h-full transform -rotate-90" viewBox="0 0 200 200">
                <circle
                  cx="100"
                  cy="100"
                  r="80"
                  fill="none"
                  stroke="#E5E7EB"
                  stroke-width="20"
                />
                <circle
                  cx="100"
                  cy="100"
                  r="80"
                  fill="none"
                  stroke="#10B981"
                  stroke-width="20"
                  :stroke-dasharray="`${(stats.completed_orders / (stats.total_orders || 1)) * 502.4} 502.4`"
                  stroke-linecap="round"
                />
                <circle
                  cx="100"
                  cy="100"
                  r="80"
                  fill="none"
                  stroke="#F59E0B"
                  stroke-width="20"
                  :stroke-dasharray="`${(stats.pending_orders / (stats.total_orders || 1)) * 502.4} 502.4`"
                  :stroke-dashoffset="`-${(stats.completed_orders / (stats.total_orders || 1)) * 502.4}`"
                  stroke-linecap="round"
                />
              </svg>
              <div class="absolute inset-0 flex flex-col items-center justify-center">
                <div class="text-3xl font-bold text-gray-900 dark:text-white">
                  {{ stats.total_orders || 0 }}
                </div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Total Orders</div>
              </div>
            </div>
          </div>
          <!-- Legend -->
          <div class="flex flex-col gap-3 mt-4">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <div class="w-4 h-4 rounded-full bg-green-500"></div>
                <span class="text-sm text-gray-600 dark:text-gray-400">Completed</span>
              </div>
              <span class="text-sm font-semibold text-gray-900 dark:text-white">
                {{ stats.completed_orders || 0 }}
              </span>
            </div>
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <div class="w-4 h-4 rounded-full bg-yellow-500"></div>
                <span class="text-sm text-gray-600 dark:text-gray-400">Pending</span>
              </div>
              <span class="text-sm font-semibold text-gray-900 dark:text-white">
                {{ stats.pending_orders || 0 }}
              </span>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Recent Activities -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Recent Vendor Registrations -->
        <Card class="border-0 shadow-lg">
          <CardHeader>
            <div class="flex justify-between items-center">
              <CardTitle class="text-gray-900 dark:text-white">Recent Vendor Registrations</CardTitle>
              <Button variant="outline" size="sm" @click="router.visit('/admin/vendors')" class="text-sm">
                View All
                <ArrowUpRight class="h-4 w-4 ml-1" />
              </Button>
            </div>
          </CardHeader>
          <CardContent>
            <div v-if="!recentActivities.vendor_registrations || recentActivities.vendor_registrations.length === 0" class="text-center py-12 text-gray-500">
              <Store class="h-16 w-16 mx-auto mb-4 text-gray-400" />
              <p>No vendor registrations yet</p>
            </div>
            <div v-else class="space-y-3">
              <div 
                v-for="vendor in recentActivities.vendor_registrations" 
                :key="vendor.id" 
                class="flex items-center justify-between p-4 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer transition-all hover:shadow-md"
                @click="router.visit('/admin/vendors')"
              >
                <div class="flex-1 min-w-0">
                  <p class="font-semibold text-gray-900 dark:text-white truncate">{{ vendor.store_name }}</p>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ vendor.user_name }}</p>
                  <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                    {{ vendor.created_at }}
                  </p>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Recent Orders -->
        <Card class="border-0 shadow-lg">
          <CardHeader>
            <div class="flex justify-between items-center">
              <CardTitle class="text-gray-900 dark:text-white">Recent Orders</CardTitle>
              <Button variant="outline" size="sm" @click="router.visit('/admin/orders')" class="text-sm">
                View All
                <ArrowUpRight class="h-4 w-4 ml-1" />
              </Button>
            </div>
          </CardHeader>
          <CardContent>
            <div v-if="!recentActivities.recent_orders || recentActivities.recent_orders.length === 0" class="text-center py-12 text-gray-500">
              <ShoppingCart class="h-16 w-16 mx-auto mb-4 text-gray-400" />
              <p>No orders yet</p>
            </div>
            <div v-else class="space-y-3">
              <div 
                v-for="order in recentActivities.recent_orders" 
                :key="order.id"
                class="flex items-center justify-between p-4 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer transition-all hover:shadow-md"
                @click="router.visit(`/admin/orders/${order.id}`)"
              >
                <div class="flex-1 min-w-0">
                  <p class="font-semibold text-gray-900 dark:text-white truncate">{{ order.order_number }}</p>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ order.buyer_name }} → {{ order.vendor_name }}</p>
                  <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                    {{ order.created_at }}
                  </p>
                </div>
                <div class="ml-4 flex items-center gap-3">
                  <span class="font-semibold text-[#F68B1E]">{{ formatCurrency(order.total) }}</span>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Pending Approvals Section -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Pending Products Approval -->
        <Card class="border-0 shadow-lg">
          <CardHeader>
            <div class="flex items-center justify-between">
              <CardTitle class="text-gray-900 dark:text-white">Pending Products Approval</CardTitle>
              <Button @click="router.visit('/admin/products?approval_status=pending')" variant="outline" size="sm" class="text-sm">
                View All
                <ArrowUpRight class="h-4 w-4 ml-1" />
              </Button>
            </div>
          </CardHeader>
          <CardContent>
            <div v-if="!recentActivities.pending_products || recentActivities.pending_products.length === 0" class="text-center py-12 text-gray-500">
              <Package class="h-16 w-16 mx-auto mb-4 text-gray-400" />
              <p>No pending products for approval</p>
            </div>
            <div v-else class="space-y-3">
              <div 
                v-for="product in recentActivities.pending_products" 
                :key="product.id" 
                class="flex items-center justify-between p-4 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 transition-all"
              >
                <div class="flex-1 min-w-0">
                  <p class="font-semibold text-gray-900 dark:text-white">{{ product.name }}</p>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">SKU: {{ product.sku || 'N/A' }} | Vendor: {{ product.vendor_name }}</p>
                  <span class="text-xs text-gray-400 dark:text-gray-500 mt-1 block">{{ product.created_at }}</span>
                </div>
                <div class="flex items-center gap-2 ml-4">
                  <Button
                    @click="approveProduct(product.id)"
                    variant="ghost"
                    size="sm"
                    class="text-green-600 hover:text-green-700 hover:bg-green-50 dark:hover:bg-green-900/20"
                  >
                    <CheckCircle class="h-4 w-4 mr-1" />
                    Approve
                  </Button>
                  <Button
                    @click="rejectProduct(product.id)"
                    variant="ghost"
                    size="sm"
                    class="text-red-600 hover:text-red-700 hover:bg-red-50 dark:hover:bg-red-900/20"
                  >
                    <XCircle class="h-4 w-4 mr-1" />
                    Reject
                  </Button>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Pending Vehicles Approval -->
        <Card class="border-0 shadow-lg">
          <CardHeader>
            <div class="flex items-center justify-between">
              <CardTitle class="text-gray-900 dark:text-white">Pending Vehicles Approval</CardTitle>
              <Button @click="router.visit('/admin/logistics')" variant="outline" size="sm" class="text-sm">
                View All
                <ArrowUpRight class="h-4 w-4 ml-1" />
              </Button>
            </div>
          </CardHeader>
          <CardContent>
            <div v-if="!recentActivities.pending_vehicles || recentActivities.pending_vehicles.length === 0" class="text-center py-12 text-gray-500">
              <Car class="h-16 w-16 mx-auto mb-4 text-gray-400" />
              <p>No pending vehicles for approval</p>
            </div>
            <div v-else class="space-y-3">
              <div 
                v-for="vehicle in recentActivities.pending_vehicles" 
                :key="vehicle.id" 
                class="flex items-center justify-between p-4 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 transition-all"
              >
                <div class="flex items-center gap-3 flex-1 min-w-0">
                  <div v-if="vehicle.photos && vehicle.photos.length > 0" class="flex-shrink-0">
                    <img 
                      :src="getImageUrl(vehicle.photos[0])" 
                      :alt="vehicle.vehicle_type"
                      class="w-16 h-16 object-cover rounded-lg border-2 border-gray-200 dark:border-gray-700"
                    />
                  </div>
                  <div v-else class="flex-shrink-0 w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-lg flex items-center justify-center">
                    <Car class="h-8 w-8 text-gray-400" />
                  </div>
                  <div class="flex-1 min-w-0">
                    <p class="font-semibold text-gray-900 dark:text-white capitalize">{{ vehicle.vehicle_type }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                      {{ vehicle.plate_number || 'No Plate' }} | {{ vehicle.make || '' }} {{ vehicle.model || '' }}
                    </p>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Owner: {{ vehicle.logistics_user_name }}</p>
                    <span class="text-xs text-gray-400 dark:text-gray-500 mt-1 block">{{ vehicle.created_at }}</span>
                  </div>
                </div>
                <div class="flex items-center gap-2 ml-4">
                  <Button
                    @click="router.visit(`/admin/logistics/${vehicle.logistics_user_id}`)"
                    variant="ghost"
                    size="sm"
                    class="text-blue-600 hover:text-blue-700 hover:bg-blue-50 dark:hover:bg-blue-900/20"
                  >
                    <Eye class="h-4 w-4 mr-1" />
                    View
                  </Button>
                  <Button
                    @click="approveVehicle(vehicle.id)"
                    variant="ghost"
                    size="sm"
                    class="text-green-600 hover:text-green-700 hover:bg-green-50 dark:hover:bg-green-900/20"
                  >
                    <CheckCircle class="h-4 w-4 mr-1" />
                    Approve
                  </Button>
                  <Button
                    @click="rejectVehicle(vehicle.id)"
                    variant="ghost"
                    size="sm"
                    class="text-red-600 hover:text-red-700 hover:bg-red-50 dark:hover:bg-red-900/20"
                  >
                    <XCircle class="h-4 w-4 mr-1" />
                    Reject
                  </Button>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  </AdminDashboardLayout>
</template>

