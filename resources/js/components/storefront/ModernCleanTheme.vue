<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ShoppingCart, Eye, Heart, Star, Package, TrendingUp, Sparkles } from 'lucide-vue-next'

const props = defineProps({
  products: {
    type: Array,
    required: true
  },
  accentColor: {
    type: String,
    default: '#F68B1E'
  },
  sections: {
    type: Object,
    default: () => ({})
  }
})

const emit = defineEmits(['quick-view', 'add-to-cart'])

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
  }
  return 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=800&h=800&fit=crop'
}

const getStockStatus = (product) => {
  if (product.type === 'variable' && product.variations && product.variations.length > 0) {
    const totalStock = product.variations.reduce((total, variation) => total + (variation.stock_quantity || 0), 0)
    return totalStock > 0 ? 'in_stock' : 'out_of_stock'
  }
  return (product.stock_quantity || 0) > 0 ? 'in_stock' : 'out_of_stock'
}

// Featured products (first 6)
const featuredProducts = computed(() => props.products.slice(0, 6))

// Bestsellers (next 6)
const bestsellers = computed(() => props.products.slice(6, 12))

// All products
const allProducts = computed(() => props.products)
</script>

<template>
  <div class="modern-clean-theme bg-gradient-to-b from-gray-50 to-white dark:from-gray-900 dark:to-gray-800">
    <!-- Hero Section with Featured Products -->
    <section class="container mx-auto px-4 py-12 max-w-7xl">
      <div class="text-center mb-12">
        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-gradient-to-r from-orange-100 to-red-100 dark:from-orange-900/30 dark:to-red-900/30 mb-4">
          <Sparkles class="w-4 h-4" :style="{ color: accentColor }" />
          <span class="text-sm font-semibold" :style="{ color: accentColor }">Premium Collection</span>
        </div>
        <h2 class="text-4xl md:text-5xl font-bold text-gray-900 dark:text-white mb-4">
          Featured Products
        </h2>
        <p class="text-lg text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">
          Discover our handpicked selection of premium products
        </p>
      </div>

      <!-- Featured Products Grid - Large Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-16">
        <div
          v-for="(product, index) in featuredProducts"
          :key="product.id"
          class="group relative bg-white dark:bg-gray-800 rounded-3xl overflow-hidden shadow-lg hover:shadow-2xl transition-all duration-500 border-2 border-transparent hover:border-orange-300 dark:hover:border-orange-500 transform hover:-translate-y-2"
        >
          <!-- Product Image -->
          <div class="relative aspect-[4/3] overflow-hidden bg-gradient-to-br from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-600">
            <img
              :src="getProductImage(product)"
              :alt="product.name"
              class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-700"
            />
            
            <!-- Badge Overlay -->
            <div class="absolute top-4 left-4 flex flex-col gap-2">
              <span
                v-if="product.sale_price"
                class="px-4 py-2 bg-gradient-to-r from-red-500 to-pink-500 text-white text-xs font-bold rounded-full shadow-xl backdrop-blur-sm"
              >
                {{ Math.round(((product.price - product.sale_price) / product.price) * 100) }}% OFF
              </span>
              <span
                v-if="index === 0"
                class="px-4 py-2 bg-gradient-to-r from-yellow-400 to-orange-400 text-white text-xs font-bold rounded-full shadow-xl backdrop-blur-sm"
              >
                BEST SELLER
              </span>
            </div>

            <!-- Quick Actions -->
            <div class="absolute top-4 right-4 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-all duration-300 transform translate-x-2 group-hover:translate-x-0">
              <button
                @click="$emit('quick-view', product)"
                class="w-12 h-12 bg-white/95 dark:bg-gray-800/95 backdrop-blur-md rounded-full shadow-xl hover:shadow-2xl flex items-center justify-center text-gray-700 dark:text-gray-300 hover:text-orange-600 dark:hover:text-orange-400 hover:scale-110 transition-all"
                title="Quick View"
              >
                <Eye class="w-5 h-5" />
              </button>
              <button
                @click="$emit('add-to-cart', product)"
                :disabled="getStockStatus(product) === 'out_of_stock'"
                class="w-12 h-12 rounded-full shadow-xl hover:shadow-2xl flex items-center justify-center text-white hover:scale-110 transition-all disabled:opacity-50 disabled:cursor-not-allowed"
                :style="{ background: `linear-gradient(135deg, ${accentColor}, ${accentColor}dd)` }"
                title="Add to Cart"
              >
                <ShoppingCart class="w-5 h-5" />
              </button>
            </div>

            <!-- Stock Badge -->
            <div
              v-if="getStockStatus(product) === 'out_of_stock'"
              class="absolute inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center"
            >
              <span class="px-6 py-3 bg-red-600 text-white font-bold rounded-full text-lg">
                OUT OF STOCK
              </span>
            </div>
          </div>

          <!-- Product Info -->
          <div class="p-6">
            <h3 class="font-bold text-xl text-gray-900 dark:text-white mb-3 line-clamp-2 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">
              {{ product.name }}
            </h3>

            <!-- Rating -->
            <div class="flex items-center gap-2 mb-4">
              <div class="flex">
                <Star
                  v-for="i in 5"
                  :key="i"
                  :class="[
                    'w-4 h-4',
                    i <= Math.round(product.average_rating || 4.5)
                      ? 'text-yellow-400 fill-yellow-400'
                      : 'text-gray-300 fill-gray-300'
                  ]"
                />
              </div>
              <span class="text-sm text-gray-500 dark:text-gray-400">
                ({{ product.total_reviews || 0 }})
              </span>
            </div>

            <!-- Price -->
            <div class="flex items-baseline gap-3 mb-4">
              <span class="text-2xl font-bold" :style="{ color: accentColor }">
                {{ formatCurrency(product.sale_price || product.price) }}
              </span>
              <span
                v-if="product.sale_price"
                class="text-sm text-gray-400 dark:text-gray-500 line-through"
              >
                {{ formatCurrency(product.price) }}
              </span>
            </div>

            <!-- Add to Cart Button -->
            <button
              @click="$emit('add-to-cart', product)"
              :disabled="getStockStatus(product) === 'out_of_stock'"
              class="w-full py-3 rounded-xl font-semibold text-white transition-all transform hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none shadow-lg hover:shadow-xl"
              :style="{ background: `linear-gradient(135deg, ${accentColor}, ${accentColor}dd)` }"
            >
              <span v-if="getStockStatus(product) === 'out_of_stock'">Out of Stock</span>
              <span v-else class="flex items-center justify-center gap-2">
                <ShoppingCart class="w-5 h-5" />
                Add to Cart
              </span>
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- Bestsellers Section -->
    <section class="container mx-auto px-4 py-12 max-w-7xl bg-white dark:bg-gray-800 rounded-3xl shadow-xl mb-12">
      <div class="flex items-center justify-between mb-8">
        <div>
          <div class="flex items-center gap-2 mb-2">
            <TrendingUp class="w-6 h-6" :style="{ color: accentColor }" />
            <h3 class="text-3xl font-bold text-gray-900 dark:text-white">Bestsellers</h3>
          </div>
          <p class="text-gray-600 dark:text-gray-400">Top-rated products loved by customers</p>
        </div>
      </div>

      <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
        <div
          v-for="product in bestsellers"
          :key="product.id"
          class="group relative bg-gray-50 dark:bg-gray-700 rounded-2xl overflow-hidden hover:shadow-xl transition-all duration-300 border-2 border-transparent hover:border-orange-300 dark:hover:border-orange-500"
        >
          <!-- Product Image -->
          <div class="relative aspect-square overflow-hidden">
            <img
              :src="getProductImage(product)"
              :alt="product.name"
              class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
            />
            
            <!-- Sale Badge -->
            <span
              v-if="product.sale_price"
              class="absolute top-2 left-2 px-2 py-1 bg-red-500 text-white text-xs font-bold rounded-full"
            >
              SALE
            </span>

            <!-- Quick View Button -->
            <button
              @click="$emit('quick-view', product)"
              class="absolute top-2 right-2 w-8 h-8 bg-white/90 dark:bg-gray-800/90 backdrop-blur-sm rounded-full opacity-0 group-hover:opacity-100 transition-all flex items-center justify-center shadow-lg"
              title="Quick View"
            >
              <Eye class="w-4 h-4 text-gray-700 dark:text-gray-300" />
            </button>
          </div>

          <!-- Product Info -->
          <div class="p-3">
            <h4 class="font-semibold text-sm text-gray-900 dark:text-white mb-2 line-clamp-2 min-h-[2.5rem]">
              {{ product.name }}
            </h4>
            
            <!-- Rating -->
            <div class="flex items-center gap-1 mb-2">
              <Star class="w-3 h-3 text-yellow-400 fill-yellow-400" />
              <span class="text-xs text-gray-500 dark:text-gray-400">
                {{ (product.average_rating || 4.5).toFixed(1) }}
              </span>
            </div>

            <!-- Price -->
            <div class="flex items-baseline gap-2">
              <span class="text-base font-bold" :style="{ color: accentColor }">
                {{ formatCurrency(product.sale_price || product.price) }}
              </span>
              <span
                v-if="product.sale_price"
                class="text-xs text-gray-400 dark:text-gray-500 line-through"
              >
                {{ formatCurrency(product.price) }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- All Products Section -->
    <section class="container mx-auto px-4 py-12 max-w-7xl">
      <div class="text-center mb-12">
        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-gray-100 dark:bg-gray-700 mb-4">
          <Package class="w-4 h-4" :style="{ color: accentColor }" />
          <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">Complete Collection</span>
        </div>
        <h2 class="text-4xl md:text-5xl font-bold text-gray-900 dark:text-white mb-4">
          All Products
        </h2>
        <p class="text-lg text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">
          Browse our complete catalog of quality products
        </p>
      </div>

      <!-- Products Grid - Compact Cards -->
      <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 md:gap-6">
        <div
          v-for="product in allProducts"
          :key="product.id"
          class="group relative bg-white dark:bg-gray-800 rounded-2xl overflow-hidden shadow-md hover:shadow-2xl transition-all duration-300 border border-gray-200 dark:border-gray-700 hover:border-orange-300 dark:hover:border-orange-500 transform hover:-translate-y-1"
        >
          <!-- Product Image -->
          <div class="relative aspect-square overflow-hidden bg-gray-100 dark:bg-gray-700">
            <img
              :src="getProductImage(product)"
              :alt="product.name"
              class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
            />

            <!-- Badges -->
            <div class="absolute top-2 left-2 flex flex-col gap-1">
              <span
                v-if="product.sale_price"
                class="px-2 py-1 bg-gradient-to-r from-red-500 to-pink-500 text-white text-xs font-bold rounded-full shadow-lg"
              >
                SALE
              </span>
              <span
                v-if="product.is_promoted"
                class="px-2 py-1 bg-gradient-to-r from-yellow-400 to-orange-400 text-white text-xs font-bold rounded-full shadow-lg"
              >
                HOT
              </span>
            </div>

            <!-- Quick Actions -->
            <div class="absolute top-2 right-2 flex flex-col gap-1 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
              <button
                @click="$emit('quick-view', product)"
                class="w-8 h-8 bg-white/95 dark:bg-gray-800/95 backdrop-blur-sm rounded-full shadow-lg hover:shadow-xl flex items-center justify-center text-gray-700 dark:text-gray-300 hover:text-orange-600 dark:hover:text-orange-400 transition-all"
                title="Quick View"
              >
                <Eye class="w-4 h-4" />
              </button>
              <button
                @click="$emit('add-to-cart', product)"
                :disabled="getStockStatus(product) === 'out_of_stock'"
                class="w-8 h-8 rounded-full shadow-lg hover:shadow-xl flex items-center justify-center text-white transition-all disabled:opacity-50 disabled:cursor-not-allowed"
                :style="{ background: `linear-gradient(135deg, ${accentColor}, ${accentColor}dd)` }"
                title="Add to Cart"
              >
                <ShoppingCart class="w-4 h-4" />
              </button>
            </div>

            <!-- Out of Stock Overlay -->
            <div
              v-if="getStockStatus(product) === 'out_of_stock'"
              class="absolute inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center"
            >
              <span class="px-3 py-1 bg-red-600 text-white font-bold rounded-full text-xs">
                OUT OF STOCK
              </span>
            </div>
          </div>

          <!-- Product Info -->
          <div class="p-3">
            <h3 class="font-medium text-sm text-gray-900 dark:text-white mb-2 line-clamp-2 min-h-[2.5rem] group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">
              {{ product.name }}
            </h3>

            <!-- Rating -->
            <div class="flex items-center gap-1 mb-2">
              <div class="flex">
                <Star
                  v-for="i in 5"
                  :key="i"
                  :class="[
                    'w-3 h-3',
                    i <= Math.round(product.average_rating || 4.5)
                      ? 'text-yellow-400 fill-yellow-400'
                      : 'text-gray-300 fill-gray-300'
                  ]"
                />
              </div>
              <span class="text-xs text-gray-500 dark:text-gray-400">
                ({{ product.total_reviews || 0 }})
              </span>
            </div>

            <!-- Price -->
            <div class="flex items-baseline gap-2">
              <span class="text-base font-bold" :style="{ color: accentColor }">
                {{ formatCurrency(product.sale_price || product.price) }}
              </span>
              <span
                v-if="product.sale_price"
                class="text-xs text-gray-400 dark:text-gray-500 line-through"
              >
                {{ formatCurrency(product.price) }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.modern-clean-theme {
  min-height: 100vh;
}
</style>

