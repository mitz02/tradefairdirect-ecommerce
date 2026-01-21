<script setup>
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { Clock, ShoppingCart, Eye, Package, Calendar } from 'lucide-vue-next'
import { toast } from "sonner"

const props = defineProps({
  products: {
    type: Object,
    default: () => ({ data: [], links: [], meta: {} })
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(amount || 0)
}

const getProductImage = (product) => {
  if (product.image) {
    if (product.image.startsWith('http') || product.image.startsWith('/storage/')) {
      return product.image
    }
    return '/storage/' + product.image
  }
  return '/placeholder-product.jpg'
}

const getProductPrice = (product) => {
  // Always show the minimum price (smallest price)
  if (product.price_data && product.price_data.min) {
    return formatCurrency(product.price_data.min)
  }
  
  // For variable products without price_data, calculate from variations
  if (product.type === 'variable' && product.variations && product.variations.length > 0) {
    const prices = product.variations
      .map(v => v.sale_price ?? v.price)
      .filter(p => p != null)
      .sort((a, b) => a - b)
    
    if (prices.length > 0) {
      return formatCurrency(prices[0])
    }
  }
  
  // Fallback to sale_price or price
  return formatCurrency(product.sale_price || product.price)
}

const addToCart = (product, e) => {
  e.preventDefault()
  e.stopPropagation()
  
  router.post('/buyer/cart', {
    product_id: product.id,
    quantity: 1
  }, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Product added to cart')
    },
    onError: () => {
      toast.error('Failed to add product to cart')
    }
  })
}

const formatDate = (dateString) => {
  const date = new Date(dateString)
  const now = new Date()
  const diffMs = now - date
  const diffMins = Math.floor(diffMs / 60000)
  const diffHours = Math.floor(diffMs / 3600000)
  
  if (diffMins < 1) return 'Just now'
  if (diffMins < 60) return `${diffMins} minute${diffMins > 1 ? 's' : ''} ago`
  if (diffHours < 24) return `${diffHours} hour${diffHours > 1 ? 's' : ''} ago`
  return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })
}

