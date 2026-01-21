<script setup>
import { router, useForm } from '@inertiajs/vue3'
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Badge from "@/components/ui/badge.vue"
import Select from "@/components/ui/select.vue"
import SelectContent from "@/components/ui/select-content.vue"
import SelectItem from "@/components/ui/select-item.vue"
import SelectTrigger from "@/components/ui/select-trigger.vue"
import SelectValue from "@/components/ui/select-value.vue"
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogDescription from "@/components/ui/dialog-description.vue"
import DialogFooter from "@/components/ui/dialog-footer.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"
import Textarea from "@/components/ui/textarea.vue"
import Label from "@/components/ui/label.vue"
import { Eye, DollarSign, Clock, CheckCircle, XCircle, User, Building2, ExternalLink } from 'lucide-vue-next'
import { ref } from 'vue'
import { toast } from 'sonner'

const props = defineProps({
  payoutRequests: {
    type: Object,
    default: () => ({ data: [], links: [], meta: {} })
  },
  stats: {
    type: Object,
    default: () => ({})
  },
  filters: {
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
    'processing': 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
    'completed': 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    'rejected': 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}

const applyFilter = (key, value) => {
  router.get('/admin/payouts', { ...props.filters, [key]: value }, {
    preserveState: true,
    preserveScroll: true
  })
}

// Quick action modals
const showApproveModal = ref(false)
const showRejectModal = ref(false)
const selectedRequest = ref(null)

const approveForm = useForm({
  notes: ''
})

const rejectForm = useForm({
  rejection_reason: ''
})

const handleQuickApprove = (request) => {
  selectedRequest.value = request
  showApproveModal.value = true
}

const handleQuickReject = (request) => {
  selectedRequest.value = request
  showRejectModal.value = true
}

const submitApprove = () => {
  if (!selectedRequest.value) return
  
  approveForm.post(`/admin/payouts/${selectedRequest.value.id}/approve`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Payout request approved')
      showApproveModal.value = false
      approveForm.reset()
      selectedRequest.value = null
    },
    onError: () => {
      toast.error('Failed to approve payout request')
    }
  })
}

