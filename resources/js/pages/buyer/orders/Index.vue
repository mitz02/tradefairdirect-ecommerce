<script setup>
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"
import DialogDescription from "@/components/ui/dialog-description.vue"
import DialogFooter from "@/components/ui/dialog-footer.vue"
import Label from "@/components/ui/label.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Package, Search, Filter, Eye, MessageSquare, CreditCard, FileDown, Star } from 'lucide-vue-next'
import { ref } from 'vue'
import { toast } from 'vue-sonner'

const props = defineProps({
  orders: {
    type: Object,
    default: () => ({ data: [], links: [], meta: {} })
  },
  filters: {
    type: Object,
    default: () => ({})
  },
  walletBalance: {
    type: Number,
    default: 0
  }
})

const form = useForm({
  status: props.filters.status || ''
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount)
}

const getStatusColor = (status) => {
  const colors = {
    pending: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
    processing: 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
    picked: 'bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-300',
    shipped: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/20 dark:text-indigo-300',
    delivered: 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    completed: 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300',
    cancelled: 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
  }
  return colors[status] || colors.pending
}

const filterOrders = () => {
  form.get('/buyer/orders', {
    preserveState: true,
    preserveScroll: true,
  })
}

// Payment from list
const showPaymentDialog = ref(false)
const selectedOrder = ref(null)
const paymentForm = useForm({ payment_method: 'wallet' })

const openPaymentDialog = (order) => {
  selectedOrder.value = order
  paymentForm.reset()
  paymentForm.payment_method = 'wallet'
  showPaymentDialog.value = true
}

