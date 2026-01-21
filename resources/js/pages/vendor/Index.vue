<script setup>
import { computed } from 'vue'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { DollarSign, Package, ShoppingCart, TrendingUp, AlertCircle, Wallet, ArrowUpRight, Clock, Briefcase, Plus } from 'lucide-vue-next'

const props = defineProps({
  stats: {
    type: Object,
    default: () => ({
      total_revenue: 0,
      total_sales: 0,
      new_orders: 0,
      active_products: 0
    })
  },
  salesData: {
    type: Array,
    default: () => []
  },
  recentOrders: {
    type: Array,
    default: () => []
  },
  vendor: {
    type: Object,
    default: null
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

// Chart data
const salesChartData = computed(() => {
  if (!props.salesData || props.salesData.length === 0) return []
  
  // Sort by date to ensure proper order
  const sorted = [...props.salesData].sort((a, b) => {
    const dateA = new Date(a.date)
    const dateB = new Date(b.date)
    return dateA - dateB
  })
  
  return sorted.map(item => ({
    date: item.date,
    total: parseFloat(item.total || 0),
    count: parseInt(item.count || 0)
  }))
})

const maxSales = computed(() => {
  if (salesChartData.value.length === 0) return 1
  const sales = salesChartData.value.map(d => d.total)
  const max = Math.max(...sales, 1)
  // Round up to nearest nice number for better chart display
  if (max < 1000) return Math.ceil(max / 100) * 100
  if (max < 10000) return Math.ceil(max / 1000) * 1000
  return Math.ceil(max / 10000) * 10000
})

const totalSales = computed(() => {
  return salesChartData.value.reduce((sum, item) => sum + item.total, 0)
})
</script>

<template>
  <VendorDashboardLayout>
    <div class="p-3 sm:p-4 lg:p-5 xl:p-6 min-h-screen">
      <!-- Breadcrumbs -->
      <div class="mb-4 flex items-center justify-between">
        <div class="text-sm text-gray-600">
          <span class="font-medium text-gray-900">tradefair-direct.ng</span> > Dashboard
        </div>
      </div>

      <!-- Header -->
      <div class="mb-4 sm:mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
          <div>
            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-gray-900 mb-1">Dashboard</h1>
            <p class="text-sm sm:text-base text-gray-600">Welcome back! Here's your store overview</p>
          </div>
          <Button 
            @click="router.visit('/vendor/jobs/create')" 
            class="bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white font-bold shadow-lg hover:shadow-xl transition-all transform hover:scale-105 whitespace-nowrap"
            size="lg"
          >
            <Briefcase class="h-5 w-5 mr-2" />
            Post a Job
            <Plus class="h-4 w-4 ml-2" />
          </Button>
        </div>
      </div>

      <!-- KYC Warning Banner -->
      <div v-if="vendor && vendor.kyc_status !== 'approved'" class="mb-6">
        <Card :class="[
          vendor.kyc_status === 'rejected' 
            ? 'border-red-200 bg-red-50 dark:bg-red-900/20 border-2' 
            : vendor.kyc_status === 'submitted'
            ? 'border-yellow-200 bg-yellow-50 dark:bg-yellow-900/20 border-2'
            : 'border-orange-200 bg-orange-50 dark:bg-orange-900/20 border-2'
        ]">
          <CardContent class="pt-6">
            <div class="flex items-center gap-3">
              <AlertCircle :class="[
                'h-5 w-5',
                vendor.kyc_status === 'rejected' 
                  ? 'text-red-600 dark:text-red-400' 
                  : vendor.kyc_status === 'submitted'
                  ? 'text-yellow-600 dark:text-yellow-400'
                  : 'text-orange-600 dark:text-orange-400'
              ]" />
              <div class="flex-1">
                <p class="font-semibold" :class="[
                  vendor.kyc_status === 'rejected' 
                    ? 'text-red-800 dark:text-red-200' 
                    : vendor.kyc_status === 'submitted'
                    ? 'text-yellow-800 dark:text-yellow-200'
                    : 'text-orange-800 dark:text-orange-200'
                ]">
                  <span v-if="vendor.kyc_status === 'pending'">KYC Verification Required</span>
                  <span v-else-if="vendor.kyc_status === 'submitted'">KYC Pending Approval</span>
                  <span v-else-if="vendor.kyc_status === 'rejected'">KYC Rejected</span>
                </p>
                <p class="text-sm mt-1" :class="[
                  vendor.kyc_status === 'rejected' 
                    ? 'text-red-700 dark:text-red-300' 
                    : vendor.kyc_status === 'submitted'
                    ? 'text-yellow-700 dark:text-yellow-300'
                    : 'text-orange-700 dark:text-orange-300'
                ]">
                  <span v-if="vendor.kyc_status === 'pending'">
                    You must complete KYC verification before you can create products or jobs. Please submit your KYC documents now.
                  </span>
                  <span v-else-if="vendor.kyc_status === 'submitted'">
                    Your KYC documents are under review. You'll be notified once approved.
                  </span>
                  <span v-else-if="vendor.kyc_status === 'rejected'">
                    {{ vendor.kyc_rejection_reason || 'Your KYC was rejected. Please resubmit with corrected documents.' }}
                  </span>
                </p>
              </div>
              <Button 
                @click="router.visit('/vendor/kyc')" 
                :class="[
                  vendor.kyc_status === 'rejected' 
                    ? 'bg-red-600 hover:bg-red-700' 
                    : vendor.kyc_status === 'submitted'
                    ? 'bg-yellow-600 hover:bg-yellow-700'
                    : 'bg-orange-600 hover:bg-orange-700'
                ]"
                size="sm"
              >
                {{ vendor.kyc_status === 'submitted' ? 'View Status' : 'Complete KYC' }}
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Stats Cards - White Background Design -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-6">
        <!-- Total Revenue -->
        <Card class="relative overflow-hidden border border-gray-200 dark:border-gray-700 shadow-lg hover:shadow-xl transition-all duration-300 bg-white dark:bg-gray-800 rounded-xl group transform hover:scale-[1.02]">
          <div class="absolute top-0 right-0 w-32 h-32 bg-indigo-100/30 dark:bg-indigo-900/10 rounded-full blur-2xl -mr-16 -mt-16 group-hover:bg-indigo-100/50 transition-colors"></div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-3 pt-4 px-4 relative z-10">
            <CardTitle class="text-sm font-semibold text-gray-700 dark:text-gray-300">Total Revenue</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
              <DollarSign class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="px-4 pb-4 relative z-10">
            <div class="text-3xl font-extrabold text-gray-900 dark:text-white mb-1">
              {{ formatCurrency(stats.total_revenue || 0) }}
            </div>
            <p class="text-xs font-medium text-gray-600 dark:text-gray-400">From paid orders</p>
          </CardContent>
        </Card>

        <!-- Total Sales -->
        <Card class="relative overflow-hidden border border-gray-200 dark:border-gray-700 shadow-lg hover:shadow-xl transition-all duration-300 bg-white dark:bg-gray-800 rounded-xl group transform hover:scale-[1.02]">
          <div class="absolute top-0 right-0 w-32 h-32 bg-emerald-100/30 dark:bg-emerald-900/10 rounded-full blur-2xl -mr-16 -mt-16 group-hover:bg-emerald-100/50 transition-colors"></div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-3 pt-4 px-4 relative z-10">
            <CardTitle class="text-sm font-semibold text-gray-700 dark:text-gray-300">Total Sales</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
              <TrendingUp class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="px-4 pb-4 relative z-10">
            <div class="text-3xl font-extrabold text-gray-900 dark:text-white mb-1">
              {{ stats.total_sales || 0 }}
            </div>
            <p class="text-xs font-medium text-gray-600 dark:text-gray-400">Total orders</p>
          </CardContent>
        </Card>

        <!-- New Orders -->
        <Card class="relative overflow-hidden border border-gray-200 dark:border-gray-700 shadow-lg hover:shadow-xl transition-all duration-300 bg-white dark:bg-gray-800 rounded-xl group cursor-pointer transform hover:scale-[1.02]" @click="router.visit('/vendor/orders')">
          <div class="absolute top-0 right-0 w-32 h-32 bg-amber-100/30 dark:bg-amber-900/10 rounded-full blur-2xl -mr-16 -mt-16 group-hover:bg-amber-100/50 transition-colors"></div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-3 pt-4 px-4 relative z-10">
            <CardTitle class="text-sm font-semibold text-gray-700 dark:text-gray-300">New Orders</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
              <ShoppingCart class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="px-4 pb-4 relative z-10">
            <div class="text-3xl font-extrabold text-gray-900 dark:text-white mb-1">
              {{ stats.new_orders || 0 }}
            </div>
            <p class="text-xs font-medium text-gray-600 dark:text-gray-400">Pending processing</p>
          </CardContent>
        </Card>

        <!-- Active Products -->
        <Card class="relative overflow-hidden border border-gray-200 dark:border-gray-700 shadow-lg hover:shadow-xl transition-all duration-300 bg-white dark:bg-gray-800 rounded-xl group cursor-pointer transform hover:scale-[1.02]" @click="router.visit('/vendor/products')">
          <div class="absolute top-0 right-0 w-32 h-32 bg-rose-100/30 dark:bg-rose-900/10 rounded-full blur-2xl -mr-16 -mt-16 group-hover:bg-rose-100/50 transition-colors"></div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-3 pt-4 px-4 relative z-10">
            <CardTitle class="text-sm font-semibold text-gray-700 dark:text-gray-300">Active Products</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-rose-500 to-pink-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
              <Package class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="px-4 pb-4 relative z-10">
            <div class="text-3xl font-extrabold text-gray-900 dark:text-white mb-1">
              {{ stats.active_products || 0 }}
            </div>
            <p class="text-xs font-medium text-gray-600 dark:text-gray-400">Currently active</p>
          </CardContent>
        </Card>
      </div>

      <!-- Sales Trend Chart - Full Width -->
      <Card class="border-0 shadow-lg bg-gradient-to-br from-orange-50/50 to-red-50/50 rounded-xl overflow-hidden relative mb-4 sm:mb-6">
          <div class="absolute top-0 right-0 w-40 h-40 bg-orange-200/20 rounded-full blur-3xl -mr-20 -mt-20"></div>
          <div class="absolute bottom-0 left-0 w-32 h-32 bg-red-200/20 rounded-full blur-3xl -ml-16 -mb-16"></div>
          <CardHeader class="pb-3 pt-4 px-4 relative z-10">
            <div class="flex justify-between items-center">
              <CardTitle class="text-gray-900 font-bold text-base">Sales Trend</CardTitle>
              <div class="flex items-center gap-2 px-3 py-1.5 bg-gradient-to-r from-orange-500 to-red-500 rounded-lg text-xs text-white font-bold shadow-md">
                <Clock class="h-3 w-3" />
                <span>Last 30 Days</span>
              </div>
            </div>
          </CardHeader>
          <CardContent class="px-4 pb-4 relative z-10">
            <div v-if="salesChartData.length === 0" class="h-48 flex items-center justify-center text-gray-500">
              <div class="text-center">
                <div class="bg-gradient-to-br from-orange-100 to-red-100 w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-3 border-2 border-orange-200">
                  <DollarSign class="h-8 w-8 text-orange-600" />
                </div>
                <p class="font-semibold">No sales data available</p>
              </div>
            </div>
            <div v-else class="h-64 sm:h-80 relative chart-container">
              <!-- SVG Line Chart -->
              <svg class="w-full h-full" viewBox="0 0 800 320" preserveAspectRatio="xMidYMid meet">
                <!-- Gradient definitions -->
                <defs>
                  <linearGradient id="salesGradient" x1="0%" y1="0%" x2="0%" y2="100%">
                    <stop offset="0%" style="stop-color:#3B82F6;stop-opacity:0.3" />
                    <stop offset="50%" style="stop-color:#6366F1;stop-opacity:0.2" />
                    <stop offset="100%" style="stop-color:#8B5CF6;stop-opacity:0.05" />
                  </linearGradient>
                  <linearGradient id="salesLine" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" style="stop-color:#3B82F6" />
                    <stop offset="50%" style="stop-color:#6366F1" />
                    <stop offset="100%" style="stop-color:#8B5CF6" />
                  </linearGradient>
                </defs>
                
                <!-- Grid lines -->
                <g v-for="(_, i) in 5" :key="`grid-${i}`">
                  <line
                    :x1="80"
                    :y1="40 + (i * 60)"
                    :x2="780"
                    :y2="40 + (i * 60)"
                    stroke="#3B82F6"
                    stroke-opacity="0.1"
                    stroke-width="1"
                    stroke-dasharray="4,4"
                  />
                </g>
                
                <!-- Y-axis labels -->
                <text
                  v-for="(_, i) in 5"
                  :key="`y-label-${i}`"
                  :x="75"
                  :y="45 + (i * 60)"
                  text-anchor="end"
                  class="text-xs font-bold fill-gray-600"
                  :style="{ fontSize: '11px' }"
                >
                  {{ formatCurrency(maxSales * (1 - i / 4)) }}
                </text>
                
                <!-- Chart area (filled area under line) -->
                <path
                  v-if="salesChartData.length > 0"
                  :d="`M ${80},${280} ${salesChartData.map((data, i) => {
                    const x = 80 + ((i / (salesChartData.length - 1 || 1)) * 700);
                    const y = 40 + (280 - 40) * (1 - (parseFloat(data.total || 0) / maxSales));
                    return `L ${x},${y}`;
                  }).join(' ')} L ${80 + 700},${280} Z`"
                  fill="url(#salesGradient)"
                />
                
                <!-- Sales line -->
                <polyline
                  v-if="salesChartData.length > 0"
                  :points="salesChartData.map((data, i) => {
                    const x = 80 + ((i / (salesChartData.length - 1 || 1)) * 700);
                    const y = 40 + (280 - 40) * (1 - (parseFloat(data.total || 0) / maxSales));
                    return `${x},${y}`;
                  }).join(' ')"
                  fill="none"
                  stroke="url(#salesLine)"
                  stroke-width="3.5"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                />
                
                <!-- Data points -->
                <g v-for="(data, i) in salesChartData" :key="`point-${i}`">
                  <circle
                    :cx="80 + ((i / (salesChartData.length - 1 || 1)) * 700)"
                    :cy="40 + (280 - 40) * (1 - (parseFloat(data.total || 0) / maxSales))"
                    r="6"
                    fill="#fff"
                    stroke="url(#salesLine)"
                    stroke-width="3"
                    class="cursor-pointer hover:r-8 transition-all"
                  >
                    <title>{{ formatCurrency(data.total || 0) }} - {{ data.date ? new Date(data.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : '' }}</title>
                  </circle>
                </g>
                
                <!-- X-axis labels (dates) -->
                <g v-for="(data, i) in salesChartData" :key="`x-label-${i}`" v-if="i % Math.ceil(salesChartData.length / 10) === 0 || i === salesChartData.length - 1">
                  <text
                    :x="80 + ((i / (salesChartData.length - 1 || 1)) * 700)"
                    y="300"
                    text-anchor="middle"
                    class="text-xs font-semibold fill-gray-600"
                    :style="{ fontSize: '10px' }"
                  >
                    {{ data.date ? new Date(data.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : '' }}
                  </text>
                </g>
              </svg>
            </div>
            <!-- Legend -->
            <div class="flex items-center gap-4 mt-4 pt-3 border-t border-gray-200 dark:border-gray-700">
              <div class="flex items-center gap-2 px-3 py-1.5 bg-gradient-to-r from-blue-100 to-indigo-100 dark:from-blue-900/30 dark:to-indigo-900/30 rounded-lg border border-blue-200 dark:border-blue-700">
                <div class="w-3 h-3 rounded-full bg-gradient-to-r from-blue-500 via-indigo-500 to-purple-500 shadow-sm"></div>
                <span class="text-xs text-gray-700 dark:text-gray-300 font-bold">Sales Trend</span>
              </div>
              <div class="flex items-center gap-2 ml-auto px-3 py-1.5 bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 rounded-lg border border-blue-200 dark:border-blue-700">
                <TrendingUp class="h-4 w-4 text-blue-600 dark:text-blue-400" />
                <span class="text-xs font-extrabold text-gray-900 dark:text-gray-100">
                  Total: {{ formatCurrency(totalSales) }}
                </span>
              </div>
            </div>
          </CardContent>
        </Card>

      <!-- Earnings Summary and Recent Orders Row -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 sm:gap-4 mb-4 sm:mb-6">
        <!-- Earnings Summary -->
        <Card class="border-0 shadow-lg bg-gradient-to-br from-orange-50/50 via-white to-red-50/50 rounded-xl overflow-hidden relative">
          <div class="absolute top-0 right-0 w-40 h-40 bg-orange-200/20 rounded-full blur-3xl -mr-20 -mt-20"></div>
          <div class="absolute bottom-0 left-0 w-32 h-32 bg-red-200/20 rounded-full blur-3xl -ml-16 -mb-16"></div>
          <CardHeader class="pb-3 pt-4 px-4 relative z-10">
            <CardTitle class="text-gray-900 font-bold text-base">Earnings Summary</CardTitle>
          </CardHeader>
          <CardContent class="flex flex-col gap-3 px-4 pb-4 relative z-10">
            <div class="flex justify-between items-center p-4 bg-gradient-to-r from-orange-50 via-white to-orange-50/80 rounded-xl border-2 border-orange-200 shadow-md">
              <div class="flex items-center gap-2">
                <div class="h-8 w-8 rounded-lg bg-gradient-to-br from-orange-500 to-orange-600 flex items-center justify-center shadow-md">
                  <Wallet class="h-4 w-4 text-white" />
                </div>
                <span class="text-sm font-bold text-gray-700">Current Balance:</span>
              </div>
              <span class="text-2xl font-extrabold bg-gradient-to-r from-orange-600 to-red-600 bg-clip-text text-transparent">{{ formatCurrency(stats.total_revenue || 0) }}</span>
            </div>
            <div class="flex justify-between items-center p-4 bg-gradient-to-r from-red-50 via-white to-red-50/80 rounded-xl border-2 border-red-200 shadow-md">
              <div class="flex items-center gap-2">
                <div class="h-8 w-8 rounded-lg bg-gradient-to-br from-red-500 to-red-600 flex items-center justify-center shadow-md">
                  <Clock class="h-4 w-4 text-white" />
                </div>
                <span class="text-sm font-bold text-gray-700">Pending Payouts:</span>
              </div>
              <span class="text-lg font-extrabold text-gray-700">₦0.00</span>
            </div>
            <Button 
              class="w-full h-11 bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white font-bold shadow-lg hover:shadow-xl transition-all transform hover:scale-[1.02]" 
              @click="router.visit('/vendor/earnings/payout-requests')"
            >
              <Wallet class="h-4 w-4 mr-2" />
              Request Payout
            </Button>
          </CardContent>
        </Card>

        <!-- Recent Orders -->
        <Card class="border-0 shadow-lg border-2 border-gray-200 dark:border-gray-700">
        <CardHeader>
          <div class="flex justify-between items-center">
            <CardTitle class="text-gray-900 dark:text-white">Recent Orders</CardTitle>
            <Button variant="outline" size="sm" @click="router.visit('/vendor/orders')" class="text-sm">
              View All
              <ArrowUpRight class="h-4 w-4 ml-1" />
            </Button>
          </div>
        </CardHeader>
        <CardContent>
          <div v-if="!recentOrders || recentOrders.length === 0" class="text-center py-12 text-gray-500">
            <ShoppingCart class="h-16 w-16 mx-auto mb-4 text-gray-400" />
            <p class="mb-2">No orders yet</p>
            <Button variant="outline" class="mt-4" @click="router.visit('/vendor/products/new')">
              Add Products
            </Button>
          </div>
          <div v-else class="space-y-3">
            <div 
              v-for="order in recentOrders" 
              :key="order.id"
              class="flex items-center justify-between p-4 border-2 border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer transition-all hover:shadow-md"
              @click="router.visit(`/vendor/orders/${order.id}`)"
            >
              <div class="flex-1 min-w-0">
                <p class="font-semibold text-gray-900 dark:text-white truncate">{{ order.order_number || `#${order.id}` }}</p>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ formatCurrency(order.total || 0) }}</p>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                  {{ new Date(order.created_at).toLocaleDateString() }}
                </p>
              </div>
              <div class="ml-4 flex items-center gap-3">
                <span 
                  :class="[
                    'px-3 py-1 rounded-full text-xs font-medium',
                    order.status === 'delivered' ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300' :
                    order.status === 'pending' ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300' :
                    'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300'
                  ]"
                >
                  {{ order.status }}
                </span>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>
      </div>
    </div>
  </VendorDashboardLayout>
</template>

<style scoped>
/* Custom thin scrollbar for chart container */
.chart-container::-webkit-scrollbar {
  width: 6px;
  height: 6px;
}

.chart-container::-webkit-scrollbar-track {
  background: transparent;
  border-radius: 10px;
}

.chart-container::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 10px;
  transition: background 0.2s;
}

.chart-container::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}

.dark .chart-container::-webkit-scrollbar-thumb {
  background: #475569;
}

.dark .chart-container::-webkit-scrollbar-thumb:hover {
  background: #64748b;
}

/* Firefox scrollbar */
.chart-container {
  scrollbar-width: thin;
  scrollbar-color: #cbd5e1 transparent;
}

.dark .chart-container {
  scrollbar-color: #475569 transparent;
}
</style>
