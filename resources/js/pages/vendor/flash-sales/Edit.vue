<script setup>
import { Head, useForm, Link } from '@inertiajs/vue3'
import { ref, computed, watch } from 'vue'
import VendorDashboardLayout from '@/components/layout/vendor/VendorDashboardLayout.vue'
import Button from '@/components/ui/button.vue'
import Card from '@/components/ui/card.vue'
import CardContent from '@/components/ui/card-content.vue'
import CardHeader from '@/components/ui/card-header.vue'
import CardTitle from '@/components/ui/card-title.vue'
import Input from '@/components/ui/input.vue'
import Label from '@/components/ui/label.vue'
import { ArrowLeft } from 'lucide-vue-next'
import { toast } from 'sonner'

const props = defineProps({
  flashSale: {
    type: Object,
    required: true
  },
  minDiscountPercentage: {
    type: Number,
    default: 10
  }
})

const form = useForm({
  flash_sale_price: props.flashSale.flash_sale_price,
  quantity_allocated: props.flashSale.quantity_allocated,
  start_time: props.flashSale.start_time?.slice(0,16),
  end_time: props.flashSale.end_time?.slice(0,16),
})

const selectedPercentage = ref(null)
const customPercentage = ref('')

// Quick percentage options
const percentageOptions = [2, 5, 10, 20]

// Get original price from flash sale
const originalPrice = computed(() => {
  return parseFloat(props.flashSale.original_price) || 0
})

// Calculate flash sale price based on percentage
const calculatedPrice = computed(() => {
  if (!originalPrice.value) return 0
  
  let discountPercent = 0
  if (selectedPercentage.value !== null) {
    discountPercent = selectedPercentage.value
  } else if (customPercentage.value) {
    discountPercent = parseFloat(customPercentage.value) || 0
  }
  
  if (discountPercent <= 0) return 0
  
  const discountAmount = (originalPrice.value * discountPercent) / 100
  return Math.max(0, originalPrice.value - discountAmount)
})

// Calculate discount amount
const discountAmount = computed(() => {
  return originalPrice.value - calculatedPrice.value
})

// Initialize custom percentage from current flash sale
const currentDiscountPercent = computed(() => {
  if (!originalPrice.value || !form.flash_sale_price) return 0
  return ((originalPrice.value - parseFloat(form.flash_sale_price)) / originalPrice.value) * 100
})

// Watch for percentage changes and update form
watch([selectedPercentage, customPercentage, originalPrice], () => {
  if (calculatedPrice.value > 0) {
    form.flash_sale_price = calculatedPrice.value.toFixed(2)
  }
})

// Watch for manual price changes
watch(() => form.flash_sale_price, (newPrice) => {
  if (newPrice && originalPrice.value > 0) {
    const price = parseFloat(newPrice) || 0
    const calculatedPercent = ((originalPrice.value - price) / originalPrice.value) * 100
    if (calculatedPercent > 0) {
      customPercentage.value = calculatedPercent.toFixed(2)
      selectedPercentage.value = null
    }
  }
})

// Initialize custom percentage on mount
watch(() => currentDiscountPercent.value, (percent) => {
  if (percent > 0 && !customPercentage.value) {
    customPercentage.value = percent.toFixed(2)
  }
}, { immediate: true })

// Select quick percentage
const selectPercentage = (percent) => {
  selectedPercentage.value = percent
  customPercentage.value = ''
}

// Use custom percentage
const useCustomPercentage = () => {
  selectedPercentage.value = null
}

const submit = () => {
  form.put(`/vendor/flash-sales/${props.flashSale.id}`, { 
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Flash sale updated successfully.')
    },
    onError: () => {
      toast.error('Failed to update flash sale.')
    }
  })
}
</script>

