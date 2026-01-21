<script setup>
import { computed } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'
import Button from "@/components/ui/button.vue"

const page = usePage()

const route = (name, params = {}) => {
  const routes = {
    'product.show': (slug) => `/products/${slug}`
  }
  if (typeof routes[name] === 'function') {
    return routes[name](params)
  }
  return routes[name] || '#'
}

const addToCart = (e, product) => {
  e.preventDefault()
  e.stopPropagation()
  
  const isAuthenticated = page.props.auth?.user || page.props.auth?.buyer
  const cartUrl = isAuthenticated ? '/buyer/cart' : '/guest/cart'
  
  router.post(cartUrl, {
    product_id: product.id,
    quantity: 1
  }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      toast.success('Item added to cart!', {
        description: `${product.name} has been added to your cart`,
        duration: 3000,
      })
    },
    onError: (errors) => {
      toast.error('Failed to add item to cart', {
        description: errors.product?.[0] || 'Please try again',
        duration: 3000,
      })
    }
  })
}

const props = defineProps({
  products: {
    type: Array,
    required: true
  },
  accentColor: {
    type: String,
    default: '#F68B1E'
  }
})

// Create variable heights for masonry effect
const getProductHeight = (index) => {
  const heights = ['h-64', 'h-80', 'h-72', 'h-96', 'h-64', 'h-80']
  return heights[index % heights.length]
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const getProductImage = (product) => {
  if (product.images && Array.isArray(product.images) && product.images.length > 0) {
    const firstImage = product.images[0]
    if (typeof firstImage === 'string') {
      return firstImage.startsWith('http') || firstImage.startsWith('/') ? firstImage : `/storage/${firstImage}`
    }
    if (firstImage && typeof firstImage === 'object' && firstImage.url) {
      const url = firstImage.url
      return url.startsWith('http') || url.startsWith('/') ? url : `/storage/${url}`
    }
  }
  return '/images/placeholder-product.png'
}
</script>

<template>
  <div class="columns-1 sm:columns-2 md:columns-3 lg:columns-4 gap-4 space-y-4">
    <div 
      v-for="(product, index) in products" 
      :key="product.id"
      :class="[
        'break-inside-avoid bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden hover:shadow-lg transition-all group',
        getProductHeight(index)
      ]"
    >
      <Link :href="route('product.show', product.slug)" class="block h-full flex flex-col">
        <div class="relative overflow-hidden bg-gray-100 dark:bg-gray-700 flex-1">
          <img 
            :src="getProductImage(product)" 
            :alt="product.name"
            class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
          />
          <div 
            class="absolute top-2 right-2 px-2 py-1 rounded text-white text-xs font-semibold opacity-0 group-hover:opacity-100 transition-opacity"
            :style="{ backgroundColor: accentColor }"
          >
            View
          </div>
        </div>
        <div class="p-4">
          <h3 class="font-semibold text-gray-900 dark:text-white mb-2 line-clamp-2 text-sm">
            {{ product.name }}
          </h3>
          <div class="flex items-center justify-between">
            <span class="text-base font-bold" :style="{ color: accentColor }">
              {{ formatCurrency(product.price) }}
            </span>
            <Button 
              size="sm"
              :style="{ backgroundColor: accentColor, borderColor: accentColor }"
              class="text-white hover:opacity-90 text-xs"
              @click.prevent="(e) => addToCart(e, product)"
            >
              Add
            </Button>
          </div>
        </div>
      </Link>
    </div>
  </div>
</template>

<style scoped>
.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.break-inside-avoid {
  break-inside: avoid;
  page-break-inside: avoid;
}
</style>

