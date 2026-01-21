<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Package, Search, Eye, CheckCircle, XCircle, Star, Award } from 'lucide-vue-next'

const props = defineProps({
  products: {
    type: Object,
    default: () => ({})
  },
  vendors: {
    type: Array,
    default: () => []
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const searchForm = useForm({
  search: props.filters.search || '',
  status: props.filters.status || '',
  vendor_id: props.filters.vendor_id || '',
})

const applyFilters = () => {
  searchForm.get('/admin/products', {
    preserveState: true,
    preserveScroll: true,
  })
}

const getStatusColor = (status) => {
  const colors = {
    'published': 'bg-green-100 text-green-800',
    'active': 'bg-blue-100 text-blue-800',
    'draft': 'bg-gray-100 text-gray-800',
    'inactive': 'bg-red-100 text-red-800',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const getProductPrice = (product) => {
  if (product.type === 'variable' && product.variations && product.variations.length > 0) {
    const prices = product.variations
      .map(v => parseFloat(v.sale_price || v.price || 0))
      .filter(p => p > 0)
      .sort((a, b) => a - b)
    
    if (prices.length === 0) {
      return 'Variable (No prices)'
    }
    
    const min = prices[0]
    const max = prices[prices.length - 1]
    
    if (min === max) {
      return formatCurrency(min)
    }
    
    return `${formatCurrency(min)} - ${formatCurrency(max)}`
  }
  
  return formatCurrency(product.price)
}

const getProductStock = (product) => {
  if (product.type === 'variable') {
    if (product.variations && product.variations.length > 0) {
      const totalStock = product.variations.reduce((sum, v) => sum + (parseInt(v.stock_quantity) || 0), 0)
      return totalStock
    }
    return 0
  }
  
  return product.stock_quantity ?? 0
}

const approveProduct = (productId) => {
  router.post(`/admin/products/${productId}/approve`, {}, {
    preserveScroll: true,
  })
}

const rejectProduct = (productId) => {
  if (confirm('Are you sure you want to reject this product?')) {
    router.post(`/admin/products/${productId}/reject`, {}, {
      preserveScroll: true,
    })
  }
}

const toggleFeatured = (productId) => {
  router.post(`/admin/products/${productId}/toggle-featured`, {}, {
    preserveScroll: true,
    onSuccess: () => {
      // Success message will come from backend
    }
  })
}

const toggleTopProduct = (productId) => {
  router.post(`/admin/products/${productId}/toggle-top`, {}, {
    preserveScroll: true,
    onSuccess: () => {
      // Success message will come from backend
    }
  })
}

const getProductImage = (product) => {
  if (!product) return null

  // Handle images array
  if (product.images && Array.isArray(product.images) && product.images.length > 0) {
    const firstImage = product.images[0]
    // If it's an object with url property
    if (typeof firstImage === 'object' && firstImage.url) {
      return firstImage.url
    }
    // If it's a string URL
    if (typeof firstImage === 'string') {
      return firstImage
    }
  }

  // Handle single image string
  if (product.image && typeof product.image === 'string') {
    return product.image
  }

  return null
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Products Management</h1>
        <p class="text-gray-600 dark:text-gray-400">Manage all products on the platform</p>
      </div>

      <Card class="mb-6">
        <CardContent class="pt-6">
          <div class="flex flex-col md:flex-row gap-4">
            <div class="flex-1 relative">
              <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
              <Input
                v-model="searchForm.search"
                type="text"
                placeholder="Search products..."
                class="pl-10"
                @keyup.enter="applyFilters"
              />
            </div>
            <select
              v-model="searchForm.status"
              @change="applyFilters"
              class="w-48 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
            >
              <option value="">All Status</option>
              <option value="published">Published</option>
              <option value="active">Active</option>
              <option value="draft">Draft</option>
              <option value="inactive">Inactive</option>
            </select>
            <select
              v-model="searchForm.vendor_id"
              @change="applyFilters"
              class="w-48 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
            >
              <option value="">All Vendors</option>
              <option v-for="vendor in vendors" :key="vendor.id" :value="vendor.id">
                {{ vendor.store_name }}
              </option>
            </select>
            <Button @click="applyFilters">Filter</Button>
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>All Products ({{ products.total || 0 }})</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b dark:border-gray-700">
                  <th class="text-left p-3 text-sm font-medium">Image</th>
                  <th class="text-left p-3 text-sm font-medium">Product</th>
                  <th class="text-left p-3 text-sm font-medium">Vendor</th>
                  <th class="text-left p-3 text-sm font-medium">Price</th>
                  <th class="text-left p-3 text-sm font-medium">Status</th>
                  <th class="text-left p-3 text-sm font-medium">Badges</th>
                  <th class="text-left p-3 text-sm font-medium">Stock</th>
                  <th class="text-left p-3 text-sm font-medium">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="product in products.data" :key="product.id" class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">
                  <td class="p-3">
                    <div class="w-16 h-16 rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700">
                      <img
                        v-if="getProductImage(product)"
                        :src="getProductImage(product)"
                        :alt="product.name"
                        class="w-full h-full object-cover"
                      />
                      <div
                        v-else
                        class="w-full h-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center"
                      >
                        <Package class="h-6 w-6 text-gray-400" />
                      </div>
                    </div>
                  </td>
                  <td class="p-3">
                    <div>
                      <p class="font-medium text-gray-900 dark:text-white">{{ product.name }}</p>
                      <p class="text-xs text-gray-500">{{ product.sku || 'N/A' }}</p>
                    </div>
                  </td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ product.vendor?.store_name || 'N/A' }}</td>
                  <td class="p-3 font-medium text-gray-900 dark:text-white">{{ getProductPrice(product) }}</td>
                  <td class="p-3">
                    <span :class="['px-2 py-1 rounded-full text-xs font-medium', getStatusColor(product.status)]">
                      {{ product.status }}
                    </span>
                  </td>
                  <td class="p-3">
                    <div class="flex items-center gap-1 flex-wrap">
                      <span
                        v-if="product.featured"
                        class="px-2 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-300 flex items-center gap-1"
                        title="Featured Product"
                      >
                        <Star class="h-3 w-3" />
                        Featured
                      </span>
                      <span
                        v-if="product.is_top_product"
                        class="px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300 flex items-center gap-1"
                        title="Top Product"
                      >
                        <Award class="h-3 w-3" />
                        Top
                      </span>
                      <span
                        v-if="!product.featured && !product.is_top_product"
                        class="text-xs text-gray-400"
                      >
                        -
                      </span>
                    </div>
                  </td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ getProductStock(product) }}</td>
                  <td class="p-3">
                    <div class="flex items-center gap-2 flex-wrap">
                      <Button @click="router.visit(`/admin/products/${product.id}`)" variant="ghost" size="sm" title="View Details">
                        <Eye class="h-4 w-4" />
                      </Button>
                      <Button
                        @click="toggleFeatured(product.id)"
                        variant="ghost"
                        size="sm"
                        :class="product.featured ? 'text-purple-600' : 'text-gray-400'"
                        :title="product.featured ? 'Unmark as Featured' : 'Mark as Featured'"
                      >
                        <Star class="h-4 w-4" :class="{ 'fill-current': product.featured }" />
                      </Button>
                      <Button
                        @click="toggleTopProduct(product.id)"
                        variant="ghost"
                        size="sm"
                        :class="product.is_top_product ? 'text-yellow-600' : 'text-gray-400'"
                        :title="product.is_top_product ? 'Unmark as Top Product' : 'Mark as Top Product'"
                      >
                        <Award class="h-4 w-4" :class="{ 'fill-current': product.is_top_product }" />
                      </Button>
                      <Button
                        v-if="product.approval_status === 'pending'"
                        @click="approveProduct(product.id)"
                        variant="ghost"
                        size="sm"
                        class="text-green-600"
                        title="Approve Product"
                      >
                        <CheckCircle class="h-4 w-4" />
                      </Button>
                      <Button
                        v-if="product.approval_status !== 'rejected'"
                        @click="rejectProduct(product.id)"
                        variant="ghost"
                        size="sm"
                        class="text-red-600"
                        title="Reject Product"
                      >
                        <XCircle class="h-4 w-4" />
                      </Button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div v-if="products.links && products.links.length > 3" class="mt-4 flex justify-center">
            <div class="flex gap-2">
              <Button
                v-for="link in products.links"
                :key="link.label"
                @click="link.url ? router.visit(link.url) : null"
                :disabled="!link.url"
                variant="outline"
                size="sm"
                :class="link.active ? 'bg-[#F68B1E] text-white' : ''"
                v-html="link.label"
              />
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

