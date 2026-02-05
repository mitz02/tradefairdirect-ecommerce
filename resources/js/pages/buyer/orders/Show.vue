<script setup>
import { ref, computed } from 'vue'
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"
import DialogDescription from "@/components/ui/dialog-description.vue"
import DialogFooter from "@/components/ui/dialog-footer.vue"
import Label from "@/components/ui/label.vue"
import Textarea from "@/components/ui/textarea.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Package, Truck, CheckCircle, MessageSquare, MapPin, CreditCard, Clock, Star, FileDown, AlertCircle, RotateCcw } from 'lucide-vue-next'
import { toast } from 'sonner'

const props = defineProps({
  order: {
    type: Object,
    required: true
  },
  walletBalance: {
    type: Number,
    default: 0
  }
})

const form = useForm({})

// Payment state
const showPaymentDialog = ref(false)
const paymentForm = useForm({
  payment_method: 'wallet'
})

// Return request state
const showReturnRequestDialog = ref(false)
const returnRequestForm = useForm({
  reason: '',
  amount: 0
})

// Dispute state
const showDisputeDialog = ref(false)
const disputeForm = useForm({
  order_id: null,
  type: 'other',
  subject: '',
  description: '',
  evidence: []
})

// Rating state
const showProductRatingDialog = ref(false)
const showVendorRatingDialog = ref(false)
const selectedProductItem = ref(null)

const productRatingForm = useForm({
  product_id: null,
  order_id: null,
  rating: 0,
  title: '',
  comment: '',
  images: []
})

const vendorRatingForm = useForm({
  order_id: null,
  vendor_id: null,
  rating_type: 'vendor',
  rating: 0,
  review: '',
  media: []
})

const openProductRating = (item) => {
  selectedProductItem.value = item
  productRatingForm.product_id = item.product_id
  productRatingForm.order_id = props.order.id
  productRatingForm.rating = item.existing_review?.rating || 0
  productRatingForm.title = item.existing_review?.title || ''
  productRatingForm.comment = item.existing_review?.comment || ''
  showProductRatingDialog.value = true
}

const openVendorRating = () => {
  vendorRatingForm.order_id = props.order.id
  vendorRatingForm.vendor_id = props.order.vendor_id
  vendorRatingForm.rating = props.order.existing_ratings?.vendor?.rating || 0
  vendorRatingForm.review = props.order.existing_ratings?.vendor?.review || ''
  showVendorRatingDialog.value = true
}

const submitProductRating = () => {
  if (productRatingForm.rating === 0) {
    toast.error('Please select a rating')
    return
  }
  
  const existingReview = selectedProductItem.value?.existing_review
  const isUpdate = existingReview?.id
  
  if (isUpdate) {
    productRatingForm.put(`/buyer/product-reviews/${existingReview.id}`, {
      preserveScroll: true,
      onSuccess: () => {
        toast.success('Product review updated successfully!')
        showProductRatingDialog.value = false
        router.reload({ only: ['order'] })
      },
      onError: () => {
        toast.error('Failed to update review')
      }
    })
  } else {
    productRatingForm.post('/buyer/product-reviews', {
      preserveScroll: true,
      onSuccess: () => {
        toast.success('Product review submitted successfully!')
        showProductRatingDialog.value = false
        router.reload({ only: ['order'] })
      },
      onError: () => {
        toast.error('Failed to submit review')
      }
    })
  }
}

const submitVendorRating = () => {
  if (vendorRatingForm.rating === 0) {
    toast.error('Please select a rating')
    return
  }
  
  const isUpdate = props.order.existing_ratings?.vendor?.id
  
  if (isUpdate) {
    vendorRatingForm.put(`/buyer/ratings/${props.order.existing_ratings.vendor.id}`, {
      preserveScroll: true,
      onSuccess: () => {
        toast.success('Vendor rating updated successfully!')
        showVendorRatingDialog.value = false
        router.reload({ only: ['order'] })
      },
      onError: () => {
        toast.error('Failed to update rating')
      }
    })
  } else {
    vendorRatingForm.post('/buyer/ratings', {
      preserveScroll: true,
      onSuccess: () => {
        toast.success('Vendor rating submitted successfully!')
        showVendorRatingDialog.value = false
        router.reload({ only: ['order'] })
      },
      onError: () => {
        toast.error('Failed to submit rating')
      }
    })
  }
}

