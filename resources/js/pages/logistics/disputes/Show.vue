<script setup>
import LogisticsDashboardLayout from "@/components/layout/logistics/LogisticsDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { AlertCircle, Package, User } from 'lucide-vue-next'

const props = defineProps({
  dispute: {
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
  <LogisticsDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6">
        <Button variant="outline" @click="router.visit('/logistics/disputes')" class="mb-4">
          ← Back to Disputes
        </Button>
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Dispute Details</h1>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>Dispute Information</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-4">
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Subject</p>
                  <p class="font-semibold capitalize">{{ dispute.subject.replace('_', ' ') }}</p>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Status</p>
                  <p class="font-semibold capitalize">{{ dispute.status }}</p>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Description</p>
                  <p class="text-gray-700 dark:text-gray-300">{{ dispute.description }}</p>
                </div>
                <div v-if="dispute.evidence_files && dispute.evidence_files.length > 0">
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Evidence Files</p>
                  <div class="grid grid-cols-3 gap-4">
                    <img
                      v-for="(photo, index) in dispute.evidence_files"
                      :key="index"
                      :src="`/storage/${photo}`"
                      alt="Evidence"
                      class="w-full h-32 object-cover rounded"
                    />
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>

          <Card v-if="dispute.resolution_notes">
            <CardHeader>
              <CardTitle>Resolution</CardTitle>
            </CardHeader>
            <CardContent>
              <p class="text-gray-700 dark:text-gray-300">{{ dispute.resolution_notes }}</p>
              <div v-if="dispute.resolution_type" class="mt-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">Resolution Type</p>
                <p class="font-semibold capitalize">{{ dispute.resolution_type.replace('_', ' ') }}</p>
              </div>
              <div v-if="dispute.refund_amount" class="mt-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">Refund Amount</p>
                <p class="font-semibold text-green-600">{{ formatCurrency(dispute.refund_amount) }}</p>
              </div>
            </CardContent>
          </Card>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>Order Information</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-3">
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Order Number</p>
                  <p class="font-semibold">{{ dispute.logistics_order?.order_number || 'N/A' }}</p>
                </div>
                <Button
                  @click="router.visit(`/logistics/orders/${dispute.logistics_order_id}`)"
                  variant="outline"
                  class="w-full"
                >
                  View Order
                </Button>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Buyer Information</CardTitle>
            </CardHeader>
            <CardContent>
              <p class="font-semibold">{{ dispute.logistics_order?.buyer_order?.buyer?.name || 'N/A' }}</p>
              <p class="text-sm text-gray-500 dark:text-gray-400">{{ dispute.logistics_order?.buyer_order?.buyer?.email || 'N/A' }}</p>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </LogisticsDashboardLayout>
</template>

