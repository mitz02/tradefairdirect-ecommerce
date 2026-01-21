<script setup>
import { computed, ref, nextTick } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { Heart, ShoppingCart, GitCompare, Star, Eye } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import QuickViewModal from './QuickViewModal.vue'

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
  },
  inCart: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['cart-updated', 'favorite-toggled', 'compare-toggled'])

const page = usePage()
const localIsFavorite = ref(props.isFavorite)
const localInCompare = ref(props.inCompare)
const localInCart = ref(props.inCart)

// Watch prop changes
import { watch } from 'vue'
watch(() => props.isFavorite, (newVal) => {
  localIsFavorite.value = newVal
})
watch(() => props.inCompare, (newVal) => {
  localInCompare.value = newVal
})
watch(() => props.inCart, (newVal) => {
  localInCart.value = newVal
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const getImageUrl = (images) => {
  if (!images || images.length === 0) {
    return '/placeholder-product.jpg'
  }
  const firstImage = Array.isArray(images) ? images[0] : images
  if (typeof firstImage === 'string') {
    // If already starts with http or /storage/, use as is
    if (firstImage.startsWith('http') || firstImage.startsWith('/storage/')) {
      return firstImage
    }
    // If it's a relative path without /storage/, add it
    return `/storage/${firstImage}`
  }
  // If it's an object with url property
  if (typeof firstImage === 'object' && firstImage !== null && firstImage.url) {
    const url = firstImage.url
    if (url.startsWith('http') || url.startsWith('/storage/')) {
      return url
    }
    return `/storage/${url}`
  }
  return '/placeholder-product.jpg'
}

const addToCart = (e) => {
  e.preventDefault()
  e.stopPropagation()
  
  // Check if user is authenticated (any role can purchase)
  const isAuthenticated = page.props.auth?.user || page.props.auth?.buyer || page.props.admin?.user
  
  if (!localInCart.value) {
    const cartUrl = isAuthenticated ? '/buyer/cart' : '/guest/cart'
    
    router.post(cartUrl, {
      product_id: props.product.id,
      quantity: 1
    }, {
      preserveScroll: true,
      preserveState: true,
      onSuccess: (responsePage) => {
        localInCart.value = true
        const newCartCount = responsePage.props.cartCount || (responsePage.props.cartCount === 0 ? 0 : (responsePage.props.cartCount || 1))
        emit('cart-updated', newCartCount)
        
        // Show success toast
        nextTick(() => {
          toast.success('Item added to cart!', {
            description: `${props.product.name} has been added to your cart`,
            duration: 3000,
          })
        })
        
        // If guest, redirect to guest cart
        if (!isAuthenticated) {
          router.visit('/guest/cart')
        }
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
  } else {
    const cartUrl = isAuthenticated ? '/buyer/cart' : '/guest/cart'
    router.visit(cartUrl)
  }
}

const toggleFavorite = (e) => {
  e.preventDefault()
  e.stopPropagation()
  
  const oldState = localIsFavorite.value
  // Optimistic update
  localIsFavorite.value = !oldState
  
  router.post('/buyer/favorites/toggle', {
    product_id: props.product.id
  }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      // Reload favoriteIds and favoriteCount from server
      router.reload({
        only: ['favoriteIds', 'favoriteCount'],
        preserveScroll: true,
        onSuccess: (page) => {
          // Update local state from server
          if (page.props.favoriteIds) {
            localIsFavorite.value = page.props.favoriteIds.includes(props.product.id)
          }
          
          // Update parent component
          emit('favorite-toggled', {
            productId: props.product.id,
            isFavorite: localIsFavorite.value,
            favoriteIds: page.props.favoriteIds || [],
            favoriteCount: page.props.favoriteCount || 0,
          })
        }
      })
    },
    onError: () => {
      // Revert on error
      localIsFavorite.value = oldState
    }
  })
}

const toggleCompare = (e) => {
  e.preventDefault()
  e.stopPropagation()
  
  const oldState = localInCompare.value
  // Optimistic update
  localInCompare.value = !oldState
  
  router.post('/buyer/compare/toggle', {
    product_id: props.product.id
  }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      // Reload compareIds from server
      router.reload({
        only: ['compareIds'],
        preserveScroll: true,
        onSuccess: (page) => {
          // Update local state from server
          if (page.props.compareIds) {
            localInCompare.value = page.props.compareIds.includes(props.product.id)
          }
          
          // Update parent component
          emit('compare-toggled', {
            productId: props.product.id,
            inCompare: localInCompare.value,
            compareIds: page.props.compareIds || [],
          })
        }
      })
    },
    onError: (errors) => {
      // Revert on error
      localInCompare.value = oldState
      if (errors.message) {
        alert(errors.message)
      }
    }
  })
}

const discountPercentage = computed(() => {
  if (props.product.sale_price && props.product.price) {
    return Math.round(((props.product.price - props.product.sale_price) / props.product.price) * 100)
  }
  return 0
})

const showQuickView = ref(false)

const openQuickView = (e) => {
  e.preventDefault()
  e.stopPropagation()
  showQuickView.value = true
}

const closeQuickView = () => {
  showQuickView.value = false
}
</script>

<template>
  <Link
    :href="`/products/${product.slug}`"
    class="bg-white rounded-lg shadow-sm hover:shadow-lg transition-shadow overflow-hidden group block"
  >
    <div class="relative h-48 overflow-hidden">
      <img
        :src="getImageUrl(product.images)"
        :alt="product.name"
        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
      />
      <div
        v-if="discountPercentage > 0"
        class="absolute top-2 left-2 bg-red-500 text-white text-xs px-2 py-1 rounded font-semibold z-10"
      >
        -{{ discountPercentage }}%
      </div>
      <!-- Top Right Hover Buttons -->
      <div class="absolute top-2 right-2 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity z-20">
        <button
          @click="addToCart"
          :class="[
            'bg-white p-2 rounded-full shadow-md hover:bg-orange-500 hover:text-white transition-colors',
            localInCart && 'bg-orange-500 text-white'
          ]"
          :title="localInCart ? 'View Cart' : 'Add to Cart'"
        >
          <ShoppingCart :size="16" />
        </button>
        <button
          @click="toggleFavorite"
          :class="[
            'bg-white p-2 rounded-full shadow-md hover:bg-red-500 hover:text-white transition-colors',
            localIsFavorite && 'bg-red-500 text-white'
          ]"
          :title="localIsFavorite ? 'Remove from Favorites' : 'Add to Favorites'"
        >
          <Heart :size="16" :fill="localIsFavorite ? 'currentColor' : 'none'" />
        </button>
        <button
          @click="openQuickView"
          class="bg-white p-2 rounded-full shadow-md hover:bg-blue-500 hover:text-white transition-colors"
          title="Quick View"
        >
          <Eye :size="16" />
        </button>
      </div>
      <!-- Bottom Center Buttons (Keep for backward compatibility) -->
      <div class="absolute bottom-2 left-0 right-0 flex justify-center gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
        <button
          @click="addToCart"
          :class="[
            'bg-white p-2 rounded-full shadow-md hover:bg-orange-500 hover:text-white transition-colors',
            localInCart && 'bg-orange-500 text-white'
          ]"
          :title="localInCart ? 'View Cart' : 'Add to Cart'"
        >
          <ShoppingCart :size="16" />
        </button>
        <button
          @click="toggleFavorite"
          :class="[
            'bg-white p-2 rounded-full shadow-md hover:bg-red-500 hover:text-white transition-colors',
            localIsFavorite && 'bg-red-500 text-white'
          ]"
          :title="localIsFavorite ? 'Remove from Favorites' : 'Add to Favorites'"
        >
          <Heart :size="16" :fill="localIsFavorite ? 'currentColor' : 'none'" />
        </button>
        <button
          @click="toggleCompare"
          :class="[
            'bg-white p-2 rounded-full shadow-md hover:bg-blue-500 hover:text-white transition-colors',
            localInCompare && 'bg-blue-500 text-white'
          ]"
          :title="localInCompare ? 'Remove from Compare' : 'Add to Compare'"
        >
          <GitCompare :size="16" />
        </button>
      </div>
    </div>
    <div class="p-4">
      <h4 class="text-sm font-medium mb-2 line-clamp-2 text-gray-900 dark:text-white">
        {{ product.name }}
      </h4>
      <p class="text-xs text-gray-500 mb-2">{{ product.vendor?.store_name || 'N/A' }}</p>
      <!-- Rating -->
      <div v-if="product.average_rating && product.average_rating > 0" class="flex items-center gap-1 mb-2">
        <div class="flex items-center">
          <Star
            v-for="i in 5"
            :key="i"
            :class="[
              'h-3 w-3',
              i <= Math.round(product.average_rating)
                ? 'text-yellow-400 fill-yellow-400'
                : 'text-gray-300'
            ]"
          />
        </div>
        <span class="text-xs text-gray-600 dark:text-gray-400">
          {{ product.average_rating.toFixed(1) }} ({{ product.total_reviews || 0 }})
        </span>
      </div>
      <div class="flex items-center gap-2">
        <span class="text-orange-500 font-bold">{{ formatCurrency(product.sale_price || product.price) }}</span>
        <span
          v-if="product.sale_price && product.price > product.sale_price"
          class="text-gray-400 text-xs line-through"
        >
          {{ formatCurrency(product.price) }}
        </span>
      </div>
      <div v-if="product.stock_quantity <= 0" class="mt-2 text-xs text-red-500">
        Out of Stock
      </div>
    </div>
    
    <!-- Quick View Modal -->
    <QuickViewModal
      v-if="showQuickView"
      :product-id="product.id"
      :product-slug="product.slug"
      @close="closeQuickView"
      @cart-updated="(count) => { emit('cart-updated', count); localInCart = true }"
      @favorite-toggled="(data) => { emit('favorite-toggled', data); localIsFavorite = data.isFavorite }"
    />
  </Link>
</template>

