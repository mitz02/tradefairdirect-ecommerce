<script setup>
import { computed } from 'vue'
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Label from "@/components/ui/label.vue"
import Textarea from "@/components/ui/textarea.vue"
import { router, useForm } from '@inertiajs/vue3'
import { ArrowLeft, User, Store, Package, RotateCcw } from 'lucide-vue-next'
import { toast } from 'sonner'

const props = defineProps({
  returnRequest: {
    type: Object,
    required: true
  }
})

const resolveForm = useForm({
  status: 'refunded',
  refund_notes: ''
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const getStatusColor = (status) => {
  const colors = {
    pending: 'bg-yellow-100 text-yellow-800',
    approved: 'bg-blue-100 text-blue-800',
    rejected: 'bg-red-100 text-red-800',
    refunded: 'bg-green-100 text-green-800',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}

const returnData = computed(() => props.returnRequest)

const canProcess = computed(() => 
  ['pending', 'approved'].includes(returnData.value?.status)
)

const processReturn = () => {
  resolveForm.post(`/admin/disputes/returns/${returnData.value?.id}/resolve`, {
    preserveScroll: true,
    onSuccess: () => toast.success('Return processed successfully'),
    onError: () => toast.error('Failed to process return')
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <Button @click="router.visit('/admin/disputes?tab=returns')" variant="outline" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Return Requests
      </Button>

      <div class="mb-6 flex justify-between items-start">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Return Request #{{ returnData.request_number }}</h1>
          <span :class="['px-3 py-1 rounded-full text-sm font-medium', getStatusColor(returnData.status)]">
            {{ returnData.status }}
          </span>
          <p class="text-gray-600 dark:text-gray-400 mt-2">{{ new Date(returnData.requested_at || returnData.created_at).toLocaleString() }}</p>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-span-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>Return Details</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div>
                <Label class="text-gray-500">Customer</Label>
                <p class="font-medium text-gray-900 dark:text-white">{{ returnData.buyer?.name || returnData.customer_name || 'N/A' }}</p>
              </div>
              <div>
                <Label class="text-gray-500">Reason</Label>
                <p class="text-gray-600 dark:text-gray-400">{{ returnData.reason }}</p>
              </div>
              <div>
                <Label class="text-gray-500">Amount Requested</Label>
                <p class="font-bold text-xl text-orange-600">{{ formatCurrency(returnData.amount) }}</p>
              </div>
              <div v-if="returnData.refund_notes">
                <Label class="text-gray-500">Refund Notes</Label>
                <p class="text-gray-600 dark:text-gray-400">{{ returnData.refund_notes }}</p>
              </div>
            </CardContent>
          </Card>

          <Card v-if="canProcess">
            <CardHeader>
              <CardTitle>Process Return</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div>
                <Label>Action *</Label>
                <select
                  v-model="resolveForm.status"
                  class="mt-1 w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
                >
                  <option value="refunded">Approve & Refund</option>
                  <option value="approved">Approve (Vendor to process)</option>
                  <option value="rejected">Reject</option>
                </select>
              </div>
              <div>
                <Label>Notes (optional)</Label>
                <Textarea
                  v-model="resolveForm.refund_notes"
                  rows="3"
                  class="mt-1"
                  placeholder="Add any notes..."
                />
              </div>
              <Button
                @click="processReturn"
                :disabled="resolveForm.processing"
                class="bg-orange-600 hover:bg-orange-700"
              >
                {{ resolveForm.processing ? 'Processing...' : 'Process Return' }}
              </Button>
            </CardContent>
          </Card>
        </div>

        <div class="space-y-6">
          <Card>
            <CardHeader>
              <CardTitle class="flex items-center gap-2">
                <User class="h-5 w-5" />
                Buyer
              </CardTitle>
            </CardHeader>
            <CardContent>
              <p class="font-semibold text-gray-900 dark:text-white">{{ returnData.buyer?.name || returnData.customer_name || 'N/A' }}</p>
              <p class="text-sm text-gray-500">{{ returnData.buyer?.email || 'N/A' }}</p>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle class="flex items-center gap-2">
                <Store class="h-5 w-5" />
                Vendor
              </CardTitle>
            </CardHeader>
            <CardContent>
              <p class="font-semibold text-gray-900 dark:text-white">{{ returnData.vendor?.store_name || 'N/A' }}</p>
              <p class="text-sm text-gray-500">{{ returnData.vendor?.user?.email || 'N/A' }}</p>
            </CardContent>
          </Card>

          <Card v-if="returnData.buyer_order">
            <CardHeader>
              <CardTitle class="flex items-center gap-2">
                <Package class="h-5 w-5" />
                Order #{{ returnData.buyer_order?.order_number }}
              </CardTitle>
            </CardHeader>
            <CardContent>
              <p class="font-bold text-lg text-orange-600">{{ formatCurrency(returnData.buyer_order?.total) }}</p>
              <Button
                variant="outline"
                size="sm"
                class="mt-2"
                @click="router.visit(`/admin/orders/${returnData.buyer_order?.id}`)"
              >
                View Order
              </Button>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </AdminDashboardLayout>
</template>
