<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { X, ShoppingCart, Heart, Star, Plus, Minus, Loader2 } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import { Link } from '@inertiajs/vue3'

const props = defineProps({
  productId: {
    type: Number,
    required: true
  },
  productSlug: {
    type: String,
    required: true
  }
})

const emit = defineEmits(['close', 'cart-updated', 'favorite-toggled'])

const page = usePage()
const loading = ref(true)
const product = ref(null)
const selectedImageIndex = ref(0)
const quantity = ref(1)
const selectedVariation = ref(null)
const selectedAttributes = ref({})
const isAddingToCart = ref(false)
const isFavorite = ref(false)
const inCart = ref(false)

// Fetch product details
const fetchProduct = async () => {
  loading.value = true
  try {
    const response = await fetch(`/products/${props.productSlug}/quick-view`, {
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      }
    })
    
    if (response.ok) {
      const data = await response.json()
      product.value = data.product
      
      // Check if in cart
      inCart.value = data.inCart || false
      isFavorite.value = data.isFavorite || false
      
      // For variable products, set default variation
      if (product.value?.type === 'variable' && product.value?.variations?.length > 0) {
        const variationsWithPrices = product.value.variations
          .filter(v => v.stock_quantity > 0)
          .map(v => ({
            variation: v,
            price: Number(v.sale_price && v.sale_price > 0 ? v.sale_price : v.price) || 0
          }))
          .sort((a, b) => a.price - b.price)
        
        if (variationsWithPrices.length > 0) {
          const cheapestVariation = variationsWithPrices[0].variation
          selectedVariation.value = cheapestVariation
          if (cheapestVariation.attributes) {
            selectedAttributes.value = { ...cheapestVariation.attributes }
          }
        }
      }
    }
  } catch (error) {
    console.error('Error fetching product:', error)
    toast.error('Failed to load product details')
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchProduct()
  document.body.style.overflow = 'hidden'
})

// Cleanup on unmount
import { onBeforeUnmount } from 'vue'
onBeforeUnmount(() => {
  document.body.style.overflow = 'auto'
})

// Close modal on escape key
const handleEscape = (e) => {
  if (e.key === 'Escape') {
    emit('close')
  }
}

