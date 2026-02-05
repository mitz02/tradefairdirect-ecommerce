<template>
  <VendorDashboardLayout>
    <div class="container mx-auto p-6">
      <!-- Header -->
      <div class="flex justify-between items-center mb-8">
        <div>
          <Button variant="outline" @click="router.visit('/vendor/orders')" class="mb-4">
            <ArrowLeft class="mr-2 h-4" />
            Back to Orders
          </Button>
          <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Order #{{ order.order_number }}</h1>
          <p class="text-gray-600 dark:text-gray-400 mt-1">Order Details</p>
        </div>
        <div class="flex gap-2 items-center flex-wrap">
          <a
            v-if="order.payment_status === 'paid'"
            :href="`/vendor/orders/${order.id}/receipt/download`"
            class="inline-flex items-center justify-center gap-2 rounded-md border border-input bg-background px-4 py-2 text-sm font-medium hover:bg-accent hover:text-accent-foreground"
          >
            <FileDown class="mr-2 h-4 w-4" />
            Download Receipt
          </a>
          <Select 
            v-model="statusForm.status" 
            @update:model-value="updateStatus"
            :disabled="order.payment_status !== 'paid'"
          >
            <SelectTrigger class="w-40" :class="{ 'opacity-50 cursor-not-allowed': order.payment_status !== 'paid' }">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="pending">Pending</SelectItem>
              <SelectItem value="processing">Processing</SelectItem>
              <SelectItem value="picked">Picked</SelectItem>
              <SelectItem value="shipped">Shipped</SelectItem>
              <SelectItem value="delivered">Delivered</SelectItem>
              <SelectItem value="completed">Completed</SelectItem>
              <SelectItem value="cancelled">Cancelled</SelectItem>
            </SelectContent>
          </Select>
          <div v-if="order.payment_status !== 'paid'" class="text-xs text-yellow-600 dark:text-yellow-400 font-medium">
            Payment pending
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Order Items -->
          <Card>
            <CardHeader>
              <CardTitle>Order Items</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-4">
                <div 
                  v-for="item in order.items || []" 
                  :key="item.id"
                  class="flex items-start gap-4 p-4 border rounded-lg"
                >
                  <div class="w-20 h-20 rounded-lg overflow-hidden border">
                    <img 
                      v-if="item.product?.images && item.product.images.length > 0"
                      :src="Array.isArray(item.product.images) ? item.product.images[0] : item.product.images"
                      :alt="item.product_name"
                      class="w-full h-full object-cover"
                    />
                    <div v-else class="w-full h-full bg-gray-100 flex items-center justify-center">
                      <span class="text-gray-400 text-xs">No Image</span>
                    </div>
                  </div>
                  <div class="flex-1">
                    <h3 class="font-semibold">{{ item.product_name || item.product?.name }}</h3>
                    <p v-if="item.variation" class="text-sm text-gray-600 dark:text-gray-400">
                      Variation: {{ Object.values(item.variation?.attributes || {}).join(', ') }}
                    </p>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Quantity: {{ item.quantity }}</p>
                    <p class="text-sm font-medium">${{ parseFloat(item.unit_price || item.price || 0).toFixed(2) }}</p>
                    <!-- Rate Product (completed orders only) -->
                    <div v-if="order.status === 'completed'" class="mt-3">
                      <Button
                        v-if="!item.existing_vendor_review"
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
                              i <= item.existing_vendor_review.rating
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
                          Edit
                        </Button>
                      </div>
                    </div>
                  </div>
                  <div class="text-right">
                    <p class="font-semibold">${{ parseFloat((item.unit_price || item.price || 0) * (item.quantity || 1)).toFixed(2) }}</p>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Shipping Information -->
          <Card>
            <CardHeader>
              <CardTitle>Shipping Information</CardTitle>
            </CardHeader>
            <CardContent>
              <div v-if="order.shipping_address" class="space-y-2">
                <p class="font-medium">{{ order.shipping_address.first_name || order.shipping_address.name || order.buyer?.name }}</p>
                <p class="text-gray-600 dark:text-gray-400">{{ order.shipping_address.address_line_1 || order.shipping_address.address }}</p>
                <p class="text-gray-600 dark:text-gray-400">
                  {{ order.shipping_address.city }}, {{ order.shipping_address.state }}{{ order.shipping_address.postal_code ? ' ' + order.shipping_address.postal_code : '' }}
                </p>
                <p class="text-gray-600 dark:text-gray-400">{{ order.shipping_address.country }}</p>
                <p v-if="order.shipping_address.phone" class="text-gray-600 dark:text-gray-400">Phone: {{ order.shipping_address.phone }}</p>
              </div>
              <div v-if="order.tracking_number" class="mt-4">
                <Label>Tracking Number</Label>
                <p class="font-mono text-lg">{{ order.tracking_number }}</p>
              </div>
            </CardContent>
          </Card>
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
                <span class="font-medium">${{ parseFloat(order.subtotal || 0).toFixed(2) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600 dark:text-gray-400">Tax</span>
                <span class="font-medium">${{ parseFloat(order.tax || 0).toFixed(2) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600 dark:text-gray-400">Shipping</span>
                <span class="font-medium">${{ parseFloat(order.shipping_cost || 0).toFixed(2) }}</span>
              </div>
              <div v-if="order.discount > 0" class="flex justify-between text-green-600">
                <span>Discount</span>
                <span>-${{ parseFloat(order.discount || 0).toFixed(2) }}</span>
              </div>
              <Separator />
              <div class="flex justify-between text-lg font-bold">
                <span>Total</span>
                <span>${{ parseFloat(order.total || 0).toFixed(2) }}</span>
              </div>
            </CardContent>
          </Card>

          <!-- Order Status -->
          <Card>
            <CardHeader>
              <CardTitle>Order Status</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div>
                <Label>Status</Label>
                <Badge :class="getStatusBadgeClass(order.status)" class="mt-1">
                  {{ order.status?.replace('_', ' ') }}
                </Badge>
              </div>
              <div>
                <Label>Payment Status</Label>
                <Badge :class="getPaymentStatusBadgeClass(order.payment_status)" class="mt-1">
                  {{ order.payment_status?.replace('_', ' ') }}
                </Badge>
              </div>
              <div>
                <Label>Payment Method</Label>
                <p class="mt-1">{{ order.payment_method || 'N/A' }}</p>
              </div>
              <div v-if="order.shipped_at">
                <Label>Shipped At</Label>
                <p class="mt-1 text-sm">{{ new Date(order.shipped_at).toLocaleString() }}</p>
              </div>
              <div v-if="order.delivered_at">
                <Label>Delivered At</Label>
                <p class="mt-1 text-sm">{{ new Date(order.delivered_at).toLocaleString() }}</p>
              </div>
            </CardContent>
          </Card>

          <!-- Customer Information -->
          <Card>
            <CardHeader>
              <CardTitle>Customer Information</CardTitle>
            </CardHeader>
            <CardContent class="space-y-2">
              <div>
                <Label>Name</Label>
                <p class="mt-1">{{ order.buyer?.name || 'N/A' }}</p>
              </div>
              <div>
                <Label>Email</Label>
                <p class="mt-1">{{ order.buyer?.email || 'N/A' }}</p>
              </div>
              <div>
                <Label>Phone</Label>
                <p class="mt-1">{{ order.buyer?.phone || order.shipping_address?.phone || 'N/A' }}</p>
              </div>
            </CardContent>
          </Card>

          <!-- Rate Buyer (completed orders only) -->
          <Card v-if="order.status === 'completed'">
            <CardHeader>
              <CardTitle>Rate Customer</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="flex items-center justify-between p-4 border rounded-lg">
                <div>
                  <h4 class="font-semibold text-gray-900 dark:text-white">{{ order.buyer?.name || 'Customer' }}</h4>
                  <div v-if="order.existing_buyer_rating" class="flex items-center gap-2 mt-2">
                    <div class="flex items-center">
                      <Star
                        v-for="i in 5"
                        :key="i"
                        :class="[
                          'h-4 w-4',
                          i <= order.existing_buyer_rating.rating
                            ? 'text-yellow-400 fill-yellow-400'
                            : 'text-gray-300'
                        ]"
                      />
                    </div>
                    <span class="text-sm text-gray-600 dark:text-gray-400">
                      {{ order.existing_buyer_rating.review || 'Rated' }}
                    </span>
                  </div>
                </div>
                <Button
                  variant="outline"
                  @click="openBuyerRating"
                >
                  <Star class="h-4 w-4 mr-2" />
                  {{ order.existing_buyer_rating ? 'Update Rating' : 'Rate Buyer' }}
                </Button>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>

      <!-- Rate Buyer Dialog -->
      <Dialog :open="showBuyerRatingDialog" @update:open="showBuyerRatingDialog = $event">
        <DialogContent class="sm:max-w-md">
          <DialogHeader>
            <DialogTitle>Rate Buyer</DialogTitle>
            <DialogDescription>
              How was your experience with this customer?
            </DialogDescription>
          </DialogHeader>
          <div class="space-y-4 py-4">
            <div>
              <Label>Rating (1-5 stars)</Label>
              <div class="flex gap-1 mt-2">
                <button
                  v-for="i in 5"
                  :key="i"
                  type="button"
                  @click="buyerRatingForm.rating = i"
                  :class="[
                    'p-2 rounded transition-colors',
                    i <= buyerRatingForm.rating
                      ? 'text-yellow-400 bg-yellow-50 dark:bg-yellow-900/20'
                      : 'text-gray-300 hover:text-gray-400'
                  ]"
                >
                  <Star :class="['h-6 w-6', i <= buyerRatingForm.rating && 'fill-current']" />
                </button>
              </div>
            </div>
            <div>
              <Label>Review (optional)</Label>
              <Textarea
                v-model="buyerRatingForm.review"
                placeholder="Share your experience..."
                class="mt-2"
                rows="3"
              />
            </div>
          </div>
          <DialogFooter>
            <Button variant="outline" @click="showBuyerRatingDialog = false">Cancel</Button>
            <Button @click="submitBuyerRating" :disabled="buyerRatingForm.processing">
              {{ buyerRatingForm.processing ? 'Submitting...' : 'Submit Rating' }}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <!-- Rate Product Dialog -->
      <Dialog :open="showProductRatingDialog" @update:open="showProductRatingDialog = $event">
        <DialogContent class="sm:max-w-md">
          <DialogHeader>
            <DialogTitle>Rate Product</DialogTitle>
            <DialogDescription>
              Rate this product from your experience with this order
            </DialogDescription>
          </DialogHeader>
          <div v-if="selectedProductItem" class="space-y-4 py-4">
            <p class="font-medium text-gray-900 dark:text-white">{{ selectedProductItem.product_name || selectedProductItem.product?.name }}</p>
            <div>
              <Label>Rating (1-5 stars)</Label>
              <div class="flex gap-1 mt-2">
                <button
                  v-for="i in 5"
                  :key="i"
                  type="button"
                  @click="productRatingForm.rating = i"
                  :class="[
                    'p-2 rounded transition-colors',
                    i <= productRatingForm.rating
                      ? 'text-yellow-400 bg-yellow-50 dark:bg-yellow-900/20'
                      : 'text-gray-300 hover:text-gray-400'
                  ]"
                >
                  <Star :class="['h-6 w-6', i <= productRatingForm.rating && 'fill-current']" />
                </button>
              </div>
            </div>
            <div>
              <Label>Review (optional)</Label>
              <Textarea
                v-model="productRatingForm.review"
                placeholder="Add notes about this product..."
                class="mt-2"
                rows="3"
              />
            </div>
          </div>
          <DialogFooter>
            <Button variant="outline" @click="showProductRatingDialog = false">Cancel</Button>
            <Button @click="submitProductRating" :disabled="productRatingForm.processing">
              {{ productRatingForm.processing ? 'Submitting...' : 'Submit Rating' }}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  </VendorDashboardLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Label from "@/components/ui/label.vue"
import Badge from "@/components/ui/badge.vue"
import Select from "@/components/ui/select.vue"
import SelectContent from "@/components/ui/select-content.vue"
import SelectItem from "@/components/ui/select-item.vue"
import SelectTrigger from "@/components/ui/select-trigger.vue"
import SelectValue from "@/components/ui/select-value.vue"
import Separator from "@/components/ui/separator.vue"
import Input from "@/components/ui/input.vue"
import Textarea from "@/components/ui/textarea.vue"
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"
import DialogDescription from "@/components/ui/dialog-description.vue"
import DialogFooter from "@/components/ui/dialog-footer.vue"
import { ArrowLeft, FileDown, Star } from 'lucide-vue-next'
import { cn } from "@/lib/utils"
import { toast } from 'sonner'

const props = defineProps({
  order: {
    type: Object,
    required: true
  }
})

const page = usePage()
const statusForm = useForm({
  status: props.order.status || 'pending',
  tracking_number: props.order.tracking_number || '',
})

// Rating state
const showBuyerRatingDialog = ref(false)
const showProductRatingDialog = ref(false)
const selectedProductItem = ref(null)

const buyerRatingForm = useForm({
  order_id: props.order.id,
  rating: props.order.existing_buyer_rating?.rating || 0,
  review: props.order.existing_buyer_rating?.review || '',
})

const productRatingForm = useForm({
  order_id: props.order.id,
  order_item_id: null,
  product_id: null,
  rating: 0,
  review: '',
})

const openBuyerRating = () => {
  buyerRatingForm.order_id = props.order.id
  buyerRatingForm.rating = props.order.existing_buyer_rating?.rating || 0
  buyerRatingForm.review = props.order.existing_buyer_rating?.review || ''
  showBuyerRatingDialog.value = true
}

const openProductRating = (item) => {
  selectedProductItem.value = item
  productRatingForm.order_id = props.order.id
  productRatingForm.order_item_id = item.id
  productRatingForm.product_id = item.product_id
  productRatingForm.rating = item.existing_vendor_review?.rating || 0
  productRatingForm.review = item.existing_vendor_review?.review || ''
  showProductRatingDialog.value = true
}

const submitBuyerRating = () => {
  if (buyerRatingForm.rating === 0) {
    toast.error('Please select a rating')
    return
  }
  buyerRatingForm.post('/vendor/orders/rate-buyer', {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Buyer rated successfully!')
      showBuyerRatingDialog.value = false
      router.reload({ only: ['order'] })
    },
    onError: (errors) => {
      toast.error(errors.rating?.[0] || 'Failed to submit rating')
    }
  })
}