const isInStock = (product) => {
  if (!product.manage_stock) return true
  return (product.stock_quantity || 0) > 0
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="w-full p-3 sm:p-4 lg:p-5 xl:p-6 min-h-screen">
      <!-- Breadcrumbs -->
      <div class="mb-3 flex items-center justify-between">
        <div class="text-xs sm:text-sm text-gray-600 dark:text-gray-400">
          <span class="font-medium text-gray-900 dark:text-gray-100">tradefair-direct.ng</span> > History
        </div>
      </div>

      <!-- Header -->
      <div class="mb-4 sm:mb-5 relative">
        <div class="absolute top-0 right-0 w-32 sm:w-40 h-32 sm:h-40 bg-orange-200/20 dark:bg-orange-500/10 rounded-full blur-3xl -mr-16 sm:-mr-20 -mt-16 sm:-mt-20"></div>
        <div class="relative z-10">
          <div class="flex items-center justify-between mb-1">
            <div>
              <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-gray-900 dark:text-gray-50 mb-1 bg-gradient-to-r from-orange-600 to-red-600 bg-clip-text text-transparent">
                Browsing History
              </h1>
              <p class="text-gray-600 dark:text-gray-400 text-sm sm:text-base">Products you've viewed today</p>
            </div>
            <div class="flex items-center gap-2 px-3 py-1.5 bg-gradient-to-r from-orange-100 to-red-100 dark:from-orange-900/30 dark:to-red-900/30 rounded-lg border border-orange-200 dark:border-orange-700">
              <Calendar class="h-4 w-4 text-orange-600" />
              <span class="text-xs font-bold text-orange-900 dark:text-orange-200">Today</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Products Grid -->
      <div v-if="products.data && products.data.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">
        <Card
          v-for="product in products.data"
          :key="product.id"
          class="group relative overflow-hidden border border-orange-100 dark:border-gray-700 hover:border-orange-300 dark:hover:border-gray-600 hover:shadow-xl transition-all duration-300 bg-white dark:bg-gray-800"
        >
          <Link :href="`/products/${product.slug}`" class="block">
            <!-- Product Image -->
            <div class="relative aspect-square overflow-hidden bg-gray-100 dark:bg-gray-700">
              <img
                :src="getProductImage(product)"
                :alt="product.name"
                class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300"
              />
              <!-- Stock Badge -->
              <div v-if="!isInStock(product)" class="absolute top-2 left-2 bg-red-500 text-white px-2 py-1 rounded text-xs font-bold">
                Out of Stock
              </div>
              <!-- Discount Badge -->
              <div v-if="product.sale_price && product.sale_price < product.price" class="absolute top-2 right-2 bg-orange-500 text-white px-2 py-1 rounded text-xs font-bold">
                {{ Math.round(((product.price - product.sale_price) / product.price) * 100) }}% OFF
              </div>
              <!-- Viewed Time -->
              <div class="absolute bottom-2 left-2 bg-black/70 text-white px-2 py-1 rounded text-xs font-semibold flex items-center gap-1">
                <Clock class="h-3 w-3" />
                {{ formatDate(product.viewed_at) }}
              </div>
            </div>

            <!-- Product Info -->
            <CardContent class="p-3 sm:p-4">
              <div class="mb-2">
                <h3 class="font-bold text-sm sm:text-base text-gray-900 dark:text-gray-100 line-clamp-2 mb-1 group-hover:text-orange-600 transition-colors">
                  {{ product.name }}
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 font-semibold">
                  {{ product.vendor?.store_name || 'N/A' }}
                </p>
              </div>

              <!-- Price -->
              <div class="flex items-center gap-2 mb-3">
                <span class="text-lg sm:text-xl font-extrabold text-orange-600">
                  {{ getProductPrice(product) }}
                </span>
                <span v-if="product.sale_price && product.sale_price < product.price" class="text-xs text-gray-500 line-through">
                  {{ formatCurrency(product.price) }}
                </span>
              </div>

              <!-- Actions -->
              <div class="flex items-center gap-2">
                <Button
                  @click="addToCart(product, $event)"
                  :disabled="!isInStock(product)"
                  class="flex-1 bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white border-0 shadow-sm text-xs sm:text-sm font-semibold h-9"
                >
                  <ShoppingCart class="h-4 w-4 mr-1.5" />
                  Add to Cart
                </Button>
                <Button
                  variant="outline"
                  size="icon"
                  @click.prevent="router.visit(`/products/${product.slug}`)"
                  class="flex-shrink-0 border-orange-200 dark:border-gray-600 hover:bg-orange-50 dark:hover:bg-gray-700 h-9 w-9"
                >
                  <Eye class="h-4 w-4 text-orange-600" />
                </Button>
              </div>
            </CardContent>
          </Link>
        </Card>
      </div>

      <!-- Empty State -->
      <Card v-else class="border-0 shadow-lg bg-gradient-to-br from-orange-50 via-white to-red-50 dark:from-gray-800 dark:via-gray-800 dark:to-gray-800">
        <CardContent class="p-8 sm:p-12 text-center">
          <div class="bg-gradient-to-br from-orange-100 to-red-100 dark:from-orange-900/30 dark:to-red-900/30 w-20 h-20 rounded-2xl flex items-center justify-center mx-auto mb-4 border-2 border-orange-200 dark:border-orange-700">
            <Clock class="h-10 w-10 text-orange-600" />
          </div>
          <h3 class="text-xl font-extrabold text-gray-900 dark:text-gray-100 mb-2">No browsing history today</h3>
          <p class="text-gray-600 dark:text-gray-400 mb-6 max-w-md mx-auto">
            Start browsing products and they will appear here. Your browsing history helps you quickly find products you've viewed.
          </p>
          <Button
            @click="router.visit('/products')"
            class="bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white border-0 shadow-sm"
          >
            <Package class="h-4 w-4 mr-2" />
            Browse Products
          </Button>
        </CardContent>
      </Card>

      <!-- Pagination -->
      <div v-if="products.meta && products.meta.last_page > 1" class="mt-6 flex justify-center">
        <div class="flex items-center gap-2">
          <Button
            v-for="link in products.links"
            :key="link.label"
            @click="link.url && router.visit(link.url)"
            :disabled="!link.url"
            :variant="link.active ? 'default' : 'outline'"
            class="min-w-[40px]"
            :class="link.active ? 'bg-gradient-to-r from-orange-500 to-orange-600 text-white border-0' : ''"
            v-html="link.label"
          />
        </div>
      </div>
    </div>
  </BuyerDashboardLayout>
</template>

<style scoped>
.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>

