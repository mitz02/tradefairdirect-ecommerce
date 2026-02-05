<script setup>
import { Head, useForm } from '@inertiajs/vue3'
import { ref, computed, watch } from 'vue'
import VendorDashboardLayout from '@/components/layout/vendor/VendorDashboardLayout.vue'
import Button from '@/components/ui/button.vue'
import Card from '@/components/ui/card.vue'
import CardContent from '@/components/ui/card-content.vue'
import CardHeader from '@/components/ui/card-header.vue'
import CardTitle from '@/components/ui/card-title.vue'
import Input from '@/components/ui/input.vue'
import Label from '@/components/ui/label.vue'
import { Search } from 'lucide-vue-next'
import { PLACEHOLDER_PRODUCT } from '@/lib/constants'

const props = defineProps({
  products: {
    type: Array,
    default: () => []
  },
  minDiscountPercentage: {
    type: Number,
    default: 10
  }
})

const form = useForm({
  product_id: '',
  flash_sale_price: '',
  quantity_allocated: 1,
  start_time: '',
  end_time: '',
})

const selectedPercentage = ref(null)
const customPercentage = ref('')
const searchQuery = ref('')

// Quick percentage options
const percentageOptions = [2, 5, 10, 20]

// Filter products based on search query
const filteredProducts = computed(() => {
  if (!searchQuery.value.trim()) {
    return props.products
  }
  
  const query = searchQuery.value.toLowerCase().trim()
  return props.products.filter(product => {
    return product.name.toLowerCase().includes(query) ||
           product.type?.toLowerCase().includes(query)
  })
})

// Get selected product
const selectedProduct = computed(() => {
  return props.products.find(p => p.id == form.product_id) || null
})

// Get product type label
const getProductTypeLabel = (type) => {
  const types = {
    'simple': 'Simple',
    'variable': 'Variable',
    'virtual': 'Virtual'
  }
  return types[type] || type
}

// Get product type badge color
const getProductTypeBadgeClass = (type) => {
  const classes = {
    'simple': 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
    'variable': 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200',
    'virtual': 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900 dark:text-cyan-200'
  }
  return classes[type] || 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200'
}

// Get product image URL
const getProductImageUrl = (product) => {
  if (!product || !product.image) {
    return PLACEHOLDER_PRODUCT
  }
  
  const image = product.image
  
  // If already a full URL or starts with /storage/, use as is
  if (typeof image === 'string' && (image.startsWith('http') || image.startsWith('/storage/') || image.startsWith('/'))) {
    return image
  }
  
  // If it's a relative path, prepend /storage/
  if (typeof image === 'string') {
    return `/storage/${image}`
  }
  
  // If it's an object with url property
  if (typeof image === 'object' && image !== null && image.url) {
    const url = image.url
    if (url.startsWith('http') || url.startsWith('/storage/') || url.startsWith('/')) {
      return url
    }
    return `/storage/${url}`
  }
  
  return PLACEHOLDER_PRODUCT
}

// Handle image load error - use data URI to prevent infinite loop
const handleImageError = (event) => {
  event.target.onerror = null
  event.target.src = PLACEHOLDER_PRODUCT
}

// Get original price
const originalPrice = computed(() => {
  if (!selectedProduct.value) return 0
  
  // For variable products, use price_min (minimum from variations)
  // For simple/virtual products, use sale_price or price
  let price = 0
  if (selectedProduct.value.type === 'variable') {
    price = selectedProduct.value.price_min || selectedProduct.value.price
  } else {
    price = selectedProduct.value.sale_price || selectedProduct.value.price
  }
  
  const parsedPrice = parseFloat(price)
  return isNaN(parsedPrice) ? 0 : parsedPrice
})

