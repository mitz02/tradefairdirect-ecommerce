<script setup>
import { computed } from 'vue'
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { Sparkles, ArrowLeft, Edit, Clock, TrendingUp, MousePointerClick, Calendar } from 'lucide-vue-next'
import { PLACEHOLDER_PRODUCT } from '@/lib/constants'

const props = defineProps({
  sponsoredProduct: {
    type: Object,
    required: true
  }
})

const formatDate = (date) => {
  if (!date) return 'N/A'
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const getStatus = () => {
  if (!props.sponsoredProduct.is_active) return { label: 'Inactive', color: 'bg-gray-500' }
  const now = new Date()
  const start = new Date(props.sponsoredProduct.start_date)
  const end = new Date(props.sponsoredProduct.end_date)
  
  if (now < start) return { label: 'Upcoming', color: 'bg-blue-500' }
  if (now > end) return { label: 'Ended', color: 'bg-gray-500' }
  return { label: 'Active', color: 'bg-green-500' }
}

const getCTR = () => {
  if (!props.sponsoredProduct.impressions || props.sponsoredProduct.impressions === 0) return '0.00%'
  const ctr = (props.sponsoredProduct.clicks / props.sponsoredProduct.impressions) * 100
  return ctr.toFixed(2) + '%'
}

const productImageUrl = computed(() => {
  const raw = props.sponsoredProduct.product_image || props.sponsoredProduct.product?.image_url
  if (!raw) return PLACEHOLDER_PRODUCT
  if (typeof raw === 'string' && (raw.startsWith('http') || raw.startsWith('/'))) return raw
  return `/storage/${raw}`
})
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <Button @click="router.visit('/admin/sponsored-products')" variant="outline" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Sponsored Products
      </Button>

      <div class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Sponsored Product Details</h1>
          <p class="text-gray-600 dark:text-gray-400">View campaign performance and details</p>
        </div>
        <Button @click="router.visit(`/admin/sponsored-products/${sponsoredProduct.id}/edit`)">
          <Edit class="h-4 w-4 mr-2" />
          Edit Campaign
        </Button>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <Card>
          <CardContent class="pt-6">
            <div class="flex items-center gap-3">
              <div class="p-3 bg-blue-100 dark:bg-blue-900/30 rounded-lg">
                <Calendar class="h-6 w-6 text-blue-600 dark:text-blue-400" />
              </div>
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Start Date</p>
                <p class="font-semibold text-gray-900 dark:text-white">{{ formatDate(sponsoredProduct.start_date) }}</p>
              </div>
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardContent class="pt-6">
            <div class="flex items-center gap-3">
              <div class="p-3 bg-red-100 dark:bg-red-900/30 rounded-lg">
                <Calendar class="h-6 w-6 text-red-600 dark:text-red-400" />
              </div>
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">End Date</p>
                <p class="font-semibold text-gray-900 dark:text-white">{{ formatDate(sponsoredProduct.end_date) }}</p>
              </div>
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardContent class="pt-6">
            <div class="flex items-center gap-3">
              <div class="p-3 bg-green-100 dark:bg-green-900/30 rounded-lg">
                <Sparkles class="h-6 w-6 text-green-600 dark:text-green-400" />
              </div>
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Position</p>
                <p class="font-semibold text-gray-900 dark:text-white">Position {{ sponsoredProduct.position }}</p>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <div v-if="sponsoredProduct.vendor_id" class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <Card>
          <CardContent class="pt-6">
            <p class="text-sm text-gray-500 dark:text-gray-400">Source</p>
            <p class="font-semibold text-green-600 dark:text-green-400">Vendor-purchased</p>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ sponsoredProduct.vendor?.store_name || 'Vendor' }}</p>
          </CardContent>
        </Card>
        <Card>
          <CardContent class="pt-6">
            <p class="text-sm text-gray-500 dark:text-gray-400">Amount paid</p>
            <p class="font-semibold text-gray-900 dark:text-white">{{ formatCurrency(sponsoredProduct.amount_paid) }}</p>
            <p v-if="sponsoredProduct.days" class="text-sm text-gray-500 dark:text-gray-400 mt-1">Duration: {{ sponsoredProduct.days }} days</p>
          </CardContent>
        </Card>
      </div>

      <Card class="mb-6">
        <CardHeader>
          <div class="flex items-center justify-between">
            <CardTitle>Status</CardTitle>
            <span 
              :class="[
                'px-3 py-1 text-sm rounded-full text-white',
                getStatus().color
              ]"
            >
              {{ getStatus().label }}
            </span>
          </div>
        </CardHeader>
      </Card>

      <Card class="mb-6">
        <CardHeader>
          <div class="flex items-center justify-between">
            <CardTitle>Product Information</CardTitle>
            <span 
              v-if="sponsoredProduct.approval_status"
              :class="[
                'px-2 py-1 text-xs rounded-full font-medium',
                sponsoredProduct.approval_status === 'approved' ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300' : '',
                sponsoredProduct.approval_status === 'pending' ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300' : '',
                sponsoredProduct.approval_status === 'rejected' ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300' : ''
              ]"
            >
              {{ sponsoredProduct.approval_status }}
            </span>
          </div>
        </CardHeader>
        <CardContent>
          <div v-if="sponsoredProduct.product" class="flex items-start gap-6">
            <img 
              :src="productImageUrl"
              :alt="sponsoredProduct.product.name"
              class="w-32 h-32 object-cover rounded-lg bg-gray-100"
              @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }"
            />
            <div class="flex-1">
              <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">
                {{ sponsoredProduct.product.name }}
              </h3>
              <p class="text-gray-600 dark:text-gray-400 mb-4">
                Vendor: {{ sponsoredProduct.product.vendor?.store_name || 'N/A' }}
              </p>
              <div class="flex items-center gap-4">
                <div>
                  <p class="text-sm text-gray-500">Price</p>
                  <p class="text-lg font-semibold text-[#F68B1E]">
                    {{ formatCurrency(sponsoredProduct.product.sale_price || sponsoredProduct.product.price) }}
                  </p>
                </div>
              </div>
            </div>
          </div>
          <div v-else class="text-center py-8 text-gray-500">
            <p>Product information not available</p>
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>Performance Metrics</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="text-center p-6 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
              <MousePointerClick class="h-8 w-8 text-blue-600 dark:text-blue-400 mx-auto mb-2" />
              <p class="text-3xl font-bold text-gray-900 dark:text-white mb-1">
                {{ sponsoredProduct.clicks || 0 }}
              </p>
              <p class="text-sm text-gray-600 dark:text-gray-400">Total Clicks</p>
            </div>
            
            <div class="text-center p-6 bg-green-50 dark:bg-green-900/20 rounded-lg">
              <TrendingUp class="h-8 w-8 text-green-600 dark:text-green-400 mx-auto mb-2" />
              <p class="text-3xl font-bold text-gray-900 dark:text-white mb-1">
                {{ sponsoredProduct.impressions || 0 }}
              </p>
              <p class="text-sm text-gray-600 dark:text-gray-400">Total Impressions</p>
            </div>
            
            <div class="text-center p-6 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
              <Sparkles class="h-8 w-8 text-purple-600 dark:text-purple-400 mx-auto mb-2" />
              <p class="text-3xl font-bold text-gray-900 dark:text-white mb-1">
                {{ getCTR() }}
              </p>
              <p class="text-sm text-gray-600 dark:text-gray-400">Click-Through Rate</p>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