<template>
  <VendorDashboardLayout>
    <Head title="Edit Flash Sale" />
    <div class="p-4 lg:p-6 space-y-4">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
          <Link :href="`/vendor/flash-sales/${flashSale.id}`" class="text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100">
            <ArrowLeft class="h-5 w-5" />
          </Link>
          <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Edit Flash Sale</h1>
            <p class="text-sm text-gray-600 dark:text-gray-400">Only pending flash sales can be edited</p>
          </div>
        </div>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>{{ flashSale.product?.name }}</CardTitle>
        </CardHeader>
        <CardContent class="space-y-4">
          <p class="text-sm text-gray-500 dark:text-gray-400">Minimum discount: {{ minDiscountPercentage }}%</p>

          <div v-if="originalPrice > 0" class="p-4 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
            <div class="mb-4">
              <Label class="text-sm font-medium text-gray-700 dark:text-gray-300">Original Price</Label>
              <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">₦{{ originalPrice.toFixed(2) }}</p>
            </div>

            <div class="mb-4">
              <Label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2 block">Select Discount Percentage</Label>
              <div class="grid grid-cols-2 md:grid-cols-4 gap-2 mb-3">
                <button
                  v-for="percent in percentageOptions"
                  :key="percent"
                  type="button"
                  @click="selectPercentage(percent)"
                  :class="[
                    'px-4 py-2 rounded-lg border-2 transition-all',
                    selectedPercentage === percent
                      ? 'bg-orange-500 text-white border-orange-500 font-semibold'
                      : 'bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-600 hover:border-orange-400'
                  ]"
                >
                  <div class="text-lg font-bold">{{ percent }}%</div>
                  <div class="text-xs opacity-75">₦{{ (originalPrice * percent / 100).toFixed(2) }} off</div>
                </button>
              </div>

              <div class="flex items-center gap-2">
                <Input
                  id="custom_percentage"
                  v-model="customPercentage"
                  type="number"
                  min="0"
                  max="100"
                  step="0.01"
                  placeholder="Custom %"
                  class="flex-1"
                  @input="useCustomPercentage"
                />
                <span class="text-gray-600 dark:text-gray-400">%</span>
              </div>
            </div>

            <div class="space-y-2 p-3 bg-white dark:bg-gray-900 rounded-lg border border-gray-200 dark:border-gray-700">
              <div class="flex justify-between items-center">
                <span class="text-sm text-gray-600 dark:text-gray-400">Discount Amount:</span>
                <span class="text-lg font-semibold text-red-600 dark:text-red-400">-₦{{ discountAmount.toFixed(2) }}</span>
              </div>
              <div class="flex justify-between items-center">
                <span class="text-sm text-gray-600 dark:text-gray-400">Flash Sale Price:</span>
                <span class="text-2xl font-bold text-orange-600 dark:text-orange-400">₦{{ calculatedPrice.toFixed(2) }}</span>
              </div>
              <div v-if="calculatedPrice > 0" class="flex justify-between items-center pt-2 border-t border-gray-200 dark:border-gray-700">
                <span class="text-sm text-gray-600 dark:text-gray-400">You Save:</span>
                <span class="text-lg font-semibold text-green-600 dark:text-green-400">
                  {{ ((discountAmount / originalPrice) * 100).toFixed(2) }}%
                </span>
              </div>
            </div>
          </div>

          <div>
            <Label for="flash_sale_price">Flash Sale Price (₦)</Label>
            <Input 
              id="flash_sale_price" 
              v-model="form.flash_sale_price" 
              type="number" 
              min="0" 
              step="0.01"
              :placeholder="calculatedPrice > 0 ? calculatedPrice.toFixed(2) : 'Enter price or select percentage'"
            />
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
              Price will be auto-calculated when you select a percentage, or enter manually
            </p>
            <div v-if="form.errors.flash_sale_price" class="text-red-500 text-xs mt-1">{{ form.errors.flash_sale_price }}</div>
          </div>

          <div>
            <Label for="quantity_allocated">Quantity Allocated</Label>
            <Input id="quantity_allocated" v-model.number="form.quantity_allocated" type="number" min="1" />
            <div v-if="form.errors.quantity_allocated" class="text-red-500 text-xs mt-1">{{ form.errors.quantity_allocated }}</div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <Label for="start_time">Start Time</Label>
              <Input id="start_time" v-model="form.start_time" type="datetime-local" />
              <div v-if="form.errors.start_time" class="text-red-500 text-xs mt-1">{{ form.errors.start_time }}</div>
            </div>
            <div>
              <Label for="end_time">End Time</Label>
              <Input id="end_time" v-model="form.end_time" type="datetime-local" />
              <div v-if="form.errors.end_time" class="text-red-500 text-xs mt-1">{{ form.errors.end_time }}</div>
            </div>
          </div>

          <Button :disabled="form.processing" class="bg-orange-600 hover:bg-orange-700 text-white" @click="submit">
            {{ form.processing ? 'Saving...' : 'Update Request' }}
          </Button>
        </CardContent>
      </Card>
    </div>
  </VendorDashboardLayout>
</template>

