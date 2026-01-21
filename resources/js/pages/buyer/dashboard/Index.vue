<script setup>
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"
import DialogDescription from "@/components/ui/dialog-description.vue"
import DialogFooter from "@/components/ui/dialog-footer.vue"
import { router, useForm } from '@inertiajs/vue3'
import { ShoppingBag, Package, CheckCircle, Wallet, MessageSquare, Bell, Briefcase, FileText, DollarSign, MapPin, Clock, Upload, X, AlertCircle, TrendingUp, TrendingDown, ArrowUpRight, ArrowDownRight, Star, CreditCard } from 'lucide-vue-next'
import { ref, computed } from 'vue'
import { toast } from 'vue-sonner'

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
  availableJobs: {
    type: Array,
    default: () => []
  },
  uploadedFiles: {
    type: Array,
    default: () => []
  },
  uploadedFilesCount: {
    type: Number,
    default: 0
  },
  maxFiles: {
    type: Number,
    default: 5
  },
  allowedTypes: {
    type: Array,
    default: () => ['pdf', 'doc', 'docx', 'txt']
  }
})

const showUploadForm = ref(false)
const fileInput = ref(null)

const uploadForm = useForm({
  title: '',
  file: null,
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount)
}

const formatFileSize = (bytes) => {
  if (bytes === 0) return '0 Bytes'
  const k = 1024
  const sizes = ['Bytes', 'KB', 'MB', 'GB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i]
}

const handleFileSelect = (event) => {
  const file = event.target.files[0]
  if (file) {
    uploadForm.file = file
    if (!uploadForm.title) {
      uploadForm.title = file.name.replace(/\.[^/.]+$/, '')
    }
  }
}

const uploadFile = () => {
  if (!uploadForm.file) {
    alert('Please select a file to upload.')
    return
  }

  uploadForm.post('/buyer/files', {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      uploadForm.reset()
      showUploadForm.value = false
    }
  })
}

const canUploadMore = props.uploadedFilesCount < props.maxFiles

// Payment state
const showPaymentDialog = ref(false)
const selectedOrderForPayment = ref(null)
const paymentForm = useForm({
  payment_method: 'wallet'
})

const openPaymentDialog = (order) => {
  selectedOrderForPayment.value = order
  paymentForm.payment_method = 'wallet'
  paymentForm.reset()
  showPaymentDialog.value = true
}

const processPayment = () => {
  if (!paymentForm.payment_method) {
    toast.error('Please select a payment method')
    return
  }

  if (!selectedOrderForPayment.value) {
    toast.error('No order selected')
    return
  }

  // Map payment method for backend
  let paymentMethod = paymentForm.payment_method
  if (paymentMethod === 'card') {
    paymentMethod = 'flutterwave'
  }

  paymentForm.payment_method = paymentMethod

  paymentForm.post(`/buyer/orders/${selectedOrderForPayment.value.id}/pay`, {
    preserveScroll: true,
    onSuccess: (page) => {
      // Check if this is a redirect to external payment (Stripe or Flutterwave)
      // If the response contains a redirect URL or payment URL, redirect externally
      if (page?.props?.redirectUrl) {
        window.location.href = page.props.redirectUrl
        return
      }
      
      // For wallet payments, show success and reload
      if (paymentMethod === 'wallet') {
        showPaymentDialog.value = false
        selectedOrderForPayment.value = null
        toast.success('Payment processed successfully!')
        router.reload({ only: ['recentOrders'] })
      }
      // For Flutterwave/Stripe, the page will redirect automatically via Checkout/StripeRedirect pages
    },
    onError: (errors) => {
      const errorMessage = errors.payment 
        ? (Array.isArray(errors.payment) ? errors.payment[0] : errors.payment)
        : (errors.message || 'Payment failed. Please try again.')
      toast.error(errorMessage)
    }
  })
}

// Wallet funding state
const showFundWalletDialog = ref(false)
const fundWalletForm = useForm({
  amount: '',
  payment_method: 'flutterwave',
  proof_of_payment: null,
  email: ''
})
const proofFileInput = ref(null)

const openFundWalletDialog = () => {
  fundWalletForm.reset()
  fundWalletForm.amount = ''
  fundWalletForm.payment_method = 'flutterwave'
  fundWalletForm.email = ''
  fundWalletForm.proof_of_payment = null
  showFundWalletDialog.value = true
}

const handleProofFileSelect = (event) => {
  const file = event.target.files[0]
  if (file) {
    if (file.size > 5 * 1024 * 1024) {
      toast.error('File size must be less than 5MB')
      return
    }
    fundWalletForm.proof_of_payment = file
  }
}

const processWalletFunding = () => {
  if (!fundWalletForm.amount || parseFloat(fundWalletForm.amount) < 100) {
    toast.error('Minimum funding amount is ₦100')
    return
  }

  if (fundWalletForm.payment_method === 'offline') {
    if (!fundWalletForm.proof_of_payment) {
      toast.error('Please upload proof of payment')
      return
    }
    if (!fundWalletForm.email) {
      toast.error('Please enter your email')
      return
    }
  }

  fundWalletForm.post('/buyer/wallet/fund', {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: (page) => {
      if (page?.props?.redirectUrl || page?.props?.paymentUrl) {
        window.location.href = page.props.redirectUrl || page.props.paymentUrl
        return
      }
      if (fundWalletForm.payment_method === 'offline') {
        showFundWalletDialog.value = false
        toast.success('Offline funding request submitted! We will verify and credit your wallet soon.')
        router.reload({ only: ['stats'] })
      }
    },
    onError: (errors) => {
      const errorMessage = errors.amount?.[0] || errors.payment_method?.[0] || errors.proof_of_payment?.[0] || errors.message || 'Failed to process wallet funding. Please try again.'
      toast.error(errorMessage)
    }
  })
}