const submitReject = () => {
  if (!selectedRequest.value) return
  
  rejectForm.post(`/admin/payouts/${selectedRequest.value.id}/reject`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Payout request rejected')
      showRejectModal.value = false
      rejectForm.reset()
      selectedRequest.value = null
    },
    onError: () => {
      toast.error('Failed to reject payout request')
    }
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6 bg-[#FFF8F0] dark:bg-gray-900 min-h-screen">
      <!-- Breadcrumbs -->
      <div class="mb-4 flex items-center justify-between">
        <div class="text-sm text-gray-600 dark:text-gray-400">
          <span class="font-medium text-gray-900 dark:text-white">tradefair-direct.ng</span> > Payout Requests
        </div>
      </div>

      <!-- Header -->
      <div class="mb-8">
        <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-2">Payout Requests</h1>
        <p class="text-gray-600 dark:text-gray-400">Manage all vendor payout requests and transactions</p>
      </div>

      <!-- Statistics - Enhanced Hexagon Pattern Design -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
        <!-- Pending -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-yellow-50 via-amber-100 to-transparent dark:from-yellow-900/10 dark:via-amber-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <polygon points="100,10 150,50 150,100 100,140 50,100 50,50" fill="currentColor" class="text-yellow-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Pending</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-yellow-400 to-amber-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <Clock class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">{{ stats.pending || 0 }}</div>
            <p class="text-xs text-gray-500 dark:text-gray-400">{{ formatCurrency(stats.total_pending_amount || 0) }}</p>
            <!-- Hexagon pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="flex-1 h-2 rounded-full"
                   :class="i <= (stats.pending / 10) ? 'bg-yellow-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Processing -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-blue-50 via-blue-100 to-transparent dark:from-blue-900/10 dark:via-blue-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <polygon points="100,10 150,50 150,100 100,140 50,100 50,50" fill="currentColor" class="text-blue-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Processing</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <Clock class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">{{ stats.processing || 0 }}</div>
            <p class="text-xs text-gray-500 dark:text-gray-400">In progress</p>
            <!-- Hexagon pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="flex-1 h-2 rounded-full"
                   :class="i <= (stats.processing / 10) ? 'bg-blue-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Completed -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-green-50 via-emerald-100 to-transparent dark:from-green-900/10 dark:via-emerald-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <polygon points="100,10 150,50 150,100 100,140 50,100 50,50" fill="currentColor" class="text-green-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Completed</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-green-400 to-emerald-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <CheckCircle class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">{{ stats.completed || 0 }}</div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Successfully paid</p>
            <!-- Hexagon pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="flex-1 h-2 rounded-full"
                   :class="i <= (stats.completed / 10) ? 'bg-green-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Rejected -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-red-50 via-rose-100 to-transparent dark:from-red-900/10 dark:via-rose-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <polygon points="100,10 150,50 150,100 100,140 50,100 50,50" fill="currentColor" class="text-red-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Rejected</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-red-400 to-rose-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <XCircle class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">{{ stats.rejected || 0 }}</div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Declined requests</p>
            <!-- Hexagon pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="flex-1 h-2 rounded-full"
                   :class="i <= (stats.rejected / 10) ? 'bg-red-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Total Pending Amount -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-gradient-to-br from-[#F68B1E] via-orange-500 to-orange-600 group">
          <div class="absolute inset-0 bg-gradient-to-br from-white/10 to-transparent"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <polygon points="100,10 150,50 150,100 100,140 50,100 50,50" fill="currentColor" class="text-white" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-semibold text-white/90">Total Pending</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-white/20 backdrop-blur-sm flex items-center justify-center shadow-lg group-hover:bg-white/30 transition-colors">
              <DollarSign class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-white mb-2 drop-shadow-lg">{{ formatCurrency(stats.total_pending_amount || 0) }}</div>
            <p class="text-xs text-white/80 font-medium">Awaiting approval</p>
            <!-- Hexagon pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="flex-1 h-2 rounded-full bg-white/20">
                <div class="h-full bg-white rounded-full" style="width: 100%"></div>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Filters -->
      <Card class="mb-6 border-0 shadow-lg">
        <CardContent class="pt-6">
          <div class="flex gap-4 items-center">
            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Filter by Status:</span>
            <Select :model-value="filters.status || 'all'" @update:model-value="applyFilter('status', $event === 'all' ? null : $event)">
              <SelectTrigger class="w-[200px]">
                <SelectValue placeholder="Filter by Status" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="all">All Statuses</SelectItem>
                <SelectItem value="pending">Pending</SelectItem>
                <SelectItem value="processing">Processing</SelectItem>
                <SelectItem value="completed">Completed</SelectItem>
                <SelectItem value="rejected">Rejected</SelectItem>
              </SelectContent>
            </Select>
          </div>
        </CardContent>
      </Card>

      <!-- Payout Requests Table -->
      <Card class="border-0 shadow-lg">
        <CardHeader>
          <CardTitle class="text-gray-900 dark:text-white text-xl">All Payout Requests</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
              <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-800">
                  <tr>
                    <th class="text-left p-4 font-semibold text-gray-900 dark:text-white">Reference</th>
                    <th class="text-left p-4 font-semibold text-gray-900 dark:text-white">Vendor</th>
                    <th class="text-left p-4 font-semibold text-gray-900 dark:text-white">Amount</th>
                    <th class="text-left p-4 font-semibold text-gray-900 dark:text-white">Method</th>
                    <th class="text-left p-4 font-semibold text-gray-900 dark:text-white">Status</th>
                    <th class="text-left p-4 font-semibold text-gray-900 dark:text-white">Requested</th>
                    <th class="text-right p-4 font-semibold text-gray-900 dark:text-white">Actions</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                  <tr
                    v-for="request in payoutRequests.data"
                    :key="request.id"
                    class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
                  >
                    <td class="p-4">
                      <span class="font-semibold text-gray-900 dark:text-white">#{{ request.reference_number || request.id }}</span>
                    </td>
                    <td class="p-4">
                      <div class="flex items-center gap-3">
                        <div class="flex-1 min-w-0">
                          <p class="font-medium text-gray-900 dark:text-white flex items-center gap-2">
                            <Building2 class="h-4 w-4 text-[#F68B1E]" />
                            <span class="truncate">{{ request.vendor?.store_name || 'N/A' }}</span>
                          </p>
                          <p class="text-sm text-gray-500 dark:text-gray-400 flex items-center gap-2 mt-1">
                            <User class="h-3 w-3" />
                            <span class="truncate">{{ request.vendor?.user?.name || '' }}</span>
                          </p>
                        </div>
                        <Button
                          variant="ghost"
                          size="sm"
                          @click="router.visit(`/admin/vendors/${request.vendor?.id}`)"
                          class="h-8 w-8 p-0 hover:bg-[#F68B1E]/10"
                          title="View Vendor Profile"
                        >
                          <ExternalLink class="h-4 w-4 text-[#F68B1E]" />
                        </Button>
                      </div>
                    </td>
                    <td class="p-4">
                      <span class="font-bold text-lg text-gray-900 dark:text-white">{{ formatCurrency(request.amount) }}</span>
                    </td>
                    <td class="p-4">
                      <span class="text-sm text-gray-600 dark:text-gray-400 capitalize">
                        {{ request.payment_method?.replace('_', ' ') || 'N/A' }}
                      </span>
                    </td>
                    <td class="p-4">
                      <Badge :class="[getStatusColor(request.status), 'px-3 py-1 font-medium']">
                        {{ request.status }}
                      </Badge>
                    </td>
                    <td class="p-4">
                      <span class="text-sm text-gray-600 dark:text-gray-400">
                        {{ new Date(request.requested_at || request.created_at).toLocaleDateString('en-US', { 
                          year: 'numeric', 
                          month: 'short', 
                          day: 'numeric' 
                        }) }}
                      </span>
                    </td>
                    <td class="p-4">
                      <div class="flex items-center justify-end gap-2">
                        <Button
                          v-if="request.status === 'pending'"
                          variant="outline"
                          size="sm"
                          @click="handleQuickApprove(request)"
                          class="bg-green-50 hover:bg-green-100 text-green-700 border-green-200 dark:bg-green-900/20 dark:text-green-300 dark:border-green-800"
                        >
                          <CheckCircle class="h-4 w-4 mr-1" />
                          Approve
                        </Button>
                        <Button
                          v-if="request.status === 'pending' || request.status === 'processing'"
                          variant="outline"
                          size="sm"
                          @click="handleQuickReject(request)"
                          class="bg-red-50 hover:bg-red-100 text-red-700 border-red-200 dark:bg-red-900/20 dark:text-red-300 dark:border-red-800"
                        >
                          <XCircle class="h-4 w-4 mr-1" />
                          Reject
                        </Button>
                        <Button
                          variant="outline"
                          size="sm"
                          @click="router.visit(`/admin/payouts/${request.id}`)"
                          class="hover:bg-[#F68B1E]/10 hover:border-[#F68B1E]"
                        >
                          <Eye class="h-4 w-4 mr-1" />
                          View
                        </Button>
                      </div>
                    </td>
                  </tr>
                  <tr v-if="!payoutRequests.data || payoutRequests.data.length === 0">
                    <td colspan="7" class="p-12 text-center">
                      <div class="flex flex-col items-center justify-center">
                        <DollarSign class="h-16 w-16 text-gray-400 mb-4" />
                        <p class="text-gray-500 dark:text-gray-400 text-lg font-medium">No payout requests found</p>
                        <p class="text-gray-400 dark:text-gray-500 text-sm mt-1">There are no payout requests matching your filters</p>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Pagination -->
          <div v-if="payoutRequests.links && payoutRequests.links.length > 3" class="mt-6 flex justify-center">
            <div class="flex gap-2">
              <Button
                v-for="link in payoutRequests.links"
                :key="link.label"
                variant="outline"
                size="sm"
                :disabled="!link.url"
                @click="link.url && router.visit(link.url)"
                v-html="link.label"
                :class="{ 
                  'bg-[#F68B1E] text-white border-[#F68B1E] hover:bg-[#F68B1E]/90': link.active,
                  'hover:bg-gray-100 dark:hover:bg-gray-800': !link.active
                }"
              />
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Quick Approve Modal -->
      <Dialog :open="showApproveModal" @update:open="showApproveModal = $event">
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Approve Payout Request</DialogTitle>
            <DialogDescription>
              Approve payout request #{{ selectedRequest?.reference_number || selectedRequest?.id }} for {{ selectedRequest?.vendor?.store_name || 'vendor' }}
            </DialogDescription>
          </DialogHeader>
          <div class="py-4">
            <div class="mb-4 p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
              <p class="text-sm font-medium text-blue-900 dark:text-blue-200">Amount: {{ formatCurrency(selectedRequest?.amount || 0) }}</p>
              <p class="text-xs text-blue-700 dark:text-blue-300 mt-1">Vendor: {{ selectedRequest?.vendor?.store_name || 'N/A' }}</p>
            </div>
            <Label>Notes (Optional)</Label>
            <Textarea v-model="approveForm.notes" placeholder="Add any notes..." class="mt-2" />
          </div>
          <DialogFooter>
            <Button variant="outline" @click="showApproveModal = false" :disabled="approveForm.processing">Cancel</Button>
            <Button @click="submitApprove" :disabled="approveForm.processing" class="bg-blue-600 hover:bg-blue-700">
              {{ approveForm.processing ? 'Approving...' : 'Approve' }}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <!-- Quick Reject Modal -->
      <Dialog :open="showRejectModal" @update:open="showRejectModal = $event">
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Reject Payout Request</DialogTitle>
            <DialogDescription>
              Reject payout request #{{ selectedRequest?.reference_number || selectedRequest?.id }} for {{ selectedRequest?.vendor?.store_name || 'vendor' }}
            </DialogDescription>
          </DialogHeader>
          <div class="py-4">
            <div class="mb-4 p-3 bg-red-50 dark:bg-red-900/20 rounded-lg">
              <p class="text-sm font-medium text-red-900 dark:text-red-200">Amount: {{ formatCurrency(selectedRequest?.amount || 0) }}</p>
              <p class="text-xs text-red-700 dark:text-red-300 mt-1">Vendor: {{ selectedRequest?.vendor?.store_name || 'N/A' }}</p>
            </div>
            <Label>Rejection Reason *</Label>
            <Textarea 
              v-model="rejectForm.rejection_reason" 
              placeholder="Enter reason for rejection..." 
              required 
              class="mt-2"
              :class="{ 'border-red-500': rejectForm.errors.rejection_reason }"
            />
            <p v-if="rejectForm.errors.rejection_reason" class="text-sm text-red-500 mt-1">
              {{ rejectForm.errors.rejection_reason }}
            </p>
          </div>
          <DialogFooter>
            <Button variant="outline" @click="showRejectModal = false" :disabled="rejectForm.processing">Cancel</Button>
            <Button @click="submitReject" :disabled="rejectForm.processing || !rejectForm.rejection_reason" variant="destructive">
              {{ rejectForm.processing ? 'Rejecting...' : 'Reject' }}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  </AdminDashboardLayout>
</template>