const submitProductRating = () => {
  if (productRatingForm.rating === 0) {
    toast.error('Please select a rating')
    return
  }
  productRatingForm.post('/vendor/orders/rate-product', {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Product rated successfully!')
      showProductRatingDialog.value = false
      router.reload({ only: ['order'] })
    },
    onError: (errors) => {
      toast.error(errors.rating?.[0] || 'Failed to submit rating')
    }
  })
}

onMounted(() => {
  if (page.props.flash?.success) {
    toast.success(page.props.flash.success)
  }
})

const getStatusBadgeClass = (status) => {
  const statusMap = {
    "pending": "bg-yellow-100 text-yellow-800",
    "processing": "bg-blue-100 text-blue-800",
    "picked": "bg-purple-100 text-purple-800",
    "shipped": "bg-indigo-100 text-indigo-800",
    "delivered": "bg-green-100 text-green-800",
    "completed": "bg-green-100 text-green-800",
    "cancelled": "bg-red-100 text-red-800",
  }
  return statusMap[status] || "bg-gray-100 text-gray-800"
}

const getPaymentStatusBadgeClass = (status) => {
  const statusMap = {
    "pending": "bg-yellow-100 text-yellow-800",
    "paid": "bg-green-100 text-green-800",
    "refunded": "bg-red-100 text-red-800",
    "partially_refunded": "bg-orange-100 text-orange-800",
  }
  return statusMap[status] || "bg-gray-100 text-gray-800"
}

const updateStatus = () => {
  statusForm.patch(`/vendor/orders/${props.order.id}/status`, {
    preserveScroll: true,
    onSuccess: () => {
      // Status updated
    }
  })
}
</script>

