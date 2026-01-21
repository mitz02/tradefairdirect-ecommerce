<script setup>
import { router, useForm } from '@inertiajs/vue3'
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Badge from "@/components/ui/badge.vue"
import Textarea from "@/components/ui/textarea.vue"
import Label from "@/components/ui/label.vue"
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogDescription from "@/components/ui/dialog-description.vue"
import DialogFooter from "@/components/ui/dialog-footer.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"
import { ArrowLeft, CheckCircle, XCircle, Clock, DollarSign, Building2, User } from 'lucide-vue-next'
import { ref } from 'vue'
import { toast } from 'sonner'

const props = defineProps({
  payoutRequest: {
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

const getStatusColor = (status) => {
  const colors = {
    'pending': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
    'processing': 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
    'completed': 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    'rejected': 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}

const showApproveModal = ref(false)
const showCompleteModal = ref(false)
const showRejectModal = ref(false)

const approveForm = useForm({
  notes: ''
})

const completeForm = useForm({
  notes: ''
})

const rejectForm = useForm({
  rejection_reason: ''
})

const handleApprove = () => {
  approveForm.post(`/admin/payouts/${props.payoutRequest.id}/approve`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Payout request approved')
      showApproveModal.value = false
      approveForm.reset()
    }
  })
}

const handleComplete = () => {
  completeForm.post(`/admin/payouts/${props.payoutRequest.id}/complete`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Payout request marked as completed')
      showCompleteModal.value = false
      completeForm.reset()
    }
  })
}

