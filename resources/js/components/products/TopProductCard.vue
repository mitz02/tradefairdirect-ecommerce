<script setup>
import { computed, nextTick } from 'vue'
import { Link, usePage, router } from '@inertiajs/vue3'
import { Heart, ShoppingCart, GitCompare, Award } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

const props = defineProps({
  product: {
    type: Object,
    required: true
  },
  isFavorite: {
    type: Boolean,
    default: false
  },
  inCompare: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['cart-updated', 'favorite-toggled', 'compare-toggled'])

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN',
    minimumFractionDigits: 0
  }).format(amount || 0)
}

const getImageUrl = (images) => {
  if (!images || images.length === 0) return '/placeholder-product.jpg'
  const firstImage = Array.isArray(images) ? images[0] : images
  if (typeof firstImage === 'string') {
    if (firstImage.startsWith('http') || firstImage.startsWith('/storage/')) return firstImage
    return `/storage/${firstImage}`
  }
  if (typeof firstImage === 'object' && firstImage?.url) {
    const url = firstImage.url
    if (url.startsWith('http') || url.startsWith('/storage/')) return url
    return `/storage/${url}`
  }
  return '/placeholder-product.jpg'
}

const discountPercentage = computed(() => {
  if (props.product.type === 'variable') {
    if (props.product.price_min && props.product.price_max && props.product.price) {
      const avgPrice = (parseFloat(props.product.price_min) + parseFloat(props.product.price_max)) / 2
      if (props.product.price && avgPrice < props.product.price) {
        return Math.round(((props.product.price - avgPrice) / props.product.price) * 100)
      }
    }
    return 0
  }
  if (!props.product.sale_price || !props.product.price) return 0
  return Math.round(((props.product.price - props.product.sale_price) / props.product.price) * 100)
})

const currentPrice = computed(() => {
  if (props.product.type === 'variable') {
    return props.product.price_min || props.product.price
  }
  return props.product.sale_price || props.product.price
})

const priceDisplay = computed(() => {
  if (props.product.type === 'variable') {
    if (props.product.price_display === 'range' && props.product.price_min !== props.product.price_max) {
      return `From ${formatCurrency(props.product.price_min)}`
    }
    return formatCurrency(props.product.price_min || props.product.price)
  }
  return formatCurrency(currentPrice.value)
})

const addToCart = () => {
  const page = usePage()
  const isAuthenticated = page.props.auth?.user || page.props.auth?.buyer || page.props.admin?.user
  
  const cartUrl = isAuthenticated ? '/buyer/cart' : '/guest/cart'
  
  router.post(cartUrl, {
    product_id: props.product.id,
    quantity: 1
  }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: (responsePage) => {
      const newCartCount = responsePage.props.cartCount || 1
      emit('cart-updated', newCartCount)
      
      // Show success toast
      nextTick(() => {
        toast.success('Item added to cart!', {
          description: `${props.product.name} has been added to your cart`,
          duration: 3000,
        })
      })
    },
    onError: (errors) => {
      nextTick(() => {
        toast.error('Failed to add item to cart', {
          description: errors.product?.[0] || 'Please try again',
          duration: 3000,
        })
      })
    }
  })
}
</script>

<template>
  <div class="group relative bg-gradient-to-br from-yellow-50 to-orange-50 rounded-xl shadow-md hover:shadow-xl transition-all duration-300 overflow-hidden border-2 border-yellow-200">
    <!-- Top Product Badge -->
    <div class="absolute top-2 left-2 z-10 bg-gradient-to-r from-yellow-400 to-orange-500 text-white px-3 py-1 rounded-full text-xs font-bold flex items-center gap-1 shadow-lg">
      <Award class="h-3 w-3" />
      TOP
    </div>
    
    <!-- Discount Badge -->
    <div v-if="discountPercentage > 0" class="absolute top-2 right-2 z-10 bg-red-500 text-white px-2 py-1 rounded-full text-xs font-bold shadow-lg">
      -{{ discountPercentage }}%
    </div>

    <!-- Product Image -->
    <Link :href="`/products/${product.slug || product.id}`" class="block relative overflow-hidden bg-white aspect-square">
      <img
        :src="getImageUrl(product.images)"
        :alt="product.name"
        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
      />
      <!-- Quick Actions Overlay -->
      <div class="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent opacity-0 group-hover:opacity-100 transition-all duration-300 flex items-end justify-center gap-2 pb-3">
        <button
          @click.stop="$emit('favorite-toggled', { productId: product.id, isFavorite: !isFavorite })"
          :class="['p-2 rounded-full bg-white shadow-lg', isFavorite ? 'text-red-500' : 'text-gray-600']"
        >
          <Heart :class="['h-4 w-4', isFavorite ? 'fill-current' : '']" />
        </button>
        <button
          @click.stop="$emit('compare-toggled', { productId: product.id, inCompare: !inCompare })"
          :class="['p-2 rounded-full bg-white shadow-lg', inCompare ? 'text-blue-500' : 'text-gray-600']"
        >
          <GitCompare :class="['h-4 w-4', inCompare ? 'fill-current' : '']" />
        </button>
      </div>
    </Link>

    <!-- Product Info -->
    <div class="p-4 bg-white">
      <Link :href="`/products/${product.slug || product.id}`" class="block">
        <h3 class="font-bold text-base text-gray-900 line-clamp-2 mb-2 group-hover:text-orange-500 transition-colors">
          {{ product.name }}
        </h3>
      </Link>
      
      <!-- Price -->
      <div class="flex items-baseline gap-2 mb-3">
        <span class="text-xl font-bold text-orange-600">{{ priceDisplay }}</span>
        <span v-if="product.type === 'variable' && product.price_max && product.price_min !== product.price_max" class="text-sm text-gray-500">
          - {{ formatCurrency(product.price_max) }}
        </span>
        <span v-if="product.type !== 'variable' && product.sale_price && product.price" class="text-sm text-gray-500 line-through">
          {{ formatCurrency(product.price) }}
        </span>
      </div>

      <!-- Product Type Badge -->
      <div class="flex items-center gap-2 mb-3">
        <span v-if="product.is_virtual" class="text-xs bg-blue-100 text-blue-800 px-2 py-0.5 rounded font-medium">
          Digital
        </span>
        <span v-if="product.type === 'variable'" class="text-xs bg-purple-100 text-purple-800 px-2 py-0.5 rounded font-medium">
          Variable
        </span>
        <span v-if="!product.is_virtual && product.stock_quantity <= 0" class="text-xs text-red-600 font-medium">
          Out of Stock
        </span>
      </div>

      <!-- Vendor -->
      <p class="text-xs text-gray-600 mb-3 font-medium">{{ product.vendor?.store_name || 'N/A' }}</p>

      <!-- Add to Cart Button -->
      <button
        @click.stop="addToCart"
        class="w-full bg-gradient-to-r from-orange-500 to-yellow-500 hover:from-orange-600 hover:to-yellow-600 text-white py-2.5 rounded-lg text-sm font-bold transition-all shadow-md hover:shadow-lg flex items-center justify-center gap-2"
      >
        <ShoppingCart class="h-4 w-4" />
        Add to Cart
      </button>
    </div>
  </div>
</template>

