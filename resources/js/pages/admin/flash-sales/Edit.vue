<script setup>
import { Head, useForm, router } from '@inertiajs/vue3'
import AdminDashboardLayout from '@/components/layout/admin/AdminDashboardLayout.vue'
import Card from '@/components/ui/card.vue'
import CardHeader from '@/components/ui/card-header.vue'
import CardContent from '@/components/ui/card-content.vue'
import CardTitle from '@/components/ui/card-title.vue'
import Button from '@/components/ui/button.vue'
import Input from '@/components/ui/input.vue'
import Label from '@/components/ui/label.vue'
import { Zap, CheckCircle, XCircle, Eye, Edit, Trash2, AlertTriangle } from 'lucide-vue-next'
import { ref } from 'vue'
import { toast } from 'sonner'
import Dialog from '@/components/ui/dialog.vue'
import DialogContent from '@/components/ui/dialog-content.vue'
import DialogHeader from '@/components/ui/dialog-header.vue'
import DialogTitle from '@/components/ui/dialog-title.vue'
import DialogDescription from '@/components/ui/dialog-description.vue'
import DialogFooter from '@/components/ui/dialog-footer.vue'

const props = defineProps({
  flashSale: {
    type: Object,
    required: true
  },
  flashSaleProducts: {
    type: Object,
    default: () => ({ data: [], links: [] })
  }
})

const form = useForm({
  title: props.flashSale.title || '',
  status: props.flashSale.status || 'paused',
})

const showRejectDialog = ref(null)
const rejectForm = useForm({
  rejection_reason: '',
})

const showDeleteDialog = ref(false)
const productToDelete = ref(null)

const approveForm = useForm({})

const submit = () => {
  form.put('/admin/flash-sales/update', {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Flash sale updated successfully.')
    },
    onError: () => {
      toast.error('Failed to update flash sale.')
    }
  })
}

const approveProduct = (productId) => {
  approveForm.post(`/admin/flash-sales/products/${productId}/approve`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Flash sale product approved successfully!', {
        description: 'The vendor has been notified via email.',
        duration: 5000,
      })
      // Reload the page to get updated data
      router.reload({ only: ['flashSaleProducts'] })
    },
    onError: (errors) => {
      console.error('Approve error:', errors)
      const errorMessage = errors?.status || errors?.product || errors?.stock || errors?.message || 'Failed to approve flash sale product.'
      toast.error('Approval failed', {
        description: errorMessage,
        duration: 5000,
      })
    }
  })
}

const rejectProduct = (productId) => {
  if (!rejectForm.rejection_reason) {
    toast.error('Rejection reason required', {
      description: 'Please provide a reason for rejecting this flash sale product.',
      duration: 4000,
    })
    return
  }

  rejectForm.post(`/admin/flash-sales/products/${productId}/reject`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Flash sale product rejected', {
        description: 'The vendor has been notified via email with the rejection reason.',
        duration: 5000,
      })
      showRejectDialog.value = null
      rejectForm.reset()
      // Reload the page to get updated data
      router.reload({ only: ['flashSaleProducts'] })
    },
    onError: (errors) => {
      console.error('Reject error:', errors)
      const errorMessage = errors?.status || errors?.rejection_reason || errors?.message || 'Failed to reject flash sale product.'
      toast.error('Rejection failed', {
        description: errorMessage,
        duration: 5000,
      })
    }
  })
}

const openRejectDialog = (productId) => {
  showRejectDialog.value = productId
  rejectForm.reset()
}

const cancelReject = () => {
  showRejectDialog.value = null
  rejectForm.reset()
}

const handleDelete = (flashSaleProduct) => {
  productToDelete.value = flashSaleProduct
  showDeleteDialog.value = true
}

