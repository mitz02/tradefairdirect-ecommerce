<script setup>
import { Head, useForm, Link } from '@inertiajs/vue3'
import { ref, computed, watch } from 'vue'
import AdminDashboardLayout from '@/components/layout/admin/AdminDashboardLayout.vue'
import Button from '@/components/ui/button.vue'
import Card from '@/components/ui/card.vue'
import CardContent from '@/components/ui/card-content.vue'
import CardHeader from '@/components/ui/card-header.vue'
import CardTitle from '@/components/ui/card-title.vue'
import Input from '@/components/ui/input.vue'
import Label from '@/components/ui/label.vue'
import { ArrowLeft, Save } from 'lucide-vue-next'
import { toast } from 'sonner'

const props = defineProps({
  flashSaleProduct: {
    type: Object,
    required: true
  },
  minDiscountPercentage: {
    type: Number,
    default: 10
  }
})

const form = useForm({
  flash_sale_price: props.flashSaleProduct.flash_sale_price,
  quantity_allocated: props.flashSaleProduct.quantity_allocated,
  start_time: props.flashSaleProduct.start_time?.slice(0, 16),
  end_time: props.flashSaleProduct.end_time?.slice(0, 16),
})

// Get original price from flash sale product
const originalPrice = computed(() => {
  return parseFloat(props.flashSaleProduct.original_price) || 0
})

// Calculate discount percentage
const discountPercentage = computed(() => {
  if (!originalPrice.value || !form.flash_sale_price) return 0
  const price = parseFloat(form.flash_sale_price) || 0
  return ((originalPrice.value - price) / originalPrice.value) * 100
})

// Calculate discount amount
const discountAmount = computed(() => {
  const price = parseFloat(form.flash_sale_price) || 0
  return originalPrice.value - price
})

// Get product info
const product = computed(() => props.flashSaleProduct.product || {})
const productName = computed(() => product.value.name || 'N/A')
const productSku = computed(() => product.value.sku || 'N/A')

const submit = () => {
  form.put(`/admin/flash-sales/products/${props.flashSaleProduct.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Flash sale product updated successfully!', {
        description: 'The changes have been saved.',
        duration: 5000,
      })
    },
    onError: (errors) => {
      const errorMessages = Object.values(errors).flat()
      const errorMessage = errorMessages.length > 0 
        ? errorMessages[0] 
        : 'Failed to update flash sale product.'
      toast.error('Update failed', {
        description: errorMessage,
        duration: 5000,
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
</script>

<template>
  <AdminDashboardLayout>
    <Head title="Edit Flash Sale Product" />
    <div class="p-4 lg:p-6 space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Edit Flash Sale Product</h1>
          <p class="text-gray-600 dark:text-gray-400">Update flash sale product details</p>
        </div>
        <Link 
          href="/admin/flash-sales" 
          class="inline-flex items-center gap-2 text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white"
        >
          <ArrowLeft class="h-4 w-4" />
          Back to Flash Sales
        </Link>
      </div>

      <!-- Product Info -->
      <Card>
        <CardHeader>
          <CardTitle>Product Information</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="space-y-2">
            <div>
              <span class="text-sm font-medium text-gray-500">Product Name:</span>
              <span class="ml-2 text-gray-900 dark:text-white">{{ productName }}</span>
            </div>
            <div>
              <span class="text-sm font-medium text-gray-500">SKU:</span>
              <span class="ml-2 text-gray-900 dark:text-white">{{ productSku }}</span>
            </div>
            <div>
              <span class="text-sm font-medium text-gray-500">Original Price:</span>
              <span class="ml-2 text-lg font-semibold text-gray-900 dark:text-white">{{ formatCurrency(originalPrice) }}</span>
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Edit Form -->
      <form @submit.prevent="submit" class="space-y-6">
        <Card>
          <CardHeader>
            <CardTitle>Flash Sale Details</CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div>
              <Label for="flash_sale_price">Flash Sale Price *</Label>
              <Input
                id="flash_sale_price"
                v-model="form.flash_sale_price"
                type="number"
                step="0.01"
                min="0"
                required
                class="mt-1"
              />
              <p class="text-xs text-gray-500 mt-1">The discounted price for this flash sale</p>
              <div v-if="form.errors.flash_sale_price" class="text-red-500 text-xs mt-1">{{ form.errors.flash_sale_price }}</div>
            </div>

            <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
              <div class="space-y-2">
                <div class="flex justify-between">
                  <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Discount Percentage:</span>
                  <span 
                    :class="[
                      'text-sm font-bold',
                      discountPercentage >= minDiscountPercentage 
                        ? 'text-green-600 dark:text-green-400' 
                        : 'text-red-600 dark:text-red-400'
                    ]"
                  >
                    {{ discountPercentage.toFixed(2) }}%
                  </span>
                </div>
                <div class="flex justify-between">
                  <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Discount Amount:</span>
                  <span class="text-sm font-bold text-orange-600 dark:text-orange-400">{{ formatCurrency(discountAmount) }}</span>
                </div>
                <div v-if="discountPercentage < minDiscountPercentage" class="text-xs text-red-600 dark:text-red-400 mt-2">
                  ⚠️ Minimum discount required: {{ minDiscountPercentage }}%
                </div>
              </div>
            </div>

            <div>
              <Label for="quantity_allocated">Quantity Allocated *</Label>
              <Input
                id="quantity_allocated"
                v-model="form.quantity_allocated"
                type="number"
                min="1"
                required
                class="mt-1"
              />
              <p class="text-xs text-gray-500 mt-1">Number of units available for this flash sale</p>
              <div v-if="form.errors.quantity_allocated" class="text-red-500 text-xs mt-1">{{ form.errors.quantity_allocated }}</div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <Label for="start_time">Start Time *</Label>
                <Input
                  id="start_time"
                  v-model="form.start_time"
                  type="datetime-local"
                  required
                  class="mt-1"
                />
                <div v-if="form.errors.start_time" class="text-red-500 text-xs mt-1">{{ form.errors.start_time }}</div>
              </div>

              <div>
                <Label for="end_time">End Time *</Label>
                <Input
                  id="end_time"
                  v-model="form.end_time"
                  type="datetime-local"
                  required
                  class="mt-1"
                />
                <p class="text-xs text-gray-500 mt-1">Must be after start time</p>
                <div v-if="form.errors.end_time" class="text-red-500 text-xs mt-1">{{ form.errors.end_time }}</div>
              </div>
            </div>
          </CardContent>
        </Card>

        <div class="flex items-center gap-4">
          <Button type="submit" :disabled="form.processing" class="bg-orange-600 hover:bg-orange-700 text-white">
            <Save class="h-4 w-4 mr-2" />
            {{ form.processing ? 'Saving...' : 'Save Changes' }}
          </Button>
          <Link href="/admin/flash-sales">
            <Button type="button" variant="outline">Cancel</Button>
          </Link>
        </div>
      </form>
    </div>
  </AdminDashboardLayout>
</template>

