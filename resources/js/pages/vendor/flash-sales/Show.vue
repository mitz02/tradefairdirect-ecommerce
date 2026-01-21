<script setup>
import { Head, Link } from '@inertiajs/vue3'
import VendorDashboardLayout from '@/components/layout/vendor/VendorDashboardLayout.vue'
import Card from '@/components/ui/card.vue'
import CardContent from '@/components/ui/card-content.vue'
import CardHeader from '@/components/ui/card-header.vue'
import CardTitle from '@/components/ui/card-title.vue'
import Button from '@/components/ui/button.vue'
import { Clock, CheckCircle, XCircle, ArrowLeft } from 'lucide-vue-next'

const props = defineProps({
  flashSale: {
    type: Object,
    required: true
  }
})

const getStatusLabel = (status) => {
  if (!status) return 'Unknown'
  return status.charAt(0).toUpperCase() + status.slice(1)
}

const getStatusBadgeClass = (status) => {
  const classes = {
    'pending': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
    'approved': 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
    'rejected': 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
  }
  return classes[status] || 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300'
}

const getStatusIcon = (status) => {
  const icons = {
    'pending': Clock,
    'approved': CheckCircle,
    'rejected': XCircle,
  }
  return icons[status] || Clock
}
</script>

<template>
  <VendorDashboardLayout>
    <Head title="Flash Sale Detail" />
    <div class="p-4 lg:p-6 space-y-4">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
          <Link href="/vendor/flash-sales" class="text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100">
            <ArrowLeft class="h-5 w-5" />
          </Link>
          <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Flash Sale Details</h1>
            <p class="text-sm text-gray-600 dark:text-gray-400">View flash sale product information</p>
          </div>
        </div>
        <Link 
          v-if="flashSale.approval_status === 'pending'" 
          :href="`/vendor/flash-sales/${flashSale.id}/edit`"
        >
          <Button class="bg-orange-600 hover:bg-orange-700 text-white">
            Edit
          </Button>
        </Link>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>{{ flashSale.product?.name }}</CardTitle>
        </CardHeader>
        <CardContent class="space-y-4">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="text-sm text-gray-600 dark:text-gray-400">Status</label>
              <div class="mt-1">
                <span 
                  :class="[
                    'px-3 py-1 rounded-full text-sm font-medium inline-flex items-center gap-2',
                    getStatusBadgeClass(flashSale.approval_status)
                  ]"
                >
                  <component :is="getStatusIcon(flashSale.approval_status)" class="h-4 w-4" />
                  {{ getStatusLabel(flashSale.approval_status) }}
                </span>
              </div>
            </div>

            <div>
              <label class="text-sm text-gray-600 dark:text-gray-400">Product</label>
              <p class="mt-1 font-semibold text-gray-900 dark:text-gray-100">{{ flashSale.product?.name }}</p>
            </div>

            <div>
              <label class="text-sm text-gray-600 dark:text-gray-400">Original Price</label>
              <p class="mt-1 text-lg font-bold text-gray-900 dark:text-gray-100">₦{{ parseFloat(flashSale.original_price || 0).toFixed(2) }}</p>
            </div>

            <div>
              <label class="text-sm text-gray-600 dark:text-gray-400">Flash Sale Price</label>
              <p class="mt-1 text-xl font-bold text-orange-600 dark:text-orange-400">₦{{ parseFloat(flashSale.flash_sale_price || 0).toFixed(2) }}</p>
            </div>

            <div>
              <label class="text-sm text-gray-600 dark:text-gray-400">Discount Percentage</label>
              <p class="mt-1 text-lg font-semibold text-green-600 dark:text-green-400">{{ parseFloat(flashSale.discount_percentage || 0).toFixed(1) }}%</p>
            </div>

            <div>
              <label class="text-sm text-gray-600 dark:text-gray-400">Quantity Allocated</label>
              <p class="mt-1 text-lg font-semibold text-gray-900 dark:text-gray-100">{{ flashSale.quantity_allocated }}</p>
            </div>

            <div>
              <label class="text-sm text-gray-600 dark:text-gray-400">Quantity Sold</label>
              <p class="mt-1 text-lg font-semibold text-gray-900 dark:text-gray-100">{{ flashSale.quantity_sold || 0 }}</p>
            </div>

            <div>
              <label class="text-sm text-gray-600 dark:text-gray-400">Remaining Quantity</label>
              <p class="mt-1 text-lg font-semibold text-gray-900 dark:text-gray-100">{{ (flashSale.quantity_allocated || 0) - (flashSale.quantity_sold || 0) }}</p>
            </div>

            <div v-if="flashSale.start_time">
              <label class="text-sm text-gray-600 dark:text-gray-400">Start Date & Time</label>
              <p class="mt-1 text-lg font-semibold text-gray-900 dark:text-gray-100">{{ new Date(flashSale.start_time).toLocaleString() }}</p>
            </div>

            <div v-if="flashSale.end_time">
              <label class="text-sm text-gray-600 dark:text-gray-400">End Date & Time</label>
              <p class="mt-1 text-lg font-semibold text-gray-900 dark:text-gray-100">{{ new Date(flashSale.end_time).toLocaleString() }}</p>
            </div>
          </div>

          <div v-if="flashSale.approval_status === 'rejected' && flashSale.rejection_reason" 
               class="p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg">
            <label class="text-sm font-medium text-red-800 dark:text-red-200">Rejection Reason</label>
            <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ flashSale.rejection_reason }}</p>
          </div>

          <div v-if="flashSale.approved_by && flashSale.approved_at" 
               class="p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg">
            <label class="text-sm font-medium text-green-800 dark:text-green-200">Approval Information</label>
            <p class="mt-1 text-sm text-green-700 dark:text-green-300">
              Approved by: {{ flashSale.approved_by?.name || 'Admin' }}
            </p>
            <p class="text-sm text-green-700 dark:text-green-300">
              Approved at: {{ new Date(flashSale.approved_at).toLocaleString() }}
            </p>
          </div>
        </CardContent>
      </Card>
    </div>
  </VendorDashboardLayout>
</template>

