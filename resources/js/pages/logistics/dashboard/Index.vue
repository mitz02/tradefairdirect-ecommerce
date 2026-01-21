<script setup>
import { computed } from 'vue'
import LogisticsDashboardLayout from "@/components/layout/logistics/LogisticsDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { Package, Truck, Wallet, Star, Clock, CheckCircle, AlertCircle, TrendingUp, DollarSign, Bell } from 'lucide-vue-next'

const props = defineProps({
  stats: {
    type: Object,
    default: () => ({})
  },
  recentOrders: {
    type: Array,
    default: () => []
  },
  recentNotifications: {
    type: Array,
    default: () => []
  },
  logisticsUser: {
    type: Object,
    default: null
  },
  kyc_status: {
    type: String,
    default: 'pending'
  },
  kyc_completed: {
    type: Boolean,
    default: false
  },
  ordersData: {
    type: Array,
    default: () => []
  },
  earningsData: {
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

const getStatusColor = (status) => {
  const colors = {
    'new': 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
    'accepted': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
    'picked_up': 'bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-300',
    'in_transit': 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/20 dark:text-indigo-300',
    'delivered': 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    'completed': 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    'cancelled': 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
  }
  return colors[status] || 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300'
}

// Chart data
const ordersChartData = computed(() => {
  if (!props.ordersData || props.ordersData.length === 0) return []
  return props.ordersData.map(item => ({
    date: item.date,
    count: parseInt(item.count || 0)
  }))
})

const maxOrders = computed(() => {
  if (ordersChartData.value.length === 0) return 1
  const orders = ordersChartData.value.map(d => d.count)
  return Math.max(...orders, 1)
})

const earningsChartData = computed(() => {
  if (!props.earningsData || props.earningsData.length === 0) return []
  return props.earningsData.map(item => ({
    date: item.date,
    total: parseFloat(item.total || 0)
  }))
})

const maxEarnings = computed(() => {
  if (earningsChartData.value.length === 0) return 1
  const earnings = earningsChartData.value.map(d => d.total)
  return Math.max(...earnings, 1)
})

const totalEarnings = computed(() => {
  return earningsChartData.value.reduce((sum, item) => sum + item.total, 0)
})
</script>

<template>
  <LogisticsDashboardLayout>
    <div class="p-4 lg:p-6 bg-[#FFF8F0] dark:bg-gray-900 min-h-screen">
      <!-- Breadcrumbs -->
      <div class="mb-4 flex items-center justify-between">
        <div class="text-sm text-gray-600 dark:text-gray-400">
          <span class="font-medium text-gray-900 dark:text-white">tradefair-direct.ng</span> > Logistics Dashboard
        </div>
      </div>

      <!-- Header -->
      <div class="mb-8">
        <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-2">Logistics Dashboard</h1>
        <p class="text-gray-600 dark:text-gray-400">Welcome back! Here's your overview</p>
      </div>

      <!-- KYC Warning Banner -->
      <div v-if="!kyc_completed || (kyc_status !== 'approved' && kyc_status !== 'pending')" class="mb-6">
        <Card :class="[
          kyc_status === 'rejected' 
            ? 'border-red-200 bg-red-50 dark:bg-red-900/20' 
            : kyc_status === 'pending'
            ? 'border-yellow-200 bg-yellow-50 dark:bg-yellow-900/20'
            : 'border-orange-200 bg-orange-50 dark:bg-orange-900/20'
        ]">
          <CardContent class="pt-6">
            <div class="flex items-center gap-3">
              <AlertCircle :class="[
                'h-5 w-5',
                kyc_status === 'rejected' 
                  ? 'text-red-600 dark:text-red-400' 
                  : kyc_status === 'pending'
                  ? 'text-yellow-600 dark:text-yellow-400'
                  : 'text-orange-600 dark:text-orange-400'
              ]" />
              <div class="flex-1">
                <p class="font-semibold" :class="[
                  kyc_status === 'rejected' 
                    ? 'text-red-800 dark:text-red-200' 
                    : kyc_status === 'pending'
                    ? 'text-yellow-800 dark:text-yellow-200'
                    : 'text-orange-800 dark:text-orange-200'
                ]">
                  <span v-if="!kyc_completed">KYC Verification Required</span>
                  <span v-else-if="kyc_status === 'pending'">KYC Pending Approval</span>
                  <span v-else-if="kyc_status === 'rejected'">KYC Rejected</span>
                </p>
                <p class="text-sm mt-1" :class="[
                  kyc_status === 'rejected' 
                    ? 'text-red-700 dark:text-red-300' 
                    : kyc_status === 'pending'
                    ? 'text-yellow-700 dark:text-yellow-300'
                    : 'text-orange-700 dark:text-orange-300'
                ]">
                  <span v-if="!kyc_completed">
                    You must complete KYC verification before buyers can see you. Please submit your KYC documents now.
                  </span>
                  <span v-else-if="kyc_status === 'pending'">
                    Your KYC documents are under review. You'll be notified once approved.
                  </span>
                  <span v-else-if="kyc_status === 'rejected'">
                    Your KYC was rejected. Please resubmit with corrected documents.
                  </span>
                </p>
              </div>
              <Button 
                @click="router.visit('/logistics/kyc')" 
                :class="[
                  kyc_status === 'rejected' 
                    ? 'bg-red-600 hover:bg-red-700' 
                    : kyc_status === 'pending'
                    ? 'bg-yellow-600 hover:bg-yellow-700'
                    : 'bg-orange-600 hover:bg-orange-700'
                ]"
                size="sm"
              >
                {{ kyc_status === 'pending' ? 'View Status' : 'Complete KYC' }}
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Stats Cards - White Background Design -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Total Orders -->
        <Card class="relative overflow-hidden border border-gray-200 dark:border-gray-700 shadow-lg hover:shadow-xl transition-all duration-300 bg-white dark:bg-gray-800 rounded-xl group transform hover:scale-[1.02]">
          <div class="absolute top-0 right-0 w-32 h-32 bg-indigo-100/30 dark:bg-indigo-900/10 rounded-full blur-2xl -mr-16 -mt-16 group-hover:bg-indigo-100/50 transition-colors"></div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-3 pt-4 px-4 relative z-10">
            <CardTitle class="text-sm font-semibold text-gray-700 dark:text-gray-300">Total Orders</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
              <Package class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="px-4 pb-4 relative z-10">
            <div class="text-3xl font-extrabold text-gray-900 dark:text-white mb-1">{{ stats.total_orders || 0 }}</div>
            <p class="text-xs font-medium text-gray-600 dark:text-gray-400">All time orders</p>
          </CardContent>
        </Card>

        <!-- Completed Orders -->
        <Card class="relative overflow-hidden border border-gray-200 dark:border-gray-700 shadow-lg hover:shadow-xl transition-all duration-300 bg-white dark:bg-gray-800 rounded-xl group transform hover:scale-[1.02]">
          <div class="absolute top-0 right-0 w-32 h-32 bg-emerald-100/30 dark:bg-emerald-900/10 rounded-full blur-2xl -mr-16 -mt-16 group-hover:bg-emerald-100/50 transition-colors"></div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-3 pt-4 px-4 relative z-10">
            <CardTitle class="text-sm font-semibold text-gray-700 dark:text-gray-300">Completed Orders</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
              <CheckCircle class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="px-4 pb-4 relative z-10">
            <div class="text-3xl font-extrabold text-gray-900 dark:text-white mb-1">{{ stats.completed_orders || 0 }}</div>
            <p class="text-xs font-medium text-gray-600 dark:text-gray-400">Successfully delivered</p>
          </CardContent>
        </Card>

        <!-- Wallet Balance -->
        <Card class="relative overflow-hidden border border-gray-200 dark:border-gray-700 shadow-lg hover:shadow-xl transition-all duration-300 bg-white dark:bg-gray-800 rounded-xl group cursor-pointer transform hover:scale-[1.02]" @click="router.visit('/logistics/wallet')">
          <div class="absolute top-0 right-0 w-32 h-32 bg-amber-100/30 dark:bg-amber-900/10 rounded-full blur-2xl -mr-16 -mt-16 group-hover:bg-amber-100/50 transition-colors"></div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-3 pt-4 px-4 relative z-10">
            <CardTitle class="text-sm font-semibold text-gray-700 dark:text-gray-300">Wallet Balance</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
              <Wallet class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="px-4 pb-4 relative z-10">
            <div class="text-3xl font-extrabold text-gray-900 dark:text-white mb-1">{{ formatCurrency(stats.wallet_balance || 0) }}</div>
            <p class="text-xs font-medium text-gray-600 dark:text-gray-400">Available: {{ formatCurrency(stats.withdrawable_balance || 0) }}</p>
          </CardContent>
        </Card>

        <!-- Average Rating -->
        <Card class="relative overflow-hidden border border-gray-200 dark:border-gray-700 shadow-lg hover:shadow-xl transition-all duration-300 bg-white dark:bg-gray-800 rounded-xl group transform hover:scale-[1.02]">
          <div class="absolute top-0 right-0 w-32 h-32 bg-rose-100/30 dark:bg-rose-900/10 rounded-full blur-2xl -mr-16 -mt-16 group-hover:bg-rose-100/50 transition-colors"></div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-3 pt-4 px-4 relative z-10">
            <CardTitle class="text-sm font-semibold text-gray-700 dark:text-gray-300">Average Rating</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-rose-500 to-pink-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
              <Star class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="px-4 pb-4 relative z-10">
            <div class="text-3xl font-extrabold text-gray-900 dark:text-white mb-1">
              {{ stats.average_rating !== null && stats.average_rating !== undefined ? Number(stats.average_rating).toFixed(1) : '0.0' }}
            </div>
            <p class="text-xs font-medium text-gray-600 dark:text-gray-400">Success rate: {{ Number(stats?.success_rate ?? 0).toFixed(1) }}%</p>
          </CardContent>
        </Card>
      </div>

      <!-- Charts Section -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Orders Trend Chart -->
        <Card class="border-0 shadow-lg">
          <CardHeader>
            <CardTitle class="text-gray-900 dark:text-white">Orders Trend (Last 30 Days)</CardTitle>
          </CardHeader>
          <CardContent>
            <div v-if="ordersChartData.length === 0" class="h-64 flex items-center justify-center text-gray-500">
              <div class="text-center">
                <Package class="h-16 w-16 mx-auto mb-4 text-gray-400" />
                <p>No orders data available</p>
              </div>
            </div>
            <div v-else class="h-80 relative chart-container overflow-x-auto">
              <!-- Chart Area - Bar Chart -->
              <div class="flex items-end justify-between h-full gap-2 px-4 pb-8 min-w-full" style="min-width: max-content;">
                <div
                  v-for="(data, i) in ordersChartData"
                  :key="i"
                  class="flex flex-col items-center group relative"
                  :style="{ 
                    width: ordersChartData.length > 20 ? '40px' : ordersChartData.length > 10 ? '50px' : '60px',
                    minWidth: ordersChartData.length > 20 ? '40px' : ordersChartData.length > 10 ? '50px' : '60px'
                  }"
                >
                  <!-- Bar -->
                  <div
                    class="w-full rounded-t-lg transition-all duration-300 hover:opacity-80 cursor-pointer relative shadow-sm hover:shadow-md"
                    :style="{
                      height: `${(data.count / maxOrders) * 100}%`,
                      background: 'linear-gradient(to top, #3B82F6, #6366F1, #8B5CF6)',
                      minHeight: data.count > 0 ? '4px' : '0',
                      maxHeight: '100%'
                    }"
                    :title="`${data.count} orders - ${data.date ? new Date(data.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : ''}`"
                  >
                    <!-- Hover tooltip -->
                    <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-2 py-1 bg-gray-900 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap z-10 pointer-events-none">
                      {{ data.count }} orders
                      <div class="absolute top-full left-1/2 transform -translate-x-1/2 border-4 border-transparent border-t-gray-900"></div>
                    </div>
                  </div>
                  <!-- Date Label -->
                  <div class="mt-2 text-xs text-gray-500 dark:text-gray-400 text-center whitespace-nowrap" 
                       :style="{ 
                         transform: ordersChartData.length > 15 ? 'rotate(-90deg)' : 'rotate(-45deg)',
                         transformOrigin: 'top left',
                         marginLeft: ordersChartData.length > 15 ? '0.5rem' : '0',
                         marginTop: ordersChartData.length > 15 ? '1rem' : '0.5rem'
                       }">
                    {{ data.date ? new Date(data.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : '' }}
                  </div>
                </div>
              </div>
              <!-- Y-axis grid lines -->
              <div class="absolute inset-0 pointer-events-none pl-12">
                <div
                  v-for="(_, i) in 5"
                  :key="i"
                  class="absolute left-12 right-0 border-t border-gray-200 dark:border-gray-700"
                  :style="{ bottom: `${(i / 4) * 100}%` }"
                ></div>
              </div>
              <!-- Y-axis labels -->
              <div class="absolute left-0 top-0 bottom-8 flex flex-col justify-between text-xs text-gray-500 dark:text-gray-400 pr-2 w-12">
                <span class="text-right">{{ maxOrders }}</span>
                <span class="text-right">{{ Math.round(maxOrders * 0.75) }}</span>
                <span class="text-right">{{ Math.round(maxOrders * 0.5) }}</span>
                <span class="text-right">{{ Math.round(maxOrders * 0.25) }}</span>
                <span class="text-right">0</span>
              </div>
            </div>
            <!-- Legend -->
            <div class="flex items-center gap-4 mt-4 pt-3 border-t border-gray-200 dark:border-gray-700">
              <div class="flex items-center gap-2 px-3 py-1.5 bg-gradient-to-r from-blue-100 to-indigo-100 dark:from-blue-900/30 dark:to-indigo-900/30 rounded-lg border border-blue-200 dark:border-blue-700">
                <div class="w-3 h-3 rounded-full bg-gradient-to-r from-blue-500 via-indigo-500 to-purple-500 shadow-sm"></div>
                <span class="text-xs text-gray-700 dark:text-gray-300 font-bold">Orders Trend</span>
              </div>
              <div class="flex items-center gap-2 ml-auto px-3 py-1.5 bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 rounded-lg border border-blue-200 dark:border-blue-700">
                <TrendingUp class="h-4 w-4 text-blue-600 dark:text-blue-400" />
                <span class="text-xs font-extrabold text-gray-900 dark:text-gray-100">
                  Total: {{ ordersChartData.reduce((sum, item) => sum + item.count, 0) }} orders
                </span>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Earnings Trend Chart -->
        <Card class="border-0 shadow-lg">
          <CardHeader>
            <CardTitle class="text-gray-900 dark:text-white">Earnings Trend (Last 30 Days)</CardTitle>
          </CardHeader>
          <CardContent>
            <div v-if="earningsChartData.length === 0" class="h-64 flex items-center justify-center text-gray-500">
              <div class="text-center">
                <DollarSign class="h-16 w-16 mx-auto mb-4 text-gray-400" />
                <p>No earnings data available</p>
              </div>
            </div>
            <div v-else class="h-80 relative chart-container overflow-x-auto">
              <!-- Chart Area - Bar Chart -->
              <div class="flex items-end justify-between h-full gap-2 px-4 pb-8 min-w-full" style="min-width: max-content;">
                <div
                  v-for="(data, i) in earningsChartData"
                  :key="i"
                  class="flex flex-col items-center group relative"
                  :style="{ 
                    width: earningsChartData.length > 20 ? '40px' : earningsChartData.length > 10 ? '50px' : '60px',
                    minWidth: earningsChartData.length > 20 ? '40px' : earningsChartData.length > 10 ? '50px' : '60px'
                  }"
                >
                  <!-- Bar -->
                  <div
                    class="w-full rounded-t-lg transition-all duration-300 hover:opacity-80 cursor-pointer relative shadow-sm hover:shadow-md"
                    :style="{
                      height: `${(data.total / maxEarnings) * 100}%`,
                      background: 'linear-gradient(to top, #3B82F6, #6366F1, #8B5CF6)',
                      minHeight: data.total > 0 ? '4px' : '0',
                      maxHeight: '100%'
                    }"
                    :title="`${formatCurrency(data.total || 0)} - ${data.date ? new Date(data.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : ''}`"
                  >
                    <!-- Hover tooltip -->
                    <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-2 py-1 bg-gray-900 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap z-10 pointer-events-none">
                      {{ formatCurrency(data.total || 0) }}
                      <div class="absolute top-full left-1/2 transform -translate-x-1/2 border-4 border-transparent border-t-gray-900"></div>
                    </div>
                  </div>
                  <!-- Date Label -->
                  <div class="mt-2 text-xs text-gray-500 dark:text-gray-400 text-center whitespace-nowrap" 
                       :style="{ 
                         transform: earningsChartData.length > 15 ? 'rotate(-90deg)' : 'rotate(-45deg)',
                         transformOrigin: 'top left',
                         marginLeft: earningsChartData.length > 15 ? '0.5rem' : '0',
                         marginTop: earningsChartData.length > 15 ? '1rem' : '0.5rem'
                       }">
                    {{ data.date ? new Date(data.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : '' }}
                  </div>
                </div>
              </div>
              <!-- Y-axis grid lines -->
              <div class="absolute inset-0 pointer-events-none pl-12">
                <div
                  v-for="(_, i) in 5"
                  :key="i"
                  class="absolute left-12 right-0 border-t border-gray-200 dark:border-gray-700"
                  :style="{ bottom: `${(i / 4) * 100}%` }"
                ></div>
              </div>
              <!-- Y-axis labels -->
              <div class="absolute left-0 top-0 bottom-8 flex flex-col justify-between text-xs text-gray-500 dark:text-gray-400 pr-2 w-12">
                <span class="text-right">{{ formatCurrency(maxEarnings) }}</span>
                <span class="text-right">{{ formatCurrency(maxEarnings * 0.75) }}</span>
                <span class="text-right">{{ formatCurrency(maxEarnings * 0.5) }}</span>
                <span class="text-right">{{ formatCurrency(maxEarnings * 0.25) }}</span>
                <span class="text-right">₦0</span>
              </div>
            </div>
            <!-- Legend -->
            <div class="flex items-center gap-4 mt-4 pt-3 border-t border-gray-200 dark:border-gray-700">
              <div class="flex items-center gap-2 px-3 py-1.5 bg-gradient-to-r from-blue-100 to-indigo-100 dark:from-blue-900/30 dark:to-indigo-900/30 rounded-lg border border-blue-200 dark:border-blue-700">
                <div class="w-3 h-3 rounded-full bg-gradient-to-r from-blue-500 via-indigo-500 to-purple-500 shadow-sm"></div>
                <span class="text-xs text-gray-700 dark:text-gray-300 font-bold">Earnings Trend</span>
              </div>
              <div class="flex items-center gap-2 ml-auto px-3 py-1.5 bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 rounded-lg border border-blue-200 dark:border-blue-700">
                <TrendingUp class="h-4 w-4 text-blue-600 dark:text-blue-400" />
                <span class="text-xs font-extrabold text-gray-900 dark:text-gray-100">
                  Total: {{ formatCurrency(totalEarnings) }}
                </span>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Recent Orders & Notifications -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Orders -->
        <Card>
          <CardHeader>
            <div class="flex justify-between items-center">
              <CardTitle class="text-gray-900 dark:text-gray-50">Recent Orders</CardTitle>
              <Button variant="outline" size="sm" @click="router.visit('/logistics/orders')">
                View All
              </Button>
            </div>
          </CardHeader>
          <CardContent>
            <div v-if="recentOrders.length === 0" class="text-center py-8 text-gray-500">
              <Package class="h-12 w-12 mx-auto mb-4 text-gray-400" />
              <p>No orders yet</p>
              <Button variant="outline" class="mt-4" @click="router.visit('/logistics/orders/available')">
                View Available Orders
              </Button>
            </div>
            <div v-else class="space-y-4">
              <div 
                v-for="order in recentOrders" 
                :key="order.id"
                class="flex items-center justify-between p-4 border rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer"
                @click="router.visit(`/logistics/orders/${order.id}`)"
              >
                <div class="flex-1">
                  <p class="font-semibold text-gray-900 dark:text-white">{{ order.order_number }}</p>
                  <p class="text-sm text-gray-500 dark:text-gray-400">{{ formatCurrency(order.logistics_earnings || order.negotiated_price || 0) }}</p>
                </div>
                <div class="text-right">
                  <span 
                    :class="[
                      'px-2 py-1 rounded text-xs font-medium',
                      getStatusColor(order.status)
                    ]"
                  >
                    {{ order.status.replace('_', ' ') }}
                  </span>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Recent Notifications -->
        <Card>
          <CardHeader>
            <div class="flex justify-between items-center">
              <CardTitle class="text-gray-900 dark:text-gray-50">Recent Notifications</CardTitle>
              <Button variant="outline" size="sm" @click="router.visit('/logistics/notifications')">
                View All
              </Button>
            </div>
          </CardHeader>
          <CardContent>
            <div v-if="recentNotifications.length === 0" class="text-center py-8 text-gray-500">
              <Bell class="h-12 w-12 mx-auto mb-4 text-gray-400" />
              <p>No notifications</p>
            </div>
            <div v-else class="space-y-4">
              <div 
                v-for="notification in recentNotifications" 
                :key="notification.id"
                class="flex items-start gap-3 p-4 border rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800"
                :class="{ 'bg-blue-50 dark:bg-blue-900/20': !notification.is_read }"
              >
                <div class="flex-1">
                  <p class="font-semibold text-gray-900 dark:text-white">{{ notification.title }}</p>
                  <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">{{ notification.message }}</p>
                  <p class="text-xs text-gray-500 dark:text-gray-500 mt-2">{{ new Date(notification.created_at).toLocaleDateString() }}</p>
                </div>
                <div v-if="!notification.is_read" class="w-2 h-2 bg-[#F68B1E] rounded-full"></div>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Quick Actions -->
      <Card class="mt-6">
        <CardHeader>
          <CardTitle class="text-gray-900 dark:text-gray-50">Quick Actions</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <Button variant="outline" class="flex flex-col items-center gap-2 h-auto py-4" @click="router.visit('/logistics/orders/available')">
              <Package class="h-6 w-6 text-[#F68B1E]" />
              <span>Available Orders</span>
            </Button>
            <Button variant="outline" class="flex flex-col items-center gap-2 h-auto py-4" @click="router.visit('/logistics/vehicles')">
              <Truck class="h-6 w-6 text-[#F68B1E]" />
              <span>My Vehicles</span>
            </Button>
            <Button variant="outline" class="flex flex-col items-center gap-2 h-auto py-4" @click="router.visit('/logistics/wallet')">
              <Wallet class="h-6 w-6 text-[#F68B1E]" />
              <span>Wallet</span>
            </Button>
            <Button variant="outline" class="flex flex-col items-center gap-2 h-auto py-4" @click="router.visit('/logistics/settings')">
              <i class="bi bi-gear text-2xl text-[#F68B1E]"></i>
              <span>Settings</span>
            </Button>
          </div>
        </CardContent>
      </Card>
    </div>
  </LogisticsDashboardLayout>
</template>

<style scoped>
/* Custom thin scrollbar for chart container */
.chart-container::-webkit-scrollbar {
  height: 6px;
}

.chart-container::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 10px;
}

.chart-container::-webkit-scrollbar-thumb {
  background: #888;
  border-radius: 10px;
}

.chart-container::-webkit-scrollbar-thumb:hover {
  background: #555;
}

/* Firefox */
.chart-container {
  scrollbar-width: thin;
  scrollbar-color: #888 #f1f1f1;
}
</style>