const processPayment = () => {
  const order = selectedOrder.value
  if (!order) return
  if (!paymentForm.payment_method) {
    toast.error('Please select a payment method')
    return
  }

  let paymentMethod = paymentForm.payment_method
  if (paymentMethod === 'card') paymentMethod = 'flutterwave'

  if (paymentMethod === 'wallet' && (props.walletBalance || 0) < (order.total || 0)) {
    toast.error(`Insufficient wallet balance. Your balance: ₦${(props.walletBalance || 0).toLocaleString('en-NG', { minimumFractionDigits: 2 })}. Order total: ₦${(order.total || 0).toLocaleString('en-NG', { minimumFractionDigits: 2 })}`)
    return
  }

  paymentForm.payment_method = paymentMethod
  paymentForm.post(`/buyer/orders/${order.id}/pay`, {
    preserveScroll: true,
    onSuccess: (page) => {
      if (page?.props?.redirectUrl) {
        window.location.href = page.props.redirectUrl
        return
      }
      if (paymentMethod === 'wallet') {
        showPaymentDialog.value = false
        selectedOrder.value = null
        toast.success('Payment processed successfully!')
        router.reload()
      }
    },
    onError: (errors) => {
      const msg = errors.payment ? (Array.isArray(errors.payment) ? errors.payment[0] : errors.payment) : (errors.message || 'Payment failed. Please try again.')
      toast.error(msg)
    }
  })
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6">
      <!-- Header -->
      <div class="mb-6 flex justify-between items-center">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">My Orders</h1>
          <p class="text-gray-600 dark:text-gray-400">View and manage all your orders</p>
        </div>
      </div>

      <!-- Filters -->
      <Card class="mb-6">
        <CardContent class="pt-6">
          <form @submit.prevent="filterOrders" class="flex gap-4 items-end">
            <div class="flex-1">
              <label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2 block">Filter by Status</label>
              <select
                v-model="form.status"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100"
              >
                <option value="">All Orders</option>
                <option value="pending">Pending</option>
                <option value="processing">Processing</option>
                <option value="picked">Picked</option>
                <option value="shipped">Shipped</option>
                <option value="delivered">Delivered</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
              </select>
            </div>
            <Button type="submit" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90">
              <Filter class="h-4 w-4 mr-2" />
              Filter
            </Button>
          </form>
        </CardContent>
      </Card>

      <!-- Orders List -->
      <div v-if="orders.data && orders.data.length > 0" class="space-y-4">
        <Card
          v-for="order in orders.data"
          :key="order.id"
          class="hover:shadow-lg transition-shadow cursor-pointer"
          @click="router.visit(`/buyer/orders/${order.id}`)"
        >
          <CardContent class="pt-6">
            <div class="flex justify-between items-start">
              <div class="flex-1">
                <div class="flex items-center gap-4 mb-4">
                  <div>
                    <p class="font-semibold text-gray-900 dark:text-white">Order #{{ order.order_number }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                      {{ new Date(order.created_at).toLocaleDateString() }}
                    </p>
                  </div>
                  <span
                    :class="[
                      'px-3 py-1 rounded-full text-xs font-medium',
                      getStatusColor(order.status)
                    ]"
                  >
                    {{ order.status.replace('_', ' ').toUpperCase() }}
                  </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Vendor</p>
                    <p class="font-medium text-gray-900 dark:text-white">
                      {{ order.vendor?.store_name || 'N/A' }}
                    </p>
                  </div>
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Items</p>
                    <p class="font-medium text-gray-900 dark:text-white">
                      {{ order.items?.length || 0 }} item(s)
                    </p>
                  </div>
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total</p>
                    <p class="font-bold text-lg text-[#F68B1E]">
                      {{ formatCurrency(order.total) }}
                    </p>
                  </div>
                </div>

                <div class="flex gap-2 flex-wrap">
                  <a
                    v-if="order.payment_status === 'paid'"
                    :href="`/buyer/orders/${order.id}/receipt/download`"
                    class="inline-flex items-center justify-center gap-2 rounded-md border border-input bg-background px-3 py-1.5 text-sm font-medium hover:bg-accent hover:text-accent-foreground h-9"
                    @click.stop
                  >
                    <FileDown class="h-4 w-4 mr-2" />
                    Receipt
                  </a>
                  <Button
                    v-if="order.payment_status !== 'paid' && order.status === 'pending'"
                    size="sm"
                    class="bg-green-600 hover:bg-green-700 text-white"
                    @click.stop="openPaymentDialog(order)"
                  >
                    <CreditCard class="h-4 w-4 mr-2" />
                    Pay Now
                  </Button>
                  <Button
                    v-if="(order.status === 'delivered' || order.status === 'completed')"
                    size="sm"
                    class="bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-white"
                    @click.stop="router.visit(`/buyer/orders/${order.id}`)"
                  >
                    <Star class="h-4 w-4 mr-2" />
                    Rate Vendor & Products
                  </Button>
                  <Button
                    variant="outline"
                    size="sm"
                    @click.stop="router.visit(`/buyer/orders/${order.id}`)"
                  >
                    <Eye class="h-4 w-4 mr-2" />
                    View Details
                  </Button>
                  <Button
                    variant="outline"
                    size="sm"
                    @click.stop="router.visit(`/buyer/messages/order/${order.id}`)"
                  >
                    <MessageSquare class="h-4 w-4 mr-2" />
                    Message
                  </Button>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="orders.links && orders.links.length > 3" class="flex justify-center gap-2 mt-6">
          <Button
            v-for="link in orders.links"
            :key="link.label"
            variant="outline"
            size="sm"
            :disabled="!link.url"
            :class="{ 'bg-[#F68B1E] text-white': link.active }"
            @click="link.url && router.visit(link.url)"
            v-html="link.label"
          />
        </div>
      </div>

      <!-- Payment Dialog -->
      <Dialog :open="showPaymentDialog" @update:open="(v) => { showPaymentDialog = v; if (!v) selectedOrder = null }">
        <DialogContent class="sm:max-w-[500px]">
          <DialogHeader>
            <DialogTitle>Complete Payment</DialogTitle>
            <DialogDescription v-if="selectedOrder">
              Pay for order #{{ selectedOrder.order_number }} - {{ formatCurrency(selectedOrder.total) }}
            </DialogDescription>
          </DialogHeader>
          <div v-if="selectedOrder" class="grid gap-4 py-4">
            <div>
              <Label>Payment Method *</Label>
              <div class="mt-2 space-y-2">
                <label class="flex items-center space-x-2 p-3 border rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800" :class="paymentForm.payment_method === 'wallet' ? 'border-[#F68B1E] bg-orange-50 dark:bg-orange-900/20' : 'border-gray-300'">
                  <input type="radio" v-model="paymentForm.payment_method" value="wallet" class="text-[#F68B1E] focus:ring-[#F68B1E]" />
                  <div class="flex-1">
                    <div class="font-semibold">Wallet</div>
                    <div class="text-sm text-gray-500">Balance: {{ formatCurrency(walletBalance) }}</div>
                    <p v-if="walletBalance < selectedOrder.total" class="text-sm text-red-600 dark:text-red-400 mt-1">Insufficient balance</p>
                  </div>
                </label>
                <label class="flex items-center space-x-2 p-3 border rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800" :class="paymentForm.payment_method === 'card' ? 'border-[#F68B1E] bg-orange-50 dark:bg-orange-900/20' : 'border-gray-300'">
                  <input type="radio" v-model="paymentForm.payment_method" value="card" class="text-[#F68B1E] focus:ring-[#F68B1E]" />
                  <div class="flex-1">
                    <div class="font-semibold">Card / Bank Transfer (Flutterwave)</div>
                    <div class="text-sm text-gray-500">Pay with card or bank transfer</div>
                  </div>
                </label>
                <label class="flex items-center space-x-2 p-3 border rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800" :class="paymentForm.payment_method === 'stripe' ? 'border-[#F68B1E] bg-orange-50 dark:bg-orange-900/20' : 'border-gray-300'">
                  <input type="radio" v-model="paymentForm.payment_method" value="stripe" class="text-[#F68B1E] focus:ring-[#F68B1E]" />
                  <div class="flex-1">
                    <div class="font-semibold">Stripe</div>
                    <div class="text-sm text-gray-500">Pay securely with Stripe</div>
                  </div>
                </label>
              </div>
            </div>
            <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-lg">
              <div class="flex justify-between items-center">
                <span class="text-gray-600 dark:text-gray-400">Order Total</span>
                <span class="text-2xl font-bold text-gray-900 dark:text-white">{{ formatCurrency(selectedOrder.total) }}</span>
              </div>
            </div>
          </div>
          <DialogFooter class="gap-3">
            <Button variant="outline" @click="showPaymentDialog = false" :disabled="paymentForm.processing" class="px-6">
              Cancel
            </Button>
            <Button
              v-if="selectedOrder"
              @click="processPayment"
              :disabled="paymentForm.processing"
              class="bg-gradient-to-r from-[#F68B1E] to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white font-bold px-8 py-2.5"
            >
              <CreditCard class="h-4 w-4 mr-2" />
              {{ paymentForm.processing ? 'Processing...' : `Pay ${formatCurrency(selectedOrder.total)}` }}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <!-- Empty State -->
      <Card v-if="!orders.data?.length">
        <CardContent class="pt-12 pb-12 text-center">
          <Package class="h-16 w-16 mx-auto mb-4 text-gray-400" />
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No Orders Found</h3>
          <p class="text-gray-500 dark:text-gray-400 mb-4">
            {{ form.status ? 'No orders match your filter criteria.' : 'You haven\'t placed any orders yet.' }}
          </p>
          <Button
            v-if="!form.status"
            class="bg-[#F68B1E] hover:bg-[#F68B1E]/90"
            @click="router.visit('/')"
          >
            Start Shopping
          </Button>
          <Button
            v-else
            variant="outline"
            @click="form.status = ''; filterOrders()"
          >
            Clear Filter
          </Button>
        </CardContent>
      </Card>
    </div>
  </BuyerDashboardLayout>
</template>