onMounted(() => {
  window.addEventListener('keydown', handleEscape)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleEscape)
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const getImageUrl = (images, index = 0) => {
  if (!images || images.length === 0) {
    return '/placeholder-product.jpg'
  }
  const img = images[index] || images[0]
  if (typeof img === 'string') {
    if (img.startsWith('http') || img.startsWith('/storage/')) {
      return img
    }
    return `/storage/${img}`
  }
  if (typeof img === 'object' && img !== null && img.url) {
    const url = img.url
    if (url.startsWith('http') || url.startsWith('/storage/')) {
      return url
    }
    return `/storage/${url}`
  }
  return '/placeholder-product.jpg'
}

// Flash sale handling
const isFlashSale = computed(() => {
  if (!product.value?.flash_sale) return false
  const flashSale = product.value.flash_sale
  if (!flashSale.end_time_timestamp) return false
  
  const endTime = Number(flashSale.end_time_timestamp)
  if (!endTime || endTime <= 0) return false
  
  const now = Date.now()
  if (endTime <= now) return false
  
  if (flashSale.start_time) {
    try {
      const startTime = new Date(flashSale.start_time).getTime()
      if (!isNaN(startTime) && startTime > now) {
        return false
      }
    } catch (e) {}
  }
  
  return true
})

const nowMs = ref(Date.now())
let countdownInterval = null

onMounted(() => {
  if (product.value?.flash_sale) {
    countdownInterval = setInterval(() => {
      nowMs.value = Date.now()
    }, 1000)
  }
})

onBeforeUnmount(() => {
  if (countdownInterval) {
    clearInterval(countdownInterval)
  }
})

const flashSaleTimeRemaining = computed(() => {
  if (!isFlashSale.value || !product.value?.flash_sale?.end_time_timestamp) {
    return null
  }
  
  const endTime = Number(product.value.flash_sale.end_time_timestamp)
  const remaining = Math.max(0, endTime - nowMs.value)
  
  if (remaining <= 0) return null
  
  const days = Math.floor(remaining / (1000 * 60 * 60 * 24))
  const hours = Math.floor((remaining % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60))
  const minutes = Math.floor((remaining % (1000 * 60 * 60)) / (1000 * 60))
  const seconds = Math.floor((remaining % (1000 * 60)) / 1000)
  
  return { days, hours, minutes, seconds }
})

// Price calculations
const currentPrice = computed(() => {
  if (isFlashSale.value && product.value?.flash_sale?.flash_sale_price) {
    return Number(product.value.flash_sale.flash_sale_price)
  }
  
  if (selectedVariation.value) {
    return Number(selectedVariation.value.sale_price || selectedVariation.value.price)
  }
  
  return Number(product.value?.sale_price || product.value?.price || 0)
})

const originalPrice = computed(() => {
  if (isFlashSale.value && product.value?.flash_sale?.original_price) {
    return Number(product.value.flash_sale.original_price)
  }
  
  if (selectedVariation.value) {
    return Number(selectedVariation.value.price)
  }
  
  return Number(product.value?.price || 0)
})

const discountPercentage = computed(() => {
  if (isFlashSale.value && product.value?.flash_sale?.discount_percentage) {
    return Math.round(Number(product.value.flash_sale.discount_percentage) || 0)
  }
  
  const current = currentPrice.value
  const original = originalPrice.value
  if (original > current && original > 0) {
    return Math.round(((original - current) / original) * 100)
  }
  
  return 0
})

// Stock handling
const stockQuantity = computed(() => {
  if (isFlashSale.value && product.value?.flash_sale) {
    return product.value.flash_sale.quantity_remaining || 0
  }
  
  return selectedVariation.value?.stock_quantity ?? product.value?.stock_quantity ?? 0
})

// Variation selection
const selectAttribute = (attrName, attrValue) => {
  selectedAttributes.value[attrName] = attrValue
  
  // Find matching variation
  if (product.value?.variations) {
    const matchingVariation = product.value.variations.find(variation => {
      const attrs = variation.attributes || {}
      return Object.keys(selectedAttributes.value).every(key => {
        return attrs[key] === selectedAttributes.value[key]
      })
    })
    
    selectedVariation.value = matchingVariation || null
  }
}

const isAttributeSelected = (attrName, attrValue) => {
  return selectedAttributes.value[attrName] === attrValue
}

// Quantity controls
const increaseQuantity = () => {
  if (quantity.value < stockQuantity.value) {
    quantity.value++
  }
}

const decreaseQuantity = () => {
  if (quantity.value > 1) {
    quantity.value--
  }
}

// Add to cart
const addToCart = () => {
  if (!product.value) return
  
  // Validate variable products
  if (product.value.type === 'variable' && !selectedVariation.value) {
    toast.error('Please select all options before adding to cart.')
    return
  }
  
  // Check stock
  if (stockQuantity.value <= 0) {
    toast.error('This product is out of stock.')
    return
  }
  
  // Check flash sale quantity
  if (isFlashSale.value && product.value.flash_sale) {
    const remaining = product.value.flash_sale.quantity_remaining
    if (remaining <= 0) {
      toast.error('Flash sale quantity has been exhausted.')
      return
    }
    if (quantity.value > remaining) {
      toast.error(`Only ${remaining} item(s) available in flash sale.`)
      return
    }
  }
  
  // Check quantity vs stock
  if (quantity.value > stockQuantity.value) {
    toast.error(`Only ${stockQuantity.value} item(s) available.`)
    return
  }
  
  isAddingToCart.value = true
  
  const isAuth = page.props.auth?.user || page.props.auth?.buyer || page.props.admin?.user
  const cartUrl = isAuth ? '/buyer/cart' : '/guest/cart'
  
  router.post(cartUrl, {
    product_id: product.value.id,
    variation_id: selectedVariation.value?.id || null,
    quantity: quantity.value,
    flash_sale_product_id: isFlashSale.value ? product.value.flash_sale?.id : null
  }, {
    preserveScroll: true,
    onSuccess: () => {
      inCart.value = true
      toast.success('Added to cart!', {
        description: `${product.value.name} added successfully${isFlashSale.value ? ' (Flash Sale)' : ''}`,
        duration: 3000
      })
      emit('cart-updated')
    },
    onError: (errors) => {
      toast.error('Failed to add to cart', {
        description: errors.product?.[0] || errors.message || 'Please try again',
        duration: 3000
      })
    },
    onFinish: () => {
      isAddingToCart.value = false
    }
  })
}

// Toggle favorite
const toggleFavorite = () => {
  if (!product.value) return
  
  router.post('/buyer/favorites/toggle', {
    product_id: product.value.id
  }, {
    preserveScroll: true,
    onSuccess: () => {
      isFavorite.value = !isFavorite.value
      toast.success(isFavorite.value ? 'Added to favorites' : 'Removed from favorites')
      emit('favorite-toggled', {
        productId: product.value.id,
        isFavorite: isFavorite.value
      })
    }
  })
}

const closeModal = () => {
  emit('close')
}
</script>

<template>
  <div
    class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4"
    @click.self="closeModal"
  >
    <div
      class="bg-white rounded-lg max-w-5xl w-full max-h-[90vh] overflow-y-auto relative"
      @click.stop
    >
      <!-- Close Button -->
      <button
        @click="closeModal"
        class="absolute top-4 right-4 z-10 bg-white rounded-full p-2 shadow-md hover:bg-gray-100 transition-colors"
      >
        <X :size="20" />
      </button>

      <!-- Loading State -->
      <div v-if="loading" class="p-12 flex items-center justify-center bg-black/30">
        <Loader2 class="w-8 h-8 animate-spin text-orange-500" />
      </div>

      <!-- Product Content -->
      <div v-else-if="product" class="grid grid-cols-1 md:grid-cols-2 gap-6 p-6">
        <!-- Left: Images -->
        <div class="space-y-4">
          <!-- Main Image -->
          <div class="aspect-square bg-gray-100 rounded-lg overflow-hidden">
            <img
              :src="getImageUrl(product.images, selectedImageIndex)"
              :alt="product.name"
              class="w-full h-full object-cover"
            />
          </div>
          
          <!-- Thumbnail Images -->
          <div v-if="product.images && product.images.length > 1" class="flex gap-2 overflow-x-auto">
            <button
              v-for="(img, idx) in product.images"
              :key="idx"
              @click="selectedImageIndex = idx"
              :class="[
                'flex-shrink-0 w-20 h-20 rounded border-2 overflow-hidden',
                selectedImageIndex === idx ? 'border-orange-500' : 'border-gray-200'
              ]"
            >
              <img
                :src="getImageUrl([img])"
                :alt="`${product.name} ${idx + 1}`"
                class="w-full h-full object-cover"
              />
            </button>
          </div>
        </div>

        <!-- Right: Product Info -->
        <div class="space-y-4">
          <!-- Product Name -->
          <h2 class="text-2xl font-bold text-gray-900">{{ product.name }}</h2>
          
          <!-- Vendor -->
          <p class="text-sm text-gray-600">{{ product.vendor?.store_name || 'N/A' }}</p>
          
          <!-- Rating -->
          <div v-if="product.average_rating && product.average_rating > 0" class="flex items-center gap-2">
            <div class="flex items-center">
              <Star
                v-for="i in 5"
                :key="i"
                :class="[
                  'h-4 w-4',
                  i <= Math.round(product.average_rating)
                    ? 'text-yellow-400 fill-yellow-400'
                    : 'text-gray-300'
                ]"
              />
            </div>
            <span class="text-sm text-gray-600">
              {{ product.average_rating.toFixed(1) }} ({{ product.total_reviews || 0 }} reviews)
            </span>
          </div>

          <!-- Flash Sale Timer -->
          <div v-if="isFlashSale && flashSaleTimeRemaining" class="bg-red-50 border border-red-200 rounded-lg p-4">
            <p class="text-sm font-semibold text-red-700 mb-2">Flash Sale Ends In:</p>
            <div class="flex gap-2 text-sm">
              <div class="bg-white px-3 py-1 rounded font-bold">{{ String(flashSaleTimeRemaining.days).padStart(2, '0') }}d</div>
              <div class="bg-white px-3 py-1 rounded font-bold">{{ String(flashSaleTimeRemaining.hours).padStart(2, '0') }}h</div>
              <div class="bg-white px-3 py-1 rounded font-bold">{{ String(flashSaleTimeRemaining.minutes).padStart(2, '0') }}m</div>
              <div class="bg-white px-3 py-1 rounded font-bold">{{ String(flashSaleTimeRemaining.seconds).padStart(2, '0') }}s</div>
            </div>
            <p class="text-xs text-red-600 mt-2">
              Only {{ product.flash_sale.quantity_remaining }} left!
            </p>
          </div>

          <!-- Price -->
          <div class="space-y-2">
            <div class="flex items-center gap-3">
              <span class="text-3xl font-bold text-orange-500">{{ formatCurrency(currentPrice) }}</span>
              <span
                v-if="originalPrice > currentPrice"
                class="text-lg text-gray-400 line-through"
              >
                {{ formatCurrency(originalPrice) }}
              </span>
              <span
                v-if="discountPercentage > 0"
                class="bg-red-500 text-white text-xs px-2 py-1 rounded font-semibold"
              >
                -{{ discountPercentage }}%
              </span>
            </div>
            
            <!-- Variable Product Price Range -->
            <p
              v-if="product.type === 'variable' && !selectedVariation"
              class="text-sm text-gray-600"
            >
              Select options to see price
            </p>
          </div>

          <!-- Product Type Badge -->
          <div class="flex gap-2">
            <span
              :class="[
                'px-3 py-1 rounded-full text-xs font-semibold',
                product.type === 'variable' ? 'bg-orange-100 text-orange-800' :
                product.type === 'virtual' ? 'bg-purple-100 text-purple-800' :
                'bg-gray-100 text-gray-800'
              ]"
            >
              {{ product.type === 'variable' ? 'Variable' : product.type === 'virtual' ? 'Virtual' : 'Simple' }}
            </span>
            <span
              v-if="isFlashSale"
              class="px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800"
            >
              Flash Sale
            </span>
          </div>

          <!-- Short Description -->
          <p v-if="product.short_description" class="text-gray-600">
            {{ product.short_description }}
          </p>

          <!-- Variable Product Attributes -->
          <div v-if="product.type === 'variable' && product.attributes" class="space-y-4">
            <div
              v-for="(options, attrName) in product.attributes"
              :key="attrName"
              class="space-y-2"
            >
              <label class="text-sm font-semibold text-gray-700 capitalize">
                {{ attrName.replace('_', ' ') }}:
              </label>
              <div class="flex flex-wrap gap-2">
                <button
                  v-for="option in options"
                  :key="option"
                  @click="selectAttribute(attrName, option)"
                  :class="[
                    'px-4 py-2 rounded border-2 text-sm transition-colors',
                    isAttributeSelected(attrName, option)
                      ? 'border-orange-500 bg-orange-50 text-orange-700 font-semibold'
                      : 'border-gray-200 hover:border-gray-300'
                  ]"
                >
                  {{ option }}
                </button>
              </div>
            </div>
            
            <!-- Selected Variation Info -->
            <div v-if="selectedVariation" class="bg-gray-50 p-3 rounded">
              <p class="text-sm text-gray-600">
                <span class="font-semibold">Selected:</span>
                {{ Object.values(selectedAttributes).join(', ') }}
              </p>
              <p class="text-sm text-gray-600 mt-1">
                Stock: {{ selectedVariation.stock_quantity }} available
              </p>
            </div>
            <div v-else-if="Object.keys(selectedAttributes).length > 0" class="bg-yellow-50 p-3 rounded">
              <p class="text-sm text-yellow-800">
                Please select all options to see availability
              </p>
            </div>
          </div>

          <!-- Stock Status -->
          <div v-if="stockQuantity > 0" class="text-sm text-green-600 font-semibold">
            In Stock ({{ stockQuantity }} available)
          </div>
          <div v-else class="text-sm text-red-600 font-semibold">
            Out of Stock
          </div>

          <!-- Quantity & Add to Cart -->
          <div class="flex items-center gap-4 pt-4 border-t">
            <div class="flex items-center gap-2">
              <label class="text-sm font-semibold">Quantity:</label>
              <div class="flex items-center border rounded">
                <button
                  @click="decreaseQuantity"
                  :disabled="quantity <= 1"
                  class="p-2 hover:bg-gray-100 disabled:opacity-50"
                >
                  <Minus :size="16" />
                </button>
                <input
                  v-model.number="quantity"
                  type="number"
                  min="1"
                  :max="stockQuantity"
                  class="w-16 text-center border-x py-2"
                />
                <button
                  @click="increaseQuantity"
                  :disabled="quantity >= stockQuantity"
                  class="p-2 hover:bg-gray-100 disabled:opacity-50"
                >
                  <Plus :size="16" />
                </button>
              </div>
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="flex gap-3 pt-4">
            <button
              @click="addToCart"
              :disabled="isAddingToCart || stockQuantity <= 0 || (product.type === 'variable' && !selectedVariation)"
              class="flex-1 bg-orange-500 text-white px-6 py-3 rounded-lg font-semibold hover:bg-orange-600 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
            >
              <ShoppingCart v-if="!isAddingToCart" :size="20" />
              <Loader2 v-else class="w-5 h-5 animate-spin" />
              {{ isAddingToCart ? 'Adding...' : (inCart ? 'View Cart' : 'Add to Cart') }}
            </button>
            <button
              @click="toggleFavorite"
              :class="[
                'p-3 rounded-lg border-2 transition-colors',
                isFavorite
                  ? 'bg-red-50 border-red-500 text-red-600'
                  : 'border-gray-300 hover:border-red-500'
              ]"
            >
              <Heart :size="20" :fill="isFavorite ? 'currentColor' : 'none'" />
            </button>
          </div>

          <!-- View Full Details Link -->
          <Link
            :href="`/products/${product.slug}`"
            class="block text-center text-orange-500 hover:text-orange-600 font-semibold pt-2"
          >
            View Full Product Details →
          </Link>
        </div>
      </div>
    </div>
  </div>
</template>