const setRating = (form, value) => {
  form.rating = value
}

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

const confirmDelivery = () => {
  if (confirm('Confirm that you have received this order?')) {
    form.post(`/buyer/orders/${props.order.id}/confirm-delivery`, {
      preserveScroll: true,
      onSuccess: () => {
        // Success handled by redirect
      }
    })
  }
}

const statusSteps = [
  { key: 'pending', label: 'Pending', icon: Clock },
  { key: 'processing', label: 'Processing', icon: Package },
  { key: 'picked', label: 'Picked', icon: Package },
  { key: 'shipped', label: 'Shipped', icon: Truck },
  { key: 'delivered', label: 'Delivered', icon: CheckCircle },
  { key: 'completed', label: 'Completed', icon: CheckCircle },
]

const getCurrentStepIndex = () => {
  return statusSteps.findIndex(step => step.key === props.order.status)
}

const openDisputeDialog = () => {
  disputeForm.order_id = props.order.id
  disputeForm.type = 'other'
  disputeForm.subject = ''
  disputeForm.description = ''
  disputeForm.evidence = []
  showDisputeDialog.value = true
}

const submitDispute = () => {
  if (!disputeForm.subject?.trim()) {
    toast.error('Please enter a subject')
    return
  }
  if (!disputeForm.description?.trim()) {
    toast.error('Please describe the issue')
    return
  }
  disputeForm.post('/buyer/support/disputes', {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Dispute submitted successfully')
      showDisputeDialog.value = false
      router.reload({ only: ['order'] })
    },
    onError: (errors) => {
      const msg = Object.values(errors).flat().join(', ')
      toast.error(msg || 'Failed to submit dispute')
    }
  })
}

const openReturnRequestDialog = () => {
  returnRequestForm.reason = ''
  returnRequestForm.amount = props.order.total || 0
  showReturnRequestDialog.value = true
}

const submitReturnRequest = () => {
  if (!returnRequestForm.reason?.trim()) {
    toast.error('Please provide a reason for the return')
    return
  }
  if (!returnRequestForm.amount || returnRequestForm.amount <= 0) {
    toast.error('Please enter a valid refund amount')
    return
  }
  if (returnRequestForm.amount > (props.order.total || 0)) {
    toast.error('Refund amount cannot exceed order total')
    return
  }
  returnRequestForm.post(`/buyer/orders/${props.order.id}/return-request`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Return request submitted successfully')
      showReturnRequestDialog.value = false
      router.reload({ only: ['order'] })
    },
    onError: (errors) => {
      const msg = Object.values(errors).flat().join(', ')
      toast.error(msg || 'Failed to submit return request')
    }
  })
}

const hasOpenDispute = computed(() => 
  props.order.disputes?.some(d => ['open', 'under_review'].includes(d.status))
)
const hasPendingReturn = computed(() => 
  props.order.return_requests?.some(r => ['pending', 'approved'].includes(r.status))
)

const openPaymentDialog = () => {
  showPaymentDialog.value = true
  paymentForm.payment_method = 'wallet'
}

