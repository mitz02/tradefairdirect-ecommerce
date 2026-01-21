<script setup>
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { GitCompare, ShoppingCart, Trash2, Eye, Package, X } from 'lucide-vue-next'
import { toast } from "sonner"

const props = defineProps({
  compares: {
    type: Array,
    default: () => []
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

const getCurrentPrice = (product) => {
  return product.sale_price || product.price
}

const getDiscountPercentage = (product) => {
  if (product.sale_price && product.price && product.sale_price < product.price) {
    return Math.round(((product.price - product.sale_price) / product.price) * 100)
  }
  return 0
}

const removeCompare = (compareId) => {
  if (confirm('Remove this product from compare?')) {
    router.delete(route('buyer.compare.destroy', compareId), {
      preserveScroll: true,
      onSuccess: () => {
        toast.success('Product removed from compare')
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

// Get all unique attributes across all products for comparison
const allAttributes = computed(() => {
  const attributes = new Set()
  props.compares.forEach(compare => {
    if (compare.product.attributes) {
      compare.product.attributes.forEach(attr => {
        attributes.add(attr.name)
      })
    }
  })
  return Array.from(attributes)
})

const getAttributeValue = (product, attributeName) => {
  const attr = product.attributes?.find(a => a.name === attributeName)
  if (attr && attr.options && attr.options.length > 0) {
    return attr.options.join(', ')
  }
  return 'N/A'
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6">
      <!-- Header -->
      <div class="mb-6 flex justify-between items-center">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Compare Products</h1>
          <p class="text-gray-600 dark:text-gray-400">
            Compare up to 4 products side by side
            <span v-if="compares.length >= 4" class="text-orange-500 font-semibold">(Maximum reached)</span>
          </p>
        </div>
        <div class="flex items-center gap-2">
          <GitCompare class="h-6 w-6 text-blue-500" />
          <span class="text-lg font-semibold text-gray-900 dark:text-white">
            {{ compares.length }} / 4 products
          </span>
        </div>
      </div>

      <!-- Compare Table -->
      <div v-if="compares && compares.length > 0" class="space-y-6">
        <!-- Products Grid -->
        <div class="overflow-x-auto">
          <div class="inline-block min-w-full">
            <div class="grid gap-4" :style="{ gridTemplateColumns: `repeat(${compares.length + 1}, minmax(200px, 1fr))` }">
              <!-- Header Row -->
              <div class="font-semibold text-gray-900 dark:text-white p-4 bg-gray-100 dark:bg-gray-800 rounded-lg">
                Product Details
              </div>
              <div
                v-for="compare in compares"
                :key="compare.id"
                class="relative"
              >
                <button
                  @click="removeCompare(compare.id)"
                  class="absolute top-2 right-2 z-10 p-1 bg-red-500 text-white rounded-full hover:bg-red-600"
                  title="Remove from compare"
                >
                  <X class="h-4 w-4" />
                </button>
                <Card class="h-full">
                  <CardContent class="pt-6">
                    <Link :href="`/products/${compare.product.slug}`" class="block">

                      <img
                        :src="getProductImage(compare.product)"
                        :alt="compare.product.name"
                        class="w-full h-48 object-cover rounded-lg mb-4"
                      />
                    </Link>
                    <Link :href="`/products/${compare.product.slug}`">

                      <h3 class="font-semibold text-gray-900 dark:text-white hover:text-orange-500 mb-2 line-clamp-2">
                        {{ compare.product.name }}
                      </h3>
                    </Link>
                    <div class="mb-4">
                      <div class="flex items-center gap-2 mb-1">
                        <span class="text-xl font-bold text-orange-500">
                          {{ formatCurrency(getCurrentPrice(compare.product)) }}
                        </span>
                        <span
                          v-if="getDiscountPercentage(compare.product) > 0"
                          class="text-sm text-gray-400 line-through"
                        >
                          {{ formatCurrency(compare.product.price) }}
                        </span>
                      </div>
                      <span
                        v-if="getDiscountPercentage(compare.product) > 0"
                        class="text-xs bg-red-500 text-white px-2 py-1 rounded"
                      >
                        -{{ getDiscountPercentage(compare.product) }}%
                      </span>
                    </div>
                    <div class="space-y-2">
                      <Button
                        variant="outline"
                        size="sm"
                        class="w-full"
                        @click="router.visit(route('product.show', compare.product.slug))"
                      >
                        <Eye class="h-4 w-4 mr-2" />
                        View
                      </Button>
                      <Button
                        size="sm"
                        class="w-full bg-orange-500 hover:bg-orange-600 text-white"
                        @click="addToCart(compare.product)"
                        :disabled="compare.product.stock_quantity <= 0"
                      >
                        <ShoppingCart class="h-4 w-4 mr-2" />
                        Add to Cart
                      </Button>
                    </div>
                  </CardContent>
                </Card>
              </div>
            </div>
          </div>
        </div>

        <!-- Comparison Table -->
        <Card>
          <CardHeader>
            <CardTitle>Detailed Comparison</CardTitle>
          </CardHeader>
          <CardContent>
            <div class="overflow-x-auto">
              <table class="w-full">
                <thead>
                  <tr class="border-b">
                    <th class="text-left p-4 font-semibold text-gray-900 dark:text-white">Feature</th>
                    <th
                      v-for="compare in compares"
                      :key="compare.id"
                      class="text-left p-4 font-semibold text-gray-900 dark:text-white"
                    >
                      {{ compare.product.name }}
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <!-- Price -->
                  <tr class="border-b">
                    <td class="p-4 font-medium text-gray-700 dark:text-gray-300">Price</td>
                    <td
                      v-for="compare in compares"
                      :key="compare.id"
                      class="p-4"
                    >
                      <div>
                        <span class="text-lg font-bold text-orange-500">
                          {{ formatCurrency(getCurrentPrice(compare.product)) }}
                        </span>
                        <span
                          v-if="getDiscountPercentage(compare.product) > 0"
                          class="text-sm text-gray-400 line-through ml-2"
                        >
                          {{ formatCurrency(compare.product.price) }}
                        </span>
                      </div>
                    </td>
                  </tr>

                  <!-- Stock -->
                  <tr class="border-b">
                    <td class="p-4 font-medium text-gray-700 dark:text-gray-300">Availability</td>
                    <td
                      v-for="compare in compares"
                      :key="compare.id"
                      class="p-4"
                    >
                      <span
                        :class="[
                          'px-2 py-1 rounded text-xs font-medium',
                          compare.product.stock_quantity > 0
                            ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300'
                            : 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300'
                        ]"
                      >
                        {{ compare.product.stock_quantity > 0 ? 'In Stock' : 'Out of Stock' }}
                      </span>
                    </td>
                  </tr>

                  <!-- SKU -->
                  <tr class="border-b">
                    <td class="p-4 font-medium text-gray-700 dark:text-gray-300">SKU</td>
                    <td
                      v-for="compare in compares"
                      :key="compare.id"
                      class="p-4 text-gray-600 dark:text-gray-400"
                    >
                      {{ compare.product.sku || 'N/A' }}
                    </td>
                  </tr>

                  <!-- Vendor -->
                  <tr class="border-b">
                    <td class="p-4 font-medium text-gray-700 dark:text-gray-300">Vendor</td>
                    <td
                      v-for="compare in compares"
                      :key="compare.id"
                      class="p-4 text-gray-600 dark:text-gray-400"
                    >
                      {{ compare.product.vendor.store_name }}
                    </td>
                  </tr>

                  <!-- Categories -->
                  <tr class="border-b">
                    <td class="p-4 font-medium text-gray-700 dark:text-gray-300">Category</td>
                    <td
                      v-for="compare in compares"
                      :key="compare.id"
                      class="p-4 text-gray-600 dark:text-gray-400"
                    >
                      <div class="flex flex-wrap gap-1">
                        <span
                          v-for="(cat, idx) in compare.product.categories"
                          :key="cat.id"
                          class="text-xs"
                        >
                          {{ cat.name }}<span v-if="idx < compare.product.categories.length - 1">, </span>
                        </span>
                        <span v-if="!compare.product.categories || compare.product.categories.length === 0">N/A</span>
                      </div>
                    </td>
                  </tr>

                  <!-- Description -->
                  <tr class="border-b">
                    <td class="p-4 font-medium text-gray-700 dark:text-gray-300">Description</td>
                    <td
                      v-for="compare in compares"
                      :key="compare.id"
                      class="p-4 text-gray-600 dark:text-gray-400 text-sm"
                    >
                      <p class="line-clamp-3">
                        {{ compare.product.short_description || compare.product.description || 'No description available' }}
                      </p>
                    </td>
                  </tr>

                  <!-- Attributes -->
                  <tr
                    v-for="attrName in allAttributes"
                    :key="attrName"
                    class="border-b"
                  >
                    <td class="p-4 font-medium text-gray-700 dark:text-gray-300">{{ attrName }}</td>
                    <td
                      v-for="compare in compares"
                      :key="compare.id"
                      class="p-4 text-gray-600 dark:text-gray-400"
                    >
                      {{ getAttributeValue(compare.product, attrName) }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Empty State -->
      <Card v-else>
        <CardContent class="pt-12 pb-12 text-center">
          <GitCompare class="h-16 w-16 mx-auto mb-4 text-gray-400" />
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No products to compare</h3>
          <p class="text-gray-600 dark:text-gray-400 mb-6">
            Add products to compare their features side by side. You can compare up to 4 products at a time.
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

