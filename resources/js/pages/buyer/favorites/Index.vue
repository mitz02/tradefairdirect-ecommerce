<script setup>
import { ref, computed } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { Heart, ShoppingCart, Trash2, Eye, Package } from 'lucide-vue-next'
import { toast } from "sonner"

const props = defineProps({
  favorites: {
    type: Object,
    default: () => ({ data: [], links: [], meta: {} })
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const getProductImage = (product) => {
  if (product.images && product.images.length > 0) {
    return product.images[0]
  }
  return '/placeholder-product.jpg'
}

const removeFavorite = (favoriteId) => {
  if (confirm('Remove this product from your favorites?')) {
    router.delete(route('buyer.favorites.destroy', favoriteId), {
      preserveScroll: true,
      onSuccess: () => {
        toast.success('Product removed from favorites')
      },
      onError: () => {
        toast.error('Failed to remove product')
      }
    })
  }
}

const addToCart = (product) => {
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
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6">
      <!-- Header -->
      <div class="mb-6 flex justify-between items-center">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">My Favorites</h1>
          <p class="text-gray-600 dark:text-gray-400">Your saved products</p>
        </div>
        <div class="flex items-center gap-2">
          <Heart class="h-6 w-6 text-red-500" />
          <span class="text-lg font-semibold text-gray-900 dark:text-white">
            {{ favorites.meta?.total || 0 }} items
          </span>
        </div>
      </div>

      <!-- Favorites List -->
      <div v-if="favorites.data && favorites.data.length > 0" class="space-y-4">
        <Card
          v-for="favorite in favorites.data"
          :key="favorite.id"
          class="hover:shadow-lg transition-shadow"
        >
          <CardContent class="pt-6">
            <div class="flex flex-col md:flex-row gap-4">
              <!-- Product Image -->
              <div class="flex-shrink-0">
              <Link :href="`/products/${favorite.product.slug}`" class="block">
                  <img
                    :src="getProductImage(favorite.product)"
                    :alt="favorite.product.name"
                    class="w-32 h-32 md:w-40 md:h-40 object-cover rounded-lg border border-gray-200 dark:border-gray-700"
                  />
                </Link>
              </div>

              <!-- Product Info -->
              <div class="flex-1 flex flex-col justify-between">
                <div>
                  <Link :href="`/products/${favorite.product.slug}`">

                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white hover:text-orange-500 mb-2">
                      {{ favorite.product.name }}
                    </h3>
                  </Link>
                  
                  <div class="flex items-center gap-2 mb-2">
                    <span class="text-2xl font-bold text-orange-500">
                      {{ formatCurrency(favorite.product.sale_price || favorite.product.price) }}
                    </span>
                    <span
                      v-if="favorite.product.sale_price && favorite.product.sale_price < favorite.product.price"
                      class="text-lg text-gray-400 line-through"
                    >
                      {{ formatCurrency(favorite.product.price) }}
                    </span>
                  </div>

                  <div class="flex items-center gap-4 text-sm text-gray-600 dark:text-gray-400 mb-2">
                    <span>Vendor: {{ favorite.product.vendor.store_name }}</span>
                    <span v-if="favorite.product.categories && favorite.product.categories.length > 0">
                      Category: {{ favorite.product.categories[0].name }}
                    </span>
                  </div>

                  <div class="flex items-center gap-2">
                    <span
                      :class="[
                        'px-2 py-1 rounded text-xs font-medium',
                        favorite.product.stock_quantity > 0
                          ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300'
                          : 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300'
                      ]"
                    >
                      {{ favorite.product.stock_quantity > 0 ? 'In Stock' : 'Out of Stock' }}
                    </span>
                  </div>
                </div>

                <!-- Actions -->
                <div class="flex gap-2 mt-4">
                  <Button
                    variant="outline"
                    size="sm"
                    @click="router.visit(route('product.show', favorite.product.slug))"
                  >
                    <Eye class="h-4 w-4 mr-2" />
                    View
                  </Button>
                  <Button
                    size="sm"
                    class="bg-orange-500 hover:bg-orange-600 text-white"
                    @click="addToCart(favorite.product)"
                    :disabled="favorite.product.stock_quantity <= 0"
                  >
                    <ShoppingCart class="h-4 w-4 mr-2" />
                    Add to Cart
                  </Button>
                  <Button
                    variant="destructive"
                    size="sm"
                    @click="removeFavorite(favorite.id)"
                  >
                    <Trash2 class="h-4 w-4 mr-2" />
                    Remove
                  </Button>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="favorites.links && favorites.links.length > 3" class="flex justify-center gap-2 mt-6">
          <Button
            v-for="link in favorites.links"
            :key="link.label"
            variant="outline"
            size="sm"
            :disabled="!link.url"
            :class="{ 'bg-orange-500 text-white border-orange-500': link.active }"
            @click="link.url && router.visit(link.url)"
            v-html="link.label"
          />
        </div>
      </div>

      <!-- Empty State -->
      <Card v-else>
        <CardContent class="pt-12 pb-12 text-center">
          <Heart class="h-16 w-16 mx-auto mb-4 text-gray-400" />
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No favorites yet</h3>
          <p class="text-gray-600 dark:text-gray-400 mb-6">
            Start adding products to your favorites to save them for later!
          </p>
          <Button
            class="bg-orange-500 hover:bg-orange-600 text-white"
            @click="router.visit('/')"
          >
            <Package class="h-4 w-4 mr-2" />
            Browse Products
          </Button>
        </CardContent>
      </Card>
    </div>
  </BuyerDashboardLayout>
</template>