const processPayment = () => {
  if (!paymentForm.payment_method) {
    toast.error('Please select a payment method')
    return
  }

  let paymentMethod = paymentForm.payment_method
  if (paymentMethod === 'card') paymentMethod = 'flutterwave'

  if (paymentMethod === 'wallet' && (props.walletBalance || 0) < (props.order.total || 0)) {
    toast.error(`Insufficient wallet balance. Your balance: ₦${(props.walletBalance || 0).toLocaleString('en-NG', { minimumFractionDigits: 2 })}. Order total: ₦${(props.order.total || 0).toLocaleString('en-NG', { minimumFractionDigits: 2 })}`)
    return
  }

  paymentForm.payment_method = paymentMethod

  paymentForm.post(`/buyer/orders/${props.order.id}/pay`, {
    preserveScroll: true,
    onSuccess: (page) => {
      // Check if this is a redirect to external payment (Stripe or Flutterwave)
      // If the response contains a redirect URL or payment URL, redirect externally
      if (page?.props?.redirectUrl) {
        window.location.href = page.props.redirectUrl
        return
      }
      
      // For wallet payments, show success and reload
      if (paymentMethod === 'wallet') {
        showPaymentDialog.value = false
        toast.success('Payment processed successfully!')
        router.reload({ only: ['order'] })
      }
    },
    onError: (errors) => {
      const errorMessage = errors.payment
        ? (Array.isArray(errors.payment) ? errors.payment[0] : errors.payment)
        : (errors.message || 'Payment failed. Please try again.')
      toast.error(errorMessage)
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
          <Button variant="outline" @click="router.visit('/buyer/orders')" class="mb-4">
            ← Back to Orders
          </Button>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Order Details</h1>
          <p class="text-gray-600 dark:text-gray-400">Order #{{ order.order_number }}</p>
        </div>
        <div class="flex gap-2">
          <Button
            v-if="order.payment_status !== 'paid'"
            class="bg-green-600 hover:bg-green-700 text-white"
            @click="openPaymentDialog"
          >
            <CreditCard class="h-4 w-4 mr-2" />
            Pay Now
          </Button>
          <Button
            v-if="order.payment_status === 'paid'"
            variant="outline"
            @click="router.visit(`/buyer/messages/order/${order.id}`)"
          >
            <MessageSquare class="h-4 w-4 mr-2" />
            Message Vendor
          </Button>
          <a
            v-if="order.payment_status === 'paid'"
            :href="`/buyer/orders/${order.id}/receipt/download`"
            class="inline-flex items-center justify-center gap-2 rounded-md border border-input bg-background px-4 py-2 text-sm font-medium hover:bg-accent hover:text-accent-foreground"
          >
            <FileDown class="h-4 w-4 mr-2" />
            Download Receipt
          </a>
          <Button
            v-if="order.status === 'delivered'"
            class="bg-[#F68B1E] hover:bg-[#F68B1E]/90"
            @click="confirmDelivery"
            :disabled="form.processing"
          >
            <CheckCircle class="h-4 w-4 mr-2" />
            Confirm Delivery
          </Button>
          <Button
            v-if="(order.status === 'delivered' || order.status === 'completed') && !hasOpenDispute"
            variant="outline"
            @click="openDisputeDialog"
            class="border-orange-500 text-orange-600 hover:bg-orange-50"
          >
            <AlertCircle class="h-4 w-4 mr-2" />
            Open Dispute
          </Button>
          <Button
            v-if="(order.status === 'delivered' || order.status === 'completed') && order.payment_status === 'paid' && !hasPendingReturn"
            variant="outline"
            @click="openReturnRequestDialog"
          >
            <RotateCcw class="h-4 w-4 mr-2" />
            Request Refund
          </Button>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Order Status Timeline -->
          <Card>
            <CardHeader>
              <CardTitle>Order Status</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="relative">
                <div class="flex justify-between items-center">
                  <div
                    v-for="(step, index) in statusSteps"
                    :key="step.key"
                    class="flex-1 flex flex-col items-center"
                  >
                    <div
                      :class="[
                        'w-12 h-12 rounded-full flex items-center justify-center mb-2',
                        index <= getCurrentStepIndex()
                          ? 'bg-[#F68B1E] text-white'
                          : 'bg-gray-200 dark:bg-gray-700 text-gray-500'
                      ]"
                    >
                      <component :is="step.icon" class="h-6 w-6" />
                    </div>
                    <p
                      :class="[
                        'text-xs text-center',
                        index <= getCurrentStepIndex()
                          ? 'text-[#F68B1E] font-semibold'
                          : 'text-gray-500'
                      ]"
                    >
                      {{ step.label }}
                    </p>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Order Items -->
          <Card>
            <CardHeader>
              <CardTitle>Order Items</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-4">
                <div
                  v-for="item in order.items"
                  :key="item.id"
                  class="flex gap-4 p-4 border rounded-lg"
                >
                  <img
                    :src="item.product?.images?.[0] || item.variation?.image || '/placeholder-product.jpg'"
                    :alt="item.product_name"
                    class="w-20 h-20 object-cover rounded"
                  />
                  <div class="flex-1">
                    <h4 class="font-semibold text-gray-900 dark:text-white">{{ item.product_name }}</h4>
                    <p class="text-sm text-gray-500 dark:text-gray-400">SKU: {{ item.product_sku }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Quantity: {{ item.quantity }}</p>
                    <p class="font-semibold text-[#F68B1E] mt-2">{{ formatCurrency(item.total_price) }}</p>
                    <!-- Rating Button for Delivered/Completed Orders -->
                    <div v-if="order.status === 'delivered' || order.status === 'completed'" class="mt-3">
                      <Button
                        v-if="!item.existing_review"
                        variant="outline"
                        size="sm"
                        @click="openProductRating(item)"
                        class="text-sm"
                      >
                        <Star class="h-4 w-4 mr-1" />
                        Rate Product
                      </Button>
                      <div v-else class="flex items-center gap-2">
                        <div class="flex items-center">
                          <Star
                            v-for="i in 5"
                            :key="i"
                            :class="[
                              'h-4 w-4',
                              i <= item.existing_review.rating
                                ? 'text-yellow-400 fill-yellow-400'
                                : 'text-gray-300'
                            ]"
                          />
                        </div>
                        <Button
                          variant="ghost"
                          size="sm"
                          @click="openProductRating(item)"
                          class="text-xs"
                        >
                          Edit Review
                        </Button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Rating Section for Delivered/Completed Orders -->
          <template v-if="order.status === 'delivered' || order.status === 'completed'">
            <!-- Vendor Rating -->
            <Card>
              <CardHeader>
                <CardTitle>Rate Your Experience</CardTitle>
              </CardHeader>
              <CardContent class="space-y-4">
                <div class="flex items-center justify-between p-4 border rounded-lg">
                  <div>
                    <h4 class="font-semibold text-gray-900 dark:text-white">Vendor: {{ order.vendor?.store_name }}</h4>
                    <div v-if="order.existing_ratings?.vendor" class="flex items-center gap-2 mt-2">
                      <div class="flex items-center">
                        <Star
                          v-for="i in 5"
                          :key="i"
                          :class="[
                            'h-4 w-4',
                            i <= order.existing_ratings.vendor.rating
                              ? 'text-yellow-400 fill-yellow-400'
                              : 'text-gray-300'
                          ]"
                        />
                      </div>
                      <span class="text-sm text-gray-600 dark:text-gray-400">
                        {{ order.existing_ratings.vendor.review || 'Rated' }}
                      </span>
                    </div>
                  </div>
                  <Button
                    variant="outline"
                    @click="openVendorRating"
                  >
                    <Star class="h-4 w-4 mr-2" />
                    {{ order.existing_ratings?.vendor ? 'Update Rating' : 'Rate Vendor' }}
                  </Button>
                </div>

              </CardContent>
            </Card>
          </template>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
          <!-- Order Summary -->
          <Card>
            <CardHeader>
              <CardTitle>Order Summary</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div class="flex justify-between">
                <span class="text-gray-600 dark:text-gray-400">Subtotal</span>
                <span class="font-semibold">{{ formatCurrency(order.subtotal) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600 dark:text-gray-400">Tax</span>
                <span class="font-semibold">{{ formatCurrency(order.tax) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600 dark:text-gray-400">Shipping</span>
                <span class="font-semibold">{{ formatCurrency(order.shipping_cost) }}</span>
              </div>
              <div v-if="order.discount > 0" class="flex justify-between text-green-600">
                <span>Discount</span>
                <span>-{{ formatCurrency(order.discount) }}</span>
              </div>
              <div class="border-t pt-4 flex justify-between">
                <span class="font-bold text-lg">Total</span>
                <span class="font-bold text-lg text-[#F68B1E]">{{ formatCurrency(order.total) }}</span>
              </div>
            </CardContent>
          </Card>

          <!-- Shipping Address -->
          <Card>
            <CardHeader>
              <CardTitle class="flex items-center gap-2">
                <MapPin class="h-5 w-5" />
                Shipping Address
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div v-if="order.shipping_address" class="text-sm text-gray-600 dark:text-gray-400">
                <p class="font-semibold text-gray-900 dark:text-white mb-2">
                  {{ order.shipping_address.first_name }} {{ order.shipping_address.last_name }}
                </p>
                <p>{{ order.shipping_address.address_line_1 }}</p>
                <p v-if="order.shipping_address.address_line_2">{{ order.shipping_address.address_line_2 }}</p>
                <p>{{ order.shipping_address.city }}, {{ order.shipping_address.state }}{{ order.shipping_address.postal_code ? ' ' + order.shipping_address.postal_code : '' }}</p>
                <p>{{ order.shipping_address.country }}</p>
                <p class="mt-2">{{ order.shipping_address.phone }}</p>
              </div>
            </CardContent>
          </Card>

          <!-- Payment Info -->
          <Card>
            <CardHeader>
              <CardTitle class="flex items-center gap-2">
                <CreditCard class="h-5 w-5" />
                Payment Information
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                  <span class="text-gray-600 dark:text-gray-400">Payment Status</span>
                  <span
                    :class="[
                      'px-2 py-1 rounded text-xs font-medium',
                      order.payment_status === 'paid' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'
                    ]"
                  >
                    {{ order.payment_status.toUpperCase() }}
                  </span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600 dark:text-gray-400">Payment Method</span>
                  <span class="font-semibold">{{ order.payment_method || 'N/A' }}</span>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Vendor Info -->
          <Card>
            <CardHeader>
              <CardTitle>Vendor Information</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="text-sm">
                <p class="font-semibold text-gray-900 dark:text-white mb-2">
                  {{ order.vendor?.store_name || 'N/A' }}
                </p>
                <p class="text-gray-600 dark:text-gray-400">{{ order.vendor?.user?.email || 'N/A' }}</p>
              </div>
            </CardContent>
          </Card>

        </div>
      </div>
    </div>

    <!-- Product Rating Dialog -->
    <Dialog :open="showProductRatingDialog" @update:open="showProductRatingDialog = $event">
      <DialogContent class="sm:max-w-[600px]">
        <DialogHeader>
          <DialogTitle>Rate Product</DialogTitle>
          <DialogDescription>
            Rate and review: {{ selectedProductItem?.product_name }}
          </DialogDescription>
        </DialogHeader>
        <div class="grid gap-4 py-4">
          <div>
            <Label>Rating *</Label>
            <div class="flex gap-2 mt-2">
              <button
                v-for="i in 5"
                :key="i"
                @click="setRating(productRatingForm, i)"
                type="button"
                class="focus:outline-none"
              >
                <Star
                  :class="[
                    'h-8 w-8 transition-colors',
                    i <= productRatingForm.rating
                      ? 'text-yellow-400 fill-yellow-400'
                      : 'text-gray-300 hover:text-yellow-300'
                  ]"
                />
              </button>
            </div>
          </div>
          <div>
            <Label for="title">Review Title (Optional)</Label>
            <input
              id="title"
              v-model="productRatingForm.title"
              type="text"
              class="mt-1 w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
              placeholder="Give your review a title"
            />
          </div>
          <div>
            <Label for="comment">Review Comment (Optional)</Label>
            <Textarea
              id="comment"
              v-model="productRatingForm.comment"
              placeholder="Share your experience with this product..."
              class="mt-1"
              rows="4"
            />
          </div>
        </div>
        <DialogFooter>
          <Button variant="outline" @click="showProductRatingDialog = false">Cancel</Button>
          <Button @click="submitProductRating" :disabled="productRatingForm.processing" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90">
            {{ productRatingForm.processing ? 'Submitting...' : 'Submit Review' }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Vendor Rating Dialog -->
    <Dialog :open="showVendorRatingDialog" @update:open="showVendorRatingDialog = $event">
      <DialogContent class="sm:max-w-[600px]">
        <DialogHeader>
          <DialogTitle>Rate Vendor</DialogTitle>
          <DialogDescription>
            Rate and review: {{ order.vendor?.store_name }}
          </DialogDescription>
        </DialogHeader>
        <div class="grid gap-4 py-4">
          <div>
            <Label>Rating *</Label>
            <div class="flex gap-2 mt-2">
              <button
                v-for="i in 5"
                :key="i"
                @click="setRating(vendorRatingForm, i)"
                type="button"
                class="focus:outline-none"
              >
                <Star
                  :class="[
                    'h-8 w-8 transition-colors',
                    i <= vendorRatingForm.rating
                      ? 'text-yellow-400 fill-yellow-400'
                      : 'text-gray-300 hover:text-yellow-300'
                  ]"
                />
              </button>
            </div>
          </div>
          <div>
            <Label for="vendor-review">Review (Optional)</Label>
            <Textarea
              id="vendor-review"
              v-model="vendorRatingForm.review"
              placeholder="Share your experience with this vendor..."
              class="mt-1"
              rows="4"
            />
          </div>
        </div>
        <DialogFooter>
          <Button variant="outline" @click="showVendorRatingDialog = false">Cancel</Button>
          <Button @click="submitVendorRating" :disabled="vendorRatingForm.processing" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90">
            {{ vendorRatingForm.processing ? 'Submitting...' : 'Submit Rating' }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Return Request Dialog -->
    <Dialog :open="showReturnRequestDialog" @update:open="showReturnRequestDialog = $event">
      <DialogContent class="sm:max-w-[500px]">
        <DialogHeader>
          <DialogTitle>Request Refund</DialogTitle>
          <DialogDescription>
            Submit a return/refund request for order #{{ order.order_number }}
          </DialogDescription>
        </DialogHeader>
        <div class="grid gap-4 py-4">
          <div>
            <Label>Reason for return *</Label>
            <Textarea
              v-model="returnRequestForm.reason"
              rows="4"
              class="mt-1"
              placeholder="Explain why you're requesting a refund..."
              required
            />
          </div>
          <div>
            <Label>Refund amount (₦) *</Label>
            <input
              v-model.number="returnRequestForm.amount"
              type="number"
              step="0.01"
              min="0"
              :max="order.total"
              class="mt-1 w-full px-3 py-2 border rounded-md"
              placeholder="0.00"
            />
            <p class="text-sm text-gray-500 mt-1">Order total: {{ formatCurrency(order.total) }}</p>
          </div>
        </div>
        <DialogFooter>
          <Button variant="outline" @click="showReturnRequestDialog = false">Cancel</Button>
          <Button @click="submitReturnRequest" :disabled="returnRequestForm.processing" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90">
            {{ returnRequestForm.processing ? 'Submitting...' : 'Submit Request' }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Dispute Dialog -->
    <Dialog :open="showDisputeDialog" @update:open="showDisputeDialog = $event">
      <DialogContent class="sm:max-w-[600px]">
        <DialogHeader>
          <DialogTitle>Open Dispute</DialogTitle>
          <DialogDescription>
            Report an issue with order #{{ order.order_number }}
          </DialogDescription>
        </DialogHeader>
        <form @submit.prevent="submitDispute" class="grid gap-4 py-4">
          <div>
            <Label>Dispute Type *</Label>
            <select
              v-model="disputeForm.type"
              class="mt-1 w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
            >
              <option value="damaged">Damaged Item</option>
              <option value="missing">Missing Item</option>
              <option value="wrong_item">Wrong Item</option>
              <option value="quality_issue">Quality Issue</option>
              <option value="other">Other</option>
            </select>
          </div>
          <div>
            <Label>Subject *</Label>
            <input
              v-model="disputeForm.subject"
              type="text"
              class="mt-1 w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md"
              placeholder="Brief summary of the issue"
              required
            />
          </div>
          <div>
            <Label>Description *</Label>
            <Textarea
              v-model="disputeForm.description"
              rows="4"
              class="mt-1"
              placeholder="Describe the issue in detail..."
              required
            />
          </div>
          <DialogFooter>
            <Button type="button" variant="outline" @click="showDisputeDialog = false">Cancel</Button>
            <Button type="submit" :disabled="disputeForm.processing" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90">
              {{ disputeForm.processing ? 'Submitting...' : 'Submit Dispute' }}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>

    <!-- Payment Dialog -->
    <Dialog :open="showPaymentDialog" @update:open="showPaymentDialog = $event">
      <DialogContent class="sm:max-w-[500px]">
        <DialogHeader>
          <DialogTitle>Complete Payment</DialogTitle>
          <DialogDescription>
            Pay for order #{{ order.order_number }} - {{ formatCurrency(order.total) }}
          </DialogDescription>
        </DialogHeader>
        <div class="grid gap-4 py-4">
          <div>
            <Label>Payment Method *</Label>
            <div class="mt-2 space-y-2">
              <label class="flex items-center space-x-2 p-3 border rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800" :class="paymentForm.payment_method === 'wallet' ? 'border-[#F68B1E] bg-orange-50 dark:bg-orange-900/20' : 'border-gray-300'">
                <input type="radio" v-model="paymentForm.payment_method" value="wallet" class="text-[#F68B1E] focus:ring-[#F68B1E]" />
                <div class="flex-1">
                  <div class="font-semibold">Wallet</div>
                  <div class="text-sm text-gray-500">Balance: {{ formatCurrency(walletBalance) }}</div>
                  <p v-if="walletBalance < order.total" class="text-sm text-red-600 dark:text-red-400 mt-1">Insufficient balance</p>
                </div>
              </label>
              <label class="flex items-center space-x-2 p-3 border rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800" :class="paymentForm.payment_method === 'card' ? 'border-[#F68B1E] bg-orange-50 dark:bg-orange-900/20' : 'border-gray-300'">
                <input type="radio" v-model="paymentForm.payment_method" value="card" class="text-[#F68B1E] focus:ring-[#F68B1E]" />
                <div class="flex-1">
                  <div class="font-semibold">Card / Bank Transfer (Flutterwave)</div>
                  <div class="text-sm text-gray-500">Pay with card or bank transfer via Flutterwave</div>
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
            <div class="flex justify-between items-center mb-2">
              <span class="text-gray-600 dark:text-gray-400">Order Total</span>
              <span class="text-2xl font-bold text-gray-900 dark:text-white">{{ formatCurrency(order.total) }}</span>
            </div>
            <div v-if="paymentForm.payment_method === 'wallet'" class="text-sm text-gray-500">
              Your wallet balance will be checked before payment
            </div>
          </div>
        </div>
        <DialogFooter class="gap-3">
          <Button variant="outline" @click="showPaymentDialog = false" :disabled="paymentForm.processing" class="px-6">
            Cancel
          </Button>
          <Button 
            @click="processPayment" 
            :disabled="paymentForm.processing" 
            class="bg-gradient-to-r from-[#F68B1E] to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white font-bold px-8 py-2.5 shadow-lg hover:shadow-xl transition-all duration-200 transform hover:scale-105 active:scale-95"
          >
            <CreditCard class="h-4 w-4 mr-2" />
            {{ paymentForm.processing ? 'Processing Payment...' : `Pay ${formatCurrency(order.total)}` }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </BuyerDashboardLayout>
</template>