// Chart data
const monthlyData = computed(() => props.stats.monthly_data || [])
const maxOrders = computed(() => Math.max(...monthlyData.value.map(d => d.orders), 1))
const maxSpent = computed(() => Math.max(...monthlyData.value.map(d => d.spent), 1))

const getTrendColor = (trend) => {
  return trend >= 0 ? 'text-orange-600' : 'text-red-600'
}

const getTrendIcon = (trend) => {
  return trend >= 0 ? TrendingUp : TrendingDown
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="w-full min-h-screen bg-gray-50 dark:bg-gray-900 py-3 sm:py-4 lg:py-5 xl:py-6">
      <div class="w-full max-w-[1200px] mx-auto px-3 sm:px-4 lg:px-5 xl:px-6">
      <!-- Breadcrumbs -->
      <div class="mb-3 flex items-center justify-between">
        <div class="text-xs sm:text-sm text-gray-600 dark:text-gray-400">
          <span class="font-medium text-gray-900 dark:text-gray-100">tradefair-direct.ng</span> > Dashboard
        </div>
      </div>

      <!-- Header -->
      <div class="mb-4 sm:mb-5 relative">
        <div class="absolute top-0 right-0 w-32 sm:w-40 h-32 sm:h-40 bg-orange-200/20 dark:bg-orange-500/10 rounded-full blur-3xl -mr-16 sm:-mr-20 -mt-16 sm:-mt-20"></div>
        <div class="relative z-10">
          <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-gray-900 dark:text-gray-50 mb-1 bg-gradient-to-r from-orange-600 to-red-600 bg-clip-text text-transparent">
            Dashboard
          </h1>
          <p class="text-gray-600 dark:text-gray-400 text-sm sm:text-base">Welcome back! Here's your overview</p>
        </div>
      </div>

      <!-- Stats Cards - White Background Design -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-6">
        <!-- Total Orders -->
        <Card class="relative overflow-hidden border border-gray-200 dark:border-gray-700 shadow-lg hover:shadow-xl transition-all duration-300 bg-white dark:bg-gray-800 rounded-xl group transform hover:scale-[1.02]">
          <div class="absolute top-0 right-0 w-32 h-32 bg-indigo-100/30 dark:bg-indigo-900/10 rounded-full blur-2xl -mr-16 -mt-16 group-hover:bg-indigo-100/50 transition-colors"></div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-3 pt-4 px-4 relative z-10">
            <CardTitle class="text-sm font-semibold text-gray-700 dark:text-gray-300">Total Orders</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
              <ShoppingBag class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="px-4 pb-4 relative z-10">
            <div class="text-3xl font-extrabold text-gray-900 dark:text-white mb-1">
              {{ stats.total_orders || 0 }}
            </div>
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
            <div class="text-3xl font-extrabold text-gray-900 dark:text-white mb-1">
              {{ (stats.total_orders || 0) - (stats.pending_orders || 0) }}
            </div>
            <p class="text-xs font-medium text-gray-600 dark:text-gray-400">Successfully delivered</p>
          </CardContent>
        </Card>

        <!-- Wallet Balance -->
        <Card class="relative overflow-hidden border border-gray-200 dark:border-gray-700 shadow-lg hover:shadow-xl transition-all duration-300 bg-white dark:bg-gray-800 rounded-xl group transform hover:scale-[1.02]">
          <div class="absolute top-0 right-0 w-32 h-32 bg-amber-100/30 dark:bg-amber-900/10 rounded-full blur-2xl -mr-16 -mt-16 group-hover:bg-amber-100/50 transition-colors"></div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-3 pt-4 px-4 relative z-10">
            <CardTitle class="text-sm font-semibold text-gray-700 dark:text-gray-300">Wallet Balance</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center shadow-lg group-hover:shadow-xl transition-shadow">
              <Wallet class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="px-4 pb-4 relative z-10">
            <div class="text-3xl font-extrabold text-gray-900 dark:text-white mb-1">
              {{ formatCurrency(stats.wallet_balance || 0) }}
            </div>
            <p class="text-xs font-medium text-gray-600 dark:text-gray-400 mb-3">Available: {{ formatCurrency(stats.wallet_balance || 0) }}</p>
            <Button 
              @click="openFundWalletDialog"
              class="w-full bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white text-xs font-bold py-2 h-8 shadow-md hover:shadow-lg transition-all"
            >
              <Wallet class="h-3.5 w-3.5 mr-1.5" />
              Fund Wallet
            </Button>
          </CardContent>
        </Card>

        <!-- Average Rating / Success Rate -->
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
              {{ stats.average_rating || '0.0' }}
            </div>
            <p class="text-xs font-medium text-gray-600 dark:text-gray-400">Success rate: {{ stats.success_rate || '0.0' }}%</p>
          </CardContent>
        </Card>
      </div>

      <!-- Charts Row -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 sm:gap-4 mb-4 sm:mb-6">
        <!-- Monthly Orders Chart -->
        <Card class="border border-gray-200 dark:border-gray-700 shadow-lg bg-white dark:bg-gray-800 rounded-xl overflow-hidden relative">
          <div class="absolute top-0 right-0 w-32 h-32 bg-blue-100/20 dark:bg-blue-900/10 rounded-full blur-3xl -mr-16 -mt-16"></div>
          <CardHeader class="pb-3 pt-4 px-4 relative z-10">
            <div class="flex justify-between items-center">
              <CardTitle class="text-gray-900 dark:text-gray-50 font-bold text-base">Monthly Orders</CardTitle>
              <div class="flex items-center gap-2 px-3 py-1.5 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-lg text-xs text-white font-bold shadow-md">
                <Clock class="h-3.5 w-3.5" />
                <span>This Year</span>
              </div>
            </div>
          </CardHeader>
          <CardContent class="px-4 pb-4 relative z-10">
            <div class="h-64 relative rounded-lg p-4 bg-gray-50/50 dark:bg-gray-900/50">
              <!-- Chart Area -->
              <svg class="w-full h-full" viewBox="0 0 800 240" preserveAspectRatio="xMidYMid meet">
                <defs>
                  <linearGradient id="orderGradient" x1="0%" y1="0%" x2="0%" y2="100%">
                    <stop offset="0%" style="stop-color:#3B82F6;stop-opacity:0.3" />
                    <stop offset="50%" style="stop-color:#6366F1;stop-opacity:0.2" />
                    <stop offset="100%" style="stop-color:#8B5CF6;stop-opacity:0.05" />
                  </linearGradient>
                  <linearGradient id="orderLine" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" style="stop-color:#3B82F6" />
                    <stop offset="50%" style="stop-color:#6366F1" />
                    <stop offset="100%" style="stop-color:#8B5CF6" />
                  </linearGradient>
                </defs>
                <!-- Grid lines -->
                <g v-for="(_, i) in 5" :key="`grid-${i}`">
                  <line
                    :x1="60"
                    :y1="30 + (i * 45)"
                    :x2="760"
                    :y2="30 + (i * 45)"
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
                  :x="55"
                  :y="35 + (i * 45)"
                  text-anchor="end"
                  class="text-xs font-semibold fill-gray-600 dark:fill-gray-400"
                  :style="{ fontSize: '11px' }"
                >
                  {{ Math.round(maxOrders * (1 - i / 4)) }}
                </text>
                <!-- Area chart -->
                <path 
                  v-if="monthlyData.length > 0"
                  :d="`M ${60},${210} ${monthlyData.map((d, i) => {
                    const x = 60 + ((i / (monthlyData.length - 1 || 1)) * 700);
                    const y = 30 + (210 - 30) * (1 - (d.orders / maxOrders));
                    return `L ${x},${y}`;
                  }).join(' ')} L ${60 + 700},${210} Z`"
                  fill="url(#orderGradient)"
                />
                <!-- Line chart -->
                <polyline
                  v-if="monthlyData.length > 0"
                  :points="monthlyData.map((d, i) => {
                    const x = 60 + ((i / (monthlyData.length - 1 || 1)) * 700);
                    const y = 30 + (210 - 30) * (1 - (d.orders / maxOrders));
                    return `${x},${y}`;
                  }).join(' ')"
                  fill="none"
                  stroke="url(#orderLine)"
                  stroke-width="3.5"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                />
                <!-- Data points -->
                <g v-for="(data, i) in monthlyData" :key="`point-${i}`">
                  <circle 
                    :cx="60 + ((i / (monthlyData.length - 1 || 1)) * 700)" 
                    :cy="30 + (210 - 30) * (1 - (data.orders / maxOrders))"
                    r="6" 
                    fill="#fff"
                    stroke="url(#orderLine)"
                    stroke-width="3"
                    class="cursor-pointer hover:r-8 transition-all"
                  >
                    <title>{{ data.month }}: {{ data.orders }} orders</title>
                  </circle>
                </g>
                <!-- X-axis labels -->
                <g v-for="(data, i) in monthlyData" :key="`x-label-${i}`" v-if="i % 2 === 0 || i === monthlyData.length - 1">
                  <text
                    :x="60 + ((i / (monthlyData.length - 1 || 1)) * 700)"
                    y="230"
                    text-anchor="middle"
                    class="text-xs font-semibold fill-gray-600 dark:fill-gray-400"
                    :style="{ fontSize: '10px' }"
                  >
                    {{ data.month }}
                  </text>
                </g>
              </svg>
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
                  Total: {{ monthlyData.reduce((sum, d) => sum + d.orders, 0) }} orders
                </span>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Orders Status Donut -->
        <Card class="border border-gray-200 dark:border-gray-700 shadow-lg bg-white dark:bg-gray-800 rounded-xl overflow-hidden relative">
          <div class="absolute top-0 right-0 w-32 h-32 bg-red-100/20 dark:bg-red-900/10 rounded-full blur-3xl -mr-16 -mt-16"></div>
          <CardHeader class="pb-3 pt-4 px-4 relative z-10">
            <CardTitle class="text-gray-900 dark:text-gray-50 font-bold text-base">Orders Overview</CardTitle>
          </CardHeader>
          <CardContent class="px-4 pb-4 relative z-10">
            <div class="flex items-center justify-center h-52 relative">
              <div class="relative w-40 h-40">
                <!-- Donut Chart -->
                <svg class="w-full h-full transform -rotate-90" viewBox="0 0 200 200">
                  <defs>
                    <linearGradient id="completedGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                      <stop offset="0%" style="stop-color:#F97316" />
                      <stop offset="100%" style="stop-color:#FF7A62" />
                    </linearGradient>
                    <linearGradient id="pendingGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                      <stop offset="0%" style="stop-color:#EF4444" />
                      <stop offset="100%" style="stop-color:#DC2626" />
                    </linearGradient>
                  </defs>
                  <!-- Background circle -->
                  <circle
                    cx="100"
                    cy="100"
                    r="75"
                    fill="none"
                    class="stroke-gray-200 dark:stroke-gray-700"
                    stroke-width="24"
                  />
                  <!-- Completed orders arc -->
                  <circle
                    cx="100"
                    cy="100"
                    r="75"
                    fill="none"
                    stroke="url(#completedGradient)"
                    stroke-width="24"
                    :stroke-dasharray="`${(stats.completed_orders / (stats.total_orders || 1)) * 471} 471`"
                    stroke-linecap="round"
                    class="transition-all duration-500"
                  />
                  <!-- Pending orders arc -->
                  <circle
                    cx="100"
                    cy="100"
                    r="75"
                    fill="none"
                    stroke="url(#pendingGradient)"
                    stroke-width="24"
                    :stroke-dasharray="`${(stats.pending_orders / (stats.total_orders || 1)) * 471} 471`"
                    :stroke-dashoffset="`-${(stats.completed_orders / (stats.total_orders || 1)) * 471}`"
                    stroke-linecap="round"
                    class="transition-all duration-500"
                  />
                </svg>
                <!-- Center content -->
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                  <div class="text-3xl font-extrabold text-gray-900 dark:text-gray-50">
                    {{ stats.total_orders || 0 }}
                  </div>
                  <div class="text-xs text-gray-600 dark:text-gray-400 font-bold mt-0.5">Total Orders</div>
                </div>
              </div>
            </div>
            <!-- Legend -->
            <div class="flex flex-col gap-2.5 mt-4">
              <div class="flex items-center justify-between p-3 bg-gradient-to-r from-orange-100 to-orange-200 dark:from-orange-900/30 dark:to-orange-800/30 rounded-lg border-2 border-orange-300 dark:border-orange-700 shadow-sm">
                <div class="flex items-center gap-2.5">
                  <div class="w-4 h-4 rounded-full bg-gradient-to-r from-orange-500 to-orange-600 shadow-md"></div>
                  <span class="text-xs text-orange-900 dark:text-orange-200 font-bold">Completed</span>
                </div>
                <span class="text-sm font-extrabold text-orange-900 dark:text-orange-200">
                  {{ stats.completed_orders || 0 }}
                </span>
              </div>
              <div class="flex items-center justify-between p-3 bg-gradient-to-r from-red-100 to-red-200 dark:from-red-900/30 dark:to-red-800/30 rounded-lg border-2 border-red-300 dark:border-red-700 shadow-sm">
                <div class="flex items-center gap-2.5">
                  <div class="w-4 h-4 rounded-full bg-gradient-to-r from-red-500 to-red-600 shadow-md"></div>
                  <span class="text-xs text-red-900 dark:text-red-200 font-bold">Pending</span>
                </div>
                <span class="text-sm font-extrabold text-red-900 dark:text-red-200">
                  {{ stats.pending_orders || 0 }}
                </span>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Recent Orders & Notifications -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 sm:gap-4 mb-4 sm:mb-6">
        <!-- Recent Orders -->
        <Card class="border border-orange-100 dark:border-gray-700 shadow-md bg-gradient-to-br from-white to-orange-50/20 dark:from-gray-800 dark:to-gray-800 rounded-lg">
          <CardHeader class="pb-3 pt-4 px-4">
            <div class="flex justify-between items-center">
              <CardTitle class="text-gray-900 dark:text-gray-50 font-bold text-base">Recent Orders</CardTitle>
              <Button size="sm" @click="router.visit('/buyer/orders')" class="text-xs bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white border-0 shadow-sm px-3 py-1.5 h-7">
                View All
                <ArrowUpRight class="h-3 w-3 ml-1" />
              </Button>
            </div>
          </CardHeader>
          <CardContent class="px-4 pb-4">
            <div v-if="recentOrders.length === 0" class="text-center py-8 text-gray-500 dark:text-gray-400">
              <div class="bg-gradient-to-br from-orange-100 to-red-100 dark:from-orange-900/30 dark:to-red-900/30 w-16 h-16 rounded-xl flex items-center justify-center mx-auto mb-3 border border-orange-200 dark:border-orange-700">
                <Package class="h-8 w-8 text-orange-600 dark:text-orange-400" />
              </div>
              <p class="mb-2 text-sm font-semibold dark:text-gray-300">No orders yet</p>
              <Button class="mt-3 text-xs bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white border-0 shadow-sm px-3 py-1.5 h-7" @click="router.visit('/')">
                Start Shopping
              </Button>
            </div>
            <div v-else class="space-y-2">
              <div 
                v-for="order in recentOrders" 
                :key="order.id"
                class="flex items-center justify-between p-3 border border-orange-100 dark:border-gray-700 rounded-lg hover:bg-gradient-to-r hover:from-orange-50 hover:to-red-50 dark:hover:from-gray-700 dark:hover:to-gray-700 transition-all hover:shadow-md hover:border-orange-200 dark:hover:border-gray-600"
              >
                <div 
                  class="flex-1 min-w-0 cursor-pointer"
                  @click="router.visit(`/buyer/orders/${order.id}`)"
                >
                  <p class="font-bold text-sm text-gray-900 dark:text-gray-50 truncate">{{ order.order_number }}</p>
                  <p class="text-xs text-gray-600 dark:text-gray-400 mt-0.5 font-semibold">{{ formatCurrency(order.total) }}</p>
                  <p class="text-xs text-gray-500 dark:text-gray-500 mt-0.5">
                    {{ new Date(order.created_at).toLocaleDateString() }}
                  </p>
                </div>
                <div class="ml-3 flex items-center gap-2">
                  <button
                    v-if="order.payment_status !== 'paid'"
                    @click.stop="openPaymentDialog(order)"
                    class="px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white text-xs font-semibold rounded-lg transition-colors flex items-center gap-1"
                  >
                    <CreditCard class="h-3 w-3" />
                    Pay Now
                  </button>
                  <span 
                    :class="[
                      'px-2 py-1 rounded-full text-xs font-bold',
                      order.status === 'completed' ? 'bg-gradient-to-r from-orange-100 to-orange-200 text-orange-800 border border-orange-300' :
                      order.status === 'pending' ? 'bg-gradient-to-r from-red-100 to-red-200 text-red-800 border border-red-300' :
                      'bg-gradient-to-r from-orange-50 to-red-50 text-orange-800 border border-orange-200'
                    ]"
                  >
                    {{ order.status }}
                  </span>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Recent Notifications -->
        <Card class="border border-red-100 dark:border-gray-700 shadow-md bg-gradient-to-br from-white to-red-50/20 dark:from-gray-800 dark:to-gray-800 rounded-lg">
          <CardHeader class="pb-3 pt-4 px-4">
            <div class="flex justify-between items-center">
              <CardTitle class="text-gray-900 dark:text-gray-50 font-bold text-base">Recent Notifications</CardTitle>
              <Button size="sm" @click="router.visit('/buyer/notifications')" class="text-xs bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 text-white border-0 shadow-sm px-3 py-1.5 h-7">
                View All
                <ArrowUpRight class="h-3 w-3 ml-1" />
              </Button>
            </div>
          </CardHeader>
          <CardContent class="px-4 pb-4">
            <div v-if="recentNotifications.length === 0" class="text-center py-8 text-gray-500 dark:text-gray-400">
              <div class="bg-gradient-to-br from-red-100 to-orange-100 dark:from-red-900/30 dark:to-orange-900/30 w-16 h-16 rounded-xl flex items-center justify-center mx-auto mb-3 border border-red-200 dark:border-red-700">
                <Bell class="h-8 w-8 text-red-600 dark:text-red-400" />
              </div>
              <p class="text-sm font-semibold dark:text-gray-300">No notifications</p>
            </div>
            <div v-else class="space-y-2">
              <div 
                v-for="notification in recentNotifications" 
                :key="notification.id"
                class="flex items-start gap-2.5 p-3 border rounded-lg transition-all"
                :class="!notification.is_read 
                  ? 'bg-gradient-to-r from-orange-50 to-red-50 dark:from-orange-900/20 dark:to-red-900/20 border-orange-200 dark:border-orange-700 shadow-sm' 
                  : 'border-orange-100 dark:border-gray-700 hover:bg-gradient-to-r hover:from-orange-50/50 hover:to-red-50/50 dark:hover:from-gray-700 dark:hover:to-gray-700 hover:border-orange-200 dark:hover:border-gray-600'"
              >
                <div class="mt-0.5">
                  <div class="h-8 w-8 rounded-lg bg-gradient-to-br from-orange-500 to-red-500 flex items-center justify-center flex-shrink-0 shadow-md">
                    <Bell class="h-4 w-4 text-white" />
                  </div>
                </div>
                <div class="flex-1 min-w-0">
                  <p class="font-bold text-sm text-gray-900 dark:text-gray-50">{{ notification.title }}</p>
                  <p class="text-xs text-gray-600 dark:text-gray-400 mt-0.5 line-clamp-2">{{ notification.message }}</p>
                  <p class="text-xs text-gray-500 dark:text-gray-500 mt-1">
                    {{ new Date(notification.created_at).toLocaleDateString() }}
                  </p>
                </div>
                <div v-if="!notification.is_read" class="w-2.5 h-2.5 bg-gradient-to-r from-orange-500 to-red-500 rounded-full flex-shrink-0 mt-1"></div>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Available Jobs Section -->
      <Card class="mb-4 sm:mb-6 border border-orange-100 dark:border-gray-700 shadow-md bg-gradient-to-br from-white via-orange-50/20 to-red-50/20 dark:from-gray-800 dark:via-gray-800 dark:to-gray-800 rounded-lg">
        <CardHeader class="pb-3 pt-4 px-4">
          <div class="flex justify-between items-center">
            <CardTitle class="text-gray-900 dark:text-gray-50 font-bold text-base">Available Jobs</CardTitle>
            <Button size="sm" @click="router.visit('/buyer/jobs')" class="text-xs bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white border-0 shadow-sm px-3 py-1.5 h-7">
              View All Jobs
              <ArrowUpRight class="h-3 w-3 ml-1" />
            </Button>
          </div>
        </CardHeader>
        <CardContent class="px-4 pb-4">
          <div v-if="availableJobs.length === 0" class="text-center py-8 text-gray-500 dark:text-gray-400">
            <div class="bg-gradient-to-br from-orange-100 to-red-100 dark:from-orange-900/30 dark:to-red-900/30 w-16 h-16 rounded-xl flex items-center justify-center mx-auto mb-3 border border-orange-200 dark:border-orange-700">
              <Briefcase class="h-8 w-8 text-orange-600 dark:text-orange-400" />
            </div>
            <p class="text-sm font-semibold dark:text-gray-300">No jobs available at the moment</p>
          </div>
          <div v-else class="space-y-3">
            <div
              v-for="job in availableJobs"
              :key="job.id"
              class="flex items-start justify-between p-3 border border-orange-100 dark:border-gray-700 rounded-lg hover:bg-gradient-to-r hover:from-orange-50 hover:to-red-50 dark:hover:from-gray-700 dark:hover:to-gray-700 cursor-pointer transition-all hover:shadow-md hover:border-orange-200 dark:hover:border-gray-600"
              @click="router.visit(`/buyer/jobs/${job.id}`)"
            >
              <div class="flex-1 min-w-0">
                <h3 class="font-bold text-sm text-gray-900 dark:text-gray-50 mb-1">{{ job.title }}</h3>
                <p class="text-xs text-gray-600 dark:text-gray-400 mb-2 font-semibold">{{ job.vendor?.store_name || 'Vendor' }}</p>
                <div class="flex flex-wrap gap-2 text-xs text-gray-600 dark:text-gray-400">
                  <span class="flex items-center gap-1.5 px-2 py-1 bg-orange-50 dark:bg-orange-900/30 rounded-lg border border-orange-200 dark:border-orange-700">
                    <MapPin class="h-3 w-3 text-orange-600 dark:text-orange-400" />
                    {{ job.location || 'Remote' }}
                  </span>
                  <span class="flex items-center gap-1.5 px-2 py-1 bg-red-50 dark:bg-red-900/30 rounded-lg border border-red-200 dark:border-red-700">
                    <DollarSign class="h-3 w-3 text-red-600 dark:text-red-400" />
                    {{ formatCurrency(job.salary_min) }} - {{ formatCurrency(job.salary_max) }}
                  </span>
                  <span class="flex items-center gap-1.5 px-2 py-1 bg-orange-50 dark:bg-orange-900/30 rounded-lg border border-orange-200 dark:border-orange-700">
                    <Clock class="h-3 w-3 text-orange-600 dark:text-orange-400" />
                    {{ job.type || 'Full-time' }}
                  </span>
                </div>
              </div>
              <Button size="sm" class="text-xs bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white border-0 shadow-sm ml-3 flex-shrink-0 px-3 py-1.5 h-7">
                View Details
              </Button>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Documents Section -->
      <Card class="mb-4 sm:mb-6 border border-orange-100 dark:border-gray-700 shadow-md bg-gradient-to-br from-white via-orange-50/20 to-red-50/20 dark:from-gray-800 dark:via-gray-800 dark:to-gray-800 rounded-lg">
        <CardHeader class="pb-3 pt-4 px-4">
          <div class="flex justify-between items-center">
            <CardTitle class="text-gray-900 dark:text-gray-50 font-bold text-base">My Documents for Job Applications</CardTitle>
            <Button size="sm" @click="router.visit('/buyer/files')" class="text-xs bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white border-0 shadow-sm px-3 py-1.5 h-7">
              Manage All Files
              <ArrowUpRight class="h-3 w-3 ml-1" />
            </Button>
          </div>
        </CardHeader>
        <CardContent class="px-4 pb-4">
          <!-- Upload Status -->
          <div class="flex items-center justify-between p-3 border border-orange-200 dark:border-gray-700 rounded-lg mb-3 bg-gradient-to-r from-orange-50 via-orange-100 to-red-50 dark:from-gray-700 dark:via-gray-700 dark:to-gray-700 shadow-sm">
            <div class="flex items-center gap-3">
              <div class="h-10 w-10 rounded-lg bg-gradient-to-br from-orange-500 to-red-500 flex items-center justify-center shadow-md">
                <FileText class="h-5 w-5 text-white" />
              </div>
              <div>
                <p class="font-bold text-sm text-gray-900 dark:text-gray-50">Uploaded Documents</p>
                <p class="text-xs text-gray-600 dark:text-gray-400 font-semibold">
                  {{ uploadedFilesCount }} / {{ maxFiles }} files uploaded
                </p>
              </div>
            </div>
            <Button 
              class="text-xs bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white border-0 shadow-sm px-3 py-1.5 h-7"
              @click="showUploadForm = !showUploadForm"
              :disabled="!canUploadMore"
            >
              <Upload class="h-3.5 w-3.5 mr-1.5" />
              {{ showUploadForm ? 'Cancel' : 'Upload' }}
            </Button>
          </div>

          <!-- Upload Limit Warning -->
          <div v-if="!canUploadMore" class="mb-3 p-3 border border-orange-200 dark:border-orange-700 bg-gradient-to-r from-orange-50 to-red-50 dark:from-orange-900/20 dark:to-red-900/20 rounded-lg shadow-sm">
            <div class="flex items-start gap-2.5">
              <AlertCircle class="h-4 w-4 text-orange-600 dark:text-orange-400 mt-0.5 flex-shrink-0" />
              <p class="text-xs text-orange-800 dark:text-orange-200 font-semibold">
                You have reached the maximum limit of {{ maxFiles }} files. Please delete an existing file to upload a new one.
              </p>
            </div>
          </div>

          <!-- Upload Form -->
          <div v-if="showUploadForm && canUploadMore" class="mb-3 p-3 border border-orange-100 dark:border-gray-700 rounded-lg bg-gradient-to-br from-orange-50/50 to-red-50/50 dark:from-gray-700 dark:to-gray-700">
            <form @submit.prevent="uploadFile" class="space-y-3">
              <div>
                <Label for="doc-title">Document Title *</Label>
                <Input
                  id="doc-title"
                  v-model="uploadForm.title"
                  placeholder="e.g., Resume, CV, Certificate"
                  required
                  class="mt-1"
                />
                <p v-if="uploadForm.errors.title" class="text-sm text-red-500 mt-1">{{ uploadForm.errors.title }}</p>
              </div>

              <div>
                <Label for="doc-file">Select File *</Label>
                <Input
                  id="doc-file"
                  ref="fileInput"
                  type="file"
                  @change="handleFileSelect"
                  :accept="allowedTypes.map(t => `.${t}`).join(',')"
                  required
                  class="mt-1"
                />
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                  Allowed types: {{ allowedTypes.join(', ') }}. Max size: 10MB
                </p>
                <p v-if="uploadForm.errors.file" class="text-sm text-red-500 mt-1">{{ uploadForm.errors.file }}</p>
              </div>

              <div class="flex gap-2 justify-end">
                <Button 
                  type="submit" 
                  class="text-xs bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white border-0 shadow-sm px-3 py-1.5 h-7"
                  :disabled="uploadForm.processing || !uploadForm.file"
                >
                  <Upload class="h-3.5 w-3.5 mr-1.5" />
                  Upload
                </Button>
              </div>
            </form>
          </div>

          <!-- Recent Files List -->
          <div v-if="uploadedFiles.length > 0" class="space-y-2">
            <h4 class="text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2">Recent Documents</h4>
            <div class="space-y-2">
              <div 
                v-for="file in uploadedFiles" 
                :key="file.id"
                class="flex items-center justify-between p-2.5 border border-orange-100 dark:border-gray-700 rounded-lg hover:bg-gradient-to-r hover:from-orange-50 hover:to-red-50 dark:hover:from-gray-700 dark:hover:to-gray-700 transition-all hover:shadow-sm hover:border-orange-200 dark:hover:border-gray-600"
              >
                <div class="flex items-center gap-3 flex-1 min-w-0">
                  <div class="h-8 w-8 rounded-lg bg-gradient-to-br from-orange-100 to-red-100 dark:from-orange-900/30 dark:to-red-900/30 flex items-center justify-center flex-shrink-0 border border-orange-200 dark:border-orange-700">
                    <FileText class="h-4 w-4 text-orange-600 dark:text-orange-400" />
                  </div>
                  <div class="flex-1 min-w-0">
                    <p class="font-bold text-xs text-gray-900 dark:text-gray-50 truncate">{{ file.title }}</p>
                    <p class="text-xs text-gray-600 dark:text-gray-400 font-semibold">{{ formatFileSize(file.file_size) }} • {{ file.file_type.toUpperCase() }}</p>
                  </div>
                </div>
                <Button 
                  size="sm"
                  @click="router.visit('/buyer/files')"
                  class="text-xs ml-3 flex-shrink-0 bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white border-0 shadow-sm px-2.5 py-1 h-6"
                >
                  View
                </Button>
              </div>
            </div>
          </div>

          <div v-else class="text-center py-6 text-gray-500 dark:text-gray-400">
            <p class="text-xs font-semibold dark:text-gray-300">No documents uploaded yet. Upload your first document above.</p>
          </div>

          <p class="text-xs text-gray-600 dark:text-gray-400 mt-3 font-medium">
            Manage your documents here. You can upload documents directly when applying for jobs, or manage them here for future use.
          </p>
        </CardContent>
      </Card>

      <!-- Payment Dialog -->
      <Dialog :open="showPaymentDialog" @update:open="showPaymentDialog = $event">
      <DialogContent class="sm:max-w-[500px]">
        <DialogHeader>
          <DialogTitle>Complete Payment</DialogTitle>
          <DialogDescription>
            Pay for order #{{ selectedOrderForPayment?.order_number }} - {{ selectedOrderForPayment ? formatCurrency(selectedOrderForPayment.total) : '' }}
          </DialogDescription>
        </DialogHeader>
        <div class="grid gap-4 py-4">
          <div>
            <Label>Payment Method *</Label>
            <div class="mt-2 space-y-2">
              <label class="flex items-center space-x-2 p-3 border rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800" :class="paymentForm.payment_method === 'wallet' ? 'border-[#F68B1E] bg-orange-50 dark:bg-orange-900/20' : 'border-gray-300'">
                <input type="radio" v-model="paymentForm.payment_method" value="wallet" class="text-[#F68B1E] focus:ring-[#F68B1E]" />
                <div class="flex-1">
                  <div class="font-semibold">Wallet</div>
                  <div class="text-sm text-gray-500">Pay from your wallet balance</div>
                </div>
              </label>
              <label class="flex items-center space-x-2 p-3 border rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800" :class="paymentForm.payment_method === 'card' ? 'border-[#F68B1E] bg-orange-50 dark:bg-orange-900/20' : 'border-gray-300'">
                <input type="radio" v-model="paymentForm.payment_method" value="card" class="text-[#F68B1E] focus:ring-[#F68B1E]" />
                <div class="flex-1">
                  <div class="font-semibold">Card / Bank Transfer (Flutterwave)</div>
                  <div class="text-sm text-gray-500">Pay with card or bank transfer via Flutterwave</div>
                </div>
              </label>
              <label class="flex items-center space-x-2 p-3 border rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800" :class="paymentForm.payment_method === 'stripe' ? 'border-[#F68B1E] bg-orange-50 dark:bg-orange-900/20' : 'border-gray-300'">
                <input type="radio" v-model="paymentForm.payment_method" value="stripe" class="text-[#F68B1E] focus:ring-[#F68B1E]" />
                <div class="flex-1">
                  <div class="font-semibold">Stripe</div>
                  <div class="text-sm text-gray-500">Pay securely with Stripe</div>
                </div>
              </label>
            </div>
          </div>
          <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-lg">
            <div class="flex justify-between items-center mb-2">
              <span class="text-gray-600 dark:text-gray-400">Order Total</span>
              <span class="text-2xl font-bold text-gray-900 dark:text-white">{{ selectedOrderForPayment ? formatCurrency(selectedOrderForPayment.total) : '' }}</span>
            </div>
            <div v-if="paymentForm.payment_method === 'wallet'" class="text-sm text-gray-500">
              Your wallet balance will be checked before payment
            </div>
          </div>
        </div>
        <DialogFooter>
          <Button variant="outline" @click="showPaymentDialog = false" :disabled="paymentForm.processing">Cancel</Button>
          <Button @click="processPayment" :disabled="paymentForm.processing" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90">
            {{ paymentForm.processing ? 'Processing...' : 'Pay Now' }}
          </Button>
        </DialogFooter>
      </DialogContent>
      </Dialog>

      <!-- Fund Wallet Dialog -->
      <Dialog :open="showFundWalletDialog" @update:open="showFundWalletDialog = $event">
        <DialogContent class="sm:max-w-[600px] max-h-[90vh] overflow-y-auto">
          <DialogHeader>
            <DialogTitle>Fund Your Wallet</DialogTitle>
            <DialogDescription>
              Add funds to your wallet using any of the payment methods below
            </DialogDescription>
          </DialogHeader>
          <div class="grid gap-4 py-4">
            <div>
              <Label>Amount (₦) *</Label>
              <Input 
                type="number" 
                v-model="fundWalletForm.amount" 
                placeholder="Enter amount (minimum ₦100)"
                class="mt-2"
                :min="100"
              />
            </div>

            <div>
              <Label>Payment Method *</Label>
              <div class="mt-2 space-y-2">
                <label class="flex items-center space-x-2 p-3 border rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800" :class="fundWalletForm.payment_method === 'flutterwave' ? 'border-[#F68B1E] bg-orange-50 dark:bg-orange-900/20' : 'border-gray-300'">
                  <input type="radio" v-model="fundWalletForm.payment_method" value="flutterwave" class="text-[#F68B1E] focus:ring-[#F68B1E]" />
                  <div class="flex-1">
                    <div class="font-semibold">Card / Bank Transfer (Flutterwave)</div>
                    <div class="text-sm text-gray-500">Pay with card or bank transfer via Flutterwave</div>
                  </div>
                </label>
                <label class="flex items-center space-x-2 p-3 border rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800" :class="fundWalletForm.payment_method === 'stripe' ? 'border-[#F68B1E] bg-orange-50 dark:bg-orange-900/20' : 'border-gray-300'">
                  <input type="radio" v-model="fundWalletForm.payment_method" value="stripe" class="text-[#F68B1E] focus:ring-[#F68B1E]" />
                  <div class="flex-1">
                    <div class="font-semibold">Stripe</div>
                    <div class="text-sm text-gray-500">Pay securely with Stripe</div>
                  </div>
                </label>
                <label class="flex items-center space-x-2 p-3 border rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800" :class="fundWalletForm.payment_method === 'offline' ? 'border-[#F68B1E] bg-orange-50 dark:bg-orange-900/20' : 'border-gray-300'">
                  <input type="radio" v-model="fundWalletForm.payment_method" value="offline" class="text-[#F68B1E] focus:ring-[#F68B1E]" />
                  <div class="flex-1">
                    <div class="font-semibold">Offline Payment</div>
                    <div class="text-sm text-gray-500">Bank transfer - Send proof of payment</div>
                  </div>
                </label>
              </div>
            </div>

            <!-- Offline Payment Details -->
            <div v-if="fundWalletForm.payment_method === 'offline'" class="space-y-4 p-4 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
              <div>
                <Label class="text-base font-bold mb-3 block">Company Bank Details</Label>
                <div class="space-y-2 text-sm">
                  <div class="flex justify-between p-2 bg-white dark:bg-gray-900 rounded border">
                    <span class="font-semibold text-gray-700 dark:text-gray-300">Bank Name:</span>
                    <span class="text-gray-900 dark:text-gray-100 font-bold">Access Bank</span>
                  </div>
                  <div class="flex justify-between p-2 bg-white dark:bg-gray-900 rounded border">
                    <span class="font-semibold text-gray-700 dark:text-gray-300">Account Name:</span>
                    <span class="text-gray-900 dark:text-gray-100 font-bold">tradefair-direct.ng</span>
                  </div>
                  <div class="flex justify-between p-2 bg-white dark:bg-gray-900 rounded border">
                    <span class="font-semibold text-gray-700 dark:text-gray-300">Account Number:</span>
                    <span class="text-gray-900 dark:text-gray-100 font-bold">0123456789</span>
                  </div>
                </div>
              </div>

              <div>
                <Label>Your Email *</Label>
                <Input 
                  type="email" 
                  v-model="fundWalletForm.email" 
                  placeholder="your.email@example.com"
                  class="mt-2"
                />
              </div>

              <div>
                <Label>Proof of Payment *</Label>
                <div class="mt-2">
                  <input 
                    ref="proofFileInput"
                    type="file" 
                    @change="handleProofFileSelect"
                    accept="image/*,.pdf"
                    class="hidden"
                  />
                  <Button 
                    type="button"
                    variant="outline" 
                    @click="proofFileInput?.click()"
                    class="w-full"
                  >
                    <Upload class="h-4 w-4 mr-2" />
                    {{ fundWalletForm.proof_of_payment ? fundWalletForm.proof_of_payment.name : 'Upload Proof of Payment' }}
                  </Button>
                  <p v-if="fundWalletForm.proof_of_payment" class="text-xs text-gray-600 dark:text-gray-400 mt-1">
                    Selected: {{ fundWalletForm.proof_of_payment.name }}
                  </p>
                </div>
              </div>

              <div class="p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-700">
                <p class="text-xs text-blue-800 dark:text-blue-200">
                  <strong>Note:</strong> After making the bank transfer, upload your proof of payment. We will verify and credit your wallet within 24 hours. You can also send the proof directly to our WhatsApp.
                </p>
              </div>
            </div>
          </div>
          <DialogFooter>
            <Button variant="outline" @click="showFundWalletDialog = false" :disabled="fundWalletForm.processing">
              Cancel
            </Button>
            <Button 
              @click="processWalletFunding" 
              :disabled="fundWalletForm.processing" 
              class="bg-gradient-to-r from-[#F68B1E] to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white font-bold"
            >
              <Wallet class="h-4 w-4 mr-2" />
              {{ fundWalletForm.processing ? 'Processing...' : fundWalletForm.payment_method === 'offline' ? 'Submit Request' : 'Proceed to Payment' }}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  </div>
  </BuyerDashboardLayout>
</template>

<style scoped>
.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>