const confirmDelete = () => {
  if (!productToDelete.value) return
  
  router.delete(`/admin/flash-sales/products/${productToDelete.value.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      showDeleteDialog.value = false
      productToDelete.value = null
      toast.success('Flash sale product deleted successfully!', {
        description: 'The flash sale product has been permanently removed.',
        duration: 3000,
      })
      router.reload({ only: ['flashSaleProducts'] })
    },
    onError: () => {
      toast.error('Failed to delete flash sale product', {
        description: 'An error occurred while deleting the flash sale product. Please try again.',
        duration: 3000,
      })
    }
  })
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const getProductImage = (product) => {
  if (!product || !product.images) return '/placeholder-product.jpg'
  
  const images = Array.isArray(product.images) ? product.images : JSON.parse(product.images || '[]')
  if (images.length > 0) {
    const firstImage = images[0]
    if (typeof firstImage === 'string') {
      return firstImage.startsWith('http') || firstImage.startsWith('/') ? firstImage : `/storage/${firstImage}`
    }
    if (typeof firstImage === 'object' && firstImage.url) {
      return firstImage.url.startsWith('http') || firstImage.url.startsWith('/') ? firstImage.url : `/storage/${firstImage.url}`
    }
  }
  
  return '/placeholder-product.jpg'
}
</script>

<template>
  <AdminDashboardLayout>
    <Head title="Flash Sale Settings" />
    <div class="p-4 lg:p-6 space-y-6">
      <div>
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Flash Sale Settings</h1>
        <p class="text-gray-600 dark:text-gray-400">Configure the flash sale. When active and has a title, approved flash sale products will show on the frontend.</p>
      </div>

      <form @submit.prevent="submit" class="space-y-6">
        <Card>
          <CardHeader>
            <CardTitle>Flash Sale Configuration</CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div>
              <Label for="title">Title *</Label>
              <Input
                id="title"
                v-model="form.title"
                type="text"
                required
                placeholder="e.g., Summer Flash Sale 2024"
                class="mt-1"
              />
              <p class="text-xs text-gray-500 mt-1">The title will be displayed on the frontend</p>
              <div v-if="form.errors.title" class="text-red-500 text-xs mt-1">{{ form.errors.title }}</div>
            </div>

            <div>
              <Label for="status">Status *</Label>
              <select
                id="status"
                v-model="form.status"
                class="mt-1 w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                required
              >
                <option value="active">Active</option>
                <option value="paused">Paused</option>
              </select>
              <p class="text-xs text-gray-500 mt-1">Flash sale products will only show on frontend when status is Active and title is set</p>
              <div v-if="form.errors.status" class="text-red-500 text-xs mt-1">{{ form.errors.status }}</div>
            </div>
          </CardContent>
        </Card>

        <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
          <p class="text-sm text-blue-800 dark:text-blue-300">
            <strong>Note:</strong> Vendors can create flash sale products which require your approval. Only approved flash sale products will show on the frontend when the flash sale is active and has a title.
          </p>
        </div>

        <div class="flex items-center gap-4">
          <Button type="submit" :disabled="form.processing" class="bg-orange-600 hover:bg-orange-700 text-white">
            <Zap class="h-4 w-4 mr-2" />
            {{ form.processing ? 'Saving...' : 'Save Changes' }}
          </Button>
        </div>
      </form>

      <!-- Flash Sale Products -->
      <Card>
        <CardHeader>
          <CardTitle>Flash Sale Products</CardTitle>
          <p class="text-sm text-gray-500 mt-1">Approve or reject vendor-created flash sale products</p>
        </CardHeader>
        <CardContent>
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b dark:border-gray-700">
                  <th class="text-left p-3 text-sm font-medium">Product</th>
                  <th class="text-left p-3 text-sm font-medium">Vendor</th>
                  <th class="text-left p-3 text-sm font-medium">Original Price</th>
                  <th class="text-left p-3 text-sm font-medium">Flash Price</th>
                  <th class="text-left p-3 text-sm font-medium">Discount</th>
                  <th class="text-left p-3 text-sm font-medium">Quantity</th>
                  <th class="text-left p-3 text-sm font-medium">Start Date</th>
                  <th class="text-left p-3 text-sm font-medium">End Date</th>
                  <th class="text-left p-3 text-sm font-medium">Status</th>
                  <th class="text-left p-3 text-sm font-medium">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!flashSaleProducts.data || flashSaleProducts.data.length === 0" class="border-b dark:border-gray-700">
                  <td colspan="10" class="p-8 text-center text-gray-500">
                    No flash sale products found.
                  </td>
                </tr>
                <tr
                  v-for="flashSaleProduct in flashSaleProducts.data"
                  :key="flashSaleProduct.id"
                  class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800"
                >
                  <td class="p-3">
                    <div class="flex items-center gap-3">
                      <img 
                        :src="getProductImage(flashSaleProduct.product)"
                        :alt="flashSaleProduct.product?.name || 'Product'"
                        class="w-12 h-12 object-cover rounded"
                      />
                      <div>
                        <div class="font-medium text-gray-900 dark:text-white">
                          {{ flashSaleProduct.product?.name || 'N/A' }}
                        </div>
                        <div class="text-xs text-gray-500">{{ flashSaleProduct.product?.sku || 'N/A' }}</div>
                      </div>
                    </div>
                  </td>
                  <td class="p-3 text-sm text-gray-600 dark:text-gray-400">
                    {{ flashSaleProduct.product?.vendor?.store_name || 'N/A' }}
                  </td>
                  <td class="p-3 text-sm text-gray-600 dark:text-gray-400">
                    {{ formatCurrency(flashSaleProduct.original_price || 0) }}
                  </td>
                  <td class="p-3 text-sm font-semibold text-orange-600 dark:text-orange-400">
                    {{ formatCurrency(flashSaleProduct.flash_sale_price || 0) }}
                  </td>
                  <td class="p-3 text-sm text-gray-600 dark:text-gray-400">
                    {{ parseFloat(flashSaleProduct.discount_percentage || 0).toFixed(2) }}%
                  </td>
                  <td class="p-3 text-sm text-gray-600 dark:text-gray-400">
                    {{ flashSaleProduct.quantity_allocated || 0 }} allocated
                  </td>
                  <td class="p-3 text-sm text-gray-600 dark:text-gray-400">
                    <div v-if="flashSaleProduct.start_time" class="whitespace-nowrap">
                      {{ new Date(flashSaleProduct.start_time).toLocaleDateString() }}
                    </div>
                    <div v-else class="text-gray-400">N/A</div>
                    <div v-if="flashSaleProduct.start_time" class="text-xs text-gray-500">
                      {{ new Date(flashSaleProduct.start_time).toLocaleTimeString() }}
                    </div>
                  </td>
                  <td class="p-3 text-sm text-gray-600 dark:text-gray-400">
                    <div v-if="flashSaleProduct.end_time" class="whitespace-nowrap">
                      {{ new Date(flashSaleProduct.end_time).toLocaleDateString() }}
                    </div>
                    <div v-else class="text-gray-400">N/A</div>
                    <div v-if="flashSaleProduct.end_time" class="text-xs text-gray-500">
                      {{ new Date(flashSaleProduct.end_time).toLocaleTimeString() }}
                    </div>
                  </td>
                  <td class="p-3">
                    <span 
                      :class="[
                        'px-2 py-1 text-xs rounded-full text-white',
                        flashSaleProduct.approval_status === 'approved' 
                          ? 'bg-green-500' 
                          : flashSaleProduct.approval_status === 'rejected'
                          ? 'bg-red-500'
                          : 'bg-yellow-500'
                      ]"
                    >
                      {{ flashSaleProduct.approval_status === 'approved' ? 'Approved' : flashSaleProduct.approval_status === 'rejected' ? 'Rejected' : 'Pending' }}
                    </span>
                  </td>
                  <td class="p-3">
                    <div class="flex items-center gap-2">
                      <Button
                        v-if="flashSaleProduct.approval_status === 'pending'"
                        variant="ghost"
                        size="sm"
                        @click.prevent="approveProduct(flashSaleProduct.id)"
                        :disabled="approveForm.processing"
                        class="text-green-600 hover:text-green-700"
                        title="Approve Flash Sale"
                      >
                        <CheckCircle class="h-4 w-4" />
                      </Button>
                      <Button
                        v-if="flashSaleProduct.approval_status === 'pending'"
                        variant="ghost"
                        size="sm"
                        @click.prevent="openRejectDialog(flashSaleProduct.id)"
                        class="text-red-600 hover:text-red-700"
                        title="Reject Flash Sale"
                      >
                        <XCircle class="h-4 w-4" />
                      </Button>
                      <Button
                        v-if="flashSaleProduct.approval_status === 'approved'"
                        variant="ghost"
                        size="sm"
                        @click="router.visit(`/admin/flash-sales/products/${flashSaleProduct.id}/edit`)"
                        class="text-blue-600 hover:text-blue-700"
                        title="Edit Flash Sale"
                      >
                        <Edit class="h-4 w-4" />
                      </Button>
                      <Button
                        variant="ghost"
                        size="sm"
                        @click="router.visit(`/admin/products/${flashSaleProduct.product_id}`)"
                        title="View Product"
                      >
                        <Eye class="h-4 w-4" />
                      </Button>
                      <Button
                        variant="ghost"
                        size="sm"
                        @click.prevent="handleDelete(flashSaleProduct)"
                        class="text-red-600 hover:text-red-700"
                        title="Delete Flash Sale"
                      >
                        <Trash2 class="h-4 w-4" />
                      </Button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <div v-if="flashSaleProducts.links && flashSaleProducts.links.length > 3" class="mt-6 flex justify-center">
            <div class="flex gap-2">
              <template v-for="(link, index) in flashSaleProducts.links" :key="index">
                <button
                  v-if="link.url"
                  @click="router.visit(link.url)"
                  v-html="link.label"
                  :class="[
                    'px-3 py-2 rounded-md text-sm',
                    link.active ? 'bg-orange-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300'
                  ]"
                ></button>
                <span
                  v-else
                  v-html="link.label"
                  class="px-3 py-2 text-gray-500"
                ></span>
              </template>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Reject Dialog -->
      <div
        v-if="showRejectDialog"
        @click.self="cancelReject"
        class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4"
      >
        <div class="bg-white dark:bg-gray-800 rounded-lg max-w-md w-full p-6">
          <h3 class="text-lg font-bold mb-4">Reject Flash Sale Product</h3>
          <div class="space-y-4">
            <div>
              <Label for="rejection_reason">Rejection Reason *</Label>
              <textarea
                id="rejection_reason"
                v-model="rejectForm.rejection_reason"
                rows="4"
                class="w-full border rounded-md px-3 py-2 mt-1 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600"
                placeholder="Provide a reason for rejection..."
                required
              ></textarea>
              <div v-if="rejectForm.errors.rejection_reason" class="text-red-500 text-xs mt-1">{{ rejectForm.errors.rejection_reason }}</div>
            </div>
            <div class="flex gap-2 justify-end">
              <Button type="button" variant="outline" @click="cancelReject">
                Cancel
              </Button>
              <Button 
                type="button" 
                @click="rejectProduct(showRejectDialog)"
                :disabled="rejectForm.processing || !rejectForm.rejection_reason"
                class="bg-red-600 hover:bg-red-700 text-white"
              >
                Reject
              </Button>
            </div>
          </div>
        </div>
      </div>

      <!-- Delete Confirmation Dialog -->
      <Dialog :open="showDeleteDialog" @update:open="showDeleteDialog = $event">
        <DialogContent class="sm:max-w-[500px]">
          <DialogHeader>
            <DialogTitle class="flex items-center gap-2 text-red-600">
              <AlertTriangle class="h-5 w-5" />
              Delete Flash Sale Product
            </DialogTitle>
            <DialogDescription>
              Are you sure you want to delete this flash sale product? This action cannot be undone and the flash sale product will be permanently removed.
            </DialogDescription>
          </DialogHeader>
          <DialogFooter>
            <Button variant="outline" @click="showDeleteDialog = false">
              Cancel
            </Button>
            <Button variant="destructive" @click="confirmDelete">
              Delete Flash Sale Product
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  </AdminDashboardLayout>
</template>