// Get price display text for variable products
const priceDisplayText = computed(() => {
  if (!selectedProduct.value) return ''
  
  if (selectedProduct.value.type === 'variable') {
    if (selectedProduct.value.price_display === 'range' && 
        selectedProduct.value.price_min !== selectedProduct.value.price_max) {
      return `From ₦${parseFloat(selectedProduct.value.price_min || 0).toFixed(2)} to ₦${parseFloat(selectedProduct.value.price_max || 0).toFixed(2)}`
    }
    return `₦${parseFloat(selectedProduct.value.price_min || selectedProduct.value.price || 0).toFixed(2)}`
  }
  
  return `₦${originalPrice.value.toFixed(2)}`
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
  form.post('/vendor/flash-sales', { preserveScroll: true })
}
</script>

<template>
  <VendorDashboardLayout>
    <Head title="Create Flash Sale" />
    <div class="p-4 lg:p-6 space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Create Flash Sale</h1>
          <p class="text-sm text-gray-600 dark:text-gray-400">Minimum discount: {{ minDiscountPercentage }}%</p>
        </div>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Flash Sale Details</CardTitle>
        </CardHeader>
        <CardContent class="space-y-4">
          <div>
            <Label for="product_id">Product</Label>
            
            <!-- Search Input -->
            <div class="relative mb-2">
              <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 w-4 h-4" />
              <Input
                id="product_search"
                v-model="searchQuery"
                type="text"
                placeholder="Search products by name or type..."
                class="pl-10 w-full"
              />
            </div>
            
            <!-- Product Select Dropdown -->
            <select 
              id="product_id" 
              v-model="form.product_id" 
              class="w-full border rounded px-3 py-2 mt-1 dark:bg-gray-800 dark:text-gray-100 dark:border-gray-700"
            >
              <option value="">Select product</option>
              <option v-for="p in filteredProducts" :key="p.id" :value="p.id">
                {{ p.name }} 
                <span v-if="p.type" class="text-xs">[{{ getProductTypeLabel(p.type) }}]</span>
                - 
                <span v-if="p.type === 'variable' && p.price_display === 'range' && p.price_min !== p.price_max">
                  From ₦{{ parseFloat(p.price_min || 0).toFixed(2) }}
                </span>
                <span v-else>
                  ₦{{ parseFloat(p.type === 'variable' ? (p.price_min || p.price) : (p.sale_price || p.price)).toFixed(2) }}
                </span>
                <span v-if="p.type !== 'virtual'"> (Stock: {{ p.stock_quantity }})</span>
              </option>
            </select>
            
            <div v-if="filteredProducts.length === 0 && searchQuery.trim()" class="text-sm text-gray-500 dark:text-gray-400 mt-1">
              No products found matching "{{ searchQuery }}"
            </div>
            <div v-else-if="filteredProducts.length > 0" class="text-sm text-gray-500 dark:text-gray-400 mt-1">
              Showing {{ filteredProducts.length }} of {{ props.products.length }} products
            </div>
            <div v-if="form.errors.product_id" class="text-red-500 text-xs mt-1">{{ form.errors.product_id }}</div>
          </div>
          
          <!-- Selected Product Info -->
          <div v-if="selectedProduct" class="p-3 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
            <div class="flex items-center gap-4">
              <div class="flex-shrink-0">
                <img 
                  :src="getProductImageUrl(selectedProduct)" 
                  :alt="selectedProduct.name"
                  class="w-20 h-20 object-cover rounded-lg border border-gray-200 dark:border-gray-700"
                  @error="handleImageError"
                />
              </div>
              <div class="flex-1">
                <p class="font-medium text-gray-900 dark:text-gray-100 text-lg">{{ selectedProduct.name }}</p>
                <div class="flex items-center gap-2 mt-2">
                  <span 
                    v-if="selectedProduct.type"
                    :class="['text-xs px-2 py-0.5 rounded font-medium', getProductTypeBadgeClass(selectedProduct.type)]"
                  >
                    {{ getProductTypeLabel(selectedProduct.type) }}
                  </span>
                  <span v-if="selectedProduct.type !== 'virtual'" class="text-xs text-gray-600 dark:text-gray-400">
                    Stock: {{ selectedProduct.stock_quantity }}
                  </span>
                </div>
                <div class="mt-2">
                  <p class="text-sm text-gray-600 dark:text-gray-400">Original Price:</p>
                  <p class="text-xl font-bold text-gray-900 dark:text-gray-100">{{ priceDisplayText }}</p>
                  <p v-if="selectedProduct.type === 'variable' && selectedProduct.variations && selectedProduct.variations.length > 0" 
                     class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    {{ selectedProduct.variations.length }} variation{{ selectedProduct.variations.length !== 1 ? 's' : '' }} available
                  </p>
                </div>
              </div>
            </div>
          </div>

          <div v-if="selectedProduct" class="p-4 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
            <div class="mb-4">
              <Label class="text-sm font-medium text-gray-700 dark:text-gray-300">Original Price</Label>
              <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ priceDisplayText }}</p>
              <p v-if="selectedProduct.type === 'variable' && selectedProduct.price_display === 'range'" 
                 class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                Flash sale will apply to the minimum price (₦{{ parseFloat(selectedProduct.price_min || 0).toFixed(2) }})
              </p>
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
            {{ form.processing ? 'Submitting...' : 'Submit for Approval' }}
          </Button>
        </CardContent>
      </Card>
    </div>
  </VendorDashboardLayout>
</template>