const handleReject = () => {
  rejectForm.post(`/admin/payouts/${props.payoutRequest.id}/reject`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Payout request rejected')
      showRejectModal.value = false
      rejectForm.reset()
    }
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <Button @click="router.visit('/admin/payouts')" variant="outline" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Payout Requests
      </Button>

      <div class="flex justify-between items-center mb-6">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
            Payout Request #{{ payoutRequest.reference_number || payoutRequest.id }}
          </h1>
          <p class="text-gray-600 dark:text-gray-400">View and process payout request details</p>
        </div>
        <div class="flex gap-2">
          <Button
            v-if="payoutRequest.status === 'pending'"
            @click="showApproveModal = true"
            class="bg-blue-600 hover:bg-blue-700"
          >
            <CheckCircle class="h-4 w-4 mr-2" />
            Approve
          </Button>
          <Button
            v-if="payoutRequest.status === 'processing'"
            @click="showCompleteModal = true"
            class="bg-green-600 hover:bg-green-700"
          >
            <CheckCircle class="h-4 w-4 mr-2" />
            Mark Complete
          </Button>
          <Button
            v-if="payoutRequest.status === 'pending' || payoutRequest.status === 'processing'"
            @click="showRejectModal = true"
            variant="destructive"
          >
            <XCircle class="h-4 w-4 mr-2" />
            Reject
          </Button>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Details -->
        <div class="lg:col-span-2 space-y-6">
          <Card>
            <CardHeader>
              <CardTitle class="text-gray-900 dark:text-gray-50">Request Details</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Amount</p>
                  <p class="text-2xl font-bold text-[#F68B1E]">{{ formatCurrency(payoutRequest.amount) }}</p>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Status</p>
                  <Badge :class="getStatusColor(payoutRequest.status)" class="mt-1">
                    {{ payoutRequest.status }}
                  </Badge>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Payment Method</p>
                  <p class="font-medium">{{ payoutRequest.payment_method?.replace('_', ' ') || 'N/A' }}</p>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Requested At</p>
                  <p class="font-medium">{{ new Date(payoutRequest.requested_at || payoutRequest.created_at).toLocaleString() }}</p>
                </div>
                <div v-if="payoutRequest.processed_at">
                  <p class="text-sm text-gray-500 dark:text-gray-400">Processed At</p>
                  <p class="font-medium">{{ new Date(payoutRequest.processed_at).toLocaleString() }}</p>
                </div>
                <div v-if="payoutRequest.admin">
                  <p class="text-sm text-gray-500 dark:text-gray-400">Processed By</p>
                  <p class="font-medium">{{ payoutRequest.admin.name }}</p>
                </div>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle class="text-gray-900 dark:text-gray-50">Account Details</CardTitle>
            </CardHeader>
            <CardContent>
              <div v-if="payoutRequest.account_details" class="space-y-3">
                <div v-if="payoutRequest.account_details.account_name">
                  <p class="text-sm text-gray-500 dark:text-gray-400">Account Name</p>
                  <p class="font-medium">{{ payoutRequest.account_details.account_name }}</p>
                </div>
                <div v-if="payoutRequest.account_details.account_number">
                  <p class="text-sm text-gray-500 dark:text-gray-400">Account Number</p>
                  <p class="font-medium">{{ payoutRequest.account_details.account_number }}</p>
                </div>
                <div v-if="payoutRequest.account_details.bank_name">
                  <p class="text-sm text-gray-500 dark:text-gray-400">Bank Name</p>
                  <p class="font-medium">{{ payoutRequest.account_details.bank_name }}</p>
                </div>
                <div v-if="payoutRequest.account_details.routing_number">
                  <p class="text-sm text-gray-500 dark:text-gray-400">Routing Number</p>
                  <p class="font-medium">{{ payoutRequest.account_details.routing_number }}</p>
                </div>
                <div v-if="payoutRequest.account_details.email">
                  <p class="text-sm text-gray-500 dark:text-gray-400">Email</p>
                  <p class="font-medium">{{ payoutRequest.account_details.email }}</p>
                </div>
                <div v-if="payoutRequest.account_details.notes">
                  <p class="text-sm text-gray-500 dark:text-gray-400">Notes</p>
                  <p class="font-medium">{{ payoutRequest.account_details.notes }}</p>
                </div>
              </div>
              <p v-else class="text-gray-500">No account details provided</p>
            </CardContent>
          </Card>

          <Card v-if="payoutRequest.rejection_reason">
            <CardHeader>
              <CardTitle class="text-gray-900 dark:text-gray-50 text-red-600">Rejection Reason</CardTitle>
            </CardHeader>
            <CardContent>
              <p>{{ payoutRequest.rejection_reason }}</p>
            </CardContent>
          </Card>
        </div>

        <!-- Vendor Info -->
        <div>
          <Card>
            <CardHeader>
              <CardTitle class="text-gray-900 dark:text-gray-50">Vendor Information</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Store Name</p>
                <p class="font-medium">{{ payoutRequest.vendor?.store_name || 'N/A' }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Vendor Name</p>
                <p class="font-medium">{{ payoutRequest.vendor?.user?.name || 'N/A' }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Email</p>
                <p class="font-medium">{{ payoutRequest.vendor?.user?.email || 'N/A' }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Current Balance</p>
                <p class="font-medium text-[#F68B1E]">{{ formatCurrency(payoutRequest.vendor?.wallet_balance || 0) }}</p>
              </div>
              <Button
                variant="outline"
                class="w-full"
                @click="router.visit(`/admin/vendors/${payoutRequest.vendor?.id}`)"
              >
                View Vendor Profile
              </Button>
            </CardContent>
          </Card>
        </div>
      </div>

      <!-- Approve Modal -->
      <Dialog :open="showApproveModal" @update:open="showApproveModal = $event">
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Approve Payout Request</DialogTitle>
            <DialogDescription>
              This will set the payout request to processing status.
            </DialogDescription>
          </DialogHeader>
          <div class="py-4">
            <Label>Notes (Optional)</Label>
            <Textarea v-model="approveForm.notes" placeholder="Add any notes..." />
          </div>
          <DialogFooter>
            <Button variant="outline" @click="showApproveModal = false">Cancel</Button>
            <Button @click="handleApprove" :disabled="approveForm.processing">Approve</Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <!-- Complete Modal -->
      <Dialog :open="showCompleteModal" @update:open="showCompleteModal = $event">
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Complete Payout Request</DialogTitle>
            <DialogDescription>
              This will mark the payout as completed and deduct the amount from vendor's wallet.
            </DialogDescription>
          </DialogHeader>
          <div class="py-4">
            <Label>Notes (Optional)</Label>
            <Textarea v-model="completeForm.notes" placeholder="Add any notes..." />
          </div>
          <DialogFooter>
            <Button variant="outline" @click="showCompleteModal = false">Cancel</Button>
            <Button @click="handleComplete" :disabled="completeForm.processing" class="bg-green-600 hover:bg-green-700">Mark Complete</Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <!-- Reject Modal -->
      <Dialog :open="showRejectModal" @update:open="showRejectModal = $event">
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Reject Payout Request</DialogTitle>
            <DialogDescription>
              Please provide a reason for rejecting this payout request.
            </DialogDescription>
          </DialogHeader>
          <div class="py-4">
            <Label>Rejection Reason *</Label>
            <Textarea v-model="rejectForm.rejection_reason" placeholder="Enter rejection reason..." required />
            <p v-if="rejectForm.errors.rejection_reason" class="text-sm text-red-500 mt-1">
              {{ rejectForm.errors.rejection_reason }}
            </p>
          </div>
          <DialogFooter>
            <Button variant="outline" @click="showRejectModal = false">Cancel</Button>
            <Button @click="handleReject" :disabled="rejectForm.processing" variant="destructive">Reject</Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  </AdminDashboardLayout>
</template>

