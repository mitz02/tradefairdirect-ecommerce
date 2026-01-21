<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { CreditCard, ArrowLeft, CheckCircle, XCircle, Clock } from 'lucide-vue-next'

const props = defineProps({
  vendor: {
    type: Object,
    required: true
  },
  payouts: {
    type: Object,
    default: () => ({})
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
    'pending': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
    'approved': 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    'rejected': 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
    'completed': 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <Button @click="router.visit(`/admin/vendors/${vendor.id}`)" variant="outline" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Vendor
      </Button>

      <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Payout Requests - {{ vendor.store_name }}</h1>
      <p class="text-gray-600 dark:text-gray-400 mb-6">Manage payout requests for this vendor</p>

      <Card>
        <CardHeader>
          <CardTitle>Payout Requests</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b dark:border-gray-700">
                  <th class="text-left p-3 text-sm font-medium">Request ID</th>
                  <th class="text-left p-3 text-sm font-medium">Amount</th>
                  <th class="text-left p-3 text-sm font-medium">Payment Method</th>
                  <th class="text-left p-3 text-sm font-medium">Status</th>
                  <th class="text-left p-3 text-sm font-medium">Requested At</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="payout in payouts.data" :key="payout.id" class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">
                  <td class="p-3 font-medium">{{ payout.id }}</td>
                  <td class="p-3">{{ formatCurrency(payout.amount) }}</td>
                  <td class="p-3">{{ payout.payment_method }}</td>
                  <td class="p-3">
                    <span :class="['px-2 py-1 rounded-full text-xs font-medium', getStatusColor(payout.status)]">
                      {{ payout.status }}
                    </span>
                  </td>
                  <td class="p-3 text-sm text-gray-500">{{ new Date(payout.requested_at).toLocaleString() }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

