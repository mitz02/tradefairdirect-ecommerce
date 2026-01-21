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

const featuredProducts = computed(() => props.products.slice(0, 3))
const otherProducts = computed(() => props.products.slice(3))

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
  <div class="space-y-8">
    <!-- Featured Products (Large Cards) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <div 
        v-for="product in featuredProducts" 
        :key="product.id"
        class="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 overflow-hidden hover:shadow-xl transition-all transform hover:-translate-y-1"
      >
        <Link :href="route('product.show', product.slug)" class="block">
          <div class="aspect-[4/3] overflow-hidden bg-gray-100 dark:bg-gray-700 relative">
            <img 
              :src="getProductImage(product)" 
              :alt="product.name"
              class="w-full h-full object-cover"
            />
            <div 
              class="absolute top-4 right-4 px-3 py-1 rounded-full text-white text-sm font-semibold"
              :style="{ backgroundColor: accentColor }"
            >
              Featured
            </div>
          </div>
          <div class="p-6">
            <h3 class="font-bold text-xl text-gray-900 dark:text-white mb-2 line-clamp-2">
              {{ product.name }}
            </h3>
            <div class="flex items-center justify-between mt-4">
              <span class="text-2xl font-bold" :style="{ color: accentColor }">
                {{ formatCurrency(product.price) }}
              </span>
              <Button 
                :style="{ backgroundColor: accentColor, borderColor: accentColor }"
                class="text-white hover:opacity-90"
                @click.prevent="(e) => addToCart(e, product)"
              >
                Add to Cart
              </Button>
            </div>
          </div>
        </Link>
      </div>
    </div>

    <!-- Other Products (Smaller Cards) -->
    <div v-if="otherProducts.length > 0" class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
      <div 
        v-for="product in otherProducts" 
        :key="product.id"
        class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden hover:shadow-md transition-shadow"
      >
        <Link :href="route('product.show', product.slug)" class="block">
          <div class="aspect-square overflow-hidden bg-gray-100 dark:bg-gray-700">
            <img 
              :src="getProductImage(product)" 
              :alt="product.name"
              class="w-full h-full object-cover hover:scale-105 transition-transform duration-300"
            />
          </div>
          <div class="p-3">
            <h4 class="font-medium text-sm text-gray-900 dark:text-white mb-1 line-clamp-2">
              {{ product.name }}
            </h4>
            <div class="flex items-center justify-between mt-2">
              <span class="text-sm font-bold" :style="{ color: accentColor }">
                {{ formatCurrency(product.price) }}
              </span>
              <Button 
                size="sm"
                :style="{ backgroundColor: accentColor, borderColor: accentColor }"
                class="text-white hover:opacity-90 text-xs px-2 py-1"
                @click.prevent="(e) => addToCart(e, product)"
              >
                Add
              </Button>
            </div>
          </div>
        </Link>
      </div>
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
</style>

