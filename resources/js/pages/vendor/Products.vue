<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Button from "@/components/ui/button.vue"
import { PlusCircle, AlertTriangle } from 'lucide-vue-next'
import ProductTable from "@/components/products/ProductTable.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"
import DialogDescription from "@/components/ui/dialog-description.vue"
import DialogFooter from "@/components/ui/dialog-footer.vue"
import { toast } from 'sonner'

const props = defineProps({
  products: {
    type: Object,
    required: true
  }
})

const showDeleteDialog = ref(false)
const productToDelete = ref(null)

const handleCreateProduct = () => {
  router.visit('/vendor/products/new')
}

const handleViewProduct = (product) => {
  router.visit(`/vendor/products/${product.id}`)
}

const handleEditProduct = (product) => {
  router.visit(`/vendor/products/edit/${product.id}`)
}

const handleDeleteProduct = (id) => {
  productToDelete.value = id
  showDeleteDialog.value = true
}

const confirmDelete = () => {
  if (!productToDelete.value) return
  
  router.delete(`/vendor/products/${productToDelete.value}`, {
    preserveScroll: true,
    onSuccess: () => {
      showDeleteDialog.value = false
      productToDelete.value = null
      toast.success('Product deleted successfully!', {
        description: 'The product has been permanently removed.',
        duration: 3000,
      })
    },
    onError: () => {
      toast.error('Failed to delete product', {
        description: 'An error occurred while deleting the product. Please try again.',
        duration: 3000,
      })
    }
  })
}
</script>

<template>
  <VendorDashboardLayout>
    <Card class="shadow-lg">
      <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
        <CardTitle class="text-2xl font-bold tracking-tight">Products</CardTitle>
        <Button class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md" @click="handleCreateProduct">
          <PlusCircle class="mr-2 h-4 w-4" /> Add Product
        </Button>
      </CardHeader>
      <CardContent>
        <ProductTable 
          :products="products.data || products" 
          :on-view="handleViewProduct"
          :on-edit="handleEditProduct" 
          :on-delete="handleDeleteProduct" 
        />
        <!-- Pagination -->
        <div v-if="products.links && products.links.length > 3" class="mt-4 flex items-center justify-between">
          <div class="text-sm text-gray-700 dark:text-gray-300">
            Showing {{ products.from || 0 }} to {{ products.to || 0 }} of {{ products.total || 0 }} results
          </div>
          <div class="flex gap-2">
            <Button
              v-for="link in products.links"
              :key="link.label"
              variant="outline"
              size="sm"
              :disabled="!link.url"
              @click="link.url && router.visit(link.url)"
              v-html="link.label"
              :class="{ 'bg-jumia-yellow text-black': link.active }"
            />
          </div>
        </div>
      </CardContent>
    </Card>

    <!-- Delete Confirmation Dialog -->
    <Dialog :open="showDeleteDialog" @update:open="showDeleteDialog = $event">
      <DialogContent class="sm:max-w-[500px]">
        <DialogHeader>
          <DialogTitle class="flex items-center gap-2 text-red-600">
            <AlertTriangle class="h-5 w-5" />
            Delete Product
          </DialogTitle>
          <DialogDescription>
            Are you sure you want to delete this product? This action cannot be undone and the product will be permanently removed from your store.
          </DialogDescription>
        </DialogHeader>
        <DialogFooter>
          <Button variant="outline" @click="showDeleteDialog = false">
            Cancel
          </Button>
          <Button variant="destructive" @click="confirmDelete">
            Delete Product
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </VendorDashboardLayout>
</template>


