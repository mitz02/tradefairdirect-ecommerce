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
import Input from "@/components/ui/input.vue"
import { router, useForm } from '@inertiajs/vue3'
import { ArrowLeft, User, Store, Package, AlertCircle } from 'lucide-vue-next'
import { toast } from 'sonner'

const props = defineProps({
  dispute: {
    type: Object,
    required: true
  }
})

const resolveForm = useForm({
  status: 'resolved',
  resolution_type: 'refund',
  refund_amount: props.dispute.order?.total || 0,
  resolution_notes: ''
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const getStatusColor = (status) => {
  const colors = {
    open: 'bg-yellow-100 text-yellow-800',
    under_review: 'bg-blue-100 text-blue-800',
    resolved: 'bg-green-100 text-green-800',
    closed: 'bg-gray-100 text-gray-800',
    rejected: 'bg-red-100 text-red-800',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}

const canResolve = computed(() => 
  !['resolved', 'closed', 'rejected'].includes(props.dispute.status)
)

const resolveDispute = () => {
  if (['refund', 'partial_refund'].includes(resolveForm.resolution_type) && !resolveForm.refund_amount) {
    toast.error('Refund amount is required for refund resolutions')
    return
  }
  resolveForm.post(`/admin/disputes/disputes/${props.dispute.id}/resolve`, {
    preserveScroll: true,
    onSuccess: () => toast.success('Dispute resolved successfully'),
    onError: (errors) => {
      const msg = Object.values(errors).flat().join(', ')
      toast.error(msg || 'Failed to resolve dispute')
    }
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <Button @click="router.visit('/admin/disputes')" variant="outline" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Disputes
      </Button>

      <div class="mb-6 flex justify-between items-start">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Dispute #{{ dispute.dispute_number }}</h1>
          <span :class="['px-3 py-1 rounded-full text-sm font-medium', getStatusColor(dispute.status)]">
            {{ dispute.status }}
          </span>
          <p class="text-gray-600 dark:text-gray-400 mt-2">{{ new Date(dispute.created_at).toLocaleString() }}</p>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>Dispute Details</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div>
                <Label class="text-gray-500">Type</Label>
                <p class="font-medium text-gray-900 dark:text-white capitalize">{{ dispute.type }}</p>
              </div>
              <div>
                <Label class="text-gray-500">Subject</Label>
                <p class="font-medium text-gray-900 dark:text-white">{{ dispute.subject }}</p>
              </div>
              <div>
                <Label class="text-gray-500">Description</Label>
                <p class="text-gray-600 dark:text-gray-400 whitespace-pre-wrap">{{ dispute.description }}</p>
              </div>
              <div v-if="dispute.evidence?.length" class="flex flex-wrap gap-2">
                <Label class="w-full text-gray-500">Evidence</Label>
                <a
                  v-for="(url, i) in dispute.evidence"
                  :key="i"
                  :href="url"
                  target="_blank"
                  class="inline-block"
                >
                  <img :src="url" alt="Evidence" class="w-24 h-24 object-cover rounded border" />
                </a>
              </div>
            </CardContent>
          </Card>

          <Card v-if="dispute.resolution_notes">
            <CardHeader>
              <CardTitle>Resolution</CardTitle>
            </CardHeader>
            <CardContent>
              <p class="text-gray-600 dark:text-gray-400">{{ dispute.resolution_notes }}</p>
              <p v-if="dispute.refund_amount" class="mt-2 font-semibold text-green-600">
                Refund: {{ formatCurrency(dispute.refund_amount) }}
              </p>
              <p v-if="dispute.resolved_at" class="mt-2 text-sm text-gray-500">
                Resolved {{ new Date(dispute.resolved_at).toLocaleString() }}
                <span v-if="dispute.resolved_by_admin">by {{ dispute.resolved_by_admin?.name }}</span>
              </p>
            </CardContent>
          </Card>

          <Card v-if="canResolve">
            <CardHeader>
              <CardTitle>Resolve Dispute</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div>
                <Label>Resolution Type *</Label>
                <select
                  v-model="resolveForm.resolution_type"
                  class="mt-1 w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
                >
                  <option value="refund">Full Refund</option>
                  <option value="partial_refund">Partial Refund</option>
                  <option value="replacement">Replacement</option>
                  <option value="rejected">Reject Dispute</option>
                </select>
              </div>
              <div v-if="['refund', 'partial_refund'].includes(resolveForm.resolution_type)">
                <Label>Refund Amount (₦) *</Label>
                <Input
                  v-model="resolveForm.refund_amount"
                  type="number"
                  step="0.01"
                  min="0"
                  class="mt-1"
                  placeholder="0.00"
                />
                <p class="text-sm text-gray-500 mt-1">Order total: {{ formatCurrency(dispute.order?.total) }}</p>
              </div>
              <div>
                <Label>Resolution Notes *</Label>
                <Textarea
                  v-model="resolveForm.resolution_notes"
                  rows="4"
                  class="mt-1"
                  placeholder="Explain the resolution to the buyer..."
                  required
                />
              </div>
              <Button
                @click="resolveDispute"
                :disabled="resolveForm.processing || !resolveForm.resolution_notes"
                class="bg-orange-600 hover:bg-orange-700"
              >
                {{ resolveForm.processing ? 'Resolving...' : 'Resolve Dispute' }}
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
              <p class="font-semibold text-gray-900 dark:text-white">{{ dispute.buyer?.name || 'N/A' }}</p>
              <p class="text-sm text-gray-500">{{ dispute.buyer?.email || 'N/A' }}</p>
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
              <p class="font-semibold text-gray-900 dark:text-white">{{ dispute.vendor?.store_name || 'N/A' }}</p>
              <p class="text-sm text-gray-500">{{ dispute.vendor?.user?.email || 'N/A' }}</p>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle class="flex items-center gap-2">
                <Package class="h-5 w-5" />
                Order #{{ dispute.order?.order_number }}
              </CardTitle>
            </CardHeader>
            <CardContent>
              <p class="font-bold text-lg text-orange-600">{{ formatCurrency(dispute.order?.total) }}</p>
              <p class="text-sm text-gray-500 mt-1">Status: {{ dispute.order?.status }}</p>
              <Button
                variant="outline"
                size="sm"
                class="mt-2"
                @click="router.visit(`/admin/orders/${dispute.order?.id}`)"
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
