<script setup>
import Table from "@/components/ui/table.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableRow from "@/components/ui/table-row.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableCell from "@/components/ui/table-cell.vue"
import Button from "@/components/ui/button.vue"
import { Edit, Trash2, Eye } from 'lucide-vue-next'
import Badge from "@/components/ui/badge.vue"

const props = defineProps({
  products: {
    type: Array,
    required: true
  },
  onEdit: {
    type: Function,
    required: true
  },
  onDelete: {
    type: Function,
    required: true
  },
  onView: {
    type: Function,
    default: null
  }
})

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
  
  return formatCurrency(product.price || 0)
}

const getProductStock = (product) => {
  if (product.type === 'variable') {
    if (product.variations && product.variations.length > 0) {
      const totalStock = product.variations.reduce((sum, v) => sum + (parseInt(v.stock_quantity) || 0), 0)
      return totalStock
    }
    return 0
  }
  
  return product.stock_quantity || product.stock || 0
}
</script>

<template>
  <div class="rounded-lg border shadow-sm overflow-auto">
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Image</TableHead>
          <TableHead>Name</TableHead>
          <TableHead>Type</TableHead>
          <TableHead>Price</TableHead>
          <TableHead>Stock</TableHead>
          <TableHead>Status</TableHead>
          <TableHead>SKU</TableHead>
          <TableHead class="text-right">Actions</TableHead>
        </TableRow>
      </TableHeader>

      <TableBody>
        <template v-if="products && products.length > 0">
          <TableRow
            v-for="product in products"
            :key="product?.id || product?.sku || Math.random()"
            class="hover:bg-gray-50 dark:hover:bg-gray-800"
          >
            <TableCell>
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
                  <span class="text-gray-400 text-xs">No Image</span>
                </div>
              </div>
            </TableCell>
            <TableCell class="font-medium">{{ product.name }}</TableCell>
            <TableCell>
              <Badge
                variant="outline"
                :class="{
                  'bg-jumia-orange/10 text-jumia-orange': product.type === 'variable',
                  'bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-400': product.type === 'virtual'
                }"
              >
                {{ product.type === 'variable' ? 'Variable' : product.type === 'virtual' ? 'Virtual' : 'Simple' }}
              </Badge>
            </TableCell>
            <TableCell>
              {{ getProductPrice(product) }}
            </TableCell>

            <TableCell>{{ getProductStock(product) }}</TableCell>
            <TableCell>
              <Badge
                :class="{
                  'bg-gray-100 text-gray-800': product.status === 'draft',
                  'bg-yellow-100 text-yellow-800': product.status === 'pending',
                  'bg-green-100 text-green-800': product.status === 'active',
                  'bg-red-100 text-red-800': product.status === 'inactive'
                }"
              >
                {{ product.status || 'draft' }}
              </Badge>
            </TableCell>
            <TableCell>{{ product.sku }}</TableCell>
            <TableCell class="text-right">
              <div class="flex items-center justify-end gap-1">
                <Button
                  v-if="onView"
                  variant="ghost"
                  size="icon"
                  @click="() => onView(product)"
                  class="hover:bg-blue-100 dark:hover:bg-blue-900/20"
                  title="View Product"
                >
                  <Eye class="h-4 w-4 text-blue-600 dark:text-blue-400" />
                </Button>
                <Button
                  variant="ghost"
                  size="icon"
                  @click="() => onEdit(product)"
                  class="hover:bg-jumia-yellow/20"
                  title="Edit Product"
                >
                  <Edit class="h-4 w-4 text-gray-600 hover:text-jumia-yellow" />
                </Button>
                <Button
                  variant="ghost"
                  size="icon"
                  @click="() => onDelete(product.id)"
                  class="hover:bg-jumia-red/20"
                  title="Delete Product"
                >
                  <Trash2 class="h-4 w-4 text-jumia-red" />
                </Button>
              </div>
            </TableCell>
          </TableRow>
        </template>
        <template v-else>
          <TableRow>
            <TableCell colspan="8" class="text-center py-8 text-gray-500">
              No products found. Create your first product to get started.
            </TableCell>
          </TableRow>
        </template>
      </TableBody>
    </Table>
  </div>
</template>

<script>
export default {
  methods: {
    getProductImage(product) {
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
  }
}
</script>
