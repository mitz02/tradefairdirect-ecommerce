<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { Ticket, ArrowLeft } from 'lucide-vue-next'

const props = defineProps({
  coupon: {
    type: Object,
    required: true
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <Button @click="router.visit('/admin/coupons')" variant="outline" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Coupons
      </Button>

      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Coupon: {{ coupon.code }}</h1>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <Card>
          <CardHeader>
            <CardTitle>Coupon Details</CardTitle>
          </CardHeader>
          <CardContent>
            <div class="space-y-4">
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Code</p>
                <p class="font-medium text-gray-900 dark:text-white">{{ coupon.code }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Discount Type</p>
                <p class="font-medium text-gray-900 dark:text-white">{{ coupon.discount_type }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Value</p>
                <p class="font-medium text-gray-900 dark:text-white">
                  {{ coupon.discount_type === 'percentage' ? coupon.value + '%' : formatCurrency(coupon.value) }}
                </p>
              </div>
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Minimum Amount</p>
                <p class="font-medium text-gray-900 dark:text-white">{{ coupon.minimum_amount ? formatCurrency(coupon.minimum_amount) : 'No minimum' }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Usage Limit</p>
                <p class="font-medium text-gray-900 dark:text-white">{{ coupon.usage_limit || 'Unlimited' }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Status</p>
                <span :class="[
                  'px-2 py-1 rounded-full text-xs font-medium',
                  coupon.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                ]">
                  {{ coupon.is_active ? 'Active' : 'Inactive' }}
                </span>
              </div>
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Vendor Information</CardTitle>
          </CardHeader>
          <CardContent>
            <div class="space-y-3">
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Vendor</p>
                <p class="font-medium text-gray-900 dark:text-white">{{ coupon.vendor?.store_name || 'Platform-wide' }}</p>
              </div>
              <Button
                v-if="coupon.vendor"
                @click="router.visit(`/admin/vendors/${coupon.vendor_id}`)"
                variant="outline"
                class="w-full"
              >
                View Vendor
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  </AdminDashboardLayout>
</template>

