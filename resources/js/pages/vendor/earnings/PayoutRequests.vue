<script setup>
import { ref, computed } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import Textarea from "@/components/ui/textarea.vue"
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Badge from "@/components/ui/badge.vue"
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogDescription from "@/components/ui/dialog-description.vue"
import DialogFooter from "@/components/ui/dialog-footer.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"
import { toast } from "sonner"
import { cn } from "@/lib/utils"
import { DollarSign, Clock, Wallet } from 'lucide-vue-next'

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const props = defineProps({
  requests: {
    type: Object,
    default: () => ({ data: [] })
  },
  availableBalance: {
    type: Number,
    default: 0
  },
  availableForPayout: {
    type: Number,
    default: 0
  },
  pendingTotal: {
    type: Number,
    default: 0
  },
  minPayoutAmount: {
    type: Number,
    default: 10
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const payoutForm = useForm({
  amount: '',
  payment_method: '',
  account_details: {
    account_name: '',
    account_number: '',
    bank_name: '',
    routing_number: '',
    email: '', // For PayPal
    notes: '',
  }
})

const isFormOpen = ref(false)

const MIN_PAYOUT_AMOUNT = computed(() => props.minPayoutAmount ?? 10)

const handleRequestPayout = (e) => {
  e?.preventDefault()
  
  // Check if balance is available
  if (props.availableForPayout <= 0) {
    toast.error(`Insufficient balance. Your available balance is ${formatCurrency(props.availableForPayout || 0)}. You need at least ${formatCurrency(MIN_PAYOUT_AMOUNT.value)} to request a payout.`)
    return
  }
  
  if (!payoutForm.amount || parseFloat(payoutForm.amount) <= 0) {
    toast.error("Please enter a valid payout amount.")
    return
  }
  
  const requestedAmount = parseFloat(payoutForm.amount)
  
  // Check minimum payout amount
  if (requestedAmount < MIN_PAYOUT_AMOUNT.value) {
    toast.error(`Minimum payout amount is ${formatCurrency(MIN_PAYOUT_AMOUNT.value)}. Please enter at least ${formatCurrency(MIN_PAYOUT_AMOUNT.value)}.`)
    return
  }
  
  if (!payoutForm.payment_method) {
    toast.error("Please select a payout method.")
    return
  }
  
  // Check if requested amount exceeds available balance
  if (requestedAmount > props.availableForPayout) {
    toast.error(`Insufficient balance. Available: ${formatCurrency(props.availableForPayout)}. You requested: ${formatCurrency(requestedAmount)}.`)
    return
  }
  
  // Validate account details based on payment method
  if (payoutForm.payment_method === 'bank_transfer') {
    if (!payoutForm.account_details.account_name || !payoutForm.account_details.account_number || !payoutForm.account_details.bank_name) {
      toast.error("Please fill in all required bank account details (Account Name, Account Number, and Bank Name).")
      return
    }
  } else if (payoutForm.payment_method === 'paypal') {
    if (!payoutForm.account_details.email) {
      toast.error("Please enter your PayPal email address.")
      return
    }
  }
  
  payoutForm.post('/vendor/earnings/payout-requests', {
    preserveScroll: true,
    onSuccess: () => {
      toast.success("Payout request submitted successfully! It will be reviewed by admin.")
      payoutForm.reset()
      payoutForm.account_details = {
        account_name: '',
        account_number: '',
        bank_name: '',
        routing_number: '',
        email: '',
        notes: '',
      }
      isFormOpen.value = false
    },
    onError: (errors) => {
      if (errors.amount) {
        toast.error(errors.amount)
      } else if (errors.payment_method) {
        toast.error(errors.payment_method)
      } else if (errors.message) {
        toast.error(errors.message)
      } else {
        toast.error("Failed to submit payout request. Please check the form and try again.")
      }
    }
  })
}

const handleRequestPayoutClick = () => {
  // Always allow opening the modal, but show warnings if balance is low
  if (props.availableForPayout <= 0) {
    toast.error(`Insufficient balance. Your available balance is ${formatCurrency(props.availableForPayout || 0)}. You need at least ${formatCurrency(MIN_PAYOUT_AMOUNT.value)} to request a payout.`)
    // Still open the modal so user can see the form and understand requirements
    isFormOpen.value = true
    return
  }
  
  if (props.availableForPayout < MIN_PAYOUT_AMOUNT.value) {
    toast.warning(`Your available balance (${formatCurrency(props.availableForPayout)}) is below the minimum payout amount of ${formatCurrency(MIN_PAYOUT_AMOUNT.value)}.`)
    // Still open the modal
    isFormOpen.value = true
    return
  }
  
  // Open the modal
  isFormOpen.value = true
}

const getStatusBadgeClass = (status) => {
  const statusMap = {
    'pending': 'bg-yellow-100 text-yellow-800',
    'processing': 'bg-blue-100 text-blue-800',
    'completed': 'bg-green-100 text-green-800',
    'rejected': 'bg-red-100 text-red-800',
  }
  return statusMap[status] || 'bg-gray-100 text-gray-800'
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="p-4 lg:p-6 bg-[#FFF8F0] dark:bg-gray-900 min-h-screen">
      <!-- Breadcrumbs -->
      <div class="mb-4 flex items-center justify-between">
        <div class="text-sm text-gray-600 dark:text-gray-400">
          <span class="font-medium text-gray-900 dark:text-white">tradefair-direct.ng</span> > Earnings > Payout Requests
        </div>
      </div>

      <!-- Header -->
      <div class="mb-8 flex justify-between items-center">
        <div>
          <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-2">Payout Requests</h1>
          <p class="text-gray-600 dark:text-gray-400">Request and manage your payouts</p>
        </div>
        <Button 
          @click="handleRequestPayoutClick" 
          class="bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-white shadow-md"
          :disabled="payoutForm.processing"
        >
          Request New Payout
        </Button>
      </div>

      <!-- Balance Info Cards - Hexagon Pattern Design -->
      <div class="grid gap-6 md:grid-cols-3 mb-8">
        <!-- Available Balance -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-orange-50 via-orange-100 to-transparent dark:from-orange-900/10 dark:via-orange-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <polygon points="100,10 150,50 150,100 100,140 50,100 50,50" fill="currentColor" class="text-orange-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Available Balance</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-orange-400 to-orange-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <Wallet class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
              {{ formatCurrency(props.availableBalance || 0) }}
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Total wallet balance</p>
            <!-- Hexagon pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="flex-1 h-2 rounded-full"
                   :class="i <= (props.availableBalance / 10000) ? 'bg-orange-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Available for Payout -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-green-50 via-emerald-100 to-transparent dark:from-green-900/10 dark:via-emerald-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <polygon points="100,10 150,50 150,100 100,140 50,100 50,50" fill="currentColor" class="text-green-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Available for Payout</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-green-400 to-emerald-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <DollarSign class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
              {{ formatCurrency(props.availableForPayout || 0) }}
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Ready to withdraw</p>
            <!-- Hexagon pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="flex-1 h-2 rounded-full"
                   :class="i <= (props.availableForPayout / 10000) ? 'bg-green-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Pending Requests -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-yellow-50 via-amber-100 to-transparent dark:from-yellow-900/10 dark:via-amber-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <polygon points="100,10 150,50 150,100 100,140 50,100 50,50" fill="currentColor" class="text-yellow-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Pending Requests</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-yellow-400 to-amber-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <Clock class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
              {{ formatCurrency(props.pendingTotal || 0) }}
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Awaiting approval</p>
            <!-- Hexagon pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="flex-1 h-2 rounded-full"
                   :class="i <= (props.pendingTotal / 10000) ? 'bg-yellow-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

    <!-- Payout Requests Table -->
    <Card class="border-0 shadow-lg">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-white text-xl">Your Payout Requests</CardTitle>
        <CardDescription>View and track your payout requests.</CardDescription>
      </CardHeader>
      <CardContent>
        <div class="rounded-lg border shadow-sm overflow-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Reference</TableHead>
                <TableHead>Amount</TableHead>
                <TableHead>Method</TableHead>
                <TableHead>Requested</TableHead>
                <TableHead>Status</TableHead>
                <TableHead>Processed</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              <template v-if="requests.data && requests.data.length > 0">
                <TableRow v-for="request in requests.data" :key="request.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
                  <TableCell class="font-medium">#{{ request.reference_number || request.id }}</TableCell>
                  <TableCell class="font-semibold">{{ formatCurrency(request.amount || 0) }}</TableCell>
                  <TableCell>{{ request.payment_method?.replace('_', ' ') || 'N/A' }}</TableCell>
                  <TableCell>{{ new Date(request.requested_at || request.created_at).toLocaleDateString() }}</TableCell>
                  <TableCell>
                    <Badge :class="cn('text-xs', getStatusBadgeClass(request.status))">
                      {{ request.status }}
                    </Badge>
                  </TableCell>
                  <TableCell>
                    {{ request.processed_at ? new Date(request.processed_at).toLocaleDateString() : 'N/A' }}
                  </TableCell>
                </TableRow>
              </template>
              <template v-else>
                <TableRow>
                  <TableCell colspan="6" class="text-center py-8 text-gray-500">
                    No payout requests found.
                  </TableCell>
                </TableRow>
              </template>
            </TableBody>
          </Table>
        </div>
        
        <!-- Pagination -->
        <div v-if="requests.links && requests.links.length > 3" class="mt-4 flex justify-center">
          <div class="flex gap-2">
            <Button
              v-for="link in requests.links"
              :key="link.label"
              variant="outline"
              size="sm"
              :disabled="!link.url"
              @click="link.url && router.visit(link.url)"
              v-html="link.label"
              :class="{ 'bg-[#F68B1E] text-white border-[#F68B1E]': link.active }"
            />
          </div>
        </div>
      </CardContent>
    </Card>

    <!-- Payout Request Form Modal -->
    <Dialog :open="isFormOpen" @update:open="(value) => { isFormOpen = value; if (!value) payoutForm.reset(); }">
      <DialogContent class="sm:max-w-[600px] max-h-[90vh] overflow-y-auto">
        <DialogHeader>
          <DialogTitle class="text-gray-900 dark:text-gray-50">Submit Payout Request</DialogTitle>
          <DialogDescription>
            Enter the amount you wish to withdraw and select your preferred payment method.
          </DialogDescription>
        </DialogHeader>
        <div class="grid gap-6 py-4">
          <div class="grid gap-2">
            <Label for="payout-amount">Amount ($)</Label>
            <Input
              id="payout-amount"
              type="number"
              v-model="payoutForm.amount"
              placeholder="e.g., 100.00"
              :min="MIN_PAYOUT_AMOUNT.value"
              step="0.01"
              :max="availableForPayout"
              :class="{ 'border-red-500': payoutForm.errors.amount }"
            />
            <p v-if="payoutForm.errors.amount" class="text-sm text-red-500">{{ payoutForm.errors.amount }}</p>
            <div class="space-y-1">
              <p class="text-xs text-gray-500 dark:text-gray-400">Available: {{ formatCurrency(availableForPayout || 0) }}</p>
              <p class="text-xs text-orange-600 dark:text-orange-400 font-medium">Minimum payout: {{ formatCurrency(MIN_PAYOUT_AMOUNT.value) }}</p>
            </div>
          </div>
          <div class="grid gap-2">
            <Label for="payout-method">Payout Method</Label>
            <select
              id="payout-method"
              v-model="payoutForm.payment_method"
              :class="[
                'w-full px-3 py-2 border rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500',
                payoutForm.errors.payment_method ? 'border-red-500' : 'border-gray-300 dark:border-gray-600'
              ]"
            >
              <option value="" disabled>Select a payment method</option>
              <option value="bank_transfer">Bank Transfer</option>
              <option value="paypal">PayPal</option>
              <option value="stripe">Stripe</option>
              <option value="other">Other</option>
            </select>
            <p v-if="payoutForm.errors.payment_method" class="text-sm text-red-500">{{ payoutForm.errors.payment_method }}</p>
          </div>
          
          <!-- Account Details -->
          <div v-if="payoutForm.payment_method" class="grid gap-4 border-t pt-4">
            <h3 class="font-semibold text-gray-900 dark:text-gray-50">Account Details</h3>
            <div v-if="payoutForm.payment_method === 'bank_transfer'" class="grid gap-4">
              <div class="grid gap-2">
                <Label>Account Name</Label>
                <Input v-model="payoutForm.account_details.account_name" placeholder="John Doe" />
              </div>
              <div class="grid gap-2">
                <Label>Account Number</Label>
                <Input v-model="payoutForm.account_details.account_number" placeholder="123456789" />
              </div>
              <div class="grid gap-2">
                <Label>Bank Name</Label>
                <Input v-model="payoutForm.account_details.bank_name" placeholder="Bank Name" />
              </div>
              <div class="grid gap-2">
                <Label>Routing Number</Label>
                <Input v-model="payoutForm.account_details.routing_number" placeholder="123456789" />
              </div>
            </div>
            <div v-else-if="payoutForm.payment_method === 'paypal'" class="grid gap-2">
              <Label>PayPal Email</Label>
              <Input v-model="payoutForm.account_details.email" type="email" placeholder="email@example.com" />
            </div>
            <div class="grid gap-2">
              <Label>Additional Notes (Optional)</Label>
              <Textarea v-model="payoutForm.account_details.notes" placeholder="Any additional information..." />
            </div>
          </div>
        </div>
        <DialogFooter>
          <Button variant="outline" @click="isFormOpen = false" :disabled="payoutForm.processing">Cancel</Button>
          <Button
            type="button"
            @click="handleRequestPayout"
            class="bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-black shadow-md"
            :disabled="payoutForm.processing"
          >
            {{ payoutForm.processing ? 'Submitting...' : 'Submit Payout Request' }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
    </div>
  </VendorDashboardLayout>
</template>


